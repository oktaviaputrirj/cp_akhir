@extends('layouts.app', [
    'role' => 'mahasiswa',
    'title' => 'Sistem Informasi Laboratorium Praktikum',
    'active' => 'mahasiswa.beranda'
])

@section('content')
<div class="space-y-6">
    <!-- Page Header (Figma node 30:38) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-extrabold tracking-[1.8px] text-[#1d4ed8] uppercase block mb-1">
                BERANDA
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#172033] tracking-tight">
                Selamat datang, {{ $namaDepan }}!
            </h1>
            <p class="text-xs sm:text-sm text-[#758197] mt-1 font-normal">
                Pantau jadwal, tugas, dan perkembangan praktikum Anda di sini.
            </p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('mahasiswa.tugas') }}"
               class="px-3.5 py-2 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-xs font-bold transition shadow-sm flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/>
                    <polyline points="14 2 14 8 20 8"/>
                </svg>
                <span>Lihat Tugas Aktif</span>
            </a>
            <a href="{{ route('mahasiswa.presensi') }}"
               class="px-3.5 py-2 rounded-xl border border-[#e2e8f0] bg-white hover:bg-[#f8fafc] text-[#172033] text-xs font-bold transition">
                Cek Presensi
            </a>
        </div>
    </div>

    @if(! $sesiAktif)
    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-start gap-2.5">
        <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <div>
            <span class="font-bold">Anda belum terdaftar pada kelas praktikum.</span>
            <span>Silakan hubungi Asisten praktikum agar NIM Anda ({{ auth()->user()->identifier ?? '-' }}) ditambahkan ke kelas yang sesuai.</span>
        </div>
    </div>
    @endif

    <!-- Check-In Banner saat Sesi Aktif Dibuka Asisten -->
    @if($sesiPresensiAktif)
    <div class="p-5 sm:p-6 rounded-2xl bg-gradient-to-r from-[#12358d] to-[#1d4ed8] text-white shadow-md flex flex-col md:flex-row items-center justify-between gap-6 border border-blue-400/30">
        <div class="space-y-1 text-center md:text-left">
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-400/20 text-emerald-300 text-[10px] font-extrabold tracking-wider uppercase border border-emerald-400/30">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Sesi Check-In Sedang Dibuka</span>
            </div>
            <h3 class="text-base sm:text-lg font-bold text-white">Check-In Presensi Pertemuan {{ $sesiPresensiAktif->nomor }}</h3>
            <p class="text-xs text-[#dbe7ff] max-w-lg">
                {{ $sesiPresensiAktif->kelas->label() }} · {{ $sesiPresensiAktif->modul ? $sesiPresensiAktif->modul->label() : ($sesiPresensiAktif->materi ?: 'Sesi Pertemuan') }} · Asisten: {{ $sesiPresensiAktif->kelas->asistenLabel() }}. Masukkan kode token 6-digit dari asisten praktikum.
            </p>
        </div>

        <form method="POST" action="{{ route('mahasiswa.presensi.checkin') }}" class="flex items-center gap-2 w-full md:w-auto">
            @csrf
            <input type="text" name="token" maxlength="6" required autocomplete="off" placeholder="KODE TOKEN" value="{{ old('token') }}"
                   class="px-4 py-2.5 rounded-xl bg-white text-[#172033] font-bold text-center tracking-widest text-sm uppercase placeholder:text-[#94a3b8] focus:outline-none focus:ring-2 focus:ring-[#facc15] w-full md:w-44 shadow-inner">
            <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-[#facc15] hover:bg-[#eab308] text-[#12358d] font-bold text-xs transition shadow-md shrink-0">
                Check-In
            </button>
        </form>
    </div>
    @endif

    <!-- 4 Stats Cards (Figma node 30:51) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Kehadiran -->
        <x-stat-card
            title="Kehadiran"
            :value="number_format($hadirPersen, 1, ',', '.').'%'"
            :subtitle="$hadir.' dari '.$total.' pertemuan'"
            icon="check-circle"
            color="emerald" />

        <!-- Tugas Aktif -->
        <x-stat-card
            title="Tugas Aktif"
            :value="$jumlahAktif"
            subtitle="Segera dikumpulkan"
            icon="file-text"
            color="amber" />

        <!-- Nilai Sementara -->
        <x-stat-card
            title="Nilai Sementara"
            :value="$nilaiSementara !== null ? number_format($nilaiSementara, 1, ',', '.') : '-'"
            :subtitle="$predikat ? 'Kategori '.strtolower($predikat) : 'Belum ada nilai'"
            icon="award"
            color="blue" />

        <!-- Jadwal Terdekat -->
        <x-stat-card
            title="Jadwal Terdekat"
            :value="$terdekat ? $terdekat['waktu']->translatedFormat('l') : '-'"
            :subtitle="$terdekat ? str_replace(':', '.', substr($terdekat['kelas']->jam_mulai, 0, 5)).' · '.$terdekat['kelas']->ruang.' '.$terdekat['kelas']->mataPraktikum->nama : 'Belum ada jadwal'"
            icon="clock"
            color="purple" />
    </div>

    <!-- Main Content Grid: Charts & Schedule -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Line Chart Perkembangan Nilai (Figma node 30:135) -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-[#e2e8f0] p-6 shadow-sm">
            <div class="flex items-center justify-between pb-4 border-b border-[#f1f5f9]">
                <div>
                    <h3 class="text-sm font-bold text-[#172033]">Perkembangan Nilai</h3>
                    <p class="text-xs text-[#8994a6] mt-0.5">{{ $grafik['kelas'] ?? 'Belum ada nilai tugas' }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 text-xs text-[#059669] font-bold bg-[#ecfdf5] px-2.5 py-1 rounded-full border border-[#a7f3d0]">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/>
                            <polyline points="17 6 23 6 23 12"/>
                        </svg>
                        {{ $grafik['selisih'] > 0 ? '+' : '' }}{{ number_format($grafik['selisih'] ?? 0, 1, ',', '.') }} Poin
                    </span>
                    <a href="{{ route('mahasiswa.nilai') }}" class="text-xs text-[#1d4ed8] font-bold hover:underline">
                        Rincian &rarr;
                    </a>
                </div>
            </div>

            <!-- Chart Visualization -->
            <div class="pt-6">
                <div class="h-56 relative flex items-end justify-between px-4 pb-6 pt-4 border-b border-[#e2e8f0]">
                    <!-- Horizontal Grid lines -->
                    <div class="absolute inset-x-0 top-6 border-b border-dashed border-[#e2e8f0]/80"></div>
                    <div class="absolute inset-x-0 top-20 border-b border-dashed border-[#e2e8f0]/80"></div>
                    <div class="absolute inset-x-0 top-36 border-b border-dashed border-[#e2e8f0]/80"></div>

                    <!-- Bars & Points for Modules -->

                    @forelse($grafik['bar'] as $sc)
                        <div class="relative z-10 flex flex-col items-center gap-2 group cursor-pointer flex-1">
                            <!-- Tooltip -->
                            <div class="opacity-0 group-hover:opacity-100 transition absolute -top-8 px-2 py-1 rounded bg-[#172033] text-white text-[10px] font-bold pointer-events-none">
                                Nilai: {{ $sc['score'] }}
                            </div>
                            
                            <!-- Vertical Bar -->
                            <div class="w-8 sm:w-10 bg-[#eff6ff] rounded-t-lg group-hover:bg-[#dbeafe] transition flex items-end justify-center pb-2 border-t-2 border-[#1d4ed8]"
                                 style="height: {{ ($sc['score'] / 100) * 160 }}px;">
                                <span class="text-[11px] font-bold text-[#1d4ed8]">{{ $sc['score'] }}</span>
                            </div>

                            <div class="text-center">
                                <span class="text-[11px] font-bold text-[#303b50] block">{{ $sc['modul'] }}</span>
                                <span class="text-[9px] text-[#94a3b8] block">{{ $sc['label'] }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-[#8994a6] self-center mx-auto">Belum ada tugas yang dinilai.</p>
                    @endforelse
                </div>

                <div class="flex items-center justify-between pt-3 text-[11px] text-[#758197]">
                    <span>Rata-rata Kelas: <strong class="text-[#172033]">{{ isset($grafik['rataKelas']) ? number_format($grafik['rataKelas'], 1, ',', '.') : '-' }}</strong></span>
                    <span>Nilai Tertinggi Anda: <strong class="text-[#059669]">{{ $grafik['tertinggi'] ? number_format($grafik['tertinggi']['nilai'], 0).' ('.$grafik['tertinggi']['modul'].')' : '-' }}</strong></span>
                </div>
            </div>
        </div>

        <!-- Right: Jadwal Praktikum Minggu Ini (Figma node 30:175) -->
        <div class="bg-white rounded-2xl border border-[#e2e8f0] p-6 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-[#f1f5f9]">
                    <div>
                        <h3 class="text-sm font-bold text-[#172033]">Jadwal Minggu Ini</h3>
                        <p class="text-xs text-[#8994a6] mt-0.5">{{ $rentangPekan }}</p>
                    </div>
                    <a href="{{ route('mahasiswa.jadwal') }}" class="text-xs text-[#1d4ed8] font-bold hover:underline">
                        Semua &rarr;
                    </a>
                </div>

                <!-- Schedule List -->
                <div class="mt-4 space-y-3">
                    @forelse($pekanIni as $sj)
                        <div class="p-3.5 rounded-xl border {{ $loop->first ? 'border-[#e2e8f0] bg-[#f8fafc]' : 'border-[#e2e8f0] bg-white' }} hover:border-[#1d4ed8] transition">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-[11px] font-bold {{ $loop->first ? 'text-[#1d4ed8]' : 'text-[#475569]' }}">{{ $sj['waktu']->translatedFormat('l') }}, {{ $sj['kelas']->jamLabel() }}</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $loop->first ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $sj['kelas']->ruang }}
                                </span>
                            </div>
                            <div class="text-xs font-bold text-[#172033]">{{ $sj['kelas']->label() }}</div>
                            @if($sj['pertemuan'])
                                <div class="text-[11px] text-[#758197] mt-0.5">{{ $sj['pertemuan']->modul ? $sj['pertemuan']->modul->label() : $sj['pertemuan']->materi }}</div>
                            @endif
                            <div class="text-[10px] text-[#94a3b8] mt-1">Asisten: {{ $sj['kelas']->asistenLabel() }}</div>
                        </div>
                    @empty
                        <p class="text-xs text-[#8994a6] text-center py-6">Tidak ada jadwal praktikum pekan ini.</p>
                    @endforelse
                </div>
            </div>

            <!-- Quick Link to Presensi -->
            <div class="pt-4 border-t border-[#f1f5f9] mt-4">
                <a href="{{ route('mahasiswa.presensi') }}"
                   class="w-full py-2 rounded-xl bg-[#eff6ff] hover:bg-[#dbeafe] text-[#1d4ed8] text-xs font-bold text-center block transition">
                    Buka QR Check-In Presensi
                </a>
            </div>
        </div>
    </div>

    <!-- Active Tasks Summary Table (Figma node 30:210) -->
    <div class="bg-white rounded-2xl border border-[#e2e8f0] p-6 shadow-sm">
        <div class="flex items-center justify-between pb-4 border-b border-[#f1f5f9]">
            <div>
                <h3 class="text-sm font-bold text-[#172033]">Tugas Praktikum Yang Perlu Diselesaikan</h3>
                <p class="text-xs text-[#8994a6] mt-0.5">Pastikan file laporan terunggah sebelum batas waktu.</p>
            </div>
            <a href="{{ route('mahasiswa.tugas') }}" class="text-xs font-bold text-[#1d4ed8] hover:underline">
                Lihat Semua Tugas &rarr;
            </a>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#e2e8f0] text-[11px] font-bold text-[#758197] uppercase tracking-wider bg-[#f8fafc]">
                        <th class="py-3 px-4">Nama Tugas & Modul</th>
                        <th class="py-3 px-4">Mata Praktikum</th>
                        <th class="py-3 px-4">Batas Pengumpulan</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1f5f9]">
                    @forelse($tabel as $row)
                        <tr class="hover:bg-[#f8fafc] transition">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-[#172033]">{{ $row->tugas->judul }}</div>
                                <div class="text-[11px] text-[#758197]">
                                    Tugas {{ $row->nomor }} ·
                                    @if($row->pengumpulan) Berkas terunggah: {{ $row->pengumpulan->file_name }}
                                    @else Format {{ $row->tugas->formatLabel() }} @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4 font-medium text-[#475569]">{{ $row->tugas->kelas->label() }}</td>
                            <td class="py-3.5 px-4">
                                @if($row->status['kode'] === 'belum')
                                    <span class="font-bold {{ $row->tugas->deadline->diffInDays(now(), true) < 3 ? 'text-rose-600' : 'text-amber-600' }}">{{ $row->tugas->deadline->translatedFormat('d M Y, H.i') }}</span>
                                    <span class="block text-[10px] text-[#94a3b8]">{{ $row->status['sisa'] }}</span>
                                @else
                                    <span class="text-[#758197]">{{ $row->tugas->deadline->translatedFormat('d M Y, H.i') }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <x-badge :type="$row->status['badge']">{{ $row->status['label'] }}</x-badge>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                @if($row->status['kode'] === 'belum')
                                    <a href="{{ route('mahasiswa.tugas.kumpul', $row->tugas) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#1d4ed8] hover:bg-[#1e40af] text-white font-bold text-[11px] transition">
                                        <span>Kumpulkan</span>
                                        <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
                                    </a>
                                @elseif($row->pengumpulan?->nilai !== null)
                                    <span class="text-xs font-bold text-[#059669]">Nilai: {{ number_format($row->pengumpulan->nilai, 0) }}</span>
                                @else
                                    <span class="text-[11px] text-[#94a3b8]">Menunggu penilaian</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-xs text-[#8994a6]">Belum ada tugas praktikum.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
