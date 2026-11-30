<x-layouts.publik>
    <x-slot:title>{{ $konten->judul }} - FRS UTS</x-slot:title>

    <article class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-8">
        <!-- Breadcrumbs & Navigasi Balik -->
        <div class="flex items-center gap-2 text-xs text-[#66625C]">
            <a href="{{ route('beranda') }}" class="hover:text-[#BB080B] hover:underline">Beranda</a>
            <span>/</span>
            <span class="capitalize">{{ $konten->kategori }}</span>
            <span>/</span>
            <span class="text-[#191919] font-medium truncate max-w-xs">{{ $konten->judul }}</span>
        </div>

        <!-- Header Artikel -->
        <header class="space-y-4 border-b border-[#C9C5BE] pb-6">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ $konten->kategori === 'pengumuman' ? 'bg-[#FDF3E7] text-[#945B00] border border-[#F7DCB0]' : 'bg-[#EBF3FB] text-[#1B4D89] border border-[#BCD8FA]' }}">
                    {{ ucfirst($konten->kategori) }}
                </span>

                @if($konten->disematkan)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path d="M5 4a2 2 0 012-2h6a2 2 0 012 2v14l-5-2.5L5 18V4z"/></svg>
                        Disematkan
                    </span>
                @endif

                @if(! $konten->isTayang())
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-[#F8B4B4]/20 text-[#BB080B] border border-[#F8B4B4]">
                        Draf (Pratinjau Staf)
                    </span>
                @endif
            </div>

            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-[#191919] tracking-tight leading-tight">
                {{ $konten->judul }}
            </h1>

            <div class="flex flex-wrap items-center gap-4 text-xs text-[#66625C] pt-2">
                <div class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-[#66625C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span>Penulis: <strong class="text-[#191919]">{{ $konten->penulis->nama ?? 'Tata Usaha FRS' }}</strong></span>
                </div>
                <span>&bull;</span>
                <div class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-[#66625C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>{{ $konten->diterbitkan_pada ? $konten->diterbitkan_pada->isoFormat('dddd, D MMMM Y') : 'Belum Diterbitkan' }}</span>
                </div>
            </div>
        </header>

        <!-- Gambar Sampul -->
        @if($konten->gambar_sampul)
            <div class="rounded-2xl overflow-hidden border border-[#C9C5BE] shadow-xs bg-white">
                <img 
                    src="{{ $konten->gambar_url }}" 
                    alt="{{ $konten->judul }}" 
                    class="w-full max-h-[480px] object-cover"
                >
            </div>
        @endif

        <!-- Ringkasan / Lead Paragraph -->
        @if($konten->ringkasan)
            <div class="p-5 sm:p-6 rounded-2xl bg-white border-l-4 border-l-[#BB080B] border border-[#C9C5BE] text-sm sm:text-base font-medium text-[#403E3B] leading-relaxed shadow-2xs">
                {{ $konten->ringkasan }}
            </div>
        @endif

        <!-- Isi Artikel Markdown Ter-render Aman -->
        <div class="prose max-w-none text-[#191919] leading-relaxed space-y-4 bg-white p-6 sm:p-8 rounded-2xl border border-[#C9C5BE] shadow-xs">
            {!! $konten->renderMarkdown() !!}
        </div>

        <!-- Tombol Kembali & Berita Terkait -->
        <div class="pt-8 border-t border-[#C9C5BE] flex items-center justify-between">
            <a 
                href="{{ route('beranda') }}" 
                class="min-h-[44px] inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-semibold text-[#191919] hover:bg-[#E8E5DF] transition-all"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Kembali ke Beranda</span>
            </a>
        </div>
    </article>
</x-layouts.publik>
