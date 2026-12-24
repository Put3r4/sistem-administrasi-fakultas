@php
    $namaRutePeriode = request()->route()?->getName() ?? 'dasbor.dekan.periode-akademik';
    $tahunPenomoran = (int) ($tahunPenomoranDipilih ?? $tahunDipilih);
    $tahunKalenderSekarang = (int) ($tahunKalenderAktif ?? now('Asia/Makassar')->year);
    $sedangLihatTahunBerjalan = $tahunPenomoran === $tahunKalenderSekarang;

    $petaKategoriPenomoran = collect($ringkasanPenomoran)->mapWithKeys(static function (array $item): array {
        return [
            $item['kunci'] => [
                'kunci' => $item['kunci'],
                'label' => $item['label'],
                'label_singkat' => $item['label_singkat'],
                'kode_contoh' => $item['kode_contoh'],
                'kode_surat' => $item['kode_surat'],
                'nomor_terakhir' => (int) $item['nomor_terakhir'],
                'nomor_terakhir_efektif' => (int) $item['nomor_terakhir_efektif'],
                'dokumen_tertinggi' => (int) $item['dokumen_tertinggi'],
                'jumlah_dokumen' => (int) $item['jumlah_dokumen'],
                'bulan_romawi' => $item['bulan_romawi'],
                'tahun_kalender' => (int) $item['tahun_kalender'],
            ],
        ];
    })->all();

    $kategoriLama = old('kategori_nomor');
    $bukaModalDariGalat = $bisaKelolaPenomoran
        && is_string($kategoriLama)
        && isset($petaKategoriPenomoran[$kategoriLama])
        && $errors->hasAny(['tahun', 'tahun_akademik', 'kategori_nomor', 'nomor_terakhir', 'alasan', 'konfirmasi']);

    $dataAwalModal = $bukaModalDariGalat
        ? $petaKategoriPenomoran[$kategoriLama]
        : [
            'kunci' => '',
            'label' => '',
            'label_singkat' => '',
            'kode_contoh' => 'SPP',
            'kode_surat' => [],
            'nomor_terakhir' => 0,
            'nomor_terakhir_efektif' => 0,
            'dokumen_tertinggi' => 0,
            'jumlah_dokumen' => 0,
            'bulan_romawi' => 'I',
            'tahun_kalender' => $tahunPenomoran,
        ];
@endphp

<div
    x-show="tabAktif === 'penomoran'"
    x-cloak
    class="space-y-4"
    x-data="{
        modalPenomoran: @js($bukaModalDariGalat),
        sedangSimpan: false,
        itemAktif: @js($dataAwalModal),
        inputNomorTerakhir: @js($bukaModalDariGalat ? (string) old('nomor_terakhir', '') : ''),
        inputAlasan: @js($bukaModalDariGalat ? (string) old('alasan', '') : ''),
        inputKonfirmasi: @js($bukaModalDariGalat ? (string) old('konfirmasi', '') : ''),
        bukaModalPenomoran(item) {
            this.itemAktif = item;
            this.inputNomorTerakhir = String(item.nomor_terakhir_efektif ?? 0);
            this.inputAlasan = '';
            this.inputKonfirmasi = '';
            this.sedangSimpan = false;
            this.modalPenomoran = true;
            this.$nextTick(() => {
                if (this.$refs.inputNomorTerakhirEl) {
                    this.$refs.inputNomorTerakhirEl.focus();
                    this.$refs.inputNomorTerakhirEl.select();
                }
            });
        },
        tutupModalPenomoran() {
            if (this.sedangSimpan) {
                return;
            }
            this.modalPenomoran = false;
        },
        nilaiAngkaValid() {
            const mentah = String(this.inputNomorTerakhir ?? '').trim();
            if (mentah === '' || !/^\d+$/.test(mentah)) {
                return null;
            }
            const angka = Number.parseInt(mentah, 10);
            return Number.isFinite(angka) ? angka : null;
        },
        formatUrut(angka) {
            if (angka === null || angka < 0) {
                return '----';
            }
            return String(angka).padStart(4, '0');
        },
        pratinjauSuratBerikutnya() {
            const angka = this.nilaiAngkaValid();
            if (angka === null) {
                return '—';
            }
            const berikutnya = angka + 1;
            const kode = this.itemAktif.kode_contoh || 'SPP';
            const romawi = this.itemAktif.bulan_romawi || 'I';
            const tahunKalender = this.itemAktif.tahun_kalender || new Date().getFullYear();
            return `${this.formatUrut(berikutnya)}/UTS/FRS/${kode}/${romawi}/${tahunKalender}`;
        },
        dibawahDokumenSistem() {
            const angka = this.nilaiAngkaValid();
            if (angka === null) {
                return false;
            }
            return angka < Number(this.itemAktif.dokumen_tertinggi || 0);
        },
        melebihiBatasMaksimal() {
            const angka = this.nilaiAngkaValid();
            return angka !== null && angka > {{ \App\Services\PenomoranService::BATAS_MAKSIMAL_NOMOR_TERAKHIR }};
        },
        adalahKoreksiTurun() {
            const angka = this.nilaiAngkaValid();
            if (angka === null) {
                return false;
            }
            return angka < Number(this.itemAktif.nomor_terakhir || 0) && !this.dibawahDokumenSistem();
        },
        siapDisimpan() {
            const angka = this.nilaiAngkaValid();
            return angka !== null
                && !this.dibawahDokumenSistem()
                && !this.melebihiBatasMaksimal()
                && String(this.inputAlasan || '').trim().length >= 10
                && this.inputKonfirmasi === 'KONFIRMASI'
                && !this.sedangSimpan;
        }
    }"
    @keydown.escape.window="if (modalPenomoran) { tutupModalPenomoran(); }"
>
    <!-- Pemilih Tahun Kalender untuk Penomoran Surat -->
    <div class="bg-surface rounded-2xl border border-slate-warm p-4 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-carbon-muted">Tahun Kalender Penomoran</p>
                <p class="text-xs text-carbon-body mt-0.5">
                    Pilih tahun kalender (Januari s.d. Desember) untuk melihat atau menetapkan nomor urut terakhir pada keempat deret surat.
                </p>
            </div>
            @if($sedangLihatTahunBerjalan)
                <x-badge status="sukses" label="TAHUN BERJALAN" ukuran="sm" />
            @else
                <x-badge status="netral" label="TAHUN LAIN" ukuran="sm" />
            @endif
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach($daftarTahun as $tahun)
                @php
                    $isDipilih = $tahunPenomoran === (int) $tahun;
                    $isTahunBerjalan = (int) $tahun === $tahunKalenderSekarang;
                @endphp
                <a
                    href="{{ route($namaRutePeriode, array_filter(['tahun' => $tahun, 'tab' => 'penomoran', 'periode_id' => $periodeDipilih?->id])) }}"
                    class="min-h-[40px] inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano {{ $isDipilih ? 'bg-milano text-white' : 'bg-carrara text-carbon hover:bg-chalk border border-slate-subtle' }}"
                >
                    <span class="tabular-nums">{{ $tahun }}</span>
                    @if($isTahunBerjalan)
                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded {{ $isDipilih ? 'bg-white/20 text-white' : 'bg-status-success-bg text-status-success' }}">Aktif</span>
                    @endif
                </a>
            @endforeach
        </div>

        @if(! $sedangLihatTahunBerjalan)
            <div class="rounded-xl border border-status-info-border bg-status-info-bg p-3 text-xs text-status-info">
                Anda sedang menampilkan penomoran untuk Tahun Kalender <strong class="tabular-nums">{{ $tahunPenomoran }}</strong>, sedangkan tahun kalender berjalan saat ini adalah <strong class="tabular-nums">{{ $tahunKalenderSekarang }}</strong>. Penyesuaian di sini akan berlaku untuk dokumen yang diterbitkan pada tahun <strong class="tabular-nums">{{ $tahunPenomoran }}</strong>.
            </div>
        @endif
    </div>

    <!-- Panduan Ringkas Transisi Nomor Surat -->
    <div class="bg-surface rounded-2xl border border-slate-warm p-4 text-xs text-carbon-body space-y-1">
        <p class="font-bold text-carbon">Ketentuan Penetapan Nomor Urut Terakhir</p>
        <p class="leading-relaxed">
            Penomoran surat dinas terpisah ke dalam <strong>4 kategori</strong> (Layanan Permohonan, Peminjaman Ruangan &amp; Inventaris Fakultas, SKL, dan Kwitansi Pembayaran) dan <strong>direset otomatis ke 0001 setiap awal tahun kalender (1 Januari)</strong>. Pengaturan nomor urut terakhir hanya dapat dilakukan oleh <strong>Super Admin</strong> dan tidak dapat dilangkahi mundur melewati nomor tertinggi yang sudah terbit.
        </p>
    </div>

    <!-- Kartu 4 Kategori Deret Penomoran -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
        @foreach($ringkasanPenomoran as $item)
            @php
                $badgeKelas = match ($item['kategori']) {
                    \App\Enums\KategoriNomorSurat::Peminjaman => 'border-status-warning-border bg-status-warning-bg text-status-warning',
                    \App\Enums\KategoriNomorSurat::Skl => 'border-academic-gold/30 bg-academic-gold-bg text-academic-gold',
                    \App\Enums\KategoriNomorSurat::Keuangan => 'border-status-success-border bg-status-success-bg text-status-success',
                    default => 'border-status-info-border bg-status-info-bg text-status-info',
                };
                $payloadJs = $petaKategoriPenomoran[$item['kunci']];
            @endphp
            <section class="bg-surface rounded-2xl border border-slate-warm p-5 flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="space-y-1">
                            <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-semibold {{ $badgeKelas }}">
                                {{ $item['label_singkat'] }}
                            </span>
                            <h3 class="text-sm font-bold text-carbon leading-snug">{{ $item['label'] }}</h3>
                        </div>
                    </div>

                    <p class="text-xs text-carbon-muted leading-relaxed">
                        {{ $item['deskripsi'] }}
                    </p>

                    <div class="flex flex-wrap gap-1.5" aria-label="Kode surat tercakup">
                        @foreach($item['kode_surat'] as $kode)
                            <span class="px-2 py-0.5 rounded border border-slate-subtle bg-carrara font-mono text-[11px] font-semibold text-carbon-body">
                                {{ $kode }}
                            </span>
                        @endforeach
                    </div>

                    <!-- Metrik Nomor -->
                    <dl class="grid grid-cols-2 gap-3 pt-3 border-t border-slate-subtle text-xs">
                        <div>
                            <dt class="text-[11px] font-semibold text-carbon-muted">Nomor Terakhir Saat Ini</dt>
                            <dd class="mt-0.5 font-mono text-base font-bold text-carbon tabular-nums">
                                {{ str_pad((string) $item['nomor_terakhir_efektif'], 4, '0', STR_PAD_LEFT) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold text-carbon-muted">Tertinggi di Sistem</dt>
                            <dd class="mt-0.5 font-mono text-base font-bold text-carbon tabular-nums">
                                {{ str_pad((string) $item['dokumen_tertinggi'], 4, '0', STR_PAD_LEFT) }}
                            </dd>
                            <dd class="text-[11px] text-carbon-muted tabular-nums">{{ $item['jumlah_dokumen'] }} dokumen terbit</dd>
                        </div>
                    </dl>

                    <!-- Pratinjau Nomor Berikutnya -->
                    <div class="rounded-xl border border-slate-subtle bg-carrara p-3 space-y-1">
                        <span class="block text-[11px] font-semibold text-carbon-muted">Pratinjau Nomor Surat Berikutnya</span>
                        <p class="font-mono text-xs font-bold text-milano break-all tabular-nums">
                            {{ $item['pratinjau_surat'] }}
                        </p>
                        @if($item['nomor_awal'] > 1)
                            <p class="text-[11px] text-carbon-muted tabular-nums">
                                Titik awal deret sistem: {{ str_pad((string) $item['nomor_awal'], 4, '0', STR_PAD_LEFT) }}
                            </p>
                        @endif
                    </div>
                </div>

                <!-- Aksi Kartu -->
                <div class="pt-3 border-t border-slate-subtle flex items-center justify-between gap-2">
                    <span class="text-[11px] text-carbon-muted tabular-nums">
                        @if($item['diperbarui_pada'])
                            Diperbarui {{ $item['diperbarui_pada']->timezone('Asia/Makassar')->format('d/m/Y · H.i') }} WITA
                        @else
                            Belum pernah disesuaikan
                        @endif
                    </span>

                    @if($bisaKelolaPenomoran)
                        <button
                            type="button"
                            @click="bukaModalPenomoran({{ \Illuminate\Support\Js::from($payloadJs) }})"
                            class="min-h-[44px] inline-flex items-center justify-center rounded-xl bg-milano px-3.5 py-2 text-xs font-semibold text-white hover:bg-milano-hover transition-colors shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano focus-visible:ring-offset-2"
                        >
                            Atur Nomor Terakhir
                        </button>
                    @else
                        <span class="text-[11px] font-semibold text-carbon-muted">Hanya lihat</span>
                    @endif
                </div>
            </section>
        @endforeach
    </div>

    <!-- Riwayat Penyesuaian Nomor Surat -->
    <section class="bg-surface rounded-2xl border border-slate-warm overflow-hidden">
        <div class="p-4 border-b border-slate-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-carbon">Riwayat Penyesuaian Nomor Surat (Tahun {{ $tahunPenomoran }})</h3>
                <p class="text-xs text-carbon-muted">Setiap perubahan tercatat permanen pada jejak audit sistem.</p>
            </div>
            <span class="text-xs font-semibold text-carbon-muted tabular-nums">{{ $riwayatPenomoran->count() }} catatan terbaru</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-carrara border-b border-slate-warm text-carbon font-bold">
                    <tr>
                        <th class="px-4 py-3 whitespace-nowrap">Waktu (WITA)</th>
                        <th class="px-4 py-3 whitespace-nowrap">Kategori Deret</th>
                        <th class="px-4 py-3 whitespace-nowrap">Perubahan Nomor</th>
                        <th class="px-4 py-3 whitespace-nowrap">Pelaku</th>
                        <th class="px-4 py-3">Alasan Penyesuaian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-subtle text-carbon-body">
                    @forelse($riwayatPenomoran as $log)
                        @php
                            $dataLog = is_array($log->data) ? $log->data : [];
                            $kategoriLog = \App\Enums\KategoriNomorSurat::tryFrom((string) ($dataLog['kategori_nomor'] ?? ''));
                            $sebelum = (int) ($dataLog['nomor_sebelumnya'] ?? 0);
                            $sesudah = (int) ($dataLog['nomor_baru'] ?? 0);
                            $berikutnya = (int) ($dataLog['nomor_berikutnya'] ?? ($sesudah + 1));
                            $alasanLog = trim((string) ($dataLog['alasan'] ?? ''));
                        @endphp
                        <tr class="hover:bg-carrara/50 transition-colors">
                            <td class="px-4 py-3 whitespace-nowrap font-mono tabular-nums text-carbon-muted">
                                {{ $log->created_at ? $log->created_at->timezone('Asia/Makassar')->format('d/m/Y · H.i') : '—' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap font-semibold text-carbon">
                                {{ $kategoriLog?->labelSingkat() ?? ($dataLog['kategori_nomor'] ?? '—') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap font-mono tabular-nums">
                                <span class="text-carbon-muted">{{ str_pad((string) $sebelum, 4, '0', STR_PAD_LEFT) }}</span>
                                <span class="mx-1 text-carbon-muted" aria-hidden="true">&rarr;</span>
                                <strong class="text-carbon">{{ str_pad((string) $sesudah, 4, '0', STR_PAD_LEFT) }}</strong>
                                <span class="block font-sans text-[11px] text-carbon-muted">Berikutnya: {{ str_pad((string) $berikutnya, 4, '0', STR_PAD_LEFT) }}</span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap font-medium text-carbon">
                                {{ $log->nama_pelaku ?: ($log->user?->name ?? 'Sistem') }}
                            </td>
                            <td class="px-4 py-3 min-w-[220px] leading-relaxed">
                                {{ $alasanLog !== '' ? $alasanLog : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-carbon-muted">
                                Belum ada penyesuaian nomor surat pada Tahun Kalender {{ $tahunPenomoran }}. Deret penomoran berjalan mengikuti urutan baku mulai dari 0001.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if($bisaKelolaPenomoran)
        <!-- MODAL PENGATURAN NOMOR URUT TERAKHIR -->
        <div
            x-show="modalPenomoran"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-labelledby="judul-modal-penomoran"
            class="fixed inset-0 z-50 overflow-y-auto"
            style="display: none;"
        >
            <div class="fixed inset-0 bg-black/60" @click="tutupModalPenomoran()" aria-hidden="true"></div>
            <div class="relative min-h-screen flex items-center justify-center p-4">
                <form
                    method="POST"
                    action="{{ route('dasbor.periode-akademik.penomoran.update') }}"
                    @submit="sedangSimpan = true"
                    class="relative bg-surface rounded-2xl border border-slate-warm max-w-lg w-full p-5 sm:p-6 space-y-4 text-xs"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="tahun" value="{{ $tahunPenomoran }}">
                    <input type="hidden" name="kategori_nomor" :value="itemAktif.kunci">
                    @if($periodeDipilih)
                        <input type="hidden" name="periode_id" value="{{ $periodeDipilih->id }}">
                    @endif

                    <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-subtle">
                        <div>
                            <h3 id="judul-modal-penomoran" class="text-base font-bold text-carbon">Atur Nomor Urut Terakhir</h3>
                            <p class="text-xs text-carbon-muted mt-0.5">
                                <span class="font-semibold text-milano" x-text="itemAktif.label"></span>
                                &middot; Tahun <span class="tabular-nums">{{ $tahunPenomoran }}</span>
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="tutupModalPenomoran()"
                            aria-label="Tutup Modal"
                            class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-xl text-carbon-muted hover:text-carbon hover:bg-carrara transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Ringkasan Kondisi Saat Ini -->
                    <div class="grid grid-cols-2 gap-3 rounded-xl border border-slate-subtle bg-carrara p-3">
                        <div>
                            <span class="block text-[11px] font-semibold text-carbon-muted">Nomor Terakhir Saat Ini</span>
                            <span class="font-mono text-sm font-bold text-carbon tabular-nums" x-text="formatUrut(itemAktif.nomor_terakhir_efektif)"></span>
                        </div>
                        <div>
                            <span class="block text-[11px] font-semibold text-carbon-muted">Batas Minimum (Terbit Sistem)</span>
                            <span class="font-mono text-sm font-bold text-carbon tabular-nums" x-text="formatUrut(itemAktif.dokumen_tertinggi)"></span>
                        </div>
                    </div>

                    <!-- Input Nomor Terakhir -->
                    <div class="space-y-1.5">
                        <label for="input_nomor_terakhir" class="block font-semibold text-carbon">
                            Nomor Urut Terakhir yang Sudah Terpakai <span class="text-status-danger" aria-hidden="true">*</span>
                        </label>
                        <input
                            x-ref="inputNomorTerakhirEl"
                            type="number"
                            id="input_nomor_terakhir"
                            name="nomor_terakhir"
                            x-model="inputNomorTerakhir"
                            :min="itemAktif.dokumen_tertinggi || 0"
                            max="{{ \App\Services\PenomoranService::BATAS_MAKSIMAL_NOMOR_TERAKHIR }}"
                            step="1"
                            inputmode="numeric"
                            required
                            placeholder="Contoh: 125"
                            class="w-full min-h-[44px] rounded-xl border border-slate-warm bg-surface px-3.5 py-2 font-mono text-sm font-semibold text-carbon tabular-nums focus:outline-none focus:ring-2 focus:ring-milano"
                        >
                        @error('nomor_terakhir')
                            <p class="text-xs font-medium text-status-danger" role="alert">{{ $message }}</p>
                        @else
                            <p class="text-[11px] text-carbon-muted leading-relaxed">
                                Contoh: masukkan <strong>125</strong> jika surat terakhir di buku agenda manual bernomor 0125. Masukkan <strong>0</strong> untuk memulai dari 0001.
                                <template x-if="Number(itemAktif.dokumen_tertinggi || 0) > 0">
                                    <span> Minimal <strong class="font-mono" x-text="formatUrut(itemAktif.dokumen_tertinggi)"></strong> sesuai dokumen tertinggi yang sudah diterbitkan sistem.</span>
                                </template>
                            </p>
                        @enderror
                    </div>

                    <!-- Pratinjau Real-Time -->
                    <div class="rounded-xl border border-slate-warm bg-carrara p-3.5 space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                            <span class="font-semibold text-carbon-muted">Perubahan Nomor Terakhir</span>
                            <span class="font-mono font-bold text-carbon tabular-nums">
                                <span x-text="formatUrut(itemAktif.nomor_terakhir)"></span>
                                <span class="mx-1 text-carbon-muted">&rarr;</span>
                                <span x-text="formatUrut(nilaiAngkaValid())"></span>
                            </span>
                        </div>
                        <div class="pt-1.5 border-t border-slate-subtle">
                            <span class="block text-[11px] font-semibold text-carbon-muted">Surat Berikutnya Akan Diterbitkan Sebagai</span>
                            <p class="mt-0.5 font-mono text-sm font-bold text-milano break-all tabular-nums" x-text="pratinjauSuratBerikutnya()"></p>
                        </div>
                    </div>

                    <!-- Peringatan Kontekstual -->
                    <div
                        x-show="dibawahDokumenSistem()"
                        x-cloak
                        role="alert"
                        class="rounded-xl border border-status-danger-border bg-status-danger-bg p-3 text-xs text-status-danger"
                    >
                        Angka tidak boleh lebih kecil dari nomor tertinggi dokumen yang sudah diterbitkan sistem (<strong class="font-mono" x-text="formatUrut(itemAktif.dokumen_tertinggi)"></strong>).
                    </div>

                    <div
                        x-show="adalahKoreksiTurun()"
                        x-cloak
                        class="rounded-xl border border-status-warning-border bg-status-warning-bg p-3 text-xs text-status-warning"
                    >
                        Anda menurunkan angka dari pengaturan sebelumnya. Koreksi ini diizinkan karena belum ada dokumen yang diterbitkan sistem di atas nomor tersebut.
                    </div>

                    <div
                        x-show="nilaiAngkaValid() !== null && nilaiAngkaValid() >= 9999 && !melebihiBatasMaksimal()"
                        x-cloak
                        class="rounded-xl border border-status-info-border bg-status-info-bg p-3 text-xs text-status-info"
                    >
                        Nomor urut berikutnya akan menggunakan 5 digit (melebihi 9999) dan tetap tersimpan utuh tanpa terpotong.
                    </div>

                    <!-- Alasan Penyesuaian -->
                    <div class="space-y-1.5">
                        <label for="input_alasan_penomoran" class="block font-semibold text-carbon">
                            Alasan Penyesuaian <span class="text-status-danger" aria-hidden="true">*</span>
                        </label>
                        <textarea
                            id="input_alasan_penomoran"
                            name="alasan"
                            x-model="inputAlasan"
                            rows="2"
                            minlength="10"
                            maxlength="500"
                            required
                            placeholder="Contoh: Melanjutkan nomor surat dari buku agenda manual Tata Usaha sebelum penerapan sistem."
                            class="w-full rounded-xl border border-slate-warm bg-surface px-3.5 py-2 text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                        ></textarea>
                        @error('alasan')
                            <p class="text-xs font-medium text-status-danger" role="alert">{{ $message }}</p>
                        @else
                            <p class="text-[11px] text-carbon-muted">Minimal 10 karakter. Alasan dicatat permanen di Audit Log.</p>
                        @enderror
                    </div>

                    <!-- Konfirmasi Eksplisit -->
                    <div class="space-y-1.5">
                        <label for="input_konfirmasi_penomoran" class="block font-semibold text-carbon">
                            Ketik KONFIRMASI <span class="text-status-danger" aria-hidden="true">*</span>
                        </label>
                        <input
                            type="text"
                            id="input_konfirmasi_penomoran"
                            name="konfirmasi"
                            x-model="inputKonfirmasi"
                            required
                            autocomplete="off"
                            placeholder="KONFIRMASI"
                            class="w-full min-h-[44px] rounded-xl border border-slate-warm bg-surface px-3.5 py-2 text-xs font-mono uppercase text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                        >
                        @error('konfirmasi')
                            <p class="text-xs font-medium text-status-danger" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Tombol Aksi Modal -->
                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-slate-subtle">
                        <button
                            type="button"
                            @click="tutupModalPenomoran()"
                            class="min-h-[44px] px-4 py-2 rounded-xl border border-slate-warm bg-surface text-xs font-semibold text-carbon hover:bg-carrara transition-colors"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="!siapDisimpan()"
                            class="min-h-[44px] px-4 py-2 rounded-xl bg-milano hover:bg-milano-hover text-xs font-semibold text-white transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                            x-text="sedangSimpan ? 'Menyimpan...' : 'Simpan Nomor Terakhir'"
                        >
                            Simpan Nomor Terakhir
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
