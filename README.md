# Teleport Chatbot — Laravel

Aplikasi sudah dipindah ke **Laravel 12**. Database MySQL **`teleport_chatbot` tidak diubah** (schema tetap 19 tabel lama).

## URL (XAMPP)

Base: `http://localhost/chatbot_Web`  
Akses **tanpa** `/public` di URL. Root `.htaccess` + `index.php` meneruskan request ke Laravel.

| Area | URL |
|------|-----|
| Website | `http://localhost/chatbot_Web/` |
| Admin | `http://localhost/chatbot_Web/admin` |
| Admin login | `http://localhost/chatbot_Web/admin/login` |
| Order | `http://localhost/chatbot_Web/order` |
| Chat API | `http://localhost/chatbot_Web/api/telebot` |

URL lama `.../public/...` di-redirect 301 ke versi tanpa `/public`.

## Setup

1. Pastikan `.env` mengarah ke DB yang sama:
   - `DB_DATABASE=teleport_chatbot`
   - `DB_USERNAME=root`
   - `DB_PASSWORD=`
2. **Jangan** jalankan `php artisan migrate` untuk schema aplikasi (DB sudah ada lewat `database/schema_legacy.sql`).
3. Login admin pakai akun tabel `administrator` (mis. `admin`).

## Struktur penting

- `app/Models` — Eloquent map ke tabel existing
- `app/Http/Controllers` — route Laravel
- `app/Support/HakAksesAdmin.php` — ACL role (operator / admin / superadmin)
- `app/Support/PricingCatalog.php` — katalog retail/business + premium DB
- `legacy/src/` — engine chat NLP/AI (`TeleportLegacy\`)
- `public/widget` — TeleBot widget

## Fitur yang di-port

### Publik
- Home (carousel paket + premium + fitur + cara berlangganan CMS)
- Paket, FAQ, Promo, Lokasi (Leaflet map), Kontak, Profil, Order
- Chat API + widget
- Maintenance mode (`website.enabled`)

### Admin
- Paket retail **+ paket premium**
- Fitur layanan + CMS Cara Berlangganan
- KB, FAQ, Promo, Area (peta picker), Order (quick update + export Excel), Kontak, Gangguan
- Percakapan AI, User Management (+ matrix hak akses), Settings, AI Prompt (superadmin)

### Role
| Role | Akses |
|------|--------|
| operator | CMS konten + settings |
| admin | + users + chat |
| superadmin | + AI Prompt |

## Catatan

Kode lama ada di `legacy/` sebagai referensi. Logika chatbot tetap lewat `TeleportLegacy\`.
