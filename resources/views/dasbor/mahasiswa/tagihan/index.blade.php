<x-layouts.app>
    <x-slot:title>Tagihan Saya - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Tagihan']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <x-judul-halaman
            judul="Tagihan Pembayaran Mahasiswa"
            deskripsi="Daftar tagihan Praktikum &amp; Skripsi, informasi rekening tujuan transfer, pengunggahan bukti bayar, dan unduhan kwitansi resmi."
        />

        @if(session('status'))
            <div class="p-4 rounded-xl bg-[#EAF5ED] border border-[#B6DFCA] text-[#1E6B37] text-xs font-medium flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <!-- Ringkasan Cepat -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <x-kartu-statistik judul="Perlu Dibayar" :nilai="(string) $ringkasan['perlu_bayar']" />
            <x-kartu-statistik judul="Menunggu Verifikasi" :nilai="(string) $ringkasan['menunggu']" />
            <x-kartu-statistik judul="Lunas" :nilai="(string) $ringkasan['lunas']" />
            <x-kartu-statistik judul="Tidak Bayar" :nilai="(string) $ringkasan['tidak_bayar']" />
        </div>

        <!-- Filter Kategori & Status -->
        <form method="GET" action="{{ route('dasbor.mahasiswa.tagihan.index') }}" class="flex flex-wrap items-center gap-2.5">
            <select name="kategori" class="min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                <option value="semua" @selected($kategoriFilter === 'semua')>Semua Kategori</option>
                <option value="praktikum" @selected($kategoriFilter === 'praktikum')>Praktikum</option>
                <option value="skripsi" @selected($kategoriFilter === 'skripsi')>Skripsi</option>
            </select>
            <select name="status" class="min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                <option value="semua" @selected($statusFilter === 'semua')>Semua Status</option>
                @foreach($daftarStatus as $st)
                    <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="min-h-[40px] px-4 py-1.5 rounded-xl bg-[#191919] text-white text-xs font-bold cursor-pointer">
                Terapkan
            </button>
        </form>

        <!-- Daftar Kartu Tagihan -->
        <div class="space-y-4">
            @forelse($daftarTagihan as $tm)
                @php
                    $tagihan = $tm->tagihan;
                    $tp = $tm->tagihanProdi;
                    $batasEfektif = $tm->batasBayarEfektif();
                @endphp
                <div class="p-5 sm:p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold {{ $tagihan?->kategori?->badgeClass() }}">
                                    {{ $tagihan?->kategori?->label() }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold {{ $tm->status->badgeClass() }}">
                                    {{ $tm->status->label() }}
                                </span>
                                <span class="text-[11px] text-[#66625C]">{{ $tagihan?->periode?->nama }}</span>
                            </div>
                            <h2 class="text-base font-extrabold text-[#191919]">{{ $tagihan?->judul }}</h2>
                            @if($batasEfektif)
                                <p class="text-xs text-[#66625C]">
                                    Batas Pembayaran:
                                    <strong class="text-[#191919]">{{ $batasEfektif->translatedFormat('d F Y') }}</strong>
                                    @if($tm->batas_bayar_khusus)
                                        <span class="text-[#1E6B37] font-semibold">(Perpanjangan Khusus)</span>
                                    @endif
                                </p>
                            @endif
                        </div>

                        <div class="text-left sm:text-right space-y-1">
                            <span class="text-[11px] uppercase font-bold text-[#66625C] block">Total Tagihan</span>
                            <div class="flex sm:justify-end items-center gap-2">
                                <span class="text-xl font-extrabold text-[#191919] tabular-nums">
                                    Rp {{ number_format($tm->nominal_total, 0, ',', '.') }}
                                </span>
                                <x-tombol-salin :nilai="(string) $tm->nominal_total" :hanya-angka="true" ukuran="xs" aria-label="Salin nominal tagihan" />
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-[#C9C5BE]/60 text-xs">
                        <div class="space-y-1.5">
                            <p class="font-bold text-[#191919]">Rincian Item:</p>
                            <ul class="space-y-1 text-[#403E3B]">
                                @foreach($tm->rincian_snapshot ?? [] as $item)
                                    <li class="flex justify-between gap-2">
                                        <span>{{ $item['nama_item'] ?? '-' }}</span>
                                        <span class="font-semibold tabular-nums">Rp {{ number_format((int) ($item['nominal'] ?? 0), 0, ',', '.') }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="p-3.5 rounded-xl bg-[#FAF8F5] border border-[#C9C5BE] space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#66625C]">Rekening Tujuan Transfer</p>
                            <p class="font-bold text-[#191919]">{{ $tp?->nama_bank }}</p>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono font-extrabold text-sm text-[#191919]">{{ $tp?->nomor_rekening }}</span>
                                <x-tombol-salin :nilai="$tp?->nomor_rekening ?? ''" :hanya-angka="true" ukuran="xs" aria-label="Salin nomor rekening tujuan" />
                            </div>
                            <p class="text-[#403E3B]">a.n. {{ $tp?->atas_nama_rekening }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2.5 pt-2">
                        @if($tm->status === \App\Enums\StatusTagihanMahasiswa::Lunas && $tm->dokumen)
                            <a href="{{ route('dokumen.unduh', $tm->dokumen) }}" class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl bg-[#1E6B37] text-white text-xs font-bold">
                                Unduh Kwitansi (PDF)
                            </a>
                        @endif

                        <a
                            href="{{ route('dasbor.mahasiswa.tagihan.show', $tm) }}"
                            class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl text-xs font-bold {{ $tm->bisaDikirimPembayaran() ? 'bg-[#BB080B] text-white hover:bg-[#990609]' : 'border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#F0EDE8]' }}"
                        >
                            @if($tm->status === \App\Enums\StatusTagihanMahasiswa::PerluRevisi && $tm->bisaDikirimPembayaran())
                                Perbaiki &amp; Unggah Ulang Bukti
                            @elseif($tm->bisaDikirimPembayaran())
                                Bayar &amp; Unggah Bukti
                            @else
                                Lihat Detail
                            @endif
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-8 rounded-2xl bg-white border border-[#C9C5BE] text-center space-y-2">
                    <p class="text-sm font-bold text-[#191919]">Belum Ada Tagihan</p>
                    <p class="text-xs text-[#66625C]">Anda belum memiliki tagihan Praktikum maupun Skripsi pada filter yang dipilih.</p>
                </div>
            @endforelse
        </div>
    </div>
</x-layouts.app>
