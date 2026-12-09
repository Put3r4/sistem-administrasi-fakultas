<x-layouts.app>
    <x-slot:title>Verifikasi Pembayaran Tagihan - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Tagihan', 'url' => route('dasbor.tagihan.index')],
            ['label' => 'Antrean Verifikasi', 'url' => route('dasbor.tagihan.verifikasi.index')],
            ['label' => $tagihanMahasiswa->user?->nama ?? 'Detail Verifikasi']
        ]
    </x-slot:breadcrumbs>

    @php
        $tagihan = $tagihanMahasiswa->tagihan;
        $tp = $tagihanMahasiswa->tagihanProdi;
        $krs = $tagihanMahasiswa->berkasKrs;
        $bukti = $tagihanMahasiswa->berkasBuktiTransfer;
        $siakad = $tagihanMahasiswa->berkasBuktiSiakad;
    @endphp

    <div class="space-y-6">
        <x-judul-halaman
            :judul="'Verifikasi Pembayaran: ' . ($tagihanMahasiswa->user?->nama ?? '-')"
            :deskripsi="($tagihanMahasiswa->user?->profilMahasiswa?->nim ?? '-') . ' • ' . ($tp?->prodi?->nama ?? '-') . ' • ' . ($tagihan?->judul ?? '-')"
        >
            <x-slot:aksi>
                <span class="px-3.5 py-1.5 rounded-xl border text-xs font-bold {{ $tagihanMahasiswa->status->badgeClass() }}">
                    {{ $tagihanMahasiswa->status->label() }}
                </span>
            </x-slot:aksi>
        </x-judul-halaman>

        @if(session('status'))
            <div class="p-4 rounded-xl bg-[#EAF5ED] border border-[#B6DFCA] text-[#1E6B37] text-xs font-medium flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-xl bg-[#FBEAE8] border border-[#F2C3BE] text-[#B3261E] text-xs space-y-1">
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Pratinjau Berkas Mahasiswa -->
            <div class="lg:col-span-7 space-y-4">
                <!-- Berkas 1: KRS -->
                <div class="p-5 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-[#191919]">
                            1. Berkas KRS {{ $tagihan?->kategori === \App\Enums\KategoriTagihan::Skripsi ? '(Memuat MK Skripsi)' : '' }}
                        </h2>
                        @if($krs)
                            <div class="flex items-center gap-2 text-xs">
                                <a href="{{ route('berkas.lihat', $krs) }}" target="_blank" class="text-[#BB080B] font-bold hover:underline">Buka Tab Baru</a>
                                <a href="{{ route('berkas.unduh', $krs) }}" class="px-2.5 py-1 rounded-lg border border-[#C9C5BE] font-semibold">Unduh</a>
                            </div>
                        @endif
                    </div>
                    @if($krs)
                        @if(str_starts_with((string) $krs->mime, 'image/'))
                            <img src="{{ route('berkas.lihat', $krs) }}" alt="KRS Mahasiswa" class="w-full max-h-[380px] object-contain rounded-xl border border-[#C9C5BE] bg-[#FAF8F5]">
                        @else
                            <iframe src="{{ route('berkas.lihat', $krs) }}" class="w-full h-[360px] rounded-xl border border-[#C9C5BE] bg-[#FAF8F5]"></iframe>
                        @endif
                    @else
                        <p class="text-xs text-[#66625C]">Berkas KRS belum diunggah.</p>
                    @endif
                </div>

                <!-- Berkas 2: Bukti Transfer -->
                <div class="p-5 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-[#191919]">2. Bukti Transfer / Nota Bank Langsung</h2>
                        @if($bukti)
                            <div class="flex items-center gap-2 text-xs">
                                <a href="{{ route('berkas.lihat', $bukti) }}" target="_blank" class="text-[#BB080B] font-bold hover:underline">Buka Tab Baru</a>
                                <a href="{{ route('berkas.unduh', $bukti) }}" class="px-2.5 py-1 rounded-lg border border-[#C9C5BE] font-semibold">Unduh</a>
                            </div>
                        @endif
                    </div>
                    @if($bukti)
                        @if(str_starts_with((string) $bukti->mime, 'image/'))
                            <img src="{{ route('berkas.lihat', $bukti) }}" alt="Bukti Transfer Bank" class="w-full max-h-[380px] object-contain rounded-xl border border-[#C9C5BE] bg-[#FAF8F5]">
                        @else
                            <iframe src="{{ route('berkas.lihat', $bukti) }}" class="w-full h-[360px] rounded-xl border border-[#C9C5BE] bg-[#FAF8F5]"></iframe>
                        @endif
                    @else
                        <p class="text-xs text-[#66625C]">Bukti transfer belum diunggah.</p>
                    @endif
                </div>

                @if($tagihan?->kategori === \App\Enums\KategoriTagihan::Skripsi || $siakad)
                    <!-- Berkas 3 (Skripsi): Bukti Screenshot Pendaftaran Tugas Akhir di SIAKAD -->
                    <div class="p-5 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-sm font-bold text-[#191919]">3. Bukti Screenshot Pendaftaran Tugas Akhir di SIAKAD</h2>
                            @if($siakad)
                                <div class="flex items-center gap-2 text-xs">
                                    <a href="{{ route('berkas.lihat', $siakad) }}" target="_blank" class="text-[#BB080B] font-bold hover:underline">Buka Tab Baru</a>
                                    <a href="{{ route('berkas.unduh', $siakad) }}" class="px-2.5 py-1 rounded-lg border border-[#C9C5BE] font-semibold">Unduh</a>
                                </div>
                            @endif
                        </div>
                        @if($siakad)
                            @if(str_starts_with((string) $siakad->mime, 'image/'))
                                <img src="{{ route('berkas.lihat', $siakad) }}" alt="Bukti Pendaftaran Tugas Akhir SIAKAD" class="w-full max-h-[380px] object-contain rounded-xl border border-[#C9C5BE] bg-[#FAF8F5]">
                            @else
                                <iframe src="{{ route('berkas.lihat', $siakad) }}" class="w-full h-[360px] rounded-xl border border-[#C9C5BE] bg-[#FAF8F5]"></iframe>
                            @endif
                        @else
                            <p class="text-xs text-[#66625C]">Bukti screenshot pendaftaran Tugas Akhir di SIAKAD belum diunggah.</p>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Panel Rincian & Keputusan Verifikasi -->
            <div class="lg:col-span-5 space-y-4">
                <div class="p-5 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-4 text-xs">
                    <h2 class="text-sm font-bold text-[#191919]">Ringkasan Tagihan &amp; Rekening Tujuan</h2>

                    <div class="space-y-1.5">
                        @foreach($tagihanMahasiswa->rincian_snapshot ?? [] as $item)
                            <div class="flex justify-between py-1 border-b border-[#C9C5BE]/50">
                                <span>{{ $item['nama_item'] ?? '-' }}</span>
                                <span class="font-semibold tabular-nums">Rp {{ number_format((int) ($item['nominal'] ?? 0), 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                        <div class="flex justify-between items-center pt-1.5">
                            <span class="font-bold text-[#191919]">Total Tagihan</span>
                            <div class="flex items-center gap-2">
                                <span class="text-base font-extrabold text-[#191919] tabular-nums">Rp {{ number_format($tagihanMahasiswa->nominal_total, 0, ',', '.') }}</span>
                                <x-tombol-salin :nilai="(string) $tagihanMahasiswa->nominal_total" :hanya-angka="true" ukuran="xs" />
                            </div>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-[#FAF8F5] border border-[#C9C5BE] space-y-1">
                        <p class="text-[11px] font-bold uppercase text-[#66625C]">Rekening Penerima yang Seharusnya</p>
                        <p class="font-bold text-[#191919]">{{ $tp?->nama_bank }}</p>
                        <div class="flex items-center gap-2">
                            <span class="font-mono font-bold text-[#191919]">{{ $tp?->nomor_rekening }}</span>
                            <x-tombol-salin :nilai="$tp?->nomor_rekening ?? ''" :hanya-angka="true" ukuran="xs" />
                        </div>
                        <p class="text-[#403E3B]">a.n. {{ $tp?->atas_nama_rekening }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-1 text-[11px] text-[#66625C]">
                        <div>
                            <span class="block">Tanggal Transfer</span>
                            <strong class="text-[#191919]">{{ $tagihanMahasiswa->tanggal_transfer?->translatedFormat('d M Y') ?? '-' }}</strong>
                        </div>
                        <div>
                            <span class="block">Dikirim Pada</span>
                            <strong class="text-[#191919]">{{ $tagihanMahasiswa->diajukan_pada?->timezone('Asia/Makassar')->translatedFormat('d M Y, H.i') ?? '-' }} WITA</strong>
                        </div>
                    </div>
                </div>

                @if($tagihanMahasiswa->status === \App\Enums\StatusTagihanMahasiswa::MenungguVerifikasi)
                    <!-- Setujui & Terbitkan Kwitansi -->
                    <div class="p-5 rounded-2xl bg-[#EAF5ED] border border-[#B6DFCA] space-y-3">
                        <h3 class="text-sm font-bold text-[#1E6B37]">Validasi Sesuai &amp; Terbitkan Kwitansi</h3>
                        <p class="text-xs text-[#1E6B37]/90">
                            Menyetujui akan mengubah status menjadi <strong>Lunas</strong> serta menerbitkan kwitansi PDF A5 otomatis dengan QR verifikasi.
                        </p>
                        <form method="POST" action="{{ route('dasbor.tagihan.verifikasi.setujui', $tagihanMahasiswa) }}" onsubmit="return confirm('Pastikan KRS dan bukti transfer telah sesuai. Terbitkan kwitansi sekarang?')">
                            @csrf
                            <button type="submit" class="w-full min-h-[44px] px-4 py-2.5 rounded-xl bg-[#1E6B37] hover:bg-[#17542B] text-white text-xs font-bold cursor-pointer">
                                Setujui &amp; Terbitkan Kwitansi
                            </button>
                        </form>
                    </div>

                    <!-- Kembalikan untuk Revisi -->
                    <div class="p-5 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-3">
                        <h3 class="text-sm font-bold text-[#B3261E]">Kembalikan untuk Revisi</h3>
                        <form method="POST" action="{{ route('dasbor.tagihan.verifikasi.revisi', $tagihanMahasiswa) }}" class="space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-bold text-[#191919] mb-1">Catatan Kesalahan / Alasan Revisi <span class="text-[#BB080B]">*</span></label>
                                <textarea name="catatan" required minlength="5" rows="3" placeholder="Jelaskan berkas yang kurang jelas atau nominal/rekening yang tidak cocok..." class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs"></textarea>
                            </div>
                            <button type="submit" class="w-full min-h-[42px] px-4 py-2 rounded-xl bg-[#B3261E] hover:bg-[#911D17] text-white text-xs font-bold cursor-pointer">
                                Kembalikan ke Mahasiswa (Perlu Revisi)
                            </button>
                        </form>
                    </div>
                @elseif($tagihanMahasiswa->status === \App\Enums\StatusTagihanMahasiswa::Lunas && $tagihanMahasiswa->dokumen)
                    <div class="p-5 rounded-2xl bg-[#EAF5ED] border border-[#B6DFCA] space-y-3">
                        <h3 class="text-sm font-bold text-[#1E6B37]">Kwitansi Resmi Telah Terbit</h3>
                        <p class="text-xs font-mono font-bold text-[#191919]">{{ $tagihanMahasiswa->dokumen->nomor_surat }}</p>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('dokumen.lihat', $tagihanMahasiswa->dokumen) }}" target="_blank" class="px-4 py-2 rounded-xl bg-white border border-[#B6DFCA] text-[#1E6B37] text-xs font-bold">
                                Lihat PDF
                            </a>
                            <a href="{{ route('dokumen.unduh', $tagihanMahasiswa->dokumen) }}" class="px-4 py-2 rounded-xl bg-[#1E6B37] text-white text-xs font-bold">
                                Unduh Kwitansi
                            </a>
                        </div>
                    </div>

                    @if($tagihanMahasiswa->dokumen->isSah())
                        <div class="p-5 rounded-2xl bg-white border border-[#F2C3BE] space-y-3">
                            <h3 class="text-sm font-bold text-[#B3261E]">Batalkan Kwitansi (Kesalahan Penerbitan)</h3>
                            <p class="text-xs text-[#66625C]">Kwitansi lama akan dicabut (Dibatalkan di QR publik) dan tagihan kembali ke antrean Menunggu Verifikasi untuk diterbitkan ulang.</p>
                            <form method="POST" action="{{ route('dasbor.tagihan.verifikasi.batalkan-kwitansi', $tagihanMahasiswa) }}" class="space-y-3" onsubmit="return confirm('Batalkan kwitansi ini secara permanen?')">
                                @csrf
                                <textarea name="alasan_pembatalan" required minlength="5" rows="2" placeholder="Alasan pembatalan kwitansi..." class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs"></textarea>
                                <button type="submit" class="w-full min-h-[40px] px-4 py-2 rounded-xl border border-[#F2C3BE] bg-[#FBEAE8] text-[#B3261E] text-xs font-bold cursor-pointer">
                                    Batalkan Kwitansi
                                </button>
                            </form>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
