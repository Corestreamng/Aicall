@extends('layouts.admin')

@section('title', 'Policy Knowledge Base & Restrictions')

@section('content')
<div class="space-y-6" x-data="knowledgeConsole()">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Policy Knowledge Base & Certified Facts</h1>
            <p class="text-xs text-slate-500 mt-1">Manage approved documents, exact verbatim facts, and topic restrictions enforced during calls.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" @click="openDialog('addSourceDialog')" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 transition">
                + Ingest Document
            </button>
            <button type="button" @click="openDialog('addRestrictionDialog')" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 transition">
                + Add Restriction
            </button>
            <button type="button" @click="openDialog('addFactDialog')" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-blue-700 hover:bg-blue-800 text-white shadow-sm transition">
                + Add Verified Fact
            </button>
        </div>
    </div>

    <!-- Navigation Sub-Tabs -->
    <div class="flex items-center gap-1 bg-white p-1 rounded-xl border border-slate-200 w-fit shadow-sm">
        <button type="button" @click="tab = 'sources'" :class="tab === 'sources' ? 'bg-blue-700 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'" class="px-4 py-2 rounded-lg text-xs font-bold transition">Official Documents</button>
        <button type="button" @click="tab = 'facts'" :class="tab === 'facts' ? 'bg-blue-700 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'" class="px-4 py-2 rounded-lg text-xs font-bold transition">Structured Facts</button>
        <button type="button" @click="tab = 'forbidden'" :class="tab === 'forbidden' ? 'bg-blue-700 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'" class="px-4 py-2 rounded-lg text-xs font-bold transition">Forbidden Topics ({{ $forbiddenTopics->count() }})</button>
    </div>

    <!-- TAB 1: KNOWLEDGE DOCUMENTS -->
    <div x-show="tab === 'sources'" class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm space-y-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">Ingested Policy Documents & Briefings</h2>
            <p class="text-xs text-slate-500 mt-0.5">Documents undergo token chunking and vectorization before approval for live calls.</p>
        </div>

        <div tabindex="0" role="region" aria-label="Knowledge documents table" class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-left text-xs text-slate-600">
                <caption class="sr-only">Ingested policy knowledge documents</caption>
                <thead class="bg-slate-50 uppercase text-slate-500 text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th scope="col" class="p-3.5 font-bold">Document Title</th>
                        <th scope="col" class="p-3.5 font-bold">Category</th>
                        <th scope="col" class="p-3.5 font-bold">Version</th>
                        <th scope="col" class="p-3.5 font-bold">Chunks</th>
                        <th scope="col" class="p-3.5 font-bold">Status</th>
                        <th scope="col" class="p-3.5 font-bold">Approved By</th>
                        <th scope="col" class="p-3.5 font-bold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($sources as $src)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="p-3.5 font-bold text-slate-900">{{ $src->title }}</td>
                            <td class="p-3.5 uppercase text-slate-500 font-mono text-[11px] font-semibold">{{ $src->type }}</td>
                            <td class="p-3.5 font-mono">v{{ $src->version }}</td>
                            <td class="p-3.5 font-mono text-blue-700 font-bold tabular-nums">{{ $src->chunks->count() }} Chunks</td>
                            <td class="p-3.5">
                                @if ($src->status === 'approved')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">Approved (Live)</span>
                                @elseif ($src->status === 'draft')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Draft</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Archived</span>
                                @endif
                            </td>
                            <td class="p-3.5 text-slate-600">{{ $src->approver?->name ?? 'Pending' }}</td>
                            <td class="p-3.5 text-right space-x-2">
                                @if ($src->status !== 'approved')
                                    <button type="button" @click="sourceAction({{ $src->id }}, 'approve')" class="px-3 py-1.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white font-bold text-[11px] transition">
                                        Approve
                                    </button>
                                @else
                                    <button type="button" @click="sourceAction({{ $src->id }}, 'archive')" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 font-bold text-[11px] transition">
                                        Archive
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-6 text-center text-slate-500">No documents ingested yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 2: STRUCTURED FACTS -->
    <div x-show="tab === 'facts'" x-cloak class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm space-y-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">Certified Facts Registry (Verbatim Numbers Rule)</h2>
            <p class="text-xs text-slate-500 mt-0.5">Exact figures, budgets, and dates verified by compliance that must match verbatim in spoken replies.</p>
        </div>

        <div tabindex="0" role="region" aria-label="Certified facts table" class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-left text-xs text-slate-600">
                <caption class="sr-only">Verified facts registry</caption>
                <thead class="bg-slate-50 uppercase text-slate-500 text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th scope="col" class="p-3.5 font-bold">Fact Key</th>
                        <th scope="col" class="p-3.5 font-bold">Category</th>
                        <th scope="col" class="p-3.5 font-bold">Certified Value (Verbatim)</th>
                        <th scope="col" class="p-3.5 font-bold">Verified By</th>
                        <th scope="col" class="p-3.5 font-bold">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($facts as $fact)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="p-3.5 font-mono font-bold text-blue-700">{{ $fact->key }}</td>
                            <td class="p-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">{{ ucfirst($fact->category) }}</span>
                            </td>
                            <td class="p-3.5 text-slate-900 font-semibold max-w-md">{{ $fact->value }}</td>
                            <td class="p-3.5 text-slate-600">{{ $fact->verifier?->name ?? 'Compliance Officer' }}</td>
                            <td class="p-3.5 text-slate-500">{{ $fact->verified_at?->format('M d, Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-6 text-center text-slate-500">No facts registered yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 3: FORBIDDEN TOPICS -->
    <div x-show="tab === 'forbidden'" x-cloak class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Forbidden Topics & Restriction Protocols</h2>
                <p class="text-xs text-slate-500 mt-0.5">When callers bring up restricted topics, the assistant enforces the prescribed rule immediately.</p>
            </div>
            <button type="button" @click="openDialog('addRestrictionDialog')" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-900 hover:bg-slate-800 text-white transition">
                + Add Restriction
            </button>
        </div>

        <div class="space-y-3">
            @forelse ($forbiddenTopics as $topic)
                <div class="p-5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-sm text-slate-900 flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-rose-600"></span>
                            {{ $topic->topic }}
                        </span>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase font-mono bg-rose-50 text-rose-800 border border-rose-200">
                                Action: {{ $topic->action }}
                            </span>
                            <button type="button" @click="deleteTopic({{ $topic->id }})" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-rose-50 text-[11px] font-semibold text-slate-600 hover:text-rose-700 transition">
                                Remove
                            </button>
                        </div>
                    </div>
                    <div class="text-xs text-slate-700 bg-white p-4 rounded-xl border border-slate-200 leading-relaxed">
                        <span class="text-slate-400 block text-[10px] font-bold uppercase mb-1">Approved Safe Response</span>
                        "{{ $topic->approved_response }}"
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-500 text-center py-6">No forbidden topics configured.</p>
            @endforelse
        </div>
    </div>

    <!-- DIALOG: ADD VERIFIED FACT -->
    <dialog id="addFactDialog" class="cv-dialog" closedby="any" aria-labelledby="add-fact-title">
        <div class="p-6 space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h1 id="add-fact-title" class="text-base font-extrabold text-slate-900">Add Certified Grounding Fact</h1>
                <button type="button" @click="closeDialog('addFactDialog')" aria-label="Close modal" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form @submit.prevent="submitFact()" class="space-y-4 text-xs">
                <div>
                    <label for="f-principal" class="block font-bold text-slate-700 mb-1">Principal</label>
                    <select id="f-principal" x-model.number="newFact.principal_id" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-semibold">
                        @foreach ($principals as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-key" class="block font-bold text-slate-700 mb-1">Fact Parameter Key</label>
                    <input id="f-key" type="text" x-model="newFact.key" autofocus placeholder="e.g. akure_flyover_budget" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-mono">
                </div>
                <div>
                    <label for="f-cat" class="block font-bold text-slate-700 mb-1">Category</label>
                    <select id="f-cat" x-model="newFact.category" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-semibold">
                        <option value="manifesto">Manifesto Pledge</option>
                        <option value="achievement">Official Achievement</option>
                        <option value="service">Government Service</option>
                        <option value="price">Budget / Price</option>
                        <option value="date">Official Date</option>
                        <option value="address">Official Address</option>
                    </select>
                </div>
                <div>
                    <label for="f-val" class="block font-bold text-slate-700 mb-1">Certified Exact Value (Verbatim)</label>
                    <textarea id="f-val" x-model="newFact.value" rows="3" placeholder="e.g. 15.2 billion Naira allocated in the 2027 state budget" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300"></textarea>
                </div>
                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="closeDialog('addFactDialog')" class="px-4 py-2 rounded-xl font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" :disabled="submitting" class="px-5 py-2 rounded-xl font-bold bg-blue-700 hover:bg-blue-800 text-white shadow-sm">Authorize Fact</button>
                </div>
            </form>
        </div>
    </dialog>

    <!-- DIALOG: INGEST POLICY DOCUMENT -->
    <dialog id="addSourceDialog" class="cv-dialog" closedby="any" aria-labelledby="add-source-title">
        <div class="p-6 space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h1 id="add-source-title" class="text-base font-extrabold text-slate-900">Ingest Policy Document</h1>
                <button type="button" @click="closeDialog('addSourceDialog')" aria-label="Close modal" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form @submit.prevent="submitSource()" class="space-y-4 text-xs">
                <div>
                    <label for="s-title" class="block font-bold text-slate-700 mb-1">Document Title</label>
                    <input id="s-title" type="text" x-model="newSource.title" autofocus placeholder="e.g. Ondo State Agrarian Blueprint 2027" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300">
                </div>
                <div>
                    <label for="s-type" class="block font-bold text-slate-700 mb-1">Source Type</label>
                    <select id="s-type" x-model="newSource.type" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-semibold">
                        <option value="document">Official Document</option>
                        <option value="manual_faq">Campaign FAQ</option>
                        <option value="url">Official Gazette URL</option>
                    </select>
                </div>
                <div>
                    <label for="s-body" class="block font-bold text-slate-700 mb-1">Approved Policy Content</label>
                    <textarea id="s-body" x-model="newSource.raw_content" rows="6" placeholder="Paste official text or Q&A briefing..." required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 leading-relaxed"></textarea>
                </div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" x-model="newSource.approve_now" class="rounded border-slate-300 text-blue-700">
                    <span class="font-medium text-slate-700">Approve immediately for live calls</span>
                </label>
                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="closeDialog('addSourceDialog')" class="px-4 py-2 rounded-xl font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" :disabled="submitting" class="px-5 py-2 rounded-xl font-bold bg-blue-700 hover:bg-blue-800 text-white shadow-sm">Chunk & Save</button>
                </div>
            </form>
        </div>
    </dialog>

    <!-- DIALOG: ADD RESTRICTION / FORBIDDEN TOPIC -->
    <dialog id="addRestrictionDialog" class="cv-dialog" closedby="any" aria-labelledby="add-rest-title">
        <div class="p-6 space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h1 id="add-rest-title" class="text-base font-extrabold text-slate-900">Add Topic Restriction</h1>
                <button type="button" @click="closeDialog('addRestrictionDialog')" aria-label="Close modal" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form @submit.prevent="submitTopic()" class="space-y-4 text-xs">
                <div>
                    <label for="ft-topic" class="block font-bold text-slate-700 mb-1">Restricted Topic / Subject</label>
                    <input id="ft-topic" type="text" x-model="newTopic.topic" autofocus placeholder="e.g. Private family business" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300">
                </div>
                <div>
                    <label for="ft-action" class="block font-bold text-slate-700 mb-1">Rule Action</label>
                    <select id="ft-action" x-model="newTopic.action" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 font-semibold">
                        <option value="decline">Decline Politely</option>
                        <option value="escalate">Escalate to Human Officer</option>
                        <option value="end_call">Terminate Call</option>
                    </select>
                </div>
                <div>
                    <label for="ft-resp" class="block font-bold text-slate-700 mb-1">Approved Safe Response</label>
                    <textarea id="ft-resp" x-model="newTopic.approved_response" rows="3" placeholder="What the assistant must state when this topic is raised..." required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300"></textarea>
                </div>
                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="closeDialog('addRestrictionDialog')" class="px-4 py-2 rounded-xl font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                    <button type="submit" :disabled="submitting" class="px-5 py-2 rounded-xl font-bold bg-blue-700 hover:bg-blue-800 text-white shadow-sm">Save Restriction</button>
                </div>
            </form>
        </div>
    </dialog>
</div>

@push('scripts')
<script>
function knowledgeConsole() {
    const prefill = @json($prefillQuestion);
    return {
        tab: prefill ? 'facts' : 'sources',
        submitting: false,
        newFact: {
            principal_id: {{ $principals->first()?->id ?? 1 }},
            key: prefill ? 'faq_' + prefill.toLowerCase().replace(/[^a-z0-9]+/g, '_').slice(0, 24) : '',
            category: 'manifesto',
            value: prefill ? 'Official briefing answer for: ' + prefill : ''
        },
        newSource: { title: '', type: 'document', raw_content: '', approve_now: true },
        newTopic: { principal_id: {{ $principals->first()?->id ?? 1 }}, topic: '', action: 'decline', approved_response: '' },
        init() {
            if (prefill) {
                this.$nextTick(() => this.openDialog('addFactDialog'));
            }
        },
        openDialog(id) { document.getElementById(id)?.showModal(); },
        closeDialog(id) { document.getElementById(id)?.close(); },
        async submitFact() {
            this.submitting = true;
            try {
                const resp = await fetch('/api/v1/facts', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                    body: JSON.stringify(this.newFact)
                });
                const data = await resp.json();
                if (!resp.ok) throw new Error(data.message || 'Could not save fact.');
                this.closeDialog('addFactDialog');
                window.notify('Verified fact registered.');
                setTimeout(() => location.reload(), 500);
            } catch (err) {
                window.notify(err.message, 'error');
                this.submitting = false;
            }
        },
        async submitSource() {
            this.submitting = true;
            try {
                const resp = await fetch('/api/v1/knowledge/sources', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                    body: JSON.stringify({
                        principal_id: {{ $principals->first()?->id ?? 1 }},
                        title: this.newSource.title,
                        type: this.newSource.type,
                        raw_content: this.newSource.raw_content
                    })
                });
                const res = await resp.json();
                if (!resp.ok) throw new Error(res.message || 'Ingestion failed.');
                const sourceId = res.data?.id || res.id;
                if (this.newSource.approve_now && sourceId) {
                    await fetch(`/api/v1/knowledge/sources/${sourceId}/approve`, {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json', 'Accept': 'application/json'}
                    });
                }
                this.closeDialog('addSourceDialog');
                window.notify('Document ingested and processed.');
                setTimeout(() => location.reload(), 500);
            } catch (err) {
                window.notify(err.message, 'error');
                this.submitting = false;
            }
        },
        async sourceAction(id, action) {
            try {
                const resp = await fetch(`/api/v1/knowledge/sources/${id}/${action}`, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'}
                });
                const data = await resp.json();
                if (!resp.ok) throw new Error(data.error || data.message || 'Action failed.');
                window.notify(data.message || 'Document updated.');
                setTimeout(() => location.reload(), 400);
            } catch (err) {
                window.notify(err.message, 'error');
            }
        },
        async submitTopic() {
            this.submitting = true;
            try {
                const resp = await fetch('/api/v1/forbidden-topics', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                    body: JSON.stringify(this.newTopic)
                });
                const data = await resp.json();
                if (!resp.ok) throw new Error(data.message || 'Could not save restriction.');
                this.closeDialog('addRestrictionDialog');
                window.notify('Restriction saved.');
                setTimeout(() => location.reload(), 500);
            } catch (err) {
                window.notify(err.message, 'error');
                this.submitting = false;
            }
        },
        async deleteTopic(id) {
            try {
                const resp = await fetch(`/api/v1/forbidden-topics/${id}`, {
                    method: 'DELETE',
                    headers: {'Accept': 'application/json'}
                });
                if (!resp.ok) throw new Error('Delete failed.');
                window.notify('Restriction removed.');
                setTimeout(() => location.reload(), 400);
            } catch (err) {
                window.notify(err.message, 'error');
            }
        }
    };
}
</script>
@endpush
@endsection
