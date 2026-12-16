@extends('admin.layout')
@section('heading', 'FAQ')
@section('title', 'FAQ')
@section('subtitle', 'Pertanyaan & jawaban di website')
@section('content')

<div class="card">
    <h2>Tambah FAQ Baru</h2>
    <form method="POST" action="{{ route('admin.faqs.store') }}">
        @csrf
        <div class="form-group"><label>Pertanyaan</label><input type="text" name="pertanyaan" required></div>
        <div class="form-group"><label>Jawaban</label><textarea name="jawaban" rows="3" required></textarea></div>
        <div class="form-row">
            <div class="form-group"><label>Kategori</label><input type="text" name="kategori" value="general"></div>
            <div class="form-group">
                <label>Intent NLP (opsional)</label>
                <select name="intent_nlp_id">
                    <option value="">— Tidak terkait —</option>
                    @foreach($intents ?? [] as $intent)
                        <option value="{{ $intent->intent_nlp_id }}">{{ $intent->nama_tampil }} ({{ $intent->nama_intent }})</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group"><label>Keywords</label><input type="text" name="kata_kunci"></div>
            <div class="form-group"><label>Urutan</label><input type="number" name="urutan" value="0"></div>
        </div>
        <button type="submit" class="btn btn-primary">Tambah FAQ</button>
    </form>
</div>

<div class="card">
    <h2>Daftar FAQ</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Urutan</th><th>Pertanyaan</th><th>Kategori</th><th>Intent</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($faqs as $faq)
                <tr>
                    <td>{{ (int) $faq->urutan }}</td>
                    <td>{{ $faq->pertanyaan }}</td>
                    <td>{{ $faq->kategori }}</td>
                    <td>{{ $faq->intent_label ?? '-' }}</td>
                    <td>{{ $faq->aktif ? '✅' : '❌' }}</td>
                    <td>
                        <div class="btn-group btn-group-tight">
                            <button type="button" class="btn btn-sm btn-secondary" onclick="editFaq(@js($faq))">Edit</button>
                            <form method="POST" action="{{ route('admin.faqs.destroy', $faq->pertanyaan_umum_id) }}" style="display:inline" onsubmit="return confirm('Hapus FAQ?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">Belum ada FAQ</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card" id="edit-faq" style="display:none">
    <h2>Edit FAQ</h2>
    <form id="edit-faq-form" method="POST" action="#">
        @csrf @method('PUT')
        <div class="form-group"><label>Pertanyaan</label><input type="text" name="pertanyaan" id="faq-q" required></div>
        <div class="form-group"><label>Jawaban</label><textarea name="jawaban" id="faq-a" rows="3" required></textarea></div>
        <div class="form-row">
            <div class="form-group"><label>Kategori</label><input type="text" name="kategori" id="faq-cat"></div>
            <div class="form-group">
                <label>Intent NLP</label>
                <select name="intent_nlp_id" id="faq-intent">
                    <option value="">— Tidak terkait —</option>
                    @foreach($intents ?? [] as $intent)
                        <option value="{{ $intent->intent_nlp_id }}">{{ $intent->nama_tampil }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group"><label>Keywords</label><input type="text" name="kata_kunci" id="faq-kw"></div>
            <div class="form-group"><label>Urutan</label><input type="number" name="urutan" id="faq-urutan" min="0" step="1"></div>
            <div class="form-group"><label>Status</label><select name="aktif" id="faq-active"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
        </div>
        <div class="form-actions form-actions--inline">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <button type="button" class="btn btn-outline" onclick="document.getElementById('edit-faq').style.display='none'">Batal</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
const FAQ_UPDATE_BASE = @json(url('admin/faqs'));

function editFaq(d) {
    document.getElementById('edit-faq').style.display = 'block';
    document.getElementById('edit-faq-form').action = FAQ_UPDATE_BASE + '/' + d.pertanyaan_umum_id;
    document.getElementById('faq-q').value = d.pertanyaan || '';
    document.getElementById('faq-a').value = d.jawaban || '';
    document.getElementById('faq-cat').value = d.kategori || '';
    document.getElementById('faq-intent').value = d.intent_nlp_id || '';
    document.getElementById('faq-kw').value = d.kata_kunci || '';
    document.getElementById('faq-urutan').value = d.urutan ?? 0;
    document.getElementById('faq-active').value = d.aktif ? '1' : '0';
    document.getElementById('edit-faq').scrollIntoView({behavior:'smooth'});
}
</script>
@endpush
@endsection
