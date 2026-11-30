<x-layouts.app>
    <x-slot:title>{{ $pengumuman->judul }} - Pengumuman FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Pengumuman', 'url' => route($routePrefix . '.index', ['tampilan' => 'lihat'])],
            ['label' => \Illuminate\Support\Str::limit($pengumuman->judul, 40)]
        ]
    </x-slot:breadcrumbs>

    <div class="w-full space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a 
                href="{{ route($routePrefix . '.index', ['tampilan' => 'lihat']) }}" 
                class="min-h-[40px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs font-semibold text-[#191919] hover:bg-[#E8E5DF]"
            >
                &larr; Kembali ke Pengumuman
            </a>

            @if($bisaKelola)
                <a 
                    href="{{ route($routePrefix . '.edit', $pengumuman) }}" 
                    class="min-h-[40px] inline-flex items-center px-3.5 py-2 rounded-xl bg-[#191919] text-white text-xs font-semibold hover:bg-neutral-800"
                >
                    Sunting Pengumuman
                </a>
            @endif
        </div>

        <article class="bg-white rounded-3xl border border-[#C9C5BE] p-6 sm:p-8 shadow-xs space-y-6">
            <header class="space-y-3 border-b border-[#C9C5BE] pb-5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#EAF5ED] text-[#1E6B37]">
                        {{ $pengumuman->statusJadwalLabel() }}
                    </span>
                    @foreach($pengumuman->targetPeranLabels() as $lbl)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#F0EDE8] text-[#191919] border border-[#C9C5BE]">
                            {{ $lbl }}
                        </span>
                    @endforeach
                </div>

                <h1 class="text-xl sm:text-2xl font-extrabold text-[#191919] tracking-tight">
                    {{ $pengumuman->judul }}
                </h1>

                <div class="flex flex-wrap items-center gap-4 text-xs text-[#66625C]">
                    <span>Diterbitkan oleh: <strong class="text-[#191919]">{{ $pengumuman->penulis?->nama ?? 'Pimpinan / Admin FRS' }}</strong></span>
                    <span>&bull;</span>
                    <span class="font-mono">{{ $pengumuman->formatRentangWita() }}</span>
                </div>
            </header>

            @if($pengumuman->ringkasan)
                <div class="p-4 rounded-2xl bg-[#F0EDE8]/70 border-l-4 border-l-[#BB080B] border border-[#C9C5BE] text-xs sm:text-sm font-medium text-[#403E3B] leading-relaxed">
                    {{ $pengumuman->ringkasan }}
                </div>
            @endif

            <div class="prose prose-sm max-w-none text-[#191919] leading-relaxed">
                {!! $pengumuman->renderMarkdown() !!}
            </div>

            @if($pengumuman->lampiran_path)
                <div class="pt-4 border-t border-[#C9C5BE] flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-500 block">Lampiran Pengumuman</span>
                        <span class="text-xs font-semibold text-[#191919]">{{ $pengumuman->lampiran_nama }}</span>
                    </div>
                    <a 
                        href="{{ route($routePrefix . '.lampiran', $pengumuman) }}" 
                        class="min-h-[42px] inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#9B0709]"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Unduh Lampiran</span>
                    </a>
                </div>
            @endif
        </article>
    </div>
</x-layouts.app>
