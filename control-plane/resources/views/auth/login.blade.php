<!DOCTYPE html>
<html lang="en" class="h-full bg-[#F6F8FB] text-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | CivicVoice Institutional Communications</title>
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
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="min-h-full flex flex-col justify-center py-12 sm:px-6 lg:px-8 font-sans antialiased text-slate-800 bg-[#F6F8FB] selection:bg-blue-700 selection:text-white"
>

    <div class="sm:mx-auto sm:w-full sm:max-w-md px-4">
        <div class="flex justify-center">
            <a href="{{ route('landing') }}" class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-blue-700 flex items-center justify-center text-white shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                    </svg>
                </div>
            </a>
        </div>
        <h1 class="mt-4 text-center text-2xl font-extrabold text-slate-900 tracking-tight">
            CivicVoice Operations Portal
        </h1>
        <p class="mt-1 text-center text-xs text-slate-500">
            Institutional Communications & Campaign Control
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md px-4">
        <div class="bg-white py-8 px-6 sm:px-9 shadow-sm border border-slate-200/90 rounded-2xl space-y-6">

            @if ($errors->any())
                <div role="alert" class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 font-semibold">
                    {{ $errors->first() }}
                </div>
            @endif

            @if (session('success'))
                <div role="status" class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4 text-xs">
                @csrf

                <div>
                    <label for="email" class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">Official Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:bg-white font-medium">
                </div>

                <div>
                    <label for="password" class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">Security Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:bg-white font-mono">
                </div>

                <div class="flex items-center pt-1">
                    <input id="remember" name="remember" type="checkbox" checked class="h-4 w-4 text-blue-700 focus:ring-blue-600 border-slate-300 rounded">
                    <label for="remember" class="ml-2 block text-xs text-slate-600 font-medium">Keep signed in on this device</label>
                </div>

                <button type="submit" class="w-full flex justify-center py-3 px-4 rounded-xl text-xs font-bold bg-blue-700 hover:bg-blue-800 text-white shadow-sm transition">
                    Sign In to Operations Console
                </button>
            </form>

            <div class="text-center pt-1">
                <a href="{{ route('landing') }}" class="text-xs font-semibold text-blue-700 hover:underline">Back to Public Presentation</a>
            </div>
        </div>
    </div>
</body>
</html>
