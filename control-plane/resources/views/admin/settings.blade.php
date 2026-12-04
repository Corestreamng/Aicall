@extends('layouts.admin')

@section('title', 'System Settings')

@php
    $groups = [
        'telephony' => ['Telephony', "Africa's Talking voice line used for inbound and outbound calls."],
        'speech' => ['Voice Engine', 'ElevenLabs consented voice (speaking) and caller transcription (listening).'],
        'llm' => ['AI Model', 'The model that writes grounded answers. Required for live conversations.'],
        'general' => ['Organisation', 'Platform identity, timezone and default language.'],
        'compliance' => ['Compliance', 'Calling window, NDPA retention and opt-out rules.'],
        'security' => ['Voice Consent & Security', 'Consent barrier and audio watermarking.'],
        'supervision' => ['Alerts', 'Where escalations and safety alerts are sent.'],
    ];
    $status = \App\Support\Integrations::status();
@endphp

@section('content')
<div x-data="{ tab: 'telephony' }" class="space-y-6">

    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">System Settings</h1>
            <p class="text-xs text-slate-500 mt-1">Connect your live providers. Secret keys are stored on the server and never shown again after saving.</p>
        </div>
        <div class="flex flex-wrap gap-2 text-[11px] font-bold">
            <span class="px-2.5 py-1 rounded-lg border {{ $status['telephony'] ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">Telephony: {{ $status['telephony'] ? 'Connected' : 'Not configured' }}</span>
            <span class="px-2.5 py-1 rounded-lg border {{ $status['voice'] ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">Voice: {{ $status['voice'] ? 'Connected' : 'Not configured' }}</span>
            <span class="px-2.5 py-1 rounded-lg border {{ $status['ai'] ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">AI Model: {{ $status['ai'] ? 'Connected' : 'Not configured' }}</span>
        </div>
    </div>

    <!-- Africa's Talking webhook URLs -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm space-y-3">
        <h2 class="text-sm font-extrabold text-slate-900">Africa's Talking Number Setup</h2>
        <p class="text-xs text-slate-500">In your Africa's Talking dashboard, open <strong>Voice &gt; Phone Numbers</strong>, edit {{ \App\Support\Integrations::get('africas_talking_phone_number', 'your number') }} and paste these two URLs.</p>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Callback URL</span>
                <code class="font-mono text-slate-900 break-all">{{ \App\Support\Integrations::voiceCallbackUrl() }}</code>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Events URL</span>
                <code class="font-mono text-slate-900 break-all">{{ \App\Support\Integrations::eventsCallbackUrl() }}</code>
            </div>
        </div>
    </div>

    <div class="bg-white border border-slate-200/90 rounded-2xl p-1.5 shadow-sm overflow-x-auto">
        <div class="flex items-center gap-1 min-w-max">
            @foreach ($groups as $key => [$label, $desc])
                @if (!empty($groupedSettings[$key]))
                    <button type="button" @click="tab = '{{ $key }}'"
                            :class="tab === '{{ $key }}' ? 'bg-blue-700 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'"
                            class="px-4 py-2.5 rounded-xl text-xs font-bold transition">{{ $label }}</button>
                @endif
            @endforeach
        </div>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" autocomplete="off">
        @csrf

        @foreach ($groups as $key => [$label, $desc])
            @if (!empty($groupedSettings[$key]))
                <section x-show="tab === '{{ $key }}'" x-cloak class="bg-white rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-sm">
                    <div class="border-b border-slate-100 pb-4 mb-6">
                        <h2 class="text-base font-extrabold text-slate-900">{{ $label }}</h2>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $desc }}</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        @foreach ($groupedSettings[$key] as $s)
                            @php $id = 'set-' . $s['key']; @endphp
                            @if ($s['type'] === 'boolean')
                                <label for="{{ $id }}" class="md:col-span-2 flex items-start justify-between gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                                    <span>
                                        <span class="block text-xs font-bold text-slate-900">{{ $s['label'] }}</span>
                                        <span class="block text-[11px] text-slate-500 mt-0.5">{{ $s['description'] }}</span>
                                    </span>
                                    <input id="{{ $id }}" type="checkbox" name="settings[{{ $s['key'] }}]" value="1" {{ $s['value'] ? 'checked' : '' }} class="mt-1 h-4 w-4 rounded border-slate-300 text-blue-700">
                                </label>
                            @else
                                <div class="{{ strlen((string) $s['raw_value']) > 80 ? 'md:col-span-2' : '' }}">
                                    <label for="{{ $id }}" class="block text-xs font-bold text-slate-700 mb-1.5">{{ $s['label'] }}</label>
                                    @if ($s['type'] === 'secret')
                                        <input id="{{ $id }}" type="password" name="settings[{{ $s['key'] }}]" value="" autocomplete="new-password"
                                               placeholder="{{ !empty($s['raw_value']) ? 'Saved - leave blank to keep current key' : 'Not set' }}"
                                               class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-xs font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                                    @elseif (strlen((string) $s['raw_value']) > 80)
                                        <textarea id="{{ $id }}" name="settings[{{ $s['key'] }}]" rows="3" class="w-full rounded-xl border border-slate-300 bg-slate-50 p-3 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">{{ $s['raw_value'] }}</textarea>
                                    @else
                                        <input id="{{ $id }}" type="{{ in_array($s['type'], ['integer', 'float']) ? 'number' : 'text' }}" {{ $s['type'] === 'float' ? 'step=0.01' : '' }}
                                               name="settings[{{ $s['key'] }}]" value="{{ $s['raw_value'] }}"
                                               class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                                    @endif
                                    @if ($s['description'])
                                        <p class="text-[11px] text-slate-500 mt-1">{{ $s['description'] }}</p>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach

        <div class="mt-6 flex items-center justify-between p-4 bg-white border border-slate-200 rounded-2xl shadow-sm">
            <span class="text-xs text-slate-500">Every change is recorded in the compliance audit trail.</span>
            <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-700 hover:bg-blue-800 shadow-sm transition">Save Settings</button>
        </div>
    </form>
</div>
@endsection
