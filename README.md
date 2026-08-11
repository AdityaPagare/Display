# BioDisplayBackend

Laravel backend powering the **BioDisplay** (Enterprise Digital Signage / Display Management System) for Bio-Rad's Television commercial displays.

This backend handles device registration and pairing, real-time content delivery, device status tracking for the User client app. It is consumed by two separate frontends:

- **Admin Panel** — browser-based dashboard for managing displays, pushing content, and monitoring device status (part of this repo).
- **Tizen Client App** — the app running on each physical display (separate repository), which registers itself, pairs with the admin panel via a QR code / pairing code, and receives content and commands in real time.

---

## Tech Stack

- **Framework:** Laravel 13
- **Real-time:** Laravel Reverb (self-hosted WebSocket server, Pusher-protocol compatible)
- **Database:** MySQL
- **Auth:** Laravel session-based auth (admin panel), per-device HMAC signatures (Tizen devices)
- **Deployment target:** Azure App Service
- **Local dev environment:** Windows + Laragon

---

## Core Features

- **Device registration & pairing** — Tizen displays self-register on first boot and generate a QR code / pairing code; an admin pairs the device to a name/location via the dashboard.
- **Content push** — Admins push images or videos to one or more paired displays. Content is delivered via signed, time-limited URLs (no session required on the display side) and pushed instantly over Reverb WebSocket broadcasts.
- **Live device status** — Displays report heartbeat/status so the dashboard can show online/offline state per device.
- **Screen sharing (WebRTC)** — Admins can initiate a screen-share session with a display; SDP/ICE signaling is relayed over an authenticated private WebSocket channel.
- **Per-device security** — Each device is issued its own secret at pairing time and signs subsequent API requests with an HMAC signature, rather than relying on a single shared credential across the fleet.

---

## Local Development Setup

### Prerequisites

- PHP 8.3+
- Composer
- MySQL (via Laragon or standalone)
- Node.js 18+ (for frontend asset building, if applicable)

### Setup

```bash
git clone <repo-url>
cd BioDisplayBackend
composer install
cp .env.example .env
php artisan key:generate
```

Configure your `.env` — at minimum:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=biodisplay
DB_USERNAME=root
DB_PASSWORD=

REVERB_APP_ID=
REVERB_APP_KEY=
REVERB_APP_SECRET=
REVERB_HOST=127.0.0.1
REVERB_PORT=8080

CORS_ALLOWED_ORIGINS=http://127.0.0.1:8000,http://localhost:8000
REVERB_ALLOWED_ORIGINS=http://127.0.0.1:8000,http://localhost:8000

SESSION_SECURE_COOKIE=false
```

Run migrations and the storage symlink:

```bash
php artisan migrate
php artisan storage:link
```

Start the app (Laragon serves this automatically, or run manually):

```bash
php artisan serve
```

Start the Reverb WebSocket server (separate process, required for real-time features):

```bash
php artisan reverb:start
```

---

## Deployment (Azure App Service)

This app is deployed via GitHub Actions to Azure App Service. Key points for production configuration:

- Set `APP_ENV=production` and `APP_DEBUG=false` explicitly in Azure Application Settings — the app will refuse to boot if `APP_DEBUG=true` is detected alongside `APP_ENV=production` (see `startup.sh`).
- Set `SESSION_SECURE_COOKIE=true` in production.
- Set `CORS_ALLOWED_ORIGINS` and `REVERB_ALLOWED_ORIGINS` to the real production domain(s) — do not leave these wildcarded.
- **Single-instance constraint:** Reverb currently runs without Redis-backed scaling. Do not scale this App Service Plan beyond 1 instance — broadcasts will not reliably reach all connected displays across multiple instances. See the security notes below for the upgrade path if multi-instance becomes necessary.
- Migrations currently run automatically on container boot (`startup.sh`). This is a known process gap — see Known Issues below.

---

## Security Notes

This project has been through a full security review. Key protections currently in place:

- **Signed URLs** for all content file delivery (no path traversal, no session dependency for device-facing content).
- **Per-device HMAC authentication** — each paired device has its own secret; API requests from devices are signed and verified per-device rather than via a shared credential.
- **Private WebSocket channels** — device status, content pushes, and screen-share signaling are only readable by authorized subscribers (authenticated admin sessions, or a device's own signed channel token).
- **Rate limiting** on login and device-registration endpoints.
- **Scoped CORS/Reverb origins** — no wildcard origins in production.

### Known deferred items

- **Reverb Redis-backed scaling** is not yet configured. Fine for single-instance deployment; required before scaling horizontally. See `config/reverb.php` scaling block.
- **Migration execution** currently happens automatically on every container boot rather than as a reviewed, separate CI/CD deployment step. Planned for a future pipeline improvement.

---

## Repository Structure Notes

- `routes/web.php` — admin panel routes (session-authenticated, browser-facing).
- `routes/api.php` — Tizen device-facing routes (per-device HMAC-authenticated, not session-based).
- Routes are defined explicitly (`Route::get`/`Route::post`), not via `Route::resource`.
- No role/permission system is currently implemented — all authenticated dashboard users have equal (admin-level) access.

---

## Related Repositories

- **Tizen Client App** — the display-side application that consumes this backend's API and WebSocket events.

---

## License

Proprietary — internal use for Bio-Rad digital signage deployment only.