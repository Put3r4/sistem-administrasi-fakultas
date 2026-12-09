<x-layouts.app>
    <x-slot:title>Antrean Verifikasi Pembayaran Tagihan - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Tagihan', 'url' => route('dasbor.tagihan.index')],
            ['label' => 'Antrean Verifikasi']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <x-judul-halaman
            judul="Antrean Verifikasi Pembayaran Tagihan"
            deskripsi="Periksa kecocokan KRS dan bukti transfer bank mahasiswa sebelum menyetujui dan menerbitkan kwitansi resmi otomatis."
        >
            <x-slot:aksi>
                <a href="{{ route('dasbor.tagihan.index') }}" class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919]">
                    &larr; Ringkasan Tagihan
                </a>
            </x-slot:aksi>
        </x-judul-halaman>

        <!-- Filter -->
        <form method="GET" action="{{ route('dasbor.tagihan.verifikasi.index') }}" class="p-4 rounded-2xl bg-white border border-[#C9C5BE] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama / NIM..." class="min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs">
            <select name="status" class="min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                <option value="menunggu_verifikasi" @selected($statusFilter === 'menunggu_verifikasi')>Menunggu Verifikasi ({{ $jumlahMenunggu }})</option>
                <option value="perlu_revisi" @selected($statusFilter === 'perlu_revisi')>Perlu Revisi</option>
                <option value="lunas" @selected($statusFilter === 'lunas')>Sudah Lunas</option>
                <option value="semua" @selected($statusFilter === 'semua')>Semua Riwayat Kiriman</option>
            </select>
            <select name="kategori" class="min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                <option value="">Semua Kategori</option>
                <option value="praktikum" @selected(request('kategori') === 'praktikum')>Praktikum</option>
                <option value="skripsi" @selected(request('kategori') === 'skripsi')>Skripsi</option>
            </select>
            <select name="prodi_id" class="min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                <option value="semua">Semua Prodi</option>
                @foreach($daftarProdi as $prodi)
                    <option value="{{ $prodi->id }}" @selected((string) request('prodi_id') === (string) $prodi->id)>{{ $prodi->nama }}</option>
                @endforeach
            </select>
            <button type="submit" class="min-h-[40px] px-4 py-1.5 rounded-xl bg-[#191919] text-white text-xs font-bold cursor-pointer">
                Saring
            </button>
        </form>

        <!-- Tabel Antrean -->
        <div class="p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-[#C9C5BE] text-[11px] font-bold uppercase tracking-wider text-[#66625C]">
                            <th class="py-3 px-3">Mahasiswa</th>
                            <th class="py-3 px-3">Tagihan</th>
                            <th class="py-3 px-3">Tgl Transfer &amp; Dikirim</th>
                            <th class="py-3 px-3 text-right">Nominal</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C9C5BE]/60">
                        @forelse($antrean as $tm)
                            <tr>
                                <td class="py-3 px-3">
                                    <p class="font-bold text-[#191919]">{{ $tm->user?->nama }}</p>
                                    <p class="text-[11px] font-mono text-[#66625C]">
                                        {{ $tm->user?->profilMahasiswa?->nim ?? '-' }} &bull; {{ $tm->tagihanProdi?->prodi?->nama ?? '-' }}
                                    </p>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded-full border text-[10px] font-semibold {{ $tm->tagihan?->kategori?->badgeClass() }}">
                                        {{ $tm->tagihan?->kategori?->label() }}
                                    </span>
                                    <p class="font-semibold text-[#191919] mt-1">{{ $tm->tagihan?->judul }}</p>
                                </td>
                                <td class="py-3 px-3 text-[#403E3B]">
                                    <p>Transfer: <strong>{{ $tm->tanggal_transfer?->translatedFormat('d M Y') ?? '-' }}</strong></p>
                                    <p class="text-[11px] text-[#66625C]">Masuk: {{ $tm->diajukan_pada?->timezone('Asia/Makassar')->translatedFormat('d M Y, H.i') }} WITA</p>
                                </td>
                                <td class="py-3 px-3 text-right font-bold tabular-nums text-[#191919]">
                                    Rp {{ number_format($tm->nominal_total, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded-full border text-[11px] font-semibold {{ $tm->status->badgeClass() }}">
                                        {{ $tm->status->label() }}
                                    </span>
                                    @if($tm->dokumen)
                                        <span class="block text-[10px] font-mono text-[#1E6B37] mt-0.5">{{ $tm->dokumen->nomor_surat }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <a href="{{ route('dasbor.tagihan.verifikasi.show', $tm) }}" class="px-3.5 py-1.5 rounded-lg {{ $tm->status === \App\Enums\StatusTagihanMahasiswa::MenungguVerifikasi ? 'bg-[#BB080B] text-white' : 'border border-[#C9C5BE] text-[#191919]' }} font-bold inline-block">
                                        {{ $tm->status === \App\Enums\StatusTagihanMahasiswa::MenungguVerifikasi ? 'Periksa & Verifikasi' : 'Lihat Detail' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-[#66625C]">Tidak ada kiriman pembayaran pada antrean ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($antrean->hasPages())
                <div class="pt-3">{{ $antrean->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts.app>
