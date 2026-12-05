<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Kelas;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

trait ResolvesKelas
{
    /** Daftar kelas yang boleh diakses pengguna login sesuai role-nya (otorisasi berbasis data). */
    protected function kelasSaya(Request $request): Collection
    {
        return $request->user()->kelasAkses()->with(['mataPraktikum', 'asisten', 'asistens' => fn ($q) => $q->orderBy('name'), 'dosen'])->get()
            ->sortBy(fn (Kelas $k) => $k->mataPraktikum->nama.$k->nama)->values();
    }

    /** Kelas terpilih dari ?kelas=ID; 403 bila bukan kelas milik pengguna. */
    protected function kelasTerpilih(Request $request, Collection $daftar, string $param = 'kelas'): ?Kelas
    {
        $id = $request->query($param, $request->input($param));
        if ($id) {
            $kelas = $daftar->firstWhere('id', (int) $id);
            abort_if(! $kelas, 403, 'Anda tidak memiliki akses ke kelas tersebut.');

            return $kelas;
        }

        return $daftar->first();
    }
}
