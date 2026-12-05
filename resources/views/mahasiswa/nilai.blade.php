@extends('layouts.app', [
    'role' => 'mahasiswa',
    'title' => 'Sistem Informasi Laboratorium Praktikum',
    'active' => 'mahasiswa.nilai'
])

@section('content')
<div class="space-y-6">
    <!-- Page Header (Figma node 36:2) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-extrabold tracking-[1.8px] text-[#1d4ed8] uppercase block mb-1">
                AKADEMIK
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#172033] tracking-tight">
                Nilai Praktikum Saya
            </h1>
            <p class="text-xs sm:text-sm text-[#758197] mt-1">
                Rincian nilai pribadi dan kontribusi bobot komponen pada semester aktif.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('mahasiswa.nilai') }}"><select name="kelas" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-[#e2e8f0] bg-white text-xs font-bold text-[#172033] shadow-sm focus:outline-none">
                @foreach($daftar as $k)
                    <option value="{{ $k->id }}" @selected($kelas && $kelas->id === $k->id)>{{ $k->label() }}</option>
                @endforeach
            </select></form>
        </div>
    </div>

    <!-- Big Score Hero Card (Figma node 36:12) -->
    <div class="bg-gradient-to-br from-[#12358d] via-[#1d4ed8] to-[#2563eb] rounded-3xl p-6 sm:p-8 text-white shadow-lg relative overflow-hidden">
        <!-- Ambient decorative shapes -->
        <div class="absolute -right-20 -bottom-20 w-80 h-80 rounded-full bg-white/5 blur-xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div>
                <span class="inline-block px-3 py-1 rounded-full bg-white/20 text-[10px] font-extrabold tracking-wider uppercase mb-2">
                    NILAI AKHIR SEMENTARA
                </span>
                <div class="flex items-baseline gap-4">
                    <span class="text-5xl sm:text-6xl font-extrabold tracking-tight">{{ $rincian ? number_format($rincian['akhir'], 1, ',', '.') : '-' }}</span>
                    <div>
                        <span class="px-3 py-1 rounded-xl bg-[#facc15] text-[#12358d] font-extrabold text-sm tracking-wide">
                            Predikat: {{ $rincian['predikat'] ?? '-' }} ({{ $rincian['grade'] ?? '-' }})
                        </span>
                        <p class="text-xs text-[#dbe7ff] mt-1">Status: {{ ($rincian['lulus'] ?? false) ? 'Lulus' : 'Belum lulus' }}{{ ($rincian['lengkap'] ?? false) ? '' : ' (sementara)' }}</p>
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-4 text-xs text-[#dbe7ff]">
                    <span>Mata Praktikum: <strong>{{ $kelas?->mataPraktikum->nama }} (Kelas {{ $kelas?->nama }})</strong></span>
                    <span>•</span>
                    <span>Dosen: <strong>{{ $kelas?->dosen?->name ?? '-' }}</strong></span>
                    <span>•</span>
                    <span>Asisten: <strong>{{ $kelas?->asistenLabel() ?? '-' }}</strong></span>
                </div>
            </div>

            <!-- Mini Summary Box -->
            <div class="bg-white/10 backdrop-blur-md rounded-2xl p-4 border border-white/20 shrink-0 text-right md:w-56">
                <div class="text-xs text-[#bfcef8]">Target Nilai Minimum</div>
                <div class="text-xl font-extrabold text-white mt-0.5">{{ number_format(config('lab.nilai_target'), 1, ',', '.') }} ({{ app(\App\Services\NilaiService::class)->grade(config('lab.nilai_target')) }})</div>
                <div class="text-[11px] text-emerald-300 font-semibold mt-1 flex items-center justify-end gap-1">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                    <span>{{ $rincian ? (($rincian['akhir'] - config('lab.nilai_target') >= 0 ? '+' : '').number_format($rincian['akhir'] - config('lab.nilai_target'), 1, ',', '.').' dari target') : '-' }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Breakdown Table (Figma node 36:30) -->
    <div class="bg-white rounded-2xl border border-[#e2e8f0] p-6 shadow-sm">
        <div class="flex items-center justify-between pb-4 border-b border-[#f1f5f9]">
            <div>
                <h3 class="text-sm font-bold text-[#172033]">Rincian Komponen Penilaian</h3>
                <p class="text-xs text-[#8994a6] mt-0.5">Dihitung otomatis berdasarkan bobot silabus praktikum.</p>
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-md bg-[#f8fafc] border border-[#e2e8f0] text-[#475569]">
                Total Bobot: 100%
            </span>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#e2e8f0] bg-[#f8fafc] text-[11px] font-bold text-[#758197] uppercase tracking-wider">
                        <th class="py-3 px-4">Komponen Penilaian</th>
                        <th class="py-3 px-4 text-center">Bobot</th>
                        <th class="py-3 px-4 text-center">Nilai Mentah</th>
                        <th class="py-3 px-4 text-center">Kontribusi Skor</th>
                        <th class="py-3 px-4 text-right">Status Penilaian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1f5f9]">
                    @php
                        $sub = ['kehadiran' => 'Presensi '.($rincian['kehadiran']['hadir'] ?? 0).' dari '.($rincian['kehadiran']['total'] ?? 0).' pertemuan', 'tugas' => 'Rata-rata nilai tugas penugasan', 'kuis' => 'Evaluasi teori & query cepat', 'proyek' => 'Aplikasi basis data terintegrasi', 'ujian' => 'Ujian lisan & live coding di lab'];
                    @endphp
                    @foreach(($rincian['komponen'] ?? []) as $kode => $c)
                        <tr class="hover:bg-[#f8fafc] transition">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-[#172033]">{{ $c['label'] }}</div>
                                <div class="text-[11px] text-[#758197]">{{ $sub[$kode] }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold text-[#475569]">{{ $c['bobot'] }}%</td>
                            <td class="py-3.5 px-4 text-center font-bold text-[#172033]">{{ $c['nilai'] !== null ? number_format($c['nilai'], 1, ',', '.') : '-' }}</td>
                            <td class="py-3.5 px-4 text-center font-bold text-[#1d4ed8]">{{ number_format($c['kontribusi'], 2, ',', '.') }}</td>
                            <td class="py-3.5 px-4 text-right"><x-badge :type="$c['status'] === 'Final' ? 'success' : 'neutral'">{{ $c['status'] === 'Final' ? 'Final' : 'Belum dinilai' }}</x-badge></td>
                        </tr>
                    @endforeach
                    <tr class="bg-[#f8fafc] font-bold">
                        <td class="py-4 px-4 text-[#172033]">TOTAL NILAI AKHIR</td>
                        <td class="py-4 px-4 text-center text-[#172033]">100%</td>
                        <td class="py-4 px-4 text-center text-[#64748b]">-</td>
                        <td class="py-4 px-4 text-center text-lg text-[#1d4ed8]">{{ $rincian ? number_format($rincian['akhir'], 2, ',', '.') : '-' }}</td>
                        <td class="py-4 px-4 text-right">
                            <span class="text-xs font-extrabold text-[#059669]">GRADE {{ $rincian['grade'] ?? '-' }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Feedback Catatan Asisten & Dosen -->
    <div class="p-6 rounded-2xl bg-white border border-[#e2e8f0] shadow-sm">
        <h4 class="text-xs font-bold text-[#172033] uppercase tracking-wider mb-2 flex items-center gap-2">
            <svg class="w-4 h-4 text-[#1d4ed8]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
            </svg>
            Catatan Feedback & Evaluasi Dosen/Asisten
        </h4>
        <div class="p-4 rounded-xl bg-[#f8fafc] border border-[#e2e8f0] text-xs text-[#475569] leading-relaxed">
            @if($feedback)
            <p class="font-bold text-[#172033] mb-1">{{ $kelas->asisten?->name }} (Asisten Praktikum):</p>
            <p>"{{ $feedback }}"</p>
            @else
            <p>Belum ada catatan feedback dari asisten.</p>
            @endif
        </div>
    </div>
</div>
@endsection
