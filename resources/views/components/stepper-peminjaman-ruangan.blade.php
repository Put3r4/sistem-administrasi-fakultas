@props(['peminjaman'])

@php
    use App\Enums\StatusPeminjamanRuangan;

    $status = $peminjaman->status instanceof \BackedEnum
        ? $peminjaman->status
        : StatusPeminjamanRuangan::tryFrom((string) $peminjaman->status);

    $aktif = $status?->langkahStepper();
    $langkah = [
        ['nomor' => 1, 'judul' => 'Diajukan', 'deskripsi' => 'Form & berkas'],
        ['nomor' => 2, 'judul' => 'Disetujui', 'deskripsi' => 'Disposisi terbit'],
        ['nomor' => 3, 'judul' => 'Verifikasi', 'deskripsi' => 'Swafoto selesai'],
        ['nomor' => 4, 'judul' => 'Selesai', 'deskripsi' => 'Terverifikasi fisik'],
    ];

    $penilaian = is_array($peminjaman->penilaian_berkas) ? $peminjaman->penilaian_berkas : [];
    $revisiSelesai = in_array($status, [StatusPeminjamanRuangan::Disetujui, StatusPeminjamanRuangan::Digunakan], true)
        && ($penilaian['selfie_selesai']['status'] ?? null) === 'revisi'
        ? ($penilaian['selfie_selesai']['catatan'] ?? null)
        : null;
@endphp

<div {{ $attributes->class(['p-4 rounded-2xl bg-white border border-[#C9C5BE] space-y-3']) }}>
    @if($aktif !== null)
        <x-stepper :langkah="$langkah" :langkah-aktif="$aktif" />

        @if($status === StatusPeminjamanRuangan::PerluRevisi)
            <div class="p-3 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] text-xs text-[#945B00]">
                <span class="font-bold">Perlu Revisi Berkas:</span>
                <span>{{ $peminjaman->alasan_penolakan ?: 'Silakan perbaiki berkas permohonan dan kirim ulang.' }}</span>
            </div>
        @elseif($revisiSelesai)
            <div class="p-3 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] text-xs text-[#945B00]">
                <span class="font-bold">Swafoto Selesai Perlu Diperbaiki:</span>
                <span>{{ $revisiSelesai }}</span>
            </div>
        @endif
    @else
        <div class="p-3 rounded-xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <span class="font-bold">Status Permohonan: {{ $status?->label() ?? ucfirst((string) $peminjaman->status) }}</span>
                @if($peminjaman->alasan_penolakan)
                    <p class="mt-0.5 text-neutral-700">{{ $peminjaman->alasan_penolakan }}</p>
                @endif
            </div>
            <x-badge :status="$status?->value ?? (string) $peminjaman->status" :label="$status?->label() ?? ucfirst((string) $peminjaman->status)" :varian="$status?->varianBadge() ?? 'bahaya'" ukuran="sm" />
        </div>
    @endif
</div>
