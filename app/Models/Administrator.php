<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Model login panel admin — map ke tabel existing `administrator`.
 * PK: administrator_id | password field: kata_sandi
 */
class Administrator extends Authenticatable
{
    protected $table = 'administrator';

    protected $primaryKey = 'administrator_id';

    public $timestamps = true;

    const CREATED_AT = 'dibuat_pada';

    const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'username',
        'email',
        'kata_sandi',
        'nama_lengkap',
        'peran',
        'aktif',
        'login_terakhir',
    ];

    protected $hidden = [
        'kata_sandi',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'login_terakhir' => 'datetime',
            'dibuat_pada' => 'datetime',
            'diubah_pada' => 'datetime',
        ];
    }

    /** Laravel Auth memakai getAuthPassword() */
    public function getAuthPassword(): string
    {
        return (string) $this->kata_sandi;
    }

    public function getRememberTokenName(): ?string
    {
        return null; // tabel lama tidak punya remember_token
    }

    public function isPanelAdmin(): bool
    {
        return in_array($this->peran, ['superadmin', 'admin', 'operator', 'pimpinan'], true);
    }

    public function isSuperadmin(): bool
    {
        return $this->peran === 'superadmin';
    }

    public function logs(): HasMany
    {
        return $this->hasMany(LogAktivitas::class, 'administrator_id', 'administrator_id');
    }
}
