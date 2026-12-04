<!DOCTYPE html>
<html lang="en" class="h-full bg-[#F6F8FB] text-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Operations Center') | CivicVoice Institutional Outreach</title>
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
                    },
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        dialog.cv-dialog {
            padding: 0;
            border: 0;
            border-radius: 1rem;
            background: #ffffff;
            color: #0f172a;
            max-width: min(42rem, calc(100vw - 2rem));
            width: 100%;
            box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.18), 0 0 0 1px rgba(226, 232, 240, 1);
            margin: auto;
        }
        dialog.cv-dialog.cv-dialog-wide {
            max-width: min(56rem, calc(100vw - 2rem));
        }
        dialog.cv-dialog:modal {
            overscroll-behavior: contain;
        }
        dialog.cv-dialog::backdrop {
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(4px);
            overflow: hidden;
            overscroll-behavior: contain;
        }
    </style>
</head>
<body class="min-h-full antialiased font-sans text-slate-800 bg-[#F6F8FB] selection:bg-blue-700 selection:text-white"
      x-data="consoleShell()"
      @keydown.window.meta.k.prevent="openSearch()"
      @keydown.window.ctrl.k.prevent="openSearch()"
      @notify.window="showToast($event.detail)">

    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:rounded-lg focus:bg-blue-700 focus:text-white focus:text-xs focus:font-bold">
        Skip to main content
    </a>

    <div class="min-h-screen flex">
        <!-- Mobile Sidebar Backdrop -->
        <div x-show="sidebarOpen"
             x-cloak
             @click="sidebarOpen = false"
             x-transition:enter="transition-opacity ease-linear duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-40 lg:hidden">
        </div>

        <!-- LEFT SIDEBAR -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed inset-y-0 left-0 z-50 w-72 bg-white border-r border-slate-200/90 flex flex-col transition-transform duration-200 ease-out lg:sticky lg:top-0 lg:h-screen flex-shrink-0">

            <!-- Brand Mark -->
            <div class="h-16 px-5 border-b border-slate-100 flex items-center justify-between flex-shrink-0">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 group focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 rounded-lg">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-700 to-blue-800 flex items-center justify-center text-white shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-extrabold text-[15px] text-slate-900 tracking-tight">CivicVoice</span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-600 border border-slate-200">
                                Suite
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 font-medium leading-none mt-0.5">Institutional Communications</p>
                    </div>
                </a>

                <button type="button" @click="sidebarOpen = false" aria-label="Close navigation menu" class="lg:hidden p-1.5 text-slate-400 hover:text-slate-700 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Turnkey Primary Action Button -->
            <div class="px-4 pt-4 pb-2 flex-shrink-0">
                <a href="{{ route('admin.campaigns.create') }}"
                   class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-700 hover:bg-blue-800 shadow-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Start a Campaign</span>
                </a>
            </div>

            <!-- Statutory Window Indicator -->
            <div class="mx-4 my-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between text-[11px] flex-shrink-0">
                <span class="flex items-center gap-2 font-semibold text-slate-700">
                    <span class="relative flex h-2 w-2">
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span>
                    Calling Window
                </span>
                <span class="font-mono text-slate-600 font-semibold tabular-nums">09:00–18:00 WAT</span>
            </div>

            <!-- Primary Navigation -->
            <nav aria-label="Primary" class="flex-1 overflow-y-auto px-3 py-3 space-y-6">
                <div>
                    <p class="px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">Outreach Operations</p>
                    <ul class="space-y-0.5">
                        <li>
                            <a href="{{ route('admin.dashboard') }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold transition {{ request()->routeIs('admin.dashboard*') ? 'bg-blue-50 text-blue-800 ring-1 ring-blue-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('admin.dashboard*') ? 'text-blue-700' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.campaigns') }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold transition {{ request()->routeIs('admin.campaigns*') ? 'bg-blue-50 text-blue-800 ring-1 ring-blue-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('admin.campaigns*') ? 'text-blue-700' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                                <span>Campaigns</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.contacts') }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold transition {{ request()->routeIs('admin.contacts*') ? 'bg-blue-50 text-blue-800 ring-1 ring-blue-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('admin.contacts*') ? 'text-blue-700' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span>Audience & DNC</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.knowledge') }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold transition {{ request()->routeIs('admin.knowledge*') ? 'bg-blue-50 text-blue-800 ring-1 ring-blue-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('admin.knowledge*') ? 'text-blue-700' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                <span>Knowledge & Restrictions</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <div>
                    <p class="px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">Records & Supervision</p>
                    <ul class="space-y-0.5">
                        <li>
                            <a href="{{ route('admin.calls') }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold transition {{ request()->routeIs('admin.calls*') ? 'bg-blue-50 text-blue-800 ring-1 ring-blue-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('admin.calls*') ? 'text-blue-700' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                                <span>Call Records & Training</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.escalations') }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold transition {{ request()->routeIs('admin.escalations*') ? 'bg-blue-50 text-blue-800 ring-1 ring-blue-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('admin.escalations*') ? 'text-blue-700' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                <span>Inquiries & Triage</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.principals') }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold transition {{ request()->routeIs('admin.principals*') ? 'bg-blue-50 text-blue-800 ring-1 ring-blue-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('admin.principals*') ? 'text-blue-700' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <span>Principals & Voice</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <div>
                    <p class="px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">Governance & Platform</p>
                    <ul class="space-y-0.5">
                        <li>
                            <a href="{{ route('admin.compliance') }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold transition {{ request()->routeIs('admin.compliance*') ? 'bg-blue-50 text-blue-800 ring-1 ring-blue-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('admin.compliance*') ? 'text-blue-700' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                <span>Privacy & Compliance</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.settings') }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-semibold transition {{ request()->routeIs('admin.settings*') ? 'bg-blue-50 text-blue-800 ring-1 ring-blue-200/80' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('admin.settings*') ? 'text-blue-700' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span>System Settings</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Officer Session Footer -->
            <div class="p-4 border-t border-slate-100 bg-slate-50/70 flex-shrink-0">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="h-9 w-9 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-xs font-extrabold text-blue-800 flex-shrink-0">
                            {{ strtoupper(substr(auth()->user()?->name ?? 'BA', 0, 2)) }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900 truncate">{{ auth()->user()?->name ?? 'Operator' }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ auth()->user()?->email }}</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" aria-label="Sign out" class="p-2 text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 rounded-lg transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- MAIN WORKSPACE -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Top Bar -->
            <header class="h-16 bg-white/95 backdrop-blur-sm border-b border-slate-200/90 px-4 sm:px-8 flex items-center justify-between sticky top-0 z-30">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" @click="sidebarOpen = true" aria-label="Open navigation menu" class="lg:hidden p-2 rounded-lg text-slate-500 hover:bg-slate-100">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-medium text-slate-500 truncate">
                        <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-800 transition">Operations</a>
                        <svg class="w-3.5 h-3.5 text-slate-300 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        <span class="text-slate-900 font-bold truncate">@yield('title', 'Dashboard')</span>
                    </nav>
                </div>

                <div class="flex items-center gap-2.5">
                    <!-- Quick Jump / Search Button -->
                    <button type="button" @click="openSearch()"
                            class="hidden sm:inline-flex items-center gap-2.5 px-3 py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs text-slate-500 transition w-56">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Quick jump...</span>
                        <kbd class="ml-auto text-[10px] bg-white border border-slate-200 rounded px-1.5 py-0.5 text-slate-500 font-mono">⌘K</kbd>
                    </button>

                    <!-- Voice Runtime Pill -->
                    <span class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/80">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Voice Engine Active
                    </span>

                    <!-- Public Presentation Link -->
                    <a href="{{ route('landing') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition">
                        <span>Public Portal</span>
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    </a>
                </div>
            </header>

            <!-- Page Body -->
            <main id="main-content" tabindex="-1" class="flex-1 px-4 sm:px-8 py-7 max-w-7xl w-full mx-auto focus:outline-none">
                @if (session('success'))
                    <div role="status" class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-semibold flex items-center gap-3 shadow-sm">
                        <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div role="alert" class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-semibold flex items-center gap-3 shadow-sm">
                        <svg class="w-4 h-4 text-rose-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @yield('content')
            </main>

            <!-- Footer -->
            <footer class="border-t border-slate-200/80 bg-white py-5 px-4 sm:px-8 text-xs text-slate-500 mt-auto">
                <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-slate-800">CivicVoice</span>
                        <span>• Nigeria Data Protection Act (NDPA 2023) & NCC Compliant</span>
                    </div>
                    <div class="flex items-center gap-4 text-[11px]">
                        <span>INEC Window Enforcer: <strong class="text-slate-700">Active</strong></span>
                        <span class="text-slate-300">|</span>
                        <span>Audio Provenance: <strong class="text-slate-700">SHA-256</strong></span>
                        <span class="text-slate-300">|</span>
                        <span>WAT 09:00–18:00</span>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <!-- Global Toast Notification -->
    <div x-show="toast.visible"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-2"
         role="status"
         aria-live="polite"
         class="fixed bottom-5 right-5 z-50 max-w-sm w-full p-4 rounded-xl border shadow-lg flex items-start gap-3 text-xs font-semibold"
         :class="toast.type === 'error' ? 'bg-rose-50 border-rose-200 text-rose-900' : 'bg-white border-slate-200 text-slate-900'">
        <span class="mt-0.5 flex-shrink-0" :class="toast.type === 'error' ? 'text-rose-600' : 'text-emerald-600'">
            <svg x-show="toast.type !== 'error'" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <svg x-show="toast.type === 'error'" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </span>
        <p class="flex-1 leading-relaxed" x-text="toast.message"></p>
        <button type="button" @click="toast.visible = false" aria-label="Dismiss notification" class="text-slate-400 hover:text-slate-700">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <!-- Quick Jump Search Dialog -->
    <dialog id="globalSearchDialog" class="cv-dialog" closedby="any" aria-labelledby="quick-search-title">
        <div class="p-4 border-b border-slate-100 flex items-center gap-3">
            <svg class="w-4 h-4 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <h1 id="quick-search-title" class="sr-only">Quick Console Navigation</h1>
            <input type="search" x-model="searchQuery" autofocus placeholder="Jump to any section (e.g. Start Campaign, Settings, Audience, Knowledge)..."
                   class="flex-1 text-sm text-slate-900 placeholder-slate-400 focus:outline-none">
            <button type="button" @click="closeSearch()" class="px-2 py-1 rounded text-[11px] font-mono text-slate-500 bg-slate-100 hover:bg-slate-200">Esc</button>
        </div>
        <ul class="p-2 max-h-80 overflow-y-auto divide-y divide-slate-50 text-xs">
            <template x-for="item in filteredLinks()" :key="item.url">
                <li>
                    <a :href="item.url" class="flex items-center justify-between px-3 py-2.5 rounded-xl hover:bg-blue-50 hover:text-blue-800 transition">
                        <div>
                            <span class="font-bold text-slate-900 block" x-text="item.title"></span>
                            <span class="text-[11px] text-slate-500" x-text="item.desc"></span>
                        </div>
                        <span class="text-[11px] font-semibold text-blue-700" x-text="item.tag"></span>
                    </a>
                </li>
            </template>
        </ul>
    </dialog>

    <script>
        // Attach the session CSRF token to every same-origin request made by the console.
        (() => {
            const nativeFetch = window.fetch.bind(window);
            const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
            window.fetch = (input, init = {}) => {
                const url = typeof input === 'string' ? input : input.url;
                const sameOrigin = url.startsWith('/') || url.startsWith(window.location.origin);
                if (sameOrigin) {
                    const headers = new Headers(init.headers || {});
                    if (!headers.has('X-CSRF-TOKEN')) headers.set('X-CSRF-TOKEN', token);
                    headers.set('X-Requested-With', 'XMLHttpRequest');
                    init = { ...init, headers, credentials: 'same-origin' };
                }
                return nativeFetch(input, init).then(resp => {
                    if (sameOrigin && (resp.status === 401 || resp.status === 419)) {
                        window.location.href = '{{ route('login') }}';
                    }
                    return resp;
                });
            };
        })();

        function consoleShell() {
            return {
                sidebarOpen: false,
                searchQuery: '',
                toast: { visible: false, message: '', type: 'success', timer: null },
                quickLinks: [
                    { title: 'Start a Campaign', desc: 'Guided 4-step campaign builder: title, audience, knowledge, restrictions & launch', url: '{{ route('admin.campaigns.create') }}', tag: 'Action' },
                    { title: 'Executive Dashboard', desc: 'Overview metrics, active campaigns, and live call simulator', url: '{{ route('admin.dashboard') }}', tag: 'Overview' },
                    { title: 'Campaigns & Training Records', desc: 'Manage campaigns, launch/pause dispatch, and export JSONL records', url: '{{ route('admin.campaigns') }}', tag: 'Campaigns' },
                    { title: 'Audience Directory & DNC', desc: 'Manage contacts, tags, bulk CSV import, and Do-Not-Call list', url: '{{ route('admin.contacts') }}', tag: 'Contacts' },
                    { title: 'Knowledge & Restrictions', desc: 'Approved documents, verbatim facts, and forbidden topics', url: '{{ route('admin.knowledge') }}', tag: 'Knowledge' },
                    { title: 'Call Records & Turn Audit', desc: 'Inspect transcripts, source citations, and provenance watermarks', url: '{{ route('admin.calls') }}', tag: 'Records' },
                    { title: 'Inquiries & Triage Queue', desc: 'Resolve human escalations and promote unanswered questions', url: '{{ route('admin.escalations') }}', tag: 'Triage' },
                    { title: 'Principals & Consented Voice', desc: 'Manage voice consent barriers and run quality benchmarks', url: '{{ route('admin.principals') }}', tag: 'Voice' },
                    { title: 'Privacy & NDPA Compliance', desc: 'Execute Section 34 DSAR exports and right to erasure', url: '{{ route('admin.compliance') }}', tag: 'Legal' },
                    { title: 'System Settings', desc: 'Configure telephony trunks, STT/TTS engines, guardrails, and rules', url: '{{ route('admin.settings') }}', tag: 'Config' }
                ],
                filteredLinks() {
                    const q = this.searchQuery.trim().toLowerCase();
                    if (!q) return this.quickLinks;
                    return this.quickLinks.filter(i => (i.title + ' ' + i.desc + ' ' + i.tag).toLowerCase().includes(q));
                },
                openSearch() {
                    this.searchQuery = '';
                    const dlg = document.getElementById('globalSearchDialog');
                    if (dlg && !dlg.open) dlg.showModal();
                },
                closeSearch() {
                    const dlg = document.getElementById('globalSearchDialog');
                    if (dlg && dlg.open) dlg.close();
                },
                showToast(detail) {
                    clearTimeout(this.toast.timer);
                    this.toast.message = detail?.message || 'Action completed.';
                    this.toast.type = detail?.type || 'success';
                    this.toast.visible = true;
                    this.toast.timer = setTimeout(() => { this.toast.visible = false; }, 5000);
                }
            };
        }

        window.notify = function(message, type = 'success') {
            window.dispatchEvent(new CustomEvent('notify', { detail: { message, type } }));
        };

        // Progressive enhancement light-dismiss fallback for <dialog closedby="any">
        document.addEventListener('DOMContentLoaded', () => {
            if (!('closedBy' in HTMLDialogElement.prototype)) {
                const isOutside = (e, dlg) => {
                    const r = dlg.getBoundingClientRect();
                    return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
                };
                for (const dlg of document.querySelectorAll('dialog[closedby="any"]')) {
                    let pressedOutside = false;
                    dlg.addEventListener('pointerdown', (e) => { pressedOutside = isOutside(e, dlg); });
                    dlg.addEventListener('pointerup', (e) => { if (pressedOutside && isOutside(e, dlg)) dlg.close(); });
                }
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
