@extends('layouts.app', [
    'role' => 'asisten',
    'title' => 'Sistem Informasi Laboratorium Praktikum',
    'active' => 'asisten.presensi'
])

@section('content')
<div class="space-y-6" x-data="{ modalTambah: false, modalEdit: false }">
    <!-- Page Header (Figma node 7:1017) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-extrabold tracking-[1.8px] text-[#1d4ed8] uppercase block mb-1">
                PENGELOLAAN AKADEMIK
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#172033] tracking-tight">
                Presensi Praktikan
            </h1>
            <p class="text-xs sm:text-sm text-[#758197] mt-1">
                Catat kehadiran praktikan secara manual atau bagikan kode check-in sesi berjalan.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="document.querySelectorAll('[data-status=hadir]').forEach(b => b.click())"
                    @disabled(! $pertemuan)
                    class="px-3.5 py-2 rounded-xl border border-[#e2e8f0] bg-white hover:bg-[#f8fafc] text-xs font-bold text-[#172033] shadow-sm transition disabled:opacity-40 disabled:cursor-not-allowed">
                Tandai Semua Hadir
            </button>
            <button type="submit" form="presensiForm"
                    @disabled(! $pertemuan)
                    class="px-4 py-2 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-xs font-bold transition shadow-sm flex items-center gap-2 disabled:opacity-40 disabled:cursor-not-allowed">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                    <polyline points="17 21 17 13 7 13 7 21"/>
                    <polyline points="7 3 7 8 15 8"/>
                </svg>
                <span>Simpan Presensi</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            @foreach($errors->all() as $err)
                <div>• {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <!-- Active Token & Session Control Box -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <!-- Token Check-in Generator -->
        <div class="md:col-span-1 p-5 rounded-2xl bg-gradient-to-br from-[#12358d] to-[#1d4ed8] text-white shadow-sm flex flex-col justify-between">
            <div>
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#bfcef8]">Kode Check-In Mahasiswa</span>
                <div class="flex items-center gap-3 mt-1">
                    <span id="tokenKode" class="text-3xl font-mono font-black tracking-widest text-[#facc15]">{{ $pertemuan?->tokenAktif() ? $pertemuan->token : '------' }}</span>
                    <button type="button" onclick="navigator.clipboard && navigator.clipboard.writeText(document.getElementById('tokenKode').textContent.trim())" @disabled(! $pertemuan?->tokenAktif()) class="p-1.5 rounded-lg bg-white/20 hover:bg-white/30 text-white transition text-xs font-bold disabled:opacity-40" title="Salin">
                        Salin
                    </button>
                </div>
                <p class="text-[11px] text-[#dbe7ff] mt-2">
                    @if($pertemuan?->tokenAktif())
                        Bagikan kode ini ke praktikan di {{ $kelas?->ruangNama() ?? $kelas?->ruang ?? 'lab' }}. Berlaku {{ max(1, (int) now()->diffInMinutes($pertemuan->token_expires_at, true)) }} menit lagi. Mahasiswa memasukkan kode ini pada menu Presensi mereka.
                    @elseif($pertemuan)
                        Belum ada kode aktif untuk Pertemuan {{ $pertemuan->nomor }}. Buat kode untuk membuka check-in mandiri praktikan.
                    @else
                        Belum ada sesi pertemuan aktif. Tambahkan sesi pertemuan terlebih dahulu.
                    @endif
                </p>
                @if($pertemuan && $pertemuan->tokenAktif())
                    <div class="mt-2 text-[10px] font-bold text-[#facc15] flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>{{ $presensi->where('status', 'hadir')->whereNotNull('checkin_at')->count() }} dari {{ $mahasiswa->count() }} praktikan sudah check-in</span>
                    </div>
                @endif
            </div>
            <div class="mt-4 pt-3 border-t border-white/20 flex items-center justify-between text-xs text-[#bfcef8]">
                <span>Status Token:</span>
                @if($pertemuan?->tokenAktif())
                    <span class="text-emerald-300 font-bold flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>Aktif</span>
                @else
                    <span class="text-amber-300 font-bold flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-amber-400"></span>Tidak aktif</span>
                @endif
                @if($pertemuan)
                    <form method="POST" action="{{ route('asisten.presensi.token') }}" class="flex items-center gap-1.5">
                        @csrf
                        <input type="hidden" name="pertemuan_id" value="{{ $pertemuan->id }}">
                        @if($pertemuan->tokenAktif())
                            <button type="submit" name="tutup" value="1" class="px-2 py-1 rounded-lg bg-rose-500/30 hover:bg-rose-500/50 text-rose-200 font-bold text-[10px] transition" title="Tutup sesi check-in sekarang">Tutup</button>
                        @endif
                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-white/20 hover:bg-white/30 text-white font-bold text-[10px] transition">{{ $pertemuan->tokenAktif() ? 'Buat Ulang' : 'Buat Kode' }}</button>
                    </form>
                @endif
            </div>
        </div>

        <!-- Session & Class Selectors -->
        <div class="md:col-span-2 p-5 rounded-2xl bg-white border border-[#e2e8f0] shadow-sm flex flex-col justify-between">
            <div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-[#303b50] mb-1.5">Mata Praktikum & Kelas</label>
                        <select name="kelas" onchange="window.location.href = '{{ route('asisten.presensi') }}?kelas=' + this.value" class="w-full py-2 px-3 rounded-xl border border-[#dce2ea] text-xs font-bold text-[#172033] bg-white focus:outline-none focus:border-[#1d4ed8]">
                            @foreach($daftar as $k)
                                <option value="{{ $k->id }}" @selected($kelas && $kelas->id === $k->id)>{{ $k->label() }} ({{ $k->hariNama() }}, {{ $k->jamLabel() }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-bold text-[#303b50]">Sesi Pertemuan</label>
                            <div class="flex items-center gap-1.5">
                                @if($bisaTambahPertemuan)
                                    <button type="button" @click="modalTambah = true" class="text-[11px] font-bold text-[#1d4ed8] hover:text-[#1e40af] inline-flex items-center gap-1 hover:underline">
                                        <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                        <span>Tambah Sesi ({{ $pertemuanList->count() }}/{{ $maksPertemuan }})</span>
                                    </button>
                                @elseif($kelas)
                                    <span class="text-[11px] font-bold text-amber-600">Maks. {{ $maksPertemuan }}/{{ $maksPertemuan }} Pertemuan</span>
                                @endif
                                @if($pertemuan)
                                    <span class="text-[#cbd5e1]">|</span>
                                    <button type="button" @click="modalEdit = true" class="text-[11px] font-bold text-[#475569] hover:text-[#1d4ed8] inline-flex items-center gap-1 hover:underline" title="Kelola / Edit Sesi Ini">
                                        <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                        <span>Edit</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                        <select name="pertemuan" onchange="window.location.href = '{{ route('asisten.presensi') }}?kelas={{ $kelas?->id }}&pertemuan=' + this.value" class="w-full py-2 px-3 rounded-xl border border-[#dce2ea] text-xs font-bold text-[#172033] bg-white focus:outline-none focus:border-[#1d4ed8]">
                            @forelse($pertemuanList as $pt)
                                <option value="{{ $pt->id }}" @selected($pertemuan && $pertemuan->id === $pt->id)>
                                    Pertemuan {{ $pt->nomor }} ({{ $pt->tanggal ? $pt->tanggal->translatedFormat('d M Y') : '-' }}) - {{ \Illuminate\Support\Str::limit($pt->modulLabel(), 28) }}
                                </option>
                            @empty
                                <option value="">Belum ada sesi pertemuan (Klik Tambah Sesi)</option>
                            @endforelse
                        </select>
                    </div>
                </div>

                @if($pertemuan)
                    <div class="mt-2.5 flex flex-wrap items-center gap-2 text-[11px] text-[#64748b]">
                        <span class="font-semibold text-[#1e293b]">Keterangan:</span>
                        <span class="bg-[#f1f5f9] px-2 py-0.5 rounded-md font-medium text-[#334155]">
                            {{ $pertemuan->materi ?: 'Pertemuan '.$pertemuan->nomor }}
                        </span>
                        <span class="text-[#cbd5e1]">·</span>
                        <span>{{ $pertemuan->tanggal ? $pertemuan->tanggal->translatedFormat('l, d F Y') : '-' }}</span>
                        @if($pertemuan->tokenAktif())
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Check-in Terbuka</span>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Attendance Counter Stats -->
            <div class="mt-4 pt-3 border-t border-[#f1f5f9] flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="text-[#758197]">Total Mahasiswa: <strong class="text-[#172033]">{{ $mahasiswa->count() }}</strong></span>
                <div class="flex items-center gap-3">
                    <span class="text-emerald-600 font-bold">Hadir: {{ $hitung['hadir'] }}</span>
                    <span class="text-amber-600 font-bold">Izin: {{ $hitung['izin'] }}</span>
                    <span class="text-blue-600 font-bold">Sakit: {{ $hitung['sakit'] }}</span>
                    <span class="text-rose-600 font-bold">Alpha: {{ $hitung['alpha'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Sheet Table (Figma node 7:1040) -->
    <form id="presensiForm" method="POST" action="{{ route('asisten.presensi.simpan') }}">
    @csrf
    <input type="hidden" name="pertemuan_id" value="{{ $pertemuan?->id }}">
    <div class="bg-white rounded-2xl border border-[#e2e8f0] shadow-sm overflow-hidden">
        <div class="p-5 border-b border-[#f1f5f9] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-[#172033]">
                    Daftar Absensi Praktikan {{ $pertemuan ? '(Pertemuan '.$pertemuan->nomor.')' : '' }}
                </h3>
                @if($pertemuan)
                    <p class="text-xs text-[#64748b] mt-0.5">
                        {{ $pertemuan->modul ? 'Modul '.$pertemuan->modul->nomor.': '.$pertemuan->modul->judul : ($pertemuan->materi ?: 'Sesi Pertemuan '.$pertemuan->nomor) }} · {{ $pertemuan->tanggal ? $pertemuan->tanggal->translatedFormat('d F Y') : '' }}
                    </p>
                @endif
            </div>
            <span class="text-xs text-[#758197]">
                {{ $kelas?->ruangNama() ?? $kelas?->ruang ?? 'Ruang Lab' }} · Dosen: {{ $kelas?->dosen?->name ?? '-' }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#e2e8f0] bg-[#f8fafc] text-[11px] font-bold text-[#758197] uppercase tracking-wider">
                        <th class="py-3 px-4 w-12">No</th>
                        <th class="py-3 px-4">NIM</th>
                        <th class="py-3 px-4">Nama Praktikan</th>
                        <th class="py-3 px-4">Waktu Check-In</th>
                        <th class="py-3 px-4 text-center">Status Kehadiran</th>
                        <th class="py-3 px-4 text-right">Catatan Asisten</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1f5f9]">
                    @if(! $pertemuan)
                        <tr>
                            <td colspan="6" class="py-12 text-center text-xs text-[#8994a6]">
                                <div class="max-w-sm mx-auto space-y-2">
                                    <div class="w-10 h-10 mx-auto rounded-full bg-blue-50 text-[#1d4ed8] flex items-center justify-center">
                                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    </div>
                                    <p class="font-bold text-[#172033]">Belum Ada Sesi Pertemuan</p>
                                    <p>Kelas ini belum memiliki sesi pertemuan praktikum. Klik tombol di bawah untuk menambahkan sesi pertama.</p>
                                    <div class="pt-2">
                                        <button type="button" @click="modalTambah = true" class="px-4 py-2 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white font-bold text-xs shadow-sm transition inline-flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                            <span>Tambah Sesi Pertemuan</span>
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @else
                        @forelse($mahasiswa as $m)
                            @php $pr = $presensi->get($m->id); @endphp
                            <tr class="hover:bg-[#f8fafc] transition" x-data="{ s: '{{ $pr?->status ?? 'alpha' }}' }">
                                <td class="py-3 px-4 text-[#758197] font-medium">{{ $loop->iteration }}</td>
                                <td class="py-3 px-4 font-mono font-bold text-[#1d4ed8]">{{ $m->identifier }}</td>
                                <td class="py-3 px-4 font-bold text-[#172033]">{{ $m->name }}</td>
                                <td class="py-3 px-4 text-[#64748b]">{{ $pr?->checkin_at ? $pr->checkin_at->format('H.i').' WIB' : '-' }}</td>
                                <td class="py-3 px-4 text-center">
                                    <input type="hidden" name="status[{{ $m->id }}]" :value="s">
                                    <div class="inline-flex items-center gap-1.5 p-1 rounded-xl bg-[#f8fafc] border border-[#e2e8f0]">
                                        @foreach(['hadir' => ['Hadir', 'bg-[#059669]'], 'izin' => ['Izin', 'bg-[#d97706]'], 'sakit' => ['Sakit', 'bg-[#3b82f6]'], 'alpha' => ['Alpha', 'bg-[#e11d48]']] as $kode => [$label, $warna])
                                            <button type="button" data-status="{{ $kode }}" @click="s = '{{ $kode }}'" :class="s === '{{ $kode }}' ? '{{ $warna }} text-white shadow-sm' : 'text-[#64748b] hover:bg-[#e2e8f0]'" class="px-2 py-0.5 rounded-lg text-[10px] font-bold">{{ $label }}</button>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-right text-[#758197]">
                                    <input type="text" name="catatan[{{ $m->id }}]" value="{{ $pr?->catatan }}" maxlength="255" placeholder="Tambah catatan..."
                                           class="px-2 py-1 text-xs border border-transparent hover:border-[#e2e8f0] focus:border-[#1d4ed8] rounded-lg focus:outline-none bg-transparent text-right w-40" />
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-xs text-[#8994a6]">Belum ada praktikan di kelas ini.</td></tr>
                        @endforelse
                    @endif
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-[#f1f5f9] flex items-center justify-between text-xs text-[#758197]">
            <span>Menampilkan {{ $mahasiswa->count() }} praktikan {{ $kelas?->label() }}</span>
            <button type="submit"
                    @disabled(! $pertemuan)
                    class="px-4 py-2 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white font-bold transition shadow-sm disabled:opacity-40 disabled:cursor-not-allowed">
                Simpan & Rekap Presensi
            </button>
        </div>
    </div>
</form>

    <!-- Modal Tambah Sesi Pertemuan -->
    <div x-show="modalTambah" x-cloak class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity" @click="modalTambah = false"></div>
        <div class="min-h-full flex items-center justify-center p-4">
            <div class="relative bg-white rounded-3xl border border-[#e2e8f0] shadow-2xl max-w-lg w-full p-6 sm:p-8 space-y-6">
                <div class="flex items-center justify-between pb-3 border-b border-[#f1f5f9]">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-blue-50 text-[#1d4ed8] flex items-center justify-center">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-[#172033]">Tambah Sesi Pertemuan Baru</h3>
                            <p class="text-xs text-[#758197]">{{ $kelas?->label() }}</p>
                        </div>
                    </div>
                    <button type="button" @click="modalTambah = false" class="p-1 rounded-lg hover:bg-[#f1f5f9] text-[#94a3b8] hover:text-[#172033]">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('asisten.pertemuan.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="kelas_id" value="{{ $kelas?->id }}">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-[#303b50] mb-1.5">Pertemuan Ke- <span class="text-[11px] font-normal text-[#64748b]">(Otomatis, Maks. {{ $maksPertemuan }})</span></label>
                            <input type="number" value="{{ $nomorBerikutnya }}" readonly
                                   class="w-full py-2.5 px-3.5 text-xs font-bold text-[#64748b] bg-[#f8fafc] rounded-xl border border-[#dce2ea] cursor-not-allowed">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#303b50] mb-1.5">Tanggal Pelaksanaan <span class="text-rose-500">*</span></label>
                            <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required
                                   class="w-full py-2.5 px-3.5 text-xs font-bold text-[#172033] rounded-xl border border-[#dce2ea] focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#303b50] mb-1.5">Keterangan / Catatan Pertemuan (Opsional)</label>
                        <input type="text" name="materi" value="{{ old('materi') }}" placeholder="Contoh: Praktikum Sesi 1 / Pengenalan Lab"
                               class="w-full py-2.5 px-3.5 text-xs font-medium text-[#172033] rounded-xl border border-[#dce2ea] placeholder-[#9aa3b2] focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10">
                    </div>

                    <div class="pt-3 border-t border-[#f1f5f9] flex items-center justify-end gap-2.5">
                        <button type="button" @click="modalTambah = false" class="px-4 py-2.5 rounded-xl border border-[#e2e8f0] text-xs font-bold text-[#475569] hover:bg-[#f8fafc] transition">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-xs font-bold transition shadow-md shadow-blue-600/20">
                            Simpan Sesi Pertemuan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if($pertemuan)
    <!-- Modal Edit Sesi Pertemuan -->
    <div x-show="modalEdit" x-cloak class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity" @click="modalEdit = false"></div>
        <div class="min-h-full flex items-center justify-center p-4">
            <div class="relative bg-white rounded-3xl border border-[#e2e8f0] shadow-2xl max-w-lg w-full p-6 sm:p-8 space-y-6">
                <div class="flex items-center justify-between pb-3 border-b border-[#f1f5f9]">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-[#172033]">Kelola Sesi Pertemuan {{ $pertemuan->nomor }}</h3>
                            <p class="text-xs text-[#758197]">{{ $kelas?->label() }}</p>
                        </div>
                    </div>
                    <button type="button" @click="modalEdit = false" class="p-1 rounded-lg hover:bg-[#f1f5f9] text-[#94a3b8] hover:text-[#172033]">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('asisten.pertemuan.update', $pertemuan) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-[#303b50] mb-1.5">Pertemuan Ke- <span class="text-rose-500">*</span></label>
                            <input type="number" name="nomor" value="{{ old('nomor', $pertemuan->nomor) }}" min="1" max="{{ $maksPertemuan }}" required
                                   class="w-full py-2.5 px-3.5 text-xs font-bold text-[#172033] rounded-xl border border-[#dce2ea] focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#303b50] mb-1.5">Tanggal Pelaksanaan <span class="text-rose-500">*</span></label>
                            <input type="date" name="tanggal" value="{{ old('tanggal', $pertemuan->tanggal ? $pertemuan->tanggal->format('Y-m-d') : '') }}" required
                                   class="w-full py-2.5 px-3.5 text-xs font-bold text-[#172033] rounded-xl border border-[#dce2ea] focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#303b50] mb-1.5">Keterangan / Catatan Pertemuan (Opsional)</label>
                        <input type="text" name="materi" value="{{ old('materi', $pertemuan->materi) }}" placeholder="Contoh: Praktikum Sesi 1 / Pengenalan Lab"
                               class="w-full py-2.5 px-3.5 text-xs font-medium text-[#172033] rounded-xl border border-[#dce2ea] placeholder-[#9aa3b2] focus:outline-none focus:border-[#1d4ed8] focus:ring-2 focus:ring-[#1d4ed8]/10">
                    </div>

                    <div class="pt-3 border-t border-[#f1f5f9] flex items-center justify-between">
                        <button type="button" onclick="if(confirm('Hapus sesi Pertemuan {{ $pertemuan->nomor }}? Seluruh catatan presensi pada pertemuan ini akan ikut terhapus.')) { document.getElementById('formHapusPertemuan').submit(); }" class="px-3.5 py-2 rounded-xl text-xs font-bold text-rose-600 hover:bg-rose-50 transition flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                            <span>Hapus Sesi</span>
                        </button>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="modalEdit = false" class="px-4 py-2.5 rounded-xl border border-[#e2e8f0] text-xs font-bold text-[#475569] hover:bg-[#f8fafc] transition">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] text-white text-xs font-bold transition shadow-md shadow-blue-600/20">
                                Perbarui Sesi
                            </button>
                        </div>
                    </div>
                </form>

                <form id="formHapusPertemuan" method="POST" action="{{ route('asisten.pertemuan.destroy', $pertemuan) }}" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
