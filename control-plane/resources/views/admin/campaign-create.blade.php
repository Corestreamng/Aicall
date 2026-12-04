@extends('layouts.admin')

@section('title', 'Start a Campaign')

@section('content')
<div class="max-w-5xl mx-auto space-y-6" x-data="campaignWizard()">

    <!-- Page Header -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-widest text-blue-700 mb-1">Guided Campaign Builder</p>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Start a New Campaign</h1>
            <p class="text-xs text-slate-500 mt-1">Follow the four steps below to configure your title, audience, approved knowledge, and guardrails.</p>
        </div>
        <a href="{{ route('admin.campaigns') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition self-start sm:self-auto">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            <span>All Campaigns</span>
        </a>
    </div>

    <!-- Stepper Bar -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-3 shadow-sm">
        <ol class="grid grid-cols-2 lg:grid-cols-4 gap-2">
            <template x-for="(label, idx) in ['1. Title & Mandate', '2. Select Audience', '3. Knowledge & Facts', '4. Restrictions & Launch']" :key="idx">
                <li>
                    <button type="button" @click="step = idx + 1"
                            class="w-full text-left px-4 py-3 rounded-xl border transition flex items-center justify-between gap-2"
                            :class="step === idx + 1 ? 'bg-blue-50 border-blue-200 text-blue-900' : (step > idx + 1 ? 'bg-emerald-50/60 border-emerald-200/80 text-emerald-900' : 'bg-white border-transparent text-slate-500 hover:bg-slate-50')">
                        <span class="text-xs font-bold" x-text="label"></span>
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-extrabold flex-shrink-0"
                              :class="step === idx + 1 ? 'bg-blue-700 text-white' : (step > idx + 1 ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-500')">
                            <span x-show="step <= idx + 1" x-text="idx + 1"></span>
                            <svg x-show="step > idx + 1" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </span>
                    </button>
                </li>
            </template>
        </ol>
    </div>

    <!-- Validation / Error Alert -->
    <div x-show="errorMsg" x-cloak role="alert" class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-semibold flex items-start gap-3">
        <svg class="w-4 h-4 text-rose-600 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span x-text="errorMsg"></span>
    </div>

    <!-- STEP 1: TITLE & MANDATE -->
    <section x-show="step === 1" class="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="text-base font-extrabold text-slate-900">Campaign Title & Principal</h2>
            <p class="text-xs text-slate-500 mt-0.5">Name your campaign, choose who the assistant represents, and verify the opening disclosure.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="md:col-span-2">
                <label for="camp-title" class="block text-xs font-bold text-slate-700 mb-1.5">Campaign Title <span class="text-rose-600">*</span></label>
                <input id="camp-title" type="text" x-model="form.name" placeholder="e.g. Ondo South Rural Roads & Solar Initiative Briefing"
                       class="w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-300 text-sm font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:bg-white transition">
            </div>

            <div>
                <label for="camp-principal" class="block text-xs font-bold text-slate-700 mb-1.5">Principal / Spokesperson</label>
                <select id="camp-principal" x-model.number="form.principal_id" @change="updateScriptForPrincipal()"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    @foreach ($principals as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} ({{ ucfirst($p->type) }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="camp-language" class="block text-xs font-bold text-slate-700 mb-1.5">Primary Spoken Language</label>
                <select id="camp-language" x-model="form.language"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <option value="en">English (Official)</option>
                    <option value="pcm">Nigerian Pidgin</option>
                    <option value="yo">Yoruba</option>
                    <option value="ha">Hausa</option>
                    <option value="ig">Igbo</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="camp-objective" class="block text-xs font-bold text-slate-700 mb-1.5">Campaign Goal / Objective</label>
                <input id="camp-objective" type="text" x-model="form.objective" placeholder="e.g. Inform agrarian communities about new solar minigrids and answer questions"
                       class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:bg-white">
            </div>

            <div>
                <label for="camp-start" class="block text-xs font-bold text-slate-700 mb-1.5">Calling Window Start (WAT)</label>
                <input id="camp-start" type="time" x-model="form.start_time"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            <div>
                <label for="camp-end" class="block text-xs font-bold text-slate-700 mb-1.5">Calling Window End (WAT)</label>
                <input id="camp-end" type="time" x-model="form.end_time"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            <div class="md:col-span-2">
                <div class="flex items-center justify-between mb-1.5">
                    <label for="camp-opening" class="block text-xs font-bold text-slate-700">Opening Greeting (Mandatory AI Disclosure & Opt-Out)</label>
                    <span class="text-[11px] font-semibold" :class="disclosureValid() ? 'text-emerald-700' : 'text-amber-700'"
                          x-text="disclosureValid() ? 'Compliant: States AI identity & opt-out' : 'Must mention AI and how to say stop'"></span>
                </div>
                <textarea id="camp-opening" x-model="form.script_opening" rows="3"
                          class="w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-300 text-xs font-mono text-slate-900 leading-relaxed focus:outline-none focus:ring-2 focus:ring-blue-600 focus:bg-white"></textarea>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 flex justify-end">
            <button type="button" @click="goStep(2)"
                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-700 hover:bg-blue-800 shadow-sm transition">
                <span>Next: Select Audience</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </button>
        </div>
    </section>

    <!-- STEP 2: SELECT AUDIENCE -->
    <section x-show="step === 2" x-cloak class="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Select Campaign Audience</h2>
                <p class="text-xs text-slate-500 mt-0.5">Add a single number, paste a list, upload a CSV file, or pick from saved records & tags. You can combine multiple methods.</p>
            </div>
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-blue-50 border border-blue-200 text-xs font-bold text-blue-900 tabular-nums flex-shrink-0">
                <span x-text="audienceTotalEstimate()"></span>
                <span>Estimated Recipients</span>
            </div>
        </div>

        <!-- Audience Input Method Tabs -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 bg-slate-100/80 p-1.5 rounded-xl border border-slate-200/80">
            <button type="button" @click="audienceMode = 'single'"
                    :class="audienceMode === 'single' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3 py-2.5 rounded-lg text-xs font-bold transition text-center">
                Single Number
            </button>
            <button type="button" @click="audienceMode = 'list'"
                    :class="audienceMode === 'list' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3 py-2.5 rounded-lg text-xs font-bold transition text-center">
                Paste Number List
            </button>
            <button type="button" @click="audienceMode = 'bulk'"
                    :class="audienceMode === 'bulk' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3 py-2.5 rounded-lg text-xs font-bold transition text-center">
                Upload Bulk CSV
            </button>
            <button type="button" @click="audienceMode = 'records'"
                    :class="audienceMode === 'records' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3 py-2.5 rounded-lg text-xs font-bold transition text-center">
                From Records & Tags
            </button>
        </div>

        <!-- Mode A: Single Number -->
        <div x-show="audienceMode === 'single'" class="p-5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="aud-single-phone" class="block text-xs font-bold text-slate-700 mb-1.5">Phone Number (Local or E.164)</label>
                    <input id="aud-single-phone" type="text" x-model="form.single_phone" placeholder="+2348031234567 or 08031234567"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
                <div>
                    <label for="aud-single-name" class="block text-xs font-bold text-slate-700 mb-1.5">Recipient Name (Optional)</label>
                    <input id="aud-single-name" type="text" x-model="form.single_name" placeholder="e.g. Chief Adebayo"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
            </div>
            <p class="text-[11px] text-slate-500">Nigerian 11-digit numbers (0803...) are automatically normalized to +234 and checked against Do-Not-Call records.</p>
        </div>

        <!-- Mode B: Paste List of Numbers -->
        <div x-show="audienceMode === 'list'" x-cloak class="p-5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
            <div class="flex items-center justify-between">
                <label for="aud-list" class="block text-xs font-bold text-slate-700">Paste Phone Numbers (one per line or separated by commas)</label>
                <span class="text-[11px] font-bold text-blue-700 tabular-nums" x-text="parsedListCount() + ' numbers detected'"></span>
            </div>
            <textarea id="aud-list" x-model="form.pasted_numbers" rows="5"
                      placeholder="+2348031112233&#10;08023334455&#10;08055556677"
                      class="w-full px-4 py-3 rounded-xl bg-white border border-slate-300 text-xs font-mono text-slate-900 leading-relaxed focus:outline-none focus:ring-2 focus:ring-blue-600"></textarea>
        </div>

        <!-- Mode C: Upload Bulk CSV -->
        <div x-show="audienceMode === 'bulk'" x-cloak class="p-6 rounded-xl bg-slate-50 border border-slate-200/80 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-xs font-bold text-slate-900">Upload Bulk Contact Sheet (CSV or TXT)</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Columns supported: <code class="font-mono text-slate-700">name, phone, state, lga, preferred_language, tags</code></p>
                </div>
                <button type="button" @click="downloadSampleCsv()" class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-[11px] font-bold text-slate-700 transition self-start">
                    Download Sample CSV
                </button>
            </div>

            <label class="flex flex-col items-center justify-center p-6 rounded-xl border-2 border-dashed border-slate-300 bg-white hover:border-blue-500 cursor-pointer transition">
                <svg class="w-7 h-7 text-slate-400 mb-2" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                <span class="text-xs font-bold text-slate-800" x-text="csvFileName ? 'Loaded: ' + csvFileName : 'Click to choose a CSV file from your computer'"></span>
                <span class="text-[11px] text-slate-500 mt-1">All numbers are checked against NDPA consent & Do-Not-Call lists automatically.</span>
                <input type="file" accept=".csv,.txt" @change="handleCsvUpload($event)" class="sr-only">
            </label>

            <div x-show="form.csv_content" x-cloak class="text-[11px] text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3.5 py-2 font-semibold flex items-center justify-between">
                <span x-text="csvRowCount() + ' data rows ready for import and campaign attachment.'"></span>
                <button type="button" @click="form.csv_content = ''; csvFileName = ''" class="text-rose-700 hover:underline font-bold">Clear</button>
            </div>
        </div>

        <!-- Mode D: Select from Records & Tags -->
        <div x-show="audienceMode === 'records'" x-cloak class="space-y-4">
            <!-- Tags Selector -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-800">Select Entire Groups by Tag</span>
                    <span class="text-[11px] text-slate-500">Click tags to include all matching consented contacts</span>
                </div>
                <div class="flex flex-wrap gap-2">
                    @forelse ($allTags as $tag)
                        <button type="button" @click="toggleTag('{{ $tag }}')"
                                :class="form.selected_tags.includes('{{ $tag }}') ? 'bg-blue-700 text-white border-blue-700' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'"
                                class="px-3 py-1.5 rounded-lg border text-xs font-semibold transition">
                            {{ $tag }}
                        </button>
                    @empty
                        <span class="text-xs text-slate-500">No contact tags registered yet.</span>
                    @endforelse
                </div>
            </div>

            <!-- Individual Contact Records Table -->
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <div class="p-3 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <input type="search" x-model="recordFilter" placeholder="Filter records by name, phone, LGA, or tag..."
                           class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs w-full sm:w-72 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <div class="flex items-center gap-2 text-xs">
                        <button type="button" @click="selectAllVisibleContacts()" class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 font-semibold text-slate-700">Select All</button>
                        <button type="button" @click="form.selected_contact_ids = []" class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 font-semibold text-slate-600">Clear</button>
                    </div>
                </div>
                <div class="max-h-64 overflow-y-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] uppercase tracking-wider text-slate-500 sticky top-0 border-b border-slate-200">
                            <tr>
                                <th scope="col" class="p-3 w-10">Pick</th>
                                <th scope="col" class="p-3">Contact</th>
                                <th scope="col" class="p-3">Phone</th>
                                <th scope="col" class="p-3">Location</th>
                                <th scope="col" class="p-3">Tags</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="c in filteredRecords()" :key="c.id">
                                <tr class="hover:bg-slate-50 cursor-pointer" @click="toggleContact(c.id)">
                                    <td class="p-3">
                                        <input type="checkbox" :checked="form.selected_contact_ids.includes(c.id)" @click.stop="toggleContact(c.id)"
                                               class="rounded border-slate-300 text-blue-700 focus:ring-blue-600">
                                    </td>
                                    <td class="p-3 font-bold text-slate-900" x-text="c.name || 'Unnamed Recipient'"></td>
                                    <td class="p-3 font-mono text-slate-600" x-text="c.phone"></td>
                                    <td class="p-3 text-slate-600" x-text="(c.lga || '') + (c.state ? ', ' + c.state : '')"></td>
                                    <td class="p-3">
                                        <div class="flex flex-wrap gap-1">
                                            <template x-for="t in (c.tags || [])" :key="t">
                                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold" x-text="t"></span>
                                            </template>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Combined Audience Summary -->
        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-4 text-slate-600">
                <span>Single number: <strong class="text-slate-900" x-text="form.single_phone.trim() ? '1' : '0'"></strong></span>
                <span>Pasted list: <strong class="text-slate-900" x-text="parsedListCount()"></strong></span>
                <span>Bulk CSV rows: <strong class="text-slate-900" x-text="csvRowCount()"></strong></span>
                <span>Selected records: <strong class="text-slate-900" x-text="form.selected_contact_ids.length"></strong></span>
                <span>Tag groups: <strong class="text-slate-900" x-text="form.selected_tags.length"></strong></span>
            </div>
            <div class="flex items-center gap-2">
                <label for="aud-tag-label" class="text-[11px] font-semibold text-slate-600">Tag new contacts as:</label>
                <input id="aud-tag-label" type="text" x-model="form.audience_tag_label" placeholder="e.g. dec-outreach"
                       class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-xs w-36">
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
            <button type="button" @click="step = 1" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">Back</button>
            <button type="button" @click="goStep(3)" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-700 hover:bg-blue-800 shadow-sm transition">
                <span>Next: Knowledge & Facts</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </button>
        </div>
    </section>

    <!-- STEP 3: CAMPAIGN KNOWLEDGE -->
    <section x-show="step === 3" x-cloak class="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="text-base font-extrabold text-slate-900">Campaign Knowledge & Approved Information</h2>
            <p class="text-xs text-slate-500 mt-0.5">Provide the information the assistant can speak about. Anything outside this approved knowledge triggers a polite decline.</p>
        </div>

        <!-- Custom Knowledge Input -->
        <div>
            <label for="camp-knowledge" class="block text-xs font-bold text-slate-700 mb-1.5">Enter Campaign Information / Briefing Text</label>
            <textarea id="camp-knowledge" x-model="form.custom_knowledge_text" rows="6"
                      placeholder="Paste or type exact talking points, program benefits, dates, eligibility rules, or office locations..."
                      class="w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-300 text-xs text-slate-900 leading-relaxed focus:outline-none focus:ring-2 focus:ring-blue-600 focus:bg-white"></textarea>
            <p class="text-[11px] text-slate-500 mt-1">Automatically chunked, vectorized, and approved for immediate grounding on this campaign.</p>
        </div>

        <!-- Inline Exact Numbers / Key Facts -->
        <div class="space-y-3 p-5 rounded-xl bg-slate-50 border border-slate-200/80">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-bold text-slate-900">Key Figures & Exact Facts (Verbatim Numbers Rule)</h3>
                    <p class="text-[11px] text-slate-500">Add specific budgets, dates, or targets so the system enforces exact wording.</p>
                </div>
                <button type="button" @click="form.inline_facts.push({ key: '', category: 'service', value: '' })"
                        class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-xs font-bold text-slate-800 transition">
                    + Add Fact Row
                </button>
            </div>

            <template x-for="(fact, idx) in form.inline_facts" :key="idx">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                    <input type="text" x-model="fact.key" placeholder="Fact label (e.g. clinic_fee)" class="sm:col-span-3 px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-mono">
                    <select x-model="fact.category" class="sm:col-span-3 px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-semibold">
                        <option value="service">Service</option>
                        <option value="manifesto">Manifesto</option>
                        <option value="price">Budget / Price</option>
                        <option value="date">Official Date</option>
                        <option value="address">Address</option>
                    </select>
                    <input type="text" x-model="fact.value" placeholder="Exact verified value (e.g. Free across all 18 LGAs)" class="sm:col-span-5 px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs">
                    <button type="button" @click="form.inline_facts.splice(idx, 1)" aria-label="Remove fact row" class="sm:col-span-1 p-2 text-slate-400 hover:text-rose-600">
                        <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </template>
        </div>

        <!-- Link Existing Approved Documents -->
        @if ($sources->count() > 0)
            <div class="space-y-2.5">
                <span class="block text-xs font-bold text-slate-700">Also Include Existing Approved Knowledge Documents</span>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach ($sources as $src)
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer transition">
                            <input type="checkbox" value="{{ $src->id }}" x-model.number="form.existing_source_ids" class="mt-0.5 rounded border-slate-300 text-blue-700 focus:ring-blue-600">
                            <div class="text-xs">
                                <span class="font-bold text-slate-900 block">{{ $src->title }}</span>
                                <span class="text-[11px] text-slate-500">{{ strtoupper($src->type) }} • {{ $src->chunks->count() }} Chunks</span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
            <button type="button" @click="step = 2" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">Back</button>
            <button type="button" @click="goStep(4)" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-700 hover:bg-blue-800 shadow-sm transition">
                <span>Next: Restrictions & Launch</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </button>
        </div>
    </section>

    <!-- STEP 4: RESTRICTIONS, RECORD RETENTION & LAUNCH -->
    <section x-show="step === 4" x-cloak class="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="text-base font-extrabold text-slate-900">Restrictions, Training Archive & Launch</h2>
            <p class="text-xs text-slate-500 mt-0.5">Define topics the assistant must avoid, retain transcripts for system training, and launch your campaign.</p>
        </div>

        <!-- Core Guardrail Switches -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <label class="flex items-start justify-between gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                <div>
                    <span class="text-xs font-bold text-slate-900 block">Strict Knowledge-Only Lock</span>
                    <span class="text-[11px] text-slate-500 mt-0.5 block">Politely decline and offer callback when asked unconfirmed questions.</span>
                </div>
                <input type="checkbox" x-model="form.restrictions.strict_knowledge_only" class="mt-1 h-4 w-4 rounded border-slate-300 text-blue-700">
            </label>

            <label class="flex items-start justify-between gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                <div>
                    <span class="text-xs font-bold text-slate-900 block">Verbatim Numbers Rule</span>
                    <span class="text-[11px] text-slate-500 mt-0.5 block">Block any figure, price, or metric not copied verbatim from approved facts.</span>
                </div>
                <input type="checkbox" x-model="form.restrictions.verbatim_numbers_rule" class="mt-1 h-4 w-4 rounded border-slate-300 text-blue-700">
            </label>

            <label class="flex items-start justify-between gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                <div>
                    <span class="text-xs font-bold text-slate-900 block">Anti-Defamation & Neutrality Guard</span>
                    <span class="text-[11px] text-slate-500 mt-0.5 block">Refuse attempts to criticize opponents or violate principal stance.</span>
                </div>
                <input type="checkbox" x-model="form.restrictions.anti_defamation" class="mt-1 h-4 w-4 rounded border-slate-300 text-blue-700">
            </label>

            <label class="flex items-start justify-between gap-4 p-4 rounded-xl bg-blue-50/70 border border-blue-200 cursor-pointer">
                <div>
                    <span class="text-xs font-bold text-blue-950 block">Keep Campaign Record for Future Training</span>
                    <span class="text-[11px] text-blue-800 mt-0.5 block">Archive call transcripts, verified Q&As, and JSONL logs to improve future campaigns.</span>
                </div>
                <input type="checkbox" x-model="form.retained_for_training" class="mt-1 h-4 w-4 rounded border-blue-400 text-blue-700">
            </label>
        </div>

        <!-- Custom Forbidden Topics / Never-Discuss Rules -->
        <div class="space-y-3 p-5 rounded-xl bg-slate-50 border border-slate-200/80">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-bold text-slate-900">Topic Restrictions ("Never Discuss")</h3>
                    <p class="text-[11px] text-slate-500">Specify restricted subjects and what the assistant should say or do if asked.</p>
                </div>
                <button type="button" @click="form.forbidden_topics.push({ topic: '', action: 'decline', approved_response: '' })"
                        class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-xs font-bold text-slate-800 transition">
                    + Add Restriction
                </button>
            </div>

            <template x-for="(ft, idx) in form.forbidden_topics" :key="idx">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                    <input type="text" x-model="ft.topic" placeholder="Restricted topic (e.g. campaign donations)" class="sm:col-span-4 px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-semibold">
                    <select x-model="ft.action" class="sm:col-span-2 px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-semibold">
                        <option value="decline">Decline</option>
                        <option value="escalate">Escalate</option>
                        <option value="end_call">End Call</option>
                    </select>
                    <input type="text" x-model="ft.approved_response" placeholder="Approved deflection response (optional)" class="sm:col-span-5 px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs">
                    <button type="button" @click="form.forbidden_topics.splice(idx, 1)" aria-label="Remove restriction" class="sm:col-span-1 p-2 text-slate-400 hover:text-rose-600">
                        <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </template>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="camp-notes" class="block text-xs font-bold text-slate-700 mb-1.5">Additional Behavioral Restrictions</label>
                <input id="camp-notes" type="text" x-model="form.restrictions.custom_notes" placeholder="e.g. Always address elders respectfully; keep answers under 20 seconds."
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs">
            </div>
            <div>
                <label for="camp-training-notes" class="block text-xs font-bold text-slate-700 mb-1.5">Training Record Label / Purpose</label>
                <input id="camp-training-notes" type="text" x-model="form.training_notes" placeholder="e.g. Q4 rural outreach benchmark dataset"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-xs">
            </div>
        </div>

        <!-- Pre-Launch Summary -->
        <div class="p-5 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
            <div>
                <span class="text-[11px] font-bold uppercase text-slate-400 block">Campaign Title</span>
                <span class="font-bold text-slate-900 mt-0.5 block truncate" x-text="form.name || 'Untitled Campaign'"></span>
            </div>
            <div>
                <span class="text-[11px] font-bold uppercase text-slate-400 block">Audience Estimate</span>
                <span class="font-bold text-blue-700 mt-0.5 block tabular-nums" x-text="audienceTotalEstimate() + ' Recipients'"></span>
            </div>
            <div>
                <span class="text-[11px] font-bold uppercase text-slate-400 block">Knowledge Sources</span>
                <span class="font-bold text-slate-900 mt-0.5 block" x-text="(form.existing_source_ids.length + (form.custom_knowledge_text.trim() ? 1 : 0)) + ' Briefing(s)'"></span>
            </div>
            <div>
                <span class="text-[11px] font-bold uppercase text-slate-400 block">Training Archive</span>
                <span class="font-bold mt-0.5 block" :class="form.retained_for_training ? 'text-emerald-700' : 'text-slate-600'"
                      x-text="form.retained_for_training ? 'Retained (JSONL)' : 'Disabled'"></span>
            </div>
        </div>

        <!-- Actions -->
        <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3">
            <button type="button" @click="step = 3" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 w-full sm:w-auto">Back</button>
            <div class="flex flex-col sm:flex-row items-center gap-3 w-full sm:w-auto">
                <button type="button" @click="submitCampaign(false)" :disabled="submitting"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition">
                    Save as Draft
                </button>
                <button type="button" @click="submitCampaign(true)" :disabled="submitting"
                        class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-blue-700 hover:bg-blue-800 disabled:opacity-50 text-xs font-bold text-white shadow-sm transition inline-flex items-center justify-center gap-2">
                    <span x-text="submitting ? 'Launching Campaign...' : 'Launch Campaign Now'"></span>
                </button>
            </div>
        </div>
    </section>

</div>

@push('scripts')
<script>
function campaignWizard() {
    const contacts = @json($contacts);
    const principals = @json($principals->map(fn($p) => ['id' => $p->id, 'name' => $p->name]));

    return {
        step: 1,
        audienceMode: 'single',
        recordFilter: '',
        csvFileName: '',
        submitting: false,
        errorMsg: '',
        contacts: contacts,
        principals: principals,
        form: {
            principal_id: principals[0]?.id || 1,
            name: '',
            objective: '',
            language: 'en',
            fallback_language: 'yo',
            start_time: '09:00',
            end_time: '18:00',
            max_concurrency: 5,
            script_opening: `Hello, this is an AI assistant calling on behalf of ${principals[0]?.name || 'the Principal'}. This call may be recorded for quality. You can say stop at any time to opt out.`,
            single_phone: '',
            single_name: '',
            pasted_numbers: '',
            csv_content: '',
            selected_contact_ids: [],
            selected_tags: [],
            audience_tag_label: '',
            existing_source_ids: @json($sources->pluck('id')->take(1)->values()),
            custom_knowledge_text: '',
            inline_facts: [
                { key: '', category: 'service', value: '' }
            ],
            restrictions: {
                strict_knowledge_only: true,
                verbatim_numbers_rule: true,
                anti_defamation: true,
                custom_notes: ''
            },
            forbidden_topics: [
                { topic: '', action: 'decline', approved_response: '' }
            ],
            retained_for_training: true,
            training_notes: ''
        },

        updateScriptForPrincipal() {
            const p = this.principals.find(x => x.id === this.form.principal_id);
            if (p) {
                this.form.script_opening = `Hello, this is an AI assistant calling on behalf of ${p.name}. This call may be recorded for quality. You can say stop at any time to opt out.`;
            }
        },

        disclosureValid() {
            const s = (this.form.script_opening || '').toLowerCase();
            return (s.includes('ai') || s.includes('artificial intelligence')) && (s.includes('stop') || s.includes('opt out'));
        },

        goStep(next) {
            this.errorMsg = '';
            if (this.step === 1 && !this.form.name.trim()) {
                this.errorMsg = 'Please enter a Campaign Title before continuing.';
                return;
            }
            this.step = next;
        },

        parsedListCount() {
            if (!this.form.pasted_numbers.trim()) return 0;
            return this.form.pasted_numbers.split(/[\r\n,;]+/).map(x => x.trim()).filter(Boolean).length;
        },

        csvRowCount() {
            if (!this.form.csv_content.trim()) return 0;
            const lines = this.form.csv_content.trim().split(/\r\n|\r|\n/).filter(Boolean);
            return Math.max(0, lines.length - 1);
        },

        filteredRecords() {
            const q = this.recordFilter.trim().toLowerCase();
            if (!q) return this.contacts;
            return this.contacts.filter(c => {
                const hay = [c.name, c.phone, c.lga, c.state, ...(c.tags || [])].join(' ').toLowerCase();
                return hay.includes(q);
            });
        },

        toggleContact(id) {
            const idx = this.form.selected_contact_ids.indexOf(id);
            if (idx >= 0) this.form.selected_contact_ids.splice(idx, 1);
            else this.form.selected_contact_ids.push(id);
        },

        selectAllVisibleContacts() {
            const visibleIds = this.filteredRecords().map(c => c.id);
            this.form.selected_contact_ids = Array.from(new Set([...this.form.selected_contact_ids, ...visibleIds]));
        },

        toggleTag(tag) {
            const idx = this.form.selected_tags.indexOf(tag);
            if (idx >= 0) this.form.selected_tags.splice(idx, 1);
            else this.form.selected_tags.push(tag);
        },

        audienceTotalEstimate() {
            let total = 0;
            if (this.form.single_phone.trim()) total += 1;
            total += this.parsedListCount();
            total += this.csvRowCount();

            const chosenIds = new Set(this.form.selected_contact_ids);
            if (this.form.selected_tags.length > 0) {
                for (const c of this.contacts) {
                    const cTags = c.tags || [];
                    if (this.form.selected_tags.some(t => cTags.includes(t))) {
                        chosenIds.add(c.id);
                    }
                }
            }
            return total + chosenIds.size;
        },

        handleCsvUpload(event) {
            const file = event.target.files[0];
            if (!file) return;
            this.csvFileName = file.name;
            const reader = new FileReader();
            reader.onload = (e) => {
                this.form.csv_content = e.target.result || '';
            };
            reader.readAsText(file);
        },

        downloadSampleCsv() {
            const csv = "name,phone,state,lga,preferred_language,tags\nEngr. Dayo Adeleke,+2348031112233,Ondo,Akure South,yo,\"civic-leaders,akure\"\nMrs. Folashade Bakare,08023334455,Ondo,Owo,en,\"healthcare-workers\"\n";
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'sample-campaign-audience.csv';
            a.click();
            URL.revokeObjectURL(url);
        },

        async submitCampaign(launchNow) {
            this.errorMsg = '';
            if (!this.form.name.trim()) {
                this.step = 1;
                this.errorMsg = 'Campaign Title is required.';
                return;
            }
            this.submitting = true;
            try {
                const payload = {
                    ...this.form,
                    inline_facts: this.form.inline_facts.filter(f => f.value && f.value.trim() !== ''),
                    forbidden_topics: this.form.forbidden_topics.filter(ft => ft.topic && ft.topic.trim() !== ''),
                    launch_now: launchNow
                };

                const resp = await fetch('/api/v1/campaigns/wizard', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify(payload)
                });
                const data = await resp.json();
                if (!resp.ok) {
                    throw new Error(data.message || data.reason || data.error || 'Could not create campaign.');
                }
                if (data.activation_warning) {
                    window.notify('Saved in records, launch pending: ' + data.activation_warning, 'error');
                } else {
                    window.notify(data.message || 'Campaign saved successfully.');
                }
                setTimeout(() => {
                    window.location.href = data.redirect_url || '/campaigns';
                }, 700);
            } catch (err) {
                this.errorMsg = err.message;
                this.submitting = false;
            }
        }
    };
}
</script>
@endpush
@endsection
