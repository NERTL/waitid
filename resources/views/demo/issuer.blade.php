@extends('layouts.app')

@section('content')

@php
    $s1 = $state['step1'] ?? null;
    $s2 = $state['step2'] ?? null;

    $hasDid   = isset($state['issuer_did']);
    $hasOffer = isset($state['offer_url']);
@endphp

<div class="space-y-4">

    @include('demo._step', [
        'number'     => 1,
        'icon'       => '🔑',
        'title'      => 'Onboard Issuer',
        'subtitle'   => 'Génère une clé Ed25519 + DID (did:key) pour la Direction de l\'État Civil',
        'endpoint'   => 'POST /onboard/issuer',
        'enabled'    => true,
        'route'      => 'demo.step1',
        'stepResult' => $s1,
        'extra'      => $hasDid ? [
            ['label' => 'Issuer DID', 'value' => $state['issuer_did']],
        ] : [],
    ])

    @include('demo._step', [
        'number'     => 2,
        'icon'       => '📜',
        'title'      => 'Issue Credential',
        'subtitle'   => 'Émet un SD-JWT VC CitizenEnrollment (nom, adresse, ville, email…) via OID4VCI',
        'endpoint'   => 'POST /openid4vc/sdjwt/issue',
        'enabled'    => $hasDid,
        'route'      => 'demo.step2',
        'stepResult' => $s2,
        'extra'      => $hasOffer ? [
            ['label' => 'SD Fields', 'value' => 'date_of_birth, phone_number'],
        ] : [],
    ])

    @if($hasOffer)
    <div class="flex items-center justify-end pt-2">
        <a href="{{ route('demo.holder') }}"
           class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg transition">
            Continuer → Holder
        </a>
    </div>
    @endif

</div>

@endsection
