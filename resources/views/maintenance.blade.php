<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title>Sedang Maintenance — Teleport.Net</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..600&family=Plus+Jakarta+Sans:wght@500..800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', system-ui, sans-serif;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(165deg, #0B1628 0%, #122240 45%, #1e3a5f 100%);
            color: #fff;
            padding: 1.5rem;
            padding-top: calc(1.5rem + env(safe-area-inset-top));
            padding-bottom: calc(1.5rem + env(safe-area-inset-bottom));
        }
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background:
                radial-gradient(ellipse 70% 50% at 20% 10%, rgba(56, 189, 248, 0.12) 0%, transparent 55%),
                radial-gradient(ellipse 50% 40% at 90% 90%, rgba(37, 99, 235, 0.15) 0%, transparent 50%);
            pointer-events: none;
        }
        .box { position: relative; width: 100%; max-width: 440px; text-align: center; }
        .brand { margin-bottom: 1.75rem; }
        .brand img {
            display: block; height: 44px; width: auto; max-width: 200px;
            margin: 0 auto; object-fit: contain;
        }
        .icon-wrap {
            width: 72px; height: 72px; margin: 0 auto 1.25rem;
            display: flex; align-items: center; justify-content: center;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px; font-size: 2rem;
        }
        h1 {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            font-size: clamp(1.45rem, 5vw, 1.75rem);
            font-weight: 800; margin-bottom: 0.65rem; letter-spacing: -0.02em;
        }
        .desc {
            color: rgba(255, 255, 255, 0.68); line-height: 1.7;
            font-size: 0.95rem; margin-bottom: 1.75rem;
        }
        .wa-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 18px; padding: 1.25rem 1.15rem 1.15rem;
            text-align: left; backdrop-filter: blur(10px);
        }
        .wa-card-label {
            font-size: 0.72rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.08em; color: rgba(255, 255, 255, 0.45); margin-bottom: 0.85rem;
        }
        .wa-btn {
            display: flex; align-items: center; gap: 0.85rem; width: 100%;
            padding: 0.9rem 1rem;
            background: linear-gradient(135deg, #25D366 0%, #1ebe57 100%);
            color: #fff; text-decoration: none; border-radius: 14px;
            box-shadow: 0 8px 24px rgba(37, 211, 102, 0.35);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .wa-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(37, 211, 102, 0.45);
        }
        .wa-btn:active { transform: translateY(0); }
        .wa-btn-icon {
            flex-shrink: 0; width: 42px; height: 42px;
            display: flex; align-items: center; justify-content: center;
            background: rgba(255, 255, 255, 0.2); border-radius: 12px;
        }
        .wa-btn-icon svg { width: 24px; height: 24px; }
        .wa-btn-text { flex: 1; min-width: 0; text-align: left; }
        .wa-btn-title { display: block; font-weight: 700; font-size: 0.95rem; margin-bottom: 0.15rem; }
        .wa-btn-number { display: block; font-size: 0.82rem; opacity: 0.9; font-weight: 500; }
        .wa-btn-arrow { flex-shrink: 0; opacity: 0.85; font-size: 1.1rem; }
        .wa-note {
            margin-top: 0.75rem; font-size: 0.78rem;
            color: rgba(255, 255, 255, 0.45); text-align: center; line-height: 1.5;
        }
        .footer-note { margin-top: 1.5rem; font-size: 0.78rem; color: rgba(255, 255, 255, 0.35); }
    </style>
</head>
<body>
@php
    $waUrl = $whatsappUrl ?? 'https://wa.me/6285155183049';
    $waDisplay = $whatsappDisplay ?? '0851-5518-3049';
    $waMessage = $whatsappMessage ?? rawurlencode('Halo Teleport, saya butuh bantuan saat website sedang maintenance.');
@endphp
    <div class="box">
        <div class="brand">
            <img src="{{ asset('assets/images/logo-teleport.png') }}" alt="Teleport.Net" width="200" height="44">
        </div>
        <div class="icon-wrap" aria-hidden="true">🔧</div>
        <h1>Website Sedang Maintenance</h1>
        <p class="desc">Maaf, website PT. Teleport Data Persada sedang tidak tersedia sementara. Tim kami sedang melakukan pemeliharaan. Silakan coba lagi nanti.</p>

        <div class="wa-card">
            <div class="wa-card-label">Butuh bantuan? Hubungi kami</div>
            <a href="{{ $waUrl }}?text={{ $waMessage }}" class="wa-btn" target="_blank" rel="noopener noreferrer">
                <span class="wa-btn-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                </span>
                <span class="wa-btn-text">
                    <span class="wa-btn-title">Chat WhatsApp CS</span>
                    <span class="wa-btn-number">{{ $waDisplay }}</span>
                </span>
                <span class="wa-btn-arrow" aria-hidden="true">→</span>
            </a>
            <p class="wa-note">Respon cepat saat jam operasional. Klik tombol untuk langsung chat.</p>
        </div>

        <p class="footer-note">© {{ date('Y') }} PT. Teleport Data Persada</p>
    </div>
</body>
</html>
