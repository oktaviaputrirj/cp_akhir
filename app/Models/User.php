<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = ['mahasiswa', 'asisten', 'dosen', 'laboran'];

    protected $fillable = ['name', 'email', 'email_verified_at', 'password', 'role', 'identifier', 'phone', 'angkatan', 'status', 'rejection_reason'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function isAktif(): bool
    {
        return in_array($this->status, ['active', 'aktif'], true);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function initials(): string
    {
        $clean = trim(preg_replace('/\b(Dr|Ir|Prof)\.?\s*/i', '', $this->name));
        $parts = preg_split('/[\s,]+/', $clean);

        return strtoupper(mb_substr($parts[0] ?? '', 0, 1).mb_substr($parts[1] ?? '', 0, 1));
    }

    public function roleTag(): string
    {
        return ['mahasiswa' => 'Mahasiswa', 'asisten' => 'Asisten', 'dosen' => 'Dosen Pengampu', 'laboran' => 'Pengelola'][$this->role] ?? ucfirst($this->role);
    }

    public function homeRoute(): string
    {
        return match ($this->role) {
            'asisten' => 'asisten.dashboard',
            'dosen' => 'dosen.dashboard',
            'laboran' => 'laboran.dashboard',
            default => 'mahasiswa.beranda',
        };
    }

    /** Kelas yang diikuti (mahasiswa). */
    public function kelasDiikuti(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'kelas_mahasiswa', 'user_id', 'kelas_id')->withTimestamps();
    }

    /** Kelas yang diampu sebagai asisten. */
    public function kelasAsisten(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'kelas_asisten', 'user_id', 'kelas_id')->withTimestamps();
    }

    /** Kelas yang diampu sebagai dosen. */
    public function kelasDosen(): HasMany
    {
        return $this->hasMany(Kelas::class, 'dosen_id');
    }

    /** Kelas yang boleh dilihat/dikelola pengguna ini, sesuai role. */
    public function kelasAkses()
    {
        return match ($this->role) {
            'mahasiswa' => $this->kelasDiikuti(),
            'asisten' => $this->kelasAsisten(),
            'dosen' => $this->kelasDosen(),
            default => Kelas::query()->whereRaw('1 = 0'),
        };
    }
}
