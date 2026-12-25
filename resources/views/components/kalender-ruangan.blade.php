@props([
    'ruanganId' => null,
    'daftarRuangan' => [],
    'peran' => 'publik', // 'publik', 'mahasiswa', 'dosen', 'admin_fakultas', 'kepala_lab', 'super_admin'
    'interaktif' => false,
])

@php
    $ruangans = $daftarRuangan;
    if (empty($ruangans) && $ruanganId) {
        $r = \App\Models\Ruangan::find($ruanganId);
        if ($r) {
            $ruangans = collect([$r]);
        }
    }
    if (empty($ruangans)) {
        $ruangans = \App\Models\Ruangan::query()->untukKalenderUtama()->get();
    }
    $initialRuanganId = $ruanganId ?: ($ruangans->first()?->id ?? 1);
    $initialTanggal = now('Asia/Makassar')->toDateString();
    $initialBulan = now('Asia/Makassar')->format('Y-m');
    $mode = $peran === 'publik' ? 'publik' : 'internal';
    $metaRuangan = collect($ruangans)->mapWithKeys(fn ($r) => [
        (string) $r->id => [
            'adalah_gedung' => method_exists($r, 'apakahGedung')
                ? $r->apakahGedung()
                : (($r->jenis?->value ?? $r->jenis) === 'gedung'),
        ],
    ])->all();
@endphp

<div 
    x-data="{
        ruanganId: {{ $initialRuanganId }},
        tahunBulan: '{{ $initialBulan }}',
        tanggalDipilih: '{{ $initialTanggal }}',
        memuat: false,
        hariData: {},
        agendaHari: [],
        mode: '{{ $mode }}',
        peran: '{{ $peran }}',
        interaktif: {{ $interaktif ? 'true' : 'false' }},
        metaRuangan: @js($metaRuangan),

        init() {
            this.muatSemua();
            window.addEventListener('kalender-ruangan-refresh', () => this.muatSemua());
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    this.muatSemua();
                }
            });
        },

        async muatSemua() {
            await Promise.all([this.ambilDataBulan(), this.ambilDataHari()]);
        },

        async ambilDataBulan() {
            this.memuat = true;
            try {
                const res = await fetch(`/peminjaman-ruangan/ketersediaan?ruangan_id=${this.ruanganId}&bulan=${this.tahunBulan}&mode=${this.mode}`, {
                    cache: 'no-store',
                    headers: { Accept: 'application/json' },
                });
                const json = await res.json();
                if (json.sukses && json.data) {
                    this.hariData = json.data.hari || {};
                }
            } catch (e) {
                console.error('Gagal memuat kalender bulanan', e);
            } finally {
                this.memuat = false;
            }
        },

        async ambilDataHari() {
            this.memuat = true;
            try {
                const res = await fetch(`/peminjaman-ruangan/ketersediaan?ruangan_id=${this.ruanganId}&tanggal=${this.tanggalDipilih}&mode=${this.mode}`, {
                    cache: 'no-store',
                    headers: { Accept: 'application/json' },
                });
                const json = await res.json();
                if (json.sukses && json.data) {
                    this.agendaHari = json.data.blok_terisi || [];
                }
            } catch (e) {
                console.error('Gagal memuat jadwal harian', e);
            } finally {
                this.memuat = false;
            }
        },

        gantiRuangan(id) {
            this.ruanganId = id;
            this.muatSemua();
        },

        bulanSebelumnya() {
            const [y, m] = this.tahunBulan.split('-').map(Number);
            const d = new Date(y, m - 2, 1);
            this.tahunBulan = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
            this.ambilDataBulan();
        },

        bulanSelanjutnya() {
            const [y, m] = this.tahunBulan.split('-').map(Number);
            const d = new Date(y, m, 1);
            this.tahunBulan = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
            this.ambilDataBulan();
        },

        pilihTanggal(tglStr) {
            this.tanggalDipilih = tglStr;
            this.ambilDataHari();
            if (this.interaktif) {
                window.dispatchEvent(new CustomEvent('tanggal-dipilih', { detail: { tanggal: tglStr } }));
            }
        },

        klikSlotKosong(jamMulai, jamSelesai) {
            if (!this.interaktif) return;
            const meta = this.metaRuangan[String(this.ruanganId)] || {};
            window.dispatchEvent(new CustomEvent('slot-kosong-dipilih', {
                detail: {
                    ruangan_id: this.ruanganId,
                    adalah_gedung: !!meta.adalah_gedung,
                    tanggal: this.tanggalDipilih,
                    jam_mulai: jamMulai,
                    jam_selesai: jamSelesai
                }
            }));
        },

        get namaBulanTahun() {
            if (!this.tahunBulan) return '';
            const [y, m] = this.tahunBulan.split('-').map(Number);
            const namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            return `${namaBulan[m - 1]} ${y}`;
        },

        get tanggalTerformat() {
            if (!this.tanggalDipilih) return '';
            const parts = this.tanggalDipilih.split('-');
            if (parts.length !== 3) return this.tanggalDipilih;
            return `${parts[2]}/${parts[1]}/${parts[0]}`;
        },

        // Menghitung status slot jam operasional dinamis (bawaan 05:00 - 18:00 WITA)
        get daftarSlotJam() {
            const slots = [];
            const jamBukaStr = '{{ config('frs.sarpras.jam_buka', '05:00') }}';
            const jamTutupStr = '{{ config('frs.sarpras.jam_tutup', '18:00') }}';
            const jamMulaiInt = parseInt(jamBukaStr.split(':')[0], 10) || 5;
            const jamTutupInt = parseInt(jamTutupStr.split(':')[0], 10) || 18;
            const jamList = [];
            for (let h = jamMulaiInt; h < jamTutupInt; h++) {
                jamList.push({
                    mulai: String(h).padStart(2, '0') + ':00',
                    selesai: String(h + 1).padStart(2, '0') + ':00',
                });
            }

            jamList.forEach(slot => {
                // Periksa apakah slot beririsan dengan salah satu agenda terisi
                const bentrokList = this.agendaHari.filter(agenda => {
                    const agMulai = agenda.jam_mulai_hari || agenda.jam_mulai;
                    const agSelesai = agenda.jam_selesai_hari || agenda.jam_selesai;
                    return (agMulai < slot.selesai) && (agSelesai > slot.mulai);
                });

                if (bentrokList.length > 0) {
                    slots.push({
                        mulai: slot.mulai,
                        selesai: slot.selesai,
                        status: 'terisi',
                        agenda: bentrokList[0],
                        agendas: bentrokList
                    });
                } else {
                    slots.push({
                        mulai: slot.mulai,
                        selesai: slot.selesai,
                        status: 'kosong',
                        agenda: null,
                        agendas: []
                    });
                }
            });

            return slots;
        }
    }"
    class="bg-white rounded-3xl border border-[#C9C5BE] p-6 lg:p-8 shadow-xs space-y-6"
>
    <!-- Header Kalender & Pilihan Ruangan -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-[#C9C5BE] pb-6">
        <div>
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#BB080B]"></span>
                <span class="text-xs font-bold uppercase tracking-wider text-[#BB080B]">Jadwal Ketersediaan Fasilitas</span>
            </div>
            <h2 class="text-xl font-bold text-[#191919] mt-1">Kalender &amp; Reservasi Ruangan</h2>
        </div>

        <!-- Tab Pilihan Ruangan -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            @foreach($ruangans as $r)
                <button 
                    type="button"
                    @click="gantiRuangan({{ $r->id }})"
                    :class="ruanganId === {{ $r->id }} ? 'bg-[#BB080B] text-white font-bold shadow-2xs' : 'bg-[#F0EDE8] text-[#191919] hover:bg-[#E8E5DF]'"
                    class="px-3.5 py-2 rounded-xl text-xs transition-all focus:outline-none focus:ring-2 focus:ring-[#BB080B] shrink-0"
                >
                    {{ $r->nama }}
                </button>
            @endforeach
        </div>
    </div>

    <!-- Konten Dua Kolom: Kalender Mini (Kiri) & Grid Slot Waktu (Kanan) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Kolom Kiri: Navigasi Bulan & Kalender Tanggal (5 Kolom) -->
        <div class="lg:col-span-5 space-y-4">
            <div class="flex items-center justify-between border-b border-[#C9C5BE]/60 pb-3">
                <h3 class="text-sm font-bold text-[#191919]" x-text="namaBulanTahun"></h3>
                <div class="flex items-center gap-1">
                    <button 
                        type="button" 
                        @click="bulanSebelumnya()" 
                        class="p-1.5 rounded-lg border border-[#C9C5BE] hover:bg-[#E8E5DF] text-[#191919] transition-colors"
                        title="Bulan sebelumnya"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <button 
                        type="button" 
                        @click="bulanSelanjutnya()" 
                        class="p-1.5 rounded-lg border border-[#C9C5BE] hover:bg-[#E8E5DF] text-[#191919] transition-colors"
                        title="Bulan selanjutnya"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>

            <!-- Petunjuk Warna Kalender -->
            <div class="flex items-center gap-3 text-[11px] text-neutral-600">
                <span class="inline-flex items-center gap-1">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#1E6B37]"></span>
                    Kosong
                </span>
                <span class="inline-flex items-center gap-1">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#945B00]"></span>
                    Sebagian
                </span>
                <span class="inline-flex items-center gap-1">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#BB080B]"></span>
                    Penuh
                </span>
            </div>

            <!-- Grid Hari Kalender -->
            <div class="grid grid-cols-7 gap-1.5 pt-2">
                <template x-for="hariItem in Object.values(hariData)" :key="hariItem.tanggal">
                    <button 
                        type="button"
                        @click="pilihTanggal(hariItem.tanggal)"
                        :class="{
                            'ring-2 ring-[#BB080B] font-extrabold shadow-xs': tanggalDipilih === hariItem.tanggal,
                            'bg-[#EAF5ED] text-[#1E6B37] border-[#B6DFCA]': hariItem.status === 'kosong',
                            'bg-[#FEF7E8] text-[#945B00] border-[#F7DCB0]': hariItem.status === 'sebagian',
                            'bg-[#FDE8E8] text-[#BB080B] border-[#F8B4B4]': hariItem.status === 'penuh'
                        }"
                        class="p-2 rounded-xl text-xs border text-center transition-all flex flex-col items-center justify-center hover:opacity-80"
                    >
                        <span class="text-[10px] text-neutral-500 font-mono" x-text="hariItem.tanggal.split('-')[2]"></span>
                        <span class="w-1.5 h-1.5 rounded-full mt-0.5"
                            :class="{
                                'bg-[#1E6B37]': hariItem.status === 'kosong',
                                'bg-[#945B00]': hariItem.status === 'sebagian',
                                'bg-[#BB080B]': hariItem.status === 'penuh'
                            }"></span>
                    </button>
                </template>
            </div>
        </div>

        <!-- Kolom Kanan: Grid Slot Jam 08.00 s.d. 17.00 WITA (7 Kolom) -->
        <div class="lg:col-span-7 space-y-4">
            <div class="flex items-center justify-between border-b border-[#C9C5BE]/60 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-[#191919]">
                        Jadwal Tanggal: <span class="text-[#BB080B]" x-text="tanggalTerformat"></span>
                    </h3>
                    <p class="text-xs text-neutral-500">Rentang jam operasional (08.00 - 17.00 WITA).</p>
                </div>

                <template x-if="memuat">
                    <span class="text-xs text-neutral-500 flex items-center gap-1.5">
                        <svg class="animate-spin h-3.5 w-3.5 text-[#BB080B]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                        Memuat...
                    </span>
                </template>
            </div>

            <!-- Daftar Slot Jam Grid -->
            <div class="space-y-2.5">
                <template x-for="slot in daftarSlotJam" :key="slot.mulai">
                    <div 
                        :class="slot.status === 'terisi' ? 'border-[#F8B4B4] bg-[#FDE8E8]/40' : 'border-[#B6DFCA] bg-[#EAF5ED]/40 hover:bg-[#EAF5ED]'"
                        class="p-3.5 rounded-2xl border transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                    >
                        <!-- Info Jam & Status -->
                        <div class="flex items-center gap-3">
                            <span class="px-2.5 py-1 rounded-lg bg-white border border-[#C9C5BE] font-mono text-xs font-bold text-[#191919]">
                                <span x-text="slot.mulai"></span> - <span x-text="slot.selesai"></span> WITA
                            </span>

                            <template x-if="slot.status === 'kosong'">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#1E6B37]"></span>
                                    Kosong / Tersedia
                                </span>
                            </template>

                            <template x-if="slot.status === 'terisi'">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#FDE8E8] text-[#BB080B] border border-[#F8B4B4]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#BB080B]"></span>
                                    Terisi / Terjadwal
                                </span>
                            </template>
                        </div>

                        <!-- Data Peminjam (Jika Internal) atau Aksi Pemesanan -->
                        <div class="flex flex-wrap items-center gap-3 justify-between sm:justify-end">
                            <template x-if="slot.status === 'terisi' && slot.agendas.length > 0 && mode !== 'publik'">
                                <div class="space-y-1 text-right">
                                    <template x-for="ag in slot.agendas" :key="ag.id">
                                        <div>
                                            <p class="text-xs font-bold text-[#191919]">
                                                <span x-text="ag.peminjam"></span>
                                                <span class="font-mono text-[10px] font-normal text-neutral-500" x-text="'(' + (ag.jam_mulai_hari || ag.jam_mulai) + ' - ' + (ag.jam_selesai_hari || ag.jam_selesai) + ')'"></span>
                                            </p>
                                            <p class="text-[11px] text-neutral-500 max-w-[240px] truncate ml-auto" x-text="(metaRuangan[String(ruanganId)]?.adalah_gedung && ag.ruangan ? ag.ruangan + ' · ' : '') + ag.keperluan"></p>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <template x-if="slot.status === 'terisi' && slot.agendas.length > 0 && mode === 'publik' && metaRuangan[String(ruanganId)]?.adalah_gedung">
                                <div class="text-right space-y-0.5">
                                    <template x-for="ag in slot.agendas" :key="ag.id">
                                        <p class="text-[11px] font-semibold text-[#BB080B]" x-text="ag.ruangan"></p>
                                    </template>
                                </div>
                            </template>

                            <template x-if="interaktif && (slot.status === 'kosong' || metaRuangan[String(ruanganId)]?.adalah_gedung)">
                                <button 
                                    type="button"
                                    @click="klikSlotKosong(slot.mulai, slot.selesai)"
                                    class="px-3 py-1.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                    x-text="slot.status === 'terisi' ? 'Pilih Sub-Ruang Lain' : 'Pilih Slot Ini'"
                                ></button>
                            </template>

                            <template x-if="slot.status === 'kosong' && !interaktif && mode === 'publik'">
                                <a 
                                    href="{{ route('login') }}" 
                                    class="text-xs font-semibold text-[#BB080B] hover:underline"
                                >
                                    Masuk untuk Memesan &rarr;
                                </a>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
