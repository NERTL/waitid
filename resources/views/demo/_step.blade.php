@php
    $isDone    = ($stepResult['status'] ?? null) === 'done';
    $isError   = ($stepResult['status'] ?? null) === 'error';

    $borderColor = $isDone  ? 'border-green-300'
                 : ($isError ? 'border-red-300'
                 : ($enabled  ? 'border-blue-200' : 'border-gray-200'));

    $bgColor     = $isDone  ? 'bg-green-50'
                 : ($isError ? 'bg-red-50'
                 : ($enabled  ? 'bg-white' : 'bg-gray-50'));

    $statusIcon  = $isDone  ? '✅'
                 : ($isError ? '❌'
                 : ($enabled  ? '⏳' : '🔒'));

    $hasFields = ! empty($fields ?? []);
    $stepId    = 'step-' . preg_replace('/[^a-z0-9]/i', '-', (string)$number);

    // Parse method + path from endpoint string (e.g. "POST /wallet-api/login")
    $epParts  = explode(' ', $endpoint, 2);
    $epMethod = $epParts[0] ?? '';
    $epPath   = $epParts[1] ?? '';

    $methodColor = match($epMethod) {
        'GET'    => 'bg-emerald-600',
        'POST'   => 'bg-blue-600',
        'PUT'    => 'bg-amber-500',
        'DELETE' => 'bg-red-600',
        default  => 'bg-gray-500',
    };
@endphp

<form method="POST" action="{{ route($route) }}" id="{{ $stepId }}-form">
@csrf

<div class="border {{ $borderColor }} {{ $bgColor }} rounded-xl shadow-sm overflow-hidden">

    {{-- ── En-tête ── --}}
    <div class="flex items-start justify-between gap-4 p-5">

        <div class="flex items-start gap-4 min-w-0">
            {{-- Numéro badge --}}
            <div class="shrink-0 w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold
                {{ $isDone ? 'bg-green-500 text-white' : ($isError ? 'bg-red-500 text-white' : ($enabled ? 'bg-blue-500 text-white' : 'bg-gray-300 text-gray-600')) }}">
                {{ $number }}
            </div>

            <div class="min-w-0 w-full">
                {{-- Titre + statut --}}
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-lg">{{ $icon }}</span>
                    <h3 class="font-semibold text-gray-800">{{ $title }}</h3>
                    <span class="text-xs">{{ $statusIcon }}</span>
                    @if(isset($badge))
                    <span class="text-xs font-bold px-2 py-0.5 rounded-full
                        {{ ($badgeColor ?? 'green') === 'green' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                        {{ $badge }}
                    </span>
                    @endif
                </div>

                <p class="text-sm text-gray-500 mt-0.5">{{ $subtitle }}</p>

                {{-- Endpoint mis en valeur --}}
                <div class="flex items-center gap-2 mt-2 flex-wrap">
                    <span class="text-xs font-bold px-2 py-0.5 rounded text-white {{ $methodColor }}">
                        {{ $epMethod }}
                    </span>
                    <code class="text-xs font-mono text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded border border-indigo-100">
                        {{ $epPath }}
                    </code>
                </div>

                {{-- Pills résultat --}}
                @if(! empty($extra))
                <div class="flex flex-wrap gap-2 mt-2">
                    @foreach($extra as $item)
                    <div class="text-xs bg-gray-100 text-gray-700 px-2 py-1 rounded-md max-w-full">
                        <span class="font-medium">{{ $item['label'] }} :</span>
                        <span class="font-mono break-all">{{ Str::limit($item['value'], 60) }}</span>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        {{-- Bouton simple (pas de champs) --}}
        @if(! $hasFields)
        <button type="submit"
            @if(! $enabled) disabled @endif
            class="shrink-0 text-sm font-medium px-4 py-2 rounded-lg transition whitespace-nowrap
                {{ $enabled ? 'bg-indigo-600 hover:bg-indigo-700 text-white cursor-pointer' : 'bg-gray-200 text-gray-400 cursor-not-allowed' }}">
            {{ $isDone ? 'Re-run' : 'Exécuter' }}
        </button>
        @endif
    </div>

    {{-- ── Champs input + aperçu requête live ── --}}
    @if($hasFields)
    <div class="px-5 pb-5 pt-1 border-t border-gray-100 space-y-4">

        {{-- Champs --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach($fields as $field)
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">
                    {{ $field['label'] }}
                </label>
                <input
                    type="{{ $field['type'] ?? 'text' }}"
                    name="{{ $field['name'] }}"
                    data-preview="{{ $field['name'] }}"
                    value="{{ ($field['type'] ?? '') === 'password' ? '' : old($field['name'], $field['value'] ?? '') }}"
                    placeholder="{{ $field['placeholder'] ?? '' }}"
                    @if(! $enabled) disabled @endif
                    class="w-full px-3 py-2 text-sm border rounded-lg transition
                        focus:outline-none focus:ring-2 focus:ring-indigo-300
                        {{ ! $enabled ? 'bg-gray-100 border-gray-200 text-gray-400' : 'bg-white border-gray-300 text-gray-800' }}">
            </div>
            @endforeach
        </div>

        {{-- Aperçu requête live --}}
        <div>
            <p class="text-xs font-semibold text-gray-500 mb-1 flex items-center gap-2">
                <span class="px-1.5 py-0.5 rounded text-white text-xs font-bold {{ $methodColor }}">{{ $epMethod }}</span>
                Aperçu de la requête :
            </p>
            <pre id="{{ $stepId }}-preview"
                 class="bg-gray-900 text-cyan-300 p-3 rounded-lg text-xs overflow-x-auto json-block leading-relaxed"></pre>
        </div>

        <div class="flex justify-end">
            <button type="submit"
                @if(! $enabled) disabled @endif
                class="text-sm font-medium px-5 py-2 rounded-lg transition
                    {{ $enabled ? 'bg-indigo-600 hover:bg-indigo-700 text-white cursor-pointer' : 'bg-gray-200 text-gray-400 cursor-not-allowed' }}">
                {{ $isDone ? 'Re-run' : 'Exécuter' }}
            </button>
        </div>
    </div>

    <script>
    (function () {
        var form    = document.getElementById('{{ $stepId }}-form');
        var preview = document.getElementById('{{ $stepId }}-preview');
        if (!form || !preview) return;

        function refresh() {
            var body = {};
            form.querySelectorAll('[data-preview]').forEach(function (el) {
                body[el.getAttribute('data-preview')] =
                    el.type === 'password' ? (el.value ? '••••••••' : '') : el.value;
            });
            preview.textContent = JSON.stringify(body, null, 2);
        }

        form.querySelectorAll('[data-preview]').forEach(function (el) {
            el.addEventListener('input', refresh);
        });
        refresh();
    })();
    </script>
    @endif

    {{-- ── Erreur ── --}}
    @if($isError)
    <div class="mx-5 mb-4 p-3 bg-red-100 border border-red-200 rounded-lg text-sm text-red-700">
        <span class="font-semibold">Erreur :</span> {{ $stepResult['message'] }}
    </div>
    @endif

    {{-- ── Requête envoyée + Réponse ── --}}
    @if($isDone)
    <div class="border-t border-gray-100 divide-y divide-gray-100">

        {{-- Requête --}}
        @if(isset($stepResult['_request']))
        <div class="px-5 py-3">
            <details open>
                <summary class="text-xs font-semibold text-blue-700 hover:text-blue-900 select-none cursor-pointer flex items-center gap-1">
                    <span>📤</span> Requête envoyée ▼
                </summary>
                <pre class="mt-2 bg-gray-800 text-blue-200 p-3 rounded-lg overflow-x-auto json-block text-xs leading-relaxed">{{ json_encode($stepResult['_request'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            </details>
        </div>
        @endif

        {{-- Réponse --}}
        @if(isset($stepResult['data']))
        <div class="px-5 py-3">
            <details>
                <summary class="text-xs font-semibold text-green-700 hover:text-green-900 select-none cursor-pointer flex items-center gap-1">
                    <span>📥</span> Réponse JSON ▼
                </summary>
                <pre class="mt-2 bg-gray-900 text-green-400 p-4 rounded-lg overflow-x-auto json-block text-xs leading-relaxed">{{ json_encode($stepResult['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            </details>
        </div>
        @endif

    </div>
    @endif

</div>
</form>
