@auth
@php
    $konfigSesi = \App\Support\SesiKeamananHelper::konfigurasiBrowser(request());
    $payloadJs = [
        'userId' => $konfigSesi['user_id'],
        'ingatSaya' => $konfigSesi['ingat_saya'],
        'totalIdleDetik' => $konfigSesi['total_idle_detik'],
        'ambangHeningDetik' => $konfigSesi['ambang_hening_detik'],
        'peringatanDetik' => $konfigSesi['peringatan_detik'],
        'heartbeatAktifDetik' => $konfigSesi['heartbeat_aktif_detik'],
        'heartbeatIngatSayaDetik' => $konfigSesi['heartbeat_ingat_saya_detik'],
        'batasMenit' => $konfigSesi['batas_menit'],
        'urlTetapAktif' => route('sesi.tetap-aktif'),
        'urlLogoutTimeout' => route('logout', ['reason' => 'timeout']),
        'urlLogin' => route('login'),
        'urlLoginTimeout' => route('login', ['alasan' => 'sesi-berakhir', 'menit' => $konfigSesi['batas_menit']]),
    ];
@endphp

<div
    x-data="frsBatasSesi(@js($payloadJs))"
    @keydown.tab="jebakFokus($event)"
    data-batas-sesi-menit="{{ $konfigSesi['batas_menit'] }}"
    data-ingat-saya="{{ $konfigSesi['ingat_saya'] ? 'true' : 'false' }}"
>
    @if (! $konfigSesi['ingat_saya'])
        <!-- Pengumuman Aksesibilitas Pembaca Layar (Hanya pada Momen Penting agar Tidak Mengganggu) -->
        <div class="sr-only" aria-live="assertive" aria-atomic="true" x-text="pengumumanPembacaLayar"></div>

        <!-- Modal Peringatan Batas Waktu Sesi Tidak Aktif -->
        <div
            x-show="tampilModal"
            x-cloak
            class="fixed inset-0 z-[100] overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-labelledby="judul-modal-batas-sesi"
            aria-describedby="deskripsi-modal-batas-sesi"
        >
            <!-- Latar Belakang Redup (Tidak Menutup Modal bila Diklik di Luar demi Keamanan) -->
            <div
                x-show="tampilModal"
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-[#191919]/70 backdrop-blur-xs"
            ></div>

            <!-- Kontainer Dialog -->
            <div class="fixed inset-0 z-10 flex min-h-full items-center justify-center p-4 sm:p-6">
                <div
                    x-show="tampilModal"
                    x-transition:enter="ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                    class="relative w-full max-w-md overflow-hidden rounded-3xl border border-[#C9C5BE] bg-white text-left shadow-2xl"
                >
                    <!-- Garis Aksen Peringatan Atas -->
                    <div class="h-1.5 w-full bg-[#BB080B]"></div>

                    <div class="p-6 sm:p-7 space-y-5">
                        <!-- Header Ikon & Judul -->
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] flex items-center justify-center shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div class="space-y-1 min-w-0">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#945B00] block">
                                    Keamanan Sesi Akun
                                </span>
                                <h2 id="judul-modal-batas-sesi" class="text-lg font-extrabold text-[#191919] tracking-tight leading-snug">
                                    Peringatan Batas Waktu Sesi
                                </h2>
                            </div>
                        </div>

                        <!-- Penjelasan & Kotak Hitung Mundur -->
                        <div class="space-y-4">
                            <p id="deskripsi-modal-batas-sesi" class="text-xs sm:text-sm text-[#403E3B] leading-relaxed">
                                Anda tidak melakukan aktivitas apa pun selama beberapa saat. Demi melindungi akun pada perangkat bersama, sesi Anda akan diakhiri otomatis dalam:
                            </p>

                            <div class="rounded-2xl bg-[#F0EDE8]/80 border border-[#C9C5BE] p-4 text-center space-y-2.5">
                                <div class="text-3xl sm:text-4xl font-extrabold font-mono tabular-nums tracking-tight text-[#BB080B]" x-text="formatHitungMundur()">
                                    01:00
                                </div>
                                <p class="text-[11px] font-medium text-[#66625C]">
                                    Batas tidak aktif peran Anda: <span class="font-bold text-[#191919]" x-text="batasMenit + ' menit'"></span>
                                </p>

                                <!-- Bilah Kemajuan Sisa Waktu -->
                                <div class="w-full h-2 rounded-full bg-[#E2DFD9] overflow-hidden">
                                    <div
                                        class="h-full bg-[#BB080B] transition-[width] duration-700 ease-linear rounded-full"
                                        :style="'width: ' + persentaseSisa() + '%'"
                                    ></div>
                                </div>
                            </div>
                        </div>

                        <!-- Tombol Keputusan -->
                        <div class="flex flex-col sm:flex-row-reverse gap-2.5 pt-1">
                            <button
                                x-ref="tombolTetapMasuk"
                                type="button"
                                @click="tetapMasuk()"
                                :disabled="sedangKeluar || sedangMemperpanjang"
                                class="w-full sm:flex-1 min-h-[44px] px-4 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs sm:text-sm font-semibold transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2 disabled:opacity-60 cursor-pointer"
                            >
                                <span x-show="!sedangMemperpanjang">Tetap Masuk</span>
                                <span x-show="sedangMemperpanjang" x-cloak>Memperpanjang...</span>
                            </button>

                            <button
                                type="button"
                                @click="keluarSekarang()"
                                :disabled="sedangKeluar"
                                class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-[#191919] text-xs sm:text-sm font-semibold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2 disabled:opacity-60 cursor-pointer"
                            >
                                <span x-show="!sedangKeluar">Keluar Sekarang</span>
                                <span x-show="sedangKeluar" x-cloak>Mengakhiri Sesi...</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endauth
