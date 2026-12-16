@extends('admin.layout')
@section('heading', 'Dashboard')
@section('title', 'Dashboard')
@section('subtitle', 'Teleport.Net')
@section('content')
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">💬</div>
        <div class="stat-info">
            <h3>{{ number_format($stats['total_conversations']) }}</h3>
            <p>Total Percakapan</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">🟢</div>
        <div class="stat-info">
            <h3>{{ number_format($stats['active_sessions']) }}</h3>
            <p>Sesi Aktif</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">📋</div>
        <div class="stat-info">
            <h3>{{ number_format($stats['total_orders']) }}</h3>
            <p>Total Order Pemasangan</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">⏳</div>
        <div class="stat-info">
            <h3>{{ number_format($stats['orders_proses']) }}</h3>
            <p>Order Proses / Confirmed</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">📍</div>
        <div class="stat-info">
            <h3>{{ number_format($stats['coverage_areas']) }}</h3>
            <p>Area Layanan</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">💬</div>
        <div class="stat-info">
            <h3>{{ number_format($stats['total_messages']) }}</h3>
            <p>Total Pesan</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">📚</div>
        <div class="stat-info">
            <h3>{{ number_format($stats['kb_articles']) }}</h3>
            <p>Artikel KB</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">❓</div>
        <div class="stat-info">
            <h3>{{ number_format($stats['total_faqs']) }}</h3>
            <p>FAQ</p>
        </div>
    </div>
</div>

<div class="dashboard-grid no-search">
    <div class="card">
        <h2>Top Intent (7 Hari)</h2>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Intent</th><th>Jumlah</th></tr></thead>
                <tbody>
                @forelse($topIntents as $intent)
                    <tr>
                        <td>{{ $intent->intent }}</td>
                        <td>{{ $intent->total }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="text-muted">Belum ada data</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>Percakapan Terbaru</h2>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Pelanggan</th><th>Intent</th><th>Pesan</th><th>Waktu</th></tr></thead>
                <tbody>
                @forelse($recentChats as $chat)
                    <tr>
                        <td>
                            @if(\App\Support\HakAksesAdmin::bolehLihat('conversations'))
                                <a href="{{ route('admin.conversations.show', $chat->kode_sesi) }}">{{ $chat->nama_pengunjung ?: 'Anonim' }}</a>
                            @else
                                {{ $chat->nama_pengunjung ?: 'Anonim' }}
                            @endif
                        </td>
                        <td><span class="badge">{{ $chat->intent->nama_intent ?? '-' }}</span></td>
                        <td>{{ $chat->msg_count }}</td>
                        <td>{{ optional($chat->mulai_pada)->format('d/m H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted">Belum ada percakapan</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
