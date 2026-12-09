<x-layouts.app>
    <x-slot:title>Pemantauan Peminjaman Sarpras - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Pemantauan Peminjaman']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <x-judul-halaman 
            judul="Pemantauan Peminjaman Sarpras" 
            deskripsi="Pencatatan menyeluruh dan audit trail sirkulasi fasilitas ruangan serta inventaris sarana prasarana fakultas."
        />

        <!-- Form Filter & Pencarian -->
        <div class="p-5 rounded-3xl bg-white border border-[#E5E0D8] shadow-xs">
            <form action="{{ route('dasbor.sarpras.pemantauan') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <!-- Jenis Fasilitas -->
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-600 mb-1">Jenis</label>
                    <select name="jenis" class="w-full min-h-[40px] text-xs px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                        <option value="semua" {{ request('jenis') === 'semua' ? 'selected' : '' }}>Semua Fasilitas</option>
                        <option value="ruangan" {{ request('jenis') === 'ruangan' ? 'selected' : '' }}>Ruangan</option>
                        <option value="inventaris" {{ request('jenis') === 'inventaris' ? 'selected' : '' }}>Inventaris</option>
                    </select>
                </div>

                <!-- Status -->
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-600 mb-1">Status</label>
                    <select name="status" class="w-full min-h-[40px] text-xs px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                        <option value="">Semua Status</option>
                        <option value="diajukan" {{ request('status') === 'diajukan' ? 'selected' : '' }}>Diajukan</option>
                        <option value="perlu_revisi" {{ request('status') === 'perlu_revisi' ? 'selected' : '' }}>Perlu Revisi</option>
                        <option value="disetujui" {{ request('status') === 'disetujui' ? 'selected' : '' }}>Disetujui</option>
                        <option value="dipinjam" {{ request('status') === 'dipinjam' ? 'selected' : '' }}>Dipinjam</option>
                        <option value="menunggu_verifikasi_selesai" {{ request('status') === 'menunggu_verifikasi_selesai' ? 'selected' : '' }}>Menunggu Verifikasi Selesai</option>
                        <option value="dikembalikan" {{ request('status') === 'dikembalikan' ? 'selected' : '' }}>Dikembalikan</option>
                        <option value="terlambat" {{ request('status') === 'terlambat' ? 'selected' : '' }}>Terlambat</option>
                        <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                        <option value="selesai_catatan" {{ request('status') === 'selesai_catatan' ? 'selected' : '' }}>Selesai (Catatan)</option>
                        <option value="ditolak" {{ request('status') === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                        <option value="dibatalkan" {{ request('status') === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>

                <!-- Ruangan Lokasi -->
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-600 mb-1">Ruangan / Lab</label>
                    <select name="ruangan_id" class="w-full min-h-[40px] text-xs px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                        <option value="">Semua Ruangan</option>
                        @foreach($daftarRuangan as $r)
                            <option value="{{ $r->id }}" {{ (string) request('ruangan_id') === (string) $r->id ? 'selected' : '' }}>{{ $r->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Tanggal Mulai (dd/mm/yyyy) -->
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-600 mb-1">Tanggal Mulai</label>
                    <input 
                        type="text" 
                        name="tanggal_mulai" 
                        value="{{ request('tanggal_mulai') }}" 
                        placeholder="dd/mm/yyyy" 
                        class="w-full min-h-[40px] text-xs px-3 py-2 rounded-xl border border-[#C9C5BE] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                </div>

                <!-- Tanggal Selesai (dd/mm/yyyy) -->
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-600 mb-1">Tanggal Selesai</label>
                    <input 
                        type="text" 
                        name="tanggal_selesai" 
                        value="{{ request('tanggal_selesai') }}" 
                        placeholder="dd/mm/yyyy" 
                        class="w-full min-h-[40px] text-xs px-3 py-2 rounded-xl border border-[#C9C5BE] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                </div>

                <!-- Cari & Tombol -->
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-600 mb-1">Pencarian</label>
                    <div class="flex gap-1.5">
                        <input 
                            type="text" 
                            name="q" 
                            value="{{ request('q') }}" 
                            placeholder="Nama / Nomor..." 
                            class="w-full min-h-[40px] text-xs px-3 py-2 rounded-xl border border-[#C9C5BE] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                        <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold shrink-0 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                            Cari
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Tabel Pemantauan -->
        <x-tabel>
            <x-slot:header>
                <tr>
                    <th class="px-4 py-3 text-left">Nomor Peminjaman</th>
                    <th class="px-4 py-3 text-left">Peminjam</th>
                    <th class="px-4 py-3 text-left">Fasilitas / Barang</th>
                    <th class="px-4 py-3 text-left">Tanggal Pakai / Pinjam</th>
                    <th class="px-4 py-3 text-left">Rencana & Realisasi Kembali</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-right">Detail</th>
                </tr>
            </x-slot:header>

            @forelse($daftarPeminjaman as $item)
                @php
                    $isRuangan = ($item->jenis_kategori ?? '') === 'ruangan';
                    $isTerlambat = ($item->status->value ?? '') === 'terlambat';
                @endphp
                <tr class="hover:bg-[#F0EDE8]/40 transition-colors {{ $isTerlambat ? 'bg-red-50/60' : '' }}">
                    <td class="px-4 py-3.5 font-mono text-xs font-bold text-[#191919] whitespace-nowrap">
                        <a 
                            href="{{ $isRuangan ? route('dasbor.sarpras.pemantauan.ruangan', $item) : route('dasbor.sarpras.pemantauan.inventaris', $item) }}"
                            class="text-[#BB080B] hover:underline"
                        >
                            {{ $item->nomor_peminjaman }}
                        </a>
                        <div class="text-[10px] uppercase font-sans text-neutral-400 font-semibold">{{ $isRuangan ? 'Ruangan' : 'Inventaris' }}</div>
                    </td>
                    <td class="px-4 py-3.5 text-xs text-[#191919]">
                        <div class="font-bold">{{ $item->user?->nama ?? '-' }}</div>
                        <div class="text-[11px] text-neutral-500 font-mono">{{ $item->user?->profilMahasiswa?->nim ?? $item->user?->profilDosen?->nidn ?? $item->user?->email }}</div>
                    </td>
                    <td class="px-4 py-3.5 text-xs text-neutral-700">
                        @if($isRuangan)
                            <div class="font-bold text-[#191919]">{{ $item instanceof \App\Models\PeminjamanRuangan ? $item->labelRuangan() : ($item->ruangan?->nama ?? '-') }}</div>
                            <div class="text-[11px] text-neutral-500">{{ $item->keperluan }}</div>
                        @else
                            <ul class="space-y-0.5">
                                @foreach($item->details as $d)
                                    <li><span class="font-mono font-bold">{{ $d->jumlah_pinjam }}x</span> {{ $d->inventaris?->nama ?? '-' }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-xs text-neutral-700 whitespace-nowrap">
                        @if($isRuangan)
                            <div class="font-semibold">{{ $item->labelRentang() }}</div>
                            <div class="text-xs text-neutral-600">{{ $item->labelDurasi() }}</div>
                        @else
                            <div class="font-semibold">{{ $item->tanggal_pinjam ? \Carbon\Carbon::parse($item->tanggal_pinjam)->format('d/m/Y') : '-' }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-xs text-neutral-700 whitespace-nowrap">
                        @if($isRuangan)
                            <span class="text-neutral-400">-</span>
                        @else
                            <div>Rencana: <span class="font-semibold {{ $isTerlambat ? 'text-[#BB080B] font-bold' : '' }}">{{ $item->rencana_kembali ? \Carbon\Carbon::parse($item->rencana_kembali)->format('d/m/Y') : '-' }}</span></div>
                            @if($item->tanggal_realisasi_kembali)
                                <div class="text-xs text-green-700 font-medium">Realisasi: {{ \Carbon\Carbon::parse($item->tanggal_realisasi_kembali)->format('d/m/Y H:i') }}</div>
                            @elseif($isTerlambat)
                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-700">TERLAMBAT</span>
                            @endif
                        @endif
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        <x-lencana-status :status="$item->status" />
                    </td>
                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                        <a 
                            href="{{ $isRuangan ? route('dasbor.sarpras.pemantauan.ruangan', $item) : route('dasbor.sarpras.pemantauan.inventaris', $item) }}"
                            class="min-h-[38px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                            Detail
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-xs text-neutral-500">
                        Tidak ada riwayat peminjaman yang cocok dengan kriteria pencarian.
                    </td>
                </tr>
            @endforelse
        </x-tabel>

        <div class="mt-4">
            {{ $daftarPeminjaman->links() }}
        </div>
    </div>
</x-layouts.app>
