@extends('layouts.app')

@section('content')

@php
    $s5a1 = $state['step5a1'] ?? null;
    $hasCred       = isset($state['vct']);
    $hasPresentUrl = isset($state['present_url']);
@endphp

@if(! $hasCred)
<div class="mb-6 p-4 bg-amber-50 border border-amber-200 rounded-xl text-sm text-amber-800 flex items-center gap-3">
    <span class="text-xl">⚠️</span>
    <span>Aucun credential dans le wallet. <a href="{{ route('demo.holder') }}" class="font-semibold underline">Commencer par l'étape Holder →</a></span>
</div>
@endif

<div class="space-y-4">

    @include('demo._step', [
        'number'     => '5',
        'icon'       => '📋',
        'title'      => 'Créer la demande de présentation',
        'subtitle'   => 'Le vérificateur initie le flow OID4VP — reçoit une Authorization Request URL + state ID',
        'endpoint'   => 'POST /openid4vc/verify',
        'enabled'    => $hasCred,
        'route'      => 'demo.step5a1',
        'stepResult' => $s5a1,
        'extra'      => $hasPresentUrl ? [
            ['label' => 'State ID',    'value' => $state['state_id'] ?? ''],
            ['label' => 'Present URL', 'value' => $state['present_url'] ?? ''],
        ] : [],
    ])

</div>

@endsection
