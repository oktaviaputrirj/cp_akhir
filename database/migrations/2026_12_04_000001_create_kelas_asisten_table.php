<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('kelas_asisten', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['kelas_id', 'user_id']);
        });

        // Backfill penugasan asisten yang sudah ada di kolom kelas.asisten_id
        $now = now();
        $rows = DB::table('kelas')
            ->whereNotNull('asisten_id')
            ->select('id as kelas_id', 'asisten_id as user_id')
            ->get()
            ->map(fn ($row) => [
                'kelas_id' => $row->kelas_id,
                'user_id' => $row->user_id,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();

        if (! empty($rows)) {
            DB::table('kelas_asisten')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas_asisten');
    }
};
