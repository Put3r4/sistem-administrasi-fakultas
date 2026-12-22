<x-layouts.app>
    <x-slot:title>Pengaturan Periode Akademik & Jadwal Layanan - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Periode Akademik']
        ]
    </x-slot:breadcrumbs>

    @php
        $bisaLihatPenomoran = $bisaLihatPenomoran ?? false;
        $bisaKelolaPenomoran = $bisaKelolaPenomoran ?? false;
        $adaErrorPenomoran = old('kategori_nomor') !== null
            && $errors->hasAny(['tahun_akademik', 'kategori_nomor', 'nomor_terakhir', 'alasan', 'konfirmasi']);
        $tabDiizinkan = $bisaLihatPenomoran
            ? ['periode', 'jadwal', 'agenda', 'penomoran']
            : ['periode', 'jadwal', 'agenda'];
        $tabAwal = $adaErrorPenomoran && $bisaLihatPenomoran
            ? 'penomoran'
            : (in_array(request('tab'), $tabDiizinkan, true) ? request('tab') : 'periode');
    @endphp

    <div 
        class="space-y-6"
        x-data="{
            tabAktif: @js($tabAwal),
            modalTambahPeriode: false,
            modalEditPeriode: false,
            modalAturJadwal: false,
            modalAgenda: false,
            periodeEdit: {
                id: null,
                nama: '',
                tahun_mulai: 2026,
                tahun_selesai: 2027,
                semester: 'ganjil',
                tanggal_mulai: '',
                tanggal_selesai: '',
                is_active: false
            },
            jadwalForm: {
                layanan_id: '',
                layanan_nama: '',
                tanggal_buka: '',
                tanggal_tutup: '',
                is_active: true
            },
            agendaForm: {
                id: null,
                judul: '',
                kategori: 'perkuliahan',
                tanggal_mulai: '',
                tanggal_selesai: '',
                deskripsi: '',
                urutan: 1
            },
            bukaEditPeriode(p) {
                this.periodeEdit = {
                    id: p.id,
                    nama: p.nama,
                    tahun_mulai: p.tahun_mulai,
                    tahun_selesai: p.tahun_selesai,
                    semester: p.semester,
                    tanggal_mulai: p.tanggal_mulai ? p.tanggal_mulai.substring(0, 10) : '',
                    tanggal_selesai: p.tanggal_selesai ? p.tanggal_selesai.substring(0, 10) : '',
                    is_active: Boolean(p.is_active)
                };
                this.modalEditPeriode = true;
            },
            bukaAturJadwal(layananId, layananNama, jadwalData) {
                this.jadwalForm.layanan_id = layananId;
                this.jadwalForm.layanan_nama = layananNama;
                if (jadwalData) {
                    this.jadwalForm.tanggal_buka = jadwalData.tanggal_buka ? jadwalData.tanggal_buka.substring(0, 16) : '';
                    this.jadwalForm.tanggal_tutup = jadwalData.tanggal_tutup ? jadwalData.tanggal_tutup.substring(0, 16) : '';
                    this.jadwalForm.is_active = Boolean(jadwalData.is_active);
                } else {
                    this.jadwalForm.tanggal_buka = '{{ now()->format('Y-m-d\TH:i') }}';
                    this.jadwalForm.tanggal_tutup = '{{ now()->addMonths(1)->format('Y-m-d\TH:i') }}';
                    this.jadwalForm.is_active = true;
                }
                this.modalAturJadwal = true;
            },
            bukaDatetimeTampil() {
                const cocok = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec(String(this.jadwalForm.tanggal_buka || ''));
                return cocok ? `${cocok[3]}/${cocok[2]}/${cocok[1]} ${cocok[4]}:${cocok[5]}` : '';
            },
            tutupDatetimeTampil() {
                const cocok = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec(String(this.jadwalForm.tanggal_tutup || ''));
                return cocok ? `${cocok[3]}/${cocok[2]}/${cocok[1]} ${cocok[4]}:${cocok[5]}` : '';
            },
            aturDatetimeTampil(field, val) {
                const cocok = /^(\d{2})\/(\d{2})\/(\d{4})\s+(\d{2}):(\d{2})$/.exec(String(val || '').trim());
                this.jadwalForm[field] = cocok ? `${cocok[3]}-${cocok[2]}-${cocok[1]}T${cocok[4]}:${cocok[5]}` : '';
            },
            bukaTambahAgenda() {
                this.agendaForm = {
                    id: null,
                    judul: '',
                    kategori: 'perkuliahan',
                    tanggal_mulai: '',
                    tanggal_selesai: '',
                    deskripsi: '',
                    urutan: 1
                };
                this.modalAgenda = true;
            },
            bukaEditAgenda(a) {
                this.agendaForm = {
                    id: a.id,
                    judul: a.judul,
                    kategori: a.kategori,
                    tanggal_mulai: a.tanggal_mulai ? a.tanggal_mulai.substring(0, 10) : '',
                    tanggal_selesai: a.tanggal_selesai ? a.tanggal_selesai.substring(0, 10) : '',
                    deskripsi: a.deskripsi || '',
                    urutan: a.urutan || 1
                };
                this.modalAgenda = true;
            },
            modalKonfirmasi: false,
            ringkasanKonfirmasi: '',
            aksiKonfirmasi: '',
            kataKonfirmasi: '',
            bukaKonfirmasi(aksi, ringkasan) {
                this.aksiKonfirmasi = aksi;
                this.ringkasanKonfirmasi = ringkasan;
                this.kataKonfirmasi = '';
                this.modalKonfirmasi = true;
            }
        }"
    >
        <!-- Judul Halaman -->
        <x-judul-halaman 
            :judul="$bisaUbah ? 'Pengaturan Periode Akademik & Jadwal Layanan' : 'Pemantauan Periode Akademik'"
        >
        </x-judul-halaman>

        <!-- Banner Otorisasi / Peringatan -->
        @if(! $bisaUbah)
            <div class="p-4 rounded-2xl bg-[#FFF8E6] border border-[#FEE685] flex items-start gap-3">
                <svg class="w-5 h-5 text-[#B45309] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div class="text-xs text-[#78350F]">
                    <span class="font-bold block">Mode Pemantauan (Hanya Lihat):</span>
                    <span>Anda berada dalam mode peninjauan. Perubahan konfigurasi periode akademik, jadwal operasional layanan, dan penomoran surat memerlukan otorisasi Dekan, Admin Fakultas, atau Super Admin.</span>
                </div>
            </div>
        @endif

        @if (session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5ED] border border-[#B6DFCA] text-xs text-[#1E6B37] font-medium flex items-center gap-2.5">
                <svg class="w-4 h-4 text-[#1E6B37] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] space-y-1 text-xs text-[#BB080B]">
                <span class="font-bold block">Terdapat Kesalahan:</span>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Panel Filter Periode Aktif -->
        <div class="bg-white rounded-2xl border border-[#C9C5BE] p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="p-2.5 rounded-xl bg-[#BB080B]/10 text-[#BB080B]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                <div>
                    <span class="text-[11px] font-bold text-neutral-500 uppercase tracking-wider block">Periode Aktif Saat Ini</span>
                    <div class="flex items-center gap-2 mt-0.5">
                        <span class="text-sm font-extrabold text-[#191919]">{{ $periodeAktif?->nama ?? 'Belum Ada Periode Aktif' }}</span>
                        @if($periodeAktif)
                            <x-badge status="sukses" label="AKTIF BERJALAN" ukuran="sm" />
                        @endif
                    </div>
                </div>
            </div>

            <!-- Form Pilih Periode yang Sedang Dilihat -->
            <form method="GET" class="flex items-center gap-2">
                <input type="hidden" name="tab" :value="tabAktif">
                <label for="pilih_periode" class="text-xs font-semibold text-neutral-600 whitespace-nowrap">Tampilkan Data Periode:</label>
                <select 
                    id="pilih_periode" 
                    name="periode_id" 
                    onchange="this.form.submit()"
                    class="rounded-xl border border-[#C9C5BE] bg-white px-3 py-1.5 text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                >
                    @foreach($semuaPeriode as $p)
                        <option value="{{ $p->id }}" @selected($periodeDipilih && $periodeDipilih->id === $p->id)>
                            {{ $p->nama }} {{ $p->is_active ? '(Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        <!-- Navigasi Tab -->
        <div role="tablist" aria-label="Bagian Pengaturan Periode Akademik" class="flex flex-wrap items-center justify-center gap-2 border-b border-[#C9C5BE] pb-2">
            <button 
                type="button"
                role="tab"
                :aria-selected="tabAktif === 'periode'"
                @click="tabAktif = 'periode'"
                :class="tabAktif === 'periode' ? 'bg-[#BB080B] text-white font-semibold' : 'bg-white border border-[#C9C5BE] text-[#191919] hover:bg-[#E8E5DF]'"
                class="min-h-[40px] px-4 py-2 rounded-xl text-xs transition-colors focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
            >
                Daftar Periode Akademik
            </button>
            <button 
                type="button"
                role="tab"
                :aria-selected="tabAktif === 'jadwal'"
                @click="tabAktif = 'jadwal'"
                :class="tabAktif === 'jadwal' ? 'bg-[#BB080B] text-white font-semibold' : 'bg-white border border-[#C9C5BE] text-[#191919] hover:bg-[#E8E5DF]'"
                class="min-h-[40px] px-4 py-2 rounded-xl text-xs transition-colors focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
            >
                Jadwal Operasional Layanan
            </button>
            <button 
                type="button"
                role="tab"
                :aria-selected="tabAktif === 'agenda'"
                @click="tabAktif = 'agenda'"
                :class="tabAktif === 'agenda' ? 'bg-[#BB080B] text-white font-semibold' : 'bg-white border border-[#C9C5BE] text-[#191919] hover:bg-[#E8E5DF]'"
                class="min-h-[40px] px-4 py-2 rounded-xl text-xs transition-colors focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
            >
                Agenda Kalender Resmi
            </button>
            @if($bisaLihatPenomoran)
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tabAktif === 'penomoran'"
                    @click="tabAktif = 'penomoran'"
                    :class="tabAktif === 'penomoran' ? 'bg-[#BB080B] text-white font-semibold' : 'bg-white border border-[#C9C5BE] text-[#191919] hover:bg-[#E8E5DF]'"
                    class="min-h-[40px] px-4 py-2 rounded-xl text-xs transition-colors focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                >
                    Penomoran Surat
                </button>
            @endif
        </div>

        <!-- TAB 1: DAFTAR PERIODE AKADEMIK -->
        <div x-show="tabAktif === 'periode'" class="space-y-4">
            @php
                $namaRutePeriode = request()->route()?->getName() ?? 'dasbor.dekan.periode-akademik';
            @endphp
            <div class="space-y-4">
                <div class="bg-white rounded-2xl border border-[#C9C5BE] p-3">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 px-1 mb-2">Tahun Akademik</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($daftarTahun as $tahun)
                            <a
                                href="{{ route($namaRutePeriode, ['tahun' => $tahun, 'tab' => 'periode']) }}"
                                class="rounded-xl px-3 py-2 text-xs font-semibold {{ (int) $tahunDipilih === (int) $tahun ? 'bg-[#BB080B] text-white' : 'bg-[#F0EDE8] text-[#191919] hover:bg-[#E8E5DF]' }}"
                            >
                                {{ $tahun }}/{{ $tahun + 1 }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-4">
                    @foreach (['ganjil' => 'Ganjil', 'genap' => 'Genap'] as $kodeSemester => $labelSemester)
                        @php
                            $periodeSemester = $periodePadaTahun->firstWhere('semester', $kodeSemester);
                            $namaPeriode = $periodeSemester->nama ?? ($labelSemester.' '.$tahunDipilih.'/'.($tahunDipilih + 1));
                            $nomorLanjut = $nomorBerikutnyaPerTahun[$tahunDipilih] ?? ['permohonan' => '0001', 'peminjaman' => '0001', 'keuangan' => '0001'];
                            $nomorLanjutPermohonan = is_array($nomorLanjut) ? ($nomorLanjut['permohonan'] ?? '0001') : $nomorLanjut;
                            $nomorLanjutPeminjaman = is_array($nomorLanjut) ? ($nomorLanjut['peminjaman'] ?? '0001') : $nomorLanjut;
                            $nomorLanjutKeuangan = is_array($nomorLanjut) ? ($nomorLanjut['keuangan'] ?? '0001') : $nomorLanjut;
                            $tahunSama = $periodeAktif && (int) $periodeAktif->tahun_mulai === (int) $tahunDipilih;
                            $dariPeriode = $periodeAktif?->nama ?? 'belum ada';
                            $ringkasan = $tahunSama
                                ? "Periode berjalan berubah dari {$dariPeriode} ke {$namaPeriode}. Tahun akademik tetap {$tahunDipilih}/".($tahunDipilih + 1).". Nomor surat dilanjutkan. Surat berikutnya memakai nomor {$nomorLanjutPermohonan} (Layanan Permohonan), {$nomorLanjutPeminjaman} (Peminjaman), dan {$nomorLanjutKeuangan} (Kwitansi Keuangan). Surat yang sudah terbit tidak diubah."
                                : "Periode berjalan berubah dari {$dariPeriode} ke {$namaPeriode}. Tahun akademik berganti ke {$tahunDipilih}/".($tahunDipilih + 1).". Nomor surat pada tahun akademik baru dimulai dari {$nomorLanjutPermohonan} (Layanan Permohonan), {$nomorLanjutPeminjaman} (Peminjaman), dan {$nomorLanjutKeuangan} (Kwitansi Keuangan). Surat tahun akademik sebelumnya tidak diubah.";
                        @endphp
                        <section class="bg-white rounded-2xl border border-[#C9C5BE] p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-sm font-bold text-[#191919]">{{ $labelSemester }} {{ $tahunDipilih }}/{{ $tahunDipilih + 1 }}</h3>
                                    <p class="text-[11px] text-neutral-500">Rentang tanggal semester {{ strtolower($labelSemester) }}.</p>
                                </div>
                                @if($periodeSemester?->is_active)
                                    <x-badge status="sukses" label="AKTIF BERJALAN" ukuran="sm" />
                                @elseif($periodeSemester)
                                    <x-badge status="netral" label="TIDAK AKTIF" ukuran="sm" />
                                @else
                                    <x-badge status="netral" label="BELUM DIATUR" ukuran="sm" />
                                @endif
                            </div>

                            @if($bisaUbah && ! $periodeSemester?->is_active)
                                <p class="text-xs leading-relaxed text-[#78350F] bg-[#FFF8E6] border border-[#FEE685] rounded-xl p-3">{{ $ringkasan }}</p>
                            @endif

                            @if($periodeSemester)
                                <p class="text-xs text-[#191919]">
                                    {{ $periodeSemester->tanggal_mulai?->format('d/m/Y') }} s.d. {{ $periodeSemester->tanggal_selesai?->format('d/m/Y') }}
                                </p>
                                @if($bisaUbah)
                                    <form method="POST" action="{{ route('dasbor.periode-akademik.update', $periodeSemester->id) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="nama" value="{{ $periodeSemester->nama }}">
                                        <input type="hidden" name="tahun_mulai" value="{{ $periodeSemester->tahun_mulai }}">
                                        <input type="hidden" name="tahun_selesai" value="{{ $periodeSemester->tahun_selesai }}">
                                        <input type="hidden" name="semester" value="{{ $periodeSemester->semester }}">
                                        <input type="hidden" name="is_active" value="{{ $periodeSemester->is_active ? 1 : 0 }}">
                                        <div>
                                            <label class="block font-semibold text-[#191919] mb-1">Tanggal Mulai</label>
                                            <input type="text" name="tanggal_mulai" value="{{ $periodeSemester->tanggal_mulai?->format('Y-m-d') }}" x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el)" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-[#191919] mb-1">Tanggal Selesai</label>
                                            <input type="text" name="tanggal_selesai" value="{{ $periodeSemester->tanggal_selesai?->format('Y-m-d') }}" x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el)" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                        </div>
                                        <div class="sm:col-span-2 flex flex-wrap items-center justify-end gap-2">
                                            <button type="submit" class="px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white text-[#191919] font-semibold">Simpan Rentang</button>
                                            @if(! $periodeSemester->is_active)
                                                <button
                                                    type="button"
                                                    @click="bukaKonfirmasi('{{ route('dasbor.periode-akademik.aktifkan', $periodeSemester->id) }}', @js($ringkasan))"
                                                    class="px-3 py-1.5 rounded-xl bg-[#1E6B37] text-white font-semibold"
                                                >
                                                    Jadikan Periode Berjalan
                                                </button>
                                            @endif
                                        </div>
                                    </form>
                                @endif
                            @elseif($bisaUbah)
                                <form method="POST" action="{{ route('dasbor.periode-akademik.store') }}" class="space-y-3 text-xs" x-data="{ jadikanAktif: false }">
                                    @csrf
                                    <input type="hidden" name="nama" value="{{ $namaPeriode }}">
                                    <input type="hidden" name="tahun_mulai" value="{{ $tahunDipilih }}">
                                    <input type="hidden" name="tahun_selesai" value="{{ $tahunDipilih + 1 }}">
                                    <input type="hidden" name="semester" value="{{ $kodeSemester }}">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block font-semibold text-[#191919] mb-1">Tanggal Mulai</label>
                                            <input type="text" name="tanggal_mulai" x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el)" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-[#191919] mb-1">Tanggal Selesai</label>
                                            <input type="text" name="tanggal_selesai" x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el)" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                        </div>
                                    </div>
                                    <label class="flex items-center gap-2 font-semibold text-[#191919]">
                                        <input type="checkbox" name="is_active" value="1" x-model="jadikanAktif" class="rounded border-[#C9C5BE] text-[#BB080B] focus:ring-[#BB080B]">
                                        <span>Tetapkan sebagai periode berjalan</span>
                                    </label>
                                    <div x-show="jadikanAktif" x-cloak class="rounded-xl border border-[#FEE685] bg-[#FFF8E6] p-3 space-y-2">
                                        <p class="text-[#78350F]">{{ $ringkasan }}</p>
                                        <label class="block font-semibold text-[#191919]">Ketik KONFIRMASI</label>
                                        <input type="text" name="konfirmasi" :required="jadikanAktif" autocomplete="off" class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                    </div>
                                    <div class="flex justify-end">
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-[#BB080B] text-white font-semibold">Simpan {{ $labelSemester }}</button>
                                    </div>
                                </form>
                            @else
                                <p class="text-xs text-neutral-500">Semester ini belum memiliki rentang tanggal.</p>
                            @endif
                        </section>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- TAB 2: JADWAL OPERASIONAL LAYANAN -->
        <div x-show="tabAktif === 'jadwal'" class="space-y-4">
            <div class="bg-white rounded-2xl border border-[#C9C5BE] p-4 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-[#191919]">Matriks Jadwal Buka/Tutup Layanan (Periode: {{ $periodeDipilih?->nama ?? '-' }})</h3>
                    <p class="text-xs text-neutral-500">Layanan yang menyatakan <code>butuh_periode = true</code> wajib memiliki jadwal operasional yang terbuka.</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-[#C9C5BE] overflow-hidden">
                <table class="w-full text-xs text-left">
                    <thead class="bg-[#F0EDE8] border-b border-[#C9C5BE] text-[#191919] font-bold">
                        <tr>
                            <th class="px-4 py-3">Nama Layanan</th>
                            <th class="px-4 py-3">Jenis Dokumen</th>
                            <th class="px-4 py-3">Kebutuhan Periode</th>
                            <th class="px-4 py-3">Status Operasional</th>
                            <th class="px-4 py-3">Rentang Jadwal (WITA)</th>
                            @if($bisaUbah)
                                <th class="px-4 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C9C5BE]/60">
                        @foreach($layananList as $layanan)
                            @php
                                $jadwal = $jadwalMap->get($layanan->id);
                                $terbuka = $layanan->apakahTerbuka($periodeDipilih);
                            @endphp
                            <tr class="hover:bg-[#F0EDE8]/30 transition-colors">
                                <td class="px-4 py-3.5 font-bold text-[#191919]">{{ $layanan->nama }}</td>
                                <td class="px-4 py-3.5 font-mono text-xs text-neutral-600">{{ $layanan->kode_surat_bawaan?->value ? 'Surat ' . $layanan->kode_surat_bawaan->value : 'Dokumen / SK' }}</td>
                                <td class="px-4 py-3.5">
                                    @if($layanan->butuh_periode)
                                        <span class="px-2 py-0.5 rounded bg-[#FFF0F0] text-[#BB080B] font-semibold text-[11px] border border-[#F8B4B4]">Wajib Terjadwal</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-neutral-100 text-neutral-600 text-[11px]">Selalu Terbuka</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    @if($terbuka)
                                        <x-badge status="sukses" label="DIBUKA" ukuran="sm" />
                                    @else
                                        <x-badge status="netral" label="DITUTUP" ukuran="sm" />
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 font-mono text-[11px]">
                                    @if($jadwal)
                                        {{ $jadwal->tanggal_buka?->setTimezone('Asia/Makassar')->format('d/m/Y H:i') }} s.d. {{ $jadwal->tanggal_tutup?->setTimezone('Asia/Makassar')->format('d/m/Y H:i') }}
                                    @else
                                        <span class="text-neutral-400 italic">Belum diatur</span>
                                    @endif
                                </td>
                                @if($bisaUbah)
                                    <td class="px-4 py-3.5 text-right">
                                        <button 
                                            type="button" 
                                            @click="bukaAturJadwal({{ $layanan->id }}, '{{ addslashes($layanan->nama) }}', {{ Js::from($jadwal) }})"
                                            class="px-2.5 py-1 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-[#191919] font-medium text-[11px]"
                                        >
                                            Atur Jadwal
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 3: AGENDA KALENDER RESMI -->
        <div x-show="tabAktif === 'agenda'" class="space-y-4">
            <div class="bg-white rounded-2xl border border-[#C9C5BE] p-4 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-[#191919]">Agenda Kalender Akademik (Periode: {{ $periodeDipilih?->nama ?? '-' }})</h3>
                    <p class="text-xs text-neutral-500">Agenda ini disinkronkan secara otomatis ke halaman publik <code>/kalender-akademik</code>.</p>
                </div>
                @if($bisaUbah && $periodeDipilih)
                    <button 
                        type="button" 
                        @click="bukaTambahAgenda()"
                        class="px-3.5 py-1.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold flex items-center gap-1.5 shadow-2xs"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Agenda</span>
                    </button>
                @endif
            </div>

            <div class="bg-white rounded-2xl border border-[#C9C5BE] overflow-hidden">
                <table class="w-full text-xs text-left">
                    <thead class="bg-[#F0EDE8] border-b border-[#C9C5BE] text-[#191919] font-bold">
                        <tr>
                            <th class="px-4 py-3">Rentang Tanggal</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Judul Agenda</th>
                            <th class="px-4 py-3">Status Kegiatan</th>
                            @if($bisaUbah)
                                <th class="px-4 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C9C5BE]/60">
                        @forelse($agendaList as $agenda)
                            <tr class="hover:bg-[#F0EDE8]/30 transition-colors">
                                <td class="px-4 py-3.5 font-mono text-[11px]">
                                    {{ $agenda->tanggal_mulai?->format('d/m/Y') }} s.d. {{ $agenda->tanggal_selesai?->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-3.5 capitalize font-medium">{{ $agenda->kategori }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="font-bold text-[#191919] block">{{ $agenda->judul }}</span>
                                    @if($agenda->deskripsi)
                                        <span class="text-[11px] text-neutral-500 block mt-0.5">{{ $agenda->deskripsi }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    @php
                                        $stripAgenda = match ($agenda->status_kegiatan) {
                                            'berlangsung' => 'bg-[#BB080B]',
                                            'akan_datang' => 'bg-[#C9C5BE]',
                                            default => 'bg-[#66625C]',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center gap-2 text-xs text-[#403E3B]">
                                        <span class="w-1.5 h-4 {{ $stripAgenda }} shrink-0" aria-hidden="true"></span>
                                        <span class="font-mono text-[11px]">{{ $agenda->tanggal_mulai?->diffForHumans() }}</span>
                                    </span>
                                </td>
                                @if($bisaUbah)
                                    <td class="px-4 py-3.5 text-right space-x-1.5 whitespace-nowrap">
                                        <button 
                                            type="button" 
                                            @click="bukaEditAgenda({{ Js::from($agenda) }})"
                                            class="px-2.5 py-1 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-[#191919] font-medium text-[11px]"
                                        >
                                            Ubah
                                        </button>
                                        <form method="POST" action="{{ route('dasbor.agenda-kalender.destroy', $agenda->id) }}" class="inline" onsubmit="return confirm('Hapus agenda ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button 
                                                type="submit" 
                                                class="px-2.5 py-1 rounded-lg border border-[#BB080B]/40 bg-white hover:bg-[#FFF0F0] text-[#BB080B] font-medium text-[11px]"
                                            >
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $bisaUbah ? 5 : 4 }}" class="px-4 py-8 text-center text-neutral-500">
                                    Belum ada agenda pada periode akademik ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($bisaLihatPenomoran)
            <!-- TAB 4: PENOMORAN SURAT -->
            @include('dasbor.periode-akademik._tab-penomoran')
        @endif

        @if($bisaUbah)
            <!-- MODAL KONFIRMASI PERIODE BERJALAN -->
            <div x-show="modalKonfirmasi" x-cloak class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
                <div class="fixed inset-0 bg-black/40 backdrop-blur-xs" @click="modalKonfirmasi = false"></div>
                <div class="relative min-h-screen flex items-center justify-center p-4">
                    <form method="POST" :action="aksiKonfirmasi" class="relative bg-white rounded-3xl max-w-lg w-full p-6 shadow-xl space-y-4 text-xs">
                        @csrf
                        <div class="flex items-center justify-between border-b border-[#C9C5BE] pb-3">
                            <h3 class="text-base font-bold text-[#191919]">Konfirmasi Periode Berjalan</h3>
                            <button type="button" @click="modalKonfirmasi = false" class="text-neutral-400 hover:text-neutral-600">&times;</button>
                        </div>
                        <p class="text-[#191919] leading-relaxed" x-text="ringkasanKonfirmasi"></p>
                        <div>
                            <label class="block font-semibold text-[#191919] mb-1">Ketik KONFIRMASI</label>
                            <input type="text" name="konfirmasi" x-model="kataKonfirmasi" required autocomplete="off" class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#C9C5BE]">
                            <button type="button" @click="modalKonfirmasi = false" class="px-4 py-2 rounded-xl border border-[#C9C5BE] text-[#191919]">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#1E6B37] text-white font-semibold" :disabled="kataKonfirmasi !== 'KONFIRMASI'">Aktifkan Periode</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- MODAL ATUR JADWAL LAYANAN -->
            <div x-show="modalAturJadwal" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
                <div class="fixed inset-0 bg-black/40 backdrop-blur-xs" @click="modalAturJadwal = false"></div>
                <div class="relative min-h-screen flex items-center justify-center p-4">
                    <div class="relative bg-white rounded-3xl max-w-lg w-full p-6 shadow-xl space-y-4">
                        <div class="flex items-center justify-between border-b border-[#C9C5BE] pb-3">
                            <div>
                                <h3 class="text-base font-bold text-[#191919]">Atur Jadwal Buka/Tutup Layanan</h3>
                                <p class="text-xs text-[#BB080B] font-semibold" x-text="jadwalForm.layanan_nama"></p>
                            </div>
                            <button @click="modalAturJadwal = false" class="text-neutral-400 hover:text-neutral-600">&times;</button>
                        </div>
                        <form method="POST" :action="'/dasbor/periode-akademik/{{ $periodeDipilih?->id }}/jadwal'" class="space-y-4 text-xs">
                            @csrf
                            <input type="hidden" name="layanan_id" :value="jadwalForm.layanan_id">
                            <div>
                                <label class="block font-semibold text-[#191919] mb-1">Tanggal &amp; Jam Buka Operasional (WITA, 24 Jam) *</label>
                                <div class="relative">
                                    <input
                                        type="text"
                                        name="tanggal_buka"
                                        :value="bukaDatetimeTampil()"
                                        x-init="window.initDateTimePicker && window.initDateTimePicker($el)"
                                        @input="aturDatetimeTampil('tanggal_buka', $el.value)"
                                        @change="aturDatetimeTampil('tanggal_buka', $el.value)"
                                        required
                                        autocomplete="off"
                                        class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs font-mono focus:ring-2 focus:ring-[#BB080B] focus:outline-none"
                                    >
                                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-500">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <label class="block font-semibold text-[#191919] mb-1">Tanggal &amp; Jam Tutup Operasional (WITA, 24 Jam) *</label>
                                <div class="relative">
                                    <input
                                        type="text"
                                        name="tanggal_tutup"
                                        :value="tutupDatetimeTampil()"
                                        x-init="window.initDateTimePicker && window.initDateTimePicker($el)"
                                        @input="aturDatetimeTampil('tanggal_tutup', $el.value)"
                                        @change="aturDatetimeTampil('tanggal_tutup', $el.value)"
                                        required
                                        autocomplete="off"
                                        class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs font-mono focus:ring-2 focus:ring-[#BB080B] focus:outline-none"
                                    >
                                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-500">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 pt-2">
                                <input type="checkbox" id="jadwal_aktif" name="is_active" value="1" x-model="jadwalForm.is_active" class="rounded border-[#C9C5BE] text-[#BB080B] focus:ring-[#BB080B]">
                                <label for="jadwal_aktif" class="font-semibold text-[#191919]">Jadwal aktif berlaku</label>
                            </div>
                            <div class="flex items-center justify-end gap-2 pt-4 border-t border-[#C9C5BE]">
                                <button type="button" @click="modalAturJadwal = false" class="px-4 py-2 rounded-xl border border-[#C9C5BE] text-[#191919]">Batal</button>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#BB080B] text-white font-semibold">Simpan Jadwal</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- MODAL TAMBAH/EDIT AGENDA -->
            <div x-show="modalAgenda" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
                <div class="fixed inset-0 bg-black/40 backdrop-blur-xs" @click="modalAgenda = false"></div>
                <div class="relative min-h-screen flex items-center justify-center p-4">
                    <div class="relative bg-white rounded-3xl max-w-lg w-full p-6 shadow-xl space-y-4">
                        <div class="flex items-center justify-between border-b border-[#C9C5BE] pb-3">
                            <h3 class="text-base font-bold text-[#191919]" x-text="agendaForm.id ? 'Ubah Agenda Kalender' : 'Tambah Agenda Kalender'"></h3>
                            <button @click="modalAgenda = false" class="text-neutral-400 hover:text-neutral-600">&times;</button>
                        </div>
                        <form method="POST" :action="'/dasbor/periode-akademik/{{ $periodeDipilih?->id }}/agenda'" class="space-y-4 text-xs">
                            @csrf
                            <input type="hidden" name="agenda_id" :value="agendaForm.id">
                            <div>
                                <label class="block font-semibold text-[#191919] mb-1">Judul Agenda *</label>
                                <input type="text" name="judul" x-model="agendaForm.judul" required placeholder="Contoh: Masa Pendaftaran Cuti Akademik" class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#191919] mb-1">Kategori Agenda *</label>
                                <select name="kategori" x-model="agendaForm.kategori" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                    <option value="perkuliahan">Perkuliahan</option>
                                    <option value="administrasi">Administrasi / Persuratan</option>
                                    <option value="evaluasi">Evaluasi / Ujian</option>
                                    <option value="yudisium">Yudisium & Kelulusan</option>
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-[#191919] mb-1">Tanggal Mulai *</label>
                                    <input type="text" name="tanggal_mulai" x-model="agendaForm.tanggal_mulai" x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el)" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[#191919] mb-1">Tanggal Selesai *</label>
                                    <input type="text" name="tanggal_selesai" x-model="agendaForm.tanggal_selesai" x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el)" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block font-semibold text-[#191919] mb-1">Deskripsi Tambahan</label>
                                <textarea name="deskripsi" x-model="agendaForm.deskripsi" rows="3" placeholder="Keterangan singkat kegiatan..." class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none"></textarea>
                            </div>
                            <div class="flex items-center justify-end gap-2 pt-4 border-t border-[#C9C5BE]">
                                <button type="button" @click="modalAgenda = false" class="px-4 py-2 rounded-xl border border-[#C9C5BE] text-[#191919]">Batal</button>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#BB080B] text-white font-semibold">Simpan Agenda</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-layouts.app>
