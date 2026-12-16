@extends('admin.layout')
@section('heading', 'Manajemen Pengguna')
@section('title', 'Users')
@section('subtitle', 'Teleport.Net')
@section('content')

@php
$avatarColors = ['', 'green', 'orange', ''];
$roleClass = fn (string $role) => match ($role) {
    'superadmin' => 'role-super',
    'admin' => 'role-admin',
    'operator' => 'role-editor',
    'pimpinan' => 'role-viewer', // pakai warna/kelas yang sama dengan viewer lama
    default => 'role-viewer',
};
$roleLabel = fn (string $role) => match ($role) {
    'superadmin' => 'Super Admin',
    'admin' => 'Admin',
    'operator' => 'Operator',
    'pimpinan' => 'Pimpinan',
    default => $role,
};
@endphp

<div class="panel-form" id="addUserPanel">
    <h3>+ Tambah User Baru</h3>
    <form method="POST" action="{{ route('admin.users.store') }}">
        @csrf
        <div class="form-row">
            <div class="form-group"><label>Username</label><input type="text" name="username" required placeholder="username"></div>
            <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
            <div class="form-group"><label>Password</label><input type="password" name="kata_sandi" required minlength="6"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Nama Lengkap</label><input type="text" name="nama_lengkap" required></div>
            <div class="form-group">
                <label>Role</label>
                <select name="peran">
                    <option value="operator">Operator</option>
                    <option value="admin">Admin</option>
                    <option value="pimpinan">Pimpinan</option>
                    @if($current->isSuperadmin())
                        <option value="superadmin">Super Admin</option>
                    @endif
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Tambah User</button>
    </form>
</div>

<div class="card" style="padding:0; overflow:hidden">
    <table class="data-table">
        <thead>
            <tr>
                <th>User</th>
                <th>Role</th>
                <th>Status</th>
                <th>Last Login</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($admins as $i => $a)
                @php
                    $isYou = (int) $a->administrator_id === (int) $current->administrator_id;
                    $colorClass = $avatarColors[$i % 4] ?? '';
                    $initial = strtoupper(mb_substr($a->username, 0, 1));
                @endphp
                <tr>
                    <td>
                        <div class="user-cell">
                            <div class="user-avatar-sm {{ $colorClass }}">{{ $initial }}</div>
                            <div>
                                <span class="user-name">{{ $a->username }}</span>
                                @if($isYou)<span class="badge-you">Anda</span>@endif
                                <div class="text-muted" style="font-size:0.8rem">{{ $a->nama_lengkap }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="role-badge {{ $roleClass($a->peran) }}">
                            {{ $roleLabel($a->peran) }}
                        </span>
                    </td>
                    <td>
                        @if($a->aktif)
                            <span class="status-badge"><span class="status-dot"></span> Aktif</span>
                        @else
                            <span class="status-badge status-inactive"><span class="status-dot"></span> Nonaktif</span>
                        @endif
                    </td>
                    <td>
                        <div class="login-info">
                            @if($a->login_terakhir)
                                <strong>{{ optional($a->login_terakhir)->format('d M Y H:i') }}</strong>
                                <span class="login-ip">{{ $a->last_ip ?: '—' }}</span>
                            @else
                                <span class="text-muted">Belum pernah login</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        <div class="action-btns">
                            <button type="button" class="btn btn-sm btn-secondary" onclick="editAdmin(@js($a))">Edit</button>
                            @if(!$isYou && $a->peran !== 'superadmin')
                            <form method="POST" action="{{ route('admin.users.destroy', $a->administrator_id) }}" style="display:inline" onsubmit="return confirm('Hapus user ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-title" style="margin-bottom:1.25rem">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        Hak Akses per Role
    </div>
    <div class="access-grid">
        <div class="access-card access-super">
            <h4>Super Admin</h4>
            <p>Akses mutlak: mengelola seluruh fitur Admin ditambah dengan wewenang mengelola Prompt AI Chatbot.</p>
        </div>
        <div class="access-card access-admin">
            <h4>Admin</h4>
            <p>Kelola paket internet, fitur, cakupan area, basis pengetahuan chatbot, FAQ, promo, order, pesan kontak, gangguan area, riwayat percakapan, akun user (kecuali superadmin), dan pengaturan website.</p>
        </div>
        <div class="access-card access-editor">
            <h4>Operator</h4>
            <p>Fokus operasional: mengelola basis pengetahuan chatbot, FAQ, promo, order pemasangan, pesan kontak, gangguan area, dan riwayat percakapan.</p>
        </div>
        <div class="access-card access-viewer">
            <h4>Pimpinan</h4>
            <p>Akses read-only (hanya melihat): memantau operasional pada menu paket, fitur, promo, area, order, kontak, gangguan, dan riwayat percakapan.</p>
        </div>
    </div>
</div>

<div class="card panel-form" id="edit-form" style="display:none">
    <h3>Edit User</h3>
    <form id="edit-user-form" method="POST" action="#">
        @csrf @method('PUT')
        <div class="form-row">
            <div class="form-group"><label>Email</label><input type="email" name="email" id="edit-email" required></div>
            <div class="form-group"><label>Nama Lengkap</label><input type="text" name="nama_lengkap" id="edit-name" required></div>
            <div class="form-group"><label>Password Baru (opsional)</label><input type="password" name="kata_sandi" placeholder="Kosongkan jika tidak diubah" minlength="6"></div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Role</label>
                <select name="peran" id="edit-role">
                    <option value="operator">Operator</option>
                    <option value="admin">Admin</option>
                    <option value="pimpinan">Pimpinan</option>
                    @if($current->isSuperadmin())
                        <option value="superadmin">Super Admin</option>
                    @endif
                </select>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="aktif" id="edit-active">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
        </div>
        <div class="form-actions form-actions--inline">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <button type="button" class="btn btn-outline" onclick="document.getElementById('edit-form').style.display='none'">Batal</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
const USER_UPDATE_BASE = @json(url('admin/users'));

function editAdmin(data) {
    document.getElementById('edit-form').style.display = 'block';
    document.getElementById('edit-user-form').action = USER_UPDATE_BASE + '/' + data.administrator_id;
    document.getElementById('edit-email').value = data.email || '';
    document.getElementById('edit-name').value = data.nama_lengkap || '';
    document.getElementById('edit-role').value = data.peran || 'operator';
    document.getElementById('edit-active').value = data.aktif ? '1' : '0';
    document.getElementById('edit-form').scrollIntoView({ behavior: 'smooth' });
}
</script>
@endpush
