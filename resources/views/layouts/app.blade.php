<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CitizenEnrollment VC — Walt.id Demo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .json-block { font-family: 'Courier New', monospace; font-size: 0.75rem; }
        details > summary { cursor: pointer; user-select: none; }
        details[open] > summary { margin-bottom: 0.5rem; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">

    {{-- Top Nav --}}
    <nav class="bg-white border-b border-gray-200 shadow-sm">
        <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between gap-4">

            {{-- Logo --}}
            <div class="flex items-center gap-3 shrink-0">
                <span class="text-2xl">🌾</span>
                <div>
                    <h1 class="font-bold text-gray-800 leading-tight">CitizenEnrollment VC Demo</h1>
                    <p class="text-xs text-gray-500">Walt.id · SD-JWT VC · OID4VCI · OID4VP</p>
                </div>
            </div>

            {{-- Page navigation --}}
            <div class="flex gap-1 bg-gray-100 rounded-xl p-1">
                <a href="{{ route('demo.issuer') }}"
                   class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all
                       {{ request()->routeIs('demo.issuer')
                           ? 'bg-white text-indigo-700 shadow-sm font-semibold'
                           : 'text-gray-500 hover:text-gray-800 hover:bg-white/60' }}">
                    🏛️ Issuer
                </a>
                <a href="{{ route('demo.holder') }}"
                   class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all
                       {{ request()->routeIs('demo.holder')
                           ? 'bg-white text-indigo-700 shadow-sm font-semibold'
                           : 'text-gray-500 hover:text-gray-800 hover:bg-white/60' }}">
                    👨🏾‍🌾 Holder
                </a>
                <a href="{{ route('demo.verifier') }}"
                   class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all
                       {{ request()->routeIs('demo.verifier')
                           ? 'bg-white text-indigo-700 shadow-sm font-semibold'
                           : 'text-gray-500 hover:text-gray-800 hover:bg-white/60' }}">
                    🏦 Verifier
                </a>
            </div>

            {{-- Reset --}}
            <form method="POST" action="{{ route('demo.reset') }}"
                  onsubmit="return confirm('Remettre tous les étapes à zéro ?')"
                  class="shrink-0">
                @csrf
                <button type="submit"
                    class="text-sm text-red-600 border border-red-300 hover:bg-red-50 px-3 py-1.5 rounded-md transition">
                    🔄 Reset
                </button>
            </form>

        </div>
    </nav>

    {{-- Trust Triangle Banner --}}
    <div class="max-w-5xl mx-auto px-4 mt-6">
        <div class="bg-indigo-50 border border-indigo-200 rounded-xl p-4 flex flex-wrap gap-4 items-center justify-around text-center text-sm">
            <a href="{{ route('demo.issuer') }}"
               class="group transition-opacity {{ request()->routeIs('demo.issuer') ? 'opacity-100' : 'opacity-50 hover:opacity-100' }}">
                <div class="text-2xl">🏛️</div>
                <div class="font-semibold text-indigo-800 group-hover:underline">Issuer</div>
                <div class="text-xs text-indigo-500">Direction de l'État Civil</div>
            </a>
            <div class="text-indigo-300 text-xl font-bold hidden sm:block">⟶ OID4VCI ⟶</div>
            <a href="{{ route('demo.holder') }}"
               class="group transition-opacity {{ request()->routeIs('demo.holder') ? 'opacity-100' : 'opacity-50 hover:opacity-100' }}">
                <div class="text-2xl">🧑🏾</div>
                <div class="font-semibold text-indigo-800 group-hover:underline">Holder</div>
                <div class="text-xs text-indigo-500">Moustapha Karingama · Wallet</div>
            </a>
            <div class="text-indigo-300 text-xl font-bold hidden sm:block">⟶ OID4VP ⟶</div>
            <a href="{{ route('demo.verifier') }}"
               class="group transition-opacity {{ request()->routeIs('demo.verifier') ? 'opacity-100' : 'opacity-50 hover:opacity-100' }}">
                <div class="text-2xl">🏢</div>
                <div class="font-semibold text-indigo-800 group-hover:underline">Verifier</div>
                <div class="text-xs text-indigo-500">Service Public / Administration</div>
            </a>
        </div>
    </div>

    {{-- Main Content --}}
    <main class="max-w-5xl mx-auto px-4 py-8">
        @yield('content')
    </main>

    <footer class="text-center text-xs text-gray-400 pb-8">
        Walt.id Community Stack · did:key · Ed25519 · SD-JWT VC (IETF) · CitizenEnrollment
    </footer>
</body>
</html>
