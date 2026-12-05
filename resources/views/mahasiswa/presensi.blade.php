@extends('layouts.app', [
    'role' => 'mahasiswa',
    'title' => 'Sistem Informasi Laboratorium Praktikum',
    'active' => 'mahasiswa.presensi'
])

@section('content')
<div class="space-y-6">
    <!-- Page Header (Figma node 35:272) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-extrabold tracking-[1.8px] text-[#1d4ed8] uppercase block mb-1">
                AKADEMIK
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#172033] tracking-tight">
                Presensi Saya
            </h1>
            <p class="text-xs sm:text-sm text-[#758197] mt-1">
                Rekap kehadiran pribadi Anda pada setiap pertemuan praktikum.
            </p>
        </div>
        <div>
            @php $aman = $ringkas['persen'] >= config('lab.kehadiran_minimum'); @endphp
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold {{ $aman ? 'bg-[#ecfdf5] text-[#059669] border border-[#a7f3d0]' : 'bg-[#fef2f2] text-[#b91c1c] border border-[#fecaca]' }}">
                <span class="w-2 h-2 rounded-full {{ $aman ? 'bg-[#059669]' : 'bg-[#b91c1c]' }}"></span>
                {{ $aman ? 'Status Kehadiran Aman (>'.config('lab.kehadiran_minimum').'%)' : 'Kehadiran di bawah '.config('lab.kehadiran_minimum').'%' }}
            </span>
        </div>
    </div>

    <!-- 3 Stat Cards (Figma node 35:280) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-stat-card
            title="Persentase Kehadiran"
            :value="number_format($ringkas['persen'], 1, ',', '.').'%'"
            :subtitle="'Target minimum kehadiran: '.config('lab.kehadiran_minimum').'%'"
            icon="check-circle"
            color="emerald" />

        <x-stat-card
            title="Total Hadir"
            :value="$ringkas['hadir']"
            :subtitle="'Dari '.$ringkas['total'].' pertemuan yang telah selesai'"
            icon="users"
            color="blue" />

        <x-stat-card
            title="Izin / Sakit / Alpha"
            :value="$ringkas['izin'].' / '.$ringkas['sakit'].' / '.$ringkas['alpha']"
            subtitle="Dicatat oleh asisten"
            icon="clock"
            color="amber" />
    </div>

    <!-- Check-In Banner & Token Box -->
    @if($sesiAktif)
    <div class="p-5 sm:p-6 rounded-2xl bg-gradient-to-r from-[#12358d] to-[#1d4ed8] text-white shadow-md flex flex-col md:flex-row items-center justify-between gap-6 border border-blue-400/30">
        <div class="space-y-1 text-center md:text-left">
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-400/20 text-emerald-300 text-[10px] font-extrabold tracking-wider uppercase border border-emerald-400/30">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Sesi Check-In Sedang Dibuka</span>
            </div>
            <h3 class="text-base sm:text-lg font-bold text-white">Check-In Presensi Pertemuan {{ $sesiAktif->nomor }}</h3>
            <p class="text-xs text-[#dbe7ff] max-w-lg">
                {{ $sesiAktif->kelas->label() }} · {{ $sesiAktif->modul ? $sesiAktif->modul->label() : ($sesiAktif->materi ?: 'Sesi Pertemuan') }} · Asisten: {{ $sesiAktif->kelas->asistenLabel() }}. Masukkan kode token 6-digit dari asisten praktikum.
            </p>
        </div>

        <form method="POST" action="{{ route('mahasiswa.presensi.checkin') }}" class="flex items-center gap-2 w-full md:w-auto">
            @csrf
            <input type="text" name="token" maxlength="6" required autocomplete="off" placeholder="KODE TOKEN" value="{{ old('token') }}"
                   class="px-4 py-2.5 rounded-xl bg-white text-[#172033] font-bold text-center tracking-widest text-sm uppercase placeholder:text-[#94a3b8] focus:outline-none focus:ring-2 focus:ring-[#facc15] w-full md:w-44 shadow-inner">
            <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-[#facc15] hover:bg-[#eab308] text-[#12358d] font-bold text-xs transition shadow-md shrink-0">
                Verifikasi & Hadir
            </button>
        </form>
    </div>
    @elseif(isset($sesiSelesai) && $sesiSelesai)
    <div class="p-4 sm:p-5 rounded-2xl bg-[#ecfdf5] border border-[#a7f3d0] text-[#065f46] shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0 shadow-sm">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <div>
                <h4 class="text-xs sm:text-sm font-extrabold text-[#065f46]">Anda Sudah Check-In pada Pertemuan {{ $sesiSelesai->nomor }}</h4>
                <p class="text-xs text-[#047857] mt-0.5">{{ $sesiSelesai->kelas->label() }} · Kehadiran Anda telah tercatat dan diverifikasi asisten lab.</p>
            </div>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-bold bg-white text-[#059669] border border-emerald-300 shrink-0">
            Status: Hadir ✓
        </span>
    </div>
    @else
    <div class="p-5 rounded-2xl bg-white border border-[#e2e8f0] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#1d4ed8] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </div>
            <div>
                <h4 class="text-xs sm:text-sm font-bold text-[#172033]">Check-In Presensi Praktikum</h4>
                <p class="text-xs text-[#758197] mt-0.5">Diberikan kode token oleh asisten di ruang lab? Masukkan 6 karakter kode di sini untuk check-in mandiri.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('mahasiswa.presensi.checkin') }}" class="flex items-center gap-2 w-full sm:w-auto">
            @csrf
            <input type="text" name="token" maxlength="6" required autocomplete="off" placeholder="KODE TOKEN" value="{{ old('token') }}"
                   class="px-3.5 py-2 rounded-xl bg-[#f8fafc] border border-[#dce2ea] text-[#172033] font-bold text-center tracking-widest text-xs uppercase placeholder:text-[#94a3b8] focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 w-full sm:w-36">
            <button type="submit"
                    class="px-4 py-2 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white font-bold text-xs transition shadow-sm shrink-0">
                Check-In
            </button>
        </form>
    </div>
    @endif

    <!-- Filter Mata Kuliah Tabs -->
    <div class="bg-white rounded-2xl border border-[#e2e8f0] p-6 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-[#f1f5f9]">
            <div>
                <h3 class="text-sm font-bold text-[#172033]">Riwayat Presensi per Pertemuan</h3>
                <p class="text-xs text-[#8994a6] mt-0.5">{{ $kelas?->label() }} (Semester {{ config('lab.semester') }})</p>
            </div>
            <div class="flex items-center gap-2">
                <form method="GET" action="{{ route('mahasiswa.presensi') }}"><select name="kelas" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-[#e2e8f0] bg-[#f8fafc] text-xs font-semibold text-[#172033] focus:outline-none focus:ring-2 focus:ring-[#1d4ed8]">
                    @foreach($daftar as $k)
                        <option value="{{ $k->id }}" @selected($kelas && $kelas->id === $k->id)>{{ $k->label() }}</option>
                    @endforeach
                </select></form>
            </div>
        </div>

        <!-- Table List -->
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#e2e8f0] bg-[#f8fafc] text-[11px] font-bold text-[#758197] uppercase tracking-wider">
                        <th class="py-3 px-4">Pertemuan</th>
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Materi / Modul</th>
                        <th class="py-3 px-4">Waktu Check-In</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Verifikator</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1f5f9]">
                    @forelse($riwayat as $r)
                        <tr class="hover:bg-[#f8fafc] transition align-top">
                            <td class="py-3.5 px-4 font-bold text-[#172033]">Pertemuan {{ $r->pertemuan->nomor }}</td>
                            <td class="py-3.5 px-4 text-[#64748b] whitespace-nowrap">{{ $r->pertemuan->tanggal ? $r->pertemuan->tanggal->translatedFormat('d M Y') : '-' }}</td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-[#172033]">{{ $r->pertemuan->modulLabel() }}</div>
                                @if($r->pertemuan->materiTersedia())
                                    @if($r->pertemuan->materi && $r->pertemuan->materi !== $r->pertemuan->modulLabel())
                                        <div class="text-[11px] text-[#64748b] mt-0.5">{{ $r->pertemuan->materi }}</div>
                                    @endif
                                    @if($r->pertemuan->tahap->isNotEmpty())
                                        <div class="mt-1 flex flex-wrap gap-1">
                                            @foreach($r->pertemuan->tahap as $th)
                                                <span class="px-1.5 py-0.5 rounded bg-[#f8fafc] border border-[#e2e8f0] text-[10px] text-[#475569]">
                                                    {{ $th->urutan }}. {{ $th->judul }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if($r->pertemuan->materi_file_path)
                                        <a href="{{ route('mahasiswa.pertemuan.materi', $r->pertemuan) }}" class="inline-block mt-1 text-[11px] font-bold text-[#1d4ed8] hover:underline">
                                            Unduh Materi ({{ $r->pertemuan->materi_file_name ?? 'Berkas' }})
                                        </a>
                                    @endif
                                @elseif($r->pertemuan->materi_published_at)
                                    <div class="text-[11px] text-amber-600 mt-0.5">Materi tersedia {{ $r->pertemuan->materi_published_at->translatedFormat('d M Y, H.i') }} WIB</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-[#64748b]">{{ $r->presensi?->checkin_at ? $r->presensi->checkin_at->format('H.i').' WIB' : '-' }}</td>
                            <td class="py-3.5 px-4">
                                @if($r->presensi)
                                    @php $st = $r->presensi->status; @endphp
                                    <x-badge :type="['hadir' => 'success', 'izin' => 'warning', 'sakit' => 'info', 'alpha' => 'danger'][$st] ?? 'neutral'">{{ $st === 'izin' ? 'Izin (Disetujui)' : ucfirst($st) }}</x-badge>
                                @elseif($r->pertemuan->tanggal && $r->pertemuan->tanggal->isFuture())
                                    <x-badge type="neutral">Akan Datang</x-badge>
                                @else
                                    <x-badge type="danger">Alpha</x-badge>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right text-[#64748b]">{{ $r->presensi?->verifikator?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-xs text-[#8994a6]">Belum ada pertemuan yang berlangsung.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
