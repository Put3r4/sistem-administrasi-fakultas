@props([
    'laporanAktif' => null,
    'riwayatLaporan' => null,
    'tampilkanRiwayat' => false,
])

@php
    $daftarRiwayat = collect($riwayatLaporan ?? [])
        ->filter()
        ->unique('id')
        ->reject(static fn ($item): bool => $laporanAktif && (int) $item->id === (int) $laporanAktif->id)
        ->take(1)
        ->values();
@endphp

@if($laporanAktif)
    <div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-warm bg-surface p-4 space-y-3']) }}>
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-bold text-carbon">
                Hasil Uji Plagiasi Lengkap (Turnitin + Naskah)
            </span>
            <span class="rounded-sm bg-status-info px-2 py-0.5 text-xs font-bold text-surface">
                Hasil Uji Lengkap
            </span>
        </div>

        <div class="space-y-2.5">
            @if($tampilkanRiwayat && $daftarRiwayat->isNotEmpty())
                <p class="text-xs font-semibold text-carbon-muted">
                    Riwayat Versi Laporan Sebelumnya ({{ $daftarRiwayat->count() }})
                </p>
                @foreach($daftarRiwayat as $lama)
                    <div class="space-y-2 rounded-md border border-slate-warm bg-carrara/70 p-3 text-xs text-carbon-muted">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span class="rounded-sm border border-slate-warm bg-chalk px-1.5 py-0.5 text-xs font-bold uppercase tracking-wider text-carbon-body">
                                Versi {{ $lama->versi }} &middot; Digantikan
                            </span>
                        </div>
                        <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                            <span class="font-medium text-carbon break-all">{{ $lama->nama_asli }}</span>
                            <span class="font-mono text-carbon-muted tabular-nums">({{ $lama->ukuranTerformat() }})</span>
                        </div>
                        <x-aksi-berkas
                            :lihat-url="route('berkas.lihat', $lama->id)"
                            :unduh-url="route('berkas.unduh', $lama->id)"
                            label-lihat="Buka"
                            sekunder
                        />
                    </div>
                @endforeach
            @endif

            <div class="space-y-2 rounded-md border {{ $tampilkanRiwayat && $daftarRiwayat->isNotEmpty() ? 'border-status-success-border bg-status-success-bg/30' : 'border-slate-subtle bg-surface' }} p-3 text-xs text-carbon-muted">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span class="rounded-sm border px-1.5 py-0.5 text-xs font-bold uppercase tracking-wider {{ (int) $laporanAktif->versi > 1 ? 'border-status-success-border bg-status-success-bg text-status-success' : 'border-slate-warm bg-chalk text-carbon-body' }}">
                        Versi {{ $laporanAktif->versi }}
                    </span>
                    @if($laporanAktif->diunggahOleh?->name)
                        <span>{{ $laporanAktif->diunggahOleh->name }}</span>
                    @endif
                    @if($laporanAktif->created_at)
                        <span>&bull;</span>
                        <span class="tabular-nums">{{ $laporanAktif->created_at->setTimezone('Asia/Makassar')->format('d/m/Y · H:i') }} WITA</span>
                    @endif
                </div>
                <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                    <span class="font-medium text-carbon break-all">{{ $laporanAktif->nama_asli }}</span>
                    <span class="font-mono text-carbon-muted tabular-nums">({{ $laporanAktif->ukuranTerformat() }})</span>
                </div>
                <x-aksi-berkas
                    :lihat-url="route('berkas.lihat', $laporanAktif->id)"
                    :unduh-url="route('berkas.unduh', $laporanAktif->id)"
                    label-lihat="Lihat Laporan"
                    label-unduh="Unduh PDF"
                />
            </div>
        </div>
    </div>
@endif
