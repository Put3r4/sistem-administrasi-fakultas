<x-layouts.app>
    <x-slot:title>Tinjau Permohonan Perubahan Data - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Perubahan Data Identitas', 'url' => route('dasbor.perubahan-data')],
            ['label' => 'Tinjau Permohonan']
        ]
    </x-slot:breadcrumbs>

    @php
        $pemohon = $permohonan->user;
        $nomorInduk = $pemohon?->profilMahasiswa?->nim ?? $pemohon?->profilDosen?->nidn ?? $pemohon?->profilPejabat?->nip_nidn ?? '-';
    @endphp

    <div class="space-y-6">
        <x-judul-halaman
            judul="Tinjau Permohonan Perubahan Data"
            deskripsi="Bandingkan data lama dan baru, periksa bukti pendukung, lalu putuskan permohonan."
        />

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1">
                <div class="font-bold">Peringatan:</div>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 min-w-0 space-y-6">
                <section class="p-5 sm:p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[#C9C5BE] pb-4">
                        <div class="min-w-0">
                            <h3 class="text-base font-bold text-[#191919] break-words">{{ $pemohon?->nama }}</h3>
                            <p class="text-xs text-neutral-500 mt-0.5">
                                {{ $pemohon?->perans->pluck('nama')->implode(', ') }} &bull; Nomor induk: <span class="font-mono tabular-nums">{{ $nomorInduk }}</span>
                            </p>
                        </div>
                        <x-badge :varian="$permohonan->status->varianBadge()" :label="$permohonan->status->label()" />
                    </div>

                    <div class="overflow-x-auto rounded-2xl border border-[#C9C5BE]/80">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-[#C9C5BE] bg-[#F0EDE8]/60 text-neutral-600 font-bold uppercase tracking-wider text-[10px]">
                                    <th class="px-4 py-3">Data</th>
                                    <th class="px-4 py-3">Data Lama</th>
                                    <th class="px-4 py-3">Data Baru</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#C9C5BE]/50">
                                @foreach($permohonan->items as $item)
                                    <tr class="align-top">
                                        <td class="px-4 py-3 font-semibold text-[#191919]">{{ $item->labelKolom() }}</td>
                                        <td class="px-4 py-3 text-neutral-600 break-words">{{ $item->tampilLama() }}</td>
                                        <td class="px-4 py-3 font-bold text-[#1E6B37] break-words">{{ $item->tampilBaru() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="p-4 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/70 space-y-1 text-xs">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Alasan Pemohon</div>
                        <p class="text-[#191919] leading-relaxed break-words">{{ $permohonan->alasan }}</p>
                        <p class="text-[11px] text-neutral-500 tabular-nums">Diajukan {{ $permohonan->created_at?->format('d/m/Y H:i') }} WITA</p>
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Bukti Pendukung</div>
                        @if($permohonan->bukti)
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold text-[#191919] break-all">{{ $permohonan->bukti->nama_asli }}</span>
                                <a href="{{ route('berkas.lihat', $permohonan->bukti->id) }}" target="_blank" class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl bg-[#191919] hover:bg-neutral-800 text-white font-semibold transition-colors">Lihat</a>
                                <a href="{{ route('berkas.unduh', $permohonan->bukti->id) }}" class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-[#191919] font-semibold transition-colors">Unduh</a>
                            </div>
                        @else
                            <p class="text-neutral-500">Pemohon tidak melampirkan bukti.</p>
                        @endif
                    </div>
                </section>
            </div>

            <div class="lg:col-span-4 min-w-0 space-y-6">
                @if($permohonan->masihMenunggu())
                    <section class="p-5 sm:p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4 text-xs">
                        <h3 class="text-base font-bold text-[#191919]">Keputusan</h3>

                        <form action="{{ route('dasbor.perubahan-data.setujui', $permohonan) }}" method="POST" class="space-y-3">
                            @csrf

                            @if($jumlahPengajuanBerjalan > 0)
                                <div class="p-3.5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] space-y-2">
                                    <p class="font-bold">Peringatan: ada pengajuan layanan berjalan</p>
                                    <p class="text-[11px] leading-relaxed">
                                        Pemohon memiliki {{ $jumlahPengajuanBerjalan }} pengajuan layanan yang sedang diproses. Dokumen yang sudah terbit tetap memakai data lama; dokumen berikutnya memakai data baru.
                                    </p>
                                    <label class="flex items-start gap-2 text-[11px] font-semibold cursor-pointer">
                                        <input type="checkbox" name="konfirmasi_peringatan" value="1" class="mt-0.5 rounded border-[#C9C5BE] text-[#BB080B] focus:ring-[#BB080B]">
                                        <span>Saya memahami peringatan ini dan tetap menyetujui perubahan.</span>
                                    </label>
                                </div>
                            @endif

                            <div class="space-y-1">
                                <label for="catatan-setujui" class="block font-semibold text-[#191919]">Catatan (opsional)</label>
                                <textarea id="catatan-setujui" name="catatan" rows="2" class="w-full min-h-[64px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">{{ old('catatan') }}</textarea>
                            </div>

                            <button type="submit" class="w-full min-h-[44px] px-4 py-2.5 rounded-xl bg-[#1E6B37] hover:bg-[#165129] text-white font-semibold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]">
                                Setujui &amp; Terapkan Perubahan
                            </button>
                        </form>

                        <form action="{{ route('dasbor.perubahan-data.tolak', $permohonan) }}" method="POST" class="space-y-3 pt-4 border-t border-[#C9C5BE]">
                            @csrf
                            <div class="space-y-1">
                                <label for="catatan-tolak" class="block font-semibold text-[#BB080B]">Alasan penolakan <span class="text-[#BB080B]">*</span></label>
                                <textarea id="catatan-tolak" name="catatan" rows="2" required class="w-full min-h-[64px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"></textarea>
                            </div>
                            <button type="submit" class="w-full min-h-[44px] px-4 py-2.5 rounded-xl border border-[#BB080B]/40 hover:bg-[#FDE8E8] text-[#BB080B] font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                                Tolak Permohonan
                            </button>
                        </form>
                    </section>
                @else
                    <section class="p-5 sm:p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-2 text-xs">
                        <h3 class="text-base font-bold text-[#191919]">Keputusan</h3>
                        <x-badge :varian="$permohonan->status->varianBadge()" :label="$permohonan->status->label()" />
                        @if($permohonan->pemutus)
                            <p class="text-neutral-600">Oleh {{ $permohonan->pemutus->nama }}{{ $permohonan->diputuskan_pada ? ' pada '.$permohonan->diputuskan_pada->format('d/m/Y H:i').' WITA' : '' }}.</p>
                        @endif
                        @if($permohonan->catatan_keputusan)
                            <p class="text-neutral-600 leading-relaxed break-words"><span class="font-semibold">Catatan:</span> {{ $permohonan->catatan_keputusan }}</p>
                        @endif
                    </section>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
