<x-layouts.app>
    @php
        $namaFakultas = (string) setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem');
        $bisaKelola = auth()->user()?->can('kelola-master-data') ?? false;
    @endphp

    <x-slot:title>Master Data Program Studi - {{ $namaFakultas }}</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Master Data', 'url' => route('dasbor.super-admin.master-data')],
            ['label' => 'Program Studi']
        ]
    </x-slot:breadcrumbs>

    <div
        class="space-y-6"
        x-data="{
            prodiTerpilih: null,
            editForm: { id: null, kode: '', nama: '' },
            fiturForm: { id: null, nama: '', fitur: {} },
            bukaModalEdit(p) {
                this.editForm = { id: p.id, kode: p.kode || '', nama: p.nama || '' };
                window.dispatchEvent(new CustomEvent('buka-modal-edit-prodi'));
            },
            bukaModalFitur(p, fiturState) {
                this.fiturForm = {
                    id: p.id,
                    nama: p.nama || '',
                    fitur: Object.assign({}, fiturState || {}),
                };
                window.dispatchEvent(new CustomEvent('buka-modal-fitur-prodi'));
            },
            bukaModalHapus(p) {
                this.prodiTerpilih = p;
                window.dispatchEvent(new CustomEvent('buka-modal-hapus-prodi'));
            },
            totalTerikat(p) {
                if (!p) return 0;
                return (p.mahasiswa_count || 0)
                    + (p.dosen_count || 0)
                    + (p.jabatan_dosen_count || 0)
                    + (p.ruangans_count || 0)
                    + (p.rekening_tagihan_count || 0)
                    + (p.master_item_tagihan_count || 0)
                    + (p.tagihan_prodi_count || 0);
            }
        }"
    >
        <!-- Judul & Tombol Tambah -->
        <x-judul-halaman
            judul="Master Data Program Studi"
            :deskripsi="'Kelola daftar program studi serta pengaturan fitur layanan per program studi di lingkungan ' . $namaFakultas . '.'"
        >
            <x-slot:aksi>
                @if($bisaKelola)
                    <button
                        type="button"
                        onclick="window.dispatchEvent(new CustomEvent('buka-modal-tambah-prodi'))"
                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-milano hover:bg-milano-hover text-white text-xs font-semibold transition-all shadow-xs flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano focus-visible:ring-offset-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Program Studi</span>
                    </button>
                @endif
            </x-slot:aksi>
        </x-judul-halaman>

        <!-- Alert Notifikasi / Pesan Galat -->
        @if (session('status'))
            <div role="status" class="p-4 rounded-2xl bg-status-success-bg border border-status-success-border text-xs text-status-success font-medium flex items-center gap-2.5">
                <svg class="w-4 h-4 text-status-success shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="p-4 rounded-2xl bg-status-danger-bg border border-status-danger-border space-y-1 text-xs text-status-danger">
                <span class="font-bold block">Peringatan:</span>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Tabel Daftar Program Studi -->
        <div class="p-5 sm:p-6 rounded-2xl bg-surface border border-slate-warm shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-subtle">
                <h2 class="text-base font-bold text-carbon">Daftar Program Studi ({{ $prodiList->count() }})</h2>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Kode</th>
                        <th class="px-4 py-3 text-left">Nama Program Studi</th>
                        <th class="px-4 py-3 text-left">Mahasiswa</th>
                        <th class="px-4 py-3 text-left">Dosen</th>
                        <th class="px-4 py-3 text-left">Fitur Aktif</th>
                        @if($bisaKelola)
                            <th class="px-4 py-3 text-right">Aksi</th>
                        @endif
                    </tr>
                </x-slot:header>

                @forelse($prodiList as $prodi)
                    @php
                        $fiturState = [];
                        foreach (array_keys($katalogFitur ?? []) as $kodeFitur) {
                            $fiturState[$kodeFitur] = $prodi->fiturAktif($kodeFitur);
                        }
                    @endphp
                    <tr class="hover:bg-carrara/40 transition-colors">
                        <td class="px-4 py-3.5 font-mono text-xs font-bold text-carbon whitespace-nowrap">
                            {{ $prodi->kode }}
                        </td>
                        <td class="px-4 py-3.5 font-bold text-xs text-carbon">
                            {{ $prodi->nama }}
                            <span class="block text-[11px] font-normal text-carbon-muted tabular-nums">
                                {{ $prodi->jabatan_dosen_count }} riwayat jabatan
                            </span>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-xs font-mono tabular-nums text-carbon-body">
                            {{ $prodi->mahasiswa_count }} orang
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-xs font-mono tabular-nums text-carbon-body">
                            {{ $prodi->dosen_count }} orang
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($katalogFitur ?? [] as $kodeFitur => $metaFitur)
                                    @php $aktif = $fiturState[$kodeFitur] ?? true; @endphp
                                    <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $aktif ? 'bg-status-success-bg border-status-success-border text-status-success' : 'bg-chalk border-slate-warm text-carbon-muted' }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $aktif ? 'bg-status-success' : 'bg-carbon-muted' }}" aria-hidden="true"></span>
                                        {{ $metaFitur['label'] }}: {{ $aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                @endforeach
                            </div>
                        </td>
                        @if($bisaKelola)
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="bukaModalFitur({{ json_encode(['id' => $prodi->id, 'nama' => $prodi->nama]) }}, {{ json_encode($fiturState) }})"
                                        class="min-h-[36px] px-2.5 py-1.5 rounded-lg border border-status-info-border bg-status-info-bg hover:opacity-90 text-xs font-semibold text-status-info transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano"
                                    >
                                        Atur Fitur
                                    </button>
                                    <button
                                        type="button"
                                        @click="bukaModalEdit({{ json_encode(['id' => $prodi->id, 'kode' => $prodi->kode, 'nama' => $prodi->nama]) }})"
                                        class="min-h-[36px] px-2.5 py-1.5 rounded-lg border border-slate-warm bg-surface hover:bg-chalk text-xs font-semibold text-carbon transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano"
                                    >
                                        Ubah
                                    </button>
                                    <button
                                        type="button"
                                        @click="bukaModalHapus({{ json_encode($prodi->only(['id', 'kode', 'nama', 'mahasiswa_count', 'dosen_count', 'jabatan_dosen_count', 'ruangans_count', 'rekening_tagihan_count', 'master_item_tagihan_count', 'tagihan_prodi_count'])) }})"
                                        class="min-h-[36px] px-2.5 py-1.5 rounded-lg border border-status-danger-border text-milano hover:bg-milano-subtle text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $bisaKelola ? 6 : 5 }}" class="px-4 py-8 text-center text-xs text-carbon-muted">
                            Belum ada master data program studi yang terdaftar.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>
        </div>

        @if($bisaKelola)
            <!-- MODAL TAMBAH PRODI -->
            <x-modal nama="tambah-prodi" judul="Tambah Program Studi Baru" ukuran="md">
                <form action="{{ route('dasbor.super-admin.master-data.prodi.store') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <div class="space-y-1">
                        <label for="tambah-prodi-kode" class="block font-semibold text-carbon">Kode Program Studi <span class="text-milano">*</span></label>
                        <input
                            id="tambah-prodi-kode"
                            type="text"
                            name="kode"
                            maxlength="20"
                            required
                            placeholder="Contoh: IF, TE, TM"
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-slate-warm bg-surface font-mono uppercase text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                        >
                    </div>

                    <div class="space-y-1">
                        <label for="tambah-prodi-nama" class="block font-semibold text-carbon">Nama Program Studi <span class="text-milano">*</span></label>
                        <input
                            id="tambah-prodi-nama"
                            type="text"
                            name="nama"
                            maxlength="100"
                            required
                            placeholder="Contoh: Informatika"
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                        >
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-subtle">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-tambah-prodi'))">
                            Batal
                        </x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">
                            Simpan Program Studi
                        </x-tombol>
                    </div>
                </form>
            </x-modal>

            <!-- MODAL UBAH PRODI -->
            <x-modal nama="edit-prodi" judul="Ubah Data Program Studi" ukuran="md">
                <form
                    :action="editForm.id ? '{{ url('/dasbor/super-admin/master-data/prodi') }}/' + editForm.id : '#'"
                    method="POST"
                    class="space-y-4 text-xs"
                >
                    @csrf
                    @method('PUT')

                    <div class="space-y-1">
                        <label for="edit-prodi-kode" class="block font-semibold text-carbon">Kode Program Studi <span class="text-milano">*</span></label>
                        <input
                            id="edit-prodi-kode"
                            type="text"
                            name="kode"
                            maxlength="20"
                            x-model="editForm.kode"
                            required
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-slate-warm bg-surface font-mono uppercase text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                        >
                    </div>

                    <div class="space-y-1">
                        <label for="edit-prodi-nama" class="block font-semibold text-carbon">Nama Program Studi <span class="text-milano">*</span></label>
                        <input
                            id="edit-prodi-nama"
                            type="text"
                            name="nama"
                            maxlength="100"
                            x-model="editForm.nama"
                            required
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                        >
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-subtle">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-edit-prodi'))">
                            Batal
                        </x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">
                            Simpan Perubahan
                        </x-tombol>
                    </div>
                </form>
            </x-modal>

            <!-- MODAL ATUR FITUR PRODI -->
            <x-modal nama="fitur-prodi" judul="Atur Fitur Program Studi" ukuran="md">
                <form
                    :action="fiturForm.id ? '{{ url('/dasbor/super-admin/master-data/prodi') }}/' + fiturForm.id + '/fitur' : '#'"
                    method="POST"
                    class="space-y-4 text-xs"
                >
                    @csrf
                    @method('PUT')

                    <p class="text-carbon-body leading-relaxed">
                        Atur fitur opsional yang diberlakukan bagi <strong class="text-carbon" x-text="fiturForm.nama"></strong>. Menonaktifkan fitur hanya memblokir pengajuan atau tagihan baru tanpa memengaruhi data yang sudah berjalan.
                    </p>

                    <div class="space-y-3">
                        @foreach($katalogFitur ?? [] as $kodeFitur => $metaFitur)
                            <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-warm bg-carrara/40 hover:bg-carrara/70 cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="fitur[{{ $kodeFitur }}]"
                                    value="1"
                                    x-model="fiturForm.fitur['{{ $kodeFitur }}']"
                                    class="mt-0.5 h-4 w-4 rounded border-slate-warm text-milano focus:ring-milano"
                                >
                                <span class="space-y-0.5">
                                    <span class="block font-bold text-carbon">{{ $metaFitur['label'] }}</span>
                                    <span class="block text-[11px] text-carbon-muted leading-relaxed">{{ $metaFitur['deskripsi'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-subtle">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-fitur-prodi'))">
                            Batal
                        </x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">
                            Simpan Konfigurasi Fitur
                        </x-tombol>
                    </div>
                </form>
            </x-modal>

            <!-- MODAL HAPUS PRODI -->
            <x-modal nama="hapus-prodi" judul="Hapus Program Studi" ukuran="md">
                <form
                    :action="prodiTerpilih ? '{{ url('/dasbor/super-admin/master-data/prodi') }}/' + prodiTerpilih.id : '#'"
                    method="POST"
                    class="space-y-4 text-xs"
                >
                    @csrf
                    @method('DELETE')

                    <!-- Jika masih terhubung dengan data aktif -->
                    <template x-if="prodiTerpilih && totalTerikat(prodiTerpilih) > 0">
                        <div class="p-3.5 rounded-2xl bg-status-warning-bg border border-status-warning-border text-status-warning space-y-2">
                            <span class="font-bold block text-sm">Penghapusan Diblokir</span>
                            <p class="leading-relaxed">
                                Program Studi <strong x-text="prodiTerpilih.nama"></strong> tidak dapat dihapus karena masih terhubung dengan data aktif:
                            </p>
                            <ul class="list-disc pl-4 space-y-0.5 text-[11px] text-carbon-body">
                                <li x-show="prodiTerpilih.mahasiswa_count > 0" x-text="prodiTerpilih.mahasiswa_count + ' data profil mahasiswa'"></li>
                                <li x-show="prodiTerpilih.dosen_count > 0" x-text="prodiTerpilih.dosen_count + ' data profil dosen'"></li>
                                <li x-show="prodiTerpilih.jabatan_dosen_count > 0" x-text="prodiTerpilih.jabatan_dosen_count + ' riwayat penetapan jabatan'"></li>
                                <li x-show="prodiTerpilih.ruangans_count > 0" x-text="prodiTerpilih.ruangans_count + ' ruangan laboratorium'"></li>
                                <li x-show="prodiTerpilih.rekening_tagihan_count > 0" x-text="prodiTerpilih.rekening_tagihan_count + ' rekening tagihan prodi'"></li>
                                <li x-show="prodiTerpilih.master_item_tagihan_count > 0" x-text="prodiTerpilih.master_item_tagihan_count + ' katalog tarif tagihan'"></li>
                                <li x-show="prodiTerpilih.tagihan_prodi_count > 0" x-text="prodiTerpilih.tagihan_prodi_count + ' tagihan prodi tercatat'"></li>
                            </ul>
                        </div>
                    </template>

                    <!-- Jika bersih tanpa relasi -->
                    <template x-if="prodiTerpilih && totalTerikat(prodiTerpilih) === 0">
                        <div class="p-3.5 rounded-2xl bg-status-danger-bg border border-status-danger-border text-status-danger space-y-1">
                            <span class="font-bold block">Konfirmasi Hapus Program Studi</span>
                            <p class="leading-relaxed">
                                Apakah Anda yakin ingin menghapus program studi <strong x-text="prodiTerpilih.nama"></strong>?
                            </p>
                        </div>
                    </template>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-subtle">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-hapus-prodi'))">
                            Tutup
                        </x-tombol>
                        <template x-if="prodiTerpilih && totalTerikat(prodiTerpilih) === 0">
                            <x-tombol type="submit" varian="bahaya" ukuran="sm">
                                Ya, Hapus Program Studi
                            </x-tombol>
                        </template>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
