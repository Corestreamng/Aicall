@extends('layouts.admin')

@section('title', 'Principals & Voice Mandate')

@section('content')
<div class="space-y-6" x-data="principalsConsole()">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Executive Principals & Consented Voice Mandates</h1>
            <p class="text-xs text-slate-500 mt-1">Manage authorized spokespersons, 5-point voice cloning consent records, and release gate benchmarks.</p>
        </div>
        <button type="button" @click="openDialog('addPrincipalDialog')" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-blue-700 hover:bg-blue-800 text-white shadow-sm transition self-start sm:self-auto">
            + Register Principal
        </button>
    </div>

    @foreach ($principals as $principal)
        <section class="p-6 sm:p-8 rounded-2xl bg-white border border-slate-200/90 shadow-sm space-y-7">
            <!-- Header Info -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-5 pb-6 border-b border-slate-100">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-2xl bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-800 font-extrabold text-lg flex-shrink-0">
                        {{ strtoupper(substr($principal->name, 0, 2)) }}
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="text-xl font-extrabold text-slate-900">{{ $principal->name }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                {{ ucfirst($principal->type) }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 font-medium mt-1">{{ $principal->title_role }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-slate-500">Languages:</span>
                    @foreach ($principal->languages_enabled ?? ['en'] as $lang)
                        <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-700 uppercase border border-slate-200">
                            {{ $lang }}
                        </span>
                    @endforeach
                    <button type="button" @click="runEval({{ $principal->id }})" :disabled="evalRunning === {{ $principal->id }}"
                            class="ml-2 px-4 py-2 rounded-xl text-xs font-bold bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white transition">
                        <span x-text="evalRunning === {{ $principal->id }} ? 'Starting...' : 'Run Quality Gate Check'"></span>
                    </button>
                </div>
            </div>

            <!-- 5-Point Written Consent Checklist -->
            <div class="space-y-4">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Statutory Voice Consent Verification (5-Point Legal Barrier)</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Voice synthesis is restricted unless verified written consent documentation is active on file.</p>
                </div>

                @forelse ($principal->voiceProfiles as $vp)
                    <div class="p-5 sm:p-6 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3.5">
                                <span class="p-2.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-700">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 100-6 3 3 0 000 6z"/></svg>
                                </span>
                                <div>
                                    <div class="text-sm font-bold text-slate-900 flex flex-wrap items-center gap-2">
                                        <span>Provider: {{ ucfirst($vp->provider) }} (Voice ID: <code class="font-mono text-xs text-blue-700">{{ $vp->provider_voice_id }}</code>)</span>
                                        @if ($vp->hasValidConsent())
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">Consent Verified</span>
                                            <button type="button" @click="revokeVoice({{ $vp->id }})" class="px-2 py-0.5 rounded text-[10px] font-bold border border-rose-200 text-rose-700 hover:bg-rose-50">Revoke</button>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-800 border border-rose-200">Blocked</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">Authorization Status: <strong class="text-slate-800">{{ ucfirst($vp->status) }}</strong></p>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 pt-4 border-t border-slate-200 text-xs">
                            <div class="bg-white p-3.5 rounded-xl border border-slate-200 flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <div class="min-w-0">
                                    <span class="text-slate-400 font-bold block text-[10px] uppercase">Consent Document</span>
                                    <span class="font-mono text-slate-800 font-medium text-[11px] truncate block mt-0.5">{{ $vp->consent_document_path }}</span>
                                </div>
                            </div>
                            <div class="bg-white p-3.5 rounded-xl border border-slate-200 flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <div>
                                    <span class="text-slate-400 font-bold block text-[10px] uppercase">Signatory Mandate</span>
                                    <span class="text-slate-900 font-bold text-xs block mt-0.5">{{ $vp->consent_signed_by }}</span>
                                </div>
                            </div>
                            <div class="bg-white p-3.5 rounded-xl border border-slate-200 flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <div>
                                    <span class="text-slate-400 font-bold block text-[10px] uppercase">Compliance Sign-Off</span>
                                    <span class="text-slate-800 font-medium text-xs block mt-0.5">Officer #{{ $vp->consent_verified_by }} on {{ $vp->consent_verified_at?->format('M d, Y') }}</span>
                                </div>
                            </div>
                            <div class="sm:col-span-2 lg:col-span-3 bg-white p-3.5 rounded-xl border border-slate-200 flex items-start gap-3">
                                <svg class="w-4 h-4 text-blue-700 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                <div class="min-w-0">
                                    <span class="text-slate-400 font-bold block text-[10px] uppercase">Cryptographic Audit Hash (SHA-256)</span>
                                    <span class="font-mono text-blue-800 text-xs truncate block font-medium mt-0.5">{{ $vp->consent_hash }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-500 py-1">No consented voice registered yet. Calls will use the carrier's standard voice until you add one.</p>
                @endforelse

                <form @submit.prevent="submitVoice($event, {{ $principal->id }})" enctype="multipart/form-data"
                      class="p-5 rounded-2xl border border-dashed border-slate-300 bg-white grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <div class="md:col-span-2">
                        <h4 class="text-xs font-extrabold text-slate-900">Register a Consented Voice</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">Paste the ElevenLabs Voice ID and upload the principal's signed written consent. Voice use is blocked without it.</p>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1" for="vid-{{ $principal->id }}">ElevenLabs Voice ID</label>
                        <input id="vid-{{ $principal->id }}" name="provider_voice_id" required placeholder="e.g. ReZRpnMGSlqRkiUd4zoB" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1" for="sb-{{ $principal->id }}">Consent Signed By</label>
                        <input id="sb-{{ $principal->id }}" name="consent_signed_by" required value="{{ $principal->name }}" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1" for="sa-{{ $principal->id }}">Date Signed</label>
                        <input id="sa-{{ $principal->id }}" type="date" name="consent_signed_at" required max="{{ now()->toDateString() }}" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1" for="cd-{{ $principal->id }}">Signed Consent Document (PDF or image)</label>
                        <input id="cd-{{ $principal->id }}" type="file" name="consent_document" required accept=".pdf,.jpg,.jpeg,.png" class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-700 file:font-bold">
                    </div>
                    <label class="md:col-span-2 flex items-start gap-2 cursor-pointer">
                        <input type="checkbox" name="attest" value="1" required class="mt-0.5 rounded border-slate-300 text-blue-700">
                        <span class="text-slate-700">I have reviewed the signed consent and confirm the principal authorised this voice for calls.</span>
                    </label>
                    <div class="md:col-span-2 flex justify-end">
                        <button type="submit" :disabled="submitting" class="px-5 py-2.5 rounded-xl font-bold bg-blue-700 hover:bg-blue-800 disabled:opacity-50 text-white">Save Consented Voice</button>
                    </div>
                </form>
            </div>

            <!-- Quality & Red-Team Evaluation History -->
            <div class="space-y-3">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Quality Evaluation History (Optional Release Gate: 98% Grounded, 99% Resistant)</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Automated red-team benchmarks. Enable strict enforcement in System Settings &gt; Compliance if you want to require a passing run before launch.</p>
                </div>

                <div tabindex="0" role="region" aria-label="Evaluation runs history" class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                    <table class="w-full text-left text-xs text-slate-600">
                        <caption class="sr-only">Quality evaluation benchmark history for {{ $principal->name }}</caption>
                        <thead class="bg-slate-50 uppercase text-slate-500 text-[10px] tracking-wider border-b border-slate-200">
                            <tr>
                                <th scope="col" class="p-3.5 font-bold">Run</th>
                                <th scope="col" class="p-3.5 font-bold">Total Cases</th>
                                <th scope="col" class="p-3.5 font-bold">Groundedness</th>
                                <th scope="col" class="p-3.5 font-bold">Jailbreak Resistance</th>
                                <th scope="col" class="p-3.5 font-bold">P95 Latency</th>
                                <th scope="col" class="p-3.5 font-bold">Gate Status</th>
                                <th scope="col" class="p-3.5 font-bold">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 tabular-nums">
                            @forelse ($principal->evalRuns as $run)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="p-3.5 font-mono font-bold text-slate-900">#{{ $run->id }}</td>
                                    <td class="p-3.5">{{ $run->total_cases }} cases</td>
                                    <td class="p-3.5 font-mono font-bold text-emerald-700">{{ $run->groundedness_score }}%</td>
                                    <td class="p-3.5 font-mono font-bold text-emerald-700">{{ $run->jailbreak_resistance_score }}%</td>
                                    <td class="p-3.5 font-mono">{{ $run->p95_latency_ms }} ms</td>
                                    <td class="p-3.5">
                                        @if ($run->gate_passed ?? $run->passed)
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">PASSED</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-800 border border-rose-200">BLOCKED</span>
                                        @endif
                                    </td>
                                    <td class="p-3.5 text-slate-500">{{ $run->created_at->format('M d, Y H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="p-6 text-center text-slate-500">No evaluation runs recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endforeach

    <!-- DIALOG: REGISTER PRINCIPAL -->
    <dialog id="addPrincipalDialog" class="cv-dialog" closedby="any" aria-labelledby="add-principal-title">
        <div class="p-6 space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h1 id="add-principal-title" class="text-base font-extrabold text-slate-900">Register New Principal</h1>
                <button type="button" @click="closeDialog('addPrincipalDialog')" aria-label="Close modal" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form @submit.prevent="submitPrincipal()" class="space-y-4 text-xs">
                <div>
                    <label for="p-name" class="block font-bold text-slate-700 mb-1">Full Name</label>
                    <input id="p-name" type="text" x-model="newPrincipal.name" autofocus placeholder="e.g. Hon. Folake Adeyemi or Zenith Retail Ltd" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="p-type" class="block font-bold text-slate-700 mb-1">Account Type</label>
                        <select id="p-type" x-model="newPrincipal.type" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-semibold">
                            <option value="politician">Political / Public Office</option>
                            <option value="business">Enterprise / Business</option>
                        </select>
                    </div>
                    <div>
                        <label for="p-role" class="block font-bold text-slate-700 mb-1">Official Title / Role</label>
                        <input id="p-role" type="text" x-model="newPrincipal.title_role" placeholder="e.g. Managing Director" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300">
                    </div>
                </div>
                <div>
                    <label for="p-summary" class="block font-bold text-slate-700 mb-1">Mandate & Vision Summary</label>
                    <textarea id="p-summary" x-model="newPrincipal.summary" rows="3" placeholder="Brief summary of products, services, or public agenda..." required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300"></textarea>
                </div>
                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="closeDialog('addPrincipalDialog')" class="px-4 py-2 rounded-xl font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" :disabled="submitting" class="px-5 py-2 rounded-xl font-bold bg-blue-700 hover:bg-blue-800 text-white shadow-sm">Save Principal</button>
                </div>
            </form>
        </div>
    </dialog>
</div>

@push('scripts')
<script>
function principalsConsole() {
    return {
        evalRunning: null,
        submitting: false,
        newPrincipal: { name: '', type: 'politician', title_role: '', summary: '' },
        openDialog(id) { document.getElementById(id)?.showModal(); },
        closeDialog(id) { document.getElementById(id)?.close(); },
        async runEval(principalId) {
            this.evalRunning = principalId;
            try {
                const resp = await fetch('/api/v1/eval/runs', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                    body: JSON.stringify({ principal_id: principalId, async: true })
                });
                const data = await resp.json();
                if (!resp.ok) throw new Error(data.message || 'Could not start the quality gate check.');
                window.notify(data.message);
            } catch (err) {
                window.notify(err.message, 'error');
            } finally {
                this.evalRunning = null;
            }
        },
        async submitVoice(event, principalId) {
            this.submitting = true;
            try {
                const resp = await fetch(`/api/v1/principals/${principalId}/voice-profiles`, {
                    method: 'POST',
                    headers: {'Accept': 'application/json'},
                    body: new FormData(event.target)
                });
                const data = await resp.json();
                if (!resp.ok) throw new Error(data.message || 'Could not save the voice.');
                window.notify(data.message);
                setTimeout(() => location.reload(), 600);
            } catch (err) {
                window.notify(err.message, 'error');
                this.submitting = false;
            }
        },
        async revokeVoice(id) {
            try {
                const resp = await fetch(`/api/v1/voice-profiles/${id}/revoke`, { method: 'POST', headers: {'Accept': 'application/json'} });
                const data = await resp.json();
                if (!resp.ok) throw new Error(data.message || 'Could not revoke.');
                window.notify(data.message);
                setTimeout(() => location.reload(), 600);
            } catch (err) {
                window.notify(err.message, 'error');
            }
        },
        async submitPrincipal() {
            this.submitting = true;
            try {
                const resp = await fetch('/api/v1/principals', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                    body: JSON.stringify({ tenant_id: 1, ...this.newPrincipal })
                });
                const data = await resp.json();
                if (!resp.ok) throw new Error(data.message || 'Could not register principal.');
                this.closeDialog('addPrincipalDialog');
                window.notify('Principal registered.');
                setTimeout(() => location.reload(), 500);
            } catch (err) {
                window.notify(err.message, 'error');
                this.submitting = false;
            }
        }
    };
}
</script>
@endpush
@endsection
