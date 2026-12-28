@props(['peminjaman'])

@php
    use App\Enums\StatusPeminjamanRuangan;

    $status = $peminjaman->status instanceof \BackedEnum
        ? $peminjaman->status
        : StatusPeminjamanRuangan::tryFrom((string) $peminjaman->status);

    $aktif = $peminjaman->langkahStepper();
    $langkah = [
        ['nomor' => 1, 'judul' => 'Diajukan'],
        ['nomor' => 2, 'judul' => 'Dipinjam'],
        ['nomor' => 3, 'judul' => 'Foto Selesai'],
        ['nomor' => 4, 'judul' => 'Verifikasi'],
        ['nomor' => 5, 'judul' => 'Selesai'],
    ];

    $revisiSelesai = in_array($status, [StatusPeminjamanRuangan::Disetujui, StatusPeminjamanRuangan::Digunakan], true)
        ? $peminjaman->catatanRevisiSelfieSelesai()
        : null;

    $pantauLive = $aktif === 2
        && in_array($status, [StatusPeminjamanRuangan::Disetujui, StatusPeminjamanRuangan::Digunakan], true)
        && $peminjaman->tanggal_pinjam
        && $peminjaman->jam_selesai;

    $selesaiMs = $pantauLive ? $peminjaman->waktuSelesai('Asia/Makassar')->getTimestampMs() : null;
@endphp

<div
    {{ $attributes->class(['p-4 rounded-2xl bg-white border border-[#C9C5BE] space-y-3']) }}
    @if($pantauLive)
        x-data="{
            langkah: 2,
            selesaiMs: {{ $selesaiMs }},
            timerId: null,
            init() {
                const cek = () => {
                    if (Date.now() > this.selesaiMs) {
                        this.langkah = 3;
                        if (this.timerId) {
                            clearInterval(this.timerId);
                            this.timerId = null;
                        }
                    }
                };
                cek();
                this.timerId = setInterval(cek, 30000);
            },
            destroy() {
                if (this.timerId) clearInterval(this.timerId);
            }
        }"
    @endif
>
    @if($aktif !== null)
        @if($pantauLive)
            <x-stepper :langkah="$langkah" :langkah-aktif="$aktif" alpine-langkah="langkah" />
        @else
            <x-stepper :langkah="$langkah" :langkah-aktif="$aktif" />
        @endif

        @if($status === StatusPeminjamanRuangan::PerluRevisi)
            <div class="p-3 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] text-xs text-[#945B00]">
                <span class="font-bold">Perlu Revisi Berkas:</span>
                <span>{{ $peminjaman->alasan_penolakan ?: 'Perbaiki berkas permohonan dan kirim ulang.' }}</span>
            </div>
        @elseif($revisiSelesai)
            <div class="p-3 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] text-xs text-[#945B00]">
                <span class="font-bold">Swafoto Selesai Perlu Diulang:</span>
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
