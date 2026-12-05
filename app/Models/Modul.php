<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Modul extends Model
{
    protected $table = 'modul';

    protected $fillable = [
        'mata_praktikum_id',
        'kelas_id',
        'pertemuan_id',
        'nomor',
        'judul',
        'deskripsi',
        'tahapan',
        'file_path',
        'file_name',
        'published_at',
        'created_by',
    ];

    protected $casts = [
        'tahapan' => 'array',
        'published_at' => 'datetime',
    ];

    public function mataPraktikum(): BelongsTo { return $this->belongsTo(MataPraktikum::class); }
    public function kelas(): BelongsTo { return $this->belongsTo(Kelas::class); }
    public function pertemuan(): BelongsTo { return $this->belongsTo(Pertemuan::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function lampiran(): HasMany { return $this->hasMany(ModulLampiran::class)->orderBy('id'); }

    public function label(): string { return 'Modul '.$this->nomor.': '.$this->judul; }

    public function isPublished(): bool
    {
        return $this->published_at === null || $this->published_at->lte(now());
    }

    public function publishedAtDisplay()
    {
        return $this->published_at ?? $this->created_at;
    }

    /**
     * Pastikan modul praktikum yang diperlukan tersedia di database (idempoten).
     */
    public static function ensureDefaultModules(): void
    {
        $catalog = [
            'basis_data' => [
                7 => 'Keamanan Basis Data, Hak Akses & Backup',
            ],
            'pemrograman_web' => [
                1 => 'HTML5 & Struktur Semantik Web',
                2 => 'CSS3, Flexbox, Grid & Responsive Design',
                3 => 'JavaScript Dasar & Manipulasi DOM',
                5 => 'Blade Template, Form & Validasi Request',
                6 => 'Eloquent ORM, Migration & CRUD Database',
                7 => 'Autentikasi, Session & REST API Dasar',
            ],
            'rpl' => [
                1 => 'Pengenalan SDLC & Model Proses Perangkat Lunak',
                2 => 'Analisis Kebutuhan & Software Requirement Specification',
                3 => 'Pemodelan Data & Data Flow Diagram (DFD)',
                4 => 'Use Case & Activity Diagram',
                5 => 'Class Diagram & Sequence Diagram (UML)',
                6 => 'Perancangan Arsitektur & Antarmuka Pengguna (UI/UX)',
                7 => 'Pengujian Perangkat Lunak (Black-Box & White-Box)',
            ],
        ];

        foreach (MataPraktikum::all() as $mp) {
            $nama = strtolower($mp->nama);
            $kode = strtolower($mp->kode);
            $modules = null;

            if (str_contains($nama, 'basis data')) {
                $modules = $catalog['basis_data'];
            } elseif (str_contains($nama, 'pemrograman web')) {
                $modules = $catalog['pemrograman_web'];
            } elseif (str_contains($nama, 'rekayasa perangkat lunak') || trim($nama) === 'rpl' || str_contains($kode, 'rpl')) {
                $modules = $catalog['rpl'];
            }

            if ($modules !== null) {
                foreach ($modules as $nomor => $judul) {
                    static::firstOrCreate(
                        ['mata_praktikum_id' => $mp->id, 'nomor' => $nomor],
                        ['judul' => $judul]
                    );
                }
            }
        }
    }
}
