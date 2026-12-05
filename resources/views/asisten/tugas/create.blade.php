@extends('layouts.app', [
    'role' => 'asisten',
    'title' => 'Sistem Informasi Laboratorium Praktikum',
    'active' => 'asisten.tugas'
])

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Breadcrumb / Back Navigation -->
    <div>
        <a href="{{ route('asisten.tugas') }}"
           class="inline-flex items-center gap-2 text-xs font-bold text-[#1d4ed8] hover:underline mb-3">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="15 18 9 12 15 6"/>
            </svg>
            <span>Kembali ke Pengelolaan Tugas</span>
        </a>
        <h1 class="text-2xl font-extrabold text-[#172033] tracking-tight">
            Buat Tugas Praktikum Baru
        </h1>
        <p class="text-xs sm:text-sm text-[#758197] mt-1">
            Tentukan instruksi tugas, batas pengumpulan, dan berkas panduan modul untuk mahasiswa.
        </p>
    </div>

    <!-- Form Card (Figma node 44:986) -->
    <div class="bg-white rounded-3xl border border-[#e2e8f0] p-6 sm:p-8 shadow-sm">
        @if($errors->any())
            <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                @foreach($errors->all() as $err)
                    <div>• {{ $err }}</div>
                @endforeach
            </div>
        @endif
        <form action="{{ route('asisten.tugas.simpan') }}" method="POST" enctype="multipart/form-data" class="space-y-6"
              x-data="{ publikasi: '{{ old('publikasi', 'langsung') }}' }">
            @csrf
            
            <!-- Mata Kuliah & Kelas -->
            <div>
                <label class="block text-xs font-bold text-[#303b50] mb-1.5">
                    Mata Praktikum &amp; Kelas <span class="text-rose-500">*</span>
                </label>
                <select name="kelas" id="kelas-select" required class="w-full py-2.5 px-3.5 text-xs font-bold text-[#172033] rounded-xl border border-[#dce2ea] bg-white focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 transition">
                    @foreach($daftar as $k)
                        <option value="{{ $k->id }}" @selected((int) old('kelas', request('kelas')) === $k->id)>{{ $k->label() }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Judul Tugas -->
            <div>
                <label class="block text-xs font-bold text-[#303b50] mb-1.5">
                    Judul Penugasan <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="judul" value="{{ old('judul') }}" required placeholder="Contoh: Latihan Query Multi-Tabel dan Subquery Lanjutan"
                       class="w-full py-2.5 px-3.5 text-xs font-medium text-[#172033] rounded-xl border border-[#dce2ea] placeholder-[#9aa3b2] focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 transition" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Batas Pengumpulan -->
                <div>
                    <label class="block text-xs font-bold text-[#303b50] mb-1.5">
                        Tenggat Waktu Pengumpulan <span class="text-rose-500">*</span>
                    </label>
                    <input type="datetime-local" name="deadline" required value="{{ old('deadline', now()->addDays(7)->setTime(23, 59)->format('Y-m-d\TH:i')) }}"
                           class="w-full py-2.5 px-3.5 text-xs font-semibold text-[#172033] rounded-xl border border-[#dce2ea] bg-white focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 transition" />
                </div>

                <!-- Ukuran Maksimal File -->
                <div>
                    <label class="block text-xs font-bold text-[#303b50] mb-1.5">
                        Ukuran File Maksimal <span class="text-rose-500">*</span>
                    </label>
                    <select name="max_size" required class="w-full py-2.5 px-3.5 text-xs font-semibold text-[#172033] rounded-xl border border-[#dce2ea] bg-white focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 transition">
                        @foreach([5 => 'Maksimal 5 MB', 10 => 'Maksimal 10 MB (Standar)', 20 => 'Maksimal 20 MB'] as $mb => $lb)
                            <option value="{{ $mb }}" @selected((int) old('max_size', 10) === $mb)>{{ $lb }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Format File yang Diperbolehkan -->
            <div>
                <label class="block text-xs font-bold text-[#303b50] mb-2">
                    Format File Pengumpulan yang Diterima
                </label>
                <div class="flex flex-wrap items-center gap-4 text-xs text-[#475569]">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="format[]" value="pdf" @checked(in_array('pdf', old('format', ['pdf', 'sql', 'zip']))) class="rounded text-[#1d4ed8] focus:ring-[#1d4ed8]/20">
                        <span>Dokumen PDF (.pdf)</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="format[]" value="sql" @checked(in_array('sql', old('format', ['pdf', 'sql', 'zip']))) class="rounded text-[#1d4ed8] focus:ring-[#1d4ed8]/20">
                        <span>Script SQL (.sql)</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="format[]" value="zip" @checked(in_array('zip', old('format', ['pdf', 'sql', 'zip']))) class="rounded text-[#1d4ed8] focus:ring-[#1d4ed8]/20">
                        <span>Arsip ZIP / RAR (.zip, .rar)</span>
                    </label>
                </div>
            </div>

            <!-- Petunjuk & Deskripsi Soal -->
            <div>
                <label class="block text-xs font-bold text-[#303b50] mb-1.5">
                    Instruksi & Deskripsi Soal Tugas <span class="text-rose-500">*</span>
                </label>
                <textarea name="deskripsi" rows="4" required placeholder="Tuliskan petunjuk pengerjaan, skenario studi kasus, dan kriteria penilaian tugas untuk praktikan..."
                          class="w-full p-3.5 text-xs font-medium text-[#172033] rounded-xl border border-[#dce2ea] placeholder-[#9aa3b2] focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 transition">{{ old('deskripsi') }}</textarea>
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
                    <input type="datetime-local" name="published_at" value="{{ old('published_at') }}"
                           class="w-full sm:w-72 py-2 px-3 text-xs font-semibold text-[#172033] rounded-xl border border-[#dce2ea] bg-white focus:outline-none focus:border-[#1d4ed8]">
                </div>
            </div>

            <!-- Lampiran Berkas Modul -->
            <div>
                <label class="block text-xs font-bold text-[#303b50] mb-2">
                    Lampirkan Dokumen Modul / Petunjuk Soal (Opsional)
                </label>
                <div class="border-2 border-dashed border-[#cbd5e1] hover:border-[#1d4ed8] rounded-2xl p-6 text-center bg-[#f8fafc] hover:bg-[#f1f5f9] transition cursor-pointer relative group">
                    <input type="file" name="modul_file" accept=".pdf,.zip" class="absolute inset-0 opacity-0 cursor-pointer w-full h-full" />
                    
                    <div class="w-10 h-10 rounded-xl bg-[#eaf1ff] text-[#1d4ed8] flex items-center justify-center mx-auto mb-2 group-hover:scale-110 transition">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/>
                            <polyline points="14 2 14 8 20 8"/>
                        </svg>
                    </div>

                    <div class="text-xs font-bold text-[#172033]">
                        Unggah berkas modul soal praktikum
                    </div>
                    <p class="text-[11px] text-[#758197] mt-0.5">
                        PDF atau ZIP maks. 15 MB
                    </p>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-[#f1f5f9]">
                <a href="{{ route('asisten.tugas') }}"
                   class="px-5 py-2.5 rounded-xl border border-[#e2e8f0] bg-white hover:bg-[#f8fafc] text-xs font-bold text-[#64748b] transition">
                    Batal
                </a>
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-xs font-bold transition shadow-md shadow-blue-600/20 flex items-center gap-2">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                    <span>Terbitkan Tugas Praktikum</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
