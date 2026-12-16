@extends('admin.layout')
@section('heading', 'Promo dan Penawaran')
@section('title', 'Promo')
@section('subtitle', $canWrite ? 'Kelola kode promo, diskon & periode penawaran' : 'Lihat promo & penawaran aktif')
@section('content')

@if($canWrite)
<div class="card">
    <h2>Tambah Promo</h2>
    <form method="POST" action="{{ route('admin.promos.store') }}">
        @csrf
        <div class="form-row">
            <div class="form-group"><label>Judul</label><input type="text" name="judul" required></div>
            <div class="form-group"><label>Kode Promo</label><input type="text" name="kode_promo" placeholder="PROMO2026"></div>
            <div class="form-group">
                <label>Paket</label>
                <select name="paket_internet_id">
                    <option value="">- Semua Paket -</option>
                    @foreach($packages ?? [] as $p)
                        <option value="{{ $p->paket_internet_id }}">{{ $p->nama_paket }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" rows="2" required></textarea></div>
        <div class="form-row">
            <div class="form-group"><label>Diskon (%)</label><input type="number" name="diskon_persen" step="0.01" min="0" max="100"></div>
            <div class="form-group"><label>Diskon (Rp)</label><input type="number" name="diskon_nominal" min="0"></div>
            <div class="form-group"><label>Mulai</label><input type="date" name="mulai" required></div>
            <div class="form-group"><label>Berakhir</label><input type="date" name="berakhir" required></div>
            <div class="form-group">
                <label>Status</label>
                <select name="aktif"><option value="1">Aktif</option><option value="0">Nonaktif</option></select>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Tambah Promo</button>
    </form>
</div>
@endif

<div class="card">
    <h2>Daftar Promo</h2>
    <p class="text-muted" style="margin-bottom:1rem">Website menampilkan promo berstatus <strong>Aktif</strong> yang centang aktif + masih dalam periode.</p>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Judul</th><th>Kode</th><th>Paket</th><th>Diskon</th><th>Periode</th><th>Status</th>
                    @if($canWrite)<th>Aksi</th>@endif
                </tr>
            </thead>
            <tbody>
            @forelse($promos as $promo)
                @php
                    $berakhir = optional($promo->berakhir)->format('Y-m-d');
                    $kadaluarsa = $berakhir && $berakhir < now()->format('Y-m-d');
                @endphp
                <tr>
                    <td>{{ $promo->judul }}</td>
                    <td><code>{{ $promo->kode_promo ?: '-' }}</code></td>
                    <td>{{ $promo->package_name ?? 'Semua' }}</td>
                    <td>
                        @if($promo->diskon_persen)
                            {{ $promo->diskon_persen }}%
                        @elseif($promo->diskon_nominal)
                            Rp {{ number_format((float) $promo->diskon_nominal, 0, ',', '.') }}
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ optional($promo->mulai)->format('d/m/Y') }} – {{ optional($promo->berakhir)->format('d/m/Y') }}</td>
                    <td>
                        @if($kadaluarsa)
                            <span class="badge badge-high">Kadaluarsa</span>
                        @else
                            <span class="badge badge-resolved">Aktif</span>
                        @endif
                    </td>
                    @if($canWrite)
                    <td>
                        <div class="btn-group btn-group-tight">
                            <button type="button" class="btn btn-sm btn-secondary" onclick="editPromo(@js($promo))">Edit</button>
                            <form method="POST" action="{{ route('admin.promos.destroy', $promo->promo_id) }}" style="display:inline" onsubmit="return confirm('Hapus promo?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $canWrite ? 7 : 6 }}" class="text-muted">Belum ada promo</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($canWrite)
<div class="card" id="edit-promo" style="display:none">
    <h2>Edit Promo</h2>
    <form id="edit-promo-form" method="POST" action="#">
        @csrf @method('PUT')
        <div class="form-row">
            <div class="form-group"><label>Judul</label><input type="text" name="judul" id="promo-judul" required></div>
            <div class="form-group"><label>Kode Promo</label><input type="text" name="kode_promo" id="promo-kode"></div>
            <div class="form-group">
                <label>Paket</label>
                <select name="paket_internet_id" id="promo-paket">
                    <option value="">- Semua Paket -</option>
                    @foreach($packages ?? [] as $p)
                        <option value="{{ $p->paket_internet_id }}">{{ $p->nama_paket }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" id="promo-deskripsi" rows="2" required></textarea></div>
        <div class="form-row">
            <div class="form-group"><label>Diskon (%)</label><input type="number" name="diskon_persen" id="promo-diskon-persen" step="0.01" min="0" max="100"></div>
            <div class="form-group"><label>Mulai</label><input type="date" name="mulai" id="promo-mulai" required></div>
            <div class="form-group"><label>Berakhir</label><input type="date" name="berakhir" id="promo-berakhir" required></div>
            <div class="form-group">
                <label>Status</label>
                <select name="aktif" id="promo-aktif"><option value="1">Aktif</option><option value="0">Nonaktif</option></select>
            </div>
        </div>
        <div class="form-actions form-actions--inline">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <button type="button" class="btn btn-outline" onclick="document.getElementById('edit-promo').style.display='none'">Batal</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
const PROMO_UPDATE_BASE = @json(url('admin/promos'));

function promoDateValue(v) {
    if (!v) return '';
    return String(v).substring(0, 10);
}

function editPromo(d) {
    document.getElementById('edit-promo').style.display = 'block';
    document.getElementById('edit-promo-form').action = PROMO_UPDATE_BASE + '/' + d.promo_id;
    document.getElementById('promo-judul').value = d.judul || '';
    document.getElementById('promo-kode').value = d.kode_promo || '';
    document.getElementById('promo-paket').value = d.paket_internet_id || '';
    document.getElementById('promo-deskripsi').value = d.deskripsi || '';
    document.getElementById('promo-diskon-persen').value = d.diskon_persen || '';
    document.getElementById('promo-mulai').value = promoDateValue(d.mulai);
    document.getElementById('promo-berakhir').value = promoDateValue(d.berakhir);
    document.getElementById('promo-aktif').value = d.aktif ? '1' : '0';
    document.getElementById('edit-promo').scrollIntoView({behavior:'smooth'});
}
</script>
@endpush
@endif
@endsection
