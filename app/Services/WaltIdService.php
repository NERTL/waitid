<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class WaltIdService
{
    private string $issuerUrl;
    private string $walletUrl;
    private string $verifierUrl;

    public function __construct()
    {
        $this->issuerUrl   = config('waltid.issuer_url');
        $this->walletUrl   = config('waltid.wallet_url');
        $this->verifierUrl = config('waltid.verifier_url');
    }

    // ── STEP 1 ─────────────────────────────────────────────────────────────
    // Generate Ed25519 key + did:key for the issuer
    // POST /onboard/issuer
    public function onboardIssuer(): array
    {
        $resp = Http::timeout(15)
            ->post("{$this->issuerUrl}/onboard/issuer", [
                'key' => ['backend' => 'jwk', 'keyType' => 'Ed25519'],
                'did' => ['method' => 'key'],
            ]);

        $this->assertOk($resp, 'onboard/issuer');
        return $resp->json();
    }

    // ── STEP 2 ─────────────────────────────────────────────────────────────
    // Issue a Registration SD-JWT VC via OID4VCI (pre-authorized flow)
    // POST /openid4vc/sdjwt/issue
    public function issueCredential(array $issuerKey, string $issuerDid, bool $expired = false): string
    {
        $mapping = $expired
            ? ['id' => '<uuid>', 'iat' => 1577836800, 'nbf' => 1577836800, 'exp' => 1577836800]
            : ['id' => '<uuid>', 'iat' => '<timestamp-seconds>', 'nbf' => '<timestamp-seconds>', 'exp' => '<timestamp-in-seconds:365d>'];

        $credentialData = $expired
            ? [
                'citizen_id'      => 'GN-EXPIRED-000',
                'given_name'      => 'Test',
                'family_name'     => 'Expired',
                'date_of_birth'   => '1980-01-01',
                'address'         => '1 Rue Test',
                'city'            => 'Dosso',
                'phone_number'    => '+227 600 000 000',
                'email'           => 'test.expired@email.gn',
                'enrollment_date' => '2019-01-01',
                'issued_by'       => 'Direction de l\'État Civil - Test',
              ]
            : [
                'citizen_id'      => 'NE-2024-CE-07821',
                'given_name'      => 'Moustapha',
                'family_name'     => 'Karingama',
                'date_of_birth'   => '1990-05-12',
                'address'         => '12 Rue du Sahel',
                'city'            => 'Niamey',
                'phone_number'    => '+227 90 00 00 00',
                'email'           => 'mkaringama@gmail.com',
                'enrollment_date' => '2024-06-10',
                'issued_by'       => 'Direction Générale de l\'État Civil - Niger',
              ];

        $body = [
            'issuerKey'               => $issuerKey,
            'issuerDid'               => $issuerDid,
            'credentialConfigurationId' => 'identity_credential_vc+sd-jwt',
            'credentialData'          => $credentialData,
            'mapping'                 => $mapping,
            'authenticationMethod'    => 'PRE_AUTHORIZED',
        ];

        if (! $expired) {
            $body['selectiveDisclosure'] = [
                'fields' => [
                    'date_of_birth' => ['sd' => true],
                    'phone_number'  => ['sd' => true],
                ],
                'decoyMode' => 'NONE',
                'decoys'    => 0,
            ];
        }

        $resp = Http::timeout(15)
            ->withHeaders(['accept' => 'text/plain'])
            ->post("{$this->issuerUrl}/openid4vc/sdjwt/issue", $body);

        $this->assertOk($resp, 'openid4vc/sdjwt/issue');
        $offerUrl = trim($resp->body(), " \t\n\r\0\x0B\"");

        if (! str_starts_with($offerUrl, 'openid-credential-offer://')) {
            throw new \RuntimeException("Expected credential offer URL, got: {$offerUrl}");
        }

        return $offerUrl;
    }

    // ── STEP 3a ────────────────────────────────────────────────────────────
    // Create holder account (ignore 409 = already exists)
    public function registerHolder(string $name, string $email, string $password): array
    {
        $resp = Http::timeout(10)->post("{$this->walletUrl}/wallet-api/register", [
            'type'     => 'email',
            'name'     => $name,
            'email'    => $email,
            'password' => $password,
        ]);

        if ($resp->failed() && $resp->status() !== 409) {
            $this->assertOk($resp, 'wallet register');
        }

        return [
            'email'  => $email,
            'status' => $resp->status() === 409 ? 'compte existant (réutilisé)' : 'compte créé',
        ];
    }

    // ── STEP 3b ────────────────────────────────────────────────────────────
    // Login and retrieve bearer token
    public function loginHolder(string $email, string $password): array
    {
        $resp = Http::timeout(10)->post("{$this->walletUrl}/wallet-api/login", [
            'type'     => 'email',
            'email'    => $email,
            'password' => $password,
        ]);
        $this->assertOk($resp, 'wallet login');

        $token = $resp->json('token') ?? $resp->json('access_token');
        if (! $token) {
            throw new \RuntimeException('Login réussi mais aucun token dans la réponse.');
        }

        return ['token' => $token];
    }

    // ── STEP 3c ────────────────────────────────────────────────────────────
    // Retrieve wallet ID from the accounts endpoint
    public function getWalletId(string $token): array
    {
        $resp = Http::timeout(10)
            ->withToken($token)
            ->get("{$this->walletUrl}/wallet-api/wallet/accounts/wallets");
        $this->assertOk($resp, 'get wallets');

        $walletId = $resp->json('wallets.0.id')
                 ?? $resp->json('accounts.0.wallets.0.id')
                 ?? collect($resp->json())->first()['id']
                 ?? null;

        if (! $walletId) {
            throw new \RuntimeException('Wallet ID introuvable dans la réponse.');
        }

        return ['wallet_id' => $walletId];
    }

    // ── STEP 4 ─────────────────────────────────────────────────────────────
    // Wallet claims the credential via OID4VCI
    // POST /wallet-api/wallet/{id}/exchange/useOfferRequest
    public function acceptCredential(string $token, string $walletId, string $offerUrl): array
    {
        $resp = Http::timeout(20)
            ->withToken($token)
            ->withHeaders(['Content-Type' => 'text/plain'])
            ->withBody($offerUrl, 'text/plain')
            ->post("{$this->walletUrl}/wallet-api/wallet/{$walletId}/exchange/useOfferRequest");

        $this->assertOk($resp, 'useOfferRequest');

        $credentials = $resp->json();
        if (empty($credentials)) {
            throw new \RuntimeException('No credentials returned from wallet.');
        }

        return $credentials[0];
    }

    // ── STEP 5a-1 ──────────────────────────────────────────────────────────
    // Verifier creates a presentation request → returns presentUrl + stateId
    // POST /openid4vc/verify
    public function initiateVerification(string $vct): array
    {
        $resp = Http::timeout(15)
            ->withHeaders([
                'accept'           => 'text/plain',
                'authorizeBaseUrl' => 'openid4vp://authorize',
                'responseMode'     => 'direct_post',
            ])
            ->post("{$this->verifierUrl}/openid4vc/verify", [
                'request_credentials' => [['format' => 'vc+sd-jwt', 'vct' => $vct]],
            ]);

        $this->assertOk($resp, 'openid4vc/verify');
        $presentUrl = trim($resp->body(), " \t\n\r\0\x0B\"");

        parse_str(parse_url($presentUrl, PHP_URL_QUERY), $q);
        $stateId = $q['state'] ?? null;
        if (! $stateId) {
            throw new \RuntimeException("State introuvable dans : {$presentUrl}");
        }

        return ['presentUrl' => $presentUrl, 'stateId' => $stateId];
    }

    // ── UTILS ───────────────────────────────────────────────────────────────
    private function assertOk(Response $resp, string $endpoint): void
    {
        if ($resp->failed()) {
            $body = $resp->body();
            throw new \RuntimeException("Walt.id [{$endpoint}] returned HTTP {$resp->status()}: {$body}");
        }
    }
}
