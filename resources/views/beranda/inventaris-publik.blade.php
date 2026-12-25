<x-layouts.publik>
    <x-slot:title>{{ $inventaris->nama }} — Inventaris FRS UTS</x-slot:title>

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 lg:py-16 space-y-6">
        <div class="border-b border-[#C9C5BE] pb-6">
            <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Identifikasi Inventaris</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#191919] tracking-tight mt-1">
                {{ $inventaris->nama }}
            </h1>
            <p class="text-xs sm:text-sm text-carbon-body mt-1">
                Detail barang inventaris fakultas dari kode QR internal. Hanya dapat diakses oleh Admin Fakultas, Dekan, Wakil Dekan, dan Super Admin.
            </p>
        </div>

        <div class="rounded-3xl bg-white border border-[#C9C5BE] shadow-xs overflow-hidden">
            <div class="aspect-[4/3] bg-[#E8E5DF] flex items-center justify-center">
                @if($inventaris->foto_url)
                    <img
                        src="{{ $inventaris->foto_url }}"
                        alt="Foto {{ $inventaris->nama }}"
                        class="h-full w-full object-contain"
                    >
                @else
                    <div class="text-center px-6 py-16 text-neutral-500">
                        <svg class="mx-auto h-12 w-12 text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0022.5 18.75V5.25A2.25 2.25 0 0020.25 3H3.75A2.25 2.25 0 001.5 5.25v13.5A2.25 2.25 0 003.75 21z"/>
                        </svg>
                        <p class="mt-2 text-xs font-medium">Belum ada foto barang</p>
                    </div>
                @endif
            </div>

            <div class="p-5 sm:p-6 space-y-5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-lg bg-[#E8E5DF] px-2.5 py-1 font-mono text-xs font-bold text-[#191919]">
                        {{ $inventaris->kode }}
                    </span>
                    @if($inventaris->aktif)
                        <span class="inline-flex items-center rounded-lg bg-[#EAF5ED] border border-[#B6DFCA] px-2.5 py-1 text-xs font-semibold text-[#1E6B37]">
                            Aktif
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-lg bg-[#FDE8E8] border border-[#F8B4B4] px-2.5 py-1 text-xs font-semibold text-[#BB080B]">
                            Tidak aktif
                        </span>
                    @endif
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Kategori</dt>
                        <dd class="mt-1 font-semibold text-[#191919]">{{ $inventaris->kategori?->nama ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Lokasi / Unit</dt>
                        <dd class="mt-1 font-semibold text-[#191919]">{{ $inventaris->ruangan?->nama ?? 'Inventaris Fakultas' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Total</dt>
                        <dd class="mt-1 font-mono font-semibold text-[#191919] tabular-nums">{{ $inventaris->total }} unit</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Tersedia</dt>
                        <dd class="mt-1 font-mono font-semibold text-[#1E6B37] tabular-nums">{{ $inventaris->tersedia }} unit</dd>
                    </div>
                </dl>

                <div class="border-t border-[#C9C5BE] pt-5">
                    <h2 class="text-sm font-bold text-[#191919]">Kelengkapan yang dibawa</h2>
                    @if($inventaris->kelengkapan->isEmpty())
                        <p class="mt-2 text-xs text-neutral-500">Belum ada kelengkapan terdaftar untuk barang ini.</p>
                    @else
                        <ul class="mt-3 space-y-2">
                            @foreach($inventaris->kelengkapan as $item)
                                <li class="flex items-start justify-between gap-3 rounded-xl border border-[#C9C5BE] bg-[#F7F5F2] px-3.5 py-2.5">
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-[#191919]">{{ $item->nama }}</p>
                                        @if($item->kode)
                                            <p class="text-[11px] font-mono text-neutral-500 mt-0.5">{{ $item->kode }}</p>
                                        @endif
                                    </div>
                                    <span class="shrink-0 font-mono text-xs font-bold text-[#191919] tabular-nums">
                                        ×{{ $item->jumlah }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.publik>
