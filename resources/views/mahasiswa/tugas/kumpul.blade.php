@extends('layouts.app', [
    'role' => 'mahasiswa',
    'title' => 'Sistem Informasi Laboratorium Praktikum',
    'active' => 'mahasiswa.tugas'
])

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Breadcrumb / Back Navigation -->
    <div>
        <a href="{{ route('mahasiswa.tugas') }}"
           class="inline-flex items-center gap-2 text-xs font-bold text-[#1d4ed8] hover:underline mb-3">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="15 18 9 12 15 6"/>
            </svg>
            <span>Kembali ke Daftar Tugas</span>
        </a>
        <h1 class="text-2xl font-extrabold text-[#172033] tracking-tight">
            Pengumpulan Tugas Praktikum
        </h1>
        <p class="text-xs sm:text-sm text-[#758197] mt-1">
            Lengkapi berkas dan catatan tugas Anda sebelum batas waktu berakhir.
        </p>
    </div>

    <!-- Main Card (Figma node 35:965) -->
    <div class="bg-white rounded-3xl border border-[#e2e8f0] shadow-sm overflow-hidden p-6 sm:p-8">
        
        <!-- Task Info Banner -->
        <div class="p-5 rounded-2xl bg-[#eff6ff] border border-[#bfdbfe] mb-6">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-[#1d4ed8] uppercase tracking-wider">
                    {{ $tugas->kelas->label() }}
                </span>
                <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700">
                    Batas: {{ $tugas->deadline->translatedFormat('d M Y, H.i') }} WIB
                </span>
            </div>
            <h3 class="text-base font-extrabold text-[#172033]">
                {{ $tugas->judul }}
            </h3>
            <p class="text-xs text-[#475569] mt-1 leading-relaxed">
                {{ $tugas->deskripsi }} Format file {{ $tugas->formatLabel() }}.
                @if($tugas->lampiran_path) <a href="{{ route('mahasiswa.tugas.lampiran', $tugas) }}" class="font-bold text-[#1d4ed8] hover:underline">Unduh lampiran modul</a> @endif
            </p>
            <div class="mt-3 text-[11px] text-[#64748b] flex items-center gap-4">
                <span>Asisten Penilai: <strong>{{ $tugas->kelas->asistenLabel() }}</strong></span>
                <span>•</span>
                <span>Status: <strong class="{{ $pengumpulan ? 'text-emerald-600' : 'text-amber-600' }}">{{ $pengumpulan ? 'Sudah Mengumpulkan (dapat diganti sampai dinilai)' : 'Belum Mengumpulkan' }}</strong></span>
            </div>
        </div>

        <!-- Upload Form -->
        <form action="{{ route('mahasiswa.tugas.simpan', $tugas) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            
            <!-- File Dropzone Area -->
            <div>
                <label class="block text-xs font-bold text-[#303b50] mb-2">
                    Berkas Laporan / Tugas <span class="text-rose-500">*</span>
                </label>
                
                <div class="border-2 border-dashed border-[#cbd5e1] hover:border-[#1d4ed8] rounded-2xl p-8 text-center bg-[#f8fafc] hover:bg-[#f1f5f9] transition cursor-pointer relative group">
                    <input type="file" name="file" accept="{{ collect($tugas->allowed_formats)->flatMap(fn ($f) => $f === 'zip' ? ['.zip', '.rar'] : ['.'.$f])->implode(',') }}" class="absolute inset-0 opacity-0 cursor-pointer w-full h-full" required />
                    
                    <div class="w-14 h-14 rounded-2xl bg-[#eaf1ff] text-[#1d4ed8] flex items-center justify-center mx-auto mb-3 group-hover:scale-110 transition shadow-sm">
                        <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="17 8 12 3 7 8"/>
                            <line x1="12" y1="3" x2="12" y2="15"/>
                        </svg>
                    </div>

                    <div class="text-sm font-bold text-[#172033]">
                        Tarik & letakkan file di sini
                    </div>
                    <p class="text-xs text-[#758197] mt-1">
                        atau klik untuk memilih dari komputer Anda
                    </p>
                    <div class="mt-3 inline-block px-3 py-1 rounded-full bg-white border border-[#e2e8f0] text-[10px] font-semibold text-[#64748b]">
                        Format yang didukung: {{ $tugas->formatLabel() }}
                    </div>
                </div>
            </div>

            <!-- Tautan Repository / Demo (Opsional) -->
            <div>
                <label class="block text-xs font-bold text-[#303b50] mb-1.5">
                    Tautan Repository GitHub / GitLab (Opsional)
                </label>
                <div class="relative flex items-center rounded-xl border border-[#dce2ea] focus-within:border-[#1d4ed8] focus-within:ring-2 focus-within:ring-[#1d4ed8]/10 transition bg-white">
                    <div class="pl-3.5 text-[#9aa3b2]">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
                            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
                        </svg>
                    </div>
                    <input type="url" name="repo_link" value="{{ old('repo_link', $pengumpulan?->repo_link) }}" placeholder="https://github.com/username/project-praktikum"
                           class="w-full py-2.5 pl-3 pr-4 text-xs font-medium text-[#172033] placeholder-[#9aa3b2] focus:outline-none bg-transparent" />
                </div>
            </div>

            <!-- Catatan Pengumpulan -->
            <div>
                <label class="block text-xs font-bold text-[#303b50] mb-1.5">
                    Catatan untuk Asisten (Opsional)
                </label>
                <textarea name="notes" rows="3" placeholder="Tuliskan catatan tambahan mengenai tugas jika diperlukan..."
                          class="w-full p-3 text-xs font-medium text-[#172033] rounded-xl border border-[#dce2ea] placeholder-[#9aa3b2] focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 transition">{{ old('notes', $pengumpulan?->catatan) }}</textarea>
            </div>

            <!-- Pernyataan Kejujuran -->
            <div class="p-4 rounded-xl bg-slate-50 border border-[#e2e8f0] flex items-start gap-3">
                <input type="checkbox" id="plagiarism" name="pernyataan" value="1" required class="mt-0.5 rounded border-[#cbd5e1] text-[#1d4ed8] focus:ring-[#1d4ed8]/20">
                <label for="plagiarism" class="text-xs text-[#64748b] leading-relaxed cursor-pointer">
                    Saya menyatakan bahwa tugas ini adalah hasil karya saya sendiri dan tidak melakukan plagiarisme dari mahasiswa lain.
                </label>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-[#f1f5f9]">
                <a href="{{ route('mahasiswa.tugas') }}"
                   class="px-5 py-2.5 rounded-xl border border-[#e2e8f0] bg-white hover:bg-[#f8fafc] text-xs font-bold text-[#64748b] transition">
                    Batal
                </a>
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-xs font-bold transition shadow-md shadow-blue-600/20 flex items-center gap-2">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                    <span>Kumpulkan Tugas</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
