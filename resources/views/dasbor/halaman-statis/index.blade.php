<x-layouts.app>
    <x-slot:title>Manajemen Halaman Statis Profil Fakultas</x-slot:title>

    <div class="space-y-6">
        <!-- Header Halaman -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-[#C9C5BE]">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#BB080B]">Konten Publik Beranda</span>
                <h1 class="text-xl sm:text-2xl font-black text-[#191919] tracking-tight mt-0.5">
                    Halaman Statis Profil & Kontak
                </h1>
                <p class="text-xs text-[#66625C] mt-1">
                    Kelola narasi resmi Visi Misi, Bagan Struktur Organisasi, dan Informasi Kontak Tata Usaha FRS UTS.
                </p>
            </div>

            <a 
                href="{{ route('dasbor.pengumuman.index') }}" 
                class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs font-semibold text-[#191919] hover:bg-[#E8E5DF] transition-all"
            >
                <svg class="w-4 h-4 text-[#66625C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
                <span>Kelola Pengumuman</span>
            </a>
        </div>

        <!-- Daftar Kartu Halaman Statis -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach($daftarHalaman as $halaman)
                <div class="bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-xs flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-[#F0EDE8] text-[#191919]">
                                /{{ $halaman->slug }}
                            </span>
                            <span class="text-[10px] text-[#66625C]">
                                {{ $halaman->updated_at ? $halaman->updated_at->diffForHumans() : '-' }}
                            </span>
                        </div>

                        <h3 class="text-base font-bold text-[#191919] leading-snug">
                            {{ $halaman->judul }}
                        </h3>

                        <p class="text-xs text-[#66625C] line-clamp-3 leading-relaxed">
                            {{ Str::limit(strip_tags($halaman->isi), 120) }}
                        </p>
                    </div>

                    <div class="pt-4 border-t border-[#C9C5BE] flex items-center justify-between">
                        <a 
                            href="{{ $halaman->slug === 'kontak' ? route('kontak') : route('tentang', ['tab' => $halaman->slug === 'struktur-organisasi' ? 'struktur' : 'visi-misi']) }}" 
                            target="_blank"
                            class="text-xs font-semibold text-[#1B4D89] hover:underline inline-flex items-center gap-1"
                        >
                            <span>Lihat Publik</span>
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>

                        <a 
                            href="{{ route($routePrefix . '.edit', $halaman) }}" 
                            class="min-h-[38px] px-3.5 py-1.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#9B0709] transition-all shadow-2xs inline-flex items-center gap-1.5"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span>Sunting</span>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.app>
