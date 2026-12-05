@extends('layouts.app', [
    'role' => 'mahasiswa',
    'title' => 'Modul Praktikum',
    'active' => 'mahasiswa.modul'
])

@section('content')
<div class="max-w-4xl mx-auto space-y-6"
     x-data="{
         previewOpen: false,
         previewTitle: '',
         previewUrl: '',
         previewDownloadUrl: '',
         previewType: 'pdf',
         openPreview(title, url, downloadUrl, type) {
             this.previewTitle = title;
             this.previewUrl = url;
             this.previewDownloadUrl = downloadUrl;
             this.previewType = type;
             this.previewOpen = true;
         },
         closePreview() {
             this.previewOpen = false;
             this.previewUrl = '';
         }
     }"
     @keydown.escape.window="closePreview()">

    <!-- Classroom-style Header Banner -->
    <div class="rounded-3xl bg-gradient-to-br from-[#12358d] via-[#1d4ed8] to-[#2563eb] text-white p-6 sm:p-8 shadow-md relative overflow-hidden">
        <div class="absolute -right-12 -bottom-12 w-56 h-56 rounded-full bg-white/10 pointer-events-none"></div>
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="inline-block text-[10px] font-extrabold tracking-[1.8px] text-[#bfcef8] uppercase mb-1">MATERI PRAKTIKUM</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                    {{ $kelas ? $kelas->label() : 'Modul Praktikum' }}
                </h1>
                @if($kelas)
                    <p class="text-xs sm:text-sm text-[#dbe7ff] mt-1">
                        {{ $kelas->jadwalLabel() }} · {{ $kelas->ruangNama() }} · Asisten: {{ $kelas->asistenLabel() }}
                    </p>
                @endif
            </div>

            @if($daftar->isNotEmpty())
                <form method="GET" action="{{ route('mahasiswa.modul') }}" class="shrink-0">
                    <select name="kelas" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl bg-white/95 text-[#172033] text-xs font-bold shadow-sm focus:outline-none">
                        @foreach($daftar as $k)
                            <option value="{{ $k->id }}" @selected($kelas && $kelas->id === $k->id)>{{ $k->label() }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>
    </div>

    @if(! $kelas)
        <div class="bg-white rounded-2xl border border-[#e2e8f0] p-10 text-center text-xs text-[#8994a6] shadow-sm">
            Anda belum terdaftar pada kelas praktikum mana pun.
        </div>
    @else
        <!-- Classroom Stream Feed -->
        <div class="space-y-4">
            @forelse($modulList as $m)
                <div class="bg-white rounded-2xl border border-[#e2e8f0] shadow-sm overflow-hidden">
                    <!-- Card Header -->
                    <div class="p-5 flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-full bg-[#1d4ed8] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h2 class="text-base font-extrabold text-[#172033]">{{ $m->judul }}</h2>
                            <div class="text-[11px] text-[#64748b] mt-0.5">
                                {{ $m->creator?->name ?? $kelas->asistenLabel() }} · Dipublikasikan {{ $m->publishedAtDisplay()?->translatedFormat('d M Y, H.i') }} WIB
                            </div>

                            @if($m->deskripsi)
                                <p class="text-xs text-[#334155] mt-3 leading-relaxed whitespace-pre-line">{{ $m->deskripsi }}</p>
                            @endif

                            <!-- Attachments Grid (Google Classroom style) -->
                            @if($m->lampiran->isNotEmpty())
                                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @foreach($m->lampiran as $lamp)
                                        @php
                                            $pType = $lamp->previewType();
                                            $previewUrl = route('mahasiswa.modul.lampiran.preview', $lamp);
                                            $downloadUrl = route('mahasiswa.modul.lampiran.download', $lamp);
                                        @endphp
                                        <div class="rounded-xl border border-[#e2e8f0] bg-[#f8fafc] hover:border-[#cbd5e1] transition p-3 flex items-center justify-between gap-3">
                                            <div class="flex items-center gap-3 min-w-0">
                                                <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 font-extrabold text-[10px] uppercase
                                                    {{ $pType === 'pdf' ? 'bg-rose-100 text-rose-700' : ($pType === 'image' ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-blue-700') }}">
                                                    {{ $lamp->extension() ?: 'FILE' }}
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="text-xs font-bold text-[#172033] truncate" title="{{ $lamp->file_name }}">{{ $lamp->file_name }}</div>
                                                    <div class="text-[11px] text-[#64748b]">{{ $lamp->sizeLabel() }}</div>
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-1.5 shrink-0">
                                                @if($lamp->isPreviewable())
                                                    <button type="button"
                                                            @click="openPreview({{ json_encode($lamp->file_name) }}, {{ json_encode($previewUrl) }}, {{ json_encode($downloadUrl) }}, '{{ $pType }}')"
                                                            class="px-2.5 py-1.5 rounded-lg border border-[#dce2ea] bg-white hover:bg-[#eff6ff] hover:border-[#1d4ed8] text-[#1d4ed8] text-[11px] font-bold transition">
                                                        Lihat
                                                    </button>
                                                @endif
                                                <a href="{{ $downloadUrl }}"
                                                   class="px-2.5 py-1.5 rounded-lg bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-[11px] font-bold transition">
                                                    Download
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif($m->file_path)
                                <div class="mt-4">
                                    <a href="{{ route('mahasiswa.modul.berkas', $m) }}"
                                       class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-xs font-bold transition">
                                        Download ({{ $m->file_name ?? 'Berkas Modul' }})
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-[#e2e8f0] p-12 text-center text-xs text-[#8994a6] shadow-sm">
                    Belum ada modul yang dipublikasikan untuk {{ $kelas->label() }}.
                </div>
            @endforelse
        </div>
    @endif

    <!-- Inline Preview Modal (PDF & Gambar) -->
    <div x-show="previewOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/65 backdrop-blur-sm" style="display: none;">
        <div @click.outside="closePreview()" class="bg-white rounded-2xl shadow-2xl border border-[#e2e8f0] w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
            <div class="px-5 py-3.5 border-b border-[#f1f5f9] flex items-center justify-between gap-3">
                <h3 class="text-sm font-bold text-[#172033] truncate" x-text="previewTitle"></h3>
                <div class="flex items-center gap-2 shrink-0">
                    <a :href="previewDownloadUrl" class="px-3 py-1.5 rounded-lg bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-xs font-bold transition">
                        Download
                    </a>
                    <button type="button" @click="closePreview()" class="px-3 py-1.5 rounded-lg border border-[#e2e8f0] text-xs font-bold text-[#475569] hover:bg-[#f8fafc]">
                        Tutup
                    </button>
                </div>
            </div>
            <div class="flex-1 bg-[#f8fafc] overflow-auto flex items-center justify-center p-3 min-h-[60vh]">
                <template x-if="previewType === 'pdf'">
                    <iframe :src="previewUrl" class="w-full h-[72vh] rounded-xl border border-[#e2e8f0] bg-white"></iframe>
                </template>
                <template x-if="previewType === 'image'">
                    <img :src="previewUrl" :alt="previewTitle" class="max-w-full max-h-[72vh] rounded-xl shadow-sm object-contain">
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
