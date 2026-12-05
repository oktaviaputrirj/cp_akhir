@extends('layouts.app', [
    'role' => 'mahasiswa',
    'title' => 'Sistem Informasi Laboratorium Praktikum',
    'active' => 'mahasiswa.tugas'
])

@section('content')
<div class="space-y-6">
    <!-- Page Header (Figma node 35:643) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-extrabold tracking-[1.8px] text-[#1d4ed8] uppercase block mb-1">
                AKADEMIK
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#172033] tracking-tight">
                Tugas Praktikum
            </h1>
            <p class="text-xs sm:text-sm text-[#758197] mt-1">
                Lihat detail dan kumpulkan tugas praktikum Anda tepat waktu.
            </p>
        </div>
        <div>
            <a href="{{ $pertama ? route('mahasiswa.tugas.kumpul', $pertama->tugas) : route('mahasiswa.tugas') }}"
               class="px-4 py-2 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-xs font-bold transition shadow-sm inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="17 8 12 3 7 8"/>
                    <line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
                <span>Upload Berkas Tugas</span>
            </a>
        </div>
    </div>

    <!-- Filter Tabs (Figma node 35:650) -->
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white p-2 rounded-2xl border border-[#e2e8f0] shadow-sm">
        <div class="flex items-center gap-2">
            @foreach(['semua' => ['Semua', ''], 'belum' => ['Belum Dikumpulkan', 'bg-amber-100 text-amber-800 font-bold'], 'selesai' => ['Selesai / Dinilai', 'bg-emerald-100 text-emerald-800 font-bold']] as $kode => [$label, $badgeCls])
                <a href="{{ route('mahasiswa.tugas', array_filter(['status' => $kode, 'kelas' => $kelasId ?: null])) }}" class="px-4 py-1.5 rounded-xl {{ $status === $kode ? 'bg-[#1d4ed8] text-white font-bold' : 'hover:bg-[#f1f5f9] text-[#64748b] font-semibold' }} text-xs transition flex items-center gap-2">
                    <span>{{ $label }}</span>
                    <span class="px-1.5 py-0.2 rounded-full {{ $kode === 'semua' ? ($status === 'semua' ? 'bg-white/20' : 'bg-slate-100 text-slate-700') : $badgeCls }} text-[10px]">{{ $hitung[$kode] }}</span>
                </a>
            @endforeach
        </div>

        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('mahasiswa.tugas') }}"><input type="hidden" name="status" value="{{ $status }}"><select name="kelas" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-[#e2e8f0] bg-[#f8fafc] text-xs font-medium text-[#172033] focus:outline-none">
                <option value="">Semua Mata Kuliah</option>
                @foreach($kelas as $k)
                    <option value="{{ $k->id }}" @selected($kelasId === $k->id)>{{ $k->label() }}</option>
                @endforeach
            </select></form>
        </div>
    </div>

    <!-- Task Cards Grid (Figma node 35:660) -->
    <div class="space-y-4">
        @forelse($tampil as $row)
            @php $t = $row->tugas; $p = $row->pengumpulan; $st = $row->status; $belum = in_array($st['kode'], ['belum', 'lewat']); @endphp
            <div class="bg-white rounded-2xl {{ $belum ? 'border-2 border-amber-200/70' : 'border border-[#e2e8f0]' }} p-6 shadow-sm hover:shadow-md transition">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2.5">
                            <x-badge :type="$st['badge']">{{ $st['label'] }}</x-badge>
                            <span class="text-xs font-semibold text-[#1d4ed8]">{{ $t->kelas->mataPraktikum->nama }} · Tugas {{ $row->nomor }}</span>
                        </div>
                        <h3 class="text-base font-bold text-[#172033] pt-1">{{ $t->judul }}</h3>
                        <p class="text-xs text-[#64748b] max-w-2xl leading-relaxed">{{ $t->deskripsi }}</p>
                        @if($belum)
                            <div class="flex flex-wrap items-center gap-4 pt-2 text-xs text-[#758197]">
                                <span class="flex items-center gap-1.5 {{ $st['kode'] === 'lewat' ? 'text-rose-600' : 'text-amber-600' }} font-bold">
                                    Tenggat: {{ $t->deadline->translatedFormat('d M Y, H.i') }} WIB ({{ $st['sisa'] }})
                                </span>
                                <span class="flex items-center gap-1">Format {{ $t->formatLabel() }}</span>
                            </div>
                        @else
                            <div class="flex flex-wrap items-center gap-4 pt-2 text-xs text-[#758197]">
                                <span>Dikumpulkan: {{ $p->submitted_at->translatedFormat('d M Y, H.i') }} WIB ({{ $p->terlambat() ? 'Terlambat' : 'Tepat waktu' }})</span>
                                <span>File: <a href="{{ route('mahasiswa.tugas.berkas', $t) }}" class="font-bold text-[#172033] hover:underline">{{ $p->file_name }}</a></span>
                            </div>
                            @if($p->feedback)
                                <p class="text-[11px] text-[#475569] pt-1">Catatan asisten: {{ $p->feedback }}</p>
                            @endif
                        @endif
                    </div>

                    @if($belum)
                        <div class="shrink-0 flex sm:flex-col items-center sm:items-end justify-between sm:justify-center gap-3">
                            <a href="{{ route('mahasiswa.tugas.kumpul', $t) }}" class="px-4 py-2 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white font-bold text-xs transition shadow-sm flex items-center gap-1.5">
                                <span>Kumpulkan Tugas</span>
                            </a>
                            <span class="text-[11px] text-[#94a3b8]">Asisten: {{ $t->kelas->asistenLabel() }}</span>
                        </div>
                    @elseif($p->nilai !== null)
                        <div class="shrink-0 text-right">
                            <div class="text-2xl font-extrabold {{ $p->nilai >= 70 ? 'text-[#059669]' : 'text-amber-600' }}">{{ number_format($p->nilai, 0) }}<span class="text-xs font-normal text-[#94a3b8]">/100</span></div>
                            <span class="text-[11px] font-bold {{ $p->nilai >= 70 ? 'text-[#059669]' : 'text-amber-600' }}">{{ $p->nilai >= 85 ? 'Sangat Baik' : ($p->nilai >= 70 ? 'Nilai Selesai' : 'Dipotong Poin') }}</span>
                        </div>
                    @else
                        <div class="shrink-0 text-right text-[11px] text-[#94a3b8]">
                            Menunggu penilaian<br>
                            <a href="{{ route('mahasiswa.tugas.kumpul', $t) }}" class="font-bold text-[#1d4ed8] hover:underline">Kumpulkan ulang</a>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-[#e2e8f0] p-10 text-center text-xs text-[#8994a6]">Tidak ada tugas pada kategori ini.</div>
        @endforelse

    </div>
</div>
@endsection
