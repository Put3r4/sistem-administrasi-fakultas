<x-layouts.app>
    <x-slot:title>Ruang Kerja Kepala Laboratorium - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Ruang Kerja Laboratorium']
        ]
    </x-slot:breadcrumbs>

    @php
        $tabQuery = request('tab');
        if (in_array($tabQuery, ['ruangan', 'inventaris'], true)) {
            $tabAwal = $tabQuery;
        } elseif (request()->has('page_inventaris') && ! request()->has('page_ruangan')) {
            $tabAwal = 'inventaris';
        } else {
            $tabAwal = 'ruangan';
        }
    @endphp

    <div 
        class="space-y-6"
        x-data="{
            tabAktif: @js($tabAwal),
            modalSetujui: false,
            modalTolak: false,
            modalBatalkan: false,
            modalSerahTerima: false,
            modalKembali: false,
            konfirmasiKembali: false,
            targetItem: null,
            tipeTarget: 'ruangan',
            urlSetujui: '',
            pesanSetujui: '',
            jenisSetujui: 'ruangan',
            inspeksiKeluarItems: [],
            catatanSetujuiKeluar: '',
            jamSelesaiOverride: '',
            lewatiBatasJamOverride: false,
            alasanTolak: '',
            alasanBatalkan: '',
            catatanSerahTerima: '',
            catatanKembali: '',
            laporanKembaliItems: [],

            bukaSetujui(url, pesan, jenis = 'ruangan', item = null) {
                this.urlSetujui = url;
                this.pesanSetujui = pesan;
                this.jenisSetujui = jenis;
                this.catatanSetujuiKeluar = '';
                this.jamSelesaiOverride = (jenis === 'ruangan' && item && item.jam_selesai) ? String(item.jam_selesai).slice(0, 5) : '';
                this.lewatiBatasJamOverride = false;
                this.inspeksiKeluarItems = (jenis === 'inventaris' && item && item.details)
                    ? item.details.map(d => ({
                        detail_id: d.id,
                        nama: d.inventaris ? d.inventaris.nama : 'Barang #' + d.inventaris_id,
                        jumlah_pinjam: d.jumlah_pinjam,
                        kondisi_awal: d.kondisi_awal || 'Baik, lengkap, siap pakai',
                        kelengkapan: (d.kelengkapan || []).map(k => ({
                            id: k.id,
                            nama: k.nama,
                            jumlah: k.jumlah,
                            kondisi_keluar: k.kondisi_keluar || 'baik'
                        }))
                    }))
                    : [];
                this.modalSetujui = true;
            },
            bukaTolak(item, tipe) {
                this.targetItem = item;
                this.tipeTarget = tipe;
                this.alasanTolak = '';
                this.modalTolak = true;
            },
            bukaBatalkan(item, tipe) {
                this.targetItem = item;
                this.tipeTarget = tipe;
                this.alasanBatalkan = '';
                this.modalBatalkan = true;
            },
            bukaSerahTerima(item) {
                this.targetItem = item;
                this.catatanSerahTerima = '';
                this.modalSerahTerima = true;
            },
            bukaKembali(item) {
                this.targetItem = item;
                this.catatanKembali = '';
                this.konfirmasiKembali = false;
                this.laporanKembaliItems = (item.details || []).map(d => ({
                    detail_id: d.id,
                    nama: d.inventaris ? d.inventaris.nama : 'Barang #' + d.inventaris_id,
                    jumlah_pinjam: d.jumlah_pinjam,
                    layak: d.jumlah_pinjam,
                    rusak: 0,
                    hilang: 0,
                    catatan: '',
                    kelengkapan: (d.kelengkapan || []).map(k => ({ id: k.id, nama: k.nama, jumlah: k.jumlah, kondisi: 'kembali' }))
                }));
                this.modalKembali = true;
            }
        }"
    >
        <!-- Judul Halaman -->
        <x-judul-halaman 
            judul="Ruang Kerja Kepala Laboratorium"
        >
            <x-slot:aksi>
                <a 
                    href="{{ route('dasbor.sarpras.pemantauan') }}" 
                    class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-all flex items-center gap-2 shadow-xs"
                >
                    <svg class="w-4 h-4 text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>Pemantauan & Arsip</span>
                </a>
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

        <!-- Tab Navigasi -->
        <div class="border-b border-[#E5E0D8] flex gap-2">
            <button 
                type="button" 
                @click="tabAktif = 'ruangan'"
                :class="tabAktif === 'ruangan' ? 'border-[#BB080B] text-[#BB080B] font-bold' : 'border-transparent text-neutral-600 hover:text-[#191919]'"
                class="px-4 py-3 border-b-2 text-xs font-semibold transition-all flex items-center gap-2"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                <span>Ruangan Laboratorium</span>
                @if($antreanRuangan->where('status.value', 'diajukan')->count() > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-red-100 text-[#BB080B] font-bold font-mono">{{ $antreanRuangan->where('status.value', 'diajukan')->count() }}</span>
                @endif
            </button>

            <button 
                type="button" 
                @click="tabAktif = 'inventaris'"
                :class="tabAktif === 'inventaris' ? 'border-[#BB080B] text-[#BB080B] font-bold' : 'border-transparent text-neutral-600 hover:text-[#191919]'"
                class="px-4 py-3 border-b-2 text-xs font-semibold transition-all flex items-center gap-2"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                <span>Inventaris Laboratorium</span>
                @if($antreanInventaris->where('status.value', 'diajukan')->count() > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-red-100 text-[#BB080B] font-bold font-mono">{{ $antreanInventaris->where('status.value', 'diajukan')->count() }}</span>
                @endif
            </button>
        </div>

        <!-- TAB 1: RESERVASI RUANGAN LAB -->
        <div x-show="tabAktif === 'ruangan'" class="space-y-4">
            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Nomor Permohonan</th>
                        <th class="px-4 py-3 text-left">Pemohon</th>
                        <th class="px-4 py-3 text-left">Laboratorium</th>
                        <th class="px-4 py-3 text-left">Jadwal Praktikum / Pemakaian</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right">Aksi Putusan</th>
                    </tr>
                </x-slot:header>

                @forelse($antreanRuangan as $p)
                    <tr class="hover:bg-[#F0EDE8]/40 transition-colors">
                        <td class="px-4 py-3.5 font-mono text-xs font-bold text-[#191919] whitespace-nowrap">
                            <a href="{{ route('dasbor.sarpras.pemantauan.ruangan', $p) }}" class="text-[#BB080B] hover:underline">
                                {{ $p->nomor_peminjaman }}
                            </a>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-[#191919]">
                            <div class="font-bold">{{ $p->user?->nama ?? '-' }}</div>
                            <div class="text-[11px] text-neutral-500 font-mono">{{ $p->user?->profilMahasiswa?->nim ?? $p->user?->profilDosen?->nidn ?? $p->user?->email }}</div>
                            @if($p->nama_organisasi)
                                <div class="mt-0.5 text-[10px] text-purple-700 bg-purple-50 inline-block px-1.5 py-0.5 rounded font-semibold">{{ $p->nama_organisasi }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs font-semibold text-[#191919] whitespace-nowrap">
                            {{ $p->labelRuangan() }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-700 whitespace-nowrap">
                            <div class="font-semibold">{{ $p->labelRentang() }}</div>
                            <div class="text-xs text-neutral-600">{{ $p->labelDurasi() }}</div>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <x-lencana-status :status="$p->status" />
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1.5">
                            @if($p->status->value === 'diajukan')
                                <button 
                                    type="button" 
                                    @click="bukaSetujui('{{ route('dasbor.dosen.laboratorium.ruangan.setujui', $p) }}', 'Apakah Anda yakin ingin menyetujui permohonan penggunaan laboratorium ini?', 'ruangan', {{ json_encode(['jam_selesai' => $p->jam_selesai]) }})" 
                                    class="min-h-[40px] px-3.5 py-1.5 rounded-xl bg-[#1E6B37] hover:bg-[#16522a] text-white text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                                >
                                    Setujui
                                </button>
                                <button 
                                    type="button" 
                                    @click="bukaTolak({{ json_encode($p) }}, 'ruangan')"
                                    class="min-h-[40px] px-3.5 py-1.5 rounded-xl border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    Tolak
                                </button>
                            @elseif($p->status->value === 'menunggu_verifikasi_selesai')
                                <a href="{{ route('dasbor.sarpras.pemantauan.ruangan', $p) }}#seksi-verifikasi-penggunaan" class="min-h-[40px] inline-flex items-center px-3.5 py-1.5 rounded-xl bg-[#191919] hover:bg-neutral-800 text-white text-xs font-semibold transition-colors">
                                    Verifikasi Selesai
                                </a>
                            @endif
                            @can('batalkanOlehPetugas', $p)
                                <button 
                                    type="button" 
                                    @click="bukaBatalkan({{ json_encode(['id' => $p->id, 'nomor_peminjaman' => $p->nomor_peminjaman]) }}, 'ruangan')"
                                    class="min-h-[40px] px-3.5 py-1.5 rounded-xl border border-[#BB080B] bg-[#FDE8E8] text-[#BB080B] hover:bg-[#BB080B] hover:text-white text-xs font-bold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    Batalkan
                                </button>
                            @endcan
                            <a href="{{ route('dasbor.sarpras.pemantauan.ruangan', $p) }}" class="min-h-[40px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                                Periksa
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-xs text-neutral-500">
                            Tidak ada permohonan penggunaan laboratorium dalam cakupan Anda.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>

            <div class="mt-4">
                {{ $antreanRuangan->links() }}
            </div>
        </div>

        <!-- TAB 2: INVENTARIS LAB -->
        <div x-show="tabAktif === 'inventaris'" class="space-y-4">
            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Nomor Permohonan</th>
                        <th class="px-4 py-3 text-left">Peminjam</th>
                        <th class="px-4 py-3 text-left">Daftar Barang Lab</th>
                        <th class="px-4 py-3 text-left">Rentang Pinjam</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right">Aksi Sirkulasi</th>
                    </tr>
                </x-slot:header>

                @forelse($antreanInventaris as $inv)
                    @php
                        $bisaPutuskan = auth()->user()->isKepalaLabUntukPeminjamanInventaris($inv);
                    @endphp
                    <tr class="hover:bg-[#F0EDE8]/40 transition-colors {{ $inv->status->value === 'terlambat' ? 'bg-red-50/50' : '' }}">
                        <td class="px-4 py-3.5 font-mono text-xs font-bold text-[#191919] whitespace-nowrap">
                            <a href="{{ route('dasbor.sarpras.pemantauan.inventaris', $inv) }}" class="text-[#BB080B] hover:underline">
                                {{ $inv->nomor_peminjaman }}
                            </a>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-[#191919]">
                            <div class="font-bold">{{ $inv->user?->nama ?? '-' }}</div>
                            <div class="text-[11px] text-neutral-500 font-mono">{{ $inv->user?->profilMahasiswa?->nim ?? $inv->user?->profilDosen?->nidn ?? $inv->user?->email }}</div>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-700">
                            <ul class="space-y-0.5">
                                @foreach($inv->details as $d)
                                    <li>
                                        <span class="font-bold font-mono text-[#191919]">{{ $d->jumlah_pinjam }}x</span> {{ $d->inventaris?->nama ?? '-' }} <span class="text-[11px] text-neutral-400">({{ $d->inventaris?->ruangan?->nama ?? '-' }})</span>
                                        @if($d->kelengkapan->isNotEmpty())
                                            <span class="block text-[11px] text-neutral-500">Termasuk: {{ $d->kelengkapan->map(fn ($k) => $k->nama.($k->jumlah > 1 ? ' ('.$k->jumlah.')' : ''))->implode(', ') }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-700 whitespace-nowrap">
                            <div>{{ $inv->tanggal_pinjam ? \Carbon\Carbon::parse($inv->tanggal_pinjam)->format('d/m/Y') : '-' }} s.d.</div>
                            <div class="font-semibold {{ $inv->status->value === 'terlambat' ? 'text-[#BB080B] font-bold' : '' }}">
                                {{ $inv->rencana_kembali ? \Carbon\Carbon::parse($inv->rencana_kembali)->format('d/m/Y') : '-' }}
                            </div>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <x-lencana-status :status="$inv->status" />
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1.5">
                            @if(! $bisaPutuskan)
                                <span class="text-[11px] text-neutral-400 italic">Memuat barang di luar cakupan</span>
                            @elseif($inv->status->value === 'diajukan')
                                <button 
                                    type="button" 
                                    @click="bukaSetujui('{{ route('dasbor.dosen.laboratorium.inventaris.setujui', $inv) }}', 'Periksa kondisi barang & kelengkapan laboratorium sebelum menyetujui. Status akan menjadi Dipinjam.', 'inventaris', {{ json_encode($inv) }})" 
                                    class="min-h-[40px] px-3.5 py-1.5 rounded-xl bg-[#1E6B37] hover:bg-[#16522a] text-white text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                                >
                                    Setujui
                                </button>
                                <button 
                                    type="button" 
                                    @click="bukaTolak({{ json_encode($inv) }}, 'inventaris')"
                                    class="min-h-[40px] px-3.5 py-1.5 rounded-xl border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    Tolak
                                </button>
                            @elseif(in_array($inv->status->value, ['dipinjam', 'terlambat'], true))
                                <span class="inline-block max-w-[11rem] text-[11px] text-neutral-500 italic whitespace-normal text-right">Menunggu pengembalian + swafoto dari peminjam</span>
                            @elseif(in_array($inv->status->value, ['dikembalikan', 'menunggu_konfirmasi'], true))
                                <button 
                                    type="button" 
                                    @click="bukaKembali({{ json_encode($inv) }})"
                                    class="min-h-[40px] px-3.5 py-1.5 rounded-xl bg-[#191919] hover:bg-neutral-800 text-white text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-600"
                                >
                                    Verifikasi Pengembalian
                                </button>
                            @endif
                            @can('batalkanOlehPetugas', $inv)
                                <button 
                                    type="button" 
                                    @click="bukaBatalkan({{ json_encode(['id' => $inv->id, 'nomor_peminjaman' => $inv->nomor_peminjaman]) }}, 'inventaris')"
                                    class="min-h-[40px] px-3.5 py-1.5 rounded-xl border border-[#BB080B] bg-[#FDE8E8] text-[#BB080B] hover:bg-[#BB080B] hover:text-white text-xs font-bold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    Batalkan
                                </button>
                            @endcan
                            <a href="{{ route('dasbor.sarpras.pemantauan.inventaris', $inv) }}" class="min-h-[40px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                                Periksa
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-xs text-neutral-500">
                            Tidak ada sirkulasi peminjaman inventaris laboratorium saat ini.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>

            <div class="mt-4">
                {{ $antreanInventaris->links() }}
            </div>
        </div>

        <!-- MODAL BATALKAN PERMOHONAN (PERMANEN) -->
        <div 
            x-show="modalBatalkan" 
            x-cloak 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50"
            @keydown.escape.window="modalBatalkan = false"
        >
            <div class="bg-white rounded-3xl p-6 max-w-md w-full space-y-4 shadow-xl border-2 border-[#BB080B]">
                <h3 class="text-sm font-bold text-[#BB080B]">Batalkan Permohonan Permanen</h3>
                <p class="text-xs text-neutral-600 leading-relaxed">
                    Permohonan <span class="font-mono font-bold text-[#191919]" x-text="targetItem ? targetItem.nomor_peminjaman : ''"></span> akan berstatus <strong>Dibatalkan</strong>.
                    Lembar disposisi ber-QR (jika ada) ikut dicabut. Tindakan ini tidak dapat dibatalkan.
                </p>

                <form 
                    :action="tipeTarget === 'ruangan' 
                        ? '{{ url('/dasbor/dosen/laboratorium/ruangan') }}/' + (targetItem ? targetItem.id : '') + '/batalkan' 
                        : '{{ url('/dasbor/dosen/laboratorium/inventaris') }}/' + (targetItem ? targetItem.id : '') + '/batalkan'" 
                    method="POST" 
                    class="space-y-4"
                >
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Alasan Pembatalan <span class="text-red-600">*</span></label>
                        <textarea 
                            name="alasan_pembatalan" 
                            x-model="alasanBatalkan" 
                            required 
                            minlength="5" 
                            maxlength="1000"
                            rows="3" 
                            class="w-full text-xs p-3 rounded-xl border border-[#C9C5BE] focus:border-[#BB080B] focus:ring-1 focus:ring-[#BB080B] outline-none"
                            placeholder="Contoh: Laboratorium sedang dalam perawatan mendadak..."
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalBatalkan = false" class="min-h-[44px] px-4 py-2 rounded-xl border border-[#C9C5BE] text-xs font-semibold text-neutral-700 hover:bg-[#F0EDE8] transition-colors">
                            Tidak
                        </button>
                        <button type="submit" :disabled="alasanBatalkan.trim().length < 5" class="min-h-[44px] px-5 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold transition-colors">
                            Ya, Batalkan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL TOLAK PERMOHONAN -->
        <div 
            x-show="modalTolak" 
            x-cloak 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50"
            @keydown.escape.window="modalTolak = false"
        >
            <div class="bg-white rounded-3xl p-6 max-w-md w-full space-y-4 shadow-xl border border-[#E5E0D8]">
                <h3 class="text-sm font-bold text-[#191919]">Kembalikan untuk Perbaikan</h3>
                <p class="text-xs text-neutral-600">
                    Permohonan <span class="font-mono font-bold text-[#191919]" x-text="targetItem ? targetItem.nomor_peminjaman : ''"></span> akan dikembalikan ke pemohon untuk perbaikan (bukan penolakan permanen).
                </p>

                <form 
                    :action="tipeTarget === 'ruangan' 
                        ? '{{ url('/dasbor/dosen/laboratorium/ruangan') }}/' + (targetItem ? targetItem.id : '') + '/tolak' 
                        : '{{ url('/dasbor/dosen/laboratorium/inventaris') }}/' + (targetItem ? targetItem.id : '') + '/tolak'" 
                    method="POST" 
                    class="space-y-4"
                >
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Catatan Perbaikan <span class="text-red-600">*</span></label>
                        <textarea 
                            name="alasan_penolakan" 
                            x-model="alasanTolak" 
                            required 
                            minlength="5" 
                            maxlength="500"
                            rows="3" 
                            class="w-full text-xs p-3 rounded-xl border border-[#C9C5BE] focus:border-[#BB080B] focus:ring-1 focus:ring-[#BB080B] outline-none"
                            placeholder="Catatan perbaikan untuk pemohon..."
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalTolak = false" class="min-h-[44px] px-4 py-2 rounded-xl border border-[#C9C5BE] text-xs font-semibold text-neutral-700 hover:bg-[#F0EDE8] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                            Tidak
                        </button>
                        <button type="submit" :disabled="alasanTolak.trim().length < 5" class="min-h-[44px] px-5 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                            Ya
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL CATAT SERAH TERIMA FISIK -->
        <div 
            x-show="modalSerahTerima" 
            x-cloak 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50"
            @keydown.escape.window="modalSerahTerima = false"
        >
            <div class="bg-white rounded-3xl p-6 max-w-md w-full space-y-4 shadow-xl border border-[#E5E0D8]">
                <h3 class="text-sm font-bold text-[#191919]">Catat Serah Terima Barang Laboratorium</h3>
                <p class="text-xs text-neutral-600">
                    Konfirmasi penyerahan fisik barang laboratorium untuk nomor <span class="font-mono font-bold text-[#191919]" x-text="targetItem ? targetItem.nomor_peminjaman : ''"></span>.
                </p>

                <form 
                    :action="'{{ url('/dasbor/dosen/laboratorium/inventaris') }}/' + (targetItem ? targetItem.id : '') + '/serah-terima'" 
                    method="POST" 
                    class="space-y-4"
                >
                    @csrf
                    <x-bukti-swafoto-inventaris kunci="mulai" />

                    <div class="space-y-1.5 text-xs" x-show="targetItem && (targetItem.details || []).some(d => (d.kelengkapan || []).length)">
                        <span class="block font-semibold text-neutral-700">Kelengkapan yang diserahkan</span>
                        <template x-for="d in (targetItem ? (targetItem.details || []) : [])" :key="d.id">
                            <div x-show="(d.kelengkapan || []).length" class="p-2.5 rounded-xl bg-[#F0EDE8]/50 border border-[#E5E0D8]">
                                <p class="font-bold text-[#191919]" x-text="d.inventaris ? d.inventaris.nama : 'Barang #' + d.inventaris_id"></p>
                                <ul class="mt-1 list-disc pl-4 text-neutral-700">
                                    <template x-for="k in d.kelengkapan" :key="k.id">
                                        <li x-text="k.nama + ' x' + k.jumlah"></li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Catatan Kelengkapan / Kondisi Awal</label>
                        <textarea 
                            name="catatan_serah_terima" 
                            x-model="catatanSerahTerima" 
                            rows="3" 
                            class="w-full text-xs p-3 rounded-xl border border-[#C9C5BE] focus:border-[#BB080B] outline-none"
                            placeholder="Catatan kelengkapan saat penyerahan..."
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalSerahTerima = false" class="min-h-[44px] px-4 py-2 rounded-xl border border-[#C9C5BE] text-xs font-semibold text-neutral-700 hover:bg-[#F0EDE8] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                            Batal
                        </button>
                        <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                            Konfirmasi Serah Terima
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL KONFIRMASI PENGEMBALIAN & INSPEKSI FISIK -->
        <div 
            x-show="modalKembali" 
            x-cloak 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 overflow-y-auto"
            @keydown.escape.window="modalKembali = false"
        >
            <div class="bg-white rounded-3xl p-6 max-w-lg w-full space-y-4 shadow-xl border border-[#E5E0D8] my-8">
                <h3 class="text-sm font-bold text-[#191919]">Inspeksi Pengembalian Barang Laboratorium</h3>
                <p class="text-xs text-neutral-600">
                    Masukkan hasil inspeksi fisik kuantitas barang layak, rusak, dan hilang.
                </p>

                <form 
                    :action="'{{ url('/dasbor/dosen/laboratorium/inventaris') }}/' + (targetItem ? targetItem.id : '') + '/pengembalian'" 
                    method="POST" 
                    class="space-y-4"
                    @submit.prevent="konfirmasiKembali ? $el.submit() : (konfirmasiKembali = true)"
                >
                    @csrf
                    <x-bukti-swafoto-inventaris kunci="selesai" />

                    <div class="space-y-3 max-h-64 overflow-y-auto pr-1">
                        <template x-for="(item, idx) in laporanKembaliItems" :key="item.detail_id">
                            <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/50 border border-[#E5E0D8] space-y-2 text-xs">
                                <div class="flex justify-between font-bold text-[#191919]">
                                    <span x-text="item.nama"></span>
                                    <span class="font-mono text-neutral-600">Dipinjam: <span x-text="item.jumlah_pinjam"></span> unit</span>
                                </div>
                                <input type="hidden" :name="'items[' + idx + '][detail_id]'" :value="item.detail_id">
                                
                                <div class="grid grid-cols-3 gap-2">
                                    <div>
                                        <label class="block text-[11px] text-green-700 font-semibold mb-0.5">Layak</label>
                                        <input 
                                            type="number" 
                                            min="0" 
                                            :max="item.jumlah_pinjam" 
                                            :name="'items[' + idx + '][layak]'" 
                                            x-model.number="item.layak" 
                                            class="w-full min-h-[40px] p-2 text-xs font-mono rounded-lg border border-[#C9C5BE] outline-none focus:border-[#BB080B]"
                                        >
                                    </div>
                                    <div>
                                        <label class="block text-[11px] text-amber-700 font-semibold mb-0.5">Rusak</label>
                                        <input 
                                            type="number" 
                                            min="0" 
                                            :max="item.jumlah_pinjam" 
                                            :name="'items[' + idx + '][rusak]'" 
                                            x-model.number="item.rusak" 
                                            class="w-full min-h-[40px] p-2 text-xs font-mono rounded-lg border border-[#C9C5BE] outline-none focus:border-[#BB080B]"
                                        >
                                    </div>
                                    <div>
                                        <label class="block text-[11px] text-red-700 font-semibold mb-0.5">Hilang</label>
                                        <input 
                                            type="number" 
                                            min="0" 
                                            :max="item.jumlah_pinjam" 
                                            :name="'items[' + idx + '][hilang]'" 
                                            x-model.number="item.hilang" 
                                            class="w-full min-h-[40px] p-2 text-xs font-mono rounded-lg border border-[#C9C5BE] outline-none focus:border-[#BB080B]"
                                        >
                                    </div>
                                </div>

                                <div x-show="(item.rusak > 0 || item.hilang > 0)">
                                    <label class="block text-[11px] text-[#BB080B] font-semibold mb-0.5">Catatan Kerusakan/Kehilangan <span class="text-red-600">*</span></label>
                                    <input 
                                        type="text" 
                                        :name="'items[' + idx + '][catatan]'" 
                                        x-model="item.catatan" 
                                        placeholder="Kondisi kerusakan..."
                                        class="w-full min-h-[40px] p-2 text-xs rounded-lg border border-red-300 outline-none focus:border-[#BB080B]"
                                    >
                                </div>

                                <div x-show="item.kelengkapan.length" class="pt-2 border-t border-[#E5E0D8] space-y-1.5">
                                    <span class="block text-[11px] font-semibold text-neutral-700">Kelengkapan (catatan kondisi, tidak mengubah stok)</span>
                                    <template x-for="k in item.kelengkapan" :key="k.id">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[11px] text-[#191919]" x-text="k.nama + ' x' + k.jumlah"></span>
                                            <select :name="'kelengkapan[' + k.id + ']'" x-model="k.kondisi" class="min-h-[36px] px-2 text-[11px] rounded-lg border border-[#C9C5BE] bg-white outline-none focus:border-[#BB080B]">
                                                <option value="kembali">Kembali</option>
                                                <option value="rusak">Rusak</option>
                                                <option value="hilang">Hilang</option>
                                            </select>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Catatan Pengembalian Umum</label>
                        <textarea 
                            name="catatan_pengembalian" 
                            x-model="catatanKembali" 
                            rows="2" 
                            class="w-full text-xs p-3 rounded-xl border border-[#C9C5BE] focus:border-[#BB080B] outline-none"
                            placeholder="Catatan inspeksi akhir..."
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2" x-show="! konfirmasiKembali">
                        <button type="button" @click="modalKembali = false" class="min-h-[44px] px-4 py-2 rounded-xl border border-[#C9C5BE] text-xs font-semibold text-neutral-700 hover:bg-[#F0EDE8] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                            Tidak
                        </button>
                        <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl bg-[#191919] hover:bg-neutral-800 text-white text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-600">
                            Konfirmasi Selesai
                        </button>
                    </div>

                    <div x-show="konfirmasiKembali" class="p-4 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] space-y-3">
                        <p class="text-xs text-[#191919]">Sahkan pengembalian dan selesaikan sirkulasi inventaris laboratorium ini?</p>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="konfirmasiKembali = false" class="min-h-[40px] px-4 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold">Tidak</button>
                            <button type="submit" class="min-h-[40px] px-5 py-1.5 rounded-xl bg-[#191919] text-white text-xs font-bold">Ya</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Persetujuan Laboratorium (Ya / Tidak + Inspeksi Keluar / Override Jam) -->
        <div x-show="modalSetujui" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-2xs">
            <div @click.away="modalSetujui = false" class="bg-surface rounded-3xl max-w-lg w-full max-h-[90vh] overflow-y-auto p-6 border border-slate-warm shadow-xl space-y-4">
                <h3 class="text-base font-bold text-carbon" x-text="jenisSetujui === 'inventaris' ? 'Inspeksi Keluar & Persetujuan Laboratorium' : 'Konfirmasi Persetujuan Ruangan Laboratorium'"></h3>
                <p class="text-xs text-carbon-body leading-relaxed" x-text="pesanSetujui"></p>
                <form :action="urlSetujui" method="POST" class="space-y-4">
                    @csrf
                    <template x-if="jenisSetujui === 'inventaris'">
                        <div class="space-y-3">
                            <template x-for="item in inspeksiKeluarItems" :key="item.detail_id">
                                <div class="p-3 rounded-xl bg-carrara/50 border border-slate-subtle space-y-2 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-carbon" x-text="item.nama"></span>
                                        <span class="font-mono text-carbon-muted tabular-nums" x-text="item.jumlah_pinjam + ' unit'"></span>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-carbon-body mb-1">Kondisi Fisik Keluar</label>
                                        <input type="text" :name="'kondisi_awal[' + item.detail_id + ']'" x-model="item.kondisi_awal" maxlength="255" class="w-full min-h-[38px] px-3 py-1.5 rounded-lg border border-slate-warm bg-surface text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano">
                                    </div>
                                    <div x-show="item.kelengkapan.length > 0" class="pt-2 border-t border-slate-subtle space-y-1.5">
                                        <span class="block text-[11px] font-semibold text-carbon-body">Checklist Kelengkapan Keluar</span>
                                        <template x-for="k in item.kelengkapan" :key="k.id">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[11px] text-carbon" x-text="k.nama + ' ×' + k.jumlah"></span>
                                                <select :name="'kelengkapan_keluar[' + k.id + ']'" x-model="k.kondisi_keluar" class="min-h-[34px] px-2 text-[11px] rounded-lg border border-slate-warm bg-surface text-carbon focus:outline-none focus:ring-2 focus:ring-milano">
                                                    <option value="baik">Baik &amp; Lengkap</option>
                                                    <option value="kurang_lengkap">Kurang Lengkap</option>
                                                    <option value="rusak_ringan">Rusak Ringan</option>
                                                </select>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                            <div>
                                <label class="block text-xs font-semibold text-carbon-body mb-1">Catatan Serah Terima Keluar (Opsional)</label>
                                <textarea name="catatan_serah_terima" x-model="catatanSetujuiKeluar" rows="2" maxlength="500" placeholder="Catat kondisi khusus barang/kelengkapan sebelum diserahkan..." class="w-full p-2.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano"></textarea>
                            </div>
                        </div>
                    </template>
                    <template x-if="jenisSetujui === 'ruangan'">
                        <div class="space-y-3 text-xs">
                            <div>
                                <label class="block font-semibold text-carbon-body mb-1">Penyesuaian Jam Selesai (Opsional, Khusus Validator)</label>
                                <input type="time" name="jam_selesai_override" x-model="jamSelesaiOverride" class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-slate-warm bg-surface text-xs font-mono text-carbon focus:outline-none focus:ring-2 focus:ring-milano">
                                <p class="text-[11px] text-carbon-muted mt-1">Batas normal ruangan sampai 18:00 WITA. Validator dapat melewati batas ini dengan konfirmasi peringatan.</p>
                            </div>
                            <div x-show="jamSelesaiOverride && jamSelesaiOverride > '18:00'" x-cloak class="p-3 rounded-xl bg-status-warning-bg border border-status-warning-border text-status-warning space-y-2">
                                <p class="font-bold">Peringatan: Di luar batas waktu yang disarankan (melewati pukul 18.00 WITA).</p>
                                <label class="flex items-start gap-2 cursor-pointer">
                                    <input type="checkbox" name="lewati_batas_jam" value="1" x-model="lewatiBatasJamOverride" :required="jamSelesaiOverride && jamSelesaiOverride > '18:00'" class="mt-0.5 rounded border-slate-warm text-milano focus:ring-milano">
                                    <span>Saya menyetujui jadwal di luar batas 18.00 WITA dengan pertimbangan khusus.</span>
                                </label>
                            </div>
                        </div>
                    </template>
                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-subtle">
                        <button type="button" @click="modalSetujui = false" class="min-h-[40px] px-4 py-1.5 rounded-xl border border-slate-warm text-xs font-semibold text-carbon-body hover:bg-carrara transition-colors">
                            Tidak
                        </button>
                        <button type="submit" :disabled="jenisSetujui === 'ruangan' && jamSelesaiOverride && jamSelesaiOverride > '18:00' && !lewatiBatasJamOverride" class="min-h-[40px] px-5 py-1.5 rounded-xl bg-status-success hover:bg-status-success/90 text-surface text-xs font-bold transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                            Ya, Setujui
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
