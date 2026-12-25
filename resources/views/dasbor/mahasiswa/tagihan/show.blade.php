<x-layouts.app>
    <x-slot:title>Detail Tagihan & Pembayaran - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Tagihan', 'url' => route('dasbor.mahasiswa.tagihan.index')],
            ['label' => $tagihanMahasiswa->tagihan?->judul ?? 'Detail Tagihan']
        ]
    </x-slot:breadcrumbs>

    @php
        $tagihan = $tagihanMahasiswa->tagihan;
        $tp = $tagihanMahasiswa->tagihanProdi;
        $batasEfektif = $tagihanMahasiswa->batasBayarEfektif();
    @endphp

    <div class="space-y-6">
        <x-judul-halaman
            :judul="$tagihan?->judul ?? 'Detail Tagihan'"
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
                <p class="font-bold">Pengiriman bukti pembayaran gagal:</p>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($tagihanMahasiswa->status === \App\Enums\StatusTagihanMahasiswa::PerluRevisi && $tagihanMahasiswa->catatan_verifikasi)
            <div class="p-4 rounded-2xl bg-[#FBEAE8] border border-[#F2C3BE] text-[#B3261E] text-xs space-y-1">
                <p class="font-bold uppercase tracking-wider text-[11px]">Perlu Revisi Berkas</p>
                <p>{{ $tagihanMahasiswa->catatan_verifikasi }}</p>
            </div>
        @endif

        @if($tagihanMahasiswa->status === \App\Enums\StatusTagihanMahasiswa::TidakBayar)
            <div class="p-4 rounded-2xl bg-[#2E2C29] text-white text-xs space-y-1">
                <p class="font-bold uppercase tracking-wider text-[11px]">Tagihan Ditutup (Tidak Bayar)</p>
                <p>Batas akhir pembayaran telah terlewati sehingga unggah bukti ditutup otomatis. Silakan hubungi Admin Fakultas apabila memerlukan pembukaan akses pembayaran susulan.</p>
            </div>
        @endif

        @if($tagihanMahasiswa->status === \App\Enums\StatusTagihanMahasiswa::Lunas)
            <div class="p-5 rounded-2xl bg-[#EAF5ED] border border-[#B6DFCA] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1 text-xs text-[#1E6B37]">
                    <p class="font-bold uppercase tracking-wider text-[11px]">Pembayaran Terverifikasi Lunas</p>
                    @if($tagihanMahasiswa->dokumen)
                        <p>Nomor Kwitansi Resmi: <strong class="font-mono">{{ $tagihanMahasiswa->dokumen->nomor_surat }}</strong></p>
                    @endif
                </div>
                @if($tagihanMahasiswa->dokumen)
                    <a href="{{ route('dokumen.unduh', $tagihanMahasiswa->dokumen) }}" class="min-h-[42px] inline-flex items-center px-5 py-2 rounded-xl bg-[#1E6B37] hover:bg-[#17542B] text-white text-xs font-bold">
                        Unduh Kwitansi Resmi (PDF)
                    </a>
                @endif
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Rincian Tagihan & Rekening Tujuan -->
            <div class="p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                <h2 class="text-sm font-bold text-[#191919]">Rincian Tagihan &amp; Rekening Pembayaran</h2>

                <div class="space-y-2 text-xs">
                    @foreach($tagihanMahasiswa->rincian_snapshot ?? [] as $item)
                        <div class="flex justify-between py-2 border-b border-[#C9C5BE]/50">
                            <span class="text-[#403E3B]">{{ $item['nama_item'] ?? '-' }}</span>
                            <span class="font-semibold tabular-nums text-[#191919]">Rp {{ number_format((int) ($item['nominal'] ?? 0), 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                    <div class="flex justify-between items-center pt-2">
                        <span class="font-bold text-[#191919]">Total Pembayaran (Lunas Sekaligus)</span>
                        <div class="flex items-center gap-2">
                            <span class="text-lg font-extrabold text-[#191919] tabular-nums">
                                Rp {{ number_format($tagihanMahasiswa->nominal_total, 0, ',', '.') }}
                            </span>
                            <x-tombol-salin :nilai="(string) $tagihanMahasiswa->nominal_total" :hanya-angka="true" ukuran="xs" aria-label="Salin total nominal" />
                        </div>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-[#FAF8F5] border border-[#C9C5BE] space-y-1.5 text-xs">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#66625C]">Transfer ke Rekening Berikut</p>
                    <p class="font-bold text-[#191919] text-sm">{{ $tp?->nama_bank }}</p>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="font-mono font-extrabold text-base text-[#191919]">{{ $tp?->nomor_rekening }}</span>
                        <x-tombol-salin :nilai="$tp?->nomor_rekening ?? ''" :hanya-angka="true" aria-label="Salin nomor rekening pembayaran" />
                    </div>
                    <p class="text-[#403E3B]">Atas Nama: <strong class="text-[#191919]">{{ $tp?->atas_nama_rekening }}</strong></p>
                    @if($tp?->catatan_pembayaran)
                        <p class="text-[11px] text-[#66625C] pt-1">{{ $tp->catatan_pembayaran }}</p>
                    @endif
                </div>

                @if($batasEfektif)
                    <p class="text-xs text-[#66625C]">
                        Batas Pembayaran: <strong class="text-[#191919]">{{ $batasEfektif->translatedFormat('d F Y') }}</strong>
                        @if($tagihanMahasiswa->batas_bayar_khusus)
                            <span class="text-[#1E6B37] font-semibold">(Perpanjangan Khusus oleh Admin)</span>
                        @endif
                    </p>
                @endif

                @if($tagihan?->keterangan)
                    <p class="text-xs text-[#403E3B] bg-[#F0EDE8]/60 p-3 rounded-xl">{{ $tagihan->keterangan }}</p>
                @endif
            </div>

            <!-- Form Pembayaran atau Ringkasan Berkas Terunggah -->
            <div class="p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                @if($tagihanMahasiswa->bisaDikirimPembayaran())
                    <div>
                        <h2 class="text-sm font-bold text-carbon">
                            {{ $tagihanMahasiswa->status === \App\Enums\StatusTagihanMahasiswa::PerluRevisi ? 'Unggah Ulang Berkas Pembayaran' : 'Kirim Bukti Pembayaran' }}
                        </h2>
                        @php
                            $jumlahBerkasTagihan = match ($tagihan?->kategori) {
                                \App\Enums\KategoriTagihan::Skripsi => 3,
                                \App\Enums\KategoriTagihan::Cuti => 1,
                                default => 2,
                            };
                        @endphp
                        <p class="text-xs text-carbon-muted mt-0.5">Pembayaran harus lunas sekaligus (tanpa cicilan). Unggah {{ $jumlahBerkasTagihan }} berkas berformat PDF, JPG, atau PNG (maksimal 2 MB per berkas).</p>
                    </div>

                    <form method="POST" action="{{ route('dasbor.mahasiswa.tagihan.bayar', $tagihanMahasiswa) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div>
                            <label for="tanggal_transfer" class="block text-xs font-bold text-[#191919] mb-1.5">Tanggal Transfer Bank <span class="text-[#BB080B]">*</span></label>
                            <div class="relative rounded-xl shadow-xs">
                                <input
                                    id="tanggal_transfer"
                                    type="text"
                                    name="tanggal_transfer"
                                    value="{{ old('tanggal_transfer', $tagihanMahasiswa->tanggal_transfer?->toDateString() ?? now('Asia/Makassar')->toDateString()) }}"
                                    placeholder="dd/mm/yyyy (cth. 08/12/2026)"
                                    x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el, {
                                        defaultDate: @js(old('tanggal_transfer', $tagihanMahasiswa->tanggal_transfer?->toDateString() ?? now('Asia/Makassar')->toDateString())),
                                        maxDate: @js(now('Asia/Makassar')->toDateString())
                                    })"
                                    class="w-full min-h-[44px] px-3.5 py-2.5 pr-10 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white tabular-nums focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                >
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-500">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                            </div>
                            @error('tanggal_transfer')
                                <p class="mt-1.5 text-xs font-medium text-[#BB080B]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        @if($tagihan?->kategori !== \App\Enums\KategoriTagihan::Cuti)
                            <div>
                                <label for="berkas_krs" class="block text-xs font-bold text-carbon mb-1">
                                    Berkas KRS Mahasiswa <span class="text-milano">*</span>
                                </label>
                                <p class="text-xs text-carbon-muted mb-1.5">
                                    @if($tagihan?->kategori === \App\Enums\KategoriTagihan::Skripsi)
                                        Unggah KRS yang memuat pengambilan Mata Kuliah Skripsi.
                                    @else
                                        Unggah KRS mahasiswa semester berjalan.
                                    @endif
                                </p>
                                <input id="berkas_krs" type="file" name="berkas_krs" accept=".pdf,.jpg,.jpeg,.png" required class="w-full text-xs file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border file:border-slate-warm file:bg-carrara file:font-semibold">
                                @error('berkas_krs')
                                    <p class="mt-1.5 text-xs font-medium text-status-danger" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif

                        <div>
                            <label for="berkas_bukti_transfer" class="block text-xs font-bold text-[#191919] mb-1">
                                Bukti Transfer / Nota Bank Langsung <span class="text-[#BB080B]">*</span>
                            </label>
                            <p class="text-[11px] text-[#66625C] mb-1.5">Struk ATM, resi teller bank, atau tangkapan layar bukti transfer m-banking.</p>
                            <input id="berkas_bukti_transfer" type="file" name="berkas_bukti_transfer" accept=".pdf,.jpg,.jpeg,.png" required class="w-full text-xs file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border file:border-[#C9C5BE] file:bg-[#FAF8F5] file:font-semibold">
                            @error('berkas_bukti_transfer')
                                <p class="mt-1.5 text-xs font-medium text-[#BB080B]" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        @if($tagihan?->kategori === \App\Enums\KategoriTagihan::Skripsi)
                            <div>
                                <label for="berkas_bukti_siakad" class="block text-xs font-bold text-[#191919] mb-1">
                                    Bukti Screenshot Pendaftaran Tugas Akhir di SIAKAD <span class="text-[#BB080B]">*</span>
                                </label>
                                <p class="text-[11px] text-[#66625C] mb-1.5">Tangkapan layar status pendaftaran Tugas Akhir / Skripsi yang tercatat di SIAKAD.</p>
                                <input id="berkas_bukti_siakad" type="file" name="berkas_bukti_siakad" accept=".pdf,.jpg,.jpeg,.png" required class="w-full text-xs file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border file:border-[#C9C5BE] file:bg-[#FAF8F5] file:font-semibold">
                                @error('berkas_bukti_siakad')
                                    <p class="mt-1.5 text-xs font-medium text-[#BB080B]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif

                        <button type="submit" class="w-full min-h-[44px] px-5 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-bold transition-colors cursor-pointer">
                            Kirim Bukti Pembayaran untuk Verifikasi
                        </button>
                    </form>
                @else
                    <h2 class="text-sm font-bold text-[#191919]">Berkas Pembayaran Terkirim</h2>
                    @if($tagihanMahasiswa->tanggal_transfer)
                        <p class="text-xs text-[#66625C]">Tanggal Transfer: <strong class="text-[#191919]">{{ $tagihanMahasiswa->tanggal_transfer->translatedFormat('d F Y') }}</strong></p>
                    @endif
                @endif

                @if($tagihanMahasiswa->berkasKrs || $tagihanMahasiswa->berkasBuktiTransfer || $tagihanMahasiswa->berkasBuktiSiakad)
                    <div class="pt-3 border-t border-slate-warm/60 space-y-2.5 text-xs">
                        <p class="font-bold text-carbon">Berkas Terakhir Diunggah:</p>
                        @foreach([
                            ['label' => 'KRS', 'berkas' => $tagihanMahasiswa->berkasKrs],
                            ['label' => 'Bukti Transfer', 'berkas' => $tagihanMahasiswa->berkasBuktiTransfer],
                            ['label' => 'Bukti SIAKAD', 'berkas' => $tagihanMahasiswa->berkasBuktiSiakad],
                        ] as $itemBerkasTagihan)
                            @if($itemBerkasTagihan['berkas'])
                                <div class="space-y-2 rounded-md border border-slate-warm bg-carrara/50 p-3">
                                    <div class="min-w-0">
                                        <span class="block text-[11px] font-semibold text-carbon-muted">{{ $itemBerkasTagihan['label'] }}</span>
                                        <span class="block font-medium text-carbon break-all">{{ $itemBerkasTagihan['berkas']->nama_asli }}</span>
                                    </div>
                                    <x-aksi-berkas
                                        :lihat-url="route('berkas.lihat', $itemBerkasTagihan['berkas'])"
                                        :unduh-url="route('berkas.unduh', $itemBerkasTagihan['berkas'])"
                                        label-lihat="Lihat Berkas"
                                    />
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- Linimasa Riwayat -->
        <div class="p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-3">
            <h2 class="text-sm font-bold text-[#191919]">Linimasa Status Pembayaran</h2>
            <div class="space-y-2.5 text-xs">
                @forelse($tagihanMahasiswa->riwayat as $riwayat)
                    <div class="p-3 rounded-xl bg-[#FAF8F5] border border-[#C9C5BE]/70 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                        <div>
                            <span class="font-bold text-[#191919]">{{ \App\Enums\StatusTagihanMahasiswa::tryFrom($riwayat->status_ke)?->label() ?? $riwayat->status_ke }}</span>
                            @if($riwayat->catatan)
                                <p class="text-[#403E3B] mt-0.5">{{ $riwayat->catatan }}</p>
                            @endif
                        </div>
                        <div class="text-[11px] text-[#66625C] sm:text-right">
                            <span>{{ $riwayat->created_at?->timezone('Asia/Makassar')->translatedFormat('d M Y, H.i') }} WITA</span>
                            @if($riwayat->pelaku)
                                <span class="block">oleh {{ $riwayat->pelaku->nama }}</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-[#66625C]">Belum ada catatan riwayat.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.app>
