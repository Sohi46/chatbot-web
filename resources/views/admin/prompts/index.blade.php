@extends('admin.layout')
@section('heading', 'System Prompt AI')
@section('title', 'AI Prompt')
@section('subtitle', 'Manajemen system prompt untuk asisten virtual')
@section('content')
<div class="settings-grid">
    <div class="card">
        <h2>Pengaturan Widget &amp; Chatbot</h2>
        <form method="POST" action="{{ route('admin.settings.save') }}">
            @csrf
            @foreach([
                'widget_title' => 'Judul Widget',
                'widget_greeting' => 'Pesan Sapaan',
                'widget_placeholder' => 'Placeholder Input',
                'widget_primary_color' => 'Warna Utama (#hex)',
                'widget_enabled' => 'Widget Aktif (1/0) — sinkron dengan toggle Website ON/OFF',
                'company_whatsapp' => 'WhatsApp CS',
                'enable_dark_mode' => 'Dark Mode (1/0)',
            ] as $key => $label)
                <div class="form-group">
                    <label>{{ $label }}</label>
                    <input type="text" name="settings[{{ $key }}]" value="{{ $settings[$key] ?? '' }}">
                </div>
            @endforeach
            <button type="submit" class="btn btn-primary">Simpan Widget</button>
        </form>
    </div>

    <div class="card">
        <h2>Pengaturan Google Gemini</h2>
        <form method="POST" action="{{ route('admin.settings.save') }}">
            @csrf
            @foreach([
                'ai_model' => 'Model Gemini (contoh: gemini-2.5-flash)',
                'max_context_messages' => 'Max Context Messages (sliding window)',
            ] as $key => $label)
                <div class="form-group">
                    <label>{{ $label }}</label>
                    <input type="text" name="settings[{{ $key }}]" value="{{ $settings[$key] ?? '' }}">
                </div>
            @endforeach
            <p class="text-muted" style="font-size:0.85rem;margin-bottom:1rem">
                AI menggunakan <strong>Google Gemini</strong>. Dapatkan API Key gratis di
                <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener noreferrer">Google AI Studio</a>.
            </p>
            <button type="submit" class="btn btn-primary">Simpan Pengaturan Gemini</button>
        </form>
    </div>

    <div class="card">
        <h2>API Key Google Gemini</h2>
        <form method="POST" action="{{ route('admin.settings.apikey') }}">
            @csrf
            <div class="form-group">
                <label>API Key Gemini</label>
                <input type="password" name="api_key" required placeholder="AIza...">
            </div>
            <button type="submit" class="btn btn-primary">Simpan API Key</button>
        </form>

        @if(isset($apiKeys) && $apiKeys->isNotEmpty())
            <table class="table" style="margin-top:1rem">
                <thead>
                    <tr><th>Status</th><th>Terakhir Digunakan</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                @foreach($apiKeys as $key)
                    <tr>
                        <td>{{ $key->aktif ? '✅ Aktif' : '❌ Nonaktif' }}</td>
                        <td>{{ $key->terakhir_dipakai ? $key->terakhir_dipakai->format('d/m/Y H:i') : 'Belum pernah' }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.settings.apikey.toggle') }}" style="display:inline">
                                @csrf
                                <input type="hidden" name="id" value="{{ $key->kunci_api_id }}">
                                <button type="submit" class="btn btn-sm btn-secondary">{{ $key->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.settings.apikey.delete') }}" style="display:inline" onsubmit="return confirm('Hapus API Key?')">
                                @csrf
                                <input type="hidden" name="id" value="{{ $key->kunci_api_id }}">
                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
<hr style="margin: 2rem 0; border-top: 1px dashed #ccc">

<div class="card">
    <h2>Tambah System Prompt</h2>
    <form method="POST" action="{{ route('admin.prompts.store') }}">
        @csrf
        <div class="form-row">
            <div class="form-group"><label>Nama Prompt</label><input type="text" name="nama" required placeholder="Default CS Assistant"></div>
            <div class="form-group">
                <label>Role Type</label>
                <select name="tipe_peran">
                    <option value="customer_service">Customer Service</option>
                    <option value="technical">Technical Support</option>
                    <option value="billing">Billing Assistant</option>
                    <option value="sales">Sales Assistant</option>
                    <option value="helpdesk">Helpdesk</option>
                    <option value="complaint">Complaint Handling</option>
                    <option value="ticketing">Ticketing Assistant</option>
                    <option value="faq">FAQ Assistant</option>
                </select>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="aktif"><option value="1">Aktif</option><option value="0">Nonaktif</option></select>
            </div>
        </div>
        <div class="form-group">
            <label>System Prompt</label>
            <textarea name="prompt_sistem" rows="12" required placeholder="Anda adalah TeleBot, asisten virtual PT. Teleport Data Persada..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Simpan Prompt</button>
    </form>
</div>

<div class="card">
    <h2>Daftar System Prompt</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Nama</th><th>Role</th><th>Versi</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($prompts as $p)
                <tr>
                    <td>{{ $p->nama }}</td>
                    <td><span class="badge">{{ $p->tipe_peran }}</span></td>
                    <td>v{{ $p->versi }}</td>
                    <td>{{ $p->aktif ? '✅ Aktif' : '❌' }}</td>
                    <td>{{ optional($p->dibuat_pada)->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>
                        <div class="btn-group btn-group-tight">
                            <button type="button" class="btn btn-sm btn-secondary" onclick="viewPrompt(@js($p))">Lihat/Edit</button>
                            <form method="POST" action="{{ route('admin.prompts.destroy', $p->prompt_ai_id) }}" style="display:inline" onsubmit="return confirm('Hapus prompt?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">Belum ada system prompt</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card" id="edit-prompt" style="display:none">
    <h2>Edit System Prompt</h2>
    <form id="edit-prompt-form" method="POST" action="#">
        @csrf @method('PUT')
        <div class="form-row">
            <div class="form-group"><label>Nama</label><input type="text" name="nama" id="prompt-name" required></div>
            <div class="form-group">
                <label>Role Type</label>
                <select name="tipe_peran" id="prompt-role">
                    <option value="customer_service">Customer Service</option>
                    <option value="technical">Technical Support</option>
                    <option value="billing">Billing</option>
                    <option value="sales">Sales</option>
                    <option value="helpdesk">Helpdesk</option>
                    <option value="complaint">Complaint Handling</option>
                    <option value="ticketing">Ticketing</option>
                    <option value="faq">FAQ</option>
                </select>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="aktif" id="prompt-active"><option value="1">Aktif</option><option value="0">Nonaktif</option></select>
            </div>
        </div>
        <div class="form-group"><label>System Prompt</label><textarea name="prompt_sistem" id="prompt-text" rows="12" required></textarea></div>
        <div class="form-actions form-actions--inline">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <button type="button" class="btn btn-outline" onclick="document.getElementById('edit-prompt').style.display='none'">Batal</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
const PROMPT_UPDATE_BASE = @json(url('admin/prompts'));

function viewPrompt(d) {
    document.getElementById('edit-prompt').style.display = 'block';
    document.getElementById('edit-prompt-form').action = PROMPT_UPDATE_BASE + '/' + d.prompt_ai_id;
    document.getElementById('prompt-name').value = d.nama || '';
    document.getElementById('prompt-role').value = d.tipe_peran || 'customer_service';
    document.getElementById('prompt-active').value = d.aktif ? '1' : '0';
    document.getElementById('prompt-text').value = d.prompt_sistem || '';
    document.getElementById('edit-prompt').scrollIntoView({behavior:'smooth'});
}
</script>
@endpush
@endsection
