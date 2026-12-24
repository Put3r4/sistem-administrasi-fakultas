<x-layouts.app>
    <x-slot:title>Pemberitahuan Sistem - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Notifikasi']
        ]
    </x-slot:breadcrumbs>

    <div 
        x-data="{
            filter: 'belum_dibaca',
            daftar: {{ json_encode($daftarNotifikasi ?? []) }},
            token: '{{ csrf_token() }}',
            get jumlahBelumDibaca() {
                return this.daftar.filter(n => !n.dibaca).length;
            },
            get daftarTampil() {
                if (this.filter === 'belum_dibaca') {
                    return this.daftar.filter(n => !n.dibaca);
                }
                return this.daftar;
            },
            async tandaiDibaca(id) {
                const item = this.daftar.find(n => n.id === id);
                if (item) {
                    item.dibaca = true;
                    try {
                        await fetch('{{ url('/notifikasi') }}/' + id + '/baca', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': this.token,
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            }
                        });
                    } catch (e) {}

                    if (window.dispatchEvent) {
                        window.dispatchEvent(new CustomEvent('tampil-toast', {
                            detail: { pesan: 'Notifikasi ditandai telah dibaca.', tipe: 'sukses' }
                        }));
                    }
                }
            },
            async tandaiSemuaDibaca() {
                this.daftar.forEach(n => n.dibaca = true);
                try {
                    await fetch('{{ route('notifikasi.baca-semua') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.token,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        }
                    });
                } catch (e) {}

                if (window.dispatchEvent) {
                    window.dispatchEvent(new CustomEvent('tampil-toast', {
                        detail: { pesan: 'Seluruh notifikasi telah ditandai dibaca.', tipe: 'sukses' }
                    }));
                }
            }
        }"
        class="space-y-6"
    >
        <!-- Judul Halaman dan Aksi Massal -->
        <x-judul-halaman 
            judul="Pemberitahuan Sistem"
            deskripsi="Pantau seluruh pembaruan status pengajuan, relasi akademik, dan pengumuman resmi yang ditujukan kepada Anda."
        >
            <x-slot:aksi>
                <button
                    type="button"
                    @click="tandaiSemuaDibaca()"
                    :disabled="jumlahBelumDibaca === 0"
                    class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold transition-all border shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano"
                    :class="jumlahBelumDibaca > 0 
                        ? 'bg-surface border-slate-warm hover:bg-chalk text-carbon cursor-pointer' 
                        : 'bg-chalk border-slate-subtle text-carbon-muted cursor-not-allowed'"
                >
                    <svg class="w-4 h-4 text-status-success" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Tandai Semua Dibaca</span>
                </button>
            </x-slot:aksi>
        </x-judul-halaman>

        <!-- Panel Opt-in Notifikasi Browser (Web Push) -->
        <section
            x-data="{
                tersediaServer: @js((bool) ($webPushTersedia ?? false)),
                publicKey: @js($webPushPublicKey ?? null),
                jumlahPerangkat: @js((int) ($webPushJumlahPerangkat ?? 0)),
                didukung: false,
                izin: 'default',
                aktifPerangkatIni: false,
                memproses: false,
                pesanStatus: '',
                pesanGalat: '',
                urlSimpan: '{{ route('notifikasi.push.simpan') }}',
                urlHapus: '{{ route('notifikasi.push.hapus') }}',
                csrf: '{{ csrf_token() }}',
                async init() {
                    this.didukung = ('serviceWorker' in navigator) && ('PushManager' in window) && ('Notification' in window);
                    if (!this.didukung) {
                        return;
                    }
                    this.izin = Notification.permission;
                    if (!this.tersediaServer) {
                        return;
                    }
                    try {
                        const reg = await navigator.serviceWorker.getRegistration('/sw.js');
                        if (reg) {
                            const sub = await reg.pushManager.getSubscription();
                            this.aktifPerangkatIni = Boolean(sub);
                        }
                    } catch (e) {}
                },
                konversiVapidKey(base64String) {
                    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
                    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
                    const rawData = window.atob(base64);
                    const outputArray = new Uint8Array(rawData.length);
                    for (let i = 0; i < rawData.length; ++i) {
                        outputArray[i] = rawData.charCodeAt(i);
                    }
                    return outputArray;
                },
                async aktifkan() {
                    this.pesanStatus = '';
                    this.pesanGalat = '';
                    if (!this.didukung || !this.tersediaServer || !this.publicKey) {
                        return;
                    }
                    this.memproses = true;
                    try {
                        const izinBaru = await Notification.requestPermission();
                        this.izin = izinBaru;
                        if (izinBaru !== 'granted') {
                            this.pesanGalat = 'Izin notifikasi belum diberikan pada browser ini.';
                            return;
                        }
                        const reg = await navigator.serviceWorker.register('/sw.js');
                        await navigator.serviceWorker.ready;
                        let sub = await reg.pushManager.getSubscription();
                        if (!sub) {
                            sub = await reg.pushManager.subscribe({
                                userVisibleOnly: true,
                                applicationServerKey: this.konversiVapidKey(this.publicKey),
                            });
                        }
                        const json = sub.toJSON();
                        const resp = await fetch(this.urlSimpan, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': this.csrf,
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({
                                endpoint: json.endpoint,
                                keys: json.keys,
                                content_encoding: (PushManager.supportedContentEncodings && PushManager.supportedContentEncodings[0]) || 'aes128gcm',
                            }),
                        });
                        const data = await resp.json();
                        if (!resp.ok) {
                            throw new Error(data.pesan || 'Gagal menyimpan langganan notifikasi browser.');
                        }
                        this.aktifPerangkatIni = true;
                        this.jumlahPerangkat = data.jumlah_perangkat ?? this.jumlahPerangkat;
                        this.pesanStatus = data.pesan || 'Notifikasi browser berhasil diaktifkan.';
                    } catch (e) {
                        this.pesanGalat = e && e.message ? e.message : 'Gagal mengaktifkan notifikasi browser.';
                    } finally {
                        this.memproses = false;
                    }
                },
                async nonaktifkan() {
                    this.pesanStatus = '';
                    this.pesanGalat = '';
                    this.memproses = true;
                    try {
                        let endpoint = null;
                        if (this.didukung) {
                            const reg = await navigator.serviceWorker.getRegistration('/sw.js');
                            const sub = reg ? await reg.pushManager.getSubscription() : null;
                            if (sub) {
                                endpoint = sub.endpoint;
                                await sub.unsubscribe();
                            }
                        }
                        const resp = await fetch(this.urlHapus, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': this.csrf,
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({ endpoint }),
                        });
                        const data = await resp.json();
                        this.aktifPerangkatIni = false;
                        this.jumlahPerangkat = data.jumlah_perangkat ?? 0;
                        this.pesanStatus = data.pesan || 'Notifikasi browser telah dinonaktifkan.';
                    } catch (e) {
                        this.pesanGalat = 'Gagal menonaktifkan notifikasi browser.';
                    } finally {
                        this.memproses = false;
                    }
                }
            }"
            class="p-5 rounded-2xl bg-surface border border-slate-warm shadow-xs space-y-3"
        >
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-sm font-bold text-carbon">Notifikasi Browser (Web Push)</h2>
                        <span
                            x-show="tersediaServer && aktifPerangkatIni"
                            x-cloak
                            class="inline-flex items-center gap-1 rounded-full bg-status-success-bg border border-status-success-border px-2.5 py-0.5 text-[11px] font-semibold text-status-success"
                        >
                            Aktif di Perangkat Ini
                        </span>
                        <span
                            x-show="tersediaServer && !aktifPerangkatIni && izin === 'denied'"
                            x-cloak
                            class="inline-flex items-center gap-1 rounded-full bg-status-danger-bg border border-status-danger-border px-2.5 py-0.5 text-[11px] font-semibold text-status-danger"
                        >
                            Diblokir Browser
                        </span>
                        <span
                            x-show="!tersediaServer"
                            class="inline-flex items-center gap-1 rounded-full bg-chalk border border-slate-warm px-2.5 py-0.5 text-[11px] font-semibold text-carbon-muted"
                        >
                            Menunggu Konfigurasi Server
                        </span>
                    </div>
                    <p class="text-xs text-carbon-body leading-relaxed">
                        Aktifkan notifikasi browser agar Anda langsung menerima pembaruan penting dari sistem meskipun tab sedang tidak dibuka. Pengaturan ini opsional dan dapat dimatikan kapan saja.
                    </p>
                    <p x-show="jumlahPerangkat > 0" class="text-[11px] text-carbon-muted tabular-nums">
                        Perangkat terdaftar pada akun Anda: <strong class="text-carbon" x-text="jumlahPerangkat"></strong>
                    </p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <template x-if="tersediaServer && didukung && !aktifPerangkatIni">
                        <button
                            type="button"
                            @click="aktifkan()"
                            :disabled="memproses || izin === 'denied'"
                            class="min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-milano hover:bg-milano-hover text-white text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano focus-visible:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <span x-text="memproses ? 'Mengaktifkan...' : 'Aktifkan Notifikasi Browser'">Aktifkan Notifikasi Browser</span>
                        </button>
                    </template>
                    <template x-if="tersediaServer && didukung && aktifPerangkatIni">
                        <button
                            type="button"
                            @click="nonaktifkan()"
                            :disabled="memproses"
                            class="min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-warm bg-surface hover:bg-chalk text-carbon text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano focus-visible:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <span x-text="memproses ? 'Memproses...' : 'Nonaktifkan di Perangkat Ini'">Nonaktifkan di Perangkat Ini</span>
                        </button>
                    </template>
                    <template x-if="tersediaServer && !didukung">
                        <span class="text-xs text-carbon-muted">Browser ini belum mendukung Web Push.</span>
                    </template>
                </div>
            </div>

            <div x-show="pesanStatus" x-cloak role="status" class="p-3 rounded-xl bg-status-success-bg border border-status-success-border text-xs text-status-success font-medium" x-text="pesanStatus"></div>
            <div x-show="pesanGalat" x-cloak role="alert" class="p-3 rounded-xl bg-status-danger-bg border border-status-danger-border text-xs text-status-danger font-medium" x-text="pesanGalat"></div>
        </section>

        <!-- Tab Filter: Belum Dibaca vs Semua -->
        <div class="flex items-center justify-between border-b border-[#C9C5BE] pb-2">
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="filter = 'belum_dibaca'"
                    class="min-h-[44px] px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    :class="filter === 'belum_dibaca' 
                        ? 'bg-[#191919] text-white shadow-xs' 
                        : 'text-neutral-600 hover:text-[#191919] hover:bg-[#E8E5DF]'"
                >
                    <span>Belum Dibaca</span>
                    <span 
                        x-show="jumlahBelumDibaca > 0"
                        x-text="jumlahBelumDibaca"
                        class="px-1.5 py-0.2 rounded-full text-[10px] font-extrabold bg-[#BB080B] text-white tabular-nums"
                    ></span>
                </button>

                <button
                    type="button"
                    @click="filter = 'semua'"
                    class="min-h-[44px] px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    :class="filter === 'semua' 
                        ? 'bg-[#191919] text-white shadow-xs' 
                        : 'text-neutral-600 hover:text-[#191919] hover:bg-[#E8E5DF]'"
                >
                    <span>Semua Notifikasi</span>
                    <span 
                        x-text="daftar.length"
                        class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-[#E8E5DF] text-neutral-700 tabular-nums"
                    ></span>
                </button>
            </div>

            <div class="text-xs text-neutral-500 font-medium hidden sm:block">
                Menampilkan <span x-text="daftarTampil.length" class="font-bold text-[#191919]"></span> pesan
            </div>
        </div>

        <!-- Daftar Kartu Notifikasi -->
        <div class="space-y-3" x-show="daftarTampil.length > 0">
            <template x-for="item in daftarTampil" :key="item.id">
                <div 
                    class="p-4 sm:p-5 rounded-2xl border transition-all duration-150 flex flex-col sm:flex-row sm:items-start justify-between gap-4 shadow-xs"
                    :class="!item.dibaca 
                        ? 'bg-white border-[#BB080B]/30 ring-1 ring-[#BB080B]/10' 
                        : 'bg-white/80 border-[#C9C5BE]/80 hover:bg-white'"
                >
                    <!-- Ikon Tipe dan Konten Pesan -->
                    <div class="flex items-start gap-3.5 flex-1 min-w-0">
                        <!-- Ikon Berdasarkan Tipe -->
                        <div class="shrink-0 mt-0.5">
                            <template x-if="item.tipe === 'sukses'">
                                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                            </template>
                            <template x-if="item.tipe === 'peringatan'">
                                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                </div>
                            </template>
                            <template x-if="item.tipe === 'info'">
                                <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 border border-sky-200 flex items-center justify-center">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                            </template>
                        </div>

                        <!-- Teks Notifikasi -->
                        <div class="space-y-1 min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="text-sm font-bold text-[#191919] leading-snug" x-text="item.judul"></h3>
                                <span x-show="!item.dibaca" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#BB080B] text-white">
                                    Baru
                                </span>
                            </div>

                            <p class="text-xs text-neutral-600 leading-relaxed" x-text="item.pesan"></p>

                            <div class="flex items-center gap-3 pt-1 text-[11px] text-neutral-400">
                                <span class="font-medium text-neutral-500" x-text="item.waktu_relatif"></span>
                                <span>&bull;</span>
                                <span class="tabular-nums" x-text="item.waktu_lengkap"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Aksi per Notifikasi -->
                    <div class="flex items-center gap-2 sm:self-center shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-neutral-100">
                        <template x-if="item.tautan">
                            <a 
                                :href="item.tautan" 
                                class="min-h-[44px] inline-flex items-center px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                                Buka Tautan &rarr;
                            </a>
                        </template>

                        <template x-if="!item.dibaca">
                            <button
                                type="button"
                                @click="tandaiDibaca(item.id)"
                                class="min-h-[44px] inline-flex items-center px-3.5 py-2 rounded-xl text-xs font-semibold text-[#BB080B] hover:bg-[#FDE8E8] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                                Tandai dibaca
                            </button>
                        </template>
                    </div>
                </div>
            </template>
        </div>

        <!-- Keadaan Kosong (Empty State) -->
        <div x-show="daftarTampil.length === 0" class="py-12 bg-white rounded-3xl border border-[#C9C5BE] text-center p-8">
            <div class="w-16 h-16 rounded-2xl bg-[#E8E5DF] text-neutral-400 flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
            </div>
            <h3 class="text-base font-bold text-[#191919]">Tidak Ada Pemberitahuan</h3>
            <p class="text-xs text-neutral-500 max-w-sm mx-auto mt-1 leading-relaxed">
                <span x-show="filter === 'belum_dibaca'">Semua notifikasi penting telah Anda baca. Periksa tab "Semua Notifikasi" untuk riwayat lengkap.</span>
                <span x-show="filter === 'semua'">Kotak masuk pemberitahuan sistem Anda masih kosong saat ini.</span>
            </p>
            <div class="mt-4">
                <button
                    type="button"
                    @click="filter = 'semua'"
                    x-show="filter === 'belum_dibaca'"
                    class="min-h-[44px] px-4 py-2 rounded-xl bg-white border border-[#C9C5BE] hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                    Lihat Semua Riwayat
                </button>
            </div>
        </div>
    </div>
</x-layouts.app>
