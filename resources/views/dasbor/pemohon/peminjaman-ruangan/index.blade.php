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
            ])->values()->all(),
        ])->all();
    @endphp
    <div class="space-y-8" x-data="{
        langkah: 1,
        ruanganId: '{{ $ruangans->first()?->id ?? 1 }}',
        ruanganNama: '{{ $ruangans->first()?->nama ?? '' }}',
        fasilitasPerRuangan: {{ json_encode($petaFasilitasRuangan) }},
        get fasilitasTerpilih() {
            return this.fasilitasPerRuangan[String(this.ruanganId)] || [];
        },
        tanggal: '{{ now('Asia/Makassar')->addDay()->toDateString() }}',
        jamMulai: '09:00',
        jamSelesai: '11:00',
        keperluan: '',
        jumlahPeserta: '',
        kategori: 'pribadi',
        namaOrganisasi: '',
        durasiMenit: 120,

        formatJam(nilai) {
            const digit = String(nilai).replace(/\D/g, '').slice(0, 4);
            return digit.length <= 2 ? digit : digit.slice(0, 2) + ':' + digit.slice(2);
        },

        jamValid(jam) {
            return /^([01]\d|2[0-3]):[0-5]\d$/.test(jam);
        },

        hitungDurasi() {
            if (!this.jamValid(this.jamMulai) || !this.jamValid(this.jamSelesai)) {
                this.durasiMenit = 0;
                return;
            }
            const [mH, mM] = this.jamMulai.split(':').map(Number);
            const [sH, sM] = this.jamSelesai.split(':').map(Number);
            const totalM = (sH * 60 + sM) - (mH * 60 + mM);
            this.durasiMenit = totalM > 0 ? totalM : 0;
        },

        pilihSlot(detail) {
            this.ruanganId = detail.ruangan_id;
            this.tanggal = detail.tanggal;
            this.jamMulai = detail.jam_mulai;
            this.jamSelesai = detail.jam_selesai;
            this.hitungDurasi();
            this.langkah = 2;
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
                <p class="text-xs sm:text-sm text-neutral-600 mt-1">
                    Ajukan reservasi peminjaman ruang seminar fakultas dan laboratorium komputer secara online tanpa tumpang tindih jadwal.
                </p>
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

        @if($errors->any())
            <x-alert tipe="bahaya" judul="Terdapat kendala pada pengajuan:">
                <ul class="list-disc pl-5 space-y-1 text-xs">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <!-- KALENDER KETERSEDIAAN VISUAL M4-2 -->
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-[#191919] flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#BB080B]"></span>
                    Kalender Ketersediaan Ruangan (Klik Slot Kosong untuk Memesan)
                </h2>
            </div>
            <x-kalender-ruangan :daftar-ruangan="$ruangans" :peran="$peran" :interaktif="true" />
        </div>

        <!-- FORMULIR WIZARD 3 LANGKAH -->
        <div id="form-wizard-peminjaman" class="bg-white rounded-3xl border border-[#C9C5BE] p-6 lg:p-8 shadow-xs space-y-6">
            <div class="border-b border-[#C9C5BE] pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-[#191919]">Formulir Reservasi Ruangan</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Lengkapi 3 langkah mudah berikut untuk mengajukan permohonan peminjaman.</p>
                </div>

                <!-- Indikator Stepper -->
                <div class="flex items-center gap-2">
                    <button type="button" @click="langkah = 1" :class="langkah === 1 ? 'bg-[#BB080B] text-white font-bold' : 'bg-[#F0EDE8] text-[#191919]'" class="px-3 py-1 rounded-lg text-xs transition-colors">1. Ruangan &amp; Tgl</button>
                    <span class="text-neutral-400">&rarr;</span>
                    <button type="button" @click="langkah = 2" :class="langkah === 2 ? 'bg-[#BB080B] text-white font-bold' : 'bg-[#F0EDE8] text-[#191919]'" class="px-3 py-1 rounded-lg text-xs transition-colors">2. Waktu &amp; Durasi</button>
                    <span class="text-neutral-400">&rarr;</span>
                    <button type="button" @click="langkah = 3" :class="langkah === 3 ? 'bg-[#BB080B] text-white font-bold' : 'bg-[#F0EDE8] text-[#191919]'" class="px-3 py-1 rounded-lg text-xs transition-colors">3. Keperluan &amp; Berkas</button>
                </div>
            </div>

            <form method="POST" action="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan.store' : 'dasbor.dosen.peminjaman-ruangan.store') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <!-- LANGKAH 1: PILIH RUANGAN & TANGGAL -->
                <div x-show="langkah === 1" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Pilih Ruangan Resmi <span class="text-[#BB080B]">*</span></label>
                            <select name="ruangan_id" x-model="ruanganId" class="w-full rounded-xl border border-[#C9C5BE] bg-white px-4 py-2.5 text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                                @foreach($ruangans as $r)
                                    <option value="{{ $r->id }}">{{ $r->nama }} ({{ $r->jenis?->label() ?? 'Fasilitas' }})</option>
                                @endforeach
                            </select>
                            <p class="text-[11px] text-neutral-500 mt-1">Hanya ruangan berstatus aktif dalam master data yang dapat dipesan.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Tanggal Penggunaan <span class="text-[#BB080B]">*</span></label>
                            <input type="text" name="tanggal_pinjam" x-model="tanggal" x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el, { minDate: 'today' })" class="w-full rounded-xl border border-[#C9C5BE] bg-white px-4 py-2.5 text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                            <p class="text-[11px] text-neutral-500 mt-1">Tanggal peminjaman tidak boleh di masa lampau.</p>
                        </div>
                    </div>

                    <!-- Preview Barang di Dalam Ruangan yang Otomatis Ikut Terpinjam -->
                    <div class="p-4 rounded-2xl bg-[#F0EDE8]/70 border border-[#C9C5BE] space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-[#191919]">Inventaris di Dalam Ruangan (Otomatis Terpinjam Bersama Ruangan)</span>
                            <span class="text-[11px] font-mono text-[#BB080B] font-semibold" x-text="fasilitasTerpilih.length + ' jenis aset'"></span>
                        </div>
                        <template x-if="fasilitasTerpilih.length === 0">
                            <p class="text-[11px] text-neutral-500">Tidak ada daftar inventaris khusus yang terpasang di ruangan ini.</p>
                        </template>
                        <div class="flex flex-wrap gap-2" x-show="fasilitasTerpilih.length > 0">
                            <template x-for="(f, idx) in fasilitasTerpilih" :key="idx">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-white border border-[#C9C5BE] text-[11px] text-[#191919]">
                                    <span class="font-semibold" x-text="f.nama"></span>
                                    <span class="font-mono font-bold text-[#BB080B]" x-text="Number(f.jumlah) > 0 ? ('×' + f.jumlah) : 'Tidak Ada'"></span>
                                </span>
                            </template>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-[#C9C5BE]/60">
                        <button type="button" @click="langkah = 2; hitungDurasi();" class="px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all">Lanjut ke Pemilihan Waktu &rarr;</button>
                    </div>
                </div>

                <!-- LANGKAH 2: JAM MULAI, JAM SELESAI & DURASI -->
                <div x-show="langkah === 2" class="space-y-6" style="display: none;">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Jam Mulai (WITA) <span class="text-[#BB080B]">*</span></label>
                            <div class="relative">
                                <input type="text" name="jam_mulai" autocomplete="off" inputmode="numeric" maxlength="5" placeholder="HH:MM" pattern="([01]\d|2[0-3]):[0-5]\d" :value="jamMulai" x-init="window.initTimePicker && window.initTimePicker($el)" @input="jamMulai = formatJam($event.target.value); $event.target.value = jamMulai; hitungDurasi()" class="w-full rounded-xl border border-[#C9C5BE] bg-white px-4 py-2.5 pr-10 text-xs font-mono text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-500">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                            </div>
                            <p class="text-[11px] text-neutral-500 mt-1">Format 24 jam (HH:MM). Jam buka operasional: 08:00 WITA.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Jam Selesai (WITA) <span class="text-[#BB080B]">*</span></label>
                            <div class="relative">
                                <input type="text" name="jam_selesai" autocomplete="off" inputmode="numeric" maxlength="5" placeholder="HH:MM" pattern="([01]\d|2[0-3]):[0-5]\d" :value="jamSelesai" x-init="window.initTimePicker && window.initTimePicker($el)" @input="jamSelesai = formatJam($event.target.value); $event.target.value = jamSelesai; hitungDurasi()" class="w-full rounded-xl border border-[#C9C5BE] bg-white px-4 py-2.5 pr-10 text-xs font-mono text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-500">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                            </div>
                            <p class="text-[11px] text-neutral-500 mt-1">Format 24 jam (HH:MM). Jam tutup operasional: 17:00 WITA.</p>
                        </div>
                    </div>

                    <!-- Perhitungan Durasi Otomatis -->
                    <div class="p-4 rounded-2xl border" :class="durasiMenit > 240 || durasiMenit < 30 ? 'bg-[#FDE8E8] border-[#F8B4B4] text-[#BB080B]' : 'bg-[#EAF5ED] border-[#B6DFCA] text-[#1E6B37]'">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold">Durasi Reservasi Dihitung:</span>
                            <span class="text-sm font-extrabold" x-text="durasiMenit + ' Menit (' + (durasiMenit / 60).toFixed(1) + ' Jam)'"></span>
                        </div>
                        <template x-if="durasiMenit > 240">
                            <p class="text-[11px] mt-1 font-semibold text-[#BB080B]">&times; Durasi melebihi batas maksimal 4 jam (240 menit). Silakan perpendek rentang waktu.</p>
                        </template>
                        <template x-if="durasiMenit < 30">
                            <p class="text-[11px] mt-1 font-semibold text-[#BB080B]">&times; Durasi minimal peminjaman adalah 30 menit.</p>
                        </template>
                    </div>

                    <div class="flex justify-between pt-4 border-t border-[#C9C5BE]/60">
                        <button type="button" @click="langkah = 1" class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold hover:bg-[#E8E5DF] transition-all">&larr; Kembali</button>
                        <button type="button" @click="if (durasiMenit >= 30 && durasiMenit <= 240) langkah = 3;" :disabled="durasiMenit < 30 || durasiMenit > 240" class="px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all disabled:opacity-50">Lanjut ke Keperluan &rarr;</button>
                    </div>
                </div>

                <!-- LANGKAH 3: KEPERLUAN, KATEGORI & BERKAS -->
                <div x-show="langkah === 3" class="space-y-6" style="display: none;">
                    <div>
                        <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Keperluan Peminjaman <span class="text-[#BB080B]">*</span></label>
                        <textarea name="keperluan" x-model="keperluan" rows="3" required placeholder="Jelaskan agenda kegiatan akademik, sidang skripsi, atau seminar yang akan dilaksanakan..." class="w-full rounded-xl border border-[#C9C5BE] bg-white p-3 text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"></textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Kategori Peminjam <span class="text-[#BB080B]">*</span></label>
                            <div class="flex items-center gap-4 pt-1">
                                <label class="inline-flex items-center gap-2 text-xs text-[#191919] cursor-pointer">
                                    <input type="radio" name="kategori" value="pribadi" x-model="kategori" class="text-[#BB080B] focus:ring-[#BB080B]">
                                    <span>Perorangan / Pribadi</span>
                                </label>
                                <label class="inline-flex items-center gap-2 text-xs text-[#191919] cursor-pointer">
                                    <input type="radio" name="kategori" value="ormawa" x-model="kategori" class="text-[#BB080B] focus:ring-[#BB080B]">
                                    <span>Organisasi Mahasiswa (Ormawa)</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Perkiraan Jumlah Peserta</label>
                            <input type="number" name="jumlah_peserta" x-model="jumlahPeserta" min="1" max="500" placeholder="Contoh: 30" class="w-full rounded-xl border border-[#C9C5BE] bg-white px-4 py-2.5 text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                        </div>
                    </div>

                    <!-- Input Nama Ormawa jika Kategori Ormawa -->
                    <div x-show="kategori === 'ormawa'" class="space-y-4 p-4 rounded-2xl bg-[#F0EDE8] border border-[#C9C5BE]">
                        <div>
                            <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Nama Ormawa / Lembaga Kegiatan <span class="text-[#BB080B]">*</span></label>
                            <input type="text" name="nama_organisasi" x-model="namaOrganisasi" placeholder="Contoh: BEM FRS, Himpunan Mahasiswa Informatika (HMIF), DPM FRS" class="w-full rounded-xl border border-[#C9C5BE] bg-white px-4 py-2.5 text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-2">Surat Pengantar Kegiatan (Wajib untuk Ormawa, PDF maks 2 MB) <span class="text-[#BB080B]">*</span></label>
                            <input type="file" name="surat_pengantar" accept="application/pdf" class="w-full text-xs text-neutral-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#BB080B] file:text-white hover:file:bg-[#990609]">
                            <p class="text-[11px] text-neutral-500 mt-1">Berkas disimpan secara privat dan divalidasi tanda tangan biner (magic bytes).</p>
                        </div>
                    </div>

                    <!-- Unggah Opsional jika Pribadi -->
                    <div x-show="kategori === 'pribadi'" class="space-y-2">
                        <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider">Surat Pengantar / Proposal Kegiatan (Opsional, PDF maks 2 MB)</label>
                        <input type="file" name="surat_pengantar" accept="application/pdf" class="w-full text-xs text-neutral-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#E8E5DF] file:text-[#191919] hover:file:bg-[#C9C5BE]">
                    </div>

                    <div class="flex justify-between pt-4 border-t border-[#C9C5BE]/60">
                        <button type="button" @click="langkah = 2" class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold hover:bg-[#E8E5DF] transition-all">&larr; Kembali</button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#990609] transition-all shadow-xs">Kirim Permohonan Reservasi</button>
                    </div>
                </div>
            </form>
        </div>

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
                    <p class="text-xs text-neutral-500">Gunakan kalender dan formulir di atas untuk mengajukan peminjaman ruangan pertama Anda.</p>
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
                                        {{ $p->ruangan?->nama ?? '-' }}
                                    </td>
                                    <td class="p-3.5">
                                        <div class="font-medium">{{ $p->tanggal_pinjam ? $p->tanggal_pinjam->format('d/m/Y') : '-' }}</div>
                                        <div class="text-[11px] text-neutral-500 font-mono">{{ substr($p->jam_mulai, 0, 5) }} - {{ substr($p->jam_selesai, 0, 5) }} WITA ({{ $p->durasi_menit }} mnt)</div>
                                    </td>
                                    <td class="p-3.5 max-w-xs truncate" title="{{ $p->keperluan }}">
                                        {{ Str::limit($p->keperluan, 45) }}
                                        @if($p->nama_organisasi)
                                            <span class="block text-[10px] text-neutral-500 font-medium">Ormawa: {{ $p->nama_organisasi }}</span>
                                        @endif
                                    </td>
                                    <td class="p-3.5 text-center">
                                        <x-badge :status="$p->status?->value ?? (string)$p->status" :label="$p->status?->label() ?? ucfirst((string)$p->status)" :varian="$p->status?->varianBadge() ?? 'netral'" ukuran="sm" />
                                    </td>
                                    <td class="p-3.5 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <!-- Tautan Detail -->
                                            <a 
                                                href="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan.show' : 'dasbor.dosen.peminjaman-ruangan.show', $p->id) }}"
                                                class="px-2.5 py-1 rounded-lg border border-[#C9C5BE] bg-white text-xs font-semibold hover:bg-[#E8E5DF] transition-all"
                                            >
                                                Detail
                                            </a>

                                            <!-- Tombol Unduh Disposisi (Hanya bila Disetujui & Dokumen Sah) -->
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

                                            <!-- Tombol Batalkan (Hanya Diajukan) -->
                                            @if($p->status === \App\Enums\StatusPeminjamanRuangan::Diajukan)
                                                <form method="POST" action="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan.batalkan' : 'dasbor.dosen.peminjaman-ruangan.batalkan', $p->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan permohonan reservasi ruangan {{ $p->nomor_peminjaman }}?');" class="inline">
                                                    @csrf
                                                    <button type="submit" class="px-2.5 py-1 rounded-lg border border-[#F8B4B4] bg-[#FDE8E8] text-[#BB080B] text-xs font-semibold hover:bg-[#BB080B] hover:text-white transition-all">
                                                        Batalkan
                                                    </button>
                                                </form>
                                            @endif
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
    </div>
</x-layouts.app>
