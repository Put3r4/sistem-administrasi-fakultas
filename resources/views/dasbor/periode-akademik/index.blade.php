<x-layouts.app>
    <x-slot:title>Pengaturan Periode Akademik & Jadwal Layanan - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Periode Akademik']
        ]
    </x-slot:breadcrumbs>

    <div 
        class="space-y-6"
        x-data="{
            tabAktif: 'periode',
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
            }
        }"
    >
        <!-- Judul Halaman -->
        <x-judul-halaman 
            :judul="$bisaUbah ? 'Pengaturan Periode Akademik & Jadwal Layanan' : 'Pemantauan Periode Akademik'" 
            deskripsi="Kelola masa aktif perkuliahan, rentang operasional jadwal layanan, dan agenda kalender resmi fakultas."
        >
            <x-slot:aksi>
                @if($bisaUbah)
                    <button 
                        type="button" 
                        @click="modalTambahPeriode = true"
                        class="px-4 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs flex items-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Periode Baru</span>
                    </button>
                @endif
            </x-slot:aksi>
        </x-judul-halaman>

        <!-- Banner Otorisasi / Peringatan -->
        @if(! $bisaUbah)
            <div class="p-4 rounded-2xl bg-[#FFF8E6] border border-[#FEE685] flex items-start gap-3">
                <svg class="w-5 h-5 text-[#B45309] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div class="text-xs text-[#78350F]">
                    <span class="font-bold block">Mode Pemantauan (Hanya Lihat):</span>
                    <span>Anda berada dalam mode peninjauan. Perubahan konfigurasi periode akademik dan jadwal operasional layanan memerlukan otorisasi Dekan Fakultas atau Super Administrator.</span>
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
        <div class="flex flex-wrap items-center justify-center gap-2 border-b border-[#C9C5BE] pb-2">
            <button 
                type="button" 
                @click="tabAktif = 'periode'"
                :class="tabAktif === 'periode' ? 'bg-[#BB080B] text-white font-semibold' : 'bg-white border border-[#C9C5BE] text-[#191919] hover:bg-[#E8E5DF]'"
                class="px-4 py-2 rounded-xl text-xs transition-colors focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
            >
                Daftar Periode Akademik
            </button>
            <button 
                type="button" 
                @click="tabAktif = 'jadwal'"
                :class="tabAktif === 'jadwal' ? 'bg-[#BB080B] text-white font-semibold' : 'bg-white border border-[#C9C5BE] text-[#191919] hover:bg-[#E8E5DF]'"
                class="px-4 py-2 rounded-xl text-xs transition-colors focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
            >
                Jadwal Operasional Layanan
            </button>
            <button 
                type="button" 
                @click="tabAktif = 'agenda'"
                :class="tabAktif === 'agenda' ? 'bg-[#BB080B] text-white font-semibold' : 'bg-white border border-[#C9C5BE] text-[#191919] hover:bg-[#E8E5DF]'"
                class="px-4 py-2 rounded-xl text-xs transition-colors focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
            >
                Agenda Kalender Resmi
            </button>
        </div>

        <!-- TAB 1: DAFTAR PERIODE AKADEMIK -->
        <div x-show="tabAktif === 'periode'" class="space-y-4">
            <div class="bg-white rounded-2xl border border-[#C9C5BE] overflow-hidden">
                <table class="w-full text-xs text-left">
                    <thead class="bg-[#F0EDE8] border-b border-[#C9C5BE] text-[#191919] font-bold">
                        <tr>
                            <th class="px-4 py-3">Nama Periode</th>
                            <th class="px-4 py-3">Semester</th>
                            <th class="px-4 py-3">Tahun Akademik</th>
                            <th class="px-4 py-3">Rentang Tanggal</th>
                            <th class="px-4 py-3">Status</th>
                            @if($bisaUbah)
                                <th class="px-4 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C9C5BE]/60">
                        @forelse($semuaPeriode as $p)
                            <tr class="hover:bg-[#F0EDE8]/30 transition-colors">
                                <td class="px-4 py-3.5 font-bold text-[#191919]">
                                    {{ $p->nama }}
                                </td>
                                <td class="px-4 py-3.5 capitalize">{{ $p->semester }}</td>
                                <td class="px-4 py-3.5">{{ $p->tahun_mulai }} / {{ $p->tahun_selesai }}</td>
                                <td class="px-4 py-3.5">
                                    {{ $p->tanggal_mulai ? $p->tanggal_mulai->format('d/m/Y') : '-' }} s.d. {{ $p->tanggal_selesai ? $p->tanggal_selesai->format('d/m/Y') : '-' }}
                                </td>
                                <td class="px-4 py-3.5">
                                    @if($p->is_active)
                                        <x-badge status="sukses" label="AKTIF" ukuran="sm" />
                                    @else
                                        <x-badge status="netral" label="TIDAK AKTIF" ukuran="sm" />
                                    @endif
                                </td>
                                @if($bisaUbah)
                                    <td class="px-4 py-3.5 text-right space-x-1.5">
                                        @if(! $p->is_active)
                                            <form method="POST" action="{{ route('dasbor.periode-akademik.aktifkan', $p->id) }}" class="inline">
                                                @csrf
                                                <button 
                                                    type="submit" 
                                                    class="px-2.5 py-1 rounded-lg bg-[#1E6B37] hover:bg-[#154B26] text-white font-semibold text-[11px] transition-all"
                                                >
                                                    Aktifkan
                                                </button>
                                            </form>
                                        @endif
                                        <button 
                                            type="button" 
                                            @click="bukaEditPeriode({{ Js::from($p) }})"
                                            class="px-2.5 py-1 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-[#191919] font-medium text-[11px]"
                                        >
                                            Ubah
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $bisaUbah ? 6 : 5 }}" class="px-4 py-8 text-center text-neutral-500">
                                    Belum ada data periode akademik. Silakan tambahkan periode baru.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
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
                                    @if($agenda->status_kegiatan === 'berlangsung')
                                        <x-badge status="sukses" label="Sedang Berlangsung" ukuran="sm" />
                                    @elseif($agenda->status_kegiatan === 'akan_datang')
                                        <x-badge status="info" label="Akan Datang" ukuran="sm" />
                                    @else
                                        <x-badge status="netral" label="Selesai" ukuran="sm" />
                                    @endif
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

        @if($bisaUbah)
            <!-- MODAL TAMBAH PERIODE -->
            <div x-show="modalTambahPeriode" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
                <div class="fixed inset-0 bg-black/40 backdrop-blur-xs" @click="modalTambahPeriode = false"></div>
                <div class="relative min-h-screen flex items-center justify-center p-4">
                    <div class="relative bg-white rounded-3xl max-w-lg w-full p-6 shadow-xl space-y-4">
                        <div class="flex items-center justify-between border-b border-[#C9C5BE] pb-3">
                            <h3 class="text-base font-bold text-[#191919]">Tambah Periode Akademik Baru</h3>
                            <button @click="modalTambahPeriode = false" class="text-neutral-400 hover:text-neutral-600">&times;</button>
                        </div>
                        <form method="POST" action="{{ route('dasbor.periode-akademik.store') }}" class="space-y-4 text-xs">
                            @csrf
                            <div>
                                <label class="block font-semibold text-[#191919] mb-1">Nama Periode *</label>
                                <input type="text" name="nama" placeholder="Contoh: 2026/2027 Ganjil" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-[#191919] mb-1">Tahun Mulai *</label>
                                    <input type="number" name="tahun_mulai" value="2026" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[#191919] mb-1">Tahun Selesai *</label>
                                    <input type="number" name="tahun_selesai" value="2027" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block font-semibold text-[#191919] mb-1">Semester *</label>
                                <select name="semester" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                    <option value="ganjil">Ganjil</option>
                                    <option value="genap">Genap</option>
                                    <option value="pendek">Pendek</option>
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-[#191919] mb-1">Tanggal Mulai *</label>
                                    <input type="date" name="tanggal_mulai" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[#191919] mb-1">Tanggal Selesai *</label>
                                    <input type="date" name="tanggal_selesai" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                </div>
                            </div>
                            <div class="flex items-center gap-2 pt-2">
                                <input type="checkbox" id="tambah_is_active" name="is_active" value="1" class="rounded border-[#C9C5BE] text-[#BB080B] focus:ring-[#BB080B]">
                                <label for="tambah_is_active" class="font-semibold text-[#191919]">Tetapkan sebagai periode aktif sekarang</label>
                            </div>
                            <div class="flex items-center justify-end gap-2 pt-4 border-t border-[#C9C5BE]">
                                <button type="button" @click="modalTambahPeriode = false" class="px-4 py-2 rounded-xl border border-[#C9C5BE] text-[#191919]">Batal</button>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#BB080B] text-white font-semibold">Simpan Periode</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- MODAL EDIT PERIODE -->
            <div x-show="modalEditPeriode" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
                <div class="fixed inset-0 bg-black/40 backdrop-blur-xs" @click="modalEditPeriode = false"></div>
                <div class="relative min-h-screen flex items-center justify-center p-4">
                    <div class="relative bg-white rounded-3xl max-w-lg w-full p-6 shadow-xl space-y-4">
                        <div class="flex items-center justify-between border-b border-[#C9C5BE] pb-3">
                            <h3 class="text-base font-bold text-[#191919]">Ubah Periode Akademik</h3>
                            <button @click="modalEditPeriode = false" class="text-neutral-400 hover:text-neutral-600">&times;</button>
                        </div>
                        <form method="POST" :action="'/dasbor/periode-akademik/' + periodeEdit.id" class="space-y-4 text-xs">
                            @csrf
                            @method('PUT')
                            <div>
                                <label class="block font-semibold text-[#191919] mb-1">Nama Periode *</label>
                                <input type="text" name="nama" x-model="periodeEdit.nama" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-[#191919] mb-1">Tahun Mulai *</label>
                                    <input type="number" name="tahun_mulai" x-model="periodeEdit.tahun_mulai" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[#191919] mb-1">Tahun Selesai *</label>
                                    <input type="number" name="tahun_selesai" x-model="periodeEdit.tahun_selesai" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block font-semibold text-[#191919] mb-1">Semester *</label>
                                <select name="semester" x-model="periodeEdit.semester" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                    <option value="ganjil">Ganjil</option>
                                    <option value="genap">Genap</option>
                                    <option value="pendek">Pendek</option>
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-[#191919] mb-1">Tanggal Mulai *</label>
                                    <input type="date" name="tanggal_mulai" x-model="periodeEdit.tanggal_mulai" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[#191919] mb-1">Tanggal Selesai *</label>
                                    <input type="date" name="tanggal_selesai" x-model="periodeEdit.tanggal_selesai" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                </div>
                            </div>
                            <div class="flex items-center gap-2 pt-2">
                                <input type="checkbox" id="edit_is_active" name="is_active" value="1" x-model="periodeEdit.is_active" class="rounded border-[#C9C5BE] text-[#BB080B] focus:ring-[#BB080B]">
                                <label for="edit_is_active" class="font-semibold text-[#191919]">Periode aktif berjalan</label>
                            </div>
                            <div class="flex items-center justify-end gap-2 pt-4 border-t border-[#C9C5BE]">
                                <button type="button" @click="modalEditPeriode = false" class="px-4 py-2 rounded-xl border border-[#C9C5BE] text-[#191919]">Batal</button>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#BB080B] text-white font-semibold">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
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
                                <label class="block font-semibold text-[#191919] mb-1">Waktu Buka Operasional (WITA) *</label>
                                <input type="datetime-local" name="tanggal_buka" x-model="jadwalForm.tanggal_buka" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#191919] mb-1">Waktu Tutup Operasional (WITA) *</label>
                                <input type="datetime-local" name="tanggal_tutup" x-model="jadwalForm.tanggal_tutup" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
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
                                    <input type="date" name="tanggal_mulai" x-model="agendaForm.tanggal_mulai" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[#191919] mb-1">Tanggal Selesai *</label>
                                    <input type="date" name="tanggal_selesai" x-model="agendaForm.tanggal_selesai" required class="w-full rounded-xl border border-[#C9C5BE] px-3.5 py-2 text-xs focus:ring-2 focus:ring-[#BB080B] focus:outline-none">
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
