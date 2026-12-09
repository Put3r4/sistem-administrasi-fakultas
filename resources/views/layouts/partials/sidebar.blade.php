@php
    $isMobileDrawer = $isMobileDrawer ?? false;
    $sidebarNavId = $isMobileDrawer ? 'sidebar-nav-scroll-mobile' : 'sidebar-nav-scroll-desktop';
    $tampilLabelExpr = $isMobileDrawer ? 'true' : '!sidebarCiut';
    $peranAktif = \App\Support\MenuHelper::peranAktif();
    $namaPeran = \App\Support\MenuHelper::namaPeranAktif($peranAktif);
    $menuGroups = \App\Support\MenuHelper::menuUntukPeran($peranAktif);
    $pengguna = auth()->user();
@endphp

<!-- Sidebar Kontainer -->
<aside 
    class="flex flex-col h-full min-h-0 w-full bg-[#191919] text-white border-r border-neutral-800 select-none"
>
    <!-- Header Logo FRS UTS -->
    <div class="h-16 px-4 flex items-center justify-between border-b border-neutral-800 shrink-0">
        <a href="{{ route('dasbor') }}" class="flex items-center gap-3 overflow-hidden focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] rounded-xl p-1">
            <!-- Badge Lambang FRS -->
            <div class="w-10 h-10 rounded-xl bg-[#BB080B] flex items-center justify-center font-extrabold text-white text-sm shrink-0 shadow-md ring-2 ring-white/10">
                FRS
            </div>
            <!-- Teks Identitas Fakultas -->
            <div x-show="{{ $tampilLabelExpr }}" class="truncate transition-opacity duration-150">
                <span class="block text-xs font-extrabold tracking-wider text-white uppercase leading-tight">
                    Fakultas Rekayasa Sistem
                </span>
                <span class="block text-[10px] text-neutral-400 font-medium truncate">
                    Univ. Teknologi Sumbawa
                </span>
            </div>
        </a>

        <!-- Tombol Tutup Khusus Layar Kecil (Mobile Drawer) -->
        <button 
            type="button" 
            @click="sidebarTerbuka = false" 
            class="lg:hidden min-h-[44px] min-w-[44px] p-2 rounded-xl text-neutral-400 hover:text-white hover:bg-neutral-800 transition-colors flex items-center justify-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
            aria-label="Tutup Menu"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <!-- Informasi Singkat Peran Pengguna -->
    <div x-show="{{ $tampilLabelExpr }}" class="px-3 pt-3 pb-2 shrink-0">
        <div class="px-3 py-2 rounded-xl bg-neutral-900 border border-neutral-800 flex items-center justify-between">
            <div class="truncate">
                <span class="block text-[10px] font-bold uppercase tracking-wider text-neutral-400">Peran Aktif</span>
                <span class="block text-xs font-bold text-white truncate">{{ $namaPeran }}</span>
            </div>
            <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0 ring-4 ring-emerald-500/20" title="Akun Aktif"></span>
        </div>
    </div>

    <!-- Navigasi Menu Per Peran (Scrollable Mandiri) -->
    <nav id="{{ $sidebarNavId }}" class="flex-1 min-h-0 px-2.5 py-2 overflow-y-auto overflow-x-hidden overscroll-contain space-y-4 text-xs font-medium custom-scrollbar-dark">
        @foreach($menuGroups as $grup)
            <div>
                <!-- Judul Kelompok Menu -->
                <div 
                    x-show="{{ $tampilLabelExpr }}" 
                    class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-neutral-500"
                >
                    {{ $grup['grup'] ?? 'Menu' }}
                </div>

                <div class="mt-1 space-y-1">
                    @foreach($grup['item'] as $item)
                        @php
                            $isAktif = \App\Support\MenuHelper::isItemAktif($item);
                            $punyaSub = !empty($item['sub_items']) && is_array($item['sub_items']);
                            $isAksiPengalih = ($item['aksi'] ?? null) === 'pengalih-peran' || ($item['kunci'] ?? '') === 'pengalih-peran';
                            $url = $item['rute'] !== '#' && !str_starts_with($item['rute'], '#') && \Illuminate\Support\Facades\Route::has($item['rute'])
                                ? route($item['rute'])
                                : '#';
                        @endphp

                        @if($punyaSub)
                            @php
                                $subKey = $peranAktif . ':' . ($item['kunci'] ?? \Illuminate\Support\Str::slug($item['label'] ?? 'submenu'));
                                $defaultSubBuka = $isAktif ? 'true' : 'false';
                                $teksLencana = !empty($item['lencana']) ? ((int) $item['lencana'] > 99 ? '99+' : (string) (int) $item['lencana']) : null;
                            @endphp
                            <!-- Item dengan Sub-Menu (Contoh: Tugas Jabatan Dosen) -->
                            <div class="space-y-1">
                                <button
                                    type="button"
                                    @click="toggleSubmenu('{{ $subKey }}', {{ $defaultSubBuka }})"
                                    class="w-full min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] {{ $isAktif ? 'bg-white/10 text-white font-semibold border-l-4 border-[#BB080B]' : 'text-neutral-400 hover:text-white hover:bg-neutral-800/60 border-l-4 border-transparent' }}"
                                    :title="{{ $isMobileDrawer ? "''" : "sidebarCiut ? '" . e($item['label']) . "' : ''" }}"
                                >
                                    <span class="relative shrink-0 inline-flex">
                                        <x-ikon-menu :nama="$item['ikon']" class="w-5 h-5 {{ $isAktif ? 'text-[#BB080B]' : 'text-neutral-400' }}" />
                                        @if($teksLencana)
                                            <span
                                                @unless($isMobileDrawer) x-show="sidebarCiut" x-cloak @endunless
                                                class="absolute -top-1.5 -right-1.5 flex items-center justify-center min-w-4 h-4 px-0.5 text-[9px] font-extrabold text-white bg-[#BB080B] rounded-full tabular-nums shadow-xs {{ $isMobileDrawer ? 'hidden' : '' }}"
                                            >{{ $teksLencana }}</span>
                                        @endif
                                    </span>
                                    
                                    <span x-show="{{ $tampilLabelExpr }}" class="truncate flex-1 text-left">
                                        {{ $item['label'] }}
                                    </span>

                                    @if($teksLencana)
                                        <span 
                                            x-show="{{ $tampilLabelExpr }}" 
                                            class="px-2 py-0.5 text-[10px] font-extrabold rounded-full bg-[#BB080B] text-white tabular-nums shadow-xs"
                                        >
                                            {{ $teksLencana }}
                                        </span>
                                    @endif

                                    <svg 
                                        x-show="{{ $tampilLabelExpr }}" 
                                        class="w-3.5 h-3.5 text-neutral-400 transition-transform duration-150 shrink-0"
                                        :class="isSubmenuTerbuka('{{ $subKey }}', {{ $defaultSubBuka }}) ? 'rotate-180' : ''"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>

                                <!-- Sub-Menu List -->
                                <div 
                                    x-show="isSubmenuTerbuka('{{ $subKey }}', {{ $defaultSubBuka }}) && ({{ $tampilLabelExpr }})" 
                                    x-cloak
                                    class="pl-7 pr-2 space-y-1 border-l border-neutral-800 ml-5 my-1"
                                >
                                    @foreach($item['sub_items'] as $sub)
                                        @php
                                            $subAktif = !empty($sub['rute']) && (\Illuminate\Support\Facades\Request::routeIs($sub['rute']) || \Illuminate\Support\Facades\Request::routeIs($sub['rute'] . '.*'));
                                            $subUrl = !empty($sub['rute']) && \Illuminate\Support\Facades\Route::has($sub['rute'])
                                                 ? route($sub['rute'])
                                                : '#';
                                            $teksLencanaSub = !empty($sub['lencana']) ? ((int) $sub['lencana'] > 99 ? '99+' : (string) (int) $sub['lencana']) : null;
                                        @endphp
                                        <a
                                            href="{{ $subUrl }}"
                                            class="min-h-[38px] flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg text-[11px] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] {{ $subAktif ? 'text-white font-semibold bg-neutral-800' : 'text-neutral-400 hover:text-white hover:bg-neutral-800/40' }}"
                                        >
                                            <span class="truncate">{{ $sub['label'] }}</span>
                                            @if($teksLencanaSub)
                                                <span class="px-1.5 py-0.5 text-[9px] font-extrabold rounded-full bg-[#BB080B] text-white tabular-nums shadow-xs shrink-0">
                                                    {{ $teksLencanaSub }}
                                                </span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @elseif($isAksiPengalih)
                            @php
                                $opsiPengalih = \App\Support\MenuHelper::daftarEntriPengalih($pengguna);
                                $tampilanSekarang = session('tampilan_peran');
                                $opsiAlternatif = null;
                                if (count($opsiPengalih) === 2) {
                                    $opsiAlternatif = collect($opsiPengalih)->first(function ($entri) use ($tampilanSekarang, $peranAktif, $namaPeran) {
                                        if ($tampilanSekarang && $tampilanSekarang !== 'Semua Jabatan') {
                                            return $entri['tampilan'] !== $tampilanSekarang;
                                        }

                                        return $entri['peran'] !== $peranAktif && $entri['tampilan'] !== $namaPeran;
                                    }) ?? ($opsiPengalih[1] ?? $opsiPengalih[0]);
                                }
                            @endphp
                            @if(count($opsiPengalih) === 2 && $opsiAlternatif)
                                <!-- Tombol Pengalih Peran Langsung (2 Peran) -->
                                <form action="{{ route('pengalih-peran') }}" method="POST" class="m-0 p-0">
                                    @csrf
                                    <input type="hidden" name="peran" value="{{ $opsiAlternatif['peran'] }}">
                                    <input type="hidden" name="tampilan" value="{{ $opsiAlternatif['tampilan'] }}">
                                    <button
                                        type="submit"
                                        class="w-full min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-xl text-neutral-400 hover:text-white hover:bg-neutral-800/60 transition-all border-l-4 border-transparent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                        :title="{{ $isMobileDrawer ? "''" : "sidebarCiut ? '" . e($item['label']) . "' : ''" }}"
                                    >
                                        <x-ikon-menu :nama="$item['ikon']" class="w-5 h-5 shrink-0 text-neutral-400" />
                                        <span x-show="{{ $tampilLabelExpr }}" class="truncate flex-1 text-left">
                                            {{ $opsiAlternatif['label'] }}
                                        </span>
                                        <span x-show="{{ $tampilLabelExpr }}" class="text-[10px] font-mono text-neutral-500">Ganti</span>
                                    </button>
                                </form>
                            @elseif(count($opsiPengalih) >= 3)
                                <!-- Tombol Pengalih Peran di Sidebar (Dropdown >= 3 Peran) -->
                                <div x-data>
                                    <button
                                        type="button"
                                        @click="sidebarTerbuka = false; window.dispatchEvent(new CustomEvent('buka-pengalih-peran'))"
                                        class="w-full min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-xl text-neutral-400 hover:text-white hover:bg-neutral-800/60 transition-all border-l-4 border-transparent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                        :title="{{ $isMobileDrawer ? "''" : "sidebarCiut ? '" . e($item['label']) . "' : ''" }}"
                                    >
                                        <x-ikon-menu :nama="$item['ikon']" class="w-5 h-5 shrink-0 text-neutral-400" />
                                        <span x-show="{{ $tampilLabelExpr }}" class="truncate flex-1 text-left">
                                            {{ $item['label'] }}
                                        </span>
                                        <span x-show="{{ $tampilLabelExpr }}" class="text-[10px] font-mono text-neutral-500">Switch</span>
                                    </button>
                                </div>
                            @endif
                        @else
                            @php
                                $teksLencana = !empty($item['lencana']) ? ((int) $item['lencana'] > 99 ? '99+' : (string) (int) $item['lencana']) : null;
                            @endphp
                            <!-- Item Navigasi Standar -->
                            <a
                                href="{{ $url }}"
                                class="min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] {{ $isAktif ? 'bg-white/10 text-white font-semibold border-l-4 border-[#BB080B]' : 'text-neutral-400 hover:text-white hover:bg-neutral-800/60 border-l-4 border-transparent' }}"
                                :title="{{ $isMobileDrawer ? "''" : "sidebarCiut ? '" . e($item['label']) . "' : ''" }}"
                            >
                                <span class="relative shrink-0 inline-flex">
                                    <x-ikon-menu :nama="$item['ikon']" class="w-5 h-5 {{ $isAktif ? 'text-[#BB080B]' : 'text-neutral-400' }}" />
                                    @if($teksLencana)
                                        <span
                                            @unless($isMobileDrawer) x-show="sidebarCiut" x-cloak @endunless
                                            class="absolute -top-1.5 -right-1.5 flex items-center justify-center min-w-4 h-4 px-0.5 text-[9px] font-extrabold text-white bg-[#BB080B] rounded-full tabular-nums shadow-xs {{ $isMobileDrawer ? 'hidden' : '' }}"
                                        >{{ $teksLencana }}</span>
                                    @endif
                                </span>

                                <span x-show="{{ $tampilLabelExpr }}" class="truncate flex-1">
                                    {{ $item['label'] }}
                                </span>

                                @if($teksLencana)
                                    <span 
                                        x-show="{{ $tampilLabelExpr }}" 
                                        class="px-2 py-0.5 text-[10px] font-extrabold rounded-full bg-[#BB080B] text-white tabular-nums shadow-xs"
                                    >
                                        {{ $teksLencana }}
                                    </span>
                                @endif
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    <script>
        if (window.FrsSidebarNav) {
            window.FrsSidebarNav.attachNav(document.getElementById('{{ $sidebarNavId }}'));
        }
    </script>

    <!-- Footer Sidebar: Tombol Ciutkan Menu Desktop -->
    @unless($isMobileDrawer)
        <div class="p-3 border-t border-neutral-800 shrink-0 hidden lg:block">
            <button
                type="button"
                @click="sidebarCiut = !sidebarCiut"
                class="w-full min-h-[44px] flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-neutral-400 hover:text-white hover:bg-neutral-800/80 transition-colors text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                :title="sidebarCiut ? 'Bentangkan Menu' : 'Ciutkan Menu'"
            >
                <svg 
                    class="w-4 h-4 transition-transform duration-200 shrink-0" 
                    :class="sidebarCiut ? 'rotate-180' : ''" 
                    fill="none" stroke="currentColor" viewBox="0 0 24 24"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                </svg>
                <span x-show="!sidebarCiut" class="truncate">Ciutkan Menu</span>
            </button>
        </div>
    @endunless
</aside>
