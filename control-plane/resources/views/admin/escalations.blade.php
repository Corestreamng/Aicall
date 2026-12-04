@extends('layouts.admin')

@section('title', 'Inquiries & Triage')

@section('content')
<div class="space-y-6" x-data="triageConsole()">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Citizen Inquiries & Knowledge Gap Triage</h1>
            <p class="text-xs text-slate-500 mt-1">Resolve human callback requests and promote unanswered caller questions into approved knowledge.</p>
        </div>
        <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200 self-start sm:self-auto">
            <button type="button" @click="tab = 'escalations'" :class="tab === 'escalations' ? 'bg-white text-blue-800 font-bold shadow-sm' : 'text-slate-600 hover:text-slate-900 font-medium'" class="px-4 py-2 rounded-lg text-xs transition">Callback Queue ({{ $escalations->count() }})</button>
            <button type="button" @click="tab = 'unanswered'" :class="tab === 'unanswered' ? 'bg-white text-blue-800 font-bold shadow-sm' : 'text-slate-600 hover:text-slate-900 font-medium'" class="px-4 py-2 rounded-lg text-xs transition">Knowledge Gaps ({{ $unanswered->count() }})</button>
        </div>
    </div>

    <!-- TAB 1: ESCALATIONS -->
    <div x-show="tab === 'escalations'" class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm space-y-4">
        <h2 class="text-base font-extrabold text-slate-900">Desk Officer Escalation & Callback Queue</h2>
        <div tabindex="0" role="region" aria-label="Escalations queue table" class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-left text-xs text-slate-600">
                <caption class="sr-only">Citizen callback escalations</caption>
                <thead class="bg-slate-50 uppercase text-slate-500 text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th scope="col" class="p-3.5 font-bold">Ref</th>
                        <th scope="col" class="p-3.5 font-bold">Call Ref</th>
                        <th scope="col" class="p-3.5 font-bold">Reason</th>
                        <th scope="col" class="p-3.5 font-bold">Assigned Officer</th>
                        <th scope="col" class="p-3.5 font-bold">Status</th>
                        <th scope="col" class="p-3.5 font-bold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($escalations as $esc)
                        <tr class="hover:bg-slate-50/70">
                            <td class="p-3.5 font-mono font-bold text-slate-900">#{{ $esc->id }}</td>
                            <td class="p-3.5 font-mono text-blue-700 font-bold">#{{ $esc->call_id }}</td>
                            <td class="p-3.5 text-slate-800 font-medium">{{ ucfirst(str_replace('_', ' ', $esc->reason)) }}</td>
                            <td class="p-3.5 text-slate-600">{{ $esc->assignee?->name ?? 'Unassigned' }}</td>
                            <td class="p-3.5">
                                @if ($esc->resolved_at)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">Resolved</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Pending</span>
                                @endif
                            </td>
                            <td class="p-3.5 text-right">
                                @if (!$esc->resolved_at)
                                    <button type="button" @click="resolveEscalation({{ $esc->id }})" class="px-3 py-1.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-[11px] font-bold transition">
                                        Mark Resolved
                                    </button>
                                @else
                                    <span class="text-[11px] text-slate-400">{{ $esc->resolved_at->format('M d') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-6 text-center text-slate-500">No escalations logged.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 2: UNANSWERED QUESTIONS -->
    <div x-show="tab === 'unanswered'" x-cloak class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm space-y-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">Unanswered Policy Questions Triage</h2>
            <p class="text-xs text-slate-500 mt-0.5">Questions declined because approved facts were missing. Turn them into verified facts for future campaigns.</p>
        </div>

        <div class="space-y-3">
            @forelse ($unanswered as $uq)
                <div class="p-5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <span class="text-sm font-bold text-slate-900 block">"{{ $uq->question }}"</span>
                        <span class="text-xs text-slate-500">
                            Asked <strong class="text-slate-800 tabular-nums">{{ $uq->frequency }} times</strong>
                            • Status: <strong class="text-amber-800">{{ ucfirst($uq->status) }}</strong>
                        </span>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <a href="{{ route('admin.knowledge', ['prefill_question' => $uq->question]) }}"
                           class="px-4 py-2 rounded-xl text-xs font-bold bg-blue-700 hover:bg-blue-800 text-white transition shadow-sm">
                            Add Fact to Knowledge Base
                        </a>
                        @if ($uq->status === 'pending')
                            <button type="button" @click="dismissQuestion({{ $uq->id }})" class="px-3 py-2 rounded-xl text-xs font-bold border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 transition">
                                Dismiss
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-500 text-center py-6">No unanswered questions pending.</p>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
<script>
function triageConsole() {
    return {
        tab: 'escalations',
        async resolveEscalation(id) {
            try {
                const resp = await fetch(`/api/v1/escalations/${id}/resolve`, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                    body: JSON.stringify({ resolution_notes: 'Handled and closed by desk officer via console.' })
                });
                if (!resp.ok) throw new Error('Could not resolve escalation.');
                window.notify('Escalation marked as resolved.');
                setTimeout(() => location.reload(), 500);
            } catch (err) {
                window.notify(err.message, 'error');
            }
        },
        async dismissQuestion(id) {
            try {
                const resp = await fetch(`/api/v1/unanswered-questions/${id}/triage`, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                    body: JSON.stringify({ status: 'dismissed' })
                });
                if (!resp.ok) throw new Error('Could not update status.');
                window.notify('Question dismissed from triage.');
                setTimeout(() => location.reload(), 500);
            } catch (err) {
                window.notify(err.message, 'error');
            }
        }
    };
}
</script>
@endpush
@endsection
