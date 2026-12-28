<x-layouts.app>
    <x-slot:title>Peminjaman Ruangan & Lab - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Peminjaman Ruangan']
        ]
    </x-slot:breadcrumbs>

    @php
        $petaFasilitasRuangan = $ruangans->mapWithKeys(fn ($r) => [
            (string) $r->id => $r->fasilitas->map(fn ($f) => [
                'nama' => $f->nama,
                'jumlah' => $f->jumlah,
                'kondisi' => $f->kondisi,
                'ruangan' => $r->nama,
            ])->values()->all(),
        ])->all();
        $petaAnakGedung = $daftarUtama->mapWithKeys(fn ($u) => [
            (string) $u->id => $u->anak->where('aktif', true)->map(fn ($a) => [
                'id' => $a->id,
                'nama' => $a->nama,
                'jenis' => $a->jenis?->label(),
            ])->values()->all(),
        ])->all();
        $petaMetaUtama = $daftarUtama->mapWithKeys(fn ($u) => [
            (string) $u->id => [
                'adalah_gedung' => $u->apakahGedung(),
                'nama' => $u->nama,
            ],
        ])->all();
        $utamaAwal = $daftarUtama->first();

        $kunciGalat = collect($errors->keys());
        $galatRuangan = $kunciGalat->contains(fn ($k) => in_array($k, ['mode_lingkup', 'gedung_id', 'ruangan_ids', 'ruangan_id'], true) || str_starts_with($k, 'ruangan_ids.'));
        $galatLangkah1 = $galatRuangan || $errors->hasAny(['tanggal_pinjam', 'tanggal_selesai']);
        $galatLangkah2 = $errors->hasAny(['jam_mulai', 'jam_selesai', 'durasi_menit']);
        $galatLangkah3 = $errors->hasAny(['keperluan', 'kategori', 'nama_organisasi', 'jumlah_peserta', 'surat_pengantar', 'surat_pengantar_berkas_id']);
        $langkahAwal = $galatLangkah1 ? 1 : ($galatLangkah2 ? 2 : ($galatLangkah3 ? 3 : 1));

        $petaIndukDariAnak = [];
        foreach ($daftarUtama as $u) {
            foreach ($u->anak->where('aktif', true) as $a) {
                $petaIndukDariAnak[(int) $a->id] = (string) $u->id;
            }
        }

        $modeLingkupAwal = (string) old('mode_lingkup', 'sebagian');
        $oldRuanganIds = array_values(array_filter(array_map('intval', (array) old('ruangan_ids', []))));
        $oldGedungId = old('gedung_id');
        $oldRuanganId = old('ruangan_id');

        if ($oldGedungId !== null && $oldGedungId !== '') {
            $utamaIdAwal = (string) $oldGedungId;
            $ruanganIdsAwal = $oldRuanganIds;
        } elseif ($oldRuanganIds !== []) {
            $pertamaId = $oldRuanganIds[0];
            $utamaIdAwal = $petaIndukDariAnak[$pertamaId] ?? (string) $pertamaId;
            $ruanganIdsAwal = $oldRuanganIds;
        } elseif ($oldRuanganId !== null && $oldRuanganId !== '') {
            $satuId = (int) $oldRuanganId;
            $utamaIdAwal = $petaIndukDariAnak[$satuId] ?? (string) $satuId;
            $ruanganIdsAwal = [$satuId];
        } elseif ($errors->any()) {
            $utamaIdAwal = '';
            $ruanganIdsAwal = [];
        } else {
            $utamaIdAwal = (string) ($utamaAwal?->id ?? '');
            $ruanganIdsAwal = ($utamaAwal && ! $utamaAwal->apakahGedung()) ? [$utamaAwal->id] : [];
        }

        $tanggalMulaiAwal = (string) old('tanggal_pinjam', now('Asia/Makassar')->addDay()->toDateString());
        $tanggalSelesaiAwal = (string) old('tanggal_selesai', $tanggalMulaiAwal);
        $jamMulaiAwal = (string) old('jam_mulai', '09:00');
        $jamSelesaiAwal = (string) old('jam_selesai', '11:00');
        $keperluanAwal = (string) old('keperluan', '');
        $jumlahPesertaAwal = (string) old('jumlah_peserta', '');
        $kategoriAwal = (string) old('kategori', 'pribadi');
        $namaOrganisasiAwal = (string) old('nama_organisasi', '');
        $suratTersimpanId = isset($suratPengantarTersimpan) && $suratPengantarTersimpan?->id ? (string) $suratPengantarTersimpan->id : '';
        $suratTersimpanNama = (string) ($suratPengantarTersimpan?->nama_asli ?? '');
        $suratTersimpanUkuran = isset($suratPengantarTersimpan) && $suratPengantarTersimpan?->ukuran
            ? max(1, (int) round($suratPengantarTersimpan->ukuran / 1024)).' KB'
            : '';
    @endphp
    <div class="space-y-8" x-data="{
        langkah: @js($langkahAwal),
        modeLingkup: @js($modeLingkupAwal),
        utamaId: @js($utamaIdAwal),
        ruanganIds: @js($ruanganIdsAwal),
        anakPerGedung: @js($petaAnakGedung),
        metaUtama: @js($petaMetaUtama),
        fasilitasPerRuangan: @js($petaFasilitasRuangan),
        get metaTerpilih() {
            return this.metaUtama[String(this.utamaId)] || null;
        },
        get adalahGedung() {
            return !!(this.metaTerpilih && this.metaTerpilih.adalah_gedung);
        },
        get gedungId() {
            return this.adalahGedung ? String(this.utamaId) : '';
        },
        get anakGedung() {
            return this.anakPerGedung[String(this.utamaId)] || [];
        },
        get fasilitasTerpilih() {
            if (this.modeLingkup === 'penuh' && this.adalahGedung) {
                return this.anakGedung.flatMap(a => this.fasilitasPerRuangan[String(a.id)] || []);
            }
            return this.ruanganIds.flatMap(id => this.fasilitasPerRuangan[String(id)] || []);
        },
        gantiUtama() {
            this.ruanganIds = [];
            this.modeLingkup = 'sebagian';
            if (!this.adalahGedung && this.utamaId) {
                this.ruanganIds = [Number(this.utamaId)];
            }
        },
        tanggalMulai: @js($tanggalMulaiAwal),
        tanggalSelesai: @js($tanggalSelesaiAwal),
        jamMulai: @js($jamMulaiAwal),
        jamSelesai: @js($jamSelesaiAwal),
        keperluan: @js($keperluanAwal),
        jumlahPeserta: @js($jumlahPesertaAwal),
        kategori: @js($kategoriAwal),
        ormawaId: @js((string) old('ormawa_id', '')),
        namaOrganisasi: @js($namaOrganisasiAwal),
        suratPengantarTersimpanId: @js($suratTersimpanId),
        suratPengantarTersimpanNama: @js($suratTersimpanNama),
        suratPengantarTersimpanUkuran: @js($suratTersimpanUkuran),
        namaBerkasBaru: '',
        durasiMenit: 120,

        init() {
            this.hitungDurasi();
            if (@js($errors->any())) {
                this.$nextTick(() => {
                    const target = document.querySelector('#form-wizard-peminjaman [data-field-error=&quot;true&quot;]')
                        || document.getElementById('ringkasan-galat-peminjaman')
                        || document.getElementById('form-wizard-peminjaman');
                    if (target) {
                        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });
            }
        },

        toggleRuang(id) {
            id = Number(id);
            if (this.ruanganIds.includes(id)) {
                this.ruanganIds = this.ruanganIds.filter(x => x !== id);
            } else {
                this.ruanganIds.push(id);
            }
        },

        formatJam(nilai) {
            const digit = String(nilai).replace(/\D/g, '').slice(0, 4);
            return digit.length <= 2 ? digit : digit.slice(0, 2) + ':' + digit.slice(2);
        },

        jamValid(jam) {
            return /^([01]\d|2[0-3]):[0-5]\d$/.test(jam);
        },

        parseWaktu(tgl, jam) {
            if (!tgl || !this.jamValid(jam)) return null;
            const [y, m, d] = tgl.split('-').map(Number);
            const [h, mi] = jam.split(':').map(Number);
            return new Date(y, m - 1, d, h, mi, 0, 0);
        },

        hitungDurasi() {
            const mulai = this.parseWaktu(this.tanggalMulai, this.jamMulai);
            const selesai = this.parseWaktu(this.tanggalSelesai, this.jamSelesai);
            if (!mulai || !selesai) {
                this.durasiMenit = 0;
                return;
            }
            const totalM = Math.floor((selesai - mulai) / 60000);
            this.durasiMenit = totalM > 0 ? totalM : 0;
        },

        labelDurasi() {
            const menit = this.durasiMenit;
            if (menit <= 0) return '-';
            const hari = Math.floor(menit / 1440);
            const sisa = menit % 1440;
            const jam = Math.floor(sisa / 60);
            const mnt = sisa % 60;
            const bagian = [];
            if (hari > 0) bagian.push(hari + ' hari');
            if (jam > 0) bagian.push(jam + ' jam');
            if (mnt > 0 && hari === 0) bagian.push(mnt + ' menit');
            else if (mnt > 0 && hari > 0 && jam === 0) bagian.push(mnt + ' menit');
            return bagian.join(' ') || '0 menit';
        },

        pilihSlot(detail) {
            const id = Number(detail.ruangan_id);
            this.tanggalMulai = detail.tanggal;
            this.tanggalSelesai = detail.tanggal;
            this.jamMulai = detail.jam_mulai;
            this.jamSelesai = detail.jam_selesai;
            this.$refs.tanggalMulaiInput?._flatpickr?.setDate(this.tanggalMulai, false);
            this.$refs.tanggalSelesaiInput?._flatpickr?.setDate(this.tanggalSelesai, false);
            this.$refs.jamMulaiInput?._flatpickr?.setDate(this.jamMulai, false);
            this.$refs.jamSelesaiInput?._flatpickr?.setDate(this.jamSelesai, false);
            this.hitungDurasi();
            this.utamaId = String(id);
            this.modeLingkup = 'sebagian';

            if (detail.adalah_gedung) {
                this.ruanganIds = [];
                this.langkah = 1;
            } else {
                this.ruanganIds = [id];
                this.langkah = 2;
            }

            const el = document.getElementById('form-wizard-peminjaman');
            if (el) el.scrollIntoView({ behavior: 'smooth' });
        }
    }"
    x-on:slot-kosong-dipilih.window="pilihSlot($event.detail)"
    >
        <!-- Header Halaman -->
        <div class="border-b border-[#C9C5BE] pb-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Fasilitas Fakultas</span>
                <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight mt-1">Peminjaman Ruangan Seminar &amp; Laboratorium</h1>
            </div>
            <a 
                href="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-inventaris' : 'dasbor.dosen.peminjaman-inventaris') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-semibold text-[#191919] hover:bg-[#E8E5DF] transition-all self-start md:self-auto"
            >
                <svg class="w-4 h-4 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                <span>Pinjam Inventaris &amp; Alat &rarr;</span>
            </a>
        </div>

        @if(session('status'))
            <x-alert tipe="sukses" :pesan="session('status')" />
        @endif

        <!-- TABEL RIWAYAT RESERVASI RUANGAN PEMOHON -->
        <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 lg:p-8 shadow-xs space-y-6">
            <div class="border-b border-[#C9C5BE] pb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-[#191919]">Riwayat Reservasi Ruangan Anda</h2>
                    <p class="text-xs text-neutral-500">Daftar permohonan reservasi ruangan yang pernah Anda ajukan.</p>
                </div>
            </div>

            @if($riwayat->isEmpty())
                <div class="text-center py-12 text-neutral-500 space-y-2">
                    <svg class="w-12 h-12 mx-auto text-neutral-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <p class="text-sm font-semibold text-[#191919]">Belum Ada Riwayat Reservasi</p>
                    <p class="text-xs text-neutral-500">Gunakan kalender dan formulir di bawah untuk mengajukan peminjaman ruangan pertama Anda.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-[#191919]">
                        <thead class="bg-[#F0EDE8] border-b border-[#C9C5BE] uppercase font-bold text-[11px] text-neutral-600">
                            <tr>
                                <th class="p-3.5">Nomor Tiket</th>
                                <th class="p-3.5">Ruangan</th>
                                <th class="p-3.5">Tanggal &amp; Waktu (WITA)</th>
                                <th class="p-3.5">Keperluan</th>
                                <th class="p-3.5 text-center">Status</th>
                                <th class="p-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#C9C5BE]/60">
                            @foreach($riwayat as $p)
                                <tr class="hover:bg-[#F0EDE8]/40 transition-colors">
                                    <td class="p-3.5 font-mono font-bold text-[#BB080B]">
                                        {{ $p->nomor_peminjaman }}
                                    </td>
                                    <td class="p-3.5 font-semibold">
                                        {{ $p->labelRuangan() }}
                                    </td>
                                    <td class="p-3.5">
                                        <div class="font-medium">{{ $p->labelRentang() }}</div>
                                        <div class="text-[11px] text-neutral-500">Durasi: {{ $p->labelDurasi() }}</div>
                                    </td>
                                    <td class="p-3.5 max-w-xs truncate" title="{{ $p->keperluan }}">
                                        {{ Str::limit($p->keperluan, 45) }}
                                        @if($p->nama_organisasi)
                                            <span class="block text-[10px] text-neutral-500 font-medium">Ormawa: {{ $p->nama_organisasi }}</span>
                                        @endif
                                    </td>
                                    @php
                                        $fase = $p->fasePenggunaan();
                                        $ruteDetailRuang = route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan.show' : 'dasbor.dosen.peminjaman-ruangan.show', $p->id);
                                    @endphp
                                    <td class="p-3.5 text-center">
                                        <div class="inline-flex flex-col items-center gap-1">
                                            <x-badge :status="$p->status?->value ?? (string)$p->status" :label="$p->status?->label() ?? ucfirst((string)$p->status)" :varian="$p->status?->varianBadge() ?? 'netral'" ukuran="sm" />
                                            @if($fase === 'sedang_digunakan')
                                                <x-badge label="Sedang Digunakan" varian="sukses" ukuran="sm" dot />
                                            @elseif($fase === 'perlu_foto_selesai')
                                                <x-badge label="Perlu Foto Selesai" varian="peringatan" ukuran="sm" dot />
                                            @elseif($fase === 'terjadwal')
                                                <x-badge label="Terjadwal" varian="info" ukuran="sm" />
                                            @endif
                                        </div>
                                    </td>
                                    <td class="p-3.5 text-right">
                                        <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                            @if($fase !== null && $p->bisaUnggahSelfieSelesai())
                                                <a
                                                    href="{{ $ruteDetailRuang }}#seksi-swafoto-selesai"
                                                    class="px-2.5 py-1 rounded-lg {{ $fase === 'perlu_foto_selesai' ? 'bg-[#BB080B] text-white hover:bg-[#990609]' : 'border border-[#BB080B] bg-[#FDE8E8] text-[#BB080B] hover:bg-[#BB080B] hover:text-white' }} text-xs font-semibold transition-all"
                                                >
                                                    Foto Selesai
                                                </a>
                                            @endif

                                            <a 
                                                href="{{ $ruteDetailRuang }}"
                                                class="px-2.5 py-1 rounded-lg border border-[#C9C5BE] bg-white text-xs font-semibold hover:bg-[#E8E5DF] transition-all"
                                            >
                                                Detail
                                            </a>

                                            @if($p->dokumen_id && $p->dokumen && $p->dokumen->isSah())
                                                <a 
                                                    href="{{ route('dokumen.unduh', $p->dokumen_id) }}" 
                                                    class="px-2.5 py-1 rounded-lg bg-[#1E6B37] text-white text-xs font-semibold hover:bg-[#155227] transition-all inline-flex items-center gap-1"
                                                    title="Unduh Lembar Disposisi PDF Resmi"
                                                >
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                    <span>Disposisi</span>
                                                </a>
                                            @endif

                                            @can('batalkan', $p)
                                                <form method="POST" action="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan.batalkan' : 'dasbor.dosen.peminjaman-ruangan.batalkan', $p->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan permohonan reservasi ruangan {{ $p->nomor_peminjaman }}?');" class="inline">
                                                    @csrf
                                                    <button type="submit" class="px-2.5 py-1 rounded-lg border border-[#F8B4B4] bg-[#FDE8E8] text-[#BB080B] text-xs font-semibold hover:bg-[#BB080B] hover:text-white transition-all">
                                                        Batalkan
                                                    </button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="pt-4 border-t border-[#C9C5BE]/60">
                    {{ $riwayat->links() }}
                </div>
            @endif
        </div>

        <!-- KALENDER KETERSEDIAAN VISUAL M4-2 -->
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-[#191919] flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#BB080B]"></span>
                    Kalender Ketersediaan Ruangan (Klik Slot Kosong untuk Memesan)
                </h2>
            </div>
            <x-kalender-ruangan :daftar-ruangan="$semuaRuanganKalender" :peran="$peran" :interaktif="true" />
        </div>

        <!-- FORMULIR WIZARD 3 LANGKAH -->
        <div id="form-wizard-peminjaman" class="scroll-mt-24 bg-white rounded-3xl border border-[#C9C5BE] p-6 lg:p-8 shadow-xs space-y-6">
            <div class="border-b border-[#C9C5BE] pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-[#191919]">Formulir Reservasi Ruangan</h2>
                </div>

                <!-- Indikator Stepper -->
                <div class="flex items-center gap-2">
                    <button type="button" @click="langkah = 1" :class="langkah === 1 ? 'bg-[#BB080B] text-white font-bold' : 'bg-[#F0EDE8] text-[#191919]'" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs transition-colors">
                        <span>1. Ruangan &amp; Tgl</span>
                        @if($galatLangkah1)
                            <span class="w-2 h-2 rounded-full" :class="langkah === 1 ? 'bg-white' : 'bg-[#BB080B]'" aria-hidden="true"></span>
                        @endif
                    </button>
                    <span class="text-neutral-400">&rarr;</span>
                    <button type="button" @click="langkah = 2" :class="langkah === 2 ? 'bg-[#BB080B] text-white font-bold' : 'bg-[#F0EDE8] text-[#191919]'" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs transition-colors">
                        <span>2. Waktu &amp; Durasi</span>
                        @if($galatLangkah2)
                            <span class="w-2 h-2 rounded-full" :class="langkah === 2 ? 'bg-white' : 'bg-[#BB080B]'" aria-hidden="true"></span>
                        @endif
                    </button>
                    <span class="text-neutral-400">&rarr;</span>
                    <button type="button" @click="langkah = 3" :class="langkah === 3 ? 'bg-[#BB080B] text-white font-bold' : 'bg-[#F0EDE8] text-[#191919]'" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs transition-colors">
                        <span>3. Keperluan &amp; Berkas</span>
                        @if($galatLangkah3)
                            <span class="w-2 h-2 rounded-full" :class="langkah === 3 ? 'bg-white' : 'bg-[#BB080B]'" aria-hidden="true"></span>
                        @endif
                    </button>
                </div>
            </div>

            @if($errors->any())
                <div id="ringkasan-galat-peminjaman" class="scroll-mt-24">
                    <x-alert tipe="bahaya" judul="Terdapat kendala pada pengajuan:">
                        <ul class="list-disc pl-5 space-y-1 text-xs">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <p class="mt-2 text-[11px] font-medium">Isian lain yang sudah Anda lengkapi tetap dipertahankan. Silakan perbaiki bagian yang ditandai di bawah ini.</p>
                    </x-alert>
                </div>
            @endif

            <form method="POST" action="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan.store' : 'dasbor.dosen.peminjaman-ruangan.store') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <!-- LANGKAH 1: PILIH RUANGAN & TANGGAL -->
                <div x-show="langkah === 1" class="space-y-6">
                    <input type="hidden" name="mode_lingkup" :value="modeLingkup">
                    <template x-for="id in ruanganIds" :key="id">
                        <input type="hidden" name="ruangan_ids[]" :value="id">
                    </template>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-3" @if($galatRuangan) data-field-error="true" @endif>
                            <div>
                                <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Ruangan Utama</label>
                                <input type="hidden" name="gedung_id" :value="gedungId">
                                <select x-model="utamaId" @change="gantiUtama()" class="w-full rounded-xl border {{ $galatRuangan ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white' }} px-4 py-2.5 text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                                    <option value="">· Pilih gedung / ruang utama ·</option>
                                    @foreach($daftarUtama as $u)
                                        <option value="{{ $u->id }}" @selected((string) $u->id === $utamaIdAwal)>{{ $u->nama }} ({{ $u->jenis?->label() }})</option>
                                    @endforeach
                                </select>
                                <p class="text-[11px] text-neutral-500 mt-1">Termasuk gedung/lingkup, laboratorium, dan ruang seminar mandiri.</p>
                                @if($galatRuangan)
                                    @foreach(collect($errors->messages())->filter(fn ($_, $k) => in_array($k, ['mode_lingkup', 'gedung_id', 'ruangan_ids', 'ruangan_id'], true) || str_starts_with($k, 'ruangan_ids.'))->flatten() as $pesanRuangan)
                                        <p class="mt-1.5 text-xs font-medium text-[#BB080B]" role="alert">{{ $pesanRuangan }}</p>
                                    @endforeach
                                @endif
                            </div>

                            <div class="flex flex-wrap gap-2" x-show="adalahGedung" x-cloak>
                                <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs cursor-pointer">
                                    <input type="radio" value="penuh" x-model="modeLingkup" class="text-[#BB080B] focus:ring-[#BB080B]">
                                    Seluruh lingkup gedung
                                </label>
                                <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs cursor-pointer">
                                    <input type="radio" value="sebagian" x-model="modeLingkup" class="text-[#BB080B] focus:ring-[#BB080B]">
                                    Pilih Ruangan
                                </label>
                            </div>

                            <div x-show="adalahGedung && modeLingkup === 'sebagian'" x-cloak class="space-y-2 p-3 rounded-2xl bg-[#F0EDE8]/50 border border-[#C9C5BE]">
                                <p class="text-[11px] text-neutral-600">Centang ruang di dalam gedung (boleh lebih dari satu):</p>
                                <template x-for="a in anakGedung" :key="a.id">
                                    <label class="flex items-center gap-2 text-xs text-[#191919]">
                                        <input type="checkbox" :checked="ruanganIds.includes(Number(a.id))" @change="toggleRuang(a.id)" class="rounded border-[#C9C5BE] text-[#BB080B] focus:ring-[#BB080B]">
                                        <span x-text="a.nama"></span>
                                    </label>
                                </template>
                                <p class="text-[11px] text-neutral-500" x-show="anakGedung.length === 0">Gedung ini belum punya ruang aktif.</p>
                            </div>

                            <div x-show="utamaId && !adalahGedung" x-cloak class="p-3 rounded-2xl bg-[#F0EDE8]/50 border border-[#C9C5BE] text-[11px] text-neutral-600">
                                Ruang mandiri terpilih:
                                <strong class="text-[#191919]" x-text="metaTerpilih ? metaTerpilih.nama : '-'"></strong>.
                                Inventaris tetap ruang ini ikut terpinjam otomatis.
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div @error('tanggal_pinjam') data-field-error="true" @enderror>
                                <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Tanggal Mulai <span class="text-[#BB080B]">*</span></label>
                                <input
                                    type="text"
                                    name="tanggal_pinjam"
                                    x-ref="tanggalMulaiInput"
                                    value="{{ $tanggalMulaiAwal }}"
                                    x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el, {
                                        minDate: 'today',
                                        defaultDate: tanggalMulai,
                                        onChange: (_d, str) => {
                                            tanggalMulai = str;
                                            if (tanggalSelesai < tanggalMulai) {
                                                tanggalSelesai = tanggalMulai;
                                                $refs.tanggalSelesaiInput?._flatpickr?.setDate(tanggalSelesai, false);
                                            }
                                            hitungDurasi();
                                        }
                                    })"
                                    class="w-full rounded-xl border {{ $errors->has('tanggal_pinjam') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white' }} px-4 py-2.5 text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                >
                                @error('tanggal_pinjam')
                                    <p class="mt-1.5 text-xs font-medium text-[#BB080B]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div @error('tanggal_selesai') data-field-error="true" @enderror>
                                <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Tanggal Selesai <span class="text-[#BB080B]">*</span></label>
                                <input
                                    type="text"
                                    name="tanggal_selesai"
                                    x-ref="tanggalSelesaiInput"
                                    value="{{ $tanggalSelesaiAwal }}"
                                    x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el, {
                                        minDate: 'today',
                                        defaultDate: tanggalSelesai,
                                        onChange: (_d, str) => {
                                            tanggalSelesai = str;
                                            hitungDurasi();
                                        }
                                    })"
                                    class="w-full rounded-xl border {{ $errors->has('tanggal_selesai') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white' }} px-4 py-2.5 text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                >
                                @error('tanggal_selesai')
                                    <p class="mt-1.5 text-xs font-medium text-[#BB080B]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <p class="text-[11px] text-neutral-500 sm:col-span-2">Boleh tanggal yang sama atau lintas hari. Tanggal selesai harus sama/setelah tanggal mulai.</p>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-[#F0EDE8]/70 border border-[#C9C5BE] space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-[#191919]">Fasilitas Tetap (Otomatis Terpinjam)</span>
                            <span class="text-[11px] font-mono text-[#BB080B] font-semibold" x-text="fasilitasTerpilih.length + ' jenis aset'"></span>
                        </div>
                        <template x-if="fasilitasTerpilih.length === 0">
                            <p class="text-[11px] text-neutral-500">Belum ada fasilitas pada ruang terpilih.</p>
                        </template>
                        <div class="flex flex-wrap gap-2" x-show="fasilitasTerpilih.length > 0">
                            <template x-for="(f, idx) in fasilitasTerpilih" :key="idx">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-white border border-[#C9C5BE] text-[11px] text-[#191919]">
                                    <span class="text-neutral-500" x-text="f.ruangan ? (f.ruangan + ': ') : ''"></span>
                                    <span class="font-semibold" x-text="f.nama"></span>
                                    <span class="font-mono font-bold text-[#BB080B]" x-text="Number(f.jumlah) > 0 ? ('·' + f.jumlah) : 'Tidak Ada'"></span>
                                </span>
                            </template>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-[#C9C5BE]/60">
                        <button type="button" @click="langkah = 2; hitungDurasi();" class="px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all">Lanjut ke Pemilihan Waktu &rarr;</button>
                    </div>
                </div>

                <!-- LANGKAH 2: JAM MULAI, JAM SELESAI & DURASI -->
                <div x-show="langkah === 2" x-cloak class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div @error('jam_mulai') data-field-error="true" @enderror>
                            <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Jam Mulai (WITA) <span class="text-[#BB080B]">*</span></label>
                            <div class="relative">
                                <input
                                    type="text"
                                    name="jam_mulai"
                                    x-ref="jamMulaiInput"
                                    value="{{ $jamMulaiAwal }}"
                                    autocomplete="off"
                                    inputmode="numeric"
                                    maxlength="5"
                                    placeholder="HH:MM"
                                    pattern="([01]\d|2[0-3]):[0-5]\d"
                                    :value="jamMulai"
                                    x-init="window.initTimePicker && window.initTimePicker($el)"
                                    @input="jamMulai = formatJam($event.target.value); $event.target.value = jamMulai; hitungDurasi()"
                                    @change="jamMulai = $event.target.value; hitungDurasi()"
                                    class="w-full rounded-xl border {{ $errors->has('jam_mulai') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white' }} px-4 py-2.5 pr-10 text-xs font-mono text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                >
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-500">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                            </div>
                            <p class="text-[11px] text-neutral-500 mt-1">Format 24 jam (HH:MM). Jam mulai diperbolehkan sejak {{ config('frs.sarpras.jam_buka', '05:00') }} WITA.</p>
                            @error('jam_mulai')
                                <p class="mt-1.5 text-xs font-medium text-[#BB080B]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div @error('jam_selesai') data-field-error="true" @enderror>
                            <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Jam Selesai (WITA) <span class="text-[#BB080B]">*</span></label>
                            <div class="relative">
                                <input
                                    type="text"
                                    name="jam_selesai"
                                    x-ref="jamSelesaiInput"
                                    value="{{ $jamSelesaiAwal }}"
                                    autocomplete="off"
                                    inputmode="numeric"
                                    maxlength="5"
                                    placeholder="HH:MM"
                                    pattern="([01]\d|2[0-3]):[0-5]\d"
                                    :value="jamSelesai"
                                    x-init="window.initTimePicker && window.initTimePicker($el)"
                                    @input="jamSelesai = formatJam($event.target.value); $event.target.value = jamSelesai; hitungDurasi()"
                                    @change="jamSelesai = $event.target.value; hitungDurasi()"
                                    class="w-full rounded-xl border {{ $errors->has('jam_selesai') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white' }} px-4 py-2.5 pr-10 text-xs font-mono text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                >
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-500">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                            </div>
                            <p class="text-[11px] text-neutral-500 mt-1">Format 24 jam (HH:MM). Batas maksimal peminjaman sampai {{ config('frs.sarpras.jam_tutup', '18:00') }} WITA (tanpa batas 4 jam).</p>
                            @error('jam_selesai')
                                <p class="mt-1.5 text-xs font-medium text-[#BB080B]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Ringkasan Durasi (informasi untuk verifikator; tanpa batas maksimal) -->
                    <div @error('durasi_menit') data-field-error="true" @enderror class="p-4 rounded-2xl border" :class="durasiMenit < 30 ? 'bg-[#FDE8E8] border-[#F8B4B4] text-[#BB080B]' : 'bg-[#EAF5ED] border-[#B6DFCA] text-[#1E6B37]'">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs font-bold">Ringkasan durasi yang akan diajukan:</span>
                            <span class="text-sm font-extrabold text-right" x-text="labelDurasi()"></span>
                        </div>
                        <p class="text-[11px] mt-1 opacity-80" x-show="durasiMenit >= 30" x-text="durasiMenit + ' menit total · dinilai petugas saat persetujuan.'"></p>
                        <template x-if="durasiMenit < 30">
                            <p class="text-[11px] mt-1 font-semibold text-[#BB080B]">&times; Durasi minimal peminjaman adalah 30 menit (waktu selesai harus setelah waktu mulai).</p>
                        </template>
                        @error('durasi_menit')
                            <p class="mt-1.5 text-xs font-medium text-[#BB080B]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-between pt-4 border-t border-[#C9C5BE]/60">
                        <button type="button" @click="langkah = 1" class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold hover:bg-[#E8E5DF] transition-all">&larr; Kembali</button>
                        <button type="button" @click="if (durasiMenit >= 30) langkah = 3;" :disabled="durasiMenit < 30" class="px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all disabled:opacity-50">Lanjut ke Keperluan &rarr;</button>
                    </div>
                </div>

                <!-- LANGKAH 3: KEPERLUAN, KATEGORI & BERKAS -->
                <div x-show="langkah === 3" x-cloak class="space-y-6">
                    <div @error('keperluan') data-field-error="true" @enderror>
                        <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Keperluan Peminjaman <span class="text-[#BB080B]">*</span></label>
                        <textarea name="keperluan" x-model="keperluan" rows="3" required placeholder="Jelaskan agenda kegiatan akademik, sidang skripsi, atau seminar yang akan dilaksanakan..." class="w-full rounded-xl border {{ $errors->has('keperluan') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white' }} p-3 text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">{{ $keperluanAwal }}</textarea>
                        @error('keperluan')
                            <p class="mt-1.5 text-xs font-medium text-[#BB080B]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div @error('kategori') data-field-error="true" @enderror>
                            <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Kategori Peminjam <span class="text-[#BB080B]">*</span></label>
                            <div class="flex items-center gap-4 pt-1">
                                <label class="inline-flex items-center gap-2 text-xs text-[#191919] cursor-pointer">
                                    <input type="radio" name="kategori" value="pribadi" x-model="kategori" @checked($kategoriAwal === 'pribadi') class="text-[#BB080B] focus:ring-[#BB080B]">
                                    <span>Perorangan / Pribadi</span>
                                </label>
                                <label class="inline-flex items-center gap-2 text-xs text-[#191919] cursor-pointer">
                                    <input type="radio" name="kategori" value="ormawa" x-model="kategori" @checked($kategoriAwal === 'ormawa') class="text-[#BB080B] focus:ring-[#BB080B]">
                                    <span>Organisasi Mahasiswa (Ormawa)</span>
                                </label>
                            </div>
                            @error('kategori')
                                <p class="mt-1.5 text-xs font-medium text-[#BB080B]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div @error('jumlah_peserta') data-field-error="true" @enderror>
                            <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Perkiraan Jumlah Peserta</label>
                            <input type="number" name="jumlah_peserta" x-model="jumlahPeserta" value="{{ $jumlahPesertaAwal }}" min="1" max="500" placeholder="Contoh: 30" class="w-full rounded-xl border {{ $errors->has('jumlah_peserta') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white' }} px-4 py-2.5 text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                            @error('jumlah_peserta')
                                <p class="mt-1.5 text-xs font-medium text-[#BB080B]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Pilih Ormawa terverifikasi jika Kategori Ormawa -->
                    <div x-show="kategori === 'ormawa'" x-cloak class="space-y-4 p-4 rounded-2xl bg-[#F0EDE8] border border-[#C9C5BE]">
                        <div @error('ormawa_id') data-field-error="true" @enderror @error('nama_organisasi') data-field-error="true" @enderror>
                            <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Organisasi Mahasiswa (Ormawa) <span class="text-[#BB080B]">*</span></label>
                            <select
                                name="ormawa_id"
                                x-model="ormawaId"
                                @change="namaOrganisasi = $event.target.selectedOptions[0]?.dataset?.nama || ''"
                                class="w-full rounded-xl border {{ $errors->hasAny(['ormawa_id', 'nama_organisasi']) ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white' }} px-4 py-2.5 text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                            >
                                <option value="">-- Pilih Ormawa terverifikasi --</option>
                                @foreach(\App\Models\Ormawa::opsiTerverifikasi() as $ormawaId => $ormawaNama)
                                    <option value="{{ $ormawaId }}" data-nama="{{ $ormawaNama }}" @selected((string) old('ormawa_id') === (string) $ormawaId)>{{ $ormawaNama }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="nama_organisasi" :value="namaOrganisasi" value="{{ $namaOrganisasiAwal }}">
                            <p class="mt-1.5 text-[11px] text-neutral-500">Hanya Ormawa dengan SK terverifikasi. Surat pengantar kegiatan tetap wajib diunggah.</p>
                            @error('ormawa_id')
                                <p class="mt-1.5 text-xs font-medium text-[#BB080B]" role="alert">{{ $message }}</p>
                            @enderror
                            @error('nama_organisasi')
                                <p class="mt-1.5 text-xs font-medium text-[#BB080B]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Satu Input Unggah Surat Pengantar Kegiatan (Menyesuaikan Kategori Ormawa / Pribadi) -->
                    <div
                        @if($errors->hasAny(['surat_pengantar', 'surat_pengantar_berkas_id'])) data-field-error="true" @endif
                        :class="kategori === 'ormawa' ? 'p-4 rounded-2xl bg-[#F0EDE8] border' : 'p-4 rounded-2xl bg-white border'"
                        class="{{ $errors->hasAny(['surat_pengantar', 'surat_pengantar_berkas_id']) ? 'border-[#BB080B] bg-[#FDE8E8]/30' : 'border-[#C9C5BE]' }} space-y-3"
                    >
                        <input type="hidden" name="surat_pengantar_berkas_id" :value="suratPengantarTersimpanId" value="{{ $suratTersimpanId }}">

                        <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider">
                            <span x-show="kategori === 'ormawa'">Surat Pengantar Kegiatan (Wajib untuk Ormawa, PDF maks 2 MB) <span class="text-[#BB080B]">*</span></span>
                            <span x-show="kategori !== 'ormawa'" x-cloak>Surat Pengantar / Proposal Kegiatan (Opsional, PDF maks 2 MB)</span>
                        </label>

                        @if($errors->hasAny(['surat_pengantar', 'surat_pengantar_berkas_id']))
                            <div class="rounded-xl border border-[#F8B4B4] bg-[#FDE8E8] px-3.5 py-2.5 text-xs font-medium text-[#BB080B]" role="alert">
                                {{ $errors->first('surat_pengantar') ?: $errors->first('surat_pengantar_berkas_id') }}
                            </div>
                        @endif

                        <div x-show="suratPengantarTersimpanId !== ''" x-cloak class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 rounded-xl border border-[#B6DFCA] bg-[#EAF5ED] px-3.5 py-2.5 text-xs text-[#1E6B37]">
                            <div class="space-y-0.5">
                                <p class="font-bold">
                                    Berkas tersimpan: <span x-text="suratPengantarTersimpanNama"></span>
                                    <span class="font-normal opacity-80" x-show="suratPengantarTersimpanUkuran" x-text="'(' + suratPengantarTersimpanUkuran + ')'"></span>
                                </p>
                                <p class="text-[11px] opacity-90">Berkas sudah tersimpan dan siap digunakan. Unggah berkas baru hanya jika ingin mengganti.</p>
                            </div>
                            <button
                                type="button"
                                @click="suratPengantarTersimpanId = ''; suratPengantarTersimpanNama = ''; suratPengantarTersimpanUkuran = '';"
                                class="self-start sm:self-center px-2.5 py-1 rounded-lg border border-[#B6DFCA] bg-white text-[11px] font-semibold text-[#1E6B37] hover:bg-[#D9EFE1] transition-colors"
                            >
                                Hapus
                            </button>
                        </div>

                        <input
                            type="file"
                            name="surat_pengantar"
                            accept="application/pdf"
                            @change="namaBerkasBaru = $event.target.files?.[0]?.name || ''"
                            :class="kategori === 'ormawa' ? 'file:bg-[#BB080B] file:text-white hover:file:bg-[#990609]' : 'file:bg-[#E8E5DF] file:text-[#191919] hover:file:bg-[#C9C5BE]'"
                            class="w-full text-xs text-neutral-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold"
                        >
                        <p x-show="namaBerkasBaru !== ''" x-cloak class="text-[11px] font-medium text-[#191919]">
                            Berkas dipilih: <span x-text="namaBerkasBaru"></span>
                        </p>
                        <p class="text-[11px] text-neutral-500">Berkas disimpan secara privat dan divalidasi tanda tangan biner (magic bytes).</p>
                    </div>

                    <div class="flex justify-between pt-4 border-t border-[#C9C5BE]/60">
                        <button type="button" @click="langkah = 2" class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold hover:bg-[#E8E5DF] transition-all">&larr; Kembali</button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#990609] transition-all shadow-xs">Kirim Permohonan Reservasi</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
