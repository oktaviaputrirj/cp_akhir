@extends('layouts.app', [
    'role' => 'asisten',
    'title' => 'Sistem Informasi Laboratorium Praktikum',
    'active' => 'asisten.tugas'
])

@section('content')
<div class="space-y-6">
    <!-- Page Header (Figma node 7:1654) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-extrabold tracking-[1.8px] text-[#1d4ed8] uppercase block mb-1">
                AKADEMIK
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#172033] tracking-tight">
                Pengelolaan Tugas Praktikum
            </h1>
            <p class="text-xs sm:text-sm text-[#758197] mt-1">
                Buat penugasan modul dan periksa berkas pengumpulan praktikan.
            </p>
        </div>
        <div>
            <a href="{{ route('asisten.tugas.create') }}"
               class="px-4 py-2.5 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-xs font-bold transition shadow-sm inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                <span>Buat Tugas Baru</span>
            </a>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-5 rounded-2xl bg-white border border-[#e2e8f0] shadow-sm">
            <span class="text-[11px] font-bold text-[#758197] uppercase tracking-wider block">Total Tugas Aktif</span>
            <div class="text-2xl font-extrabold text-[#172033] mt-1">{{ $stat['aktif'] }} Tugas</div>
            <span class="text-[10px] text-[#94a3b8]">Semester {{ config('lab.semester') }}</span>
        </div>
        <div class="p-5 rounded-2xl bg-white border border-[#e2e8f0] shadow-sm">
            <span class="text-[11px] font-bold text-amber-600 uppercase tracking-wider block">Menunggu Dikoreksi</span>
            <div class="text-2xl font-extrabold text-amber-600 mt-1">{{ $stat['menunggu'] }} Berkas</div>
            <span class="text-[10px] text-amber-700">Seluruh kelas diampu</span>
        </div>
        <div class="p-5 rounded-2xl bg-white border border-[#e2e8f0] shadow-sm">
            <span class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider block">Telah Dinilai</span>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $stat['dinilai'] }} Berkas</div>
            <span class="text-[10px] text-emerald-700">{{ $stat['terkumpul'] ? number_format($stat['dinilai'] / $stat['terkumpul'] * 100, 1, ',', '.') : 0 }}% tuntas</span>
        </div>
    </div>

    <!-- Tasks Management Table / Cards (Figma node 7:1660) -->
    <div class="bg-white rounded-2xl border border-[#e2e8f0] shadow-sm overflow-hidden">
        <div class="p-5 border-b border-[#f1f5f9] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-[#172033]">Daftar Penugasan Modul Praktikum</h3>
                <p class="text-xs text-[#8994a6] mt-0.5">Kelola tenggat waktu, pengumpulan, dan skor mahasiswa.</p>
            </div>
            <div class="flex items-center gap-2">
                <form method="GET" action="{{ route('asisten.tugas') }}"><select name="kelas" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-[#dce2ea] text-xs font-semibold text-[#172033] bg-[#f8fafc]">
                    @foreach($daftar as $k)
                        <option value="{{ $k->id }}" @selected($kelas && $kelas->id === $k->id)>{{ $k->label() }}</option>
                    @endforeach
                </select></form>
            </div>
        </div>

        <div class="divide-y divide-[#f1f5f9]">
            @forelse($tugas as $t)
                @php
                    $nm = $nomor[$t->id] + 1; $menunggu = $t->pengumpulan_count - $t->dinilai_count; $lewat = $t->sudahLewat();
                    $tuntas = $t->pengumpulan_count > 0 && $menunggu === 0 && $lewat;
                @endphp
                <div class="p-5 hover:bg-[#f8fafc] {{ $menunggu > 0 && $lewat ? 'bg-amber-50/20' : '' }} transition flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $menunggu > 0 && $lewat ? 'bg-amber-100 text-amber-800' : ($lewat ? 'bg-slate-100 text-slate-700' : 'bg-blue-100 text-blue-800') }}">Tugas {{ $nm }}</span>
                            @if(! $t->isPublished())
                                <x-badge type="warning">Terjadwal: {{ $t->published_at->translatedFormat('d M Y, H.i') }} WIB</x-badge>
                            @elseif($tuntas)
                                <x-badge type="success">Koreksi Tuntas ({{ $t->dinilai_count }}/{{ $t->pengumpulan_count }})</x-badge>
                            @elseif($menunggu > 0)
                                <x-badge type="warning">{{ $menunggu }} Berkas Perlu Dinilai</x-badge>
                            @endif
                            <span class="text-xs {{ $lewat ? 'text-rose-600 font-bold' : 'text-[#1d4ed8] font-bold' }}">{{ $lewat ? 'Batas Telah Lewat' : 'Batas: '.$t->deadline->translatedFormat('d M Y, H.i') }}</span>
                        </div>
                        <h4 class="text-sm font-bold text-[#172033]">{{ $t->judul }}</h4>
                        <p class="text-xs text-[#64748b]">{{ \Illuminate\Support\Str::limit($t->deskripsi, 140) }}</p>
                        <div class="flex items-center gap-4 text-xs text-[#758197] pt-1">
                            <span>Pengumpulan: <strong class="text-[#172033]">{{ $t->pengumpulan_count }} / {{ $total }} Mahasiswa @if($total)({{ round($t->pengumpulan_count / $total * 100) }}%)@endif</strong></span>
                            <span>•</span>
                            <span>Sudah Dinilai: <strong class="text-[#1d4ed8]">{{ $t->dinilai_count }} Mahasiswa</strong></span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('asisten.penilaian', ['kelas' => $t->kelas_id, 'komponen' => 'tugas:'.$t->id]) }}"
                           class="px-4 py-2 rounded-xl {{ $menunggu > 0 ? 'bg-amber-500 hover:bg-amber-600 text-white' : 'border border-[#e2e8f0] bg-white hover:bg-[#f8fafc] text-[#172033]' }} text-xs font-bold transition shadow-sm flex items-center gap-1.5">
                            <span>{{ $menunggu > 0 ? 'Input Nilai Sekarang' : 'Lihat Penilaian' }}</span>
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-[#8994a6]">Belum ada tugas untuk kelas ini.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
