<?php

use App\Http\Controllers\CredentialDemoController;
use Illuminate\Support\Facades\Route;

// Pages
Route::get('/',          fn() => redirect()->route('demo.issuer'));
Route::get('/issuer',   [CredentialDemoController::class, 'issuerPage'])->name('demo.issuer');
Route::get('/holder',   [CredentialDemoController::class, 'holderPage'])->name('demo.holder');
Route::get('/verifier', [CredentialDemoController::class, 'verifierPage'])->name('demo.verifier');

// Actions
Route::post('/step/onboard-issuer',   [CredentialDemoController::class, 'onboardIssuer'])->name('demo.step1');
Route::post('/step/issue-credential', [CredentialDemoController::class, 'issueCredential'])->name('demo.step2');
Route::post('/step/holder-register',  [CredentialDemoController::class, 'registerHolder'])->name('demo.step3a');
Route::post('/step/holder-login',     [CredentialDemoController::class, 'loginHolder'])->name('demo.step3b');
Route::post('/step/holder-wallet',    [CredentialDemoController::class, 'getWalletId'])->name('demo.step3c');
Route::post('/step/wallet-accept',    [CredentialDemoController::class, 'acceptCredential'])->name('demo.step4');
Route::post('/step/verify-initiate',  [CredentialDemoController::class, 'verifyInitiate'])->name('demo.step5a1');
Route::post('/reset',                 [CredentialDemoController::class, 'reset'])->name('demo.reset');
