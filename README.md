# Pixel — Pixelforge take-home assessment

Laravel + Vue + Inertia app that generates images through [Pixelforge](https://pixelforge.promptedit.dev), charges users provider cost **+ 25%**, and settles exact costs from signed webhooks.

## Stack

- Laravel (Vue starter kit) + Inertia + Vue 3 + Tailwind
- Filament admin panel (`/admin`) gated by the `admins` table + `role`
- Money stored as integer **nanodollars** (`10^-9` USD) for exact Pixelforge decimals

## Local (Valet)

```bash
composer install
cp .env.example .env   # fill Pixelforge keys
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build
valet link pixel       # https://pixel.test
```

Demo logins (password: `password`):

| Email | Role |
| --- | --- |
| `admin@pixel.test` | Admin operator (full Filament) |
| `viewer@pixel.test` | Admin viewer (read-only Filament) |
| `user@pixel.test` | Regular user |

## Pixelforge

Set in `.env`:

```
PIXELFORGE_API_KEY=
PIXELFORGE_WEBHOOK_SECRET=
PIXELFORGE_BASE_URL=https://pixelforge.promptedit.dev/v1
```

Webhook endpoint: `POST /webhooks/pixelforge` (CSRF-exempt, HMAC verified).

For local webhooks, tunnel to Valet with Host rewrite, e.g.:

```bash
ngrok http --host-header=pixel.test 80
```

Then set the key’s webhook URL to `https://<tunnel>/webhooks/pixelforge`.

**Pixelforge account email:** `atul.pixelforge.assessment@gmail.com`

## Public demo URL

Local Valet is linked at **https://pixel.test**.

Current public tunnel (keep `cloudflared`/`ngrok` running):

`https://d008-202-173-126-173.ngrok-free.app`

Ngrok free interstitial may appear in a browser; API/webhook calls work. For a permanent host, deploy with the included `Dockerfile` + `fly.toml` (`fly launch` / Laravel Cloud) and point a **second** Pixelforge API key’s webhook at `https://<host>/webhooks/pixelforge`.

## Features

1. **Generate** — prompt / size / quality / reference URLs with live max estimate
2. **Credits** — balance, fake buy packs ($5 / $10 / $25), hold → settle / refund
3. **History** — live status polling, estimate vs actual, images
4. **Webhooks** — signature check, `evt_` dedupe, monotonic status, charge once
5. **Admin** — Filament usage/profit report by UTC day and user, reconcile vs `GET /v1/usage`

## Money rules

- Estimate uses worst-case text (+15%) and max reasoning tokens, then × 1.25
- Actual cost from `usage` × frozen `rates`, then × 1.25
- Failed generations cost `$0` and refund any hold
