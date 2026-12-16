<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Teleport.Net Admin</title>
    @php $assets = rtrim(config('app.url'), '/').'/assets'; @endphp
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..600&family=Plus+Jakarta+Sans:wght@500..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ $assets }}/css/admin.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="login-brand">
                <img src="{{ $assets }}/images/logo-teleport.png" alt="Teleport.Net" class="brand-logo-img">
                <p>Admin Panel</p>
            </div>
            @if ($errors->any())
                <div class="alert alert-error">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('admin.login.submit') }}">
                @csrf
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" required autofocus placeholder="Masukkan username">
                </div>
                <div class="form-group">
                    <label for="kata_sandi">Password</label>
                    <input type="password" id="kata_sandi" name="kata_sandi" required placeholder="Masukkan password">
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-lg card-submit">Masuk ke Admin Panel</button>
            </form>
            <p class="login-hint"><a href="{{ route('home') }}">← Kembali ke beranda</a></p>
        </div>
    </div>
</body>
</html>
