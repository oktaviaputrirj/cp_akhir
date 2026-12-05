@extends('layouts.app', [
    'role' => 'asisten',
    'title' => 'Modul Praktikum',
    'active' => 'asisten.modul'
])

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-extrabold tracking-[1.8px] text-[#1d4ed8] uppercase block mb-1">PENGELOLAAN AKADEMIK</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#172033] tracking-tight">Modul Praktikum</h1>
            <p class="text-xs sm:text-sm text-[#758197] mt-1">Buat, kelola, unggah beberapa berkas sekaligus, dan atur publikasi modul praktikum.</p>
        </div>
        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('asisten.modul') }}">
                <select name="kelas" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-[#e2e8f0] bg-white text-xs font-bold text-[#172033] shadow-sm focus:outline-none">
                    @foreach($daftar as $k)
                        <option value="{{ $k->id }}" @selected($kelas && $kelas->id === $k->id)>{{ $k->label() }}</option>
                    @endforeach
                </select>
            </form>
            @if($kelas)
                <a href="{{ route('asisten.modul.create', ['kelas' => $kelas->id]) }}"
                   class="px-4 py-2 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-xs font-bold transition shadow-sm inline-flex items-center gap-1.5">
                    <span>+ Tambah Modul</span>
                </a>
            @endif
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

    <div class="bg-white rounded-2xl border border-[#e2e8f0] shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-[#f1f5f9] flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-[#172033]">Daftar Modul {{ $kelas?->label() ?? '' }}</h2>
                <p class="text-xs text-[#758197] mt-0.5">Modul berdiri sendiri dan dapat dibagikan langsung atau terjadwal.</p>
            </div>
            <span class="text-xs font-semibold text-[#64748b]">{{ $modulList->count() }} Modul</span>
        </div>

        <div class="divide-y divide-[#f1f5f9]">
            @forelse($modulList as $m)
                <div class="p-5 hover:bg-[#f8fafc] transition flex flex-col md:flex-row md:items-start justify-between gap-4">
                    <div class="space-y-2 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            @if($m->isPublished())
                                <x-badge type="success">Dipublikasikan</x-badge>
                            @else
                                <x-badge type="warning">Terjadwal: {{ $m->published_at->translatedFormat('d M Y, H.i') }} WIB</x-badge>
                            @endif
                            <span class="text-[11px] text-[#64748b]">{{ $m->publishedAtDisplay()?->translatedFormat('d M Y, H.i') }} WIB</span>
                        </div>

                        <h3 class="text-sm font-extrabold text-[#172033]">{{ $m->judul }}</h3>
                        @if($m->deskripsi)
                            <p class="text-xs text-[#475569] leading-relaxed whitespace-pre-line">{{ $m->deskripsi }}</p>
                        @endif

                        @if($m->lampiran->isNotEmpty())
                            <div class="pt-1 flex flex-wrap gap-2">
                                @foreach($m->lampiran as $lamp)
                                    <a href="{{ route('asisten.modul.lampiran.download', $lamp) }}"
                                       class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-[#e2e8f0] bg-white hover:border-[#1d4ed8] text-xs font-semibold text-[#1d4ed8] transition">
                                        <span class="uppercase text-[10px] font-bold px-1.5 py-0.5 rounded bg-[#eff6ff]">{{ $lamp->extension() ?: 'FILE' }}</span>
                                        <span>{{ $lamp->file_name }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @elseif($m->file_path)
                            <div class="pt-1">
                                <a href="{{ route('asisten.modul.berkas', $m) }}" class="text-xs font-bold text-[#1d4ed8] hover:underline">
                                    Unduh Berkas: {{ $m->file_name ?? 'Modul' }}
                                </a>
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('asisten.modul.edit', $m) }}" class="px-3 py-1.5 rounded-lg border border-[#e2e8f0] text-[#1d4ed8] hover:bg-blue-50 font-bold text-xs">
                            Ubah
                        </a>
                        <form method="POST" action="{{ route('asisten.modul.destroy', $m) }}" onsubmit="return confirm('Hapus modul {{ addslashes($m->judul) }} beserta seluruh lampirannya?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 font-bold text-xs">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-10 text-center text-xs text-[#8994a6]">
                    Belum ada modul pada kelas ini. Klik <strong>+ Tambah Modul</strong> untuk membuat modul baru.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
