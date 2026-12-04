@extends('layouts.admin')

@section('title', 'Citizen Directory & DNC')

@section('content')
<div class="space-y-6" x-data="contactsConsole()">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Citizen Directory & Do-Not-Call (DNC) Registry</h1>
            <p class="text-xs text-slate-500 mt-1">Manage segmented tags, bulk CSV uploads, NDPA Lawful Basis records, and instant opt-out enforcement.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" @click="openDialog('bulkCsvDialog')" class="px-4 py-2.5 rounded-xl text-xs font-bold border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 transition">
                Bulk Upload CSV
            </button>
            <button type="button" @click="openDialog('addContactDialog')" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-blue-700 hover:bg-blue-800 text-white shadow-sm transition">
                + Register Citizen
            </button>
        </div>
    </div>

    <!-- Tabs + Search/Tag Filter -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-center gap-1 bg-white p-1 rounded-xl border border-slate-200 w-fit shadow-sm">
            <button type="button" @click="tab = 'contacts'" :class="tab === 'contacts' ? 'bg-blue-700 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'" class="px-4 py-2 rounded-lg text-xs font-bold transition">Citizen Directory</button>
            <button type="button" @click="tab = 'dnc'" :class="tab === 'dnc' ? 'bg-blue-700 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'" class="px-4 py-2 rounded-lg text-xs font-bold transition">Do-Not-Call Registry ({{ $dncList->count() }})</button>
        </div>

        <form method="GET" action="{{ route('admin.contacts') }}" class="flex flex-wrap items-center gap-2">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name, phone, LGA..."
                   class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs w-56 focus:outline-none focus:ring-2 focus:ring-blue-600">
            @if (count($allTags) > 0)
                <select name="tag" onchange="this.form.submit()" aria-label="Filter by tag" class="px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold">
                    <option value="">All Tags</option>
                    @foreach ($allTags as $tag)
                        <option value="{{ $tag }}" {{ request('tag') === $tag ? 'selected' : '' }}>{{ $tag }}</option>
                    @endforeach
                </select>
            @endif
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">Filter</button>
            @if (request()->filled('search') || request()->filled('tag'))
                <a href="{{ route('admin.contacts') }}" class="px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
            @endif
        </form>
    </div>

    <!-- TAB 1: CONTACTS -->
    <div x-show="tab === 'contacts'" class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm space-y-4">
        <h2 class="text-base font-extrabold text-slate-900">Registered Citizen Contacts (NDPA Lawful Basis)</h2>
        <div tabindex="0" role="region" aria-label="Citizen directory table" class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-left text-xs text-slate-600">
                <caption class="sr-only">Registered citizen contacts and consent statuses</caption>
                <thead class="bg-slate-50 uppercase text-slate-500 text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th scope="col" class="p-3.5 font-bold">Constituent</th>
                        <th scope="col" class="p-3.5 font-bold">Phone (E.164)</th>
                        <th scope="col" class="p-3.5 font-bold">Location</th>
                        <th scope="col" class="p-3.5 font-bold">Tags</th>
                        <th scope="col" class="p-3.5 font-bold">Language</th>
                        <th scope="col" class="p-3.5 font-bold">Status</th>
                        <th scope="col" class="p-3.5 font-bold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($contacts as $contact)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="p-3.5 font-bold text-slate-900">{{ $contact->name ?: 'Unnamed Citizen' }}</td>
                            <td class="p-3.5 font-mono text-slate-800">{{ substr($contact->phone, 0, 8) }}***</td>
                            <td class="p-3.5 text-slate-600">{{ $contact->state }} ({{ $contact->lga ?? 'All LGAs' }})</td>
                            <td class="p-3.5">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($contact->tags ?? [] as $t)
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-semibold">{{ $t }}</span>
                                    @empty
                                        <span class="text-slate-400 text-[11px]">None</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="p-3.5 uppercase font-mono text-blue-700 font-bold">{{ $contact->preferred_language }}</td>
                            <td class="p-3.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $contact->consent_status === 'revoked' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200' }}">
                                    {{ ucfirst($contact->consent_status) }}
                                </span>
                            </td>
                            <td class="p-3.5 text-right">
                                @if ($contact->consent_status !== 'revoked')
                                    <button type="button" @click="optOutContact({{ $contact->id }})" class="px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-800 text-[11px] font-bold transition">
                                        Add to DNC
                                    </button>
                                @else
                                    <span class="text-[11px] text-slate-400 font-semibold">Opted Out</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-6 text-center text-slate-500">No contacts matched your criteria.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pt-2">{{ $contacts->links() }}</div>
    </div>

    <!-- TAB 2: DNC REGISTRY -->
    <div x-show="tab === 'dnc'" x-cloak class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm space-y-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">Do-Not-Call (DNC) Registry</h2>
            <p class="text-xs text-slate-500 mt-0.5">Numbers listed here are automatically blocked from all outbound campaigns.</p>
        </div>
        <div tabindex="0" role="region" aria-label="Do not call registry table" class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-left text-xs text-slate-600">
                <caption class="sr-only">Do-Not-Call blocked phone numbers</caption>
                <thead class="bg-slate-50 uppercase text-slate-500 text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th scope="col" class="p-3.5 font-bold">Blocked Phone</th>
                        <th scope="col" class="p-3.5 font-bold">Reason</th>
                        <th scope="col" class="p-3.5 font-bold">Registered At</th>
                        <th scope="col" class="p-3.5 font-bold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($dncList as $dnc)
                        <tr class="hover:bg-slate-50/70">
                            <td class="p-3.5 font-mono font-bold text-rose-800">{{ substr($dnc->phone, 0, 8) }}***</td>
                            <td class="p-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-800 border border-rose-200">{{ $dnc->reason }}</span>
                            </td>
                            <td class="p-3.5 text-slate-500">{{ $dnc->added_at?->format('M d, Y H:i') }}</td>
                            <td class="p-3.5 text-right">
                                <button type="button" @click="removeDnc({{ $dnc->id }})" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-[11px] font-bold transition">
                                    Remove
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-6 text-center text-slate-500">Do-Not-Call registry is currently empty.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL: REGISTER SINGLE CITIZEN -->
    <dialog id="addContactDialog" class="cv-dialog" closedby="any" aria-labelledby="add-contact-title">
        <div class="p-6 space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h1 id="add-contact-title" class="text-base font-extrabold text-slate-900">Register Citizen Contact</h1>
                <button type="button" @click="closeDialog('addContactDialog')" aria-label="Close modal" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form @submit.prevent="addContact()" class="space-y-4 text-xs">
                <div>
                    <label for="c-name" class="block font-bold text-slate-700 mb-1">Full Name</label>
                    <input id="c-name" type="text" x-model="newContact.name" autofocus placeholder="e.g. Chief Adebayo Adeleke" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300">
                </div>
                <div>
                    <label for="c-phone" class="block font-bold text-slate-700 mb-1">Phone Number (E.164 or Local)</label>
                    <input id="c-phone" type="text" x-model="newContact.phone" placeholder="+2348031234567" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-mono">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="c-state" class="block font-bold text-slate-700 mb-1">State</label>
                        <input id="c-state" type="text" x-model="newContact.state" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300">
                    </div>
                    <div>
                        <label for="c-lga" class="block font-bold text-slate-700 mb-1">Local Government Area</label>
                        <input id="c-lga" type="text" x-model="newContact.lga" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300">
                    </div>
                </div>
                <div>
                    <label for="c-tags" class="block font-bold text-slate-700 mb-1">Tags (comma separated)</label>
                    <input id="c-tags" type="text" x-model="newContact.tags" placeholder="e.g. farmers, ondo-south" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="c-lang" class="block font-bold text-slate-700 mb-1">Dialect</label>
                        <select id="c-lang" x-model="newContact.preferred_language" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-semibold">
                            <option value="en">English</option>
                            <option value="yo">Yoruba</option>
                            <option value="pcm">Nigerian Pidgin</option>
                            <option value="ha">Hausa</option>
                            <option value="ig">Igbo</option>
                        </select>
                    </div>
                    <div>
                        <label for="c-basis" class="block font-bold text-slate-700 mb-1">NDPA Lawful Basis</label>
                        <select id="c-basis" x-model="newContact.lawful_basis" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-semibold">
                            <option value="consent">Consent</option>
                            <option value="legitimate_interest">Legitimate Interest</option>
                            <option value="public_interest">Public Task</option>
                        </select>
                    </div>
                </div>
                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="closeDialog('addContactDialog')" class="px-4 py-2 rounded-xl font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" :disabled="submitting" class="px-5 py-2 rounded-xl font-bold bg-blue-700 hover:bg-blue-800 text-white shadow-sm">Save Contact</button>
                </div>
            </form>
        </div>
    </dialog>

    <!-- MODAL: BULK CSV UPLOAD -->
    <dialog id="bulkCsvDialog" class="cv-dialog" closedby="any" aria-labelledby="bulk-csv-title">
        <div class="p-6 space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h1 id="bulk-csv-title" class="text-base font-extrabold text-slate-900">Bulk Import Contacts (CSV)</h1>
                <button type="button" @click="closeDialog('bulkCsvDialog')" aria-label="Close modal" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form @submit.prevent="submitBulkCsv()" class="space-y-4 text-xs">
                <p class="text-slate-500">Headers: <code class="font-mono text-slate-800">name,phone,state,lga,preferred_language,tags</code></p>
                <input type="file" accept=".csv,.txt" @change="loadBulkFile($event)" class="block w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                <textarea x-model="bulkCsvContent" rows="5" placeholder="name,phone,state,lga,preferred_language,tags&#10;Tunde Bakare,08031234567,Ondo,Akure,en,farmers"
                          class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-mono text-xs"></textarea>
                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="closeDialog('bulkCsvDialog')" class="px-4 py-2 rounded-xl font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" :disabled="submitting" class="px-5 py-2 rounded-xl font-bold bg-blue-700 hover:bg-blue-800 text-white shadow-sm">Import Contacts</button>
                </div>
            </form>
        </div>
    </dialog>
</div>

@push('scripts')
<script>
function contactsConsole() {
    return {
        tab: 'contacts',
        submitting: false,
        bulkCsvContent: '',
        newContact: {
            name: '',
            phone: '',
            state: '',
            lga: '',
            tags: '',
            preferred_language: 'en',
            lawful_basis: 'consent'
        },
        openDialog(id) {
            document.getElementById(id)?.showModal();
        },
        closeDialog(id) {
            document.getElementById(id)?.close();
        },
        loadBulkFile(e) {
            const file = e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = ev => { this.bulkCsvContent = ev.target.result || ''; };
            reader.readAsText(file);
        },
        async addContact() {
            this.submitting = true;
            try {
                const resp = await fetch('/api/v1/contacts', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                    body: JSON.stringify({ tenant_id: 1, ...this.newContact })
                });
                const data = await resp.json();
                if (!resp.ok) throw new Error(data.error || data.message || 'Could not save contact.');
                this.closeDialog('addContactDialog');
                window.notify('Citizen contact saved.');
                setTimeout(() => location.reload(), 500);
            } catch (err) {
                window.notify(err.message, 'error');
                this.submitting = false;
            }
        },
        async submitBulkCsv() {
            this.submitting = true;
            try {
                const resp = await fetch('/api/v1/contacts/import-csv', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                    body: JSON.stringify({ tenant_id: 1, csv_content: this.bulkCsvContent, lawful_basis: 'consent' })
                });
                const data = await resp.json();
                if (!resp.ok) throw new Error(data.message || 'Import failed.');
                this.closeDialog('bulkCsvDialog');
                window.notify(data.message || 'Bulk CSV imported.');
                setTimeout(() => location.reload(), 600);
            } catch (err) {
                window.notify(err.message, 'error');
                this.submitting = false;
            }
        },
        async optOutContact(id) {
            try {
                const resp = await fetch(`/api/v1/contacts/${id}/opt-out`, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'}
                });
                const data = await resp.json();
                if (!resp.ok) throw new Error(data.message || 'Failed.');
                window.notify(data.message);
                setTimeout(() => location.reload(), 500);
            } catch (err) {
                window.notify(err.message, 'error');
            }
        },
        async removeDnc(id) {
            try {
                const resp = await fetch(`/api/v1/dnc/${id}`, {
                    method: 'DELETE',
                    headers: {'Accept': 'application/json'}
                });
                const data = await resp.json();
                if (!resp.ok) throw new Error(data.message || 'Failed.');
                window.notify(data.message);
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
