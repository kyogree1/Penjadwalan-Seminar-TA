<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property list<string>|null $keahlian
 * @property int|null $kuota_menguji
 * @property list<array<string, int|string>>|null $ketersediaan_waktu
 */
#[Fillable(['name', 'email', 'username', 'role', 'nim_nip', 'prodi', 'jabatan', 'avatar', 'password', 'angkatan', 'jurusan', 'status_ta', 'no_telpon', 'keahlian', 'kuota_menguji', 'ketersediaan_waktu'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function isMahasiswa(): bool
    {
        return $this->role === 'mahasiswa';
    }

    public function isDosen(): bool
    {
        return $this->role === 'dosen' || $this->isKaprodi();
    }

    public function isKaprodi(): bool
    {
        return $this->role === 'kaprodi' || $this->role === 'koordinator';
    }

    public function isTendik(): bool
    {
        return $this->role === 'tendik';
    }

    /**
     * Semua pengajuan judul TA milik mahasiswa ini.
     */
    public function pengajuanJudul(): HasMany
    {
        return $this->hasMany(PengajuanJudul::class, 'mahasiswa_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'keahlian' => 'array',
            'ketersediaan_waktu' => 'array',
        ];
    }
}
