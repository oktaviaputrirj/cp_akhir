<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PertemuanTahap extends Model
{
    protected $table = 'pertemuan_tahap';

    protected $fillable = ['pertemuan_id', 'urutan', 'judul', 'deskripsi'];

    public function pertemuan(): BelongsTo
    {
        return $this->belongsTo(Pertemuan::class);
    }
}
