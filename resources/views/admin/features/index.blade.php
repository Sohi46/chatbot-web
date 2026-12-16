@extends('admin.layout')
@section('heading', 'Fitur Layanan')
@section('title', 'Fitur')
@section('subtitle', $canWrite ? 'Kelola fitur layanan & cara berlangganan di beranda' : 'Lihat fitur layanan & cara berlangganan')
@section('content')

@php
$ikons = [
    'server' => 'Server / Broadband',
    'shield' => 'Keamanan / Stabil',
    'ethernet' => 'Kabel RJ-45',
    'globe' => 'Bandwidth Global',
    'wifi' => 'WiFi',
    'speed' => 'Kecepatan',
    'support' => 'Support 24/7',
    'router' => 'Router',
];
$packageNames = $packages->pluck('nama_paket', 'paket_internet_id');
@endphp

@if($canWrite)
<div class="card">
    <h2>Judul Section</h2>
    <form method="POST" action="{{ route('admin.features.section') }}">
        @csrf
        <div class="form-row">
            <div class="form-group">
                <label>Judul Section (contoh: FITUR LAYANAN)</label>
                <input type="text" name="section_title" value="{{ $sectionTitle }}" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Simpan Judul</button>
    </form>
</div>
@endif

@if($canWrite)
<div class="card" id="cara-berlangganan">
    <h2>Cara Berlangganan</h2>
    <p class="text-muted">Section ini tampil di halaman <strong>Beranda</strong> dan <strong>Paket</strong>.</p>
    <form method="POST" action="{{ route('admin.features.langganan') }}">
        @csrf
        <div class="form-row">
            <div class="form-group">
                <label>Tag Kecil</label>
                <input type="text" name="tag" value="{{ $langganan['tag'] }}" required>
            </div>
            <div class="form-group">
                <label>Judul Section</label>
                <input type="text" name="title" value="{{ $langganan['title'] }}" required>
            </div>
        </div>
        <div class="form-group">
            <label>Deskripsi</label>
            <textarea name="lead" rows="2" required>{{ $langganan['lead'] }}</textarea>
        </div>
        @foreach($langganan['steps'] as $idx => $step)
            @php $num = $idx + 1; @endphp
            <div class="form-row">
                <div class="form-group">
                    <label>Langkah {{ $num }} - Judul</label>
                    <input type="text" name="step_title_{{ $num }}" value="{{ $step['title'] }}" required>
                </div>
                <div class="form-group">
                    <label>Langkah {{ $num }} - Deskripsi</label>
                    <textarea name="step_desc_{{ $num }}" rows="2" required>{{ $step['description'] }}</textarea>
                </div>
            </div>
        @endforeach
        <div class="form-row">
            <div class="form-group">
                <label>Teks Tombol</label>
                <input type="text" name="cta_label" value="{{ $langganan['cta_label'] }}" required>
            </div>
            <div class="form-group">
                <label>Pesan Saat Tombol Diklik</label>
                <input type="text" name="cta_message" value="{{ $langganan['cta_message'] }}" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Simpan Cara Berlangganan</button>
    </form>
</div>
@endif

@if($canWrite)
<div class="card">
    <h2>Tambah Fitur Layanan</h2>
    <form method="POST" action="{{ route('admin.features.store') }}">
        @csrf
        <div class="form-group">
            <label>Judul / Teks Utama</label>
            <input type="text" name="judul" required placeholder="Layanan Broadband Internet dari 20 - 200 Mbps">
        </div>
        <div class="form-group">
            <label>Deskripsi (opsional, tampil di card)</label>
            <textarea name="deskripsi" rows="2" placeholder="Penjelasan singkat fitur"></textarea>
        </div>
        <div class="form-group">
            <label>Paket terkait (opsional)</label>
            <select name="paket_internet_id">
                <option value="">— Umum / tidak terkait paket —</option>
                @foreach($packages as $p)
                    <option value="{{ $p->paket_internet_id }}">{{ $p->nama_paket }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Ikon</label>
                <select name="ikon">
                    @foreach($ikons as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Urutan</label>
                <input type="number" name="urutan" value="0">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="aktif">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Tambah Fitur</button>
    </form>
</div>
@endif

<div class="card">
    <h2>Daftar Fitur Layanan</h2>
    @if($features->isEmpty())
        <p class="text-muted">Belum ada data.{{ $canWrite ? ' Tambah fitur lewat form di atas.' : '' }}</p>
    @else
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Urutan</th>
                    <th>Ikon</th>
                    <th>Judul</th>
                    <th>Paket</th>
                    <th>Status</th>
                    @if($canWrite)<th>Aksi</th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach($features as $f)
                <tr>
                    <td>{{ (int) $f->urutan }}</td>
                    <td>{{ $f->ikon }}</td>
                    <td>{{ $f->judul }}</td>
                    <td>{{ $packageNames[$f->paket_internet_id] ?? '-' }}</td>
                    <td>{{ $f->aktif ? '✅' : '❌' }}</td>
                    @if($canWrite)
                    <td>
                        <div class="btn-group btn-group-tight">
                            <button type="button" class="btn btn-sm btn-secondary" onclick="editFeature(@js($f))">Edit</button>
                            <form method="POST" action="{{ route('admin.features.destroy', $f->fitur_layanan_id) }}" style="display:inline" onsubmit="return confirm('Hapus fitur ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                    @endif
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

@if($canWrite)
<div class="card" id="edit-feature" style="display:none">
    <h2>Edit Fitur Layanan</h2>
    <form id="edit-feature-form" method="POST" action="#">
        @csrf @method('PUT')
        <div class="form-group">
            <label>Judul / Teks Utama</label>
            <input type="text" name="judul" id="feat-title" required>
        </div>
        <div class="form-group">
            <label>Deskripsi</label>
            <textarea name="deskripsi" id="feat-desc" rows="2"></textarea>
        </div>
        <div class="form-group">
            <label>Paket terkait (opsional)</label>
            <select name="paket_internet_id" id="feat-paket">
                <option value="">— Umum / tidak terkait paket —</option>
                @foreach($packages as $p)
                    <option value="{{ $p->paket_internet_id }}">{{ $p->nama_paket }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Ikon</label>
                <select name="ikon" id="feat-icon">
                    @foreach($ikons as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Urutan</label>
                <input type="number" name="urutan" id="feat-order">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="aktif" id="feat-active">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
        </div>
        <div class="form-actions form-actions--inline">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <button type="button" class="btn btn-outline" onclick="document.getElementById('edit-feature').style.display='none'">Batal</button>
        </div>
    </form>
</div>
@endif
@endsection

@push('scripts')
<script>
const FEAT_UPDATE_BASE = @json(url('admin/features'));

function editFeature(d) {
    document.getElementById('edit-feature').style.display = 'block';
    document.getElementById('edit-feature-form').action = FEAT_UPDATE_BASE + '/' + d.fitur_layanan_id;
    document.getElementById('feat-title').value = d.judul || '';
    document.getElementById('feat-desc').value = d.deskripsi || '';
    document.getElementById('feat-paket').value = d.paket_internet_id || '';
    document.getElementById('feat-icon').value = d.ikon || 'server';
    document.getElementById('feat-order').value = d.urutan ?? 0;
    document.getElementById('feat-active').value = d.aktif ? '1' : '0';
    document.getElementById('edit-feature').scrollIntoView({ behavior: 'smooth' });
}

if (window.location.hash === '#cara-berlangganan') {
    document.getElementById('cara-berlangganan')?.scrollIntoView({ behavior: 'smooth' });
}
</script>
@endpush
