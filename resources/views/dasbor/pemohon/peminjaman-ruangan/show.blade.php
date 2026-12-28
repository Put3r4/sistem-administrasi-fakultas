<x-layouts.app>
    <x-slot:title>Detail Peminjaman Ruangan {{ $peminjaman->nomor_peminjaman }} - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Peminjaman Ruangan', 'url' => route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan' : 'dasbor.dosen.peminjaman-ruangan')],
            ['label' => $peminjaman->nomor_peminjaman]
        ]
    </x-slot:breadcrumbs>

    @php
        $fasePenggunaan = $peminjaman->fasePenggunaan();
        $bisaUnggahSelfie = $peminjaman->bisaUnggahSelfieSelesai();
        $revisiSelfieSelesai = $peminjaman->catatanRevisiSelfieSelesai();
        $mulaiWita = $peminjaman->waktuMulai('Asia/Makassar');
        $selesaiWita = $peminjaman->waktuSelesai('Asia/Makassar');
        $labelMulaiWita = $mulaiWita->format('d/m/Y H:i').' WITA';
        $labelSelesaiWita = $selesaiWita->format('d/m/Y H:i').' WITA';
        $jamSelesaiWita = $selesaiWita->format('H:i').' WITA';
    @endphp

    <div class="space-y-6">
        <x-stepper-peminjaman-ruangan :peminjaman="$peminjaman" />

        @if($fasePenggunaan !== null)
            <div
                x-data="{
                    fase: @js($fasePenggunaan),
                    revisiFoto: @js((bool) $revisiSelfieSelesai),
                    mulaiMs: {{ $mulaiWita->getTimestampMs() }},
                    selesaiMs: {{ $selesaiWita->getTimestampMs() }},
                    infoWaktu: '',
                    timerId: null,
                    formatDurasi(ms) {
                        const menitTotal = Math.max(1, Math.ceil(ms / 60000));
                        const jam = Math.floor(menitTotal / 60);
                        const mnt = menitTotal % 60;
                        if (jam > 0 && mnt > 0) return jam + ' jam ' + mnt + ' menit';
                        if (jam > 0) return jam + ' jam';
                        return mnt + ' menit';
                    },
                    perbarui() {
                        const kini = Date.now();
                        if (this.revisiFoto) {
                            this.fase = 'perlu_foto_selesai';
                            this.infoWaktu = '';
                            return;
                        }
                        if (kini > this.selesaiMs) {
                            this.fase = 'perlu_foto_selesai';
                            this.infoWaktu = '';
                        } else if (kini >= this.mulaiMs) {
                            this.fase = 'sedang_digunakan';
                            this.infoWaktu = 'Sisa ' + this.formatDurasi(this.selesaiMs - kini);
                        } else {
                            this.fase = 'terjadwal';
                            const selisih = this.mulaiMs - kini;
                            this.infoWaktu = selisih <= 86400000 ? this.formatDurasi(selisih) + ' lagi' : '';
                        }
                    },
                    init() {
                        this.perbarui();
                        this.timerId = setInterval(() => this.perbarui(), 30000);
                    },
                    destroy() {
                        if (this.timerId) clearInterval(this.timerId);
                    }
                }"
                :class="{
                    'bg-status-info-bg border-status-info-border text-status-info': fase === 'terjadwal',
                    'bg-status-success-bg border-status-success-border text-status-success': fase === 'sedang_digunakan',
                    'bg-status-warning-bg border-status-warning-border text-status-warning': fase === 'perlu_foto_selesai',
                }"
                class="p-4 rounded-2xl border flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs"
            >
                <div class="flex flex-wrap items-center gap-2 font-semibold">
                    <span
                        class="w-2.5 h-2.5 rounded-full shrink-0"
                        :class="{
                            'bg-status-info': fase === 'terjadwal',
                            'bg-status-success animate-pulse': fase === 'sedang_digunakan',
                            'bg-status-warning animate-pulse': fase === 'perlu_foto_selesai',
                        }"
                        aria-hidden="true"
                    ></span>
                    <span x-show="fase === 'terjadwal'" @if($fasePenggunaan !== 'terjadwal') x-cloak @endif>
                        Terjadwal · Mulai {{ $labelMulaiWita }}<span x-show="infoWaktu" x-text="' (' + infoWaktu + ')'"></span>
                    </span>
                    <span x-show="fase === 'sedang_digunakan'" @if($fasePenggunaan !== 'sedang_digunakan') x-cloak @endif>
                        Sedang Digunakan · Berakhir {{ $jamSelesaiWita }}<span x-show="infoWaktu" x-text="' (' + infoWaktu + ')'"></span>
                    </span>
                    <span x-show="fase === 'perlu_foto_selesai'" @if($fasePenggunaan !== 'perlu_foto_selesai') x-cloak @endif>
                        {{ $revisiSelfieSelesai ? 'Foto Selesai Perlu Diulang' : 'Waktu Selesai · Perlu Foto Selesai (Berakhir '.$labelSelesaiWita.')' }}
                    </span>
                </div>

                @if($bisaUnggahSelfie)
                    <a
                        href="#seksi-swafoto-selesai"
                        :class="fase === 'perlu_foto_selesai' ? 'bg-milano hover:bg-milano-hover text-white' : 'bg-status-success hover:bg-status-success/90 text-white'"
                        class="min-h-[38px] shrink-0 inline-flex items-center justify-center px-3.5 py-1.5 rounded-xl text-xs font-bold transition-colors self-start sm:self-center"
                    >
                        Unggah Foto Selesai
                    </a>
                @else
                    <button
                        type="button"
                        x-show="fase !== 'terjadwal'"
                        x-cloak
                        @click="window.location.reload()"
                        class="min-h-[38px] shrink-0 inline-flex items-center justify-center px-3.5 py-1.5 rounded-xl bg-milano hover:bg-milano-hover text-white text-xs font-bold transition-colors self-start sm:self-center"
                    >
                        Buka Kamera Swafoto
                    </button>
                @endif
            </div>
        @endif

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#C9C5BE] pb-5">
            <div>
                <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Informasi Reservasi Ruangan</span>
                <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight mt-1 flex items-center gap-3">
                    <span>{{ $peminjaman->nomor_peminjaman }}</span>
                    <x-badge :status="$peminjaman->status?->value ?? (string)$peminjaman->status" :label="$peminjaman->status?->label() ?? ucfirst((string)$peminjaman->status)" :varian="$peminjaman->status?->varianBadge() ?? 'netral'" ukuran="md" />
                </h1>
                <p class="text-xs text-neutral-500 mt-1">Diajukan pada: {{ $peminjaman->created_at ? $peminjaman->created_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i') : '-' }} WITA</p>
            </div>

            <div class="flex items-center gap-2">
                <a 
                    href="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan' : 'dasbor.dosen.peminjaman-ruangan') }}"
                    class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-semibold hover:bg-[#E8E5DF] transition-all"
                >
                    &larr; Kembali ke Daftar
                </a>

                @if($peminjaman->dokumen_id && $peminjaman->dokumen && $peminjaman->dokumen->isSah())
                    <a 
                        href="{{ route('dokumen.unduh', $peminjaman->dokumen_id) }}" 
                        class="px-4 py-2.5 rounded-xl bg-[#1E6B37] text-white text-xs font-bold hover:bg-[#155227] transition-all inline-flex items-center gap-1.5 shadow-xs"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Unduh Lembar Disposisi</span>
                    </a>
                    <a 
                        href="{{ url('/verifikasi/'.$peminjaman->dokumen->token_qr) }}" 
                        target="_blank"
                        class="px-3 py-2.5 rounded-xl border border-[#1E6B37] text-[#1E6B37] bg-white text-xs font-semibold hover:bg-green-50 transition-all inline-flex items-center gap-1"
                    >
                        <span>Verifikasi QR</span>
                    </a>
                @endif

                @can('batalkan', $peminjaman)
                    <form method="POST" action="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan.batalkan' : 'dasbor.dosen.peminjaman-ruangan.batalkan', $peminjaman->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan permohonan reservasi ini?');" class="inline">
                        @csrf
                        <button type="submit" class="px-4 py-2.5 rounded-xl border border-[#F8B4B4] bg-[#FDE8E8] text-[#BB080B] text-xs font-bold hover:bg-[#BB080B] hover:text-white transition-all">
                            Batalkan Permohonan
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        @if(session('status'))
            <x-alert tipe="sukses" :pesan="session('status')" />
        @endif

        @if($peminjaman->status === \App\Enums\StatusPeminjamanRuangan::PerluRevisi)
            <div class="p-4 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] space-y-3">
                <div>
                    <p class="text-xs font-bold">Permohonan perlu revisi berkas</p>
                    <p class="text-xs mt-1 whitespace-pre-line">{{ $peminjaman->alasan_penolakan ?: 'Silakan perbaiki berkas sesuai catatan verifikator.' }}</p>
                </div>
                <form method="POST" action="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan.kirim-ulang' : 'dasbor.dosen.peminjaman-ruangan.kirim-ulang', $peminjaman->id) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    @if($peminjaman->nama_organisasi)
                        <div>
                            <label class="block text-xs font-semibold mb-1">Unggah ulang surat pengantar (opsional bila sudah benar)</label>
                            <input type="file" name="surat_pengantar" accept=".pdf,image/*" class="w-full p-2 rounded-xl border border-[#C9C5BE] bg-white text-xs">
                        </div>
                    @endif
                    <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-bold">
                        Kirim Ulang setelah Perbaikan
                    </button>
                </form>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1">
                <div class="font-bold">Terjadi kesalahan validasi:</div>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Grid 2 Kolom: Rincian Peminjaman (Kiri) & Linimasa Riwayat Status (Kanan) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Kolom Kiri: Rincian Peminjaman (7 Kolom) -->
            <div class="lg:col-span-7 space-y-6">
                <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 shadow-xs space-y-4">
                    <h2 class="text-base font-bold text-[#191919] border-b border-[#C9C5BE] pb-3">Rincian Fasilitas &amp; Waktu</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <span class="text-neutral-500 font-medium block">Ruangan</span>
                            <span class="text-[#191919] font-bold text-sm">{{ $peminjaman->labelRuangan() }}</span>
                            <span class="text-[11px] text-neutral-500 block">Jenis: {{ $peminjaman->ruangan?->jenis?->label() ?? 'Fasilitas' }}</span>
                        </div>

                        <div class="sm:col-span-2">
                            <span class="text-neutral-500 font-medium block">Rentang Waktu Penggunaan</span>
                            <span class="text-[#191919] font-bold text-sm">{{ $peminjaman->labelRentang() }}</span>
                            <span class="text-[11px] text-neutral-500 block">Durasi: {{ $peminjaman->labelDurasi() }}</span>
                        </div>

                        <div>
                            <span class="text-neutral-500 font-medium block">Kategori Peminjam</span>
                            <span class="text-[#191919] font-semibold">{{ $peminjaman->nama_organisasi ? 'Organisasi Mahasiswa (Ormawa)' : 'Perorangan / Pribadi' }}</span>
                            @if($peminjaman->nama_organisasi)
                                <span class="text-[11px] text-[#BB080B] font-bold block">{{ $peminjaman->nama_organisasi }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="pt-3 border-t border-[#C9C5BE]/60 text-xs space-y-1">
                        <span class="text-neutral-500 font-medium block">Keperluan Kegiatan:</span>
                        <p class="text-[#191919] leading-relaxed whitespace-pre-line">{{ $peminjaman->keperluan }}</p>
                    </div>

                    @if(!empty($peminjaman->aset_terlampir))
                        <div class="pt-3 border-t border-[#C9C5BE]/60 text-xs space-y-2">
                            <span class="text-neutral-500 font-medium block">Inventaris Ruangan yang Otomatis Terpinjam:</span>
                            <div class="flex flex-wrap gap-2">
                                @foreach($peminjaman->aset_terlampir as $aset)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-[#F0EDE8] border border-[#C9C5BE] text-[11px] text-[#191919]">
                                        <span class="font-semibold">{{ $aset['nama'] ?? '-' }}</span>
                                        <span class="font-mono font-bold text-[#BB080B]">&times;{{ $aset['jumlah'] ?? 1 }}</span>
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($peminjaman->suratPengantar)
                        <div class="pt-3 border-t border-slate-warm/60 text-xs space-y-2">
                            <span class="text-carbon-muted font-medium block">Berkas Surat Pengantar Kegiatan:</span>
                            <div class="space-y-2 rounded-md border border-slate-subtle bg-carrara/50 p-3 text-carbon-muted">
                                <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                                    <span class="font-medium text-carbon break-all">{{ $peminjaman->suratPengantar->nama_asli }}</span>
                                    <span class="font-mono text-carbon-muted tabular-nums">({{ round($peminjaman->suratPengantar->ukuran / 1024, 1) }} KB)</span>
                                </div>
                                <x-aksi-berkas
                                    :lihat-url="route('berkas.lihat', $peminjaman->suratPengantar->id)"
                                    :unduh-url="route('berkas.unduh', $peminjaman->suratPengantar->id)"
                                    label-lihat="Lihat Berkas"
                                />
                            </div>
                        </div>
                    @endif

                    @if($peminjaman->alasan_penolakan)
                        <div class="p-3.5 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs">
                            <span class="font-bold text-[#BB080B] block">Alasan Penolakan / Pembatalan:</span>
                            <p class="text-neutral-700 mt-0.5">{{ $peminjaman->alasan_penolakan }}</p>
                        </div>
                    @endif
                </div>

                @if(
                    ($peminjaman->user_id === auth()->id() || auth()->user()?->punyaPeran([\App\Enums\PeranKode::SuperAdmin, \App\Enums\PeranKode::AdminFakultas]))
                    && in_array($peminjaman->status, [
                        \App\Enums\StatusPeminjamanRuangan::Disetujui,
                        \App\Enums\StatusPeminjamanRuangan::Digunakan,
                        \App\Enums\StatusPeminjamanRuangan::MenungguVerifikasiSelesai,
                        \App\Enums\StatusPeminjamanRuangan::Selesai,
                    ], true)
                )
                    @php
                        $ruteSelfieSelesai = route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai' : 'dasbor.dosen.peminjaman-ruangan.selfie-selesai', $peminjaman->id);
                        $ruteBatalSelfieSelesai = route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai.batal' : 'dasbor.dosen.peminjaman-ruangan.selfie-selesai.batal', $peminjaman->id);
                    @endphp
                    <div
                        id="seksi-swafoto-selesai"
                        class="scroll-mt-24 bg-white rounded-3xl border border-[#C9C5BE] p-6 shadow-xs space-y-4 text-xs"
                        x-data="{ gantiSelesai: false }"
                    >
                        <div class="border-b border-[#C9C5BE] pb-3 flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-base font-bold text-[#191919]">Verifikasi Swafoto Penggunaan Ruangan</h2>
                            @if($fasePenggunaan === 'sedang_digunakan')
                                <x-badge label="Sedang Digunakan" varian="sukses" ukuran="sm" dot />
                            @elseif($fasePenggunaan === 'perlu_foto_selesai')
                                <x-badge label="Perlu Foto Selesai" varian="peringatan" ukuran="sm" dot />
                            @elseif($fasePenggunaan === 'terjadwal')
                                <x-badge label="Terjadwal" varian="info" ukuran="sm" />
                            @else
                                <x-badge :status="$peminjaman->status->value" :label="$peminjaman->status->label()" :varian="$peminjaman->status->varianBadge()" ukuran="sm" />
                            @endif
                        </div>

                        @if(in_array($peminjaman->status, [\App\Enums\StatusPeminjamanRuangan::Disetujui, \App\Enums\StatusPeminjamanRuangan::Digunakan], true))
                            @if($revisiSelfieSelesai)
                                <div class="p-3.5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] space-y-1">
                                    <span class="font-bold block">Swafoto Selesai Ditolak Petugas — Mohon Ambil Ulang</span>
                                    <p>{{ $revisiSelfieSelesai }}</p>
                                </div>
                            @endif

                            @if($bisaUnggahSelfie)
                                <x-kamera-swafoto
                                    :action="$ruteSelfieSelesai"
                                    tombol="Unggah Swafoto & Selesai Gunakan"
                                    kelas-tombol="bg-[#BB080B] hover:bg-[#990609]"
                                    petunjuk=""
                                />
                            @else
                                <div
                                    class="p-4 rounded-2xl bg-carrara/60 border border-slate-warm text-carbon-body flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                                    x-data="{
                                        sudahWaktunya: false,
                                        mulaiMs: {{ $mulaiWita->getTimestampMs() }},
                                        timerId: null,
                                        init() {
                                            const cek = () => {
                                                if (Date.now() >= this.mulaiMs) {
                                                    this.sudahWaktunya = true;
                                                    if (this.timerId) { clearInterval(this.timerId); this.timerId = null; }
                                                }
                                            };
                                            cek();
                                            this.timerId = setInterval(cek, 30000);
                                        },
                                        destroy() { if (this.timerId) clearInterval(this.timerId); }
                                    }"
                                >
                                    <span class="font-semibold text-carbon">Tersedia mulai {{ $labelMulaiWita }}.</span>
                                    <button
                                        type="button"
                                        x-show="sudahWaktunya"
                                        x-cloak
                                        @click="window.location.reload()"
                                        class="min-h-[38px] shrink-0 px-3.5 py-1.5 rounded-xl bg-milano hover:bg-milano-hover text-white text-xs font-bold transition-colors"
                                    >
                                        Buka Kamera Swafoto
                                    </button>
                                </div>
                            @endif
                        @elseif($peminjaman->status === \App\Enums\StatusPeminjamanRuangan::MenungguVerifikasiSelesai)
                            <div class="p-3.5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00]">
                                Swafoto selesai terunggah · Menunggu verifikasi petugas.
                            </div>

                            @if($peminjaman->selfie_selesai_berkas_id)
                                <div class="p-4 rounded-2xl bg-[#F0EDE8]/40 border border-[#C9C5BE] space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-bold text-[#191919]">Swafoto Selesai Penggunaan Terunggah</span>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <button
                                                type="button"
                                                @click="gantiSelesai = !gantiSelesai"
                                                class="px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-all"
                                                x-text="gantiSelesai ? 'Tutup Form Ganti' : 'Ganti Swafoto Selesai'"
                                            ></button>
                                            <form method="POST" action="{{ $ruteBatalSelfieSelesai }}" onsubmit="return confirm('Batalkan swafoto selesai penggunaan ini agar bisa mengambil ulang foto?');" class="inline">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-xl border border-[#F8B4B4] bg-[#FDE8E8] hover:bg-[#BB080B] hover:text-white text-xs font-semibold text-[#BB080B] transition-all">
                                                    Batalkan Swafoto Selesai
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                                        <a href="{{ route('berkas.lihat', $peminjaman->selfie_selesai_berkas_id) }}" target="_blank" rel="noopener" class="block shrink-0">
                                            <img src="{{ route('berkas.lihat', $peminjaman->selfie_selesai_berkas_id) }}" alt="Swafoto Selesai Penggunaan" class="max-h-40 w-auto rounded-xl border border-[#C9C5BE] bg-white object-contain">
                                        </a>
                                        <x-meta-swafoto :berkas="$peminjaman->selfieSelesai" />
                                    </div>
                                    <div x-show="gantiSelesai" x-cloak class="pt-3 border-t border-[#C9C5BE]">
                                        <x-kamera-swafoto
                                            :action="$ruteSelfieSelesai"
                                            tombol="Simpan Pengganti Swafoto Selesai"
                                            kelas-tombol="bg-[#BB080B] hover:bg-[#990609]"
                                            petunjuk="Ambil swafoto pengganti."
                                        />
                                    </div>
                                </div>
                            @endif
                        @elseif($peminjaman->selfie_selesai_berkas_id)
                            <div class="space-y-1.5">
                                <span class="font-semibold text-[#191919] block">Swafoto Selesai Penggunaan</span>
                                <a href="{{ route('berkas.lihat', $peminjaman->selfie_selesai_berkas_id) }}" target="_blank" rel="noopener" class="block">
                                    <img src="{{ route('berkas.lihat', $peminjaman->selfie_selesai_berkas_id) }}" alt="Swafoto Selesai Penggunaan" class="max-h-44 w-auto rounded-xl border border-[#C9C5BE] bg-[#F0EDE8] object-contain">
                                </a>
                                <x-meta-swafoto :berkas="$peminjaman->selfieSelesai" />
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Kolom Kanan: Linimasa Perubahan Status (5 Kolom) -->
            <div class="lg:col-span-5 space-y-6">
                <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 shadow-xs space-y-4">
                    <h2 class="text-base font-bold text-[#191919] border-b border-[#C9C5BE] pb-3">Riwayat Transisi Status</h2>

                    @if($riwayatStatus->isEmpty())
                        <p class="text-xs text-neutral-500">Belum ada riwayat tercatat.</p>
                    @else
                        <div class="space-y-4 relative before:absolute before:inset-0 before:left-3.5 before:w-0.5 before:bg-[#C9C5BE]/60">
                            @foreach($riwayatStatus as $r)
                                @php
                                    $statusRiwayat = \App\Enums\StatusPeminjamanRuangan::tryFrom((string) $r->ke);
                                @endphp
                                <div class="relative flex items-start gap-3 pl-1">
                                    <div class="w-6 h-6 rounded-full bg-[#F0EDE8] border border-[#C9C5BE] flex items-center justify-center shrink-0 z-10 text-[10px] font-bold text-[#BB080B]">
                                        &bull;
                                    </div>
                                    <div class="text-xs space-y-0.5 flex-1 bg-[#F0EDE8]/40 p-3 rounded-xl border border-[#C9C5BE]/50">
                                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                                            <x-badge :status="$r->ke" :label="$statusRiwayat?->label()" :varian="$statusRiwayat?->varianBadge()" ukuran="sm" />
                                            <span class="text-[10px] text-neutral-500 font-mono">
                                                {{ $r->created_at ? $r->created_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i') : '-' }} WITA
                                            </span>
                                        </div>
                                        <p class="text-neutral-600">{{ $r->catatan ?? '-' }}</p>
                                        <span class="text-[10px] text-neutral-500 block">Oleh: {{ $r->pelaku?->nama ?? 'Sistem' }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
