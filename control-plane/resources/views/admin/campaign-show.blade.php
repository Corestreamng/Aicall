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

    <!-- Attached Audience Table -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Attached Audience List</h2>
            <span class="text-xs text-slate-500 tabular-nums">{{ $campaign->campaignContacts->count() }} recipients</span>
        </div>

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
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($campaign->campaignContacts as $cc)
                        <tr class="hover:bg-slate-50/70">
                            <td class="p-3.5 font-bold text-slate-900">{{ $cc->contact?->name ?? 'Recipient #' . $cc->contact_id }}</td>
                            <td class="p-3.5 font-mono">{{ $cc->contact?->phone }}</td>
                            <td class="p-3.5">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($cc->contact?->tags ?? [] as $t)
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">{{ $t }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="p-3.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 uppercase">
                                    {{ $cc->status }}
                                </span>
                            </td>
                            <td class="p-3.5 font-mono tabular-nums">{{ $cc->attempts }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-6 text-center text-slate-500">No contacts attached to this campaign yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recorded Calls & Training Transcripts -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Recorded Call Transcripts & Training Logs</h2>
                <p class="text-xs text-slate-500 mt-0.5">Historical calls and verified Q&A turns archived from this campaign.</p>
            </div>
            <a href="/api/v1/campaigns/{{ $campaign->id }}/training-export" class="text-xs font-bold text-blue-700 hover:text-blue-900">Download JSONL</a>
        </div>

        @forelse ($campaign->calls as $call)
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="font-mono font-bold text-slate-900">Call #{{ $call->id }} ({{ $call->callee_phone }})</span>
                    <span class="text-slate-500">{{ $call->turns->count() }} turns • {{ $call->duration }}s • {{ ucfirst($call->status) }}</span>
                </div>
                @if ($call->summary)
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
        actionError: '',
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
