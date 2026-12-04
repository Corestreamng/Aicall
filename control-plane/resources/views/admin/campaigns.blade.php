@extends('layouts.admin')

@section('title', 'Outreach Campaigns')

@section('content')
<div class="space-y-6" x-data="campaignsHub()">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Outreach Campaigns & Records</h1>
            <p class="text-xs text-slate-500 mt-1">Launch new campaigns, manage calling hours (09:00–18:00 WAT), and export records for system training.</p>
        </div>
        <a href="{{ route('admin.campaigns.create') }}"
           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold bg-blue-700 hover:bg-blue-800 text-white shadow-sm transition self-start sm:self-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            <span>Start a Campaign</span>
        </a>
    </div>

    <!-- Inline Error Alert -->
    <div x-show="errorBanner" x-cloak role="alert" class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-semibold flex items-center justify-between gap-4">
        <span x-text="errorBanner"></span>
        <button type="button" @click="errorBanner = ''" class="text-rose-700 font-bold hover:underline">Dismiss</button>
    </div>

    <!-- Campaigns List -->
    <div class="grid grid-cols-1 gap-5">
        @forelse ($campaigns as $camp)
            <article class="p-6 sm:p-8 rounded-2xl bg-white border border-slate-200/90 shadow-sm space-y-5">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="text-lg font-extrabold text-slate-900">
                                <a href="{{ route('admin.campaigns.show', $camp) }}" class="hover:text-blue-700 transition">{{ $camp->name }}</a>
                            </h2>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $camp->status === 'running' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                                {{ ucfirst($camp->status) }}
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600 uppercase border border-slate-200">
                                {{ strtoupper($camp->direction) }}
                            </span>
                            @if ($camp->retained_for_training)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                    Training Archive Active
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500">
                            Principal: <strong class="text-slate-800">{{ $camp->principal->name }}</strong>
                            <span class="mx-1.5 text-slate-300">|</span>
                            {{ $camp->objective }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <a href="{{ route('admin.campaigns.show', $camp) }}"
                           class="px-4 py-2 rounded-xl text-xs font-bold border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 transition">
                            Open Record & Training Log
                        </a>
                        @if ($camp->status === 'running')
                            <button type="button" @click="toggleCampaign({{ $camp->id }}, 'pause')" :disabled="busyId === {{ $camp->id }}"
                                    class="px-4 py-2 rounded-xl text-xs font-bold bg-amber-600 hover:bg-amber-700 disabled:opacity-50 text-white transition shadow-sm">
                                Pause Dispatch
                            </button>
                        @else
                            <button type="button" @click="toggleCampaign({{ $camp->id }}, 'start')" :disabled="busyId === {{ $camp->id }}"
                                    class="px-4 py-2 rounded-xl text-xs font-bold bg-blue-700 hover:bg-blue-800 disabled:opacity-50 text-white transition shadow-sm">
                                Launch Campaign
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Parameters Grid -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200/80 text-xs">
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase tracking-wider">Calling Window</span>
                        <span class="text-slate-900 font-bold block mt-0.5 tabular-nums">{{ $camp->calling_window['start_time'] ?? '09:00' }}–{{ $camp->calling_window['end_time'] ?? '18:00' }} WAT</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase tracking-wider">Audience & Calls</span>
                        <span class="text-slate-900 font-bold block mt-0.5 tabular-nums">{{ $camp->campaign_contacts_count }} Contacts • {{ $camp->calls_count }} Calls</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase tracking-wider">Spoken Dialect</span>
                        <span class="text-slate-900 font-bold uppercase block mt-0.5">{{ $camp->language }} (Fallback: {{ $camp->fallback_language ?? 'None' }})</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase tracking-wider">Electoral Compliance</span>
                        <span class="text-emerald-700 font-bold block mt-0.5">INEC & NDPA Verified</span>
                    </div>
                </div>

                <!-- Opening Script -->
                <div class="space-y-1.5">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Opening Script (Mandatory AI Disclosure & Opt-Out Notice)</span>
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-xs text-slate-800 font-mono leading-relaxed">
                        "{{ $camp->script_opening }}"
                    </div>
                </div>
            </article>
        @empty
            <div class="p-12 rounded-2xl bg-white border border-slate-200 text-center space-y-3">
                <p class="text-sm font-bold text-slate-900">No campaigns created yet</p>
                <p class="text-xs text-slate-500">Click below to set up your first campaign in four guided steps.</p>
                <a href="{{ route('admin.campaigns.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold bg-blue-700 hover:bg-blue-800 text-white">
                    Start a Campaign
                </a>
            </div>
        @endforelse
    </div>
</div>

@push('scripts')
<script>
function campaignsHub() {
    return {
        busyId: null,
        errorBanner: '',
        async toggleCampaign(id, action) {
            this.busyId = id;
            this.errorBanner = '';
            try {
                const resp = await fetch(`/api/v1/campaigns/${id}/${action}`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    }
                });
                const data = await resp.json();
                if (!resp.ok) {
                    throw new Error(data.reason || data.error || data.message || 'Unable to update campaign.');
                }
                window.notify(data.message || 'Campaign updated.');
                setTimeout(() => window.location.reload(), 500);
            } catch (err) {
                this.errorBanner = err.message;
                window.notify(err.message, 'error');
            } finally {
                this.busyId = null;
            }
        }
    };
}
</script>
@endpush
@endsection
