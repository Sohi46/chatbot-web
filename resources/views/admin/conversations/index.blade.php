@extends('admin.layout')
@section('heading', 'Percakapan')
@section('title', 'Conversations')
@section('subtitle', 'Riwayat sesi chat TeleBot')
@section('content')

<div class="card">
    <h2>Riwayat Percakapan</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Session ID</th>
                    <th>Pelanggan</th>
                    <th>Status</th>
                    <th>Intent</th>
                    <th>Pesan</th>
                    <th>Mulai</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($sessions as $s)
                @php
                    $meta = is_array($s->metadata) ? $s->metadata : json_decode($s->metadata ?? '[]', true);
                    $tipe = $meta['tipe_pelanggan'] ?? 'baru';
                    $idPel = $meta['id_pel'] ?? null;
                    $alamat = $meta['alamat'] ?? null;
                @endphp
                <tr>
                    <td><code>{{ \Illuminate\Support\Str::limit($s->kode_sesi, 12, '...') }}</code></td>
                    <td>
                        <strong>{{ $s->nama_pengunjung ?: 'Anonim' }}</strong>
                        @if($s->hp_pengunjung)
                            <div><small class="text-muted">{{ $s->hp_pengunjung }}</small></div>
                        @endif
                    </td>
                    <td>
                        @if($tipe === 'lama')
                            <span class="badge" style="background:#dcfce7; color:#15803d; font-weight:600;">Pelanggan Lama</span>
                            @if($idPel)
                                <div><small style="color:#047857; font-weight:500;">ID: {{ $idPel }}</small></div>
                            @endif
                        @else
                            <span class="badge" style="background:#dbeafe; color:#1d4ed8; font-weight:600;">Pelanggan Baru</span>
                            @if($alamat)
                                <div><small class="text-muted" title="{{ $alamat }}">📍 {{ \Illuminate\Support\Str::limit($alamat, 20) }}</small></div>
                            @endif
                        @endif
                    </td>
                    <td><span class="badge badge-{{ $s->status }}">{{ $s->status }}</span></td>
                    <td>{{ $s->intent->nama_intent ?? '-' }}</td>
                    <td>{{ $s->pesan_count }}</td>
                    <td>{{ optional($s->mulai_pada)->format('d/m/Y H:i') }}</td>
                    <td>
                        <div style="display: flex; gap: 0.5rem; align-items: center; justify-content: flex-end; flex-wrap: nowrap; white-space: nowrap;">
                            <a href="{{ route('admin.conversations.show', $s->kode_sesi) }}" class="btn btn-sm btn-secondary">Detail</a>
                            @if(\App\Support\HakAksesAdmin::bolehTulis('conversations'))
                            <form method="POST" action="{{ route('admin.conversations.destroy', $s->sesi_chat_id) }}" onsubmit="return confirm('Yakin ingin menghapus riwayat percakapan ini?');" style="margin:0;">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm" style="background-color: #fef2f2; border: 1px solid #fca5a5; color: #dc2626;" title="Hapus Percakapan">Hapus</button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-muted">Belum ada sesi percakapan.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($sessions->hasPages())
        <div style="margin-top:1rem">{{ $sessions->links() }}</div>
    @endif
</div>
@endsection
