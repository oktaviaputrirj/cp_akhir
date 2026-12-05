<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $fillable = ['mata_praktikum_id', 'nama', 'dosen_id', 'asisten_id', 'hari', 'jam_mulai', 'jam_selesai', 'ruang', 'semester'];

    public const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public function mataPraktikum(): BelongsTo { return $this->belongsTo(MataPraktikum::class); }
    public function dosen(): BelongsTo { return $this->belongsTo(User::class, 'dosen_id'); }
    public function asisten(): BelongsTo { return $this->belongsTo(User::class, 'asisten_id'); }
    public function asistens(): BelongsToMany { return $this->belongsToMany(User::class, 'kelas_asisten', 'kelas_id', 'user_id')->withTimestamps(); }
    public function mahasiswa(): BelongsToMany { return $this->belongsToMany(User::class, 'kelas_mahasiswa', 'kelas_id', 'user_id')->withTimestamps(); }

    public function syncPrimaryAsisten(): void
    {
        $primaryId = $this->asistens()->orderBy('kelas_asisten.id')->value('users.id');
        if ($this->asisten_id !== $primaryId) {
            $this->asisten_id = $primaryId;
            $this->save();
        }
    }
    public function pertemuan(): HasMany { return $this->hasMany(Pertemuan::class)->orderBy('nomor'); }
    public function tugas(): HasMany { return $this->hasMany(Tugas::class)->orderBy('deadline'); }

    public function label(): string
    {
        return $this->mataPraktikum->nama.' · Kelas '.$this->nama;
    }

    public function asistenLabel(): string
    {
        $names = $this->relationLoaded('asistens')
            ? $this->asistens->pluck('name')
            : $this->asistens()->orderBy('name')->pluck('name');

        if ($names->isNotEmpty()) {
            return $names->join(', ');
        }

        return $this->asisten?->name ?? '-';
    }

    public function hariNama(): string { return self::HARI[$this->hari] ?? ''; }

    public function jamLabel(): string
    {
        return str_replace(':', '.', substr($this->jam_mulai, 0, 5)).'–'.str_replace(':', '.', substr($this->jam_selesai, 0, 5));
    }

    public function jadwalLabel(): string
    {
        return $this->hariNama().', '.str_replace(':', '.', substr($this->jam_mulai, 0, 5));
    }

    public function ruangNama(): string
    {
        $alias = [
            'Lab 1' => 'Lab Teknologi Informasi',
            'Lab 2' => 'Lab Business Inteligence System',
            'Lab 3' => 'Lab Jaringan dan Inovasi',
            'Lab 4' => 'Lab Informatika Dasar',
        ];

        return $alias[$this->ruang] ?? (config('lab.ruang')[$this->ruang] ?? $this->ruang);
    }
}
