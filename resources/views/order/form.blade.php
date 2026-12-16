<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Order Pemasangan Baru</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..600&family=Plus+Jakarta+Sans:wght@500..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/public.css') }}">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
</head>
<body class="order-page-body order-register-body">

<header class="order-register-header">
    <div class="container order-register-header-inner">
        <a href="{{ route('home') }}" class="logo">
            <img src="{{ asset('assets/images/logo-teleport.png') }}" alt="Teleport.Net" class="logo-img" width="160" height="40">
        </a>
        <a href="{{ route('packages') }}" class="btn btn-outline btn-sm">← Paket</a>
    </div>
</header>

<main class="order-register-main">
    <div class="container order-register-container">
        <div class="order-register-hero">
            <img src="{{ asset('assets/images/logo-teleport.png') }}" alt="" class="order-register-hero-logo" width="120" height="30">
            <h1>ORDER PEMASANGAN BARU</h1>
            <p>Pendaftaran Pelanggan Internet Teleport.Net</p>
        </div>

        @if(session('order_error'))
            <div class="order-alert order-alert-error">{{ session('order_error') }}</div>
        @endif

        <form method="POST" action="{{ route('order.store') }}" enctype="multipart/form-data" class="order-register-form" id="orderForm">
            @csrf
            <input type="hidden" name="paket_slug" id="paketSlug" value="{{ $selectedPackage['slug'] ?? '' }}">
            <input type="hidden" name="paket_internet_id" id="paketInternetId" value="{{ $selectedPackage['paket_internet_id'] ?? '' }}">
            <input type="hidden" name="latitude" id="orderLat" value="">
            <input type="hidden" name="longitude" id="orderLng" value="">

            <div class="order-register-meta">
                <div class="order-register-id">
                    <span class="order-register-id-label">ID ORDER (SISTEM)</span>
                    <strong id="previewIdOrder">{{ $previewId }}</strong>
                </div>
                <div class="order-register-status-note">
                    <strong>Status order akan otomatis masuk sebagai PROSES.</strong>
                </div>
            </div>

            <section class="order-register-section">
                <h2 class="order-register-section-title">DATA PELANGGAN</h2>
                <div class="order-fields-grid">
                    <div class="form-group">
                        <label for="tanggal_order">Tanggal Order <span class="req">*</span></label>
                        <input type="date" id="tanggal_order" name="tanggal_order" value="{{ $today }}" required class="order-readonly" readonly>
                    </div>
                    <div class="form-group">
                        <label for="jenis_layanan_display">Jenis Koneksi <span class="req">*</span></label>
                        <input type="text" id="jenis_layanan_display" value="📡 Fiber Optic" readonly class="order-readonly">
                        <input type="hidden" id="jenis_layanan" name="jenis_layanan" value="fiber_optic">
                    </div>
                    <div class="form-group order-field-full">
                        <label for="nama_customer">Nama Customer <span class="req">*</span></label>
                        <input type="text" id="nama_customer" name="nama_customer" required placeholder="Nama lengkap sesuai KTP" value="{{ old('nama_customer') }}">
                    </div>
                    <div class="form-group order-field-full">
                        <label for="alamat_pemasangan">Alamat Pemasangan <span class="req">*</span></label>
                        <textarea id="alamat_pemasangan" name="alamat_pemasangan" rows="3" required placeholder="Alamat lengkap">{{ old('alamat_pemasangan') }}</textarea>
                    </div>
                    <div class="form-group">
                        <label for="no_telepon">No. Telephone <span class="req">*</span></label>
                        <input type="tel" id="no_telepon" name="no_telepon" required placeholder="08xxxxxxxxxx" value="{{ old('no_telepon') }}">
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="email@contoh.com" value="{{ old('email') }}">
                    </div>
                </div>

                <div class="form-group order-field-full order-map-block">
                    <label for="orderLocationSearch">Cari Lokasi / Daerah</label>
                    <div class="order-location-search-row">
                        <input type="search" id="orderLocationSearch" placeholder="Contoh: Bogor, Bekasi..." autocomplete="off">
                        <button type="button" class="btn btn-primary btn-sm" id="btnLocationSearch">Cari</button>
                    </div>
                    <ul id="orderLocationResults" class="order-location-results" hidden></ul>
                    <div class="order-area-chips" id="orderAreaChips" hidden></div>
                    <label class="order-map-label">Lokasi Google Maps</label>
                    <div class="order-map-toolbar">
                        <button type="button" class="btn btn-outline btn-sm" id="btnMyLocation">📍 Lokasi Saya</button>
                        <a href="https://www.google.com/maps" class="btn btn-outline btn-sm" id="btnPickOnGoogleMaps" target="_blank" rel="noopener">🗺️ Google Maps</a>
                        <a href="#" class="btn btn-outline btn-sm" id="btnOpenMaps" target="_blank" rel="noopener" hidden>Buka Pin</a>
                    </div>
                    <div class="order-location-help" id="orderLocationHelp" hidden>
                        <strong>Lokasi GPS tidak bisa diakses.</strong>
                        <span id="orderLocationHelpText">Gunakan pencarian, klik peta, atau paste link.</span>
                    </div>
                    <div id="orderPickMap" class="order-pick-map order-pick-map-lg" aria-label="Pilih lokasi pemasangan"></div>
                    <p class="form-hint" id="orderCoordsHint">Klik peta untuk menentukan titik lokasi</p>
                    <div class="order-coords-row"><span id="orderCoordsDisplay">📌 —</span></div>
                    <input type="url" id="link_maps" name="link_maps" placeholder="Paste link Google Maps (opsional)" value="{{ old('link_maps') }}">
                </div>

                <div class="form-group order-field-full order-ktp-block">
                    <label>Foto KTP Pelanggan</label>
                    <div class="order-ktp-actions">
                        <button type="button" class="btn btn-outline btn-sm order-ktp-btn" id="btnKtpCamera">📷 Ambil Foto</button>
                        <button type="button" class="btn btn-outline btn-sm order-ktp-btn" id="btnKtpGallery">Pilih File</button>
                        <input type="file" id="foto_ktp_camera" accept="image/*" capture="environment" class="order-file-input-hidden" tabindex="-1" aria-hidden="true">
                        <input type="file" id="foto_ktp" name="foto_ktp" accept="image/jpeg,image/png,image/webp" class="order-file-input-hidden" tabindex="-1" aria-hidden="true">
                    </div>
                    <div class="order-ktp-preview" id="ktpPreview" hidden>
                        <img id="ktpPreviewImg" src="" alt="Preview KTP">
                        <p id="ktpPreviewHint">Foto siap</p>
                    </div>
                </div>
            </section>

            <section class="order-register-section">
                <h2 class="order-register-section-title">PILIH PAKET INTERNET</h2>
                <div class="order-paket-loading" id="paketLoading" hidden>Memuat paket...</div>
                <div class="order-paket-empty" id="paketEmpty" hidden>Belum ada paket Fiber Optic.</div>
                <div class="order-paket-grid" id="paketGrid" role="radiogroup" aria-label="Pilih paket"></div>
                <div class="order-paket-summary" id="paketSummary" hidden>
                    <div class="order-paket-summary-row"><span id="summaryPaketNama">—</span><strong id="summaryHargaPaket">—</strong></div>
                    <div class="order-paket-summary-row"><span>PPN 11%</span><strong id="summaryPpn">—</strong></div>
                    <div class="order-paket-summary-row order-paket-summary-total"><span>Total</span><strong id="summaryTotal">—</strong></div>
                </div>
                <div class="order-promo-block">
                    <label for="kode_promo">Kode Referral / Promo</label>
                    <div class="order-promo-row">
                        <input type="text" id="kode_promo" name="kode_promo" placeholder="Masukkan kode" autocomplete="off">
                        <button type="button" class="btn btn-outline btn-sm" id="btnApplyPromo">Terapkan</button>
                        <button type="button" class="btn btn-outline btn-sm" id="btnResetPromo" hidden>Reset</button>
                    </div>
                    <p class="form-hint" id="promoHint">Opsional — jika punya kode promo.</p>
                </div>
            </section>

            <section class="order-register-section">
                <h2 class="order-register-section-title">INFORMASI ORDER</h2>
                <div class="form-group order-field-full">
                    <label for="sales_marketing">Sales / Marketing <span class="req">*</span></label>
                    <select id="sales_marketing" name="sales_marketing" required>
                        <option value="">-- Pilih --</option>
                        @foreach ($salesList as $salesName)
                            <option value="{{ $salesName }}" @selected(old('sales_marketing') === $salesName)>{{ $salesName }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group order-field-full">
                    <label for="catatan">Catatan</label>
                    <textarea id="catatan" name="catatan" rows="3">{{ old('catatan') }}</textarea>
                </div>
            </section>

            <div class="order-register-submit">
                <button type="submit" class="btn btn-primary btn-lg btn-block" id="btnSimpanOrder">SUBMIT</button>
            </div>
        </form>
    </div>
</main>

<div id="ktpCameraModal" class="order-camera-modal" hidden>
    <div class="order-camera-modal-backdrop" id="ktpCameraBackdrop"></div>
    <div class="order-camera-modal-panel" role="dialog" aria-modal="true">
        <video id="ktpCameraVideo" autoplay playsinline muted></video>
        <canvas id="ktpCameraCanvas" hidden></canvas>
        <div class="order-camera-modal-actions">
            <button type="button" class="btn btn-primary btn-sm" id="btnKtpCapture">Ambil Foto</button>
            <button type="button" class="btn btn-outline btn-sm" id="btnKtpCameraClose">Batal</button>
        </div>
    </div>
</div>

<script>
window.OrderFormConfig = {
    packages: {!! json_encode(array_map(fn ($p) => [
        'id' => (int) $p['paket_internet_id'],
        'slug' => (string) $p['slug'],
        'nama' => (string) $p['nama_paket'],
        'mbps' => (int) $p['kecepatan_unduh'],
        'harga' => (float) $p['harga'],
        'jenis_layanan' => (string) ($p['jenis_layanan'] ?? 'fiber_optic'),
        'deskripsi' => (string) ($p['deskripsi'] ?? ''),
    ], $allPackages), JSON_UNESCAPED_UNICODE) !!},
    preselectSlug: {!! json_encode($selectedPackage['slug'] ?? '') !!},
    ppnPersen: 11,
    coverageAreas: {!! json_encode($coverageAreas, JSON_UNESCAPED_UNICODE) !!}
};
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="{{ asset('assets/js/leaflet-osm.js') }}"></script>
<script src="{{ asset('assets/js/order-form.js') }}"></script>
</body>
</html>
