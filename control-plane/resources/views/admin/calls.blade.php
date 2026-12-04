@extends('layouts.admin')

@section('title', 'Call Records & Audit')

@section('content')
<div class="space-y-6" x-data="{ activeCall: null }">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Citizen Call Records & Quality Audit</h1>
            <p class="text-xs text-slate-500 mt-1">Inspect recorded conversations, spoken turn citations, provenance watermarks, and archived training logs.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.calls', ['flagged' => 1]) }}" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ request()->boolean('flagged') ? 'bg-rose-50 border border-rose-200 text-rose-800' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                Flagged Only
            </a>
            <a href="{{ route('admin.calls') }}" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ !request()->boolean('flagged') ? 'bg-blue-50 border border-blue-200 text-blue-800' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                All Records
            </a>
        </div>
    </div>

    <!-- Calls List -->
    <div class="space-y-4">
        @forelse ($calls as $call)
            <article class="p-6 rounded-2xl bg-white border {{ $call->flagged ? 'border-rose-300' : 'border-slate-200/90' }} shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="font-mono font-extrabold text-slate-900 text-sm">Call #{{ $call->id }}</span>
                        <span class="px-2.5 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-100 text-slate-700 border border-slate-200">
                            {{ $call->direction }}
                        </span>
                        @if ($call->flagged)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-800 border border-rose-200">
                                Safety Intercepted
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                Quality Verified
                            </span>
                        @endif
                        @if ($call->campaign)
                            <a href="{{ route('admin.campaigns.show', $call->campaign) }}" class="text-xs font-semibold text-blue-700 hover:underline">
                                {{ $call->campaign->name }}
                            </a>
                        @endif
                    </div>
                    <div class="text-xs text-slate-500 flex flex-wrap items-center gap-4 tabular-nums">
                        <span>Citizen: <strong class="text-slate-800 font-mono">{{ substr($call->callee_phone, 0, 8) }}***</strong></span>
                        <span>Duration: <strong class="text-slate-800">{{ $call->duration }}s</strong></span>
                        <span>Recorded: <strong class="text-slate-800">{{ $call->created_at->format('M d, H:i') }}</strong></span>
                    </div>
                </div>

                @if ($call->summary)
                    <div class="text-xs text-slate-700 bg-slate-50 p-4 rounded-xl border border-slate-200/80 leading-relaxed">
                        <span class="text-slate-400 uppercase font-bold text-[10px] block mb-1 tracking-wider">Call Summary</span>
                        {{ $call->summary }}
                    </div>
                @endif

                <div>
                    <button type="button" @click="activeCall = (activeCall === {{ $call->id }} ? null : {{ $call->id }})"
                            :aria-expanded="activeCall === {{ $call->id }}"
                            class="text-xs font-bold text-blue-700 hover:text-blue-900 inline-flex items-center gap-1.5 transition">
                        <svg class="w-4 h-4 transition-transform" :class="activeCall === {{ $call->id }} ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        <span x-text="activeCall === {{ $call->id }} ? 'Hide Turn Transcript' : 'Inspect {{ $call->turns->count() }} Spoken Turns & Verifications'"></span>
                    </button>

                    <div x-show="activeCall === {{ $call->id }}" x-cloak class="mt-4 pt-4 border-t border-slate-100 space-y-3">
                        @foreach ($call->turns as $turn)
                            <div class="p-4 rounded-xl {{ $turn->speaker === 'agent' ? 'bg-blue-50/50 border border-blue-200/80 sm:ml-6' : 'bg-slate-50 border border-slate-200/80 sm:mr-6' }}">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] mb-1.5">
                                    <span class="font-bold uppercase {{ $turn->speaker === 'agent' ? 'text-blue-800' : 'text-slate-600' }}">
                                        Turn {{ $turn->turn_number }} • {{ ucfirst($turn->speaker) }}
                                    </span>
                                    @if ($turn->watermark_signature)
                                        <span class="text-[10px] font-mono text-slate-700 bg-white px-2 py-0.5 rounded border border-slate-200 inline-flex items-center gap-1.5">
                                            <svg class="w-3 h-3 text-blue-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                            Watermark: {{ substr($turn->watermark_signature, 0, 8) }}...
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-800 leading-relaxed">{{ $turn->text }}</p>

                                @if ($turn->verification_result)
                                    <div class="mt-2.5 pt-2 border-t border-blue-100 flex items-center gap-2 text-[11px]">
                                        <span class="text-slate-500 font-medium">Policy Verification:</span>
                                        <span class="font-bold text-emerald-700">Corroborated (Grounded)</span>
                                    </div>
                                @endif

                                @if (!empty($turn->guardrail_events))
                                    <div class="mt-2.5 pt-2 border-t border-rose-100 text-[11px] text-rose-800 font-mono font-medium">
                                        Guardrail Event: {{ json_encode($turn->guardrail_events) }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </article>
        @empty
            <div class="p-12 rounded-2xl bg-white border border-slate-200 text-center text-xs text-slate-500">
                No call records found.
            </div>
        @endforelse
    </div>

    <div class="pt-2">{{ $calls->links() }}</div>
</div>
@endsection
