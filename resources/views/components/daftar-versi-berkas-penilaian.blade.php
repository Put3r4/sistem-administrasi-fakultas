@props([
    'berkasAktif' => null,
    'berkasVersi' => null,
])

@php
    $koleksi = collect($berkasVersi ?? [])
        ->filter()
        ->sortBy('versi')
        ->values();

    if ($koleksi->isEmpty() && $berkasAktif) {
        $koleksi = collect([$berkasAktif]);
    }

    $versiLama = $koleksi->where('aktif', false)->values();
    $versiAktif = $koleksi->firstWhere('aktif', true) ?? $berkasAktif;
@endphp

@if($koleksi->isEmpty())
    <span class="text-xs text-red-600 italic block">Pemohon belum mengunggah berkas pada slot ini.</span>
@else
    <div class="space-y-2 pt-1">
        @foreach($versiLama as $lama)
            <div class="flex flex-wrap items-center gap-2 text-xs text-neutral-600 p-2 rounded-lg bg-[#F0EDE8]/70 border border-[#C9C5BE]">
                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-neutral-200 text-neutral-700">
                    Versi {{ $lama->versi }} · Dikembalikan
                </span>
                <span class="font-medium text-[#191919]">{{ $lama->nama_asli }}</span>
                <span class="font-mono text-neutral-500">({{ number_format(((int) $lama->ukuran) / 1024 / 1024, 2) }} MB)</span>
                <a href="{{ route('berkas.lihat', $lama->id) }}" target="_blank" class="text-[#1B4D89] font-bold hover:underline">[ Buka ]</a>
                <a href="{{ route('berkas.unduh', $lama->id) }}" class="text-neutral-600 hover:underline">Unduh</a>
            </div>
        @endforeach

        @if($versiAktif)
            <div class="flex flex-wrap items-center gap-2 text-xs text-neutral-600">
                @if((int) $versiAktif->versi > 1)
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]">
                        Versi {{ $versiAktif->versi }} · Direvisi pemohon
                    </span>
                @else
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#E8E5DF] text-neutral-600 border border-[#C9C5BE]">
                        Versi {{ $versiAktif->versi }}
                    </span>
                @endif
                <span class="font-medium text-[#191919]">{{ $versiAktif->nama_asli }}</span>
                <span class="font-mono text-neutral-500">({{ number_format(((int) $versiAktif->ukuran) / 1024 / 1024, 2) }} MB)</span>
                <a href="{{ route('berkas.lihat', $versiAktif->id) }}" target="_blank" class="text-[#1B4D89] font-bold hover:underline">[ Buka Dokumen ]</a>
                <a href="{{ route('berkas.unduh', $versiAktif->id) }}" class="text-neutral-600 hover:underline">Unduh</a>
            </div>
        @endif
    </div>
@endif
