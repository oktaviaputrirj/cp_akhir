@extends('layouts.app', [
    'role' => 'asisten',
    'title' => 'Sistem Informasi Laboratorium Praktikum',
    'active' => 'asisten.kelola-data'
])

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Breadcrumb / Back Navigation -->
    <div>
        <a href="{{ route('asisten.kelola-data') }}"
           class="inline-flex items-center gap-2 text-xs font-bold text-[#1d4ed8] hover:underline mb-3">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="15 18 9 12 15 6"/>
            </svg>
            <span>Kembali ke Kelola Data</span>
        </a>
        <h1 class="text-2xl font-extrabold text-[#172033] tracking-tight">
            {{ $praktikan ? 'Edit Data Praktikan' : 'Tambahkan Mahasiswa ke Kelas' }}
        </h1>
        <p class="text-xs sm:text-sm text-[#758197] mt-1">
            {{ $praktikan
                ? 'Perbarui data praktikan pada kelas yang Anda ampu.'
                : 'Masukkan NIM mahasiswa yang sudah terdaftar untuk menghubungkannya ke kelas praktikum yang Anda ampu.' }}
        </p>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            @foreach($errors->all() as $err)
                <div>• {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <!-- Form Card (Figma node 44:492) -->
    <div class="bg-white rounded-3xl border border-[#e2e8f0] p-6 sm:p-8 shadow-sm">
        <form action="{{ $praktikan ? route('asisten.praktikan.update', $praktikan) : route('asisten.praktikan.simpan') }}" method="POST" class="space-y-6">
            @csrf
            @if($praktikan) @method('PUT') @endif

            @if(! $praktikan)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- NIM Field -->
                    <div>
                        <label class="block text-xs font-bold text-[#303b50] mb-1.5">
                            Nomor Induk Mahasiswa (NIM) <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="nim" value="{{ old('nim') }}" required autofocus placeholder="Contoh: 240441100109"
                               class="w-full py-2.5 px-3.5 text-xs font-mono font-bold text-[#172033] rounded-xl border border-[#dce2ea] placeholder-[#9aa3b2] focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 transition" />
                        <p class="text-[11px] text-[#758197] mt-1.5">Sistem akan mencari akun mahasiswa berdasarkan NIM. Mahasiswa harus registrasi terlebih dahulu.</p>
                    </div>

                    <!-- Kelas Praktikum -->
                    <div>
                        <label class="block text-xs font-bold text-[#303b50] mb-1.5">
                            Kelas Praktikum <span class="text-rose-500">*</span>
                        </label>
                        <select name="kelas" required class="w-full py-2.5 px-3.5 text-xs font-bold text-[#172033] rounded-xl border border-[#dce2ea] bg-white focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 transition">
                            @forelse($daftar as $k)
                                <option value="{{ $k->id }}" @selected((int) old('kelas', $kelasTerpilih) === $k->id)>{{ $k->label() }} ({{ $k->jadwalLabel() }})</option>
                            @empty
                                <option value="">Belum ada kelas yang ditugaskan</option>
                            @endforelse
                        </select>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- NIM Field -->
                    <div>
                        <label class="block text-xs font-bold text-[#303b50] mb-1.5">
                            Nomor Induk Mahasiswa (NIM) <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="nim" value="{{ old('nim', $praktikan->identifier) }}" readonly required
                               class="w-full py-2.5 px-3.5 text-xs font-mono font-bold text-[#172033] bg-[#f8fafc] rounded-xl border border-[#dce2ea]" />
                    </div>

                    <!-- Angkatan -->
                    <div>
                        <label class="block text-xs font-bold text-[#303b50] mb-1.5">
                            Angkatan
                        </label>
                        <select name="angkatan" class="w-full py-2.5 px-3.5 text-xs font-semibold text-[#172033] rounded-xl border border-[#dce2ea] bg-white focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 transition">
                            <option value="">-- Pilih Angkatan --</option>
                            @foreach(range(now()->year, now()->year - 4) as $th)
                                <option value="{{ $th }}" @selected((int) old('angkatan', $praktikan->angkatan) === $th)>Angkatan {{ $th }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Nama Lengkap -->
                <div>
                    <label class="block text-xs font-bold text-[#303b50] mb-1.5">
                        Nama Lengkap Mahasiswa <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name', $praktikan->name) }}" required placeholder="Masukkan nama lengkap praktikan..."
                           class="w-full py-2.5 px-3.5 text-xs font-medium text-[#172033] rounded-xl border border-[#dce2ea] placeholder-[#9aa3b2] focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 transition" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Kelas Praktikum -->
                    <div>
                        <label class="block text-xs font-bold text-[#303b50] mb-1.5">
                            Kelas Praktikum <span class="text-rose-500">*</span>
                        </label>
                        <select name="kelas" required class="w-full py-2.5 px-3.5 text-xs font-bold text-[#172033] rounded-xl border border-[#dce2ea] bg-white focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 transition">
                            @foreach($daftar as $k)
                                <option value="{{ $k->id }}" @selected((int) old('kelas', $kelasTerpilih) === $k->id)>{{ $k->label() }} ({{ $k->jadwalLabel() }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Nomor WhatsApp -->
                    <div>
                        <label class="block text-xs font-bold text-[#303b50] mb-1.5">
                            Nomor WhatsApp Aktif
                        </label>
                        <input type="tel" name="whatsapp" value="{{ old('whatsapp', $praktikan->phone) }}" placeholder="081234567890"
                               class="w-full py-2.5 px-3.5 text-xs font-medium text-[#172033] rounded-xl border border-[#dce2ea] placeholder-[#9aa3b2] focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 transition" />
                    </div>
                </div>

                <!-- Email Kampus -->
                <div>
                    <label class="block text-xs font-bold text-[#303b50] mb-1.5">
                        Email Mahasiswa <span class="text-rose-500">*</span>
                    </label>
                    <input type="email" name="email" value="{{ old('email', $praktikan->email) }}" required placeholder="nim@student.trunojoyo.ac.id"
                           class="w-full py-2.5 px-3.5 text-xs font-medium text-[#172033] rounded-xl border border-[#dce2ea] placeholder-[#9aa3b2] focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10 transition" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-[#172033]">Status Praktikan</label>
                        <select name="status" class="w-full px-3.5 py-2.5 text-xs font-medium text-[#172033] rounded-xl border border-[#dce2ea] focus:outline-none focus:border-[#1d4ed8]">
                            <option value="aktif" @selected(old('status', $praktikan->isAktif() ? 'aktif' : $praktikan->status) === 'aktif')>Aktif</option>
                            <option value="cuti" @selected(old('status', $praktikan->status) === 'cuti')>Cuti / Mengundurkan Diri</option>
                        </select>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-medium text-[#475569] pt-6">
                        <input type="checkbox" name="reset_password" value="1" class="rounded border-[#cbd5e1]"> Reset password menjadi NIM
                    </label>
                </div>
            @endif

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-[#f1f5f9]">
                <a href="{{ route('asisten.kelola-data') }}"
                   class="px-5 py-2.5 rounded-xl border border-[#e2e8f0] bg-white hover:bg-[#f8fafc] text-xs font-bold text-[#64748b] transition">
                    Batal
                </a>
                <button type="submit" @disabled(! $praktikan && $daftar->isEmpty())
                        class="px-6 py-2.5 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] disabled:bg-[#94a3b8] text-white text-xs font-bold transition shadow-md shadow-blue-600/20 flex items-center gap-2">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/>
                        <polyline points="7 3 7 8 15 8"/>
                    </svg>
                    <span>{{ $praktikan ? 'Simpan Perubahan' : 'Tambahkan ke Kelas' }}</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
