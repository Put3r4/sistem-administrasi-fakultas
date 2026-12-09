@props([
    'laporanAktif' => null,
    'riwayatLaporan' => null,
    'tampilkanRiwayat' => false,
])

@php
    $daftarRiwayat = collect($riwayatLaporan ?? [])->filter()->values();
@endphp

@if($laporanAktif)
    <div {{ $attributes->merge(['class' => 'rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 p-4 space-y-3']) }}>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="space-y-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold text-[#191919]">
                        Hasil Uji Plagiasi Lengkap (Turnitin + Naskah)
                    </span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#1B4D89] text-white">
                        Hasil Uji Lengkap
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-neutral-600">
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider {{ (int) $laporanAktif->versi > 1 ? 'bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]' : 'bg-[#E8E5DF] text-neutral-700 border border-[#C9C5BE]' }}">
                        Versi {{ $laporanAktif->versi }}
                    </span>
                    <span class="font-medium text-[#191919] break-all">{{ $laporanAktif->nama_asli }}</span>
                    <span class="font-mono text-neutral-500">({{ $laporanAktif->ukuranTerformat() }})</span>
                    @if($laporanAktif->diunggahOleh?->name)
                        <span>&bull;</span>
                        <span>{{ $laporanAktif->diunggahOleh->name }}</span>
                    @endif
                    @if($laporanAktif->created_at)
                        <span>&bull;</span>
                        <span class="tabular-nums">{{ $laporanAktif->created_at->setTimezone('Asia/Makassar')->format('d/m/Y · H:i') }} WITA</span>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a
                    href="{{ route('berkas.lihat', $laporanAktif->id) }}"
                    target="_blank"
                    rel="noopener"
                    class="min-h-[40px] px-3.5 py-2 rounded-xl border border-[#1B4D89] bg-white text-[#1B4D89] text-xs font-semibold hover:bg-blue-50 inline-flex items-center gap-1.5 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1B4D89]"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <span>Lihat Laporan</span>
                </a>
                <a
                    href="{{ route('berkas.unduh', $laporanAktif->id) }}"
                    class="min-h-[40px] px-3.5 py-2 rounded-xl bg-[#1B4D89] text-white text-xs font-semibold hover:bg-[#153D6D] inline-flex items-center gap-1.5 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1B4D89]"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>Unduh PDF</span>
                </a>
            </div>
        </div>

        @if($tampilkanRiwayat && $daftarRiwayat->isNotEmpty())
            <div class="pt-2 border-t border-[#C9C5BE]/60 space-y-1.5">
                <p class="text-[11px] font-semibold text-neutral-600">
                    Riwayat Versi Laporan Sebelumnya ({{ $daftarRiwayat->count() }})
                </p>
                <div class="space-y-1.5">
                    @foreach($daftarRiwayat as $lama)
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-neutral-600 px-3 py-2 rounded-lg bg-white border border-[#C9C5BE]/80">
                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-neutral-200 text-neutral-700">
                                    Versi {{ $lama->versi }} &middot; Digantikan
                                </span>
                                <span class="font-medium text-[#191919] break-all">{{ $lama->nama_asli }}</span>
                                <span class="font-mono text-neutral-500">({{ $lama->ukuranTerformat() }})</span>
                            </div>
                            <div class="flex items-center gap-2.5 shrink-0">
                                <a href="{{ route('berkas.lihat', $lama->id) }}" target="_blank" rel="noopener" class="text-[#1B4D89] font-semibold hover:underline">Buka</a>
                                <a href="{{ route('berkas.unduh', $lama->id) }}" class="text-neutral-600 hover:underline">Unduh</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endif
