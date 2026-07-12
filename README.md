# 🔐 SecretDrop

> Securely share sensitive text and files through encrypted, self-destructing links.

SecretDrop is a zero-knowledge secret-sharing application. Secrets are encrypted
in the browser before they ever reach the server, so the backend only ever stores
ciphertext it cannot read.

## ✨ Features

- 🛡️ **Client-side encryption** — AES-256 keys are generated in the browser and the
  decryption key is kept in the URL fragment (`#key`), which is never sent to the
  server.
- 📝 **Secret types** — text and file uploads (drag & drop, progress, chunked/resumable).
- 🔑 **Access control** — optional password protection, expiration windows, max
  views, and burn-after-read/download.
- 💥 **Self-destructing links** — secrets are deleted after expiry, max views, or
  first access.
- 📊 **Audit logging** — created, viewed, downloaded, deleted, expired, failed
  password attempts.
- 🌐 **Public REST API** — create / read metadata / delete secrets with scoped API keys.
- 📱 **QR codes** — generated for easy sharing.

## 🧱 Tech Stack

- **Backend:** 🐘 Laravel 13, PostgreSQL, Redis, Queues, Scheduler
- **Frontend:** ⚡ Livewire 3 + Volt, Tailwind CSS, Alpine.js
- **Storage:** 💾 Local or S3-compatible (Laravel Filesystem, signed download URLs)

## 📋 Requirements

- 🐘 PHP `^8.3`
- 📦 Composer
- 🗄️ PostgreSQL
- ⚡ Redis
- 🟢 Node.js + npm

## 🚀 Installation

```bash
git clone git@github.com:mentamarindos/securedrop.git
cd securedrop

composer install
npm install && npm run build

cp .env.example .env
php artisan key:generate

# Configure DB / Redis credentials in .env, then:
php artisan migrate

php artisan serve
```

🐳 For a containerized setup, see `docker-compose.yml` and `Dockerfile`.

## 🔒 Security Model

1. 🌐 The browser generates a random AES-256 key and encrypts the secret locally.
2. 🔗 The server receives only `https://app.com/s/{id}` — the `#encryptionKey`
   fragment stays client-side and is never transmitted.
3. 🔑 An optional password derives a second encryption key for an added layer.
4. 🎲 Secret IDs are secure random strings (never sequential).

## 📄 License

📜 MIT
