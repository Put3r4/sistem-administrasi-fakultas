<x-layouts.app>
    <x-slot:title>Manajemen Jabatan Dosen - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Jabatan Dosen']
        ]
    </x-slot:breadcrumbs>

    @php
        $jenisList = [
            \App\Enums\JenisJabatan::Kaprodi->value => [
                'kode' => \App\Enums\JenisJabatan::Kaprodi->value,
                'judul' => 'Ketua Program Studi (Kaprodi)',
                'deskripsi' => 'Pimpinan akademik dan operasional program studi.',
                'ikon' => 'stempel',
            ],
            \App\Enums\JenisJabatan::Sekprodi->value => [
                'kode' => \App\Enums\JenisJabatan::Sekprodi->value,
                'judul' => 'Sekretaris Program Studi (Sekprodi)',
                'deskripsi' => 'Pengelolaan kurikulum dan kelayakan administratif prodi.',
                'ikon' => 'dokumen',
            ],
            \App\Enums\JenisJabatan::KepalaLab->value => [
                'kode' => \App\Enums\JenisJabatan::KepalaLab->value,
                'judul' => 'Kepala Laboratorium (Kepala Lab)',
                'deskripsi' => 'Penanggung jawab fasilitas sarana dan riset lab fakultas.',
                'ikon' => 'ruangan',
            ],
        ];

        $tabs = $prodis->map(fn($p) => [
            'id' => 'tab-' . strtolower($p->kode),
            'label' => $p->nama . ' (' . $p->kode . ')',
        ])->all();

        $dosenOptions = $daftarDosenAktif->map(function ($d) {
            $terverifikasi = ! is_null($d->diverifikasi_pada) || ($d->status_akun?->value ?? $d->status_akun) === 'aktif';
            $jabList = $d->jabatanAktif->map(function ($j) {
                $lbl = $j->jenis instanceof \App\Enums\JenisJabatan ? $j->jenis->label() : (string) $j->jenis;

                return $lbl . ($j->prodi?->kode ? ' ' . $j->prodi->kode : '');
            })->all();
            if ($d->profilDosen?->is_pembimbing_akademik) {
                $jabList[] = 'PA';
            }
            $prodiKode = $d->profilDosen?->prodi?->kode ?? 'FRS';
            $nidn = $d->profilDosen?->nidn ?? '-';
            $statusVerif = $d->diverifikasi_pada ? 'Terverifikasi' : 'Aktif';
            $tambahan = count($jabList) > 0 ? ' [' . implode(', ', $jabList) . ']' : '';

            $punyaPimpinanProdi = $d->jabatanAktif->contains(function ($j) {
                $jVal = $j->jenis instanceof \App\Enums\JenisJabatan ? $j->jenis->value : (string) $j->jenis;

                return in_array($jVal, [\App\Enums\JenisJabatan::Kaprodi->value, \App\Enums\JenisJabatan::Sekprodi->value], true);
            });

            return [
                'id' => (string) $d->id,
                'nama' => $d->nama,
                'prodi_id' => $d->profilDosen?->prodi_id ? (string) $d->profilDosen->prodi_id : '',
                'prodi_kode' => $prodiKode,
                'punya_pimpinan_prodi' => $punyaPimpinanProdi,
                'label' => "{$d->nama} (NIDN: {$nidn} · {$prodiKode} · {$statusVerif}){$tambahan}",
            ];
        })->values()->all();
    @endphp

    <div 
        x-data="{
            semuaDosen: @js($dosenOptions),
            opsiDosen(prodiId, tampilSemua) {
                if (tampilSemua || !prodiId) {
                    return this.semuaDosen;
                }
                const cocok = this.semuaDosen.filter(d => d.prodi_id === String(prodiId));
                return cocok;
            },

            // Data untuk Modal Tetapkan
            tetapkanModal: {
                prodi_id: '',
                prodi_nama: '',
                jenis: '',
                jenis_label: '',
                dosen_id: '',
                nama_lab: '',
                semua_prodi: false,
                mulai: '{{ now()->format('d/m/Y') }}'
            },
            bukaTetapkan(prodiId, prodiNama, jenis, jenisLabel) {
                this.tetapkanModal.prodi_id = prodiId;
                this.tetapkanModal.prodi_nama = prodiNama;
                this.tetapkanModal.jenis = jenis;
                this.tetapkanModal.jenis_label = jenisLabel;
                this.tetapkanModal.dosen_id = '';
                this.tetapkanModal.semua_prodi = false;
                this.tetapkanModal.nama_lab = (jenis === 'kepala_lab' ? 'Laboratorium ' + prodiNama : '');
                this.tetapkanModal.mulai = '{{ now()->format('d/m/Y') }}';
                window.dispatchEvent(new CustomEvent('buka-modal-tetapkan-jabatan'));
            },

            // Data untuk Modal Ganti Pejabat
            gantiModal: {
                jabatan_lama_id: '',
                pejabat_lama_nama: '',
                prodi_id: '',
                prodi_nama: '',
                jenis_label: '',
                jenis: '',
                dosen_baru_id: '',
                nama_lab: '',
                alasan: '',
                semua_prodi: false,
                mulai: '{{ now()->format('d/m/Y') }}'
            },
            bukaGanti(jabatanId, pejabatNama, prodiId, prodiNama, jenis, jenisLabel, namaLab) {
                this.gantiModal.jabatan_lama_id = jabatanId;
                this.gantiModal.pejabat_lama_nama = pejabatNama;
                this.gantiModal.prodi_id = prodiId;
                this.gantiModal.prodi_nama = prodiNama;
                this.gantiModal.jenis = jenis;
                this.gantiModal.jenis_label = jenisLabel;
                this.gantiModal.nama_lab = namaLab || '';
                this.gantiModal.dosen_baru_id = '';
                this.gantiModal.alasan = '';
                this.gantiModal.semua_prodi = false;
                this.gantiModal.mulai = '{{ now()->format('d/m/Y') }}';
                window.dispatchEvent(new CustomEvent('buka-modal-ganti-jabatan'));
            },

            // Data untuk Modal Akhiri Jabatan
            akhiriModal: {
                jabatan_id: '',
                pejabat_nama: '',
                posisi: '',
                alasan: '',
                url: ''
            },
            bukaAkhiri(jabatanId, pejabatNama, posisi) {
                this.akhiriModal.jabatan_id = jabatanId;
                this.akhiriModal.pejabat_nama = pejabatNama;
                this.akhiriModal.posisi = posisi;
                this.akhiriModal.alasan = '';
                this.akhiriModal.url = '/jabatan-dosen/' + jabatanId + '/akhiri';
                window.dispatchEvent(new CustomEvent('buka-modal-akhiri-jabatan'));
            }
        }"
        class="space-y-6"
    >
        <!-- Judul Halaman -->
        <x-judul-halaman 
            judul="Manajemen Jabatan Dosen" 
            deskripsi="Kelola penugasan pejabat struktural Kaprodi (1 per Prodi), Sekprodi, dan Kepala Laboratorium untuk 4 program studi Fakultas Rekayasa Sistem."
        >
            <x-slot:aksi>
                @if(!$bisaKelola)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-[#E8E5DF] text-neutral-700">
                        <svg class="w-4 h-4 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        Mode Hanya Lihat (Monitoring)
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-[#EAF5EA] text-[#1E6B37] border border-[#A3D9A5]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Hak Akses Pengubahan Aktif
                    </span>
                @endif
            </x-slot:aksi>
        </x-judul-halaman>

        <!-- Pesan Status & Kesalahan -->
        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5EA] border border-[#A3D9A5] text-xs text-[#1E6B37] font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1">
                <div class="font-bold">Terjadi kesalahan pada formulir:</div>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Tab Navigasi 4 Program Studi -->
        <div class="bg-white p-6 rounded-3xl border border-[#C9C5BE] shadow-xs">
            <x-tab :tabs="$tabs" :aktifBawaan="'tab-' . strtolower($prodis->first()?->kode ?? 'if')" simpanKey="jabatan_dosen_prodi">
                @foreach($prodis as $prodi)
                    <div x-show="tabAktif === 'tab-{{ strtolower($prodi->kode) }}'" class="space-y-6 pt-2">
                        <div class="flex items-center justify-between border-b border-[#C9C5BE]/60 pb-3">
                            <div>
                                <h3 class="text-base font-extrabold text-[#191919]">Program Studi {{ $prodi->nama }} ({{ $prodi->kode }})</h3>
                                <p class="text-xs text-neutral-500 mt-0.5">Daftar pemegang aktif pejabat struktural di tingkat program studi.</p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#E8E5DF] text-neutral-700">
                                Kode: {{ $prodi->kode }}
                            </span>
                        </div>

                        <!-- 3 Kartu Jabatan Per Prodi: Kaprodi, Sekprodi, Kepala Lab -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            @foreach($jenisList as $jenisKey => $info)
                                @php
                                    $pemegang = $jabatanAktif->first(function ($j) use ($prodi, $jenisKey) {
                                        $jJenis = $j->jenis instanceof \App\Enums\JenisJabatan ? $j->jenis->value : (string) $j->jenis;
                                        return (int) $j->prodi_id === (int) $prodi->id && $jJenis === $jenisKey;
                                    });
                                @endphp

                                <div class="rounded-2xl border transition-all duration-150 flex flex-col justify-between p-5 {{ $pemegang ? 'bg-white border-[#C9C5BE] shadow-xs' : 'bg-[#F0EDE8]/40 border-dashed border-[#C9C5BE]' }}">
                                    <!-- Bagian Atas Kartu -->
                                    <div class="space-y-3">
                                        <div class="flex items-start justify-between gap-2">
                                            <div>
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500 block">Struktural Prodi</span>
                                                <h4 class="text-sm font-extrabold text-[#191919] mt-0.5 leading-snug">{{ $info['judul'] }}</h4>
                                            </div>
                                            @if($pemegang)
                                                <x-badge varian="sukses" teks="Aktif" />
                                            @else
                                                <x-badge varian="netral" teks="Kosong" />
                                            @endif
                                        </div>

                                        <p class="text-xs text-neutral-500 leading-relaxed">{{ $info['deskripsi'] }}</p>

                                        <!-- Informasi Pejabat -->
                                        @if($pemegang)
                                            <div class="pt-3 border-t border-[#C9C5BE]/60 space-y-2 text-xs">
                                                <div>
                                                    <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 block">Nama Pejabat</span>
                                                    <div class="font-extrabold text-[#191919] text-sm flex items-center gap-1.5 mt-0.5">
                                                        <span>{{ $pemegang->dosen?->nama ?? 'Tidak Dikenal' }}</span>
                                                    </div>
                                                    <p class="text-[11px] text-neutral-500 font-mono mt-0.5">
                                                        NIDN: {{ $pemegang->dosen?->profilDosen?->nidn ?? '-' }}
                                                    </p>
                                                </div>

                                                @if($jenisKey === 'kepala_lab' && $pemegang->nama_lab)
                                                    <div class="pt-1">
                                                        <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 block">Nama Laboratorium</span>
                                                        <span class="font-semibold text-neutral-800 text-[11px]">{{ $pemegang->nama_lab }}</span>
                                                    </div>
                                                @endif

                                                <div class="pt-1 flex items-center justify-between text-[11px] text-neutral-500">
                                                    <span>Mulai Menjabat:</span>
                                                    <span class="font-bold text-[#191919] tabular-nums">{{ $pemegang->mulai ? $pemegang->mulai->format('d/m/Y') : '-' }}</span>
                                                </div>

                                                @if($pemegang->ditetapkanOleh)
                                                    <div class="text-[10px] text-neutral-400">
                                                        Ditetapkan oleh: {{ $pemegang->ditetapkanOleh->nama }}
                                                    </div>
                                                @endif
                                            </div>
                                        @else
                                            <div class="pt-3 border-t border-[#C9C5BE]/40 text-xs text-neutral-500 italic py-4 text-center">
                                                Posisi ini belum memiliki pejabat aktif.
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Bagian Tombol Aksi (Hanya Super Admin & Dekan) -->
                                    @if($bisaKelola)
                                        <div class="pt-4 border-t border-[#C9C5BE]/60 mt-4 flex items-center gap-2">
                                            @if($pemegang)
                                                <button
                                                    type="button"
                                                    @click="bukaGanti(
                                                        '{{ $pemegang->id }}',
                                                        '{{ addslashes($pemegang->dosen?->nama ?? '') }}',
                                                        '{{ $prodi->id }}',
                                                        '{{ addslashes($prodi->nama) }}',
                                                        '{{ $jenisKey }}',
                                                        '{{ addslashes($info['judul']) }}',
                                                        '{{ addslashes($pemegang->nama_lab ?? '') }}'
                                                    )"
                                                    class="flex-1 py-2 px-3 rounded-xl bg-white border border-[#C9C5BE] hover:bg-[#E8E5DF] text-xs font-bold text-[#191919] transition-all text-center"
                                                >
                                                    Ganti Pejabat
                                                </button>

                                                <button
                                                    type="button"
                                                    @click="bukaAkhiri(
                                                        '{{ $pemegang->id }}',
                                                        '{{ addslashes($pemegang->dosen?->nama ?? '') }}',
                                                        '{{ addslashes($info['judul'] . ' ' . $prodi->nama) }}'
                                                    )"
                                                    class="py-2 px-3 rounded-xl bg-[#FDE8E8] hover:bg-[#F8B4B4] text-[#BB080B] text-xs font-bold transition-all text-center"
                                                    title="Akhiri masa jabatan ini"
                                                >
                                                    Akhiri
                                                </button>
                                            @else
                                                <button
                                                    type="button"
                                                    @click="bukaTetapkan(
                                                        '{{ $prodi->id }}',
                                                        '{{ addslashes($prodi->nama) }}',
                                                        '{{ $jenisKey }}',
                                                        '{{ addslashes($info['judul']) }}'
                                                    )"
                                                    class="w-full py-2 px-3 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-bold transition-all shadow-xs text-center"
                                                >
                                                    + Tetapkan Pejabat
                                                </button>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </x-tab>
        </div>

        <!-- Tabel Riwayat Pergantian & Pengakhiran Jabatan Terakhir -->
        <div class="bg-white p-6 rounded-3xl border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-[#C9C5BE] pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-[#191919]">Riwayat Jabatan yang Telah Diakhiri</h3>
                </div>
                <span class="text-xs text-neutral-500">
                    Total riwayat: <span class="font-bold text-[#191919]">{{ $riwayatJabatan->total() }}</span>
                </span>
            </div>

            @if($riwayatJabatan->isEmpty())
                <div class="py-8 text-center text-xs text-neutral-500">
                    Belum ada riwayat jabatan yang diakhiri.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-[#C9C5BE] bg-[#F0EDE8]/60 text-neutral-600 font-bold uppercase tracking-wider text-[10px]">
                                <th class="p-3">Nama Pejabat</th>
                                <th class="p-3">Jabatan</th>
                                <th class="p-3">Program Studi</th>
                                <th class="p-3">Masa Tugas</th>
                                <th class="p-3">Waktu Diganti / Diakhiri</th>
                                <th class="p-3">Ditetapkan Oleh</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#C9C5BE]/50">
                            @foreach($riwayatJabatan as $rj)
                                @php
                                    $waktuAkhiriWita = ($rj->diakhiri_pada ?? $rj->updated_at)
                                        ? ($rj->diakhiri_pada ?? $rj->updated_at)->timezone('Asia/Makassar')->format('d/m/Y H:i') . ' WITA'
                                        : '-';
                                @endphp
                                <tr class="hover:bg-[#F0EDE8]/30 transition-colors">
                                    <td class="p-3 font-bold text-[#191919]">
                                        {{ $rj->dosen?->nama ?? 'Akun Terhapus' }}
                                        <span class="block text-[11px] font-mono text-neutral-500 font-normal">
                                            NIDN: {{ $rj->dosen?->profilDosen?->nidn ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="p-3">
                                        <span class="font-semibold text-neutral-800">
                                            {{ $rj->jenis instanceof \App\Enums\JenisJabatan ? $rj->jenis->label() : $rj->jenis }}
                                        </span>
                                        @if($rj->nama_lab)
                                            <span class="block text-[10px] text-neutral-500">{{ $rj->nama_lab }}</span>
                                        @endif
                                    </td>
                                    <td class="p-3 font-semibold text-neutral-700">
                                        {{ $rj->prodi?->nama ?? '-' }}
                                    </td>
                                    <td class="p-3 font-mono text-neutral-600 tabular-nums">
                                        {{ $rj->mulai ? $rj->mulai->format('d/m/Y') : '-' }} &rarr; {{ $rj->berakhir ? $rj->berakhir->format('d/m/Y') : '-' }}
                                    </td>
                                    <td class="p-3 text-neutral-700">
                                        <span class="font-mono text-[11px] font-semibold text-[#191919] block tabular-nums">{{ $waktuAkhiriWita }}</span>
                                        @if($rj->diakhiriOleh)
                                            <span class="block text-[10px] text-neutral-500">Oleh: {{ $rj->diakhiriOleh->nama }}</span>
                                        @endif
                                        @if($rj->alasan_pengakhiran)
                                            <span class="block text-[10px] text-neutral-500 italic mt-0.5 max-w-[200px] truncate" title="{{ $rj->alasan_pengakhiran }}">{{ $rj->alasan_pengakhiran }}</span>
                                        @endif
                                    </td>
                                    <td class="p-3 text-neutral-600">
                                        {{ $rj->ditetapkanOleh?->nama ?? 'Sistem / Seeder' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($riwayatJabatan->hasPages())
                    <div class="pt-3 border-t border-[#C9C5BE]/60">
                        {{ $riwayatJabatan->links() }}
                    </div>
                @endif
            @endif
        </div>

        <!-- MODAL 1: TETAPKAN PEJABAT BARU -->
        <x-modal nama="tetapkan-jabatan" judul="Tetapkan Pejabat Struktural">
            <form action="{{ route('jabatan-dosen.simpan') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="prodi_id" :value="tetapkanModal.prodi_id">
                <input type="hidden" name="jenis" :value="tetapkanModal.jenis">

                <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/70 border border-[#C9C5BE] space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Program Studi</span>
                        <span class="font-extrabold text-[#191919]" x-text="tetapkanModal.prodi_nama"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Jabatan</span>
                        <span class="font-bold text-[#BB080B]" x-text="tetapkanModal.jenis_label"></span>
                    </div>
                </div>

                <!-- Dropdown Dosen Aktif (Disaring Sesuai Prodi Tab) -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <label class="block font-semibold text-[#191919]">
                            Pilih Dosen Terverifikasi <span class="text-[#BB080B]">*</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 text-[11px] text-neutral-600 cursor-pointer">
                            <input type="checkbox" x-model="tetapkanModal.semua_prodi" class="rounded border-[#C9C5BE] text-[#BB080B] focus:ring-[#BB080B]">
                            <span>Tampilkan lintas Prodi</span>
                        </label>
                    </div>
                    <select
                        name="dosen_id"
                        x-model="tetapkanModal.dosen_id"
                        required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                        <option value="">-- Pilih Dosen Aktif &amp; Terverifikasi --</option>
                        <template x-for="d in opsiDosen(tetapkanModal.prodi_id, tetapkanModal.semua_prodi)" :key="d.id">
                            <option
                                :value="d.id"
                                :disabled="['kaprodi', 'sekprodi'].includes(tetapkanModal.jenis) && d.punya_pimpinan_prodi"
                                x-text="d.label + ((['kaprodi', 'sekprodi'].includes(tetapkanModal.jenis) && d.punya_pimpinan_prodi) ? ' — Sudah Menjabat Kaprodi/Sekprodi' : '')"
                            ></option>
                        </template>
                    </select>
                    <p x-show="['kaprodi', 'sekprodi'].includes(tetapkanModal.jenis)" class="text-[11px] text-neutral-500">
                        Kuota Kaprodi dan Sekretaris Program Studi masing-masing 1 per Prodi dan tidak dapat dipegang oleh 1 dosen yang sama.
                    </p>
                    <p x-show="opsiDosen(tetapkanModal.prodi_id, tetapkanModal.semua_prodi).length === 0" class="text-[11px] text-amber-700">
                        Belum ada dosen aktif terverifikasi pada program studi ini. Centang "Tampilkan lintas Prodi" atau verifikasi akun dosen terlebih dahulu.
                    </p>
                </div>

                <!-- Field Nama Lab (Jika Kepala Lab) -->
                <div x-show="tetapkanModal.jenis === 'kepala_lab'">
                    <label class="block font-semibold text-[#191919] mb-1">
                        Nama Laboratorium <span class="text-neutral-400 font-normal">(Opsional)</span>
                    </label>
                    <input
                        type="text"
                        name="nama_lab"
                        x-model="tetapkanModal.nama_lab"
                        placeholder="Contoh: Laboratorium Rekayasa Perangkat Lunak"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                </div>

                <!-- Tanggal Mulai Menjabat (dd/mm/yyyy) -->
                <div>
                    <label class="block font-semibold text-[#191919] mb-1">
                        Tanggal Mulai Menjabat (dd/mm/yyyy) <span class="text-[#BB080B]">*</span>
                    </label>
                    <input
                        type="text"
                        name="mulai"
                        x-model="tetapkanModal.mulai"
                        placeholder="dd/mm/yyyy (cth. {{ now()->format('d/m/Y') }})"
                        required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-mono tabular-nums text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                </div>

                <div class="pt-4 border-t border-[#C9C5BE] flex items-center justify-end gap-2">
                    <button
                        type="button"
                        @click="window.dispatchEvent(new CustomEvent('tutup-modal-tetapkan-jabatan'))"
                        class="px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-neutral-700 transition-all"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-bold transition-all shadow-xs"
                    >
                        Tetapkan Pejabat
                    </button>
                </div>
            </form>
        </x-modal>

        <!-- MODAL 2: GANTI PEJABAT (ATOMIK) -->
        <x-modal nama="ganti-jabatan" judul="Ganti Pejabat Struktural">
            <form action="{{ route('jabatan-dosen.ganti') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="jabatan_lama_id" :value="gantiModal.jabatan_lama_id">

                <div class="p-4 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-xs space-y-1.5 text-[#945B00]">
                    <div class="font-extrabold flex items-center gap-1.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        Pergantian Pejabat Bersifat Atomik
                    </div>
                    <p class="leading-relaxed text-[11px]">
                        Jabatan lama atas nama <strong x-text="gantiModal.pejabat_lama_nama"></strong> akan otomatis diakhiri dan pejabat baru dibuat dalam satu transaksi basis data. Notifikasi akan dikirimkan ke kedua dosen.
                    </p>
                </div>

                <!-- Info Posisi & Pejabat Saat Ini -->
                <div class="grid grid-cols-2 gap-3 p-3.5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 block">Posisi & Prodi</span>
                        <span class="font-bold text-[#191919]" x-text="gantiModal.jenis_label + ' ' + gantiModal.prodi_nama"></span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-400 block">Pejabat Saat Ini</span>
                        <span class="font-bold text-[#BB080B]" x-text="gantiModal.pejabat_lama_nama"></span>
                    </div>
                </div>

                <!-- Pilih Dosen Pengganti (Disaring Sesuai Prodi) -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <label class="block font-semibold text-[#191919]">
                            Pilih Dosen Pengganti Terverifikasi <span class="text-[#BB080B]">*</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 text-[11px] text-neutral-600 cursor-pointer">
                            <input type="checkbox" x-model="gantiModal.semua_prodi" class="rounded border-[#C9C5BE] text-[#BB080B] focus:ring-[#BB080B]">
                            <span>Tampilkan lintas Prodi</span>
                        </label>
                    </div>
                    <select
                        name="dosen_baru_id"
                        x-model="gantiModal.dosen_baru_id"
                        required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                        <option value="">-- Pilih Dosen Pengganti Terverifikasi --</option>
                        <template x-for="d in opsiDosen(gantiModal.prodi_id, gantiModal.semua_prodi)" :key="d.id">
                            <option
                                :value="d.id"
                                :disabled="['kaprodi', 'sekprodi'].includes(gantiModal.jenis) && d.punya_pimpinan_prodi"
                                x-text="d.label + ((['kaprodi', 'sekprodi'].includes(gantiModal.jenis) && d.punya_pimpinan_prodi) ? ' — Sudah Menjabat Kaprodi/Sekprodi' : '')"
                            ></option>
                        </template>
                    </select>
                    <p x-show="['kaprodi', 'sekprodi'].includes(gantiModal.jenis)" class="text-[11px] text-neutral-500">
                        Dosen yang saat ini menjabat Kaprodi atau Sekretaris Program Studi tidak dapat dipilih ulang untuk posisi pimpinan prodi lain.
                    </p>
                </div>

                <!-- Alasan Pergantian (Wajib) -->
                <div>
                    <label class="block font-semibold text-[#191919] mb-1">
                        Alasan Pergantian Pejabat <span class="text-[#BB080B]">*</span>
                    </label>
                    <textarea
                        name="alasan"
                        x-model="gantiModal.alasan"
                        rows="2"
                        required
                        minlength="5"
                        maxlength="500"
                        placeholder="Tuliskan alasan pergantian pejabat (misal: habis masa tugas, mutasi, pengunduran diri)..."
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    ></textarea>
                </div>

                <!-- Tanggal Mulai Pejabat Baru (dd/mm/yyyy) -->
                <div>
                    <label class="block font-semibold text-[#191919] mb-1">
                        Tanggal Mulai Pejabat Baru (dd/mm/yyyy) <span class="text-[#BB080B]">*</span>
                    </label>
                    <input
                        type="text"
                        name="mulai"
                        x-model="gantiModal.mulai"
                        required
                        placeholder="dd/mm/yyyy"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-mono tabular-nums text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                </div>

                <div class="pt-4 border-t border-[#C9C5BE] flex items-center justify-end gap-2">
                    <button
                        type="button"
                        @click="window.dispatchEvent(new CustomEvent('tutup-modal-ganti-jabatan'))"
                        class="px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-neutral-700 transition-all"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="(gantiModal.alasan || '').trim().length < 5"
                        class="px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold transition-all shadow-xs"
                    >
                        Konfirmasi Pergantian
                    </button>
                </div>
            </form>
        </x-modal>

        <!-- MODAL 3: AKHIRI JABATAN (ALASAN WAJIB) -->
        <x-modal nama="akhiri-jabatan" judul="Konfirmasi Pengakhiran Jabatan">
            <form :action="akhiriModal.url" method="POST" class="space-y-4 text-xs">
                @csrf
                <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs space-y-1 text-[#BB080B]">
                    <div class="font-extrabold flex items-center gap-1.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        Konfirmasi Pengakhiran
                    </div>
                    <p class="leading-relaxed text-[11px]">
                        Anda akan mengakhiri masa tugas <strong x-text="akhiriModal.pejabat_nama"></strong> sebagai <strong x-text="akhiriModal.posisi"></strong>.
                    </p>
                </div>

                <div>
                    <label class="block font-semibold text-[#191919] mb-1">
                        Alasan Pengakhiran Jabatan <span class="text-[#BB080B]">*</span>
                    </label>
                    <textarea
                        name="alasan"
                        x-model="akhiriModal.alasan"
                        rows="3"
                        required
                        minlength="5"
                        maxlength="500"
                        placeholder="Wajib mengisi alasan pengakhiran jabatan struktural ini..."
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    ></textarea>
                </div>

                <div class="pt-4 border-t border-[#C9C5BE] flex items-center justify-end gap-2">
                    <button
                        type="button"
                        @click="window.dispatchEvent(new CustomEvent('tutup-modal-akhiri-jabatan'))"
                        class="px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-neutral-700 transition-all"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="(akhiriModal.alasan || '').trim().length < 5"
                        class="px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold transition-all shadow-xs"
                    >
                        Akhiri Jabatan Ini
                    </button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
