# CivicVoice - AI Voice Agent Platform

Live AI phone assistant for a politician or business. It answers and places real phone calls over
**Africa's Talking**, speaks in the principal's **consented ElevenLabs voice**, understands callers with
**ElevenLabs speech-to-text**, and answers **only from approved knowledge** using your chosen AI model.
Every call opens with an AI disclosure and an opt-out ("say stop").

## How a call works

Africa's Talking does not offer live audio streaming, so conversations are turn-based:

1. Call connects -> greeting with AI disclosure is played (consented voice, or carrier voice if none registered).
2. Caller speaks after the beep and presses `#` (or pauses) -> Africa's Talking sends the recording.
3. Recording is transcribed (ElevenLabs Scribe) -> grounded answer is generated and fact-checked -> reply is played.
4. Repeats until the caller hangs up, says "stop" (added to Do-Not-Call), or the turn limit is reached.
5. Transcript, turns, citations and outcome are stored on the call and the campaign (exportable as JSONL for training).

Expect roughly 4-8 seconds between the caller finishing and the reply starting.

## Required accounts

| Service | What you need | Where |
|---|---|---|
| Africa's Talking | Username, API key, voice number (`+2347080629843`) | account.africastalking.com |
| ElevenLabs | API key (Text to Speech + Speech to Text permissions), Voice ID | elevenlabs.io |
| AI model | API key for OpenAI, Google Gemini or Anthropic | platform.openai.com / aistudio.google.com / console.anthropic.com |

Without an AI model key the assistant does not invent answers: it politely declines every question and
campaigns cannot be launched.

## Deploy on Coolify

1. **New Resource > Public/Private Repository** -> `https://github.com/Corestreamng/Aicall.git`, branch `main`,
   build pack **Docker Compose**, compose file `/docker-compose.yml`.
2. Set the domain of the **app** service to `https://aicall.corestream.ng` (DNS `*.corestream.ng` already points to the server).
3. Add environment variables:

   | Variable | Value |
   |---|---|
   | `APP_KEY` | `base64:` + 32 random bytes, e.g. output of `php -r "echo 'base64:'.base64_encode(random_bytes(32));"` |
   | `APP_URL` | `https://aicall.corestream.ng` |
   | `DB_PASSWORD` | a long random password |
   | `ADMIN_EMAIL` / `ADMIN_PASSWORD` | your first administrator login |
   | `AFRICAS_TALKING_USERNAME` | your Africa's Talking app username |
   | `AFRICAS_TALKING_API_KEY` | your Africa's Talking API key |
   | `AFRICAS_TALKING_PHONE_NUMBER` | `+2347080629843` |
   | `AFRICAS_TALKING_WEBHOOK_TOKEN` | optional shared secret (recommended) |
   | `ELEVENLABS_API_KEY` | your ElevenLabs key |
   | `LLM_PROVIDER` | `openai`, `gemini` or `anthropic` |
   | `LLM_API_KEY` | key for that provider |
   | `LLM_MODEL` | optional (defaults: `gpt-4o-mini`, `gemini-2.5-flash`, `claude-sonnet-4-5`) |

   Keys can also be entered later in the app under **System Settings** (they override env values).
4. Deploy. On start the container runs migrations, creates roles, the organisation, the administrator and default
   settings. No demo data is created.

## Connect your Africa's Talking number

In Africa's Talking: **Voice > Phone Numbers > +2347080629843 > Edit**:

- **Callback URL**: `https://aicall.corestream.ng/api/v1/telephony/africastalking/voice`
- **Events URL**: `https://aicall.corestream.ng/api/v1/telephony/africastalking/events`

If you set `AFRICAS_TALKING_WEBHOOK_TOKEN`, append `?token=YOUR_TOKEN` to both URLs. The exact URLs are also shown
in **System Settings** inside the app.

## First-time setup in the app (about 10 minutes)

The dashboard shows a checklist; follow it top to bottom:

1. Sign in with `ADMIN_EMAIL` / `ADMIN_PASSWORD`.
2. **System Settings**: confirm Telephony, Voice and AI Model show "Connected".
3. **Principals & Voice**: register the principal, then register the ElevenLabs Voice ID with the signed consent document.
4. **Knowledge & Restrictions**: add approved documents and exact facts.
5. **Principals & Voice > Run Quality Gate Check** (runs ~200 red-team questions against your AI model in the background;
   must reach 98% grounded / 99% jailbreak resistance).
6. **Start a Campaign**: title -> audience (single number, list, CSV, saved records or tags) -> knowledge -> restrictions -> launch.
   Inbound calls to your number are answered automatically.

Outbound dialing runs only inside the campaign calling window (default 09:00-18:00 WAT) and skips Do-Not-Call numbers.

## Repository layout

- `control-plane/` - Laravel application (console, API, call flow, grounding pipeline, compliance). This is what is deployed.
- `voice-runtime/` - optional FastAPI streaming service for carriers that support live media streams (Twilio/Telnyx). Not used with Africa's Talking.
- `docker-compose.yml` - production stack: app (Nginx + PHP-FPM + queue workers + scheduler), PostgreSQL with pgvector, Redis.

## Development

```bash
cd control-plane
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8085
php artisan test
```
