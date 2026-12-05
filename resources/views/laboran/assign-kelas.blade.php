@extends('layouts.app', [
    'role' => 'laboran',
    'title' => 'Penugasan Praktikum Asisten',
    'active' => 'laboran.assign.kelas'
])

@section('content')
<div class="space-y-5">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="text-[10px] font-extrabold tracking-[1.8px] text-[#1d4ed8] uppercase block mb-1">MANAJEMEN ASISTEN</span>
            <h1 class="text-2xl font-extrabold text-[#172033] tracking-tight">Penugasan Praktikum Asisten</h1>
        </div>
        <a href="{{ route('laboran.praktikum.index') }}" class="px-4 py-2 rounded-xl border border-[#e2e8f0] bg-white hover:bg-[#f8fafc] text-[#172033] text-xs font-bold transition shadow-sm self-start sm:self-auto">
            Kelola Praktikum & Jadwal
        </a>
    </div>

    @if(session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            @foreach($errors->all() as $err)
                <div>• {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
        <!-- Form Penugasan -->
        <div class="bg-white rounded-2xl border border-[#e2e8f0] shadow-sm p-5 space-y-4">
            <div>
                <h2 class="text-sm font-bold text-[#172033]">Tugaskan Kelas</h2>
                <p class="text-[11px] text-[#758197] mt-0.5">Pilih asisten dan kelas yang akan ditugaskan.</p>
            </div>

            <form method="GET" action="{{ route('laboran.assign.kelas') }}">
                <select name="mata_praktikum" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-[#dce2ea] text-xs bg-[#f8fafc] focus:bg-white focus:outline-none focus:border-[#1d4ed8]">
                    <option value="">Semua Mata Praktikum</option>
                    @foreach($mataPraktikumList as $mp)
                        <option value="{{ $mp->id }}" @selected($mataPraktikumId === $mp->id)>{{ $mp->kode }} — {{ $mp->nama }}</option>
                    @endforeach
                </select>
            </form>

            <form method="POST" action="{{ route('laboran.assign.kelas.store') }}" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-[#172033] mb-1.5">Asisten Aktif</label>
                    @if($asistens->isEmpty())
                        <div class="p-3 rounded-xl bg-[#f8fafc] border border-[#e2e8f0] text-xs text-[#758197]">
                            Belum ada asisten aktif.
                        </div>
                    @else
                        @php $oldAsistenIds = array_map('intval', (array) old('asisten_ids', [])); @endphp
                        <div x-data="{
                                open: false,
                                selected: {{ json_encode($oldAsistenIds) }},
                                names: {{ json_encode($asistens->pluck('name', 'id')) }},
                                toggle(id) {
                                    if (this.selected.includes(id)) {
                                        this.selected = this.selected.filter(i => i !== id);
                                    } else {
                                        this.selected.push(id);
                                    }
                                },
                                label() {
                                    if (this.selected.length === 0) return '-- Pilih Asisten --';
                                    if (this.selected.length === 1) return this.names[this.selected[0]] ?? '1 asisten dipilih';
                                    return this.selected.length + ' asisten dipilih';
                                }
                            }"
                            @click.outside="open = false"
                            class="relative">
                            <button type="button" @click="open = !open"
                                    class="w-full px-3 py-2.5 rounded-xl border border-[#dce2ea] text-xs bg-[#f8fafc] hover:bg-white focus:bg-white focus:outline-none focus:border-[#1d4ed8] flex items-center justify-between gap-2 text-left transition">
                                <span x-text="label()" :class="selected.length === 0 ? 'text-[#64748b]' : 'text-[#172033] font-semibold'" class="truncate"></span>
                                <svg class="w-4 h-4 text-[#64748b] shrink-0 transition-transform" :class="open ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="m6 9 6 6 6-6"/>
                                </svg>
                            </button>

                            <div x-show="open" x-cloak
                                 class="absolute z-20 mt-1.5 w-full max-h-52 overflow-y-auto rounded-xl border border-[#dce2ea] bg-white shadow-lg p-1.5 space-y-0.5">
                                @foreach($asistens as $asisten)
                                    <label class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg hover:bg-[#f8fafc] cursor-pointer transition text-xs">
                                        <span class="flex items-center gap-2 min-w-0">
                                            <input type="checkbox" name="asisten_ids[]" value="{{ $asisten->id }}"
                                                   :checked="selected.includes({{ $asisten->id }})"
                                                   @change="toggle({{ $asisten->id }})"
                                                   class="rounded border-[#cbd5e1] text-[#1d4ed8]">
                                            <span class="font-semibold text-[#172033] truncate">{{ $asisten->name }}</span>
                                        </span>
                                        <span class="text-[11px] text-[#64748b] shrink-0">{{ $asisten->kelasAsisten->count() }} kls</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#172033] mb-1.5">Kelas Praktikum</label>
                    @if($kelasTersedia->isEmpty())
                        <div class="p-3 rounded-xl bg-[#f8fafc] border border-[#e2e8f0] text-xs text-[#758197]">
                            Belum ada kelas praktikum tersedia.
                        </div>
                    @else
                        @php $oldKelasIds = array_map('intval', (array) old('kelas_ids', [])); @endphp
                        <div class="max-h-56 overflow-y-auto space-y-1.5 border border-[#e2e8f0] rounded-xl p-2 bg-[#f8fafc]">
                            @foreach($kelasTersedia as $k)
                                <label class="flex items-start gap-2.5 p-2 rounded-lg bg-white border border-[#e2e8f0] hover:border-[#1d4ed8] cursor-pointer transition">
                                    <input type="checkbox" name="kelas_ids[]" value="{{ $k->id }}"
                                           @checked(in_array($k->id, $oldKelasIds, true))
                                           class="mt-0.5 rounded border-[#cbd5e1] text-[#1d4ed8]">
                                    <div class="text-xs flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-[#172033] truncate">{{ $k->label() }}</span>
                                            @if($k->asistens->isNotEmpty())
                                                <span class="text-[10px] font-semibold text-[#1d4ed8] bg-[#eff6ff] px-1.5 py-0.5 rounded shrink-0">{{ $k->asistens->count() }} asisten</span>
                                            @else
                                                <span class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded shrink-0">Kosong</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-[#64748b] truncate">{{ $k->hariNama() }}, {{ $k->jamLabel() }} · {{ $k->ruangNama() }}</div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>

                <button type="submit" @disabled($asistens->isEmpty() || $kelasTersedia->isEmpty())
                        class="w-full px-4 py-2.5 rounded-xl bg-[#1d4ed8] hover:bg-[#1e40af] disabled:bg-[#94a3b8] text-white text-xs font-bold transition shadow-sm">
                    Tugaskan Kelas
                </button>
            </form>
        </div>

        <!-- Kanan: Daftar Beban Asisten & Kelola Penugasan Kelas -->
        <div class="lg:col-span-2 space-y-5">
            <!-- Beban Penugasan Asisten -->
            <div class="bg-white rounded-2xl border border-[#e2e8f0] shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-[#f1f5f9] flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-[#172033]">Daftar Asisten & Beban Penugasan</h2>
                    <span class="text-[11px] text-[#64748b]">{{ $asistens->count() }} asisten aktif</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-[#e2e8f0] bg-[#f8fafc] text-[11px] font-bold text-[#758197] uppercase tracking-wider">
                                <th class="py-2.5 px-4">Asisten</th>
                                <th class="py-2.5 px-4">Beban</th>
                                <th class="py-2.5 px-4">Kelas Diampu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#f1f5f9]">
                            @forelse($asistens as $a)
                                <tr class="hover:bg-[#f8fafc] transition align-top">
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-[#172033]">{{ $a->name }}</div>
                                        <div class="text-[11px] text-[#64748b]">{{ $a->identifier ?? $a->email }}</div>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        @if($a->kelasAsisten->isEmpty())
                                            <x-badge type="warning">Belum Ditugaskan</x-badge>
                                        @else
                                            <x-badge type="success">{{ $a->kelasAsisten->count() }} Kelas</x-badge>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4">
                                        @forelse($a->kelasAsisten as $ka)
                                            <div class="mb-1 last:mb-0">
                                                <span class="font-semibold text-[#172033]">{{ $ka->label() }}</span>
                                                <span class="text-[11px] text-[#64748b]">({{ $ka->hariNama() }}, {{ $ka->jamLabel() }})</span>
                                            </div>
                                        @empty
                                            <span class="text-[#94a3b8]">-</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-6 text-center text-[#8994a6]">Belum ada asisten aktif.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Kelola Penugasan per Kelas -->
            <div class="bg-white rounded-2xl border border-[#e2e8f0] shadow-sm">
                <div class="px-5 py-4 border-b border-[#f1f5f9] flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-[#172033]">Kelas yang Sudah Ditugaskan</h2>
                    <span class="text-[11px] text-[#64748b]">{{ $kelasDitugaskan->count() }} kelas</span>
                </div>
                <div class="overflow-x-auto lg:overflow-visible">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-[#e2e8f0] bg-[#f8fafc] text-[11px] font-bold text-[#758197] uppercase tracking-wider">
                                <th class="py-2.5 px-4">Kelas & Jadwal</th>
                                <th class="py-2.5 px-4">Asisten Pengampu</th>
                                <th class="py-2.5 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#f1f5f9]">
                            @forelse($kelasDitugaskan as $k)
                                @php $assignedIds = $k->asistens->pluck('id')->all(); @endphp
                                <tr class="hover:bg-[#f8fafc] transition align-top">
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-[#172033]">{{ $k->label() }}</div>
                                        <div class="text-[11px] text-[#64748b]">{{ $k->hariNama() }}, {{ $k->jamLabel() }} · {{ $k->ruangNama() }}</div>
                                    </td>
                                    <td class="py-3 px-4 space-y-2">
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($k->asistens as $assigned)
                                                <form method="POST" action="{{ route('laboran.assign.kelas.unassign', $k) }}"
                                                      onsubmit="return confirm('Batalkan penugasan {{ $assigned->name }} pada {{ $k->label() }}?')"
                                                      class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-[#eff6ff] border border-[#bfdbfe] text-[#1e40af] text-[11px] font-semibold">
                                                    @csrf
                                                    <input type="hidden" name="asisten_id" value="{{ $assigned->id }}">
                                                    <span>{{ $assigned->name }}</span>
                                                    <button type="submit" title="Batalkan asisten ini" class="text-rose-600 hover:text-rose-800 font-bold leading-none ml-0.5">&times;</button>
                                                </form>
                                            @endforeach
                                        </div>

                                        <form method="POST" action="{{ route('laboran.assign.kelas.update', $k) }}" class="flex items-center gap-1.5">
                                            @csrf @method('PUT')
                                            <div x-data="{
                                                    open: false,
                                                    selected: {{ json_encode(array_values(array_map('intval', $assignedIds))) }},
                                                    names: {{ json_encode($asistens->pluck('name', 'id')) }},
                                                    toggle(id) {
                                                        if (this.selected.includes(id)) {
                                                            this.selected = this.selected.filter(i => i !== id);
                                                        } else {
                                                            this.selected.push(id);
                                                        }
                                                    },
                                                    label() {
                                                        if (this.selected.length === 0) return 'Pilih asisten';
                                                        if (this.selected.length === 1) return this.names[this.selected[0]] ?? '1 asisten';
                                                        return this.selected.length + ' asisten';
                                                    }
                                                }"
                                                @click.outside="open = false"
                                                class="relative w-44">
                                                <button type="button" @click="open = !open"
                                                        class="w-full px-2.5 py-1 rounded-lg border border-[#dce2ea] text-[11px] bg-white hover:border-[#1d4ed8] flex items-center justify-between gap-1.5 text-left transition">
                                                    <span x-text="label()" class="truncate text-[#172033] font-medium"></span>
                                                    <svg class="w-3.5 h-3.5 text-[#64748b] shrink-0 transition-transform" :class="open ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="m6 9 6 6 6-6"/>
                                                    </svg>
                                                </button>

                                                <div x-show="open" x-cloak
                                                     class="absolute z-20 mt-1 w-56 max-h-44 overflow-y-auto rounded-xl border border-[#dce2ea] bg-white shadow-lg p-1.5 space-y-0.5">
                                                    @foreach($asistens as $a)
                                                        <label class="flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-[#f8fafc] cursor-pointer text-xs">
                                                            <input type="checkbox" name="asisten_ids[]" value="{{ $a->id }}"
                                                                   :checked="selected.includes({{ $a->id }})"
                                                                   @change="toggle({{ $a->id }})"
                                                                   class="rounded border-[#cbd5e1] text-[#1d4ed8]">
                                                            <span class="text-[#172033] truncate">{{ $a->name }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#1d4ed8] hover:bg-[#1e40af] text-white font-bold text-[11px] shrink-0">
                                                Simpan
                                            </button>
                                        </form>
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <form method="POST" action="{{ route('laboran.assign.kelas.unassign', $k) }}" onsubmit="return confirm('Batalkan seluruh penugasan {{ $k->label() }}?')">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 font-bold text-[11px]">
                                                Batalkan
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-6 text-center text-[#8994a6]">Belum ada kelas yang ditugaskan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
