@php
    $bisaKelola = auth()->user()?->can('kelola-ormawa') ?? false;
@endphp
<x-layouts.app>
    <x-slot:title>Master Data Organisasi Mahasiswa (Ormawa) - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Master Data', 'url' => route('dasbor.super-admin.master-data')],
            ['label' => 'Organisasi Mahasiswa (Ormawa)']
        ]
    </x-slot:breadcrumbs>

    <div
        class="space-y-6"
        x-data="{
            ormawaTerpilih: null,
            bukaModalEdit(item) {
                this.ormawaTerpilih = JSON.parse(JSON.stringify(item));
                window.dispatchEvent(new CustomEvent('buka-modal-edit-ormawa'));
            },
            bukaModalUnggah(item) {
                this.ormawaTerpilih = JSON.parse(JSON.stringify(item));
                window.dispatchEvent(new CustomEvent('buka-modal-unggah-dokumen-ormawa'));
            },
            bukaModalHapus(item) {
                this.ormawaTerpilih = JSON.parse(JSON.stringify(item));
                window.dispatchEvent(new CustomEvent('buka-modal-hapus-ormawa'));
            }
        }"
    >
        <!-- Judul & Tombol Tambah -->
        <x-judul-halaman
            judul="Master Data Organisasi Mahasiswa (Ormawa)"
            deskripsi="Penyimpanan terpusat data BEM, DPM, Himpunan, dan UKM beserta arsip dokumen yang diberikan dan catatan riwayat perubahannya."
        >
            <x-slot:aksi>
                @if($bisaKelola)
                    <button
                        type="button"
                        onclick="window.dispatchEvent(new CustomEvent('buka-modal-tambah-ormawa'))"
                        class="px-4 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs flex items-center gap-2 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Ormawa</span>
                    </button>
                @endif
            </x-slot:aksi>
        </x-judul-halaman>

        <!-- Alert Notifikasi / Pesan Galat -->
        @if (session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5ED] border border-[#B6DFCA] text-xs text-[#1E6B37] font-medium flex items-center gap-2.5">
                <svg class="w-4 h-4 text-[#1E6B37] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] space-y-1 text-xs text-[#BB080B]">
                <span class="font-bold block">Peringatan:</span>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- 4 Kartu Statistik -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-kartu-statistik
                judul="Total Ormawa"
                :nilai="(string) $totalOrmawa"
                satuan="Organisasi"
                keterangan="Tercatat di lingkungan FRS UTS"
            />
            <x-kartu-statistik
                judul="Ormawa Aktif"
                :nilai="(string) $totalOrmawaAktif"
                satuan="Aktif"
                keterangan="Kepengurusan aktif berjalan"
            />
            <x-kartu-statistik
                judul="Dokumen Diarsipkan"
                :nilai="(string) $totalDokumen"
                satuan="Dokumen"
                keterangan="AD/ART, struktur, LPJ, Mubes, SK"
            />
            <x-kartu-statistik
                judul="Catatan Perubahan"
                :nilai="(string) $totalRiwayat"
                satuan="Riwayat"
                keterangan="Jejak perubahan data & dokumen"
            />
        </div>

        <!-- Panel Filter & Pencarian -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs">
            <form method="GET" action="{{ route('dasbor.super-admin.master-data.ormawa') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3.5 text-xs">
                <div>
                    <label class="block font-semibold text-[#191919] mb-1">Cari Ormawa / SK / PJ</label>
                    <input
                        type="text"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Nama ormawa, nomor SK, periode..."
                        class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                </div>

                <div>
                    <label class="block font-semibold text-[#191919] mb-1">Jenis Organisasi</label>
                    <select name="jenis" class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                        <option value="">Semua Jenis</option>
                        @foreach($daftarJenis as $jns)
                            <option value="{{ $jns }}" @selected(request('jenis') === $jns)>{{ $jns }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-[#191919] mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                        <option value="">Semua Status</option>
                        @foreach($daftarStatus as $st)
                            <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs flex-1 text-center cursor-pointer"
                    >
                        Terapkan Filter
                    </button>
                    @if(request()->hasAny(['q', 'jenis', 'status', 'riwayat_ormawa_id']))
                        <a
                            href="{{ route('dasbor.super-admin.master-data.ormawa') }}"
                            class="px-3 py-2 rounded-xl border border-[#C9C5BE] hover:bg-[#F0EDE8] text-xs font-semibold text-neutral-700 transition-colors"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- ================= SEKSI 1: TABEL DATA ORGANISASI MAHASISWA ================= -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Daftar Organisasi Mahasiswa ({{ $ormawaList->total() }})</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Data entitas ormawa beserta ringkasan dokumen legalitas yang diserahkan dan status kepengurusan.</p>
                </div>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Organisasi &amp; Jenis</th>
                        <th class="px-4 py-3 text-left">Periode &amp; Nomor SK</th>
                        <th class="px-4 py-3 text-left">Penanggung Jawab</th>
                        <th class="px-4 py-3 text-left">Dokumen Diberikan</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-left">Terakhir Diubah</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:header>

                @forelse($ormawaList as $item)
                    @php
                        $statusEnum = $item->status instanceof \App\Enums\StatusOrmawa
                            ? $item->status
                            : (\App\Enums\StatusOrmawa::tryFrom((string) $item->status) ?? \App\Enums\StatusOrmawa::Aktif);
                        $itemPayload = [
                            'id' => $item->id,
                            'nama' => $item->nama,
                            'jenis' => $item->jenis,
                            'periode_kepengurusan' => $item->periode_kepengurusan,
                            'nama_penanggung_jawab' => $item->nama_penanggung_jawab,
                            'nim_penanggung_jawab' => $item->nim_penanggung_jawab,
                            'prodi_penanggung_jawab' => $item->prodi_penanggung_jawab,
                            'nomor_sk' => $item->nomor_sk,
                            'tanggal_sk' => $item->tanggal_sk?->format('Y-m-d'),
                            'status' => $statusEnum->value,
                            'catatan' => $item->catatan,
                            'dokumen_count' => $item->dokumen_count,
                            'punya_pengajuan' => $item->pengajuan_terakhir_id !== null,
                        ];
                    @endphp
                    <tr class="hover:bg-[#F0EDE8]/40 transition-colors align-top">
                        <td class="px-4 py-3.5 text-xs">
                            <a href="{{ route('dasbor.super-admin.master-data.ormawa.show', $item) }}" class="font-bold text-[#191919] hover:text-[#BB080B] transition-colors block">
                                {{ $item->nama }}
                            </a>
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-md text-[10px] font-bold uppercase bg-[#E8E5DF] text-neutral-700">
                                {{ $item->jenis }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-700">
                            <span class="font-semibold text-[#191919] block">{{ $item->periode_kepengurusan ?: '-' }}</span>
                            @if($item->nomor_sk)
                                <span class="font-mono text-[11px] text-neutral-600 block mt-0.5">{{ $item->nomor_sk }}</span>
                            @endif
                            @if($item->tanggal_sk)
                                <span class="text-[10px] text-neutral-500 block">{{ $item->tanggal_sk->format('d/m/Y') }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-700">
                            <span class="font-semibold text-[#191919] block">{{ $item->nama_penanggung_jawab ?: '-' }}</span>
                            @if($item->nim_penanggung_jawab)
                                <span class="font-mono text-[11px] text-neutral-500 block">NIM: {{ $item->nim_penanggung_jawab }}</span>
                            @endif
                            @if($item->prodi_penanggung_jawab)
                                <span class="text-[11px] text-neutral-500 block">{{ $item->prodi_penanggung_jawab }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            <div class="font-semibold text-[#191919] mb-1">{{ $item->dokumen_count }} dokumen</div>
                            @if($item->dokumen->isNotEmpty())
                                <ul class="space-y-1">
                                    @foreach($item->dokumen->take(3) as $dok)
                                        <li class="flex items-center gap-1.5 text-[11px] text-neutral-700">
                                            <span class="truncate max-w-[170px]" title="{{ $dok->nama_dokumen }}">{{ $dok->nama_dokumen }}</span>
                                            @if($dok->berkas)
                                                <a href="{{ route('berkas.lihat', $dok->berkas_id) }}" target="_blank" class="text-[#1B4D89] font-semibold hover:underline shrink-0">Lihat</a>
                                                <span class="text-neutral-300">|</span>
                                                <a href="{{ route('berkas.unduh', $dok->berkas_id) }}" class="text-[#1E6B37] font-semibold hover:underline shrink-0">Unduh</a>
                                            @endif
                                        </li>
                                    @endforeach
                                    @if($item->dokumen_count > 3)
                                        <li>
                                            <a href="{{ route('dasbor.super-admin.master-data.ormawa.show', $item) }}" class="text-[11px] font-semibold text-[#BB080B] hover:underline">
                                                +{{ $item->dokumen_count - 3 }} dokumen lainnya
                                            </a>
                                        </li>
                                    @endif
                                </ul>
                            @else
                                <span class="text-[11px] text-neutral-400 italic">Belum ada dokumen</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $statusEnum->warnaLencana() }}">
                                {{ $statusEnum->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-600 whitespace-nowrap">
                            <span class="block font-medium text-[#191919]">
                                {{ $item->updated_at ? $item->updated_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}
                            </span>
                            <span class="text-[11px] text-neutral-500 block">
                                {{ $item->diperbaruiOleh?->nama ?? $item->diperbaruiOleh?->name ?? 'Sistem' }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                <a
                                    href="{{ route('dasbor.super-admin.master-data.ormawa.show', $item) }}"
                                    class="px-2.5 py-1.5 rounded-lg border border-[#1B4D89]/40 bg-white hover:bg-blue-50 text-xs font-semibold text-[#1B4D89] transition-colors"
                                >
                                    Detail
                                </a>
                                @if($bisaKelola)
                                    <button
                                        type="button"
                                        @click="bukaModalEdit({{ json_encode($itemPayload) }})"
                                        class="px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors cursor-pointer"
                                    >
                                        Ubah
                                    </button>
                                    <button
                                        type="button"
                                        @click="bukaModalUnggah({{ json_encode($itemPayload) }})"
                                        class="px-2.5 py-1.5 rounded-lg border border-[#1E6B37]/40 bg-white hover:bg-[#EAF5ED] text-xs font-semibold text-[#1E6B37] transition-colors cursor-pointer"
                                    >
                                        Unggah Dokumen
                                    </button>
                                    <button
                                        type="button"
                                        @click="bukaModalHapus({{ json_encode($itemPayload) }})"
                                        class="px-2.5 py-1.5 rounded-lg border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-xs text-neutral-500">
                            Belum ada data organisasi mahasiswa yang tercatat.
                        </td>
                    </tr>
                @endforelse

                @if($ormawaList->hasPages())
                    <x-slot:paginasi>
                        {{ $ormawaList->links() }}
                    </x-slot:paginasi>
                @endif
            </x-tabel>
        </div>

        <!-- ================= SEKSI: DAFTAR SURAT PENGAJUAN OLEH ORMAWA ================= -->
        <div id="tabel-surat-ormawa" class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Daftar Surat Pengajuan oleh Ormawa</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Sinkronisasi pengajuan yang mengatasnamakan Ormawa terdaftar (Gedung, Ruangan, Inventaris).</p>
                </div>
                <form method="GET" action="{{ route('dasbor.super-admin.master-data.ormawa') }}#tabel-surat-ormawa" class="flex items-center gap-2 text-xs">
                    @foreach(request()->except(['surat_ormawa_id', 'page', 'riwayat_page']) as $kunci => $nilai)
                        @if(is_scalar($nilai))
                            <input type="hidden" name="{{ $kunci }}" value="{{ $nilai }}">
                        @endif
                    @endforeach
                    <select name="surat_ormawa_id" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                        <option value="">Semua Ormawa</option>
                        @foreach($semuaOrmawaRingkas as $opt)
                            <option value="{{ $opt->id }}" @selected((string) ($filterSuratOrmawaId ?? '') === (string) $opt->id)>{{ $opt->nama }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-[#F0EDE8] text-left">
                        <tr>
                            <th class="px-4 py-3">Jenis</th>
                            <th class="px-4 py-3">Ormawa</th>
                            <th class="px-4 py-3">Nomor</th>
                            <th class="px-4 py-3">Pemohon</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E8E5DF]">
                        @forelse($daftarSuratOrmawa as $surat)
                            <tr>
                                <td class="px-4 py-3">{{ $surat['jenis'] }}</td>
                                <td class="px-4 py-3 font-semibold text-[#191919]">{{ $surat['ormawa'] }}</td>
                                <td class="px-4 py-3">
                                    @if(!empty($surat['tautan']))
                                        <a href="{{ $surat['tautan'] }}" class="text-[#1B4D89] font-semibold hover:underline">{{ $surat['nomor'] }}</a>
                                    @else
                                        {{ $surat['nomor'] }}
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $surat['pemohon'] }}</td>
                                <td class="px-4 py-3">{{ $surat['status'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $surat['tanggal'] ?? '-' }} WITA</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-neutral-500">Belum ada pengajuan yang mengatasnamakan Ormawa terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ================= SEKSI 2: TABEL CATATAN PERUBAHAN & DOKUMEN YANG DIBERIKAN ================= -->
        <div id="tabel-catatan-perubahan" class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Tabel Catatan Perubahan &amp; Dokumen yang Diberikan</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Rekaman kronologis perubahan data kepengurusan serta dokumen yang diserahkan atau diarsipkan (Waktu WITA).</p>
                </div>

                <form method="GET" action="{{ route('dasbor.super-admin.master-data.ormawa') }}#tabel-catatan-perubahan" class="flex items-center gap-2 text-xs">
                    @if(request('q'))
                        <input type="hidden" name="q" value="{{ request('q') }}">
                    @endif
                    @if(request('jenis'))
                        <input type="hidden" name="jenis" value="{{ request('jenis') }}">
                    @endif
                    @if(request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                    <select
                        name="riwayat_ormawa_id"
                        onchange="this.form.submit()"
                        class="px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                        <option value="">Semua Ormawa</option>
                        @foreach($semuaOrmawaRingkas as $opt)
                            <option value="{{ $opt->id }}" @selected((string) request('riwayat_ormawa_id') === (string) $opt->id)>{{ $opt->nama }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Waktu</th>
                        <th class="px-4 py-3 text-left">Ormawa</th>
                        <th class="px-4 py-3 text-left">Jenis Perubahan</th>
                        <th class="px-4 py-3 text-left">Rincian Perubahan</th>
                        <th class="px-4 py-3 text-left">Dokumen yang Diberikan</th>
                        <th class="px-4 py-3 text-left">Pelaku &amp; Catatan</th>
                    </tr>
                </x-slot:header>

                @forelse($riwayatList as $rw)
                    <tr class="hover:bg-[#F0EDE8]/40 transition-colors align-top">
                        <td class="px-4 py-3.5 text-xs font-mono whitespace-nowrap text-neutral-700">
                            {{ $rw->waktu ? $rw->waktu->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            @if($rw->ormawa)
                                <a href="{{ route('dasbor.super-admin.master-data.ormawa.show', $rw->ormawa) }}" class="font-bold text-[#191919] hover:text-[#BB080B] hover:underline">
                                    {{ $rw->ormawa->nama }}
                                </a>
                            @else
                                <span class="text-neutral-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#E8E5DF] text-[#191919]">
                                {{ $rw->jenis_perubahan }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-700 space-y-1.5">
                            <p class="font-semibold text-[#191919]">{{ $rw->ringkasan }}</p>
                            @if(is_array($rw->perubahan_data) && count($rw->perubahan_data) > 0)
                                <ul class="space-y-1 text-[11px] bg-[#F0EDE8]/50 p-2.5 rounded-xl border border-[#C9C5BE]/60">
                                    @foreach($rw->perubahan_data as $kolom => $diff)
                                        <li>
                                            <strong class="text-[#191919]">{{ \App\Models\OrmawaRiwayat::labelKolom((string) $kolom) }}:</strong>
                                            @if(($diff['lama'] ?? null) !== null && ($diff['lama'] ?? '') !== '')
                                                <span class="line-through text-neutral-400">{{ $diff['lama'] }}</span>
                                                <span class="mx-1 text-neutral-400">&rarr;</span>
                                            @endif
                                            <span class="font-semibold text-[#1E6B37]">{{ ($diff['baru'] ?? null) !== null && ($diff['baru'] ?? '') !== '' ? $diff['baru'] : '-' }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            @if(is_array($rw->daftar_dokumen) && count($rw->daftar_dokumen) > 0)
                                <ul class="space-y-1.5">
                                    @foreach($rw->daftar_dokumen as $dok)
                                        <li class="p-2 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60 text-[11px] space-y-0.5">
                                            <div class="font-semibold text-[#191919]">{{ $dok['nama_dokumen'] ?? ($dok['nama_asli'] ?? 'Dokumen') }}</div>
                                            @if(! empty($dok['nama_asli']))
                                                <div class="text-neutral-500 font-mono text-[10px] truncate max-w-[220px]">{{ $dok['nama_asli'] }}</div>
                                            @endif
                                            @if(! empty($dok['berkas_id']))
                                                <div class="flex items-center gap-2 pt-0.5">
                                                    <a href="{{ route('berkas.lihat', $dok['berkas_id']) }}" target="_blank" class="text-[#1B4D89] font-semibold hover:underline">Lihat</a>
                                                    <span class="text-neutral-300">|</span>
                                                    <a href="{{ route('berkas.unduh', $dok['berkas_id']) }}" class="text-[#1E6B37] font-semibold hover:underline">Unduh</a>
                                                </div>
                                            @else
                                                <span class="text-[10px] text-neutral-400 italic">Berkas telah dihapus</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <span class="text-[11px] text-neutral-400 italic">Tidak ada perubahan dokumen</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-700 space-y-1">
                            <span class="font-semibold text-[#191919] block">{{ $rw->pelaku?->nama ?? $rw->pelaku?->name ?? 'Sistem' }}</span>
                            @if($rw->pengajuan)
                                <a href="{{ route('dasbor.admin-fakultas.antrean.show', $rw->pengajuan_id) }}" class="inline-block font-mono text-[11px] font-semibold text-[#1B4D89] hover:underline">
                                    Tiket {{ $rw->pengajuan->nomor_tiket }}
                                </a>
                            @endif
                            @if($rw->catatan)
                                <p class="text-[11px] text-neutral-600 leading-relaxed">{{ $rw->catatan }}</p>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-xs text-neutral-500">
                            Belum ada catatan perubahan data maupun dokumen ormawa.
                        </td>
                    </tr>
                @endforelse

                @if($riwayatList->hasPages())
                    <x-slot:paginasi>
                        {{ $riwayatList->fragment('tabel-catatan-perubahan')->links() }}
                    </x-slot:paginasi>
                @endif
            </x-tabel>
        </div>

        @if($bisaKelola)
            <!-- MODAL TAMBAH ORMAWA -->
            <x-modal nama="tambah-ormawa" judul="Tambah Organisasi Mahasiswa Baru" ukuran="lg">
                <form action="{{ route('dasbor.super-admin.master-data.ormawa.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1 sm:col-span-2">
                            <label class="block font-semibold text-[#191919]">Nama Organisasi Mahasiswa <span class="text-[#BB080B]">*</span></label>
                            <input
                                type="text"
                                name="nama"
                                required
                                placeholder="Contoh: BEM Fakultas Rekayasa Sistem"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                            >
                        </div>

                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Jenis Organisasi <span class="text-[#BB080B]">*</span></label>
                            <select name="jenis" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                                @foreach($daftarJenis as $jns)
                                    <option value="{{ $jns }}">{{ $jns }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Status <span class="text-[#BB080B]">*</span></label>
                            <select name="status" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                                @foreach($daftarStatus as $st)
                                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Periode Kepengurusan</label>
                            <input
                                type="text"
                                name="periode_kepengurusan"
                                placeholder="Contoh: 2026/2027"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                            >
                        </div>

                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Nomor SK</label>
                            <input
                                type="text"
                                name="nomor_sk"
                                placeholder="Contoh: 001/SK/FRS-UTS/XII/2026"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white font-mono text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                            >
                        </div>

                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Tanggal SK</label>
                            <input
                                type="date"
                                name="tanggal_sk"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                            >
                        </div>

                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Nama Penanggung Jawab</label>
                            <input
                                type="text"
                                name="nama_penanggung_jawab"
                                placeholder="Nama Ketua / Penanggung Jawab"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                            >
                        </div>

                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">NIM Penanggung Jawab</label>
                            <input
                                type="text"
                                name="nim_penanggung_jawab"
                                placeholder="Contoh: 2201010099"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white font-mono text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                            >
                        </div>

                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Program Studi</label>
                            <input
                                type="text"
                                name="prodi_penanggung_jawab"
                                placeholder="Contoh: Informatika"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                            >
                        </div>

                        <div class="space-y-1 sm:col-span-2">
                            <label class="block font-semibold text-[#191919]">Catatan</label>
                            <textarea
                                name="catatan"
                                rows="2"
                                placeholder="Catatan kepengurusan atau keterangan tambahan..."
                                class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                            ></textarea>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE] space-y-3">
                        <span class="block font-bold text-[#191919]">Dokumen Awal (Opsional)</span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-[#191919] mb-1">Jenis Dokumen</label>
                                <select name="jenis_dokumen_awal" class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                                    @foreach($daftarJenisDokumen as $kodeDok => $labelDok)
                                        <option value="{{ $kodeDok }}">{{ $labelDok }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-[#191919] mb-1">Nama Dokumen</label>
                                <input
                                    type="text"
                                    name="nama_dokumen_awal"
                                    placeholder="Contoh: SK Pengurus BEM 2026/2027"
                                    class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]"
                                >
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block font-semibold text-[#191919] mb-1">Unggah Berkas (PDF, DOC, DOCX, JPG, PNG · Maks. 10 MB)</label>
                                <input
                                    type="file"
                                    name="dokumen_awal"
                                    accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                                    class="w-full text-xs text-neutral-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#1B4D89] file:text-white hover:file:bg-[#153D6D]"
                                >
                            </div>
                            <div class="sm:col-span-2">
                                <input
                                    type="text"
                                    name="keterangan_dokumen_awal"
                                    placeholder="Keterangan dokumen (opsional)..."
                                    class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]"
                                >
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-tambah-ormawa'))">
                            Batal
                        </x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">
                            Simpan Data Ormawa
                        </x-tombol>
                    </div>
                </form>
            </x-modal>

            <!-- MODAL UBAH ORMAWA -->
            <x-modal nama="edit-ormawa" judul="Ubah Data Organisasi Mahasiswa" ukuran="lg">
                <form
                    :action="ormawaTerpilih ? '{{ url('/dasbor/super-admin/master-data/ormawa') }}/' + ormawaTerpilih.id : '#'"
                    method="POST"
                    class="space-y-4 text-xs"
                >
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1 sm:col-span-2">
                            <label class="block font-semibold text-[#191919]">Nama Organisasi Mahasiswa <span class="text-[#BB080B]">*</span></label>
                            <input
                                type="text"
                                name="nama"
                                x-model="ormawaTerpilih ? ormawaTerpilih.nama : ''"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                            >
                        </div>

                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Jenis Organisasi <span class="text-[#BB080B]">*</span></label>
                            <select name="jenis" x-model="ormawaTerpilih ? ormawaTerpilih.jenis : 'Ormawa'" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                                @foreach($daftarJenis as $jns)
                                    <option value="{{ $jns }}">{{ $jns }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Status <span class="text-[#BB080B]">*</span></label>
                            <select name="status" x-model="ormawaTerpilih ? ormawaTerpilih.status : 'Aktif'" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                                @foreach($daftarStatus as $st)
                                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Periode Kepengurusan</label>
                            <input type="text" name="periode_kepengurusan" x-model="ormawaTerpilih ? ormawaTerpilih.periode_kepengurusan : ''" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                        </div>

                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Nomor SK</label>
                            <input type="text" name="nomor_sk" x-model="ormawaTerpilih ? ormawaTerpilih.nomor_sk : ''" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white font-mono text-xs text-[#191919]">
                        </div>

                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Tanggal SK</label>
                            <input type="date" name="tanggal_sk" x-model="ormawaTerpilih ? ormawaTerpilih.tanggal_sk : ''" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                        </div>

                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Nama Penanggung Jawab</label>
                            <input type="text" name="nama_penanggung_jawab" x-model="ormawaTerpilih ? ormawaTerpilih.nama_penanggung_jawab : ''" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                        </div>

                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">NIM Penanggung Jawab</label>
                            <input type="text" name="nim_penanggung_jawab" x-model="ormawaTerpilih ? ormawaTerpilih.nim_penanggung_jawab : ''" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white font-mono text-xs text-[#191919]">
                        </div>

                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Program Studi</label>
                            <input type="text" name="prodi_penanggung_jawab" x-model="ormawaTerpilih ? ormawaTerpilih.prodi_penanggung_jawab : ''" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                        </div>

                        <div class="space-y-1 sm:col-span-2">
                            <label class="block font-semibold text-[#191919]">Catatan Data</label>
                            <textarea name="catatan" rows="2" x-model="ormawaTerpilih ? ormawaTerpilih.catatan : ''" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]"></textarea>
                        </div>

                        <div class="space-y-1 sm:col-span-2">
                            <label class="block font-semibold text-[#191919]">Keterangan Perubahan (dicatat di tabel riwayat)</label>
                            <input
                                type="text"
                                name="catatan_perubahan"
                                placeholder="Contoh: Pergantian ketua periode baru atau penetapan nomor SK Dekan"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]"
                            >
                        </div>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-edit-ormawa'))">
                            Batal
                        </x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">
                            Simpan Perubahan
                        </x-tombol>
                    </div>
                </form>
            </x-modal>

            <!-- MODAL UNGGAH DOKUMEN ORMAWA -->
            <x-modal nama="unggah-dokumen-ormawa" judul="Unggah Dokumen Organisasi Mahasiswa" ukuran="md">
                <form
                    :action="ormawaTerpilih ? '{{ url('/dasbor/super-admin/master-data/ormawa') }}/' + ormawaTerpilih.id + '/dokumen' : '#'"
                    method="POST"
                    enctype="multipart/form-data"
                    class="space-y-4 text-xs"
                >
                    @csrf
                    <div class="p-3 rounded-xl bg-[#F0EDE8]/60 border border-[#C9C5BE]">
                        <span class="text-neutral-500 block">Organisasi Mahasiswa:</span>
                        <strong class="text-[#191919]" x-text="ormawaTerpilih ? ormawaTerpilih.nama : '-'"></strong>
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Jenis Dokumen <span class="text-[#BB080B]">*</span></label>
                        <select name="jenis_dokumen" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                            @foreach($daftarJenisDokumen as $kodeDok => $labelDok)
                                <option value="{{ $kodeDok }}">{{ $labelDok }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Nama Dokumen <span class="text-[#BB080B]">*</span></label>
                        <input
                            type="text"
                            name="nama_dokumen"
                            required
                            placeholder="Contoh: SK Kepengurusan BEM FRS 2026/2027"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]"
                        >
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Periode Kepengurusan</label>
                        <input
                            type="text"
                            name="periode_kepengurusan"
                            x-bind:value="ormawaTerpilih ? (ormawaTerpilih.periode_kepengurusan || '') : ''"
                            placeholder="Contoh: 2026/2027"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]"
                        >
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Berkas Dokumen <span class="text-[#BB080B]">*</span></label>
                        <input
                            type="file"
                            name="berkas"
                            required
                            accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                            class="w-full text-xs text-neutral-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#1B4D89] file:text-white hover:file:bg-[#153D6D]"
                        >
                        <span class="text-[11px] text-neutral-500 block">Format: PDF, DOC, DOCX, JPG, atau PNG (maks. 10 MB).</span>
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Keterangan</label>
                        <textarea name="keterangan" rows="2" placeholder="Catatan dokumen yang diserahkan..." class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]"></textarea>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-unggah-dokumen-ormawa'))">
                            Batal
                        </x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">
                            Simpan &amp; Arsipkan
                        </x-tombol>
                    </div>
                </form>
            </x-modal>

            <!-- MODAL HAPUS ORMAWA -->
            <x-modal nama="hapus-ormawa" judul="Hapus Data Organisasi Mahasiswa" ukuran="md">
                <form
                    :action="ormawaTerpilih ? '{{ url('/dasbor/super-admin/master-data/ormawa') }}/' + ormawaTerpilih.id : '#'"
                    method="POST"
                    class="space-y-4 text-xs"
                >
                    @csrf
                    @method('DELETE')

                    <template x-if="ormawaTerpilih && (ormawaTerpilih.dokumen_count > 0 || ormawaTerpilih.punya_pengajuan)">
                        <div class="p-3.5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] space-y-2">
                            <span class="font-bold block text-sm">Penghapusan Diblokir!</span>
                            <p class="leading-relaxed">
                                Data Ormawa <strong x-text="ormawaTerpilih.nama"></strong> tidak dapat dihapus karena masih memiliki arsip dokumen atau riwayat pengajuan SK terkait.
                            </p>
                        </div>
                    </template>

                    <template x-if="ormawaTerpilih && ormawaTerpilih.dokumen_count == 0 && !ormawaTerpilih.punya_pengajuan">
                        <div class="p-3.5 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-[#BB080B] space-y-1">
                            <span class="font-bold block">Konfirmasi Hapus Ormawa:</span>
                            <p class="leading-relaxed">
                                Apakah Anda yakin ingin menghapus data <strong x-text="ormawaTerpilih.nama"></strong>?
                            </p>
                        </div>
                    </template>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-hapus-ormawa'))">
                            Tutup
                        </x-tombol>
                        <template x-if="ormawaTerpilih && ormawaTerpilih.dokumen_count == 0 && !ormawaTerpilih.punya_pengajuan">
                            <x-tombol type="submit" varian="bahaya" ukuran="sm">
                                Ya, Hapus Ormawa
                            </x-tombol>
                        </template>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
