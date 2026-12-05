<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pertemuan extends Model
{
    public const MAX_PER_KELAS = 12;

    protected $table = 'pertemuan';

    protected $fillable = [
        'kelas_id',
        'nomor',
        'tanggal',
        'modul_id',
        'modul_judul',
        'materi',
        'materi_file_path',
        'materi_file_name',
        'materi_published_at',
        'token',
        'token_expires_at',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'materi_published_at' => 'datetime',
        'token_expires_at' => 'datetime',
    ];

    public function kelas(): BelongsTo { return $this->belongsTo(Kelas::class); }
    public function modul(): BelongsTo { return $this->belongsTo(Modul::class); }
    public function tahap(): HasMany { return $this->hasMany(PertemuanTahap::class)->orderBy('urutan'); }
    public function presensi(): HasMany { return $this->hasMany(Presensi::class); }
    public function tugas(): HasMany { return $this->hasMany(Tugas::class); }

    public function modulLabel(): string
    {
        if ($this->modul_judul) {
            return $this->modul_judul;
        }
        if ($this->modul) {
            return $this->modul->label();
        }

        return $this->materi ?: 'Pertemuan '.$this->nomor;
    }

    public function materiTersedia(): bool
    {
        return $this->materi_published_at === null || $this->materi_published_at->lte(now());
    }

    public function tokenAktif(): bool
    {
        return $this->token && $this->token_expires_at && $this->token_expires_at->isFuture();
    }
}
