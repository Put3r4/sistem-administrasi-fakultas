<x-layouts.app>
    <x-slot:title>Tugas Jabatan Dosen - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Tugas Jabatan']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <x-judul-halaman
            judul="Tugas &amp; Otorisasi Jabatan Dosen"
            deskripsi="Ikhtisar ruang kerja jabatan struktural (Kaprodi, Sekprodi, Kepala Lab) dan penugasan pembimbingan akademik/skripsi yang sedang aktif Anda emban."
        >
            @if(($relasiMenunggu ?? 0) > 0)
                <x-slot:aksi>
                    <a
                        href="{{ route('dasbor.dosen.konfirmasi-relasi') }}"
                        class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] text-xs font-bold hover:bg-[#FDEFC9] transition-colors"
                    >
                        <span class="w-2 h-2 rounded-full bg-[#945B00] animate-pulse"></span>
                        <span>{{ $relasiMenunggu }} Permintaan Relasi Menunggu</span>
                    </a>
                </x-slot:aksi>
            @endif
        </x-judul-halaman>

        @if(count($kartuTugas) === 0)
            <div class="p-8 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs">
                <x-kosong
                    judul="Belum Ada Tugas Jabatan Aktif"
                    deskripsi="Saat ini akun Anda tidak memiliki penugasan jabatan struktural (Kaprodi, Sekprodi, Kepala Lab) maupun bimbingan akademik/skripsi aktif."
                />
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($kartuTugas as $kartu)
                    <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col justify-between space-y-5 hover:border-[#BB080B]/50 transition-colors">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#F0EDE8] text-[#191919] border border-[#C9C5BE]">
                                    {{ $kartu['kategori'] }}
                                </span>
                                <span class="px-2.5 py-1 rounded-full text-xs font-extrabold tabular-nums {{ $kartu['jumlah'] > 0 ? 'bg-[#FDE8E8] text-[#BB080B]' : 'bg-[#EAF5EA] text-[#1E6B37]' }}">
                                    {{ $kartu['jumlah'] }} {{ $kartu['satuan'] }}
                                </span>
                            </div>

                            <h2 class="text-base font-extrabold text-[#191919] leading-snug">
                                {{ $kartu['judul'] }}
                            </h2>

                            <p class="text-xs text-neutral-600 leading-relaxed">
                                {{ $kartu['deskripsi'] }}
                            </p>
                        </div>

                        <div class="pt-4 border-t border-[#C9C5BE]/60">
                            <a
                                href="{{ $kartu['rute'] }}"
                                class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#191919] hover:bg-[#BB080B] text-white text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                                <span>{{ $kartu['aksi'] }}</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
