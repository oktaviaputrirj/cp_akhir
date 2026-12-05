<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pertemuan', function (Blueprint $t) {
            $t->string('modul_judul')->nullable()->after('modul_id');
            $t->string('materi_file_path')->nullable()->after('materi');
            $t->string('materi_file_name')->nullable()->after('materi_file_path');
            $t->timestamp('materi_published_at')->nullable()->after('materi_file_name');
        });

        Schema::create('pertemuan_tahap', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pertemuan_id')->constrained('pertemuan')->cascadeOnDelete();
            $t->unsignedSmallInteger('urutan');
            $t->string('judul');
            $t->text('deskripsi')->nullable();
            $t->timestamps();
        });

        Schema::table('tugas', function (Blueprint $t) {
            $t->foreignId('pertemuan_id')->nullable()->after('modul_id')->constrained('pertemuan')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tugas', function (Blueprint $t) {
            $t->dropConstrainedForeignId('pertemuan_id');
        });

        Schema::dropIfExists('pertemuan_tahap');

        Schema::table('pertemuan', function (Blueprint $t) {
            $t->dropColumn(['modul_judul', 'materi_file_path', 'materi_file_name', 'materi_published_at']);
        });
    }
};
