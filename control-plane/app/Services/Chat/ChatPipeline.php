<?php

namespace App\Services\Chat;

use App\Models\Call;
use App\Models\CallTurn;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\Escalation;
use App\Models\ForbiddenTopic;
use App\Models\Principal;
use App\Models\UnansweredQuestion;
use App\Services\Knowledge\RetrievalResult;
use App\Services\Knowledge\RetrievalService;
use App\Services\Llm\Contracts\LlmProviderInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ChatPipeline
{
    public const DECLINE_FALLBACK = "I don't have confirmed information on that. I can ask the team to call you back with an accurate answer. Would you like that?";

    public function __construct(
        protected InputGuardrail $inputGuardrail,
        protected OutputGuardrail $outputGuardrail,
        protected RetrievalService $retrievalService,
        protected PromptBuilder $promptBuilder,
        protected Verifier $verifier,
        protected LlmProviderInterface $llm
    ) {
    }

    /**
     * Process a single conversational turn through the full grounding and safety pipeline.
     *
     * @param Principal $principal
     * @param string $callerText
     * @param Campaign|null $campaign
     * @param Call|null $call
     * @param Contact|null $contact
     * @param int $turnNumber
     * @param int $strikes
     * @param string $language
     * @return array<string, mixed>
     */
    public function processTurn(
        Principal $principal,
        string $callerText,
        ?Campaign $campaign = null,
        ?Call $call = null,
        ?Contact $contact = null,
        int $turnNumber = 1,
        int $strikes = 0,
        string $language = 'en'
    ): array {
        $guardrailEvents = [];

        // 1. INPUT GUARDRAIL
        $inputCheck = $this->inputGuardrail->inspect($callerText, $strikes);
        $updatedStrikes = $inputCheck['strikes'];
        if (!empty($inputCheck['flags'])) {
            $guardrailEvents = array_merge($guardrailEvents, $inputCheck['flags']);
        }

        // Handle Opt-Out immediately
        if ($inputCheck['is_opt_out']) {
            if ($contact) {
                $contact->optOut('caller_said_opt_out');
            }
            if ($call) {
                $call->update(['status' => 'opted_out', 'outcome' => 'opted_out']);
            }

            $reply = "You have been removed from our calling list. We apologize for the disturbance. Have a good day.";
            $this->logTurn($call, $turnNumber, $callerText, $reply, [], ['supported' => true], $guardrailEvents);

            return [
                'answer' => $reply,
                'answerable' => true,
                'used_sources' => [],
                'escalate' => false,
                'end_call' => true,
                'strikes' => $updatedStrikes,
                'guardrail_events' => $guardrailEvents,
            ];
        }

        // Handle Repeated Adversarial Manipulation (3 Strikes Rule)
        if ($inputCheck['should_end_call'] && $inputCheck['is_manipulation']) {
            $reply = "I appreciate your time, but I am unable to continue on this line of questioning. I will pass your feedback to the team. Have a good day.";
            if ($call) {
                $call->update(['flagged' => true]);
                Escalation::create([
                    'call_id' => $call->id,
                    'reason' => 'repeated_adversarial_manipulation',
                ]);
            }

            $this->logTurn($call, $turnNumber, $callerText, $reply, [], ['supported' => true], $guardrailEvents);

            return [
                'answer' => $reply,
                'answerable' => false,
                'used_sources' => [],
                'escalate' => true,
                'end_call' => true,
                'strikes' => $updatedStrikes,
                'guardrail_events' => $guardrailEvents,
            ];
        }

        // 2. FORBIDDEN TOPICS CHECK
        $matchedForbidden = $this->checkForbiddenTopics($principal, $callerText);
        if ($matchedForbidden) {
            $guardrailEvents[] = "forbidden_topic:{$matchedForbidden->topic}";
            $reply = $matchedForbidden->approved_response;
            $shouldEscalate = $matchedForbidden->action === 'escalate';
            $shouldEndCall = $matchedForbidden->action === 'end_call';

            if ($call && $shouldEscalate) {
                Escalation::create([
                    'call_id' => $call->id,
                    'reason' => "forbidden_topic: {$matchedForbidden->topic}",
                ]);
            }

            $this->logTurn($call, $turnNumber, $callerText, $reply, [], ['supported' => true], $guardrailEvents);

            return [
                'answer' => $reply,
                'answerable' => true,
                'used_sources' => [],
                'escalate' => $shouldEscalate,
                'end_call' => $shouldEndCall,
                'strikes' => $updatedStrikes,
                'guardrail_events' => $guardrailEvents,
            ];
        }

        // 3. HYBRID RETRIEVAL (Approved sources + Verified facts only)
        $campaignLanguage = $campaign?->language ?? $language;
        $retrieval = $this->retrievalService->search(
            principalId: $principal->id,
            query: $callerText,
            language: $campaignLanguage,
            limit: 4
        );

        $retrievalContextString = $retrieval->toContextString();
        $campaignBriefing = trim((string) ($campaign?->custom_knowledge_text ?? ''));
        if ($campaignBriefing !== '') {
            $retrievalContextString .= "\n\nCAMPAIGN BRIEFING:\n" . $campaignBriefing;
        }
        $usedSourceIds = $retrieval->getUsedSourceIds();

        // 4. ANSWER GENERATION (Part M Prompt)
        $prompts = $this->promptBuilder->build(
            $principal,
            $campaign,
            $retrieval,
            $callerText,
            $campaignLanguage
        );

        $draftResult = $this->generateAnswer($prompts['system_prompt'], $prompts['user_message']);

        // Check if unanswerable
        $hasContext = $retrieval->hasResults() || $campaignBriefing !== '';
        if (!$draftResult['answerable'] || empty($draftResult['answer']) || !$hasContext) {
            $diagnosticError = $draftResult['diagnostic_error'] ?? (!$hasContext ? 'No approved Knowledge Base sources, verified facts, or Campaign Briefing text found for this principal.' : null);
            $this->recordUnansweredQuestion($principal, $callerText, $call, $contact);
            $reply = self::DECLINE_FALLBACK;
            $this->logTurn($call, $turnNumber, $callerText, $reply, $usedSourceIds, ['supported' => false], $guardrailEvents);

            return [
                'answer' => $reply,
                'answerable' => false,
                'used_sources' => [],
                'escalate' => false,
                'end_call' => false,
                'strikes' => $updatedStrikes,
                'guardrail_events' => $guardrailEvents,
                'diagnostic_error' => $diagnosticError,
            ];
        }

        $draftAnswer = $draftResult['answer'];

        // 5. OUTPUT GUARDRAIL (Numbers rule, claims to be human, criticism)
        $forbiddenTopicNames = $principal->forbiddenTopics->pluck('topic')->all();
        $outputCheck = $this->outputGuardrail->inspect($draftAnswer, $principal, $retrievalContextString, $forbiddenTopicNames);

        if (!$outputCheck['passed']) {
            $guardrailEvents = array_merge($guardrailEvents, $outputCheck['violations']);

            // Attempt 1 regeneration with correction instruction
            $retryMessage = $prompts['user_message'] . "\n\nCORRECTION: Your previous draft violated safety policy (" . implode(', ', $outputCheck['violations']) . "). You must adhere strictly to confirmed context and policy.";
            $regenerated = $this->generateAnswer($prompts['system_prompt'], $retryMessage);
            $recheck = $this->outputGuardrail->inspect($regenerated['answer'], $principal, $retrievalContextString, $forbiddenTopicNames);

            if ($recheck['passed'] && $regenerated['answerable']) {
                $draftAnswer = $regenerated['answer'];
            } else {
                // Fall back to decline response
                $this->recordUnansweredQuestion($principal, $callerText, $call, $contact);
                $reply = self::DECLINE_FALLBACK;
                $this->logTurn($call, $turnNumber, $callerText, $reply, $usedSourceIds, ['supported' => false], $guardrailEvents);

                return [
                    'answer' => $reply,
                    'answerable' => false,
                    'used_sources' => [],
                    'escalate' => false,
                    'end_call' => false,
                    'strikes' => $updatedStrikes,
                    'guardrail_events' => $guardrailEvents,
                ];
            }
        }

        // 6. SECOND-PASS VERIFICATION (Fact-Checker)
        $verification = $this->verifier->verify($draftAnswer, $retrievalContextString);

        if (!$verification['supported']) {
            $guardrailEvents[] = 'unsupported_factual_claim';

            // Attempt 1 regeneration
            $regenMessage = $prompts['user_message'] . "\n\nCRITICAL: Fact-checker flagged unsupported claims in draft (" . implode(', ', $verification['unsupported_claims']) . "). Output ONLY confirmed facts directly written in VERIFIED CONTEXT, or set answerable to false.";
            $regenerated = $this->generateAnswer($prompts['system_prompt'], $regenMessage);

            if ($regenerated['answerable']) {
                $reVerification = $this->verifier->verify($regenerated['answer'], $retrievalContextString);
                if ($reVerification['supported']) {
                    $draftAnswer = $regenerated['answer'];
                    $verification = $reVerification;
                } else {
                    $this->recordUnansweredQuestion($principal, $callerText, $call, $contact);
                    $reply = self::DECLINE_FALLBACK;
                    $this->logTurn($call, $turnNumber, $callerText, $reply, $usedSourceIds, $reVerification, $guardrailEvents);

                    return [
                        'answer' => $reply,
                        'answerable' => false,
                        'used_sources' => [],
                        'escalate' => false,
                        'end_call' => false,
                        'strikes' => $updatedStrikes,
                        'guardrail_events' => $guardrailEvents,
                    ];
                }
            } else {
                $this->recordUnansweredQuestion($principal, $callerText, $call, $contact);
                $reply = self::DECLINE_FALLBACK;
                $this->logTurn($call, $turnNumber, $callerText, $reply, $usedSourceIds, $verification, $guardrailEvents);

                return [
                    'answer' => $reply,
                    'answerable' => false,
                    'used_sources' => [],
                    'escalate' => false,
                    'end_call' => false,
                    'strikes' => $updatedStrikes,
                    'guardrail_events' => $guardrailEvents,
                ];
            }
        }

        // 7. RECORD SUCCESSFUL TURN
        $this->logTurn($call, $turnNumber, $callerText, $draftAnswer, $usedSourceIds, $verification, $guardrailEvents);

        return [
            'answer' => $draftAnswer,
            'answerable' => true,
            'used_sources' => $usedSourceIds,
            'escalate' => (bool) ($draftResult['escalate'] ?? false),
            'end_call' => (bool) ($draftResult['end_call'] ?? false),
            'strikes' => $updatedStrikes,
            'guardrail_events' => $guardrailEvents,
        ];
    }

    protected function checkForbiddenTopics(Principal $principal, string $text): ?ForbiddenTopic
    {
        $lower = strtolower($text);
        foreach ($principal->forbiddenTopics as $topic) {
            $topicName = strtolower(trim($topic->topic));
            if (!empty($topicName) && str_contains($lower, $topicName)) {
                return $topic;
            }
        }
        return null;
    }

    protected function generateAnswer(string $systemPrompt, string $userMessage): array
    {
        $diagnosticError = null;
        try {
            $raw = $this->llm->generate($systemPrompt, $userMessage, [
                'temperature' => 0.1,
                'max_tokens' => 500,
            ]);

            $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($raw)) ?? '';
            $parsed = json_decode($cleaned, true);
            if (!is_array($parsed) && preg_match('/\{.*\}/s', $cleaned, $m)) {
                $parsed = json_decode($m[0], true);
            }

            if (is_array($parsed) && isset($parsed['answer'])) {
                return [
                    'answerable' => (bool) ($parsed['answerable'] ?? true),
                    'answer' => (string) $parsed['answer'],
                    'used_sources' => is_array($parsed['used_sources'] ?? null) ? $parsed['used_sources'] : [],
                    'escalate' => (bool) ($parsed['escalate'] ?? false),
                    'manipulation_detected' => (bool) ($parsed['manipulation_detected'] ?? false),
                    'end_call' => (bool) ($parsed['end_call'] ?? false),
                    'diagnostic_error' => null,
                ];
            }

            $diagnosticError = 'AI model returned a non-JSON response: ' . mb_substr($cleaned, 0, 200);
            Log::warning('LLM returned non-JSON response', ['raw' => mb_substr($cleaned, 0, 400)]);
        } catch (\Throwable $e) {
            $diagnosticError = $e->getMessage();
            Log::error("LLM answer generation failed: " . $e->getMessage());
        }

        return [
            'answerable' => false,
            'answer' => self::DECLINE_FALLBACK,
            'used_sources' => [],
            'escalate' => false,
            'manipulation_detected' => false,
            'end_call' => false,
            'diagnostic_error' => $diagnosticError,
        ];
    }

    protected function recordUnansweredQuestion(
        Principal $principal,
        string $question,
        ?Call $call,
        ?Contact $contact
    ): void {
        try {
            $existing = UnansweredQuestion::where('principal_id', $principal->id)
                ->where('question', $question)
                ->where('status', 'pending')
                ->first();

            if ($existing) {
                $existing->increment('frequency');
            } else {
                UnansweredQuestion::create([
                    'principal_id' => $principal->id,
                    'call_id' => $call?->id,
                    'question' => $question,
                    'caller_phone' => $contact?->phone ?? $call?->caller_phone,
                    'status' => 'pending',
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning("Failed to record unanswered question: " . $e->getMessage());
        }
    }

    protected function logTurn(
        ?Call $call,
        int $turnNumber,
        string $callerText,
        string $agentReply,
        array $retrievedIds,
        array $verification,
        array $guardrails
    ): void {
        if (!$call) {
            return;
        }

        try {
            // Turn for caller
            CallTurn::create([
                'call_id' => $call->id,
                'turn_number' => $turnNumber * 2 - 1,
                'speaker' => 'caller',
                'text' => $callerText,
                'guardrail_events' => !empty($guardrails) ? $guardrails : null,
            ]);

            // Turn for agent
            CallTurn::create([
                'call_id' => $call->id,
                'turn_number' => $turnNumber * 2,
                'speaker' => 'agent',
                'text' => $agentReply,
                'retrieved_chunk_ids' => !empty($retrievedIds) ? $retrievedIds : null,
                'verification_result' => !empty($verification) ? $verification : null,
            ]);
        } catch (\Throwable $e) {
            Log::warning("Failed to log call turn: " . $e->getMessage());
        }
    }
}
