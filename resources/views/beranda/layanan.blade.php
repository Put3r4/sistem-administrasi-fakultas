<x-layouts.publik>
    <x-slot:title>{{ ($audiensKatalog ?? null) === 'dosen' ? 'Katalog Layanan Dosen & Sarpras FRS UTS' : 'Katalog 13 Layanan Terpadu Fakultas Rekayasa Sistem UTS' }}</x-slot:title>

    @php
        $daftarLayananData = $layananList ?? \App\Models\Layanan::with(['persyaratan', 'jadwal' => fn($q) => $q->where('is_active', true)])->where('is_active', true)->orderBy('urutan')->get();
        $isUserLoggedIn = Auth::check();
        $user = Auth::user();
        $isDosen = isset($audiensKatalog)
            ? $audiensKatalog === 'dosen'
            : ($user && method_exists($user, 'punyaPeran') ? $user->punyaPeran(\App\Enums\PeranKode::Dosen) : false);
        $punyaPintasanSarpras = in_array($audiensKatalog ?? null, ['mahasiswa', 'dosen'], true)
            && $daftarLayananData->where('kelompok', 'fasilitas')->isEmpty();
        $pintasanSarpras = $punyaPintasanSarpras
            ? [
                [
                    'id' => 'pintasan-peminjaman-ruangan',
                    'nama' => 'Peminjaman Ruangan',
                    'deskripsi' => 'Reservasi ruang seminar, laboratorium dasar, dan laboratorium lanjut fakultas.',
                    'rute' => route($isDosen ? 'dasbor.dosen.peminjaman-ruangan' : 'dasbor.mahasiswa.peminjaman-ruangan'),
                ],
                [
                    'id' => 'pintasan-peminjaman-inventaris',
                    'nama' => 'Peminjaman Inventaris',
                    'deskripsi' => 'Peminjaman alat dan perlengkapan sarana prasarana fakultas untuk kegiatan Anda.',
                    'rute' => route($isDosen ? 'dasbor.dosen.peminjaman-inventaris' : 'dasbor.mahasiswa.peminjaman-inventaris'),
                ],
            ]
            : [];
        $kelompokTampil = function ($layananItem) use ($isDosen) {
            if ($isDosen && ($layananItem->kode ?? null) === '05_peminjaman_gedung') {
                return 'fasilitas';
            }

            // Persuratan digabung ke tab Layanan Akademik di katalog.
            if (($layananItem->kelompok ?? null) === 'surat') {
                return 'akademik';
            }

            return $layananItem->kelompok;
        };
        $kelompokTersedia = $daftarLayananData->map($kelompokTampil)->unique()->values()->all();
        $tabKelompok = [
            'akademik' => 'Layanan Akademik',
            'tugas-akhir' => 'Tugas Akhir & Kelulusan',
            'kemahasiswaan' => 'Kemahasiswaan & Ormawa',
            'prestasi' => 'Prestasi',
            'fasilitas' => 'Sarana & Prasarana',
            'dosen' => 'Khusus Dosen',
        ];
        $totalKartu = $daftarLayananData->count() + count($pintasanSarpras);
        $judulKatalog = $isDosen
            ? 'Katalog Layanan Dosen & Sarpras'
            : 'Katalog 13 Layanan Administrasi Terpadu';
        $eyebrowKatalog = $isDosen
            ? 'Ruang Kerja Dosen FRS'
            : 'Portal Pelayanan Publik FRS';
    @endphp

    <div 
        x-data="{
            pencarian: '{{ $kataKunci ?? '' }}',
            kategoriAktif: '{{ $kelompokDipilih ?? 'semua' }}',
            items: {{ Js::from($daftarLayananData->map(function($l) use ($kelompokTampil) {
                return [
                    'id' => $l->id,
                    'kode' => $l->kode,
                    'slug' => $l->slug,
                    'nama' => strtolower($l->nama),
                    'nama_asli' => $l->nama,
                    'deskripsi' => strtolower($l->deskripsi ?? ''),
                    'kelompok' => $kelompokTampil($l),
                    'aktif' => (bool) $l->aktif,
                ];
            })->concat(collect($pintasanSarpras)->map(fn ($p) => [
                'id' => $p['id'],
                'kode' => '',
                'slug' => '',
                'nama' => strtolower($p['nama']),
                'nama_asli' => $p['nama'],
                'deskripsi' => strtolower($p['deskripsi']),
                'kelompok' => 'fasilitas',
                'aktif' => true,
            ]))->values()) }},
            cekTampil(id) {
                const item = this.items.find(i => i.id === id);
                if (!item) return false;
                const matchKategori = (this.kategoriAktif === 'semua') || (item.kelompok === this.kategoriAktif);
                const query = this.pencarian.toLowerCase().trim();
                const matchCari = !query || 
                    item.nama.includes(query) || 
                    item.deskripsi.includes(query) || 
                    item.kode.includes(query);
                return matchKategori && matchCari;
            },
            get jumlahTampil() {
                return this.items.filter(i => {
                    const matchKategori = (this.kategoriAktif === 'semua') || (i.kelompok === this.kategoriAktif);
                    const query = this.pencarian.toLowerCase().trim();
                    const matchCari = !query || 
                        i.nama.includes(query) || 
                        i.deskripsi.includes(query) || 
                        i.kode.includes(query);
                    return matchKategori && matchCari;
                }).length;
            }
        }"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 lg:py-16 space-y-6 sm:space-y-8"
    >
        <!-- Header Katalog -->
        <div class="border-b border-[#C9C5BE] pb-6">
            <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">{{ $eyebrowKatalog }}</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#191919] tracking-tight mt-1">
                {{ $judulKatalog }}
            </h1>
            @if($periodeAktif ?? null)
                <p class="text-xs sm:text-sm font-medium text-[#191919] mt-1">Periode Aktif: {{ $periodeAktif->nama }}</p>
            @endif
        </div>

        <!-- Bar Kontrol: Kolom Cari & Filter Kategori -->
        <div class="bg-white rounded-2xl border border-[#C9C5BE] p-4 sm:p-5 shadow-xs space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <!-- Input Pencarian (Min 44px) -->
                <div class="relative flex-1 max-w-md">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#66625C]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input 
                        type="text" 
                        x-model="pencarian"
                        placeholder="Cari nama layanan atau permohonan..." 
                        class="w-full min-h-[44px] pl-10 pr-4 py-2.5 rounded-xl border border-[#C9C5BE] text-xs sm:text-sm text-[#191919] placeholder:text-[#66625C] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:border-[#BB080B] transition-all bg-[#F0EDE8]/40"
                    >
                </div>

                <!-- Info Jumlah Hasil -->
                <div class="text-xs text-[#66625C] font-medium">
                    Menampilkan <span class="font-bold text-[#191919]" x-text="jumlahTampil">{{ $totalKartu }}</span> dari {{ $totalKartu }} layanan
                </div>
            </div>

            <!-- Tombol Filter Kelompok (Min 44px Touch Target) -->
            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-[#C9C5BE]">
                <button 
                    type="button" 
                    @click="kategoriAktif = 'semua'"
                    :class="kategoriAktif === 'semua' ? 'bg-[#BB080B] text-white font-semibold' : 'bg-[#F0EDE8] text-[#191919] hover:bg-[#E8E5DF]'"
                    class="min-h-[44px] px-3.5 py-2 rounded-xl text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                    Semua Layanan ({{ $totalKartu }})
                </button>
                @foreach($tabKelompok as $kunciKelompok => $labelKelompok)
                    @if(in_array($kunciKelompok, $kelompokTersedia, true) || ($kunciKelompok === 'fasilitas' && $punyaPintasanSarpras))
                        <button 
                            type="button" 
                            @click="kategoriAktif = '{{ $kunciKelompok }}'"
                            :class="kategoriAktif === '{{ $kunciKelompok }}' ? 'bg-[#BB080B] text-white font-semibold' : 'bg-[#F0EDE8] text-[#191919] hover:bg-[#E8E5DF]'"
                            class="min-h-[44px] px-3.5 py-2 rounded-xl text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                            {{ $labelKelompok }}
                        </button>
                    @endif
                @endforeach
            </div>
        </div>

        <!-- Grid Kartu Layanan (rata kiri, tinggi selaras per baris) -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6">
            @foreach($daftarLayananData as $item)
                @php
                    $terbuka = method_exists($item, 'apakahTerbuka') ? $item->apakahTerbuka($periodeAktif) : ($item->aktif ?? true);
                    $ketJadwal = method_exists($item, 'keteranganJadwal') ? $item->keteranganJadwal($periodeAktif) : null;
                @endphp
                <div 
                    x-show="cekTampil({{ $item->id }})"
                    x-transition
                    class="h-full min-w-0 bg-white rounded-2xl border {{ $terbuka ? 'border-[#C9C5BE] hover:border-[#BB080B]' : 'border-neutral-200 opacity-90' }} p-5 sm:p-6 shadow-2xs hover:shadow-xs transition-all flex flex-col"
                >
                    <div class="space-y-4 grow">
                        <!-- Header Kartu: Kategori & status Ditutup (bila berlaku) -->
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-[#BB080B] uppercase tracking-wider">
                                {{ strtoupper(str_replace('-', ' ', $kelompokTampil($item))) }}
                            </span>
                            @unless($terbuka)
                                <x-badge status="netral" label="Ditutup" ukuran="sm" />
                            @endunless
                        </div>

                        <!-- Nama & Deskripsi -->
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-[#191919] leading-snug">
                                {{ $item->nama }}
                            </h3>
                            @if(filled($item->deskripsi))
                                <p class="text-xs text-[#403E3B] mt-2 leading-relaxed line-clamp-3">
                                    {{ $item->deskripsi }}
                                </p>
                            @endif
                        </div>

                        @php
                            $persyaratanKatalog = $item->persyaratan
                                ->reject(fn ($syarat) => ($syarat->kelas_berkas ?? null) === \App\Enums\KelasBerkas::Admin || ($syarat->kelas_berkas ?? null) === 'admin')
                                ->values();
                        @endphp

                        <!-- Metadata Singkat -->
                        <div class="bg-[#F0EDE8]/50 rounded-xl p-3 border border-[#C9C5BE] text-xs space-y-1.5">
                            <div class="flex items-center justify-between">
                                <span class="text-[#66625C]">Target Penerbitan:</span>
                                <span class="font-semibold text-[#191919]">{{ $item->kode_surat_bawaan?->value ? 'Surat '.$item->kode_surat_bawaan->value : 'Dokumen / SK' }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-[#66625C]">Persyaratan Berkas:</span>
                                <span class="font-medium text-[#191919]">
                                    {{ $persyaratanKatalog->count() > 0 ? $persyaratanKatalog->count().' Berkas Wajib/Kondisional' : 'Tanpa Unggahan Berkas' }}
                                </span>
                            </div>
                        </div>

                        <!-- Syarat Ringkas -->
                        <div class="space-y-1">
                            <span class="text-[11px] font-bold text-[#191919] block">Persyaratan:</span>
                            @if($persyaratanKatalog->count() > 0)
                                <ul class="text-[11px] text-[#403E3B] space-y-1 pl-4 list-disc">
                                    @foreach($persyaratanKatalog->take(3) as $syarat)
                                        <li>{{ $syarat->nama_persyaratan }}</li>
                                    @endforeach
                                    @if($persyaratanKatalog->count() > 3)
                                        <li class="text-[#66625C] italic">+ {{ $persyaratanKatalog->count() - 3 }} berkas lainnya</li>
                                    @endif
                                </ul>
                            @else
                                <p class="text-[11px] text-[#66625C] italic">
                                    Verifikasi biodata akademik {{ $isDosen ? 'dosen' : 'mahasiswa' }} otomatis tersinkronisasi dari basis data fakultas.
                                </p>
                            @endif
                        </div>
                    </div>

                    <!-- Tombol Aksi Bawah (Min 44px) -->
                    <div class="pt-4 mt-auto border-t border-[#C9C5BE]">
                        @php
                            $punyaTemplate = $item instanceof \App\Models\Layanan && app(\App\Services\ContohDokumenRegistry::class)->punya($item);
                        @endphp
                        @if($punyaTemplate)
                            <a 
                                href="{{ route('layanan.pratinjau-template', $item->slug) }}" 
                                target="_blank"
                                class="w-full mb-2.5 min-h-[44px] inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-xl border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#F0EDE8] hover:border-[#BB080B] transition-all shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                title="Lihat pratinjau format surat resmi yang akan diterbitkan"
                            >
                                <svg class="w-4 h-4 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <span>Pratinjau Format Dokumen</span>
                            </a>
                        @endif

                        @if(! $isUserLoggedIn)
                            <a 
                                href="{{ route('login') }}" 
                                class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-semibold rounded-xl bg-[#BB080B] text-white hover:bg-[#990609] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] shadow-2xs"
                            >
                                <span>Masuk untuk mengajukan</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </a>
                        @elseif($terbuka)
                            @php
                                if ($isDosen) {
                                    $rutePengajuan = ($item->slug === 'peminjaman-ruangan' || $item->kelompok === 'fasilitas')
                                        ? route('dasbor.dosen.peminjaman-ruangan')
                                        : route('dasbor.dosen.ajukan.buat', $item->slug);
                                } elseif ($item->slug === 'yudisium' || $item->kode === '15_16') {
                                    $rutePengajuan = route('dasbor.mahasiswa.yudisium');
                                } else {
                                    $rutePengajuan = ($item->slug === 'peminjaman-ruangan' || $item->kelompok === 'fasilitas')
                                        ? route('dasbor.mahasiswa.peminjaman-ruangan')
                                        : route('dasbor.mahasiswa.ajukan.buat', $item->slug);
                                }
                            @endphp
                            <a 
                                href="{{ $rutePengajuan }}" 
                                class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-semibold rounded-xl bg-[#BB080B] text-white hover:bg-[#990609] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] shadow-2xs"
                            >
                                <span>Ajukan Sekarang</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </a>
                        @else
                            <button 
                                type="button" 
                                disabled
                                class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-medium rounded-xl bg-neutral-200 text-neutral-500 cursor-not-allowed"
                            >
                                <span>{{ $ketJadwal ?? 'Layanan Ditutup' }}</span>
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach

            @foreach($pintasanSarpras as $pintasan)
                @php
                    $metaFasilitas = $pintasan['id'] === 'pintasan-peminjaman-ruangan'
                        ? [
                            ['label' => 'Cek jadwal', 'nilai' => 'Kalender bentrok otomatis'],
                            ['label' => 'Berkas', 'nilai' => 'Tanpa unggahan awal'],
                          ]
                        : [
                            ['label' => 'Pilih barang', 'nilai' => 'Dari katalog inventaris'],
                            ['label' => 'Serah terima', 'nilai' => 'Selfie saat ambil/kembali'],
                          ];
                    $syaratFasilitas = $pintasan['id'] === 'pintasan-peminjaman-ruangan'
                        ? ['Jadwal tidak bentrok dengan reservasi lain', 'Isi keperluan dan durasi pemakaian', 'Selfie serah terima saat selesai']
                        : ['Pilih item yang tersedia di katalog', 'Isi keperluan dan jangka waktu pinjam', 'Selfie serah terima saat ambil & kembali'];
                @endphp
                <div 
                    x-show="cekTampil('{{ $pintasan['id'] }}')"
                    x-transition
                    class="h-full min-w-0 bg-white rounded-2xl border border-[#C9C5BE] hover:border-[#BB080B] p-5 sm:p-6 shadow-2xs hover:shadow-xs transition-all flex flex-col"
                >
                    <div class="space-y-4 grow">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-[#BB080B] uppercase tracking-wider">FASILITAS</span>
                        </div>
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-[#191919] leading-snug">{{ $pintasan['nama'] }}</h3>
                            <p class="text-xs text-[#403E3B] mt-2 leading-relaxed line-clamp-3">{{ $pintasan['deskripsi'] }}</p>
                        </div>
                        <div class="bg-[#F0EDE8]/50 rounded-xl p-3 border border-[#C9C5BE] text-xs space-y-1.5">
                            @foreach($metaFasilitas as $baris)
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[#66625C] shrink-0">{{ $baris['label'] }}:</span>
                                    <span class="font-semibold text-[#191919] text-right">{{ $baris['nilai'] }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div class="space-y-1">
                            <span class="text-[11px] font-bold text-[#191919] block">Persyaratan:</span>
                            <ul class="text-[11px] text-[#403E3B] space-y-1 pl-4 list-disc">
                                @foreach($syaratFasilitas as $syarat)
                                    <li>{{ $syarat }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    <div class="pt-4 mt-auto border-t border-[#C9C5BE]">
                        <a 
                            href="{{ $pintasan['rute'] }}" 
                            class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-semibold rounded-xl bg-[#BB080B] text-white hover:bg-[#990609] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] shadow-2xs"
                        >
                            <span>Ajukan Sekarang</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Tampilan Keadaan Kosong (Bila Hasil Pencarian Tidak Ada) -->
        <div 
            x-show="jumlahTampil === 0" 
            x-cloak
            class="bg-white rounded-2xl border border-[#C9C5BE] p-8 sm:p-12 text-center max-w-lg mx-auto space-y-3"
        >
            <div class="w-12 h-12 rounded-xl bg-[#E8E5DF] text-[#BB080B] flex items-center justify-center mx-auto">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
            <h3 class="text-base font-bold text-[#191919]">Layanan Tidak Ditemukan</h3>
            <p class="text-xs text-[#66625C]">
                Tidak ada layanan yang sesuai dengan kata kunci &ldquo;<span x-text="pencarian" class="font-medium text-[#191919]"></span>&rdquo;. Silakan coba istilah lain atau hubungi Tata Usaha Fakultas.
            </p>
            <button 
                type="button" 
                @click="pencarian = ''; kategoriAktif = 'semua'"
                class="min-h-[44px] mt-2 inline-flex items-center px-4 py-2 rounded-xl border border-[#C9C5BE] text-xs font-medium text-[#191919] hover:bg-[#E8E5DF] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
            >
                Atur Ulang Pencarian
            </button>
        </div>
    </div>
</x-layouts.publik>
