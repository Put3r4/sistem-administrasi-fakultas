@props([
    'pengajuan',
])

@php
    use App\Enums\StatusPengajuan;

    $status = $pengajuan->status instanceof StatusPengajuan
        ? $pengajuan->status
        : StatusPengajuan::tryFrom((string) $pengajuan->status);

    $tahap = $pengajuan->langkahStepperTurnitin();
    $langkahAktif = $tahap === 3 ? 4 : $tahap;
    $langkah = [
        ['nomor' => 1, 'judul' => 'Diajukan'],
        ['nomor' => 2, 'judul' => 'Diproses'],
        ['nomor' => 3, 'judul' => 'Selesai'],
    ];
@endphp

<div {{ $attributes->merge(['class' => 'p-4 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-3']) }}>
    @if($tahap !== null)
        <x-stepper :langkah="$langkah" :langkah-aktif="$langkahAktif" />
    @elseif($status === StatusPengajuan::Draf)
        <div class="p-3 rounded-xl bg-[#F0EDE8]/70 border border-[#C9C5BE] text-xs text-neutral-700 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <span class="font-bold text-[#191919]">Draf Belum Diajukan</span>
            <x-badge status="Draf" ukuran="sm" />
        </div>
    @else
        <div class="p-3 rounded-xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <span class="font-bold">Status Permohonan: {{ $status?->label() ?? ucfirst((string) $pengajuan->status) }}</span>
                @if($pengajuan->alasan_penolakan)
                    <p class="mt-0.5 text-neutral-700">{{ $pengajuan->alasan_penolakan }}</p>
                @endif
            </div>
            <x-badge :status="$status?->value ?? (string) $pengajuan->status" ukuran="sm" />
        </div>
    @endif
</div>
