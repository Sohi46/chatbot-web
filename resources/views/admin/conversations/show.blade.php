@extends('admin.layout')
@section('heading', 'Detail Percakapan')
@section('title', 'Conversation')
@section('content')

<p><a href="{{ route('admin.conversations.index') }}" class="btn btn-outline btn-sm">← Kembali</a></p>

@php
    $meta = is_array($session->metadata) ? $session->metadata : json_decode($session->metadata ?? '[]', true);
    $tipe = $meta['tipe_pelanggan'] ?? 'baru';
    $idPel = $meta['id_pel'] ?? null;
    $alamat = $meta['alamat'] ?? null;
@endphp

<div class="card">
    <div class="session-info" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
        <div>
            <p><strong>Session ID:</strong><br><code>{{ $session->kode_sesi }}</code></p>
            <p><strong>Nama Pengunjung:</strong><br>{{ $session->nama_pengunjung ?: 'Anonim' }}</p>
        </div>
        <div>
            <p><strong>Status Pelanggan:</strong><br>
                @if($tipe === 'lama')
                    <span class="badge" style="background:#dcfce7; color:#15803d; font-weight:600;">Pelanggan Lama</span>
                    @if($idPel) <div><strong style="color:#047857;">ID: {{ $idPel }}</strong></div> @endif
                @else
                    <span class="badge" style="background:#dbeafe; color:#1d4ed8; font-weight:600;">Pelanggan Baru</span>
                @endif
            </p>
            <p><strong>No. WhatsApp / HP:</strong><br>{{ $session->hp_pengunjung ?: '-' }}</p>
        </div>
        <div>
            <p><strong>Alamat / Wilayah:</strong><br>{{ $alamat ?: '-' }}</p>
            <p><strong>Status & IP:</strong><br><span class="badge badge-{{ $session->status }}">{{ $session->status }}</span> ({{ $session->alamat_ip ?: '-' }})</p>
        </div>
    </div>
</div>

<div class="card chat-detail">
    @forelse($session->pesan as $msg)
        @php
            $bubbleRole = $msg->peran === 'user' ? 'user' : 'assistant';
            $intentLabel = $msg->intent?->nama_intent;
            $metaParts = [];
            if ($intentLabel) {
                $metaParts[] = 'Intent: ' . $intentLabel;
            }
            if ($msg->token_dipakai) {
                $metaParts[] = 'Tokens: ' . $msg->token_dipakai;
            }
            if ($msg->waktu_respon_ms) {
                $metaParts[] = $msg->waktu_respon_ms . 'ms';
            }
        @endphp
        <div class="chat-bubble chat-{{ $bubbleRole }}">
            <div class="bubble-header">
                <strong>{{ $bubbleRole === 'user' ? 'Pelanggan' : 'TeleBot' }}</strong>
                <span class="bubble-time">{{ optional($msg->dibuat_pada)->format('H:i:s') }}</span>
            </div>
            <div class="bubble-content">{!! nl2br(e($msg->isi)) !!}</div>
            @if(count($metaParts) > 0)
                <div class="bubble-meta">{{ implode(' | ', $metaParts) }}</div>
            @endif
        </div>
    @empty
        <p class="text-muted">Belum ada pesan pada sesi ini.</p>
    @endforelse
</div>
@endsection
