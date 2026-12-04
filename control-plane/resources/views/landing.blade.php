<!DOCTYPE html>
<html lang="en" class="h-full bg-white text-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CivicVoice | Institutional Voice Communications Platform</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-full flex flex-col font-sans antialiased text-slate-800 bg-white selection:bg-blue-700 selection:text-white">

    <!-- Compliance Strip -->
    <div class="bg-blue-800 text-white text-xs py-2 px-4 text-center font-medium">
        <span>Federal Republic of Nigeria • Nigeria Data Protection Act (NDPA 2023) & NCC Compliant Communications</span>
    </div>

    <!-- Header -->
    <header class="border-b border-slate-200/80 bg-white/95 backdrop-blur-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-18 py-4">
                <a href="{{ route('landing') }}" class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-700 flex items-center justify-center text-white shadow-sm">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-extrabold text-lg text-slate-900 tracking-tight">CivicVoice</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-600 border border-slate-200">
                                Suite
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 font-medium">Leadership & Citizen Voice Outreach</p>
                    </div>
                </a>

                <nav aria-label="Primary" class="hidden md:flex items-center gap-8 text-sm font-semibold text-slate-600">
                    <a href="#capabilities" class="hover:text-blue-700 transition">Capabilities</a>
                    <a href="#principals" class="hover:text-blue-700 transition">Active Principal</a>
                    <a href="{{ route('admin.compliance') }}" class="hover:text-blue-700 transition">Compliance</a>
                </nav>

                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.campaigns.create') }}" class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 font-bold text-xs transition">
                        Start a Campaign
                    </a>
                    <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold text-xs shadow-sm transition">
                        <span>Operations Center</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main>
        <!-- Hero Section -->
        <section class="pt-16 pb-20 bg-gradient-to-b from-blue-50/40 via-white to-[#F6F8FB] border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-blue-50 text-blue-800 border border-blue-200 mb-6">
                    <span class="w-2 h-2 rounded-full bg-blue-700"></span>
                    Verified Telephonic Outreach for Leadership & Enterprises
                </div>

                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-slate-900 tracking-tight max-w-4xl mx-auto leading-tight">
                    Authentic Leadership Voice. <br>
                    <span class="text-blue-700">Strictly Verified Facts.</span>
                </h1>

                <p class="mt-6 text-base sm:text-lg text-slate-600 max-w-2xl mx-auto leading-relaxed">
                    Launch structured outbound and inbound phone campaigns in minutes. Speaks in the Principal's consented voice, answers solely from approved documents, and records full call transcripts for continuous improvement.
                </p>

                <div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-4">
                    <a href="{{ route('admin.campaigns.create') }}" class="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold text-sm shadow-sm transition inline-flex items-center justify-center gap-2">
                        <span>Start a Campaign</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                    </a>
                    <a href="{{ route('admin.dashboard') }}" class="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-slate-800 font-bold text-sm shadow-sm transition">
                        Open Operations Center
                    </a>
                </div>

                <!-- Trust Metrics -->
                <div class="mt-16 grid grid-cols-2 md:grid-cols-4 gap-6 max-w-4xl mx-auto pt-10 border-t border-slate-200/80">
                    <div>
                        <span class="block text-2xl sm:text-3xl font-extrabold text-slate-900">Verified</span>
                        <span class="block text-[11px] font-semibold text-slate-500 mt-1 uppercase tracking-wider">Answers From Approved Facts Only</span>
                    </div>
                    <div>
                        <span class="block text-2xl sm:text-3xl font-extrabold text-slate-900">09:00–18:00</span>
                        <span class="block text-[11px] font-semibold text-slate-500 mt-1 uppercase tracking-wider">Statutory Hours (WAT)</span>
                    </div>
                    <div>
                        <span class="block text-2xl sm:text-3xl font-extrabold text-slate-900">5 Languages</span>
                        <span class="block text-[11px] font-semibold text-slate-500 mt-1 uppercase tracking-wider">English, Pidgin, Yoruba, Hausa, Igbo</span>
                    </div>
                    <div>
                        <span class="block text-2xl sm:text-3xl font-extrabold text-emerald-700">NDPA 2023</span>
                        <span class="block text-[11px] font-semibold text-slate-500 mt-1 uppercase tracking-wider">Statutory Privacy Standard</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Key Pillars -->
        <section id="capabilities" class="py-20 bg-[#F6F8FB] border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-14">
                    <h2 class="text-xs font-bold uppercase tracking-widest text-blue-700 mb-2">Institutional Standards</h2>
                    <h3 class="text-3xl font-extrabold text-slate-900">Engineered for Accuracy & Trust</h3>
                    <p class="text-slate-600 mt-3 text-sm leading-relaxed">Built with strict guardrails against misinformation, unverified numbers, and unauthorized voice use.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="p-7 rounded-2xl bg-white border border-slate-200/90 shadow-sm space-y-3">
                        <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-700 border border-blue-100 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </div>
                        <h4 class="text-lg font-bold text-slate-900">Strict Retrieve-Answer-Verify</h4>
                        <p class="text-xs text-slate-600 leading-relaxed">Every reply is verified against approved campaign facts. If unconfirmed, the assistant declines politely and offers a callback.</p>
                    </div>

                    <div class="p-7 rounded-2xl bg-white border border-slate-200/90 shadow-sm space-y-3">
                        <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-100 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 100-6 3 3 0 000 6z"/></svg>
                        </div>
                        <h4 class="text-lg font-bold text-slate-900">Consented Voice Provenance</h4>
                        <p class="text-xs text-slate-600 leading-relaxed">Voice synthesis requires signed written authorization, compliance sign-off, and SHA-256 provenance hashing.</p>
                    </div>

                    <div class="p-7 rounded-2xl bg-white border border-slate-200/90 shadow-sm space-y-3">
                        <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-700 border border-amber-100 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg>
                        </div>
                        <h4 class="text-lg font-bold text-slate-900">Verbatim Numbers Rule</h4>
                        <p class="text-xs text-slate-600 leading-relaxed">Any numerical commitment, road length, budget, or election date spoken on calls must match verified facts verbatim.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Active Principal Showcase (Cohesive Bright Architectural Card) -->
        <section id="principals" class="py-20 bg-white border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="p-8 sm:p-12 rounded-3xl bg-[#F6F8FB] border border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-8 shadow-sm">
                    <div class="space-y-4 max-w-2xl">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                            Principal
                        </span>
                        <h3 class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ $principal?->name ?? 'Your Organisation' }}</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            {{ $principal?->summary ?? 'Register your principal in the Operations Center to begin.' }}
                        </p>
                        <div class="flex flex-wrap gap-4 pt-1 text-xs text-slate-500">
                            <span>Role: <strong class="text-slate-900">{{ $principal?->title_role ?? 'Not set' }}</strong></span>
                            <span class="text-slate-300">|</span>
                            <span>Certified Facts: <strong class="text-slate-900">{{ $totalFacts }} Entries</strong></span>
                            <span class="text-slate-300">|</span>
                            <span>Calls Handled: <strong class="text-slate-900">{{ $totalCalls }}</strong></span>
                        </div>
                    </div>

                    <div class="flex-shrink-0">
                        <a href="{{ route('admin.principals') }}" class="px-6 py-3.5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold text-sm shadow-sm transition inline-flex items-center gap-2">
                            <span>View Principal Mandate</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="py-10 bg-white text-xs text-slate-500 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center justify-between gap-4">
            <div>
                <p class="font-bold text-slate-900 text-sm">CivicVoice Institutional Platform</p>
                <p class="text-xs text-slate-500 mt-0.5">Federal Republic of Nigeria • Subject to lawful basis under NDPA 2023.</p>
            </div>
            <div class="flex items-center gap-6">
                <a href="{{ route('admin.dashboard') }}" class="font-semibold text-blue-700 hover:underline">Operations Center</a>
                <a href="{{ route('admin.compliance') }}" class="font-semibold text-blue-700 hover:underline">Privacy & DSAR</a>
                <a href="{{ route('admin.knowledge') }}" class="font-semibold text-blue-700 hover:underline">Approved Knowledge</a>
            </div>
        </div>
    </footer>

</body>
</html>
