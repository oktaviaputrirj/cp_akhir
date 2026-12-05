@extends('layouts.app', [
    'role' => 'asisten',
    'title' => 'Sistem Informasi Laboratorium Praktikum',
    'active' => 'asisten.kelola-data'
])

@section('content')
<div class="space-y-6">
    <!-- Page Header (Figma node 7:574) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-extrabold tracking-[1.8px] text-[#1d4ed8] uppercase block mb-1">
                DATA MASTER
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#172033] tracking-tight">
                Kelola Data Laboratorium
            </h1>
            <p class="text-xs sm:text-sm text-[#758197] mt-1">
                Kelola data praktikan, asisten, kelas, dan jadwal praktikum aktif.
            </p>
        </div>
        <div>
            <a href="{{ route('asisten.praktikan.tambah') }}"
               class="px-4 py-2.5 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-xs font-bold transition shadow-sm inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                <span>Tambah Praktikan</span>
            </a>
        </div>
    </div>

    <!-- Navigation Tabs & Search (Figma node 7:590) -->
    <div class="bg-white rounded-2xl border border-[#e2e8f0] p-4 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#f1f5f9] pb-3">
            <!-- Tabs -->
            <div class="flex items-center gap-1.5">
                @foreach(['praktikan' => 'Praktikan ('.$jumlah['praktikan'].')', 'asisten' => 'Asisten Lab ('.$jumlah['asisten'].')', 'kelas' => 'Kelas Praktikum ('.$jumlah['kelas'].')', 'jadwal' => 'Jadwal & Ruang'] as $kode => $label)
                    <a href="{{ route('asisten.kelola-data', ['tab' => $kode]) }}" class="px-4 py-1.5 rounded-xl {{ $tab === $kode ? 'bg-[#1d4ed8] text-white font-bold' : 'hover:bg-[#f1f5f9] text-[#64748b] font-semibold' }} text-xs transition">{{ $label }}</a>
                @endforeach
            </div>
        </div>

        <!-- Filter Bar -->
        <form method="GET" action="{{ route('asisten.kelola-data') }}" class="flex flex-col sm:flex-row items-center justify-between gap-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="relative w-full sm:w-80">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-[#94a3b8]">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"/>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                </div>
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama atau NIM praktikan..."
                       class="w-full pl-9 pr-3.5 py-2 text-xs font-medium text-[#172033] rounded-xl border border-[#dce2ea] placeholder-[#9aa3b2] focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 transition" />
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <select name="kelas" onchange="this.form.submit()" class="w-full sm:w-auto px-3 py-2 rounded-xl border border-[#dce2ea] bg-white text-xs font-semibold text-[#172033] focus:outline-none">
                    <option value="">Semua Kelas Praktikum</option>
                    @foreach($daftar as $k)
                        <option value="{{ $k->id }}" @selected($kelasId === $k->id)>{{ $k->label() }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()" class="w-full sm:w-auto px-3 py-2 rounded-xl border border-[#dce2ea] bg-white text-xs font-semibold text-[#172033] focus:outline-none">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="cuti" @selected($status === 'cuti')>Cuti / Mengundurkan Diri</option>
                </select>
            </div>
        </form>
    </div>

    <!-- Data Table (Figma node 7:620) -->
    <div class="bg-white rounded-2xl border border-[#e2e8f0] shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                @if($tab === 'praktikan')
                <thead>
                    <tr class="border-b border-[#e2e8f0] bg-[#f8fafc] text-[11px] font-bold text-[#758197] uppercase tracking-wider">
                        <th class="py-3.5 px-4">NIM</th>
                        <th class="py-3.5 px-4">Nama Praktikan</th>
                        <th class="py-3.5 px-4">Kelas Praktikum</th>
                        <th class="py-3.5 px-4">No. WhatsApp</th>
                        <th class="py-3.5 px-4">Kehadiran</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1f5f9]">
                    @forelse($praktikan as $p)
                        <tr class="hover:bg-[#f8fafc] transition">
                            <td class="py-3.5 px-4 font-mono font-bold text-[#1d4ed8]">{{ $p->identifier }}</td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-[#172033]">{{ $p->name }}</div>
                                <div class="text-[11px] text-[#758197]">Sistem Informasi {{ $p->angkatan }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-[#475569]">{{ $p->kelasDiikuti->map(fn ($k) => $k->label())->implode(', ') }}</td>
                            <td class="py-3.5 px-4 text-[#64748b]">{{ $p->phone ?: '-' }}</td>
                            <td class="py-3.5 px-4 font-bold {{ ($p->kehadiran_persen ?? 0) >= config('lab.kehadiran_minimum') ? 'text-[#059669]' : 'text-rose-600' }}">{{ $p->kehadiran_persen !== null ? number_format($p->kehadiran_persen, 1, ',', '.').'%' : '-' }}</td>
                            <td class="py-3.5 px-4">
                                <x-badge :type="$p->isAktif() ? 'success' : 'neutral'">{{ $p->isAktif() ? 'Aktif' : 'Cuti' }}</x-badge>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('asisten.praktikan.edit', $p) }}" class="p-1.5 rounded-lg hover:bg-[#f1f5f9] text-[#64748b] hover:text-[#1d4ed8]" title="Edit">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                                    </a>
                                    <form method="POST" action="{{ route('asisten.praktikan.hapus', $p) }}" onsubmit="return confirm('Keluarkan {{ addslashes($p->name) }} dari kelas?')">
                                        @csrf @method('DELETE')
                                        <input type="hidden" name="kelas" value="{{ $kelasId }}">
                                        <button type="submit" class="p-1.5 rounded-lg hover:bg-rose-50 text-[#64748b] hover:text-rose-600" title="Hapus dari kelas">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-xs text-[#8994a6]">Tidak ada praktikan yang sesuai.</td></tr>
                    @endforelse
                </tbody>
                @elseif($tab === 'asisten')
                <thead><tr class="border-b border-[#e2e8f0] bg-[#f8fafc] text-[11px] font-bold text-[#758197] uppercase tracking-wider">
                    <th class="py-3.5 px-4">ID / NIM</th><th class="py-3.5 px-4">Nama Asisten</th><th class="py-3.5 px-4">Email</th><th class="py-3.5 px-4">Kelas Diampu</th>
                </tr></thead>
                <tbody class="divide-y divide-[#f1f5f9]">
                    @foreach($asistenList as $a)
                        <tr class="hover:bg-[#f8fafc] transition">
                            <td class="py-3.5 px-4 font-mono font-bold text-[#1d4ed8]">{{ $a->identifier }}</td>
                            <td class="py-3.5 px-4 font-bold text-[#172033]">{{ $a->name }}</td>
                            <td class="py-3.5 px-4 text-[#64748b]">{{ $a->email }}</td>
                            <td class="py-3.5 px-4 font-semibold text-[#475569]">{{ $a->kelas_asisten_count }} kelas</td>
                        </tr>
                    @endforeach
                </tbody>
                @else
                <thead><tr class="border-b border-[#e2e8f0] bg-[#f8fafc] text-[11px] font-bold text-[#758197] uppercase tracking-wider">
                    <th class="py-3.5 px-4">Kelas</th><th class="py-3.5 px-4">Dosen Pengampu</th>
                    @if($tab === 'kelas')<th class="py-3.5 px-4">Asisten</th><th class="py-3.5 px-4">Jumlah Praktikan</th>@else<th class="py-3.5 px-4">Hari</th><th class="py-3.5 px-4">Waktu</th><th class="py-3.5 px-4">Ruang</th>@endif
                </tr></thead>
                <tbody class="divide-y divide-[#f1f5f9]">
                    @foreach($kelasList as $k)
                        <tr class="hover:bg-[#f8fafc] transition">
                            <td class="py-3.5 px-4 font-bold text-[#172033]">{{ $k->label() }}</td>
                            <td class="py-3.5 px-4 text-[#64748b]">{{ $k->dosen?->name ?? '-' }}</td>
                            @if($tab === 'kelas')
                                <td class="py-3.5 px-4 text-[#475569]">{{ $k->asistenLabel() }}</td>
                                <td class="py-3.5 px-4 font-semibold text-[#475569]">{{ $k->jumlah_mhs }} praktikan</td>
                            @else
                                <td class="py-3.5 px-4 text-[#475569]">{{ $k->hariNama() }}</td>
                                <td class="py-3.5 px-4 text-[#475569]">{{ $k->jamLabel() }}</td>
                                <td class="py-3.5 px-4 font-bold text-[#1d4ed8]">{{ $k->ruang }}</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
                @endif
            </table>
        </div>
        @if($tab === 'praktikan')
        <div class="px-4 py-3 border-t border-[#f1f5f9] flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-[#758197]">
            <span>Menampilkan {{ $praktikan->count() }} dari {{ $praktikan->total() }} praktikan</span>
            <div class="flex items-center gap-1">
                @if($praktikan->onFirstPage())
                    <span class="px-2.5 py-1 rounded-lg border border-[#e2e8f0] opacity-50">Sebelumnya</span>
                @else
                    <a href="{{ $praktikan->previousPageUrl() }}" class="px-2.5 py-1 rounded-lg border border-[#e2e8f0] hover:bg-[#f8fafc]">Sebelumnya</a>
                @endif
                @foreach(range(1, $praktikan->lastPage()) as $n)
                    <a href="{{ $praktikan->url($n) }}" class="px-2.5 py-1 rounded-lg {{ $n === $praktikan->currentPage() ? 'bg-[#1d4ed8] text-white font-bold' : 'border border-[#e2e8f0] hover:bg-[#f8fafc]' }}">{{ $n }}</a>
                @endforeach
                @if($praktikan->hasMorePages())
                    <a href="{{ $praktikan->nextPageUrl() }}" class="px-2.5 py-1 rounded-lg border border-[#e2e8f0] hover:bg-[#f8fafc]">Selanjutnya</a>
                @else
                    <span class="px-2.5 py-1 rounded-lg border border-[#e2e8f0] opacity-50">Selanjutnya</span>
                @endif
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
