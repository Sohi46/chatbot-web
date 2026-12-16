# Teleport Chatbot Web

Aplikasi web layanan internet **Teleport** berbasis Laravel 12 dan MySQL, dilengkapi halaman informasi publik, formulir order pemasangan, peta cakupan area, panel admin, serta widget chatbot **TeleBot** (NLP + integrasi Google Gemini API) dengan fitur takeover live chat oleh admin.

## Teknologi

- PHP 8.2+ & Laravel 12
- MySQL (`teleport_chatbot`)
- Blade, Vanilla CSS/JS, Leaflet.js (peta cakupan area)
- Google Gemini API (opsional, dikonfigurasi lewat panel admin)

## Fitur Utama

**Halaman Publik**
- Beranda dengan daftar paket internet, paket premium, fitur layanan, dan alur berlangganan
- Halaman Paket, Promo, FAQ, Profil Perusahaan, Kontak, dan Lokasi/Cakupan Area (Leaflet Map)
- Formulir pendaftaran/order pemasangan beserta upload KTP dan titik koordinat lokasi
- Widget chatbot TeleBot + dukungan mode maintenance

**Panel Admin (`/admin`)**
- Manajemen paket internet & paket premium, fitur layanan, promo, FAQ, dan area layanan
- Basis pengetahuan (Knowledge Base), riwayat percakapan AI, serta pengaturan prompt & API key Gemini
- Live Chat (admin dapat mengambil alih sesi chat dari bot dan membalas langsung)
- Manajemen order pemasangan (update status & export Excel), pesan kontak, riwayat gangguan, dan manajemen user admin

**Pembagian Role Admin**
- `operator`: mengelola konten CMS, order, kontak, gangguan, live chat, dan pengaturan umum
- `admin`: seluruh akses operator ditambah manajemen user dan riwayat percakapan
- `superadmin`: akses penuh termasuk pengaturan AI Prompt dan API key

## Instalasi Lokal (XAMPP / Apache)

1. Clone repository ke folder `htdocs` (misalnya `C:\xampp\htdocs\chatbot_Web` atau `D:\xampp\htdocs\chatbot_Web`).
2. Install dependensi PHP:
   ```bash
   composer install
   ```
3. Salin file environment dan buat application key:
   ```bash
   copy .env.example .env
   php artisan key:generate
   ```
4. Buat database MySQL bernama `teleport_chatbot`, lalu import file `database/teleport_chatbot_full.sql` (tidak perlu menjalankan `php artisan migrate` karena struktur tabel dan data awal sudah tersedia di file SQL tersebut).
5. Sesuaikan koneksi database di `.env` jika berbeda dari default:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=teleport_chatbot
   DB_USERNAME=root
   DB_PASSWORD=
   ```
6. Akses lewat browser di `http://localhost/chatbot_Web` (root `.htaccess` dan `index.php` sudah meneruskan request tanpa perlu `/public` di URL).
7. Login ke `/admin/login` menggunakan akun default pada tabel `administrator`, lalu tambahkan API key Google Gemini di menu pengaturan admin jika ingin mengaktifkan respons AI.

## Akses URL Lokal

| Halaman | URL |
|---|---|
| Website Publik | `http://localhost/chatbot_Web/` |
| Form Order | `http://localhost/chatbot_Web/order` |
| Panel Admin | `http://localhost/chatbot_Web/admin` |
| Login Admin | `http://localhost/chatbot_Web/admin/login` |
| Endpoint Chatbot | `http://localhost/chatbot_Web/api/telebot` |

## Struktur Direktori

- `app/Http/Controllers/` : controller halaman publik, API chatbot, dan panel admin
- `app/Models/` : model Eloquent untuk tabel database `teleport_chatbot`
- `app/Support/` : helper hak akses admin (`HakAksesAdmin`), katalog harga, dan konten langganan
- `legacy/src/` : engine pemrosesan NLP, basis pengetahuan, order chatbot, dan integrasi Gemini (`TeleportLegacy\`)
- `public/widget/` : script dan styling widget TeleBot
- `database/teleport_chatbot_full.sql` : skema database dan data master awal
