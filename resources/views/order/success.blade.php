<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Order Berhasil — Teleport.Net</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..600&family=Plus+Jakarta+Sans:wght@500..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/public.css') }}">
</head>
<body class="order-page-body order-register-body">

<header class="order-register-header">
    <div class="container order-register-header-inner">
        <a href="{{ route('home') }}" class="logo">
            <img src="{{ asset('assets/images/logo-teleport.png') }}" alt="Teleport.Net" class="logo-img" width="160" height="40">
        </a>
    </div>
</header>

<main class="order-register-main">
    <div class="container order-register-container">
        <div class="order-success-modal">
            <div class="order-success-modal-icon">✅</div>
            <img src="{{ asset('assets/images/logo-teleport.png') }}" alt="Teleport" class="order-success-modal-logo" width="100" height="26">
            <h1>ORDER BERHASIL DISIMPAN!</h1>
            <p>Data telah masuk ke system.</p>

            <div class="order-success-modal-meta">
                <p>⏳ Status: <span class="order-status-badge">{{ $order->status_order }}</span></p>
                <p>Admin akan memproses order Anda.</p>
                <p class="order-success-id">ID Order: <strong>{{ $order->id_order }}</strong></p>
                @if($order->foto_ktp)
                    <p class="order-success-ktp">Foto KTP tersimpan di system</p>
                @endif
            </div>

            <div class="order-success-modal-actions">
                <a href="{{ $waReportUrl }}" class="btn btn-primary btn-lg" target="_blank" rel="noopener">
                    KIRIM RINGKASAN VIA WHATSAPP
                </a>
                <button type="button" class="btn btn-outline btn-lg" id="btnCopyReport">SALIN TEKS</button>
            </div>

            <pre class="order-report-text order-success-report" id="orderReportText">{{ $reportText }}</pre>

            <div class="order-success-modal-footer">
                <a href="{{ route('order.create') }}" class="btn btn-outline">INPUT ORDER BARU</a>
                <a href="{{ route('home') }}" class="btn btn-outline">Beranda Teleport.Net</a>
            </div>
        </div>
    </div>
</main>

<script>
(function () {
    const btn = document.getElementById('btnCopyReport');
    const pre = document.getElementById('orderReportText');
    if (!btn || !pre) return;
    btn.addEventListener('click', function () {
        const text = pre.textContent || '';
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function () {
                btn.textContent = 'TERSALIN!';
                setTimeout(function () { btn.textContent = 'SALIN TEKS'; }, 2000);
            });
        } else {
            const ta = document.createElement('textarea');
            ta.value = text;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
            btn.textContent = 'TERSALIN!';
            setTimeout(function () { btn.textContent = 'SALIN TEKS'; }, 2000);
        }
    });
})();
</script>
</body>
</html>
