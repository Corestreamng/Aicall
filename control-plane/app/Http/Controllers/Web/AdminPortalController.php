<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Call;
use App\Models\Campaign;
use App\Models\ComplianceAuditLog;
use App\Models\Contact;
use App\Models\DncList;
use App\Models\Escalation;
use App\Models\Fact;
use App\Models\ForbiddenTopic;
use App\Models\KnowledgeSource;
use App\Models\Principal;
use App\Models\SystemSetting;
use App\Models\UnansweredQuestion;
use App\Services\Analytics\DashboardAnalyticsService;
use App\Services\Campaign\CampaignManagerService;
use App\Services\Compliance\ComplianceService;
use Illuminate\Http\Request;

class AdminPortalController extends Controller
{
    public function __construct(
        protected DashboardAnalyticsService $analyticsService,
        protected CampaignManagerService $campaignManager,
        protected ComplianceService $complianceService
    ) {}

    public function landing()
    {
        $principal = Principal::with(['voiceProfiles', 'evalRuns' => fn ($q) => $q->latest('id')])->first();
        $totalCalls = Call::count();
        $totalFacts = Fact::count();
        $activeCampaigns = Campaign::where('status', 'running')->count();

        return view('landing', compact('principal', 'totalCalls', 'totalFacts', 'activeCampaigns'));
    }

    public function dashboard(Request $request)
    {
        $tenantId = 1;
        $metrics = $this->analyticsService->getMetrics($tenantId);

        $recentCalls = Call::with(['principal', 'lead'])
            ->latest('id')
            ->take(8)
            ->get();

        $principals = Principal::where('tenant_id', $tenantId)
            ->with(['voiceProfiles', 'evalRuns' => fn ($q) => $q->latest('id')])
            ->get();

        $activeCampaigns = Campaign::withCount(['campaignContacts', 'calls'])
            ->where('status', 'running')
            ->latest('id')
            ->get();

        $recentCampaigns = Campaign::with('principal')
            ->withCount(['campaignContacts', 'calls'])
            ->latest('id')
            ->take(4)
            ->get();

        $unansweredCount = UnansweredQuestion::where('status', 'pending')->count();
        $pendingEscalationsCount = Escalation::whereNull('resolved_at')->count();
        $contactsCount = Contact::where('consent_status', 'granted')->count();

        return view('admin.dashboard', compact(
            'metrics',
            'recentCalls',
            'principals',
            'activeCampaigns',
            'recentCampaigns',
            'unansweredCount',
            'pendingEscalationsCount',
            'contactsCount'
        ));
    }

    public function principals()
    {
        $principals = Principal::with([
            'voiceProfiles',
            'evalRuns' => fn ($q) => $q->latest('id'),
            'facts',
            'knowledgeSources',
            'forbiddenTopics',
        ])->get();

        return view('admin.principals', compact('principals'));
    }

    public function knowledge(Request $request)
    {
        $sources = KnowledgeSource::with(['chunks', 'approver'])
            ->latest('id')
            ->get();

        $facts = Fact::with('verifier')
            ->latest('id')
            ->get();

        $forbiddenTopics = ForbiddenTopic::with('principal')
            ->latest('id')
            ->get();

        $principals = Principal::all();
        $prefillQuestion = (string) $request->query('prefill_question', '');

        return view('admin.knowledge', compact('sources', 'facts', 'forbiddenTopics', 'principals', 'prefillQuestion'));
    }

    public function campaigns()
    {
        $campaigns = Campaign::with('principal')
            ->withCount(['campaignContacts', 'calls'])
            ->latest('id')
            ->get();

        return view('admin.campaigns', compact('campaigns'));
    }

    public function createCampaign()
    {
        $principals = Principal::with(['voiceProfiles', 'evalRuns' => fn ($q) => $q->latest('id')])->get();
        if ($principals->isEmpty()) {
            return redirect()->route('admin.principals')
                ->with('error', 'Register a principal first (who the assistant speaks for), then start your campaign.');
        }
        $contacts = Contact::where('consent_status', 'granted')
            ->latest('id')
            ->get();

        $allTags = $contacts
            ->pluck('tags')
            ->filter()
            ->flatten()
            ->map(fn ($t) => trim((string) $t))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $sources = KnowledgeSource::with('chunks')
            ->where('status', 'approved')
            ->latest('id')
            ->get();

        $facts = Fact::latest('id')->get();
        $forbiddenTopics = ForbiddenTopic::latest('id')->get();

        return view('admin.campaign-create', compact(
            'principals',
            'contacts',
            'allTags',
            'sources',
            'facts',
            'forbiddenTopics'
        ));
    }

    public function showCampaign(Campaign $campaign)
    {
        $campaign->load([
            'principal.voiceProfiles',
            'calls.turns',
            'calls.lead',
            'campaignContacts.contact',
        ]);

        $stats = $this->campaignManager->getCampaignStats($campaign);

        $linkedSources = !empty($campaign->knowledge_source_ids)
            ? KnowledgeSource::with('chunks')->whereIn('id', $campaign->knowledge_source_ids)->get()
            : collect();

        $unansweredQuestions = UnansweredQuestion::whereIn('call_id', $campaign->calls->pluck('id'))
            ->latest('id')
            ->get();

        return view('admin.campaign-show', compact(
            'campaign',
            'stats',
            'linkedSources',
            'unansweredQuestions'
        ));
    }

    public function calls(Request $request)
    {
        $query = Call::with(['principal', 'turns', 'lead', 'escalations', 'campaign'])->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('direction')) {
            $query->where('direction', $request->direction);
        }
        if ($request->boolean('flagged')) {
            $query->where('flagged', true);
        }

        $calls = $query->paginate(20);

        return view('admin.calls', compact('calls'));
    }

    public function contacts(Request $request)
    {
        $query = Contact::latest('id');

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('phone', 'LIKE', "%{$search}%")
                    ->orWhere('lga', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('tag')) {
            $tag = trim((string) $request->query('tag'));
            $query->whereJsonContains('tags', $tag);
        }

        $contacts = $query->paginate(25)->withQueryString();
        $dncList = DncList::latest('id')->take(50)->get();

        $allTags = Contact::whereNotNull('tags')
            ->pluck('tags')
            ->flatten()
            ->map(fn ($t) => trim((string) $t))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        return view('admin.contacts', compact('contacts', 'dncList', 'allTags'));
    }

    public function escalations()
    {
        $escalations = Escalation::with(['call.principal', 'assignee'])
            ->latest('id')
            ->get();

        $unanswered = UnansweredQuestion::latest('frequency')
            ->get();

        return view('admin.escalations', compact('escalations', 'unanswered'));
    }

    public function compliance()
    {
        $auditLogs = ComplianceAuditLog::latest('id')->take(50)->get();
        $retentionDays = config('compliance.recording_retention_days', 90);

        return view('admin.compliance', compact('auditLogs', 'retentionDays'));
    }

    public function settings()
    {
        $groupedSettings = SystemSetting::allByGroup();
        $totalSettings = SystemSetting::count();

        return view('admin.settings', compact('groupedSettings', 'totalSettings'));
    }

    public function updateSettings(Request $request)
    {
        SystemSetting::seedDefaultsIfEmpty();
        $allSettings = SystemSetting::all();
        $submitted = $request->input('settings', []);

        foreach ($allSettings as $setting) {
            if ($setting->type === 'boolean') {
                $val = isset($submitted[$setting->key]) ? '1' : '0';
                $setting->update(['value' => $val]);
            } elseif (array_key_exists($setting->key, $submitted)) {
                $rawVal = $submitted[$setting->key];
                // Secrets are never echoed back to the browser; a blank field keeps the stored value.
                if ($setting->type === 'secret' && trim((string) $rawVal) === '') {
                    continue;
                }
                $setting->update(['value' => is_array($rawVal) ? json_encode($rawVal) : trim((string) $rawVal)]);
            }
        }

        ComplianceAuditLog::create([
            'tenant_id' => 1,
            'performed_by' => auth()->id() ?? 1,
            'action' => 'system_settings_updated',
            'subject_identifier_hash' => hash('sha256', auth()->user()?->email ?? 'admin@system.local'),
            'details' => [
                'updated_by' => auth()->user()?->name ?? 'Dr. Babatunde Alabi',
                'timestamp' => now()->toIso8601String(),
                'ip_address' => $request->ip(),
            ],
            'ip_address' => $request->ip(),
        ]);

        return redirect()->back()->with('success', 'System configuration saved. Telephony, guardrail, and compliance policies updated.');
    }
}
