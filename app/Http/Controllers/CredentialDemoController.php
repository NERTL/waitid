<?php

namespace App\Http\Controllers;

use App\Services\WaltIdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class CredentialDemoController extends Controller
{
    public function __construct(private WaltIdService $waltId) {}

    // ── Pages ──────────────────────────────────────────────────────────────
    public function issuerPage(): View
    {
        return view('demo.issuer', ['state' => session('demo', [])]);
    }

    public function holderPage(): View
    {
        return view('demo.holder', ['state' => session('demo', [])]);
    }

    public function verifierPage(): View
    {
        return view('demo.verifier', ['state' => session('demo', [])]);
    }

    // ── Step 1: Onboard Issuer ─────────────────────────────────────────────
    public function onboardIssuer(): RedirectResponse
    {
        $reqBody = [
            'key' => ['backend' => 'jwk', 'keyType' => 'Ed25519'],
            'did' => ['method' => 'key'],
        ];

        try {
            $result = $this->waltId->onboardIssuer();

            session([
                'demo.step1'      => [
                    'status'    => 'done',
                    '_request'  => ['method' => 'POST', 'url' => config('waltid.issuer_url').'/onboard/issuer', 'body' => $reqBody],
                    'data'      => $result,
                ],
                'demo.issuer_key' => $result['issuerKey'],
                'demo.issuer_did' => $result['issuerDid'],
            ]);
        } catch (Throwable $e) {
            session(['demo.step1' => ['status' => 'error', '_request' => ['method' => 'POST', 'url' => config('waltid.issuer_url').'/onboard/issuer', 'body' => $reqBody], 'message' => $e->getMessage()]]);
        }

        return redirect()->route('demo.issuer');
    }

    // ── Step 2: Issue Credential ───────────────────────────────────────────
    public function issueCredential(): RedirectResponse
    {
        try {
            $issuerKey = session('demo.issuer_key');
            $issuerDid = session('demo.issuer_did');

            if (! $issuerKey || ! $issuerDid) {
                throw new \RuntimeException('Exécuter d\'abord l\'étape 1 (clé issuer manquante).');
            }

            $reqBody = [
                'issuerDid'                 => $issuerDid,
                'credentialConfigurationId' => 'identity_credential_vc+sd-jwt',
                'authenticationMethod'      => 'PRE_AUTHORIZED',
                'credentialData'            => ['citizen_id' => 'NE-2024-CE-07821', 'given_name' => 'Moustapha', 'family_name' => 'Karingama', '…' => '(voir WaltIdService)'],
                'selectiveDisclosure'       => ['fields' => ['date_of_birth' => ['sd' => true], 'phone_number' => ['sd' => true]]],
            ];

            $offerUrl = $this->waltId->issueCredential($issuerKey, $issuerDid, expired: false);

            session([
                'demo.step2'     => [
                    'status'   => 'done',
                    '_request' => ['method' => 'POST', 'url' => config('waltid.issuer_url').'/openid4vc/sdjwt/issue', 'body' => $reqBody],
                    'data'     => ['offer_url' => $offerUrl],
                ],
                'demo.offer_url' => $offerUrl,
            ]);
        } catch (Throwable $e) {
            session(['demo.step2' => ['status' => 'error', 'message' => $e->getMessage()]]);
        }

        return redirect()->route('demo.issuer');
    }

    // ── Step 3a: Register Holder ───────────────────────────────────────────
    public function registerHolder(Request $request): RedirectResponse
    {
        $name     = $request->input('holder_name', 'Moustapha H Karingama');
        $email    = $request->input('holder_email', config('waltid.holder_email'));
        $password = $request->input('holder_password', config('waltid.holder_password'));

        $reqBody = ['type' => 'email', 'name' => $name, 'email' => $email, 'password' => '***'];

        try {
            $result = $this->waltId->registerHolder($name, $email, $password);
            session([
                'demo.step3a'       => [
                    'status'    => 'done',
                    '_request'  => ['method' => 'POST', 'url' => config('waltid.wallet_url').'/wallet-api/register', 'body' => $reqBody],
                    'data'      => $result,
                ],
                'demo.holder_email' => $email,
            ]);
        } catch (Throwable $e) {
            session(['demo.step3a' => ['status' => 'error', '_request' => ['method' => 'POST', 'url' => config('waltid.wallet_url').'/wallet-api/register', 'body' => $reqBody], 'message' => $e->getMessage()]]);
        }

        return redirect()->route('demo.holder');
    }

    // ── Step 3b: Login Holder ──────────────────────────────────────────────
    public function loginHolder(Request $request): RedirectResponse
    {
        $email    = $request->input('holder_email', config('waltid.holder_email'));
        $password = $request->input('holder_password', config('waltid.holder_password'));

        $reqBody = ['type' => 'email', 'email' => $email, 'password' => '***'];

        try {
            $result = $this->waltId->loginHolder($email, $password);
            session([
                'demo.step3b' => [
                    'status'   => 'done',
                    '_request' => ['method' => 'POST', 'url' => config('waltid.wallet_url').'/wallet-api/login', 'body' => $reqBody],
                    'data'     => ['token_preview' => substr($result['token'], 0, 32) . '…'],
                ],
                'demo.token'  => $result['token'],
            ]);
        } catch (Throwable $e) {
            session(['demo.step3b' => ['status' => 'error', '_request' => ['method' => 'POST', 'url' => config('waltid.wallet_url').'/wallet-api/login', 'body' => $reqBody], 'message' => $e->getMessage()]]);
        }

        return redirect()->route('demo.holder');
    }

    // ── Step 3c: Get Wallet ID ─────────────────────────────────────────────
    public function getWalletId(): RedirectResponse
    {
        $token = session('demo.token');
        $url   = config('waltid.wallet_url').'/wallet-api/wallet/accounts/wallets';

        try {
            if (! $token) throw new \RuntimeException('Exécuter d\'abord le login (étape 3b).');

            $result = $this->waltId->getWalletId($token);
            session([
                'demo.step3c'    => [
                    'status'   => 'done',
                    '_request' => ['method' => 'GET', 'url' => $url, 'headers' => ['Authorization' => 'Bearer '.substr($token, 0, 20).'…']],
                    'data'     => $result,
                ],
                'demo.wallet_id' => $result['wallet_id'],
            ]);
        } catch (Throwable $e) {
            session(['demo.step3c' => ['status' => 'error', '_request' => ['method' => 'GET', 'url' => $url], 'message' => $e->getMessage()]]);
        }

        return redirect()->route('demo.holder');
    }

    // ── Step 4: Accept Credential ──────────────────────────────────────────
    public function acceptCredential(): RedirectResponse
    {
        $token    = session('demo.token');
        $walletId = session('demo.wallet_id');
        $offerUrl = session('demo.offer_url');

        $url = config('waltid.wallet_url')."/wallet-api/wallet/{$walletId}/exchange/useOfferRequest";

        try {
            if (! $token || ! $walletId) throw new \RuntimeException('Exécuter d\'abord l\'étape 3.');
            if (! $offerUrl)             throw new \RuntimeException('Exécuter d\'abord l\'étape 2.');

            $credential = $this->waltId->acceptCredential($token, $walletId, $offerUrl);

            $vct    = $credential['parsedDocument']['vct'] ?? null;
            $parsed = $credential['parsedDocument'] ?? [];

            session([
                'demo.step4' => [
                    'status'   => 'done',
                    '_request' => ['method' => 'POST', 'url' => $url, 'body' => $offerUrl],
                    'data'     => ['credential_id' => $credential['id'] ?? null, 'format' => $credential['format'] ?? null, 'vct' => $vct, 'parsed' => $parsed],
                ],
                'demo.vct' => $vct,
            ]);
        } catch (Throwable $e) {
            session(['demo.step4' => ['status' => 'error', '_request' => ['method' => 'POST', 'url' => $url], 'message' => $e->getMessage()]]);
        }

        return redirect()->route('demo.holder');
    }

    // ── Step 5a-1: Initier la vérification ────────────────────────────────
    public function verifyInitiate(): RedirectResponse
    {
        $vct     = session('demo.vct');
        $verUrl  = config('waltid.verifier_url');
        $reqBody = [
            'request_credentials' => [['format' => 'vc+sd-jwt', 'vct' => $vct]],
        ];

        try {
            if (! $vct) throw new \RuntimeException('Exécuter d\'abord l\'étape 4 (credential manquant).');

            $result = $this->waltId->initiateVerification($vct);

            session([
                'demo.step5a1'    => [
                    'status'   => 'done',
                    '_request' => ['method' => 'POST', 'url' => $verUrl.'/openid4vc/verify', 'body' => $reqBody],
                    'data'     => ['state_id' => $result['stateId'], 'present_url' => Str::limit($result['presentUrl'], 80)],
                ],
                'demo.present_url' => $result['presentUrl'],
                'demo.state_id'    => $result['stateId'],
            ]);
        } catch (Throwable $e) {
            session(['demo.step5a1' => ['status' => 'error', '_request' => ['method' => 'POST', 'url' => $verUrl.'/openid4vc/verify', 'body' => $reqBody], 'message' => $e->getMessage()]]);
        }

        return redirect()->route('demo.verifier');
    }

    // ── Reset ──────────────────────────────────────────────────────────────
    public function reset(): RedirectResponse
    {
        session()->forget('demo');
        return redirect()->route('demo.issuer');
    }
}
