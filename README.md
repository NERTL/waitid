# Registration VC — Laravel Demo

Application web Laravel simulant le cycle de vie complet d'un Verifiable Credential avec le stack Walt.id.

## Prérequis

- PHP 8.2+ et Composer
- Laravel 10 ou 11
- Stack walt.id en cours d'exécution (`docker compose up -d`)
- `curl` et `jq` (pour les vérifications)

## Installation
git clone https://github.com/walt-id/waltid-identity.git && cd waltid-identity
cd docker-compose && docker compose up


```bash
# 1. Create a Laravel 12 project
composer create-project laravel/laravel vc-demo
cd vc-demo

# 2. Copier les fichiers de ce dossier dans le projet
cp -r laravel-waltid/app/Services/WaltIdService.php              app/Services/
cp -r laravel-waltid/app/Http/Controllers/CredentialDemoController.php  app/Http/Controllers/
cp    laravel-waltid/config/waltid.php                            config/
cp    laravel-waltid/routes/web.php                               routes/
cp -r laravel-waltid/resources/views/                             resources/views/

# 3. Configure the environnement
```

add in `.env` :
```env
WALTID_ISSUER_URL=http://localhost:7002
WALTID_WALLET_URL=http://localhost:7001
WALTID_VERIFIER_URL=http://localhost:7003
WALTID_HOLDER_EMAIL=amadou.demo@wuri.local
WALTID_HOLDER_PASSWORD=SecurePass123!
```

```bash
# 4. Run application
php artisan serve
```

Ouvrir http://localhost:8000

## Étapes dans l'interface

| Étape | Action | API Walt.id |
|-------|--------|-------------|
| 1 | Générer clé Ed25519 + did:key | `POST /onboard/issuer` |
| 2 | Émettre SD-JWT VC via OID4VCI | `POST /openid4vc/sdjwt/issue` |
| 3 | Créer wallet holder | `POST /wallet-api/auth/login` |
| 4 | Accepter le credential | `POST /wallet-api/wallet/{id}/exchange/useOfferRequest` |
| 5a | Vérifier (succès attendu) | `POST /openid4vc/verify` |

## Structure des fichiers

```
app/
  Http/Controllers/CredentialDemoController.php   ← logique de chaque étape
  Services/WaltIdService.php                       ← appels API Walt.id
config/
  waltid.php                                       ← URLs et credentials
resources/views/
  layouts/app.blade.php                            ← layout principal
  demo/index.blade.php                             ← page principale
  demo/_step.blade.php                             ← composant carte d'étape
routes/web.php                                     ← routes
```
