@extends('layouts.app', [
    'role' => 'mahasiswa',
    'title' => 'Sistem Informasi Laboratorium Praktikum',
    'active' => 'mahasiswa.jadwal'
])

@section('content')
<div class="space-y-6">
    <!-- Page Header (Figma node 35:2) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-extrabold tracking-[1.8px] text-[#1d4ed8] uppercase block mb-1">
                AKADEMIK
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#172033] tracking-tight">
                Jadwal Praktikum
            </h1>
            <p class="text-xs sm:text-sm text-[#758197] mt-1">
                Jadwal praktikum aktif pada Semester Ganjil 2026.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <span class="px-3 py-1.5 rounded-xl border border-[#e2e8f0] bg-white text-xs font-semibold text-[#475569] shadow-sm flex items-center gap-2">
                <svg class="w-3.5 h-3.5 text-[#1d4ed8]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect width="18" height="18" x="3" y="4" rx="2" ry="2"/>
                    <line x1="16" x2="16" y1="2" y2="6"/>
                    <line x1="8" x2="8" y1="2" y2="6"/>
                    <line x1="3" x2="21" y1="10" y2="10"/>
                </svg>
                <span>Minggu Ini: <strong>{{ $rentang }}</strong></span>
            </span>
        </div>
    </div>

    <!-- Filter Tab Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white p-2 rounded-2xl border border-[#e2e8f0] shadow-sm">
        <div class="flex items-center gap-1.5 overflow-x-auto">
            <a href="{{ route('mahasiswa.jadwal') }}" class="px-3.5 py-1.5 rounded-xl {{ $hari === 0 ? 'bg-[#1d4ed8] text-white font-bold' : 'hover:bg-[#f1f5f9] text-[#64748b] font-semibold' }} text-xs transition">Semua Hari</a>
            @foreach(array_slice($hariList, 0, 5, true) as $no => $nama)
                <a href="{{ route('mahasiswa.jadwal', ['hari' => $no]) }}" class="px-3.5 py-1.5 rounded-xl {{ $hari === $no ? 'bg-[#1d4ed8] text-white font-bold' : 'hover:bg-[#f1f5f9] text-[#64748b] font-semibold' }} text-xs transition">{{ $nama }}</a>
            @endforeach
        </div>

        <div class="flex items-center gap-2 text-xs">
            <span class="text-[#758197]">Total Mata Praktikum:</span>
            <span class="font-bold text-[#172033] px-2 py-0.5 rounded-md bg-[#eff6ff] text-[#1d4ed8]">{{ $total }} Praktikum</span>
        </div>
    </div>

    <!-- Jadwal Praktikum Table -->
    <div class="bg-white rounded-2xl border border-[#e2e8f0] shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#e2e8f0] bg-[#f8fafc] text-[11px] font-bold text-[#758197] uppercase tracking-wider">
                        <th class="py-3.5 px-5">Hari</th>
                        <th class="py-3.5 px-5">Waktu</th>
                        <th class="py-3.5 px-5">Ruang</th>
                        <th class="py-3.5 px-5">Mata Praktikum</th>
                        <th class="py-3.5 px-5">Kelas</th>
                        <th class="py-3.5 px-5">Asisten Pengampu</th>
                        <th class="py-3.5 px-5">Status</th>
                        <th class="py-3.5 px-5 text-right">Presensi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1f5f9]">
                    @forelse($baris as $b)
                        <tr class="hover:bg-[#f8fafc] transition">
                            <td class="py-4 px-5 font-bold text-[#172033]">{{ $b->kelas->hariNama() }}</td>
                            <td class="py-4 px-5 text-[#64748b]">{{ $b->kelas->jamLabel() }}</td>
                            <td class="py-4 px-5">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-bold text-[11px]">{{ $b->kelas->ruang }}</span>
                            </td>
                            <td class="py-4 px-5">
                                <div class="font-bold text-[#172033]">{{ $b->kelas->mataPraktikum->nama }}</div>
                                @if($b->pertemuan)
                                    <div class="text-[11px] text-[#758197]">{{ $b->pertemuan->modul ? $b->pertemuan->modul->label() : $b->pertemuan->materi }}</div>
                                @endif
                            </td>
                            <td class="py-4 px-5 font-semibold text-[#475569]">Kelas {{ $b->kelas->nama }}</td>
                            <td class="py-4 px-5 font-medium text-[#334155]">{{ $b->kelas->asistenLabel() }}</td>
                            <td class="py-4 px-5">
                                @if($b->selesai->isPast())
                                    <x-badge type="success">Selesai</x-badge>
                                @else
                                    <x-badge :type="$berikut && $berikut->kelas->id === $b->kelas->id ? 'info' : 'neutral'">Mendatang</x-badge>
                                @endif
                            </td>
                            <td class="py-4 px-5 text-right">
                                @if($b->presensi)
                                    <span class="text-xs font-bold {{ $b->presensi->status === 'hadir' ? 'text-emerald-600' : 'text-amber-600' }}">{{ ucfirst($b->presensi->status) }}{{ $b->presensi->status === 'hadir' ? ' ✓' : '' }}</span>
                                @elseif($b->pertemuan?->tokenAktif())
                                    <a href="{{ route('mahasiswa.presensi', ['kelas' => $b->kelas->id]) }}" class="text-xs font-bold text-[#1d4ed8] hover:underline">Check-In</a>
                                @else
                                    <span class="text-[11px] text-[#94a3b8]">Belum dibuka</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center text-xs text-[#8994a6]">Tidak ada jadwal praktikum.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Informasi & Tata Tertib Laboratorium -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="p-5 rounded-2xl border border-[#e2e8f0] bg-white shadow-sm">
            <h4 class="text-xs font-bold text-[#172033] uppercase tracking-wider mb-2 flex items-center gap-2">
                <svg class="w-4 h-4 text-[#1d4ed8]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="16" x2="12" y2="12"/>
                    <line x1="12" y1="8" x2="12.01" y2="8"/>
                </svg>
                Tata Tertib Praktikan
            </h4>
            <ul class="text-xs text-[#64748b] space-y-1.5 list-disc pl-4 font-normal">
                <li>Praktikan wajib hadir tepat waktu (toleransi keterlambatan 15 menit).</li>
                <li>Wajib mengenakan jas laboratorium dan kartu tanda praktikan.</li>
                <li>Dilarang membawa makanan dan minuman ke dalam ruang lab.</li>
                <li>Batas kehadiran minimal untuk dapat mengikuti responsi akhir adalah 75%.</li>
            </ul>
        </div>

        <div class="p-5 rounded-2xl border border-[#e2e8f0] bg-white shadow-sm flex flex-col justify-between">
            <div>
                <h4 class="text-xs font-bold text-[#172033] uppercase tracking-wider mb-2 flex items-center gap-2">
                    <svg class="w-4 h-4 text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                    </svg>
                    Kendala Perangkat Lab?
                </h4>
                <p class="text-xs text-[#64748b]">
                    Jika PC, proyektor, kabel jaringan, atau software di ruang lab mengalami masalah saat praktikum berlangsung, segera laporkan ke tim teknisi laboran.
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-[#f1f5f9]">
                <a href="{{ route('mahasiswa.kendala.create') }}"
                   class="text-xs font-bold text-[#1d4ed8] hover:underline flex items-center gap-1.5">
                    <span>Buat Laporan Kendala Fasilitas</span>
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="9 18 15 12 9 6"/>
                    </svg>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
