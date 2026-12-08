@extends('layouts.admin')

@section('title', 'Campaign Record & Training Archive')

@section('content')
<div class="space-y-6" x-data="campaignDetail({{ $campaign->id }}, '{{ $campaign->status }}')">

    <!-- Header Card -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-8 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.campaigns') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900">Campaigns</a>
                <span class="text-slate-300">/</span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                      :class="status === 'running' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'"
                      x-text="status.charAt(0).toUpperCase() + status.slice(1)"></span>
                @if ($campaign->retained_for_training)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                        Retained for Training
                    </span>
                @endif
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ $campaign->name }}</h1>
            <p class="text-xs text-slate-500">
                Principal: <strong class="text-slate-800">{{ $campaign->principal->name }}</strong>
                <span class="mx-2 text-slate-300">|</span>
                Objective: {{ $campaign->objective }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="/api/v1/campaigns/{{ $campaign->id }}/training-export"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-800 transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                <span>Export Training Data (.jsonl)</span>
            </a>

            <button x-show="status === 'running'" type="button" @click="toggleStatus('pause')" :disabled="busy"
                    class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 disabled:opacity-50 text-white text-xs font-bold shadow-sm transition">
                Pause Campaign
            </button>
            <button x-show="status !== 'running'" type="button" @click="toggleStatus('start')" :disabled="busy"
                    class="px-5 py-2.5 rounded-xl bg-blue-700 hover:bg-blue-800 disabled:opacity-50 text-white text-xs font-bold shadow-sm transition">
                Launch Campaign
            </button>
        </div>
    </div>

    <!-- Activation Blocker Banner -->
    <div x-show="actionError" x-cloak role="alert" class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-semibold flex items-center justify-between gap-4">
        <span x-text="actionError"></span>
        <a href="{{ route('admin.principals') }}" class="px-3 py-1.5 rounded-lg bg-white border border-rose-200 text-rose-800 font-bold hover:bg-rose-100 flex-shrink-0">Inspect Principal Gate</a>
    </div>

    <!-- Stats Row -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Audience Attached</span>
            <p class="text-2xl font-extrabold text-slate-900 mt-1 tabular-nums">{{ $stats['total_contacts'] }}</p>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Calls Completed</span>
            <p class="text-2xl font-extrabold text-emerald-700 mt-1 tabular-nums">{{ $stats['completed'] }}</p>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pending Queue</span>
            <p class="text-2xl font-extrabold text-blue-700 mt-1 tabular-nums">{{ $stats['pending'] }}</p>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Opted Out</span>
            <p class="text-2xl font-extrabold text-rose-700 mt-1 tabular-nums">{{ $stats['opted_out'] }}</p>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Leads Captured</span>
            <p class="text-2xl font-extrabold text-slate-900 mt-1 tabular-nums">{{ $stats['leads_generated'] }}</p>
        </div>
    </div>

    <!-- Knowledge & Restrictions Record -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Knowledge Snapshot -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm space-y-4">
            <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Approved Knowledge & Script</h2>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Mandatory AI Disclosure Opening</span>
                <p class="text-xs font-mono text-slate-800 leading-relaxed">"{{ $campaign->script_opening }}"</p>
            </div>

            @if ($campaign->custom_knowledge_text)
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Campaign Briefing Text</span>
                    <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">{{ $campaign->custom_knowledge_text }}</p>
                </div>
            @endif

            @if ($linkedSources->count() > 0)
                <div class="space-y-2">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Linked Approved Documents</span>
                    <ul class="space-y-1.5 text-xs">
                        @foreach ($linkedSources as $src)
                            <li class="px-3 py-2 rounded-lg bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                                <span class="font-semibold text-slate-800">{{ $src->title }}</span>
                                <span class="text-[11px] font-mono text-blue-700">{{ $src->chunks->count() }} Chunks</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <!-- Restrictions & Guardrails Snapshot -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm space-y-4">
            <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Active Restrictions & Guardrails</h2>
            @php $res = $campaign->restrictions ?? []; @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                    <span class="font-semibold text-slate-700">Knowledge-Only Lock</span>
                    <span class="font-bold {{ ($res['strict_knowledge_only'] ?? true) ? 'text-emerald-700' : 'text-slate-400' }}">
                        {{ ($res['strict_knowledge_only'] ?? true) ? 'Enforced' : 'Off' }}
                    </span>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                    <span class="font-semibold text-slate-700">Verbatim Numbers Rule</span>
                    <span class="font-bold {{ ($res['verbatim_numbers_rule'] ?? true) ? 'text-emerald-700' : 'text-slate-400' }}">
                        {{ ($res['verbatim_numbers_rule'] ?? true) ? 'Enforced' : 'Off' }}
                    </span>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                    <span class="font-semibold text-slate-700">Anti-Defamation Guard</span>
                    <span class="font-bold {{ ($res['anti_defamation'] ?? true) ? 'text-emerald-700' : 'text-slate-400' }}">
                        {{ ($res['anti_defamation'] ?? true) ? 'Enforced' : 'Off' }}
                    </span>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                    <span class="font-semibold text-slate-700">Calling Window</span>
                    <span class="font-mono font-bold text-slate-900">{{ $campaign->calling_window['start_time'] ?? '09:00' }}–{{ $campaign->calling_window['end_time'] ?? '18:00' }}</span>
                </div>
            </div>

            @if (!empty($res['forbidden_topics']))
                <div class="space-y-2">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Campaign Topic Restrictions</span>
                    @foreach ($res['forbidden_topics'] as $ft)
                        <div class="p-3 rounded-xl bg-rose-50/60 border border-rose-200 text-xs">
                            <div class="flex items-center justify-between font-bold text-rose-900">
                                <span>{{ $ft['topic'] ?? 'Restricted Topic' }}</span>
                                <span class="uppercase text-[10px]">{{ $ft['action'] ?? 'decline' }}</span>
                            </div>
                            <p class="text-slate-600 mt-1">{{ $ft['approved_response'] ?? '' }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

            @if (!empty($res['custom_notes']) || $campaign->training_notes)
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-xs space-y-1">
                    @if (!empty($res['custom_notes']))
                        <p class="text-slate-700"><strong>Custom Restrictions:</strong> {{ $res['custom_notes'] }}</p>
                    @endif
                    @if ($campaign->training_notes)
                        <p class="text-slate-700"><strong>Training Purpose:</strong> {{ $campaign->training_notes }}</p>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <!-- Attached Audience & Call History Table -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Called Numbers &amp; Audience History</h2>
                <p class="text-xs text-slate-500 mt-0.5">Track every number called, total time spent, add new numbers on the fly, or rerun any individual number.</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs text-slate-500 tabular-nums">{{ $campaign->campaignContacts->count() }} recipients</span>
                <button type="button" @click="showAddPhone = !showAddPhone"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-xs font-bold shadow-xs transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Add Phone</span>
                </button>
            </div>
        </div>

        <!-- Quick Add Phone Panel -->
        <form x-show="showAddPhone" x-cloak @submit.prevent="addPhoneNumber()"
              class="p-4 rounded-xl bg-blue-50/60 border border-blue-200/80 space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label for="quick-add-phone" class="block text-[11px] font-bold text-slate-700 mb-1">Phone Number <span class="text-rose-600">*</span></label>
                    <input id="quick-add-phone" type="tel" x-model="newPhone" required placeholder="+2348031234567 or 08031234567"
                           class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
                <div>
                    <label for="quick-add-name" class="block text-[11px] font-bold text-slate-700 mb-1">Recipient Name (optional)</label>
                    <input id="quick-add-name" type="text" x-model="newName" placeholder="e.g. Alhaji Musa"
                           class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" :disabled="addingPhone"
                            class="flex-1 px-4 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 disabled:opacity-50 text-white text-xs font-bold transition">
                        <span x-text="addingPhone ? 'Adding...' : (callAddedNow ? 'Add & Call Now' : 'Add to List')"></span>
                    </button>
                    <button type="button" @click="showAddPhone = false"
                            class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                        Cancel
                    </button>
                </div>
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                <input type="checkbox" x-model="callAddedNow" class="rounded border-slate-300 text-blue-700">
                <span>Call this number immediately after adding</span>
            </label>
        </form>

        @php
            $callsByContact = $campaign->calls->groupBy('contact_id');
            $callsByPhone = $campaign->calls->groupBy(fn ($c) => $c->direction === 'inbound' ? $c->caller_phone : $c->callee_phone);
        @endphp

        <div tabindex="0" role="region" aria-label="Campaign audience records" class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-left text-xs text-slate-600">
                <caption class="sr-only">Contacts attached to {{ $campaign->name }}</caption>
                <thead class="bg-slate-50 uppercase text-slate-500 text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th scope="col" class="p-3.5 font-bold">Recipient</th>
                        <th scope="col" class="p-3.5 font-bold">Phone</th>
                        <th scope="col" class="p-3.5 font-bold">Tags</th>
                        <th scope="col" class="p-3.5 font-bold">Dial Status</th>
                        <th scope="col" class="p-3.5 font-bold">Attempts</th>
                        <th scope="col" class="p-3.5 font-bold">Time Spent</th>
                        <th scope="col" class="p-3.5 font-bold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($campaign->campaignContacts as $cc)
                        @php
                            $contactCalls = $callsByContact->get($cc->contact_id, collect());
                            if ($contactCalls->isEmpty() && $cc->contact?->phone) {
                                $contactCalls = $callsByPhone->get($cc->contact->phone, collect());
                            }
                            $totalSeconds = (int) $contactCalls->sum('duration');
                            $latestCall = $contactCalls->sortByDesc('id')->first();
                            $mins = intdiv($totalSeconds, 60);
                            $secs = $totalSeconds % 60;
                            $timeLabel = $totalSeconds > 0
                                ? ($mins > 0 ? "{$mins}m {$secs}s" : "{$secs}s")
                                : '0s';
                            $statusStyle = match ($cc->status) {
                                'completed' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                'in_progress', 'calling', 'ringing' => 'bg-blue-50 text-blue-800 border-blue-200',
                                'opted_out' => 'bg-rose-50 text-rose-800 border-rose-200',
                                'failed', 'busy', 'no_answer' => 'bg-amber-50 text-amber-800 border-amber-200',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="p-3.5 font-bold text-slate-900">{{ $cc->contact?->name ?? 'Recipient #' . $cc->contact_id }}</td>
                            <td class="p-3.5 font-mono text-slate-800">{{ $cc->contact?->phone }}</td>
                            <td class="p-3.5">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($cc->contact?->tags ?? [] as $t)
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">{{ $t }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="p-3.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold border uppercase {{ $statusStyle }}">
                                    {{ str_replace('_', ' ', $cc->status) }}
                                </span>
                            </td>
                            <td class="p-3.5 font-mono tabular-nums">{{ max($cc->attempts, $contactCalls->count()) }}</td>
                            <td class="p-3.5 font-mono tabular-nums">
                                <span class="font-bold text-slate-900">{{ $timeLabel }}</span>
                                @if ($latestCall?->created_at)
                                    <span class="block text-[10px] text-slate-400 font-sans">{{ $latestCall->created_at->diffForHumans() }}</span>
                                @endif
                            </td>
                            <td class="p-3.5 text-right">
                                @if ($cc->status === 'opted_out' || $cc->contact?->consent_status === 'opted_out')
                                    <span class="text-[11px] font-semibold text-rose-600">Opted Out</span>
                                @else
                                    <button type="button"
                                            @click="rerunContact({{ $cc->contact_id }}, '{{ $cc->contact?->phone }}')"
                                            :disabled="rerunningId === {{ $cc->contact_id }}"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-700 hover:bg-blue-800 disabled:opacity-50 text-white text-[11px] font-bold shadow-xs transition">
                                        <svg class="w-3.5 h-3.5" :class="rerunningId === {{ $cc->contact_id }} ? 'animate-spin' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        <span x-text="rerunningId === {{ $cc->contact_id }} ? 'Dialing...' : 'Rerun Call'"></span>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-6 text-center text-slate-500">No contacts attached to this campaign yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recorded Calls & Training Transcripts -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Recorded Call Transcripts &amp; Training Logs</h2>
                <p class="text-xs text-slate-500 mt-0.5">Historical calls and verified Q&amp;A turns archived from this campaign.</p>
            </div>
            <a href="/api/v1/campaigns/{{ $campaign->id }}/training-export" class="text-xs font-bold text-blue-700 hover:text-blue-900">Download JSONL</a>
        </div>

        @forelse ($campaign->calls->sortByDesc('id') as $call)
            @php
                $cMins = intdiv((int) $call->duration, 60);
                $cSecs = ((int) $call->duration) % 60;
                $cDur = $cMins > 0 ? "{$cMins}m {$cSecs}s" : "{$cSecs}s";
            @endphp
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="font-mono font-bold text-slate-900">Call #{{ $call->id }} ({{ $call->direction === 'inbound' ? $call->caller_phone : $call->callee_phone }})</span>
                    <span class="text-slate-500">{{ ucfirst($call->direction) }} &middot; {{ $call->turns->count() }} turns &middot; {{ $cDur }} &middot; {{ ucfirst(str_replace('_', ' ', $call->status)) }}</span>
                </div>
                @if ($call->turns->isNotEmpty())
                    <div class="space-y-1.5 pt-1 border-t border-slate-200/70">
                        @foreach ($call->turns->sortBy('turn_number') as $turn)
                            <div class="text-xs leading-relaxed">
                                <span class="font-bold {{ $turn->speaker === 'caller' ? 'text-slate-900' : 'text-blue-800' }}">{{ $turn->speaker === 'caller' ? 'Caller' : 'AI Assistant' }}:</span>
                                <span class="text-slate-700">{{ $turn->text }}</span>
                            </div>
                        @endforeach
                    </div>
                @elseif ($call->summary)
                    <p class="text-xs text-slate-700">{{ $call->summary }}</p>
                @endif
            </div>
        @empty
            <p class="text-xs text-slate-500 py-4 text-center">No calls have executed under this campaign yet. Once calls complete, transcripts appear here and in the JSONL training export.</p>
        @endforelse
    </div>

</div>

@push('scripts')
<script>
function campaignDetail(campaignId, initialStatus) {
    return {
        status: initialStatus,
        busy: false,
        rerunningId: null,
        showAddPhone: false,
        addingPhone: false,
        newPhone: '',
        newName: '',
        callAddedNow: true,
        actionError: '',
        async addPhoneNumber() {
            if (!this.newPhone.trim()) return;
            this.addingPhone = true;
            this.actionError = '';
            try {
                const resp = await fetch(`/api/v1/campaigns/${campaignId}/add-phone`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({
                        phone: this.newPhone.trim(),
                        name: this.newName.trim() || null,
                        call_now: this.callAddedNow
                    })
                });
                const data = await resp.json();
                if (!resp.ok) {
                    throw new Error(data.error || data.message || 'Could not add phone number.');
                }
                window.notify(data.message || 'Phone number added.');
                this.newPhone = '';
                this.newName = '';
                this.showAddPhone = false;
                setTimeout(() => window.location.reload(), 900);
            } catch (err) {
                this.actionError = err.message;
                window.notify(err.message, 'error');
            } finally {
                this.addingPhone = false;
            }
        },
        async rerunContact(contactId, phone) {
            this.rerunningId = contactId;
            this.actionError = '';
            try {
                const resp = await fetch(`/api/v1/campaigns/${campaignId}/contacts/${contactId}/rerun`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    }
                });
                const data = await resp.json();
                if (!resp.ok) {
                    throw new Error(data.error || data.message || 'Could not rerun call.');
                }
                window.notify(data.message || `Redialing ${phone} now.`);
                setTimeout(() => window.location.reload(), 1200);
            } catch (err) {
                this.actionError = err.message;
                window.notify(err.message, 'error');
            } finally {
                this.rerunningId = null;
            }
        },
        async toggleStatus(action) {
            this.busy = true;
            this.actionError = '';
            try {
                const resp = await fetch(`/api/v1/campaigns/${campaignId}/${action}`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    }
                });
                const data = await resp.json();
                if (!resp.ok) {
                    throw new Error(data.reason || data.error || data.message || 'Operation failed.');
                }
                this.status = data.data?.status || (action === 'start' ? 'running' : 'paused');
                window.notify(data.message || 'Campaign status updated.');
            } catch (err) {
                this.actionError = err.message;
                window.notify(err.message, 'error');
            } finally {
                this.busy = false;
            }
        }
    };
}
</script>
@endpush
@endsection
