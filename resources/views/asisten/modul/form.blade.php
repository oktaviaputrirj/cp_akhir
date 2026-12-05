@extends('layouts.app', [
    'role' => 'asisten',
    'title' => $modul ? 'Ubah Modul Praktikum' : 'Tambah Modul Praktikum',
    'active' => 'asisten.modul'
])

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ route('asisten.modul', $kelas ? ['kelas' => $kelas->id] : []) }}"
           class="inline-flex items-center gap-2 text-xs font-bold text-[#1d4ed8] hover:underline mb-3">
            &larr; Kembali ke Modul Praktikum
        </a>
        <h1 class="text-2xl font-extrabold text-[#172033] tracking-tight">
            {{ $modul ? 'Ubah Modul Praktikum' : 'Tambah Modul Praktikum' }}
        </h1>
        <p class="text-xs sm:text-sm text-[#758197] mt-1">Isi judul, deskripsi, unggah satu atau beberapa lampiran, dan tentukan jadwal publikasi.</p>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            @foreach($errors->all() as $err)
                <div>• {{ $err }}</div>
            @endforeach
        </div>
    @endif

    @php
        $initialPublikasi = old('publikasi', ($modul && $modul->published_at) ? 'terjadwal' : 'langsung');
    @endphp

    <form method="POST"
          action="{{ $modul ? route('asisten.modul.update', $modul) : route('asisten.modul.store') }}"
          enctype="multipart/form-data"
          class="bg-white rounded-3xl border border-[#e2e8f0] p-6 sm:p-8 shadow-sm space-y-5"
          x-data="{
              publikasi: '{{ $initialPublikasi }}',
              selectedFiles: []
          }">
        @csrf
        @if($modul) @method('PUT') @endif

        <div>
            <label class="block text-xs font-bold text-[#303b50] mb-1.5">Kelas Praktikum <span class="text-rose-500">*</span></label>
            <select name="kelas_id" required class="w-full py-2.5 px-3.5 text-xs font-bold text-[#172033] rounded-xl border border-[#dce2ea] bg-white focus:outline-none focus:border-[#1d4ed8]">
                @foreach($daftar as $k)
                    <option value="{{ $k->id }}" @selected((int) old('kelas_id', $modul?->kelas_id ?? $kelas?->id) === $k->id)>{{ $k->label() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-bold text-[#303b50] mb-1.5">Judul Modul <span class="text-rose-500">*</span></label>
            <input type="text" name="judul" required value="{{ old('judul', $modul?->judul) }}" placeholder="Contoh: Pengenalan Entity Relationship Diagram"
                   class="w-full py-2.5 px-3.5 text-xs font-medium text-[#172033] rounded-xl border border-[#dce2ea] focus:outline-none focus:border-[#1d4ed8]">
        </div>

        <div>
            <label class="block text-xs font-bold text-[#303b50] mb-1.5">Deskripsi Materi (Opsional)</label>
            <textarea name="deskripsi" rows="4" placeholder="Penjelasan singkat materi, tujuan praktikum, atau instruksi belajar..."
                      class="w-full p-3.5 text-xs font-medium text-[#172033] rounded-xl border border-[#dce2ea] focus:outline-none focus:border-[#1d4ed8]">{{ old('deskripsi', $modul?->deskripsi) }}</textarea>
        </div>

        <!-- Multi-file Upload -->
        <div class="space-y-2">
            <label class="block text-xs font-bold text-[#303b50]">Lampiran Modul (Bisa Pilih Beberapa File Sekaligus)</label>
            <input type="file" name="files[]" multiple
                   accept=".pdf,.png,.jpg,.jpeg,.gif,.webp,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.zip,.rar"
                   @change="selectedFiles = Array.from($event.target.files).map(f => ({ name: f.name, size: Math.max(1, Math.round(f.size / 1024)) + ' KB' }))"
                   class="w-full py-2.5 px-3 text-xs text-[#475569] rounded-xl border border-dashed border-[#cbd5e1] bg-[#f8fafc] hover:border-[#1d4ed8] cursor-pointer">
            <p class="text-[11px] text-[#758197]">Mendukung PDF, gambar (PNG/JPG/WEBP), dokumen Office, TXT, atau arsip ZIP/RAR (maks. 20 MB per file).</p>

            <template x-if="selectedFiles.length > 0">
                <div class="p-3 rounded-xl bg-[#eff6ff] border border-[#bfdbfe] space-y-1">
                    <div class="text-[11px] font-bold text-[#1e40af]">File yang akan diunggah (<span x-text="selectedFiles.length"></span>):</div>
                    <template x-for="(f, i) in selectedFiles" :key="i">
                        <div class="text-xs text-[#1e3a8a] flex items-center justify-between">
                            <span x-text="f.name" class="truncate"></span>
                            <span x-text="f.size" class="text-[11px] text-[#3b82f6] shrink-0 ml-2"></span>
                        </div>
                    </template>
                </div>
            </template>

            @if($modul && $modul->lampiran->isNotEmpty())
                <div class="p-3.5 rounded-xl bg-[#f8fafc] border border-[#e2e8f0] space-y-2">
                    <div class="text-[11px] font-bold text-[#303b50]">Lampiran Saat Ini (centang untuk menghapus):</div>
                    @foreach($modul->lampiran as $lamp)
                        <label class="flex items-center justify-between gap-2 p-2 rounded-lg bg-white border border-[#e2e8f0] text-xs cursor-pointer">
                            <span class="flex items-center gap-2 min-w-0">
                                <input type="checkbox" name="hapus_lampiran[]" value="{{ $lamp->id }}" class="rounded border-[#cbd5e1] text-rose-600">
                                <span class="font-semibold text-[#172033] truncate">{{ $lamp->file_name }}</span>
                            </span>
                            <span class="text-[11px] text-rose-600 font-semibold shrink-0">Hapus</span>
                        </label>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Jadwal Publikasi -->
        <div class="p-4 rounded-2xl bg-[#f8fafc] border border-[#e2e8f0] space-y-3">
            <label class="block text-xs font-bold text-[#303b50]">Pengaturan Publikasi</label>
            <div class="flex flex-wrap items-center gap-4 text-xs">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="publikasi" value="langsung" x-model="publikasi" class="text-[#1d4ed8]">
                    <span class="font-semibold text-[#172033]">Publikasikan Langsung</span>
                </label>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="publikasi" value="terjadwal" x-model="publikasi" class="text-[#1d4ed8]">
                    <span class="font-semibold text-[#172033]">Jadwalkan Publikasi</span>
                </label>
            </div>
            <div x-show="publikasi === 'terjadwal'" x-cloak>
                <input type="datetime-local" name="published_at"
                       value="{{ old('published_at', $modul?->published_at?->format('Y-m-d\TH:i')) }}"
                       class="w-full sm:w-72 py-2 px-3 text-xs font-semibold text-[#172033] rounded-xl border border-[#dce2ea] bg-white focus:outline-none focus:border-[#1d4ed8]">
            </div>
        </div>

        <div class="pt-4 border-t border-[#f1f5f9] flex items-center justify-end gap-2">
            <a href="{{ route('asisten.modul', $kelas ? ['kelas' => $kelas->id] : []) }}" class="px-4 py-2 rounded-xl border border-[#e2e8f0] text-xs font-bold text-[#64748b] hover:bg-[#f8fafc]">
                Batal
            </a>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-xs font-bold transition shadow-sm">
                {{ $modul ? 'Simpan Perubahan' : 'Simpan Modul' }}
            </button>
        </div>
    </form>
</div>
@endsection
