@extends('layouts.app', [
    'role' => 'laboran',
    'title' => 'Pengelolaan Praktikum',
    'active' => 'laboran.praktikum.index'
])

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-extrabold tracking-[1.8px] text-[#1d4ed8] uppercase block mb-1">PENGELOLAAN AKADEMIK</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#172033] tracking-tight">Pengelolaan Praktikum</h1>
            <p class="text-xs sm:text-sm text-[#758197] mt-1">Kelola mata praktikum, kelas, jadwal, ruang laboratorium, dan dosen pengampu.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('laboran.assign.kelas') }}" class="px-4 py-2 rounded-xl border border-[#e2e8f0] bg-white hover:bg-[#f8fafc] text-[#172033] text-xs font-bold transition shadow-sm">
                Penugasan Asisten
            </a>
            <a href="{{ route('laboran.praktikum.create') }}" class="px-4 py-2 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-xs font-bold transition shadow-sm">
                + Tambah Kelas & Jadwal
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            @foreach($errors->all() as $err)
                <div>• {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card title="Mata Praktikum" :value="$stats['mata_praktikum']" subtitle="Total mata praktikum" color="blue" />
        <x-stat-card title="Total Kelas" :value="$stats['kelas']" subtitle="Seluruh kelas & jadwal" color="emerald" />
        <x-stat-card title="Sudah Ada Asisten" :value="$stats['terjadwal_asisten']" subtitle="Kelas siap berjalan" color="purple" />
        <x-stat-card title="Belum Ada Asisten" :value="$stats['belum_asisten']" subtitle="Menunggu penugasan" color="amber" />
    </div>

    <!-- Kelola Mata Praktikum -->
    <div class="bg-white rounded-2xl border border-[#e2e8f0] shadow-sm overflow-hidden" x-data="{ editMpId: null }">
        <div class="p-5 border-b border-[#f1f5f9] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h2 class="text-sm font-bold text-[#172033]">Daftar Mata Praktikum</h2>
                <p class="text-xs text-[#758197] mt-0.5">Sumber data mata praktikum untuk pembuatan kelas dan jadwal.</p>
            </div>
            <form method="POST" action="{{ route('laboran.mata-praktikum.store') }}" class="flex flex-wrap items-center gap-2">
                @csrf
                <input type="text" name="kode" required maxlength="20" placeholder="Kode (cth: IF301)"
                       class="px-3 py-1.5 rounded-xl border border-[#dce2ea] text-xs w-36 bg-[#f8fafc] focus:bg-white focus:outline-none focus:border-[#1d4ed8]">
                <input type="text" name="nama" required maxlength="255" placeholder="Nama Mata Praktikum"
                       class="px-3 py-1.5 rounded-xl border border-[#dce2ea] text-xs w-56 bg-[#f8fafc] focus:bg-white focus:outline-none focus:border-[#1d4ed8]">
                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-xs font-bold transition">
                    + Tambah Mata Praktikum
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#e2e8f0] bg-[#f8fafc] text-[11px] font-bold text-[#758197] uppercase tracking-wider">
                        <th class="py-3 px-4">Kode</th>
                        <th class="py-3 px-4">Nama Mata Praktikum</th>
                        <th class="py-3 px-4">Jumlah Kelas</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1f5f9]">
                    @forelse($mataPraktikumList as $mp)
                        <tr class="hover:bg-[#f8fafc] transition">
                            <td class="py-3 px-4 font-bold text-[#1d4ed8] whitespace-nowrap">
                                <span x-show="editMpId !== {{ $mp->id }}">{{ $mp->kode }}</span>
                                <form x-show="editMpId === {{ $mp->id }}" x-cloak id="edit-mp-{{ $mp->id }}" method="POST" action="{{ route('laboran.mata-praktikum.update', $mp) }}">
                                    @csrf @method('PUT')
                                    <input type="text" name="kode" value="{{ $mp->kode }}" required maxlength="20" class="px-2.5 py-1 rounded-lg border border-[#dce2ea] text-xs w-28">
                                </form>
                            </td>
                            <td class="py-3 px-4 font-semibold text-[#172033]">
                                <span x-show="editMpId !== {{ $mp->id }}">{{ $mp->nama }}</span>
                                <input x-show="editMpId === {{ $mp->id }}" x-cloak form="edit-mp-{{ $mp->id }}" type="text" name="nama" value="{{ $mp->nama }}" required maxlength="255" class="px-2.5 py-1 rounded-lg border border-[#dce2ea] text-xs w-full max-w-sm">
                            </td>
                            <td class="py-3 px-4 text-[#475569]">{{ $mp->kelas_count }} Kelas</td>
                            <td class="py-3 px-4 text-right whitespace-nowrap space-x-2">
                                <template x-if="editMpId !== {{ $mp->id }}">
                                    <button type="button" @click="editMpId = {{ $mp->id }}" class="px-2.5 py-1 rounded-lg border border-[#e2e8f0] text-[#1d4ed8] hover:bg-blue-50 font-bold text-[11px]">
                                        Ubah
                                    </button>
                                </template>
                                <template x-if="editMpId === {{ $mp->id }}">
                                    <span class="inline-flex items-center gap-1.5">
                                        <button type="submit" form="edit-mp-{{ $mp->id }}" class="px-2.5 py-1 rounded-lg bg-[#059669] text-white font-bold text-[11px]">Simpan</button>
                                        <button type="button" @click="editMpId = null" class="px-2.5 py-1 rounded-lg border border-[#e2e8f0] text-[#64748b] font-bold text-[11px]">Batal</button>
                                    </span>
                                </template>
                                <form method="POST" action="{{ route('laboran.mata-praktikum.destroy', $mp) }}" class="inline" onsubmit="return confirm('Hapus mata praktikum {{ $mp->nama }}? Semua kelas terkait juga akan terhapus.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 font-bold text-[11px]">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-[#8994a6]">Belum ada data mata praktikum.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Daftar Kelas & Jadwal -->
    <div class="bg-white rounded-2xl border border-[#e2e8f0] shadow-sm overflow-hidden">
        <div class="p-5 border-b border-[#f1f5f9] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h2 class="text-sm font-bold text-[#172033]">Daftar Kelas & Jadwal Praktikum</h2>
                <p class="text-xs text-[#758197] mt-0.5">Data kelas ini terhubung langsung ke penugasan Asisten, Dosen, dan Mahasiswa.</p>
            </div>
            <form method="GET" action="{{ route('laboran.praktikum.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari kelas / matkul / ruang..."
                       class="px-3 py-1.5 rounded-xl border border-[#dce2ea] text-xs bg-[#f8fafc] focus:bg-white focus:outline-none">
                <select name="mata_praktikum" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-[#dce2ea] text-xs font-semibold text-[#172033] bg-[#f8fafc]">
                    <option value="">Semua Mata Praktikum</option>
                    @foreach($mataPraktikumList as $mp)
                        <option value="{{ $mp->id }}" @selected($mataPraktikumId === $mp->id)>{{ $mp->kode }} - {{ $mp->nama }}</option>
                    @endforeach
                </select>
                <select name="semester" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-[#dce2ea] text-xs font-semibold text-[#172033] bg-[#f8fafc]">
                    <option value="">Semua Semester</option>
                    @foreach($semesterList as $sem)
                        <option value="{{ $sem }}" @selected($semester === $sem)>{{ $sem }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-3 py-1.5 rounded-xl bg-[#172033] text-white text-xs font-bold">Filter</button>
                @if($q || $mataPraktikumId || $semester)
                    <a href="{{ route('laboran.praktikum.index') }}" class="px-3 py-1.5 rounded-xl border border-[#e2e8f0] text-xs font-bold text-[#64748b] hover:bg-[#f8fafc]">Reset</a>
                @endif
                <a href="{{ route('laboran.praktikum.create') }}" class="px-3.5 py-1.5 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-xs font-bold transition shadow-sm">
                    + Tambah Kelas & Jadwal
                </a>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#e2e8f0] bg-[#f8fafc] text-[11px] font-bold text-[#758197] uppercase tracking-wider">
                        <th class="py-3 px-4">Mata Praktikum & Kelas</th>
                        <th class="py-3 px-4">Jadwal</th>
                        <th class="py-3 px-4">Ruang Lab</th>
                        <th class="py-3 px-4">Dosen Pengampu</th>
                        <th class="py-3 px-4">Asisten</th>
                        <th class="py-3 px-4">Praktikan</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1f5f9]">
                    @forelse($kelasList as $k)
                        <tr class="hover:bg-[#f8fafc] transition">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-[#172033]">{{ $k->mataPraktikum->nama }} · Kelas {{ $k->nama }}</div>
                                <div class="text-[11px] text-[#64748b]">{{ $k->mataPraktikum->kode }} · {{ $k->semester }}</div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="font-semibold text-[#172033]">{{ $k->hariNama() }}</div>
                                <div class="text-[11px] text-[#64748b]">{{ $k->jamLabel() }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-[#334155]">{{ $k->ruangNama() }}</td>
                            <td class="py-3.5 px-4 text-[#334155]">{{ $k->dosen->name ?? '-' }}</td>
                            <td class="py-3.5 px-4">
                                @if($k->asistens->isNotEmpty())
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($k->asistens as $asistenItem)
                                            <x-badge type="success">{{ $asistenItem->name }}</x-badge>
                                        @endforeach
                                    </div>
                                @elseif($k->asisten)
                                    <x-badge type="success">{{ $k->asisten->name }}</x-badge>
                                @else
                                    <x-badge type="warning">Belum Ditugaskan</x-badge>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-[#475569]">{{ $k->mahasiswa_count }} Mhs</td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1.5">
                                <a href="{{ route('laboran.praktikum.edit', $k) }}" class="px-2.5 py-1 rounded-lg border border-[#e2e8f0] text-[#1d4ed8] hover:bg-blue-50 font-bold text-[11px] inline-block">
                                    Ubah
                                </a>
                                <form method="POST" action="{{ route('laboran.praktikum.destroy', $k) }}" class="inline" onsubmit="return confirm('Hapus kelas {{ $k->label() }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 font-bold text-[11px]">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-[#8994a6]">Belum ada data kelas praktikum.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($kelasList->hasPages())
            <div class="p-4 border-t border-[#f1f5f9]">{{ $kelasList->links() }}</div>
        @endif
    </div>
</div>
@endsection
