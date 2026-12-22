@props([
    'berkasAktif' => null,
    'berkasVersi' => null,
    'labelLihatSebelumnya' => 'Buka',
    'labelLihatAktif' => 'Buka Dokumen',
    'labelBadgeSebelumnya' => 'Dikembalikan',
    'labelBadgeAktifRevisi' => 'Direvisi pemohon',
    'pesanKosong' => 'Pemohon belum mengunggah berkas pada slot ini.',
])

@php
    $ringkas = \App\Services\BerkasService::ringkasDuaVersiSlot($berkasVersi ?? [], $berkasAktif);
    $versiSebelumnya = $ringkas['sebelumnya'];
    $versiAktif = $ringkas['aktif'];
    $adaBerkas = $versiSebelumnya !== null || $versiAktif !== null;
@endphp

@if(! $adaBerkas)
    <span class="block text-xs italic text-status-danger">{{ $pesanKosong }}</span>
@else
    <div class="space-y-2.5 pt-1">
        @if($versiSebelumnya)
            <div class="space-y-2 rounded-md border border-slate-warm bg-carrara/70 p-3 text-xs text-carbon-muted">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span class="rounded-sm border border-slate-warm bg-chalk px-1.5 py-0.5 text-xs font-bold uppercase tracking-wider text-carbon-body">
                        Versi {{ $versiSebelumnya->versi }} · {{ $labelBadgeSebelumnya }}
                    </span>
                </div>
                <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                    <span class="font-medium text-carbon break-all">{{ $versiSebelumnya->nama_asli }}</span>
                    <span class="font-mono text-carbon-muted tabular-nums">({{ number_format(((int) $versiSebelumnya->ukuran) / 1024 / 1024, 2) }} MB)</span>
                </div>
                <x-aksi-berkas
                    :lihat-url="route('berkas.lihat', $versiSebelumnya->id)"
                    :unduh-url="route('berkas.unduh', $versiSebelumnya->id)"
                    :label-lihat="$labelLihatSebelumnya"
                    sekunder
                />
            </div>
        @endif

        @if($versiAktif)
            <div class="space-y-2 rounded-md border {{ $versiSebelumnya ? 'border-status-success-border bg-status-success-bg/30' : 'border-slate-subtle bg-surface' }} p-3 text-xs text-carbon-muted">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    @if($versiSebelumnya)
                        <span class="rounded-sm border border-status-success-border bg-status-success-bg px-1.5 py-0.5 text-xs font-bold uppercase tracking-wider text-status-success">
                            Versi {{ $versiAktif->versi }} · {{ $labelBadgeAktifRevisi }}
                        </span>
                    @else
                        <span class="rounded-sm border border-slate-warm bg-chalk px-1.5 py-0.5 text-xs font-bold uppercase tracking-wider text-carbon-muted">
                            Versi {{ $versiAktif->versi }}
                        </span>
                    @endif
                </div>
                <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                    <span class="font-medium text-carbon break-all">{{ $versiAktif->nama_asli }}</span>
                    <span class="font-mono text-carbon-muted tabular-nums">({{ number_format(((int) $versiAktif->ukuran) / 1024 / 1024, 2) }} MB)</span>
                </div>
                <x-aksi-berkas
                    :lihat-url="route('berkas.lihat', $versiAktif->id)"
                    :unduh-url="route('berkas.unduh', $versiAktif->id)"
                    :label-lihat="$labelLihatAktif"
                />
            </div>
        @endif
    </div>
@endif
