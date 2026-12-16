<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') — Admin Teleport.Net</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v={{ time() }}" sizes="512x512">
    <link rel="shortcut icon" type="image/png" href="{{ asset('favicon.png') }}?v={{ time() }}">
    @php $assets = rtrim(config('app.url'), '/').'/assets'; @endphp
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..600&family=Plus+Jakarta+Sans:wght@500..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ $assets }}/css/admin.css?v={{ filemtime(public_path('assets/css/admin.css')) }}">
    <script>
        try {
            if (localStorage.getItem('teleport_sidebar') === 'collapsed') {
                document.documentElement.classList.add('sidebar-collapsed');
            }
        } catch (e) {}
    </script>
    @stack('head')
</head>
<body>
@php
    use App\Support\HakAksesAdmin;
    use App\Models\PesanKontak;
    use TeleportLegacy\Helpers\WebsiteHelper;

    $adminUser = auth('admin')->user();
    $websiteOn = WebsiteHelper::isEnabled();
    $active = request()->route()?->getName() ?? '';

    $roleLabel = match ($adminUser->peran ?? '') {
        'superadmin' => 'Super Admin',
        'admin' => 'Admin',
        'operator' => 'Operator',
        'pimpinan' => 'Pimpinan',
        default => ucfirst((string) ($adminUser->peran ?? 'admin')),
    };
    $initial = strtoupper(mb_substr(trim((string) ($adminUser->nama_lengkap ?: $adminUser->username ?: 'A')), 0, 1));

    $menuMain = [
        ['key' => 'dashboard', 'route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'ikon' => 'dashboard', 'label' => 'Dashboard'],
        ['key' => 'livechat', 'route' => 'admin.livechat.index', 'match' => 'admin.livechat.', 'ikon' => 'headset', 'label' => 'Live Chat Operator'],
        ['key' => 'settings', 'route' => 'admin.settings.index', 'match' => 'admin.settings.', 'ikon' => 'home', 'label' => 'Pengaturan Website'],
        ['key' => 'knowledge', 'route' => 'admin.knowledge.index', 'match' => 'admin.knowledge.', 'ikon' => 'ai', 'label' => 'Basis Pengetahuan Chatbot'],
        ['key' => 'packages', 'route' => 'admin.packages.index', 'match' => 'admin.packages.', 'ikon' => 'tag', 'label' => 'Paket Internet'],
        ['key' => 'features', 'route' => 'admin.features.index', 'match' => 'admin.features.', 'ikon' => 'layers', 'label' => 'Fitur Layanan'],
        ['key' => 'areas', 'route' => 'admin.areas.index', 'match' => 'admin.areas.', 'ikon' => 'map', 'label' => 'Cakupan Area'],
        ['key' => 'orders', 'route' => 'admin.orders.index', 'match' => 'admin.orders.', 'ikon' => 'ticket', 'label' => 'Order Pemasangan'],
        ['key' => 'contacts', 'route' => 'admin.contacts.index', 'match' => 'admin.contacts.', 'ikon' => 'chat', 'label' => 'Pesan Kontak'],
        ['key' => 'promos', 'route' => 'admin.promos.index', 'match' => 'admin.promos.', 'ikon' => 'news', 'label' => 'Promo dan Penawaran'],
        ['key' => 'faqs', 'route' => 'admin.faqs.index', 'match' => 'admin.faqs.', 'ikon' => 'faq', 'label' => 'FAQ'],
        ['key' => 'outages', 'route' => 'admin.outages.index', 'match' => 'admin.outages.', 'ikon' => 'news', 'label' => 'Gangguan Area'],
    ];

    $menuSystem = [
        ['key' => 'users', 'route' => 'admin.users.index', 'match' => 'admin.users.', 'ikon' => 'shield', 'label' => 'Manajemen Pengguna'],
        ['key' => 'conversations', 'route' => 'admin.conversations.index', 'match' => 'admin.conversations.', 'ikon' => 'chat', 'label' => 'Riwayat Percakapan'],
        ['key' => 'prompts', 'route' => 'admin.prompts.index', 'match' => 'admin.prompts.', 'ikon' => 'ai', 'label' => 'Prompt AI'],
    ];

    $menuMain = array_values(array_filter($menuMain, fn ($m) => HakAksesAdmin::bolehLihat($m['key'])));
    $menuSystem = array_values(array_filter($menuSystem, fn ($m) => HakAksesAdmin::bolehLihat($m['key'])));

    $pesanKontakBaru = 0;
    $liveChatPending = 0;
    try {
        if (HakAksesAdmin::bolehLihat('contacts')) {
            $pesanKontakBaru = PesanKontak::query()->where('status', 'baru')->count();
        }
    } catch (\Throwable) {
        $pesanKontakBaru = 0;
    }

    try {
        if (HakAksesAdmin::bolehLihat('livechat')) {
            $liveChatPending = \App\Models\SesiChat::query()
                ->where('status', 'escalated')
                ->where(function ($q) {
                    $q->whereNull('metadata')
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.live_status')) != 'accepted'")
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.live_status')) IS NULL");
                })
                ->count();
        }
    } catch (\Throwable) {
        $liveChatPending = 0;
    }

    $isActive = function (string $match) use ($active): bool {
        return $active === $match || str_starts_with($active, $match);
    };
@endphp

<div class="admin-layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-logo">
                <img src="{{ $assets }}/images/logo-teleport.png?v={{ time() }}" alt="Teleport.Net" class="brand-logo-img" width="160" height="36">
                <div class="brand-text">
                    <div class="brand-sub">Admin Panel</div>
                </div>
            </div>
        </div>

        <nav class="sidebar-nav" id="sidebarNav">
            <div class="nav-section-label"><span>MENU UTAMA</span></div>
            @foreach($menuMain as $item)
                <a href="{{ route($item['route']) }}"
                   class="nav-item {{ $isActive($item['match']) ? 'active' : '' }}"
                   data-tooltip="{{ $item['label'] }}">
                    <span class="nav-icon">@include('admin.partials.icons.'.$item['ikon'])</span>
                    <span class="nav-label">
                        {{ $item['label'] }}
                        @if($item['key'] === 'contacts' && $pesanKontakBaru > 0)
                            <span class="nav-badge">{{ $pesanKontakBaru }}</span>
                        @endif
                        @if($item['key'] === 'livechat' && $liveChatPending > 0)
                            <span class="nav-badge" style="background:#ef4444;" id="liveChatNavBadge">{{ $liveChatPending }}</span>
                        @endif
                    </span>
                </a>
            @endforeach

            @if(count($menuSystem))
                <div class="nav-section-label nav-section-gap"><span>SISTEM</span></div>
                @foreach($menuSystem as $item)
                    <a href="{{ route($item['route']) }}"
                       class="nav-item {{ $isActive($item['match']) ? 'active' : '' }}"
                       data-tooltip="{{ $item['label'] }}">
                        <span class="nav-icon">@include('admin.partials.icons.'.$item['ikon'])</span>
                        <span class="nav-label">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            @endif
        </nav>
        <script>
            (function () {
                var nav = document.getElementById('sidebarNav');
                if (!nav) return;
                var activeItem = nav.querySelector('.nav-item.active');
                if (activeItem) {
                    activeItem.scrollIntoView({ block: 'nearest', inline: 'nearest' });
                } else {
                    try {
                        var saved = sessionStorage.getItem('teleport_sidebar_scroll');
                        if (saved !== null) nav.scrollTop = parseInt(saved, 10) || 0;
                    } catch (e) {}
                }
            })();
        </script>

        <div class="sidebar-footer">
            <div class="sidebar-profile">
                <div class="profile-avatar">{{ $initial }}</div>
                <div class="profile-info">
                    <div class="profile-name">{{ $adminUser->username }}</div>
                    <div class="profile-role">{{ $roleLabel }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}" class="sidebar-logout-form">
                @csrf
                <button type="submit" class="sidebar-logout" data-tooltip="Logout">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                    <span class="logout-text">Logout</span>
                </button>
            </form>
        </div>
        <button type="button" class="sidebar-edge-toggle" id="sidebarCollapseBtn" aria-label="Ciutkan sidebar" title="Ciutkan sidebar">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M15 18l-6-6 6-6"/></svg>
        </button>
    </aside>

    <div class="main-wrapper">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="topbar-menu-btn" id="sidebarOpenBtn" aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="topbar-heading">
                    <h1 class="topbar-title">@yield('heading', 'Admin')</h1>
                    <p class="topbar-subtitle">@yield('subtitle', 'Teleport.Net')</p>
                </div>
            </div>
            <div class="topbar-right">
                <a href="{{ route('home') }}" target="_blank" class="topbar-link hide-mobile" title="Lihat website">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6M15 3h6v6M10 14L21 3"/></svg>
                    Website
                </a>
                @if(HakAksesAdmin::bolehTulis('settings'))
                <form method="POST" action="{{ route('admin.settings.website') }}" class="website-toggle-form">
                    @csrf
                    <div class="website-switch-wrap">
                        <span class="website-switch-title">Website</span>
                        <button type="submit"
                            class="website-switch {{ $websiteOn ? 'is-on' : 'is-off' }}"
                            aria-label="Website {{ $websiteOn ? 'aktif' : 'nonaktif' }} — klik untuk ubah"
                            title="Klik untuk {{ $websiteOn ? 'matikan' : 'nyalakan' }} website">
                            <span class="website-switch-track">
                                <span class="switch-option switch-off">OFF</span>
                                <span class="switch-option switch-on">ON</span>
                                <span class="switch-knob" aria-hidden="true"></span>
                            </span>
                        </button>
                    </div>
                </form>
                @endif
                <div class="topbar-clock" id="topbarClock">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                    <span id="clockText"></span>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="btn-topbar-logout">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                        Logout
                    </button>
                </form>
            </div>
        </header>

        <main class="page-content">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-error">{{ session('error') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<script src="{{ $assets }}/js/admin.js"></script>
@stack('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('.panel-form, .card');
    
    forms.forEach(container => {
        if(container.querySelector('table')) return; // Abaikan tabel utama
        
        const heading = container.querySelector('h2, h3');
        const form = container.querySelector('form');
        
        if (heading && form && heading.textContent.toLowerCase().includes('tambah')) {
            const hasError = document.querySelector('.alert-danger') || document.querySelector('.text-danger') || container.querySelector('.text-danger');
            
            if (!hasError) {
                container.style.display = 'none';
            }
            
            // Hapus tanda + yang mungkin sudah ada di text html aslinya
            let cleanText = heading.textContent.replace(/^\+\s*/, '').trim();
            
            const btn = document.createElement('button');
            btn.className = hasError ? 'btn btn-danger' : 'btn btn-primary';
            btn.style.marginBottom = '15px';
            btn.innerHTML = hasError ? 'Batal Tambah' : ('+ ' + cleanText);
            
            btn.addEventListener('click', function() {
                if (container.style.display === 'none') {
                    container.style.display = 'block';
                    btn.innerHTML = 'Batal Tambah';
                    btn.className = 'btn btn-danger';
                } else {
                    container.style.display = 'none';
                    btn.innerHTML = '+ ' + cleanText;
                    btn.className = 'btn btn-primary';
                }
            });
            
            container.parentNode.insertBefore(btn, container);
        }
    });
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const tables = document.querySelectorAll('.data-table, table.table');
    tables.forEach(table => {
        // Jangan tambahkan search bar jika tabel terlalu kecil, sudah ada, atau bukan tabel data utama (tidak punya thead)
        if (table.closest('.no-search')) return;
        if (!table.querySelector('thead')) return;
        
        const searchContainer = document.createElement('div');
        searchContainer.className = 'table-search-container';
        searchContainer.innerHTML = `
            <div class="search-box">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" class="table-search-input" placeholder="Cari data di tabel ini...">
            </div>
        `;
        
        // Letakkan sebelum tabel atau sebelum wrapper tabel
        table.parentNode.insertBefore(searchContainer, table);
        
        const searchInput = searchContainer.querySelector('input');
        const rows = table.querySelectorAll('tbody tr');
        
        searchInput.addEventListener('keyup', function(e) {
            const val = e.target.value.toLowerCase();
            let hasVisibleRow = false;
            
            rows.forEach(row => {
                // Lewati baris "data kosong"
                if (row.classList.contains('empty-row')) return;
                
                const text = row.textContent.toLowerCase();
                if (text.includes(val)) {
                    row.style.display = '';
                    hasVisibleRow = true;
                } else {
                    row.style.display = 'none';
                }
            });
        });
    });
});
</script>
</body>
</html>
