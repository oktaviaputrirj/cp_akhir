@props(['role' => 'mahasiswa', 'active' => ''])

@php
    $user = auth()->user();
    $rolesConfig = [
        'mahasiswa' => [
            'title' => 'Mahasiswa',
            'user_name' => $user->name ?? 'Mahasiswa',
            'user_code' => $user->identifier ?? 'MHS',
            'user_role_tag' => $user->roleTag() ?? 'Mahasiswa',
            'menu' => [
                ['name' => 'Beranda', 'route' => 'mahasiswa.beranda', 'icon' => 'home'],
                ['name' => 'Jadwal Praktikum', 'route' => 'mahasiswa.jadwal', 'icon' => 'calendar'],
                ['name' => 'Presensi', 'route' => 'mahasiswa.presensi', 'icon' => 'check-circle'],
                ['name' => 'Modul Praktikum', 'route' => 'mahasiswa.modul', 'icon' => 'book-open'],
                ['name' => 'Tugas Praktikum', 'route' => 'mahasiswa.tugas', 'icon' => 'file-text'],
                ['name' => 'Nilai Praktikum', 'route' => 'mahasiswa.nilai', 'icon' => 'award'],
                ['name' => 'Perkembangan Praktikum', 'route' => 'mahasiswa.perkembangan', 'icon' => 'bar-chart-2'],
                ['name' => 'Evaluasi & Feedback', 'route' => 'mahasiswa.evaluasi', 'icon' => 'message-square'],
                ['name' => 'Laporan Kendala Fasilitas', 'route' => 'mahasiswa.kendala', 'icon' => 'alert-triangle'],
            ],
        ],
        'asisten' => [
            'title' => 'Asisten Praktikum',
            'user_name' => $user->name ?? 'Asisten',
            'user_code' => $user->identifier ?? 'ASST',
            'user_role_tag' => $user->roleTag() ?? 'Asisten',
            'menu' => [
                ['name' => 'Dashboard', 'route' => 'asisten.dashboard', 'icon' => 'home'],
                ['name' => 'Kelola Data', 'route' => 'asisten.kelola-data', 'icon' => 'database'],
                ['name' => 'Presensi Praktikan', 'route' => 'asisten.presensi', 'icon' => 'check-circle'],
                ['name' => 'Modul Praktikum', 'route' => 'asisten.modul', 'icon' => 'book-open'],
                ['name' => 'Pengelolaan Tugas', 'route' => 'asisten.tugas', 'icon' => 'file-text'],
                ['name' => 'Penilaian Praktikan', 'route' => 'asisten.penilaian', 'icon' => 'award'],
                ['name' => 'Monitoring Perkembangan', 'route' => 'asisten.monitoring', 'icon' => 'bar-chart-2'],
                ['name' => 'Riwayat Kegiatan', 'route' => 'asisten.riwayat', 'icon' => 'clock'],
                ['name' => 'Rekap & Laporan', 'route' => 'asisten.rekap', 'icon' => 'printer'],
            ],
        ],
        'dosen' => [
            'title' => 'Dosen Pengampu',
            'user_name' => $user->name ?? 'Dosen',
            'user_code' => $user->identifier ?? 'DSN',
            'user_role_tag' => $user->roleTag() ?? 'Dosen Pengampu',
            'menu' => [
                ['name' => 'Dashboard', 'route' => 'dosen.dashboard', 'icon' => 'home'],
                ['name' => 'Monitoring Perkembangan', 'route' => 'dosen.monitoring', 'icon' => 'bar-chart-2'],
                ['name' => 'Evaluasi & Kepuasan', 'route' => 'dosen.evaluasi', 'icon' => 'message-square'],
                ['name' => 'Riwayat Kegiatan', 'route' => 'dosen.riwayat', 'icon' => 'clock'],
                ['name' => 'Rekap & Laporan', 'route' => 'dosen.rekap', 'icon' => 'printer'],
            ],
        ],
        'laboran' => [
            'title' => 'Pengelola Laboratorium',
            'user_name' => $user->name ?? 'Laboran',
            'user_code' => $user->identifier ?? 'LAB',
            'user_role_tag' => $user->roleTag() ?? 'Pengelola',
            'menu' => [
                ['name' => 'Dashboard', 'route' => 'laboran.dashboard', 'icon' => 'home'],
                ['name' => 'Pengelolaan Praktikum', 'route' => 'laboran.praktikum.index', 'icon' => 'calendar'],
                ['name' => 'Penugasan Asisten', 'route' => 'laboran.assign.kelas', 'icon' => 'check-circle'],
                ['name' => 'Pengajuan Asisten', 'route' => 'laboran.pengajuan-asisten', 'icon' => 'users'],
                ['name' => 'Laporan Kendala Fasilitas', 'route' => 'laboran.kendala', 'icon' => 'alert-triangle'],
                ['name' => 'Masukan Pengguna', 'route' => 'laboran.masukan', 'icon' => 'inbox'],
            ],
        ],
    ];


    $currentRole = $rolesConfig[$role] ?? $rolesConfig['mahasiswa'];
@endphp

<!-- Sidebar Shell (Figma node 22:461) -->
<aside :class="nav ? 'max-lg:translate-x-0' : 'max-lg:-translate-x-full'" class="max-lg:fixed max-lg:inset-y-0 max-lg:left-0 max-lg:h-screen max-lg:overflow-y-auto max-lg:transition-transform w-64 min-h-screen bg-gradient-to-b from-[#12378f] to-[#1749bf] text-white flex flex-col justify-between shrink-0 shadow-xl z-30">
    <div>
        <!-- Brand Header (Figma node 22:462) -->
        <div class="h-[72px] px-4 border-b border-white/10 flex items-center justify-between">
            <a href="{{ route('login') }}" class="flex items-center gap-3 group">
                <div class="w-[42px] h-[42px] bg-[#facc15] rounded-xl flex items-center justify-center shadow-md text-[#12378f] group-hover:scale-105 transition">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10 2v7.527a2 2 0 0 1-.211.896L4.72 20.55a1 1 0 0 0 .9 1.45h12.76a1 1 0 0 0 .9-1.45l-5.069-10.127A2 2 0 0 1 14 9.527V2"/>
                        <path d="M8.5 2h7"/>
                        <path d="M7 16h10"/>
                    </svg>
                </div>
                <div>
                    <div class="text-[14px] font-bold tracking-tight text-white leading-tight">SI Laboratorium</div>
                    <div class="text-[10px] text-[#bfcef8] leading-tight">Sistem Informasi · UTM</div>
                </div>
            </a>
        </div>

        <!-- Section Info (Figma node 22:480) -->
        <div class="px-5 pt-5 pb-2">
            <span class="block text-[9px] font-extrabold tracking-[1.4px] text-[#93b4ff] uppercase">
                RUANG KERJA
            </span>
            <div class="text-[12px] font-bold text-white mt-1">
                {{ $currentRole['title'] }}
            </div>
        </div>

        <!-- Nav Links (Figma node 22:488) -->
        <nav class="px-3 py-2 space-y-1">
            @foreach($currentRole['menu'] as $item)
                @php
                    $isItemActive = ($active === $item['route']) || request()->routeIs($item['route'].'*');
                @endphp
                <a href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-medium transition group relative {{ $isItemActive ? 'bg-white/15 text-white font-bold shadow-sm' : 'text-[#cbd9ff] hover:bg-white/10 hover:text-white' }}">
                    
                    <!-- Icon -->
                    <span class="w-5 h-5 flex items-center justify-center shrink-0 {{ $isItemActive ? 'text-[#facc15]' : 'text-[#cbd9ff] group-hover:text-white' }}">
                        @if($item['icon'] === 'home')
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                <polyline points="9 22 9 12 15 12 15 22"/>
                            </svg>
                        @elseif($item['icon'] === 'calendar')
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect width="18" height="18" x="3" y="4" rx="2" ry="2"/>
                                <line x1="16" x2="16" y1="2" y2="6"/>
                                <line x1="8" x2="8" y1="2" y2="6"/>
                                <line x1="3" x2="21" y1="10" y2="10"/>
                            </svg>
                        @elseif($item['icon'] === 'check-circle')
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                <polyline points="22 4 12 14.01 9 11.01"/>
                            </svg>
                        @elseif($item['icon'] === 'file-text')
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="16" x2="8" y1="13" y2="13"/>
                                <line x1="16" x2="8" y1="17" y2="17"/>
                                <line x1="10" x2="8" y1="9" y2="9"/>
                            </svg>
                        @elseif($item['icon'] === 'book-open')
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                            </svg>
                        @elseif($item['icon'] === 'award')
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="8" r="6"/>
                                <path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>
                            </svg>
                        @elseif($item['icon'] === 'bar-chart-2')
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" x2="18" y1="20" y2="10"/>
                                <line x1="12" x2="12" y1="20" y2="4"/>
                                <line x1="6" x2="6" y1="20" y2="14"/>
                            </svg>
                        @elseif($item['icon'] === 'message-square')
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            </svg>
                        @elseif($item['icon'] === 'alert-triangle')
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                                <line x1="12" x2="12" y1="9" y2="13"/>
                                <line x1="12" x2="12.01" y1="17" y2="17"/>
                            </svg>
                        @elseif($item['icon'] === 'database')
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <ellipse cx="12" cy="5" rx="9" ry="3"/>
                                <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>
                                <path d="M3 12c0 1.66 4 3 9 3s9-1.34 9-3"/>
                            </svg>
                        @elseif($item['icon'] === 'clock')
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <polyline points="12 6 12 12 16 14"/>
                            </svg>
                        @elseif($item['icon'] === 'printer')
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="6 9 6 2 18 2 18 9"/>
                                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                                <rect width="12" height="8" x="6" y="14"/>
                            </svg>
                        @elseif($item['icon'] === 'users')
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                        @else
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                            </svg>
                        @endif
                    </span>

                    <span class="truncate flex-1">{{ $item['name'] }}</span>

                    <!-- Yellow dot on active (Figma node 22:498) -->
                    @if($isItemActive)
                        <span class="w-1.5 h-1.5 rounded-full bg-[#facc15] shrink-0"></span>
                    @endif
                </a>
            @endforeach
        </nav>
    </div>

    <!-- Bottom Footer / Logout (Figma node 22:530) -->
    <div class="p-3 border-t border-white/10 space-y-1">
        <!-- Logout Form -->
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs text-[#cbd9ff] hover:bg-white/10 hover:text-white transition">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" x2="9" y1="12" y2="12"/>
            </svg>
            <span class="font-medium">Keluar</span>
        </button></form>

        <div class="px-3 pt-2 text-[10px] text-[#8eafff] flex items-center justify-between">
            <span>SI Lab v1.0 · UTM</span>
            <span class="w-2 h-2 rounded-full bg-emerald-400" title="Sistem Aktif"></span>
        </div>
    </div>
</aside>
