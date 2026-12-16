@extends('admin.layout')
@section('heading', 'Gangguan Area')
@section('title', 'Outages')
@section('subtitle', $canWrite ? 'Catat & kelola riwayat gangguan jaringan per wilayah' : 'Pantau riwayat gangguan jaringan')
@section('content')

@if($canWrite)
<div class="card">
    <h2>Catat Gangguan Baru</h2>
    <form method="POST" action="{{ route('admin.outages.store') }}">
        @csrf
        <div class="form-row">
            <div class="form-group"><label>Area</label><input type="text" name="wilayah" required placeholder="Jakarta Selatan"></div>
            <div class="form-group"><label>Judul</label><input type="text" name="judul" required placeholder="Gangguan jaringan fiber"></div>
            <div class="form-group"><label>Pelanggan Terdampak</label><input type="number" name="jumlah_terdampak" value="0"></div>
        </div>
        <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" rows="2"></textarea></div>
        <div class="form-row">
            <div class="form-group"><label>Mulai</label><input type="datetime-local" name="mulai_gangguan" required></div>
            <div class="form-group"><label>Selesai (opsional)</label><input type="datetime-local" name="selesai_gangguan"></div>
        </div>
        <button type="submit" class="btn btn-primary">Catat Gangguan</button>
    </form>
</div>
@endif

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>Area</th><th>Judul</th><th>Status</th><th>Mulai</th><th>Selesai</th><th>Dampak</th>
                @if($canWrite)<th>Aksi</th>@endif
            </tr>
        </thead>
        <tbody>
        @forelse($outages as $o)
            <tr>
                <td>{{ $o->wilayah }}</td>
                <td>{{ $o->judul }}</td>
                <td><span class="badge badge-{{ $o->status === 'ongoing' ? 'high' : 'resolved' }}">{{ $o->status }}</span></td>
                <td>{{ optional($o->mulai_gangguan)->format('d/m/Y H:i') }}</td>
                <td>{{ $o->selesai_gangguan ? optional($o->selesai_gangguan)->format('d/m/Y H:i') : '-' }}</td>
                <td>{{ $o->jumlah_terdampak }} pelanggan</td>
                @if($canWrite)
                <td>
                    <div class="action-group">
                        <div class="action-group-primary">
                            <button
                                type="button"
                                class="btn btn-sm btn-secondary"
                                data-edit-outage
                                data-id="{{ $o->riwayat_gangguan_id }}"
                                data-wilayah="{{ $o->wilayah }}"
                                data-judul="{{ $o->judul }}"
                                data-deskripsi="{{ $o->deskripsi }}"
                                data-mulai="{{ optional($o->mulai_gangguan)->format('Y-m-d\TH:i') }}"
                                data-selesai="{{ $o->selesai_gangguan ? optional($o->selesai_gangguan)->format('Y-m-d\TH:i') : '' }}"
                                data-dampak="{{ (int) $o->jumlah_terdampak }}"
                            >Edit</button>
                            @if($o->status === 'ongoing')
                                <form method="POST" action="{{ route('admin.outages.status', $o->riwayat_gangguan_id) }}">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="status" value="resolved">
                                    <input type="hidden" name="selesai_gangguan" value="{{ now()->format('Y-m-d\TH:i') }}">
                                    <button type="submit" class="btn btn-sm btn-success">Tandai Selesai</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.outages.status', $o->riwayat_gangguan_id) }}">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="status" value="ongoing">
                                    <button type="submit" class="btn btn-sm btn-outline">Aktifkan Lagi</button>
                                </form>
                            @endif
                        </div>
                        <div class="action-group-danger">
                            <form method="POST" action="{{ route('admin.outages.destroy', $o->riwayat_gangguan_id) }}" onsubmit="return confirm('Hapus data gangguan ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        </div>
                    </div>
                </td>
                @endif
            </tr>
        @empty
            <tr><td colspan="{{ $canWrite ? 7 : 6 }}" class="text-muted">Belum ada data gangguan</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@if($canWrite)
<div class="card" id="outage-edit-card" style="display:none">
    <h2>Edit Gangguan</h2>
    <form method="POST" action="#" id="outage-edit-form">
        @csrf @method('PUT')
        <div class="form-row">
            <div class="form-group"><label>Area</label><input type="text" name="wilayah" id="edit-wilayah" required></div>
            <div class="form-group"><label>Judul</label><input type="text" name="judul" id="edit-judul" required></div>
            <div class="form-group"><label>Pelanggan Terdampak</label><input type="number" name="jumlah_terdampak" id="edit-dampak" value="0"></div>
        </div>
        <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" id="edit-deskripsi" rows="2"></textarea></div>
        <div class="form-row">
            <div class="form-group"><label>Mulai</label><input type="datetime-local" name="mulai_gangguan" id="edit-mulai" required></div>
            <div class="form-group"><label>Selesai (opsional)</label><input type="datetime-local" name="selesai_gangguan" id="edit-selesai"></div>
        </div>
        <div class="form-actions form-actions--inline">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <button type="button" class="btn btn-outline btn-sm" id="edit-cancel-btn">Batal</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
const OUTAGE_UPDATE_BASE = @json(url('admin/outages'));
const editCard = document.getElementById('outage-edit-card');
const editForm = document.getElementById('outage-edit-form');
const cancelEditBtn = document.getElementById('edit-cancel-btn');

document.querySelectorAll('[data-edit-outage]').forEach((btn) => {
    btn.addEventListener('click', () => {
        editForm.action = OUTAGE_UPDATE_BASE + '/' + (btn.dataset.id || '');
        document.getElementById('edit-wilayah').value = btn.dataset.wilayah || '';
        document.getElementById('edit-judul').value = btn.dataset.judul || '';
        document.getElementById('edit-deskripsi').value = btn.dataset.deskripsi || '';
        document.getElementById('edit-mulai').value = btn.dataset.mulai || '';
        document.getElementById('edit-selesai').value = btn.dataset.selesai || '';
        document.getElementById('edit-dampak').value = btn.dataset.dampak || '0';
        editCard.style.display = 'block';
        editCard.scrollIntoView({ behavior: 'smooth' });
    });
});

cancelEditBtn?.addEventListener('click', () => {
    editCard.style.display = 'none';
});
</script>
@endpush
@endif
@endsection
