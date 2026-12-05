<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('modul', function (Blueprint $t) {
            $t->index('mata_praktikum_id', 'modul_mp_idx');
            $t->dropUnique(['mata_praktikum_id', 'nomor']);

            $t->foreignId('kelas_id')->nullable()->after('mata_praktikum_id')->constrained('kelas')->cascadeOnDelete();
            $t->foreignId('pertemuan_id')->nullable()->after('kelas_id')->constrained('pertemuan')->nullOnDelete();
            $t->text('deskripsi')->nullable()->after('judul');
            $t->json('tahapan')->nullable()->after('deskripsi');
            $t->string('file_path')->nullable()->after('tahapan');
            $t->string('file_name')->nullable()->after('file_path');
            $t->timestamp('published_at')->nullable()->after('file_name');
            $t->foreignId('created_by')->nullable()->after('published_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('modul', function (Blueprint $t) {
            $t->dropConstrainedForeignId('created_by');
            $t->dropConstrainedForeignId('pertemuan_id');
            $t->dropConstrainedForeignId('kelas_id');
            $t->dropColumn(['deskripsi', 'tahapan', 'file_path', 'file_name', 'published_at']);
            $t->unique(['mata_praktikum_id', 'nomor']);
            $t->dropIndex('modul_mp_idx');
        });
    }
};
