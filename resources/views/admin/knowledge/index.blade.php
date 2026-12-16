@extends('admin.layout')
@section('heading', 'Basis Pengetahuan Chatbot')
@section('title', 'KB')
@section('subtitle', 'Artikel referensi jawaban TeleBot')
@section('content')

<div class="card" style="margin-bottom:1.25rem;border-left:4px solid var(--primary)">
    <h2 style="margin-top:0;font-size:1rem">Sumber jawaban TeleBot</h2>
    <p class="text-muted" style="margin-bottom:0.75rem">Tidak semua balasan chatbot berasal dari tabel ini. TeleBot menggabungkan beberapa sumber:</p>
    <ul class="text-muted" style="margin:0;padding-left:1.2rem;line-height:1.7;font-size:0.9rem">
        <li><strong>Basis Pengetahuan Chatbot</strong> (halaman ini) — panduan troubleshooting, kebijakan, kontak, billing</li>
        <li><strong>FAQ</strong> — pertanyaan &amp; jawaban singkat</li>
        <li><strong>Paket Internet</strong> — data paket &amp; harga aktif</li>
        <li><strong>Promo dan Penawaran</strong> — kode promo &amp; diskon</li>
        <li><strong>Cakupan Area</strong> — cek wilayah layanan</li>
        <li><strong>AI &amp; Prompt</strong> — instruksi AI untuk pertanyaan bebas</li>
        <li><strong>Template otomatis</strong> — sapaan, paket, info tagihan &amp; WhatsApp CS</li>
    </ul>
</div>

<div class="card-header-row" style="margin-bottom:1rem">
    <h2 style="margin:0;font-size:1.1rem">Artikel Basis Pengetahuan Chatbot</h2>
    <a href="#new-kb" class="btn btn-primary">+ Tambah Artikel</a>
</div>

<div class="card" id="new-kb">
    <h2>Tambah Artikel</h2>
    <form method="POST" action="{{ route('admin.knowledge.store') }}">
        @csrf
        <div class="form-group">
            <label>Kategori</label>
            <select name="kategori" required>
                @foreach(['faq','troubleshooting','billing','package','policy','contact','sop'] as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Judul</label>
            <input name="judul" required>
        </div>
        <div class="form-group">
            <label>Isi</label>
            <textarea name="isi" rows="5" required></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Kata kunci</label>
                <input name="kata_kunci">
            </div>
            <div class="form-group">
                <label>Prioritas</label>
                <input type="number" name="prioritas" value="0">
            </div>
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="aktif">
                <option value="1" selected>Aktif</option>
                <option value="0">Nonaktif</option>
            </select>
        </div>
        <div class="form-actions" style="margin-top:.75rem">
            <button class="btn btn-primary" type="submit">Simpan Artikel</button>
        </div>
    </form>
</div>

<div class="card">
    <h2>Daftar Artikel ({{ $items->total() }})</h2>
    @if($items->isEmpty())
        <p class="text-muted">Belum ada artikel. Tambahkan panduan seperti reset modem, cara bayar, syarat berlangganan, dll.</p>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Judul</th>
                        <th>Kategori</th>
                        <th>Prioritas</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($items as $item)
                    <tr>
                        <td>{{ $item->judul }}</td>
                        <td><span class="badge">{{ $item->kategori }}</span></td>
                        <td>{{ $item->prioritas }}</td>
                        <td>{{ $item->aktif ? '✅ Aktif' : '❌ Nonaktif' }}</td>
                        <td>
                            <div class="btn-group btn-group-tight">
                                <button type="button" class="btn btn-sm btn-secondary" onclick="editKb(@js($item))">Edit</button>
                                <form method="POST" action="{{ route('admin.knowledge.destroy', $item->basis_pengetahuan_id) }}" style="display:inline" onsubmit="return confirm('Hapus artikel ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if($items->hasPages())
            <div style="margin-top:1rem">{{ $items->links() }}</div>
        @endif
    @endif
</div>

<div class="card" id="edit-kb" style="display:none">
    <h2>Edit Artikel</h2>
    <form id="edit-kb-form" method="POST" action="#">
        @csrf @method('PUT')
        <div class="form-group">
            <label>Kategori</label>
            <select name="kategori" id="kb-kategori" required>
                @foreach(['faq','troubleshooting','billing','package','policy','contact','sop'] as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Judul</label>
            <input name="judul" id="kb-judul" required>
        </div>
        <div class="form-group">
            <label>Isi</label>
            <textarea name="isi" id="kb-isi" rows="6" required></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Kata kunci</label>
                <input name="kata_kunci" id="kb-kata-kunci">
            </div>
            <div class="form-group">
                <label>Prioritas</label>
                <input type="number" name="prioritas" id="kb-prioritas" value="0">
            </div>
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="aktif" id="kb-aktif">
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
            </select>
        </div>
        <div class="form-actions form-actions--inline" style="margin-top:.75rem">
            <button type="submit" class="btn btn-primary">Update Artikel</button>
            <button type="button" class="btn btn-outline" onclick="document.getElementById('edit-kb').style.display='none'">Batal</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
const KB_UPDATE_BASE = @json(url('admin/knowledge'));

function editKb(d) {
    document.getElementById('edit-kb').style.display = 'block';
    document.getElementById('edit-kb-form').action = KB_UPDATE_BASE + '/' + d.basis_pengetahuan_id;
    document.getElementById('kb-kategori').value = d.kategori || 'faq';
    document.getElementById('kb-judul').value = d.judul || '';
    document.getElementById('kb-isi').value = d.isi || '';
    document.getElementById('kb-kata-kunci').value = d.kata_kunci || '';
    document.getElementById('kb-prioritas').value = d.prioritas ?? 0;
    document.getElementById('kb-aktif').value = d.aktif ? '1' : '0';
    document.getElementById('edit-kb').scrollIntoView({ behavior: 'smooth' });
}
</script>
@endpush
@endsection
