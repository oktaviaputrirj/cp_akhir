@extends('layouts.app', [
    'role' => 'mahasiswa',
    'title' => 'Sistem Informasi Laboratorium Praktikum',
    'active' => 'mahasiswa.evaluasi'
])

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Page Header (Figma node 36:557) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-extrabold tracking-[1.8px] text-[#1d4ed8] uppercase block mb-1">
                UMPAN BALIK
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#172033] tracking-tight">
                Evaluasi & Feedback Praktikum
            </h1>
            <p class="text-xs sm:text-sm text-[#758197] mt-1">
                Bantu kami meningkatkan kualitas praktikum dan pelayanan asisten laboratorium.
            </p>
        </div>
        <div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-[#eff6ff] text-[#1d4ed8] border border-[#bfdbfe]">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                100% Anonim & Terenkripsi
            </span>
        </div>
    </div>

    <!-- Anonymous Protection Notice -->
    <div class="p-4 rounded-2xl bg-[#eff6ff] border border-[#bfdbfe] flex items-start gap-3 text-xs text-[#1e40af]">
        <svg class="w-5 h-5 text-[#1d4ed8] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="16" x2="12" y2="12"/>
            <line x1="12" y1="8" x2="12.01" y2="8"/>
        </svg>
        <div>
            <strong class="font-bold">Privasi Terjaga:</strong> Identitas NIM dan nama mahasiswa sama sekali tidak akan ditampilkan pada laporan rekap evaluasi dosen maupun asisten. Anda dapat memberikan penilaian secara jujur dan objektif.
        </div>
    </div>

    <!-- Main Form Card -->
    <div class="bg-white rounded-3xl border border-[#e2e8f0] p-6 sm:p-8 shadow-sm">
        <form action="{{ route('mahasiswa.evaluasi.simpan') }}" method="POST" class="space-y-6">
            @csrf
            
            <!-- Kelas Praktikum Selector -->
            <div>
                <label class="block text-xs font-bold text-[#303b50] mb-2">
                    Pilih Kelas Praktikum yang Dievaluasi <span class="text-rose-500">*</span>
                </label>
                <select name="kelas" required class="w-full sm:w-80 px-4 py-2.5 rounded-xl border border-[#dce2ea] bg-white text-xs font-bold text-[#172033] focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 transition">
                    <option value="">Pilih kelas...</option>
                    @foreach($daftar as $k)
                        <option value="{{ $k->id }}" @selected(old('kelas') == $k->id) @disabled(in_array($k->id, $sudah))>{{ $k->label() }} ({{ $k->asistenLabel() }}){{ in_array($k->id, $sudah) ? ' — sudah dievaluasi' : '' }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Section 1: Pelaksanaan Praktikum -->
            <div class="pt-4 border-t border-[#f1f5f9] space-y-4">
                <h3 class="text-sm font-bold text-[#172033] flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-[#eaf1ff] text-[#1d4ed8] font-bold text-xs flex items-center justify-center">1</span>
                    <span>Pelaksanaan Praktikum & Materi Modul</span>
                </h3>

                <!-- Question 1 -->
                <div class="p-4 rounded-xl bg-[#f8fafc] border border-[#e2e8f0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="text-xs text-[#334155] font-semibold">
                        Kejelasan penyampaian materi dan instruksi modul praktikum:
                    </div>
                    <div class="flex items-center gap-2" x-data="{ rating: 4 }">
                        <input type="hidden" name="rating_materi" :value="rating">
                        <template x-for="i in 5">
                            <button type="button" @click="rating = i" class="text-xl focus:outline-none transition"
                                    :class="i <= rating ? 'text-[#facc15]' : 'text-slate-300'">
                                ★
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Question 2 -->
                <div class="p-4 rounded-xl bg-[#f8fafc] border border-[#e2e8f0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="text-xs text-[#334155] font-semibold">
                        Kecukupan waktu praktikum untuk menyelesaikan tugas modul:
                    </div>
                    <div class="flex items-center gap-2" x-data="{ rating: 5 }">
                        <input type="hidden" name="rating_waktu" :value="rating">
                        <template x-for="i in 5">
                            <button type="button" @click="rating = i" class="text-xl focus:outline-none transition"
                                    :class="i <= rating ? 'text-[#facc15]' : 'text-slate-300'">
                                ★
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Section 2: Pelayanan Asisten -->
            <div class="pt-4 border-t border-[#f1f5f9] space-y-4">
                <h3 class="text-sm font-bold text-[#172033] flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-[#eaf1ff] text-[#1d4ed8] font-bold text-xs flex items-center justify-center">2</span>
                    <span>Kinerja & Pendampingan Asisten Praktikum</span>
                </h3>

                <!-- Question 3 -->
                <div class="p-4 rounded-xl bg-[#f8fafc] border border-[#e2e8f0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="text-xs text-[#334155] font-semibold">
                        Kesigapan asisten dalam membantu kendala teknis saat sesi lab:
                    </div>
                    <div class="flex items-center gap-2" x-data="{ rating: 5 }">
                        <input type="hidden" name="rating_asisten" :value="rating">
                        <template x-for="i in 5">
                            <button type="button" @click="rating = i" class="text-xl focus:outline-none transition"
                                    :class="i <= rating ? 'text-[#facc15]' : 'text-slate-300'">
                                ★
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Question 4 -->
                <div class="p-4 rounded-xl bg-[#f8fafc] border border-[#e2e8f0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="text-xs text-[#334155] font-semibold">
                        Kecepatan dan keterbukaan dalam memberikan feedback nilai:
                    </div>
                    <div class="flex items-center gap-2" x-data="{ rating: 4 }">
                        <input type="hidden" name="rating_feedback" :value="rating">
                        <template x-for="i in 5">
                            <button type="button" @click="rating = i" class="text-xl focus:outline-none transition"
                                    :class="i <= rating ? 'text-[#facc15]' : 'text-slate-300'">
                                ★
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Section 3: Masukan & Saran Naratif -->
            <div class="pt-4 border-t border-[#f1f5f9] space-y-4">
                <div>
                    <label class="block text-xs font-bold text-[#303b50] mb-1.5">
                        Pengalaman Belajar Selama Praktikum
                    </label>
                    <textarea name="pengalaman" rows="3" placeholder="Ceritakan pengalaman Anda selama mengikuti praktikum semester ini..."
                              class="w-full p-3 text-xs font-medium text-[#172033] rounded-xl border border-[#dce2ea] placeholder-[#9aa3b2] focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 transition">{{ old('pengalaman') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#303b50] mb-1.5">
                        Saran Perbaikan untuk Semester Depan
                    </label>
                    <textarea name="saran" rows="3" placeholder="Tuliskan saran untuk perbaikan modul, asisten, atau fasilitas laboratorium..."
                              class="w-full p-3 text-xs font-medium text-[#172033] rounded-xl border border-[#dce2ea] placeholder-[#9aa3b2] focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 transition">{{ old('saran') }}</textarea>
                </div>
            </div>

            <!-- Action Submit -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-[#f1f5f9]">
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-xs font-bold transition shadow-md shadow-blue-600/20 flex items-center gap-2">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="22" y1="2" x2="11" y2="13"/>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                    </svg>
                    <span>Kirim Evaluasi & Feedback</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
