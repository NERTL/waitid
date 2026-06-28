@extends('layouts.app')

@section('content')

@php
    $s3a = $state['step3a'] ?? null;
    $s3b = $state['step3b'] ?? null;
    $s3c = $state['step3c'] ?? null;
    $s4  = $state['step4']  ?? null;

    $hasOffer      = isset($state['offer_url']);
    $hasRegistered = ($s3a['status'] ?? null) === 'done';
    $hasToken      = isset($state['token']);
    $hasWallet     = isset($state['wallet_id']);
    $hasCred       = isset($state['vct']);
@endphp

@if(! $hasOffer)
<div class="mb-6 p-4 bg-amber-50 border border-amber-200 rounded-xl text-sm text-amber-800 flex items-center gap-3">
    <span class="text-xl">⚠️</span>
    <span>Aucun credential émis. <a href="{{ route('demo.issuer') }}" class="font-semibold underline">Commencer par l'étape Issuer →</a></span>
</div>
@endif

<div class="space-y-4">

    {{-- ── 3a : Créer le compte ── --}}
    @include('demo._step', [
        'number'     => '3a',
        'icon'       => '👤',
        'title'      => 'Créer le compte Holder',
        'subtitle'   => 'Enregistre le holder dans le wallet-api',
        'endpoint'   => 'POST /wallet-api/register',
        'enabled'    => $hasOffer,
        'route'      => 'demo.step3a',
        'stepResult' => $s3a,
        'extra'      => $hasRegistered ? [
            ['label' => 'Email',  'value' => $s3a['data']['email']  ?? ''],
            ['label' => 'Statut', 'value' => $s3a['data']['status'] ?? ''],
        ] : [],
        'fields' => [
            ['name' => 'holder_name',     'label' => 'Nom complet',    'type' => 'text',     'value' => 'Moustapha H Karingama', 'placeholder' => 'Nom complet'],
            ['name' => 'holder_email',    'label' => 'Email',          'type' => 'email',    'value' => 'mkaringama@wuri.com',   'placeholder' => 'email@exemple.com'],
            ['name' => 'holder_password', 'label' => 'Mot de passe',   'type' => 'password', 'value' => '',                     'placeholder' => '••••••••'],
        ],
    ])

    {{-- ── 3b : Se connecter ── --}}
    @include('demo._step', [
        'number'     => '3b',
        'icon'       => '🔐',
        'title'      => 'Se connecter',
        'subtitle'   => 'Authentifie le holder et récupère le bearer token JWT',
        'endpoint'   => 'POST /wallet-api/login',
        'enabled'    => $hasRegistered,
        'route'      => 'demo.step3b',
        'stepResult' => $s3b,
        'extra'      => $hasToken ? [
            ['label' => 'Token (extrait)', 'value' => $s3b['data']['token_preview'] ?? ''],
        ] : [],
        'fields' => [
            ['name' => 'holder_email',    'label' => 'Email',        'type' => 'email',    'value' => $state['holder_email'] ?? 'mkaringama@wuri.com', 'placeholder' => 'email@exemple.com'],
            ['name' => 'holder_password', 'label' => 'Mot de passe', 'type' => 'password', 'value' => '', 'placeholder' => '••••••••'],
        ],
    ])

    {{-- ── 3c : Récupérer le Wallet ID ── --}}
    @include('demo._step', [
        'number'     => '3c',
        'icon'       => '👛',
        'title'      => 'Récupérer le Wallet ID',
        'subtitle'   => 'Interroge le compte pour obtenir l\'identifiant du wallet',
        'endpoint'   => 'GET /wallet-api/wallet/accounts/wallets',
        'enabled'    => $hasToken,
        'route'      => 'demo.step3c',
        'stepResult' => $s3c,
        'extra'      => $hasWallet ? [
            ['label' => 'Wallet ID', 'value' => $state['wallet_id']],
        ] : [],
    ])

    {{-- ── 4 : Accepter le credential ── --}}
    @include('demo._step', [
        'number'     => 4,
        'icon'       => '📥',
        'title'      => 'Accepter le Credential',
        'subtitle'   => 'Le wallet réclame l\'offre OID4VCI et stocke le SD-JWT VC',
        'endpoint'   => 'POST /wallet-api/wallet/{id}/exchange/useOfferRequest',
        'enabled'    => $hasWallet,
        'route'      => 'demo.step4',
        'stepResult' => $s4,
        'extra'      => $hasCred ? [
            ['label' => 'VCT',    'value' => $state['vct']],
            ['label' => 'Format', 'value' => $s4['data']['format'] ?? ''],
        ] : [],
    ])

    {{-- Credential Preview --}}
    @if($hasCred && isset($s4['data']['parsed']))
    @php $parsed = $s4['data']['parsed']; @endphp
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6">
        <h2 class="font-semibold text-gray-700 mb-4">🪪 CitizenEnrollment Credential — Contenu</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
            @foreach([
                ['Citizen ID',         $parsed['citizen_id']      ?? '—'],
                ['Prénom',             $parsed['given_name']       ?? '—'],
                ['Nom',                $parsed['family_name']      ?? '—'],
                ['Adresse',            $parsed['address']          ?? '—'],
                ['Ville',              $parsed['city']             ?? '—'],
                ['Email',              $parsed['email']            ?? '—'],
                ['Date d\'enrôlement', $parsed['enrollment_date']  ?? '—'],
                ['Émis par',           $parsed['issued_by']        ?? '—'],
            ] as [$label, $value])
            <div class="flex gap-2">
                <span class="text-gray-500 w-36 shrink-0">{{ $label }}</span>
                <span class="font-medium text-gray-800">{{ $value }}</span>
            </div>
            @endforeach
            <div class="flex gap-2">
                <span class="text-gray-500 w-36 shrink-0">date_of_birth</span>
                <span class="text-orange-600 font-medium italic">🔒 Sélectivement divulgable (masqué)</span>
            </div>
            <div class="flex gap-2">
                <span class="text-gray-500 w-36 shrink-0">phone_number</span>
                <span class="text-orange-600 font-medium italic">🔒 Sélectivement divulgable (masqué)</span>
            </div>
        </div>
    </div>
    @endif

    @if($hasCred)
    <div class="flex items-center justify-end pt-2">
        <a href="{{ route('demo.verifier') }}"
           class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg transition">
            Continuer → Verifier
        </a>
    </div>
    @endif

</div>

@endsection
