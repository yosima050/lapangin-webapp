@extends('layouts.admin')

@section('title', 'Kelola Akun Pegawai & Kasir - Admin LapangIn')

@section('content')
@php
    $pegawaiFilterIndex = $pegawais->map(fn($p) => [
        'role' => $p->role,
        'haystack' => strtolower($p->nama . ' ' . $p->email),
    ])->values();
@endphp
<div class="w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 flex flex-col gap-6 sm:gap-8" x-data="{
    searchKasir: new URLSearchParams(window.location.search).get('q') || '',
    tabKasir: ['all', 'kasir'].includes(new URLSearchParams(window.location.search).get('role')) ? new URLSearchParams(window.location.search).get('role') : 'all',
    pegawaiRows: @js($pegawaiFilterIndex),
    syncUrl() {
        const url = new URL(window.location.href);
        if (this.tabKasir && this.tabKasir !== 'all') url.searchParams.set('role', this.tabKasir);
        else url.searchParams.delete('role');
        if (this.searchKasir.trim()) url.searchParams.set('q', this.searchKasir.trim());
        else url.searchParams.delete('q');
        window.history.replaceState({}, '', url);
    },
    get filteredCount() {
        const q = this.searchKasir.toLowerCase().trim();
        return this.pegawaiRows.filter(r =>
            (this.tabKasir === 'all' || (this.tabKasir === 'kasir' && r.role === 'kasir'))
            && (!q || r.haystack.includes(q))
        ).length;
    }
}">
    <!-- Flash Notifications -->
    @if (session('success'))
        <div class="p-4 rounded-2xl bg-[#acf847]/30 border border-[#acf847] flex items-center justify-between shadow-xs" role="status">
            <div class="flex items-center gap-3">
                <x-lucide-circle-check class="w-6 h-6 text-[#416900] shrink-0" />
                <span class="text-xs font-bold text-[#102000]">{{ session('success') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" aria-label="Tutup notifikasi" class="text-[#416900] hover:text-[#102000] cursor-pointer">
                <x-lucide-x class="w-4 h-4 shrink-0" />
            </button>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 rounded-2xl bg-[#ffdad6] border border-[#ffb4ab] flex items-center justify-between shadow-xs" role="alert">
            <div class="flex items-center gap-3">
                <x-lucide-circle-alert class="w-5 h-5 text-[#ba1a1a] shrink-0" />
                <span class="text-xs font-bold text-[#ba1a1a]">{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" aria-label="Tutup peringatan" class="text-[#ba1a1a] hover:text-rose-900 cursor-pointer">
                <x-lucide-x class="w-4 h-4 shrink-0" />
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-[#ffdad6] border border-[#ffb4ab] flex flex-col gap-1 shadow-xs">
            @foreach ($errors->all() as $err)
                <div class="flex items-center gap-2 text-xs font-bold text-[#ba1a1a]">
                    <x-lucide-circle-alert class="w-4 h-4 shrink-0" />
                    <span>{{ $err }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Header Strip -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="text-[11px] font-extrabold uppercase tracking-widest text-[#102000] bg-[#acf847] px-2.5 py-0.5 rounded-full">
                    OTORITAS VENUE ADMIN
                </span>
            </div>
            <h1 class="text-2xl lg:text-3xl font-headline font-extrabold text-[#0b1c30] tracking-tight">
                Kelola Akun Pegawai &amp; Kasir
            </h1>
            <p class="text-sm text-[#474651] mt-1">
                Kelola otorisasi akun kasir POS operasional, pengaturan shift meja kasir, dan kredensial staf venue.
            </p>
        </div>

        <button type="button" @click="document.getElementById('form-tambah-kasir').scrollIntoView({ behavior: 'smooth' })"
                class="flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#1a146b] hover:bg-[#312e81] text-white font-headline font-bold text-xs shadow-md transition-all shrink-0 cursor-pointer">
            <x-lucide-circle-plus class="w-4 h-4 text-[#acf847] shrink-0" />
            <span>Tambah Pegawai Baru</span>
        </button>
    </div>

    <!-- 3 Metric Cards Strip (Real from Database) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex items-center justify-between">
            <div class="flex items-center gap-3.5">
                <x-lucide-badge-check class="w-7 h-7 text-[#1a146b] shrink-0" />
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#474651]">TOTAL AKUN PEGAWAI</span>
                    <p class="text-xl font-headline font-extrabold text-[#0b1c30] mt-0.5">{{ $pegawais->count() }} Staf Terdaftar</p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-[#eff4ff] text-[#1a146b]">
                Role Pegawai
            </span>
        </div>

        @php
            $kasirAktifCount = $pegawais->where('role', 'kasir')->where('is_active', true)->count();
        @endphp
        <div class="p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex items-center justify-between gap-3">
            <div class="flex items-center gap-3.5 min-w-0">
                <x-lucide-calculator class="w-7 h-7 text-[#416900] shrink-0" />
                <div class="min-w-0">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#474651]">AKUN KASIR POS</span>
                    <p class="text-xl font-headline font-extrabold text-[#0b1c30] mt-0.5 truncate">{{ $totalKasir }} Akun Kasir</p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-bold shrink-0 {{ $kasirAktifCount > 0 ? 'bg-[#acf847] text-[#102000]' : 'bg-gray-100 text-gray-600' }}">
                {{ $kasirAktifCount }} Aktif
            </span>
        </div>

        <div class="p-5 rounded-2xl bg-white shadow-sm border border-[#e5eeff] flex items-center justify-between">
            <div class="flex items-center gap-3.5">
                <x-lucide-shield-check class="w-7 h-7 text-[#1a146b] shrink-0" />
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#474651]">ADMINISTRATOR SISTEM</span>
                    <p class="text-xl font-headline font-extrabold text-[#0b1c30] mt-0.5">{{ $totalAdmin }} Admin Utama</p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-[#e2dfff] text-[#100563]">
                Full Access
            </span>
        </div>
    </div>

    <!-- Section 1: Daftar Akun Pegawai & Kasir POS (Real Database Loop) -->
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-[#e5eeff] flex flex-col gap-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#1a146b] flex items-center justify-center text-white">
                    <x-lucide-badge-check class="w-5 h-5 shrink-0" />
                </div>
                <div>
                    <h2 class="text-base font-bold text-[#0b1c30]">Daftar Akun Pegawai &amp; Kasir POS</h2>
                    <p class="text-xs text-[#474651]">Hak akses operasional meja kasir, shift kerja, dan pengelolaan kredensial</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" @click="tabKasir = 'all'; syncUrl()"
                        :class="tabKasir === 'all' ? 'bg-[#1a146b] text-white' : 'bg-[#eff4ff] text-[#474651]'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer">
                    Semua ({{ $pegawais->count() }})
                </button>
                <button type="button" @click="tabKasir = 'kasir'; syncUrl()"
                        :class="tabKasir === 'kasir' ? 'bg-[#1a146b] text-white' : 'bg-[#eff4ff] text-[#474651]'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer">
                    Kasir ({{ $totalKasir }})
                </button>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="relative">
            <x-lucide-search class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#474651] w-4 h-4 shrink-0" />
            <input type="text" x-model="searchKasir" @input.debounce.200ms="syncUrl()"
                   aria-label="Cari nama pegawai, kasir, atau email"
                   placeholder="Cari nama kasir atau email..."
                   class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-[#eff4ff] text-xs font-semibold text-[#0b1c30] border border-[#e5eeff] focus:bg-white focus:ring-2 focus:ring-[#acf847] outline-none transition-all">
        </div>

        <!-- Table: Real Database Loop -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#eff4ff] text-[#474651] font-bold uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="px-5 py-3 rounded-l-xl">PEGAWAI &amp; KONTAK</th>
                        <th class="px-5 py-3">ROLE OTORITAS</th>
                        <th class="px-5 py-3">AKSES PANEL</th>
                        <th class="px-5 py-3">STATUS AKUN</th>
                        <th class="px-5 py-3 rounded-r-xl text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eff4ff]">
                    @forelse ($pegawais as $index => $pegawai)
                        @php
                            $initials = strtoupper(substr($pegawai->nama, 0, 2));
                            $isAdmin = $pegawai->role === 'admin';
                            $terminal = $isAdmin ? 'Panel Admin & Semua Venue' : 'Meja Kasir POS';
                        @endphp

                <tr
                    class="hover:bg-[#eff4ff]/50 transition-colors"
                    x-show="(tabKasir === 'all' || (tabKasir === 'kasir' && @js($pegawai->role) === 'kasir'))
                        && (@js(strtolower($pegawai->nama)) + ' ' + @js(strtolower($pegawai->email)))
                            .includes(searchKasir.toLowerCase().trim())"
                >

                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full {{ $isAdmin ? 'bg-[#1a146b] text-white' : 'bg-[#dce9ff] text-[#1a146b]' }} flex items-center justify-center font-bold text-xs">
                                        {{ $initials }}
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <p class="font-bold text-[#0b1c30]">{{ $pegawai->nama }}</p>
                                            @if($isAdmin)
                                                <span class="inline-flex items-center text-[#416900]" title="Administrator">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                                    </svg>
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-[11px] text-[#474651]">{{ $pegawai->email }}</p>
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                @if ((string) auth()->id() !== (string) $pegawai->id)
                                    <form
                                        action="{{ route('admin.pegawai.update-role', $pegawai->id) }}"
                                        method="POST"
                                        class="flex items-center gap-2"
                                        data-confirm="Yakin ingin mengubah role akun {{ $pegawai->nama }} ({{ $pegawai->email }})?"
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <div class="w-48">
                                            <x-admin.select
                                                :id="'role_' . $pegawai->id"
                                                name="role"
                                                :value="$pegawai->role"
                                                variant="white"
                                                size="xs"
                                                :options="[
                                                    ['value' => 'kasir', 'label' => 'Kasir / Staf Operasional'],
                                                    ['value' => 'admin', 'label' => 'Pemilik / Super Admin'],
                                                ]"
                                            />
                                        </div>

                                        <button
                                            type="submit"
                                            class="px-3 py-1.5 rounded-lg bg-[#eff4ff] hover:bg-[#dce9ff] text-[#1a146b] text-[11px] font-bold cursor-pointer transition"
                                        >
                                            Simpan
                                        </button>
                                    </form>
                                @else
                                    <span class="px-2.5 py-1 rounded-md bg-[#e2dfff] text-[#100563] font-bold text-[11px]">
                                        Pemilik / Super Admin
                                    </span>
                                    <p class="mt-1 text-[10px] text-[#474651]">Role akun sendiri terkunci</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-[#474651] font-medium">
                                <span class="flex items-center gap-1.5">
                                    @if ($isAdmin)
                                        <x-lucide-shield class="w-4 h-4 text-[#474651] shrink-0" />
                                    @else
                                        <x-lucide-monitor class="w-4 h-4 text-[#474651] shrink-0" />
                                    @endif
                                    {{ $terminal }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                @if ($isAdmin)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#acf847]/40 text-[#102000] text-[11px] font-bold">
                                        <span class="w-2 h-2 rounded-full bg-[#416900]"></span>
                                        Akun Admin
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full {{ $pegawai->is_active ? 'bg-[#acf847]/40 text-[#102000]' : 'bg-[#ffdad6] text-[#ba1a1a]' }} text-[11px] font-bold">
                                        <span class="w-2 h-2 rounded-full {{ $pegawai->is_active ? 'bg-[#416900]' : 'bg-[#ba1a1a]' }}"></span>
                                        {{ $pegawai->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                @endif
                            </td>


                            <td class="px-5 py-4 text-right">
                                @if ($isAdmin)
                                    <span class="text-[#474651] text-[11px] font-bold">
                                        Akses Utama
                                    </span>
                                @else
                                    <form
                                        action="{{ route('admin.pegawai.toggle-status', $pegawai->id) }}"
                                        method="POST"
                                        class="flex justify-end"
                                        data-confirm="Yakin ingin {{ $pegawai->is_active ? 'menonaktifkan' : 'mengaktifkan kembali' }} akun {{ $pegawai->nama }} ({{ $pegawai->email }})?"
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <button
                                            type="submit"
                                            class="px-3 py-1.5 rounded-lg text-[11px] font-bold transition-colors {{ $pegawai->is_active ? 'bg-[#ffdad6] text-[#ba1a1a] hover:bg-[#ffb4ab]' : 'bg-[#acf847] text-[#102000] hover:bg-[#92dc32]' }}"
                                        >
                                            {{ $pegawai->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-6 text-center text-[#474651]">Belum ada staf kasir terdaftar.</td>
                        </tr>
                    @endforelse
                    @if ($pegawais->isNotEmpty())
                        <tr x-show="filteredCount === 0" x-cloak>
                            <td colspan="5" class="px-5 py-8 text-center text-[#474651]">
                                <p class="font-bold text-[#0b1c30]">Tidak ada pegawai yang cocok dengan pencarian.</p>
                                <p class="text-[11px] text-[#474651] mt-1">Coba kata kunci lain atau reset filter tab.</p>
                                <button type="button" @click="searchKasir = ''; tabKasir = 'all'; syncUrl()"
                                        class="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-[#eff4ff] hover:bg-[#dce9ff] text-[#1a146b] text-[11px] font-bold transition cursor-pointer">
                                    Reset Pencarian
                                </button>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section 2: Form Tambah Pegawai / Kasir Baru -->
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-[#e5eeff] flex flex-col gap-5" id="form-tambah-kasir">
        <div class="flex items-center justify-between pb-3 border-b border-[#eff4ff]">
            <div class="flex items-center gap-2.5">
                <x-lucide-user-plus class="w-5 h-5 text-[#1a146b] shrink-0" />
                <h2 class="text-base font-bold text-[#0b1c30]">Form Tambah Pegawai Baru</h2>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.pegawai.store') }}" class="flex flex-col gap-4 text-xs" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="flex flex-col gap-1.5">
                    <label for="pegawai_nama" class="font-bold text-[#0b1c30]">Nama Lengkap Pegawai *</label>
                    <input id="pegawai_nama" type="text" name="nama" value="{{ old('nama') }}" required maxlength="100" placeholder="Contoh: Rian Anggara"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#eff4ff] text-[#0b1c30] border border-[#e5eeff] focus:bg-white focus:ring-2 focus:ring-[#acf847] outline-none transition-all">
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="pegawai_email" class="font-bold text-[#0b1c30]">Email Kerja (@lapangin.id) *</label>
                    <input id="pegawai_email" type="email" name="email" value="{{ old('email') }}" required maxlength="150" placeholder="rian.kasir@lapangin.id"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#eff4ff] text-[#0b1c30] border border-[#e5eeff] focus:bg-white focus:ring-2 focus:ring-[#acf847] outline-none transition-all">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="flex flex-col gap-1.5">
                    <label for="pegawai_password" class="font-bold text-[#0b1c30]">Password Sementara *</label>
                    <div class="relative">
                        <input
                            id="pegawai_password"
                            type="password"
                            name="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter"
                            class="w-full pl-3.5 pr-10 py-2.5 rounded-xl bg-[#eff4ff] text-[#0b1c30] font-mono font-bold border border-[#e5eeff] focus:bg-white focus:ring-2 focus:ring-[#acf847] outline-none transition-all"
                        >
                        <x-lucide-lock class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[#474651] shrink-0 pointer-events-none" />
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="pegawai_role" class="font-bold text-[#0b1c30]">Role Akun *</label>
                    <x-admin.select
                        id="pegawai_role"
                        name="role"
                        :value="old('role', 'kasir')"
                        :required="true"
                        size="sm"
                        :options="[
                            ['value' => 'kasir', 'label' => 'Kasir / Staf Operasional'],
                            ['value' => 'admin', 'label' => 'Pemilik / Super Admin'],
                        ]"
                    />
                </div>
            </div>

            <p class="text-[11px] text-[#474651]">
                Akun yang baru dibuat dapat langsung digunakan untuk login sesuai role yang dipilih.
            </p>

            <button type="submit" :disabled="submitting"
                    class="w-full py-3 px-4 rounded-xl bg-[#1a146b] hover:bg-[#312e81] disabled:opacity-60 disabled:cursor-not-allowed text-white font-headline font-bold text-xs flex items-center justify-center gap-2 shadow-md transition-all cursor-pointer">
                <x-lucide-save class="w-4 h-4 shrink-0" />
                <span x-text="submitting ? 'Menyimpan...' : 'Simpan Akun Pegawai'">Simpan Akun Pegawai</span>
            </button>
        </form>
    </div>
</div>
@endsection
