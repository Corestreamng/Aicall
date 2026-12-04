@extends('layouts.admin')

@section('title', 'Privacy & Compliance (NDPA 2023)')

@section('content')
<div class="space-y-6" x-data="complianceConsole()">
    <!-- Header -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm">
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Regulatory Compliance & Data Protection (NDPA 2023)</h1>
        <p class="text-xs text-slate-500 mt-1">Data Subject Access Requests (DSAR), Right to Erasure, and zero-PII tamper-evident audit logs.</p>
    </div>

    <!-- 2 Column Interactive Tools -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- DSAR Export Tool -->
        <section class="p-6 sm:p-8 rounded-2xl bg-white border border-slate-200/90 shadow-sm space-y-5">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">NDPA DSAR Data Export</h2>
                <p class="text-xs text-slate-500 mt-1">Export contact history, lawful basis, and call transcripts under Section 34 Data Subject Rights.</p>
            </div>

            <form @submit.prevent="exportData()" class="space-y-4">
                <div>
                    <label for="dsar-export-phone" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">Citizen Phone Number (E.164)</label>
                    <input id="dsar-export-phone" type="text" x-model="phoneExport" placeholder="+2348031112233" required
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600 font-mono">
                </div>
                <button type="submit" :disabled="exporting" class="w-full py-2.5 px-4 rounded-xl text-xs font-bold bg-blue-700 hover:bg-blue-800 disabled:opacity-50 text-white transition shadow-sm">
                    <span x-text="exporting ? 'Exporting Records...' : 'Export Data Subject Records (JSON)'"></span>
                </button>
            </form>

            <div x-show="exportResult" x-cloak class="mt-4 p-4 bg-slate-50 rounded-xl border border-slate-200 text-xs font-mono max-h-52 overflow-y-auto text-slate-700">
                <pre x-text="JSON.stringify(exportResult, null, 2)"></pre>
            </div>
        </section>

        <!-- Right to Erasure Tool -->
        <section class="p-6 sm:p-8 rounded-2xl bg-white border border-slate-200/90 shadow-sm space-y-5">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Right to Erasure (Permanent Deletion)</h2>
                <p class="text-xs text-slate-500 mt-1">Purge contact PII, anonymize transcripts, remove recordings, and register phone on DNC.</p>
            </div>

            <form @submit.prevent="openErasureConfirm()" class="space-y-4">
                <div>
                    <label for="dsar-delete-phone" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">Citizen Phone Number (E.164)</label>
                    <input id="dsar-delete-phone" type="text" x-model="phoneDelete" placeholder="+2348023334455" required
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-rose-600 font-mono">
                </div>
                <button type="submit" class="w-full py-2.5 px-4 rounded-xl text-xs font-bold bg-rose-700 hover:bg-rose-800 text-white transition shadow-sm">
                    Execute Permanent Erasure
                </button>
            </form>

            <div x-show="deleteResult" x-cloak class="mt-4 p-4 bg-slate-50 rounded-xl border border-rose-200 text-xs font-mono text-emerald-800 font-semibold">
                <pre x-text="JSON.stringify(deleteResult, null, 2)"></pre>
            </div>
        </section>
    </div>

    <!-- Storage Minimization Bar -->
    <div class="p-6 rounded-2xl bg-white border border-slate-200/90 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h3 class="text-sm font-extrabold text-slate-900">Audio Recording Storage Minimization Policy</h3>
            <p class="text-xs text-slate-500 mt-0.5">Raw call audio recordings older than <strong>{{ $retentionDays }} days</strong> are automatically purged under NDPA storage minimization guidelines.</p>
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 self-start md:self-auto">
            Retention Window: {{ $retentionDays }} Days
        </span>
    </div>

    <!-- Zero-PII Compliance Audit Trail -->
    <div class="p-6 sm:p-8 rounded-2xl bg-white border border-slate-200/90 shadow-sm space-y-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">Zero-PII Compliance Audit Trail</h2>
            <p class="text-xs text-slate-500 mt-0.5">All operations are permanently logged using SHA-256 hashes without exposing personal data.</p>
        </div>

        <div tabindex="0" role="region" aria-label="Compliance audit logs" class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-left text-xs text-slate-600">
                <caption class="sr-only">Compliance audit trail records</caption>
                <thead class="bg-slate-50 uppercase text-slate-500 text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th scope="col" class="p-3.5 font-bold">Log Ref</th>
                        <th scope="col" class="p-3.5 font-bold">Statutory Action</th>
                        <th scope="col" class="p-3.5 font-bold">Subject Identifier Hash (SHA-256)</th>
                        <th scope="col" class="p-3.5 font-bold">Execution Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($auditLogs as $log)
                        <tr class="hover:bg-slate-50/70">
                            <td class="p-3.5 font-mono font-bold text-slate-900">#{{ $log->id }}</td>
                            <td class="p-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200 uppercase">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="p-3.5 font-mono text-slate-700 text-[11px] truncate max-w-xs">{{ $log->subject_identifier_hash }}</td>
                            <td class="p-3.5 text-slate-500 tabular-nums">{{ $log->created_at->format('M d, Y H:i:s') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-6 text-center text-slate-500">No audit logs recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Confirmation Dialog for Erasure -->
    <dialog id="confirmErasureDialog" class="cv-dialog" closedby="any" aria-labelledby="confirm-erasure-title">
        <div class="p-6 space-y-4">
            <h1 id="confirm-erasure-title" class="text-base font-extrabold text-slate-900">Confirm Permanent Data Erasure</h1>
            <p class="text-xs text-slate-600 leading-relaxed">
                This action will permanently erase personal data for <strong class="font-mono text-slate-900" x-text="phoneDelete"></strong>, anonymize historical transcripts, and add the number to the Do-Not-Call list.
            </p>
            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2 text-xs">
                <button type="button" autofocus @click="document.getElementById('confirmErasureDialog').close()" class="px-4 py-2 rounded-xl font-bold text-slate-700 bg-slate-100 hover:bg-slate-200">Cancel</button>
                <button type="button" @click="executeErasure()" class="px-5 py-2 rounded-xl font-bold bg-rose-700 hover:bg-rose-800 text-white">Confirm Erasure</button>
            </div>
        </div>
    </dialog>
</div>

@push('scripts')
<script>
function complianceConsole() {
    return {
        phoneExport: '',
        phoneDelete: '',
        exportResult: null,
        deleteResult: null,
        exporting: false,
        async exportData() {
            this.exporting = true;
            try {
                const resp = await fetch('/api/v1/compliance/dsar/export', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                    body: JSON.stringify({ tenant_id: 1, phone: this.phoneExport })
                });
                const data = await resp.json();
                this.exportResult = data;
                window.notify('DSAR export generated.');
            } catch (err) {
                window.notify(err.message, 'error');
            } finally {
                this.exporting = false;
            }
        },
        openErasureConfirm() {
            if (!this.phoneDelete.trim()) return;
            document.getElementById('confirmErasureDialog')?.showModal();
        },
        async executeErasure() {
            document.getElementById('confirmErasureDialog')?.close();
            try {
                const resp = await fetch('/api/v1/compliance/dsar/delete', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                    body: JSON.stringify({ tenant_id: 1, phone: this.phoneDelete, reason: 'Citizen request via admin portal' })
                });
                const data = await resp.json();
                this.deleteResult = data;
                window.notify('Personal data erased and number added to DNC list.');
            } catch (err) {
                window.notify(err.message, 'error');
            }
        }
    };
}
</script>
@endpush
@endsection
