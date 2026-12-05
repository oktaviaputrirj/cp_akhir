<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('modul_lampiran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('modul_id')->constrained('modul')->cascadeOnDelete();
            $t->string('file_path');
            $t->string('file_name');
            $t->string('mime_type', 120)->nullable();
            $t->unsignedBigInteger('file_size')->nullable();
            $t->timestamps();
        });

        // Backfill lampiran tunggal yang sudah ada di tabel modul
        $now = now();
        $rows = DB::table('modul')
            ->whereNotNull('file_path')
            ->select('id as modul_id', 'file_path', 'file_name')
            ->get()
            ->map(fn ($r) => [
                'modul_id' => $r->modul_id,
                'file_path' => $r->file_path,
                'file_name' => $r->file_name ?: basename($r->file_path),
                'mime_type' => null,
                'file_size' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();

        if (! empty($rows)) {
            DB::table('modul_lampiran')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('modul_lampiran');
    }
};
