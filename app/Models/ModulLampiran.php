<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModulLampiran extends Model
{
    protected $table = 'modul_lampiran';

    protected $fillable = [
        'modul_id',
        'file_path',
        'file_name',
        'mime_type',
        'file_size',
    ];

    public function modul(): BelongsTo
    {
        return $this->belongsTo(Modul::class);
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->file_name ?: $this->file_path, PATHINFO_EXTENSION));
    }

    public function previewType(): string
    {
        $ext = $this->extension();
        if ($ext === 'pdf' || $this->mime_type === 'application/pdf') {
            return 'pdf';
        }
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) || str_starts_with((string) $this->mime_type, 'image/')) {
            return 'image';
        }

        return 'other';
    }

    public function isPreviewable(): bool
    {
        return $this->previewType() !== 'other';
    }

    public function sizeLabel(): string
    {
        if (! $this->file_size) {
            return strtoupper($this->extension() ?: 'FILE');
        }
        if ($this->file_size >= 1048576) {
            return number_format($this->file_size / 1048576, 1).' MB';
        }

        return max(1, (int) round($this->file_size / 1024)).' KB';
    }
}
