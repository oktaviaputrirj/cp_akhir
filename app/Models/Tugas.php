<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tugas extends Model
{
    protected $table = 'tugas';
    protected $fillable = ['kelas_id', 'modul_id', 'pertemuan_id', 'judul', 'deskripsi', 'deadline', 'published_at', 'max_size_mb', 'allowed_formats', 'lampiran_path', 'created_by'];
    protected $casts = ['deadline' => 'datetime', 'published_at' => 'datetime', 'allowed_formats' => 'array'];

    public function kelas(): BelongsTo { return $this->belongsTo(Kelas::class); }
    public function modul(): BelongsTo { return $this->belongsTo(Modul::class); }
    public function pertemuan(): BelongsTo { return $this->belongsTo(Pertemuan::class); }
    public function pengumpulan(): HasMany { return $this->hasMany(Pengumpulan::class); }

    public function isPublished(): bool
    {
        return $this->published_at === null || $this->published_at->lte(now());
    }

    public function scopePublished($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('published_at')->orWhere('published_at', '<=', now());
        });
    }

    public function sudahLewat(): bool { return $this->deadline->isPast(); }

    public function formatLabel(): string
    {
        return strtoupper(implode(' / ', $this->allowed_formats ?? [])).' · Maks. '.$this->max_size_mb.' MB';
    }
}
