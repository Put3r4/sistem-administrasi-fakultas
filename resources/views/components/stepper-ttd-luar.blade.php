@props([
    'pengajuan',
])

@php
    use App\Enums\StatusPengajuan;
    use App\Services\PersetujuanTtdLuarService;

    $status = $pengajuan->status instanceof StatusPengajuan
        ? $pengajuan->status
        : StatusPengajuan::tryFrom((string) $pengajuan->status);

    $konfig = app(PersetujuanTtdLuarService::class)->konfigurasiAlur($pengajuan);
    $langkahAktif = $pengajuan->langkahStepperTtdLuar();
    $langkah = [
        ['nomor' => 1, 'judul' => 'Isian Formulir', 'deskripsi' => 'Biodata & Tujuan'],
        ['nomor' => 2, 'judul' => 'Unggah Berkas', 'deskripsi' => 'Syarat Awal'],
        ['nomor' => 3, 'judul' => 'Kirim Persetujuan', 'deskripsi' => $konfig['deskripsi_langkah_3']],
        ['nomor' => 4, 'judul' => 'Konfirmasi', 'deskripsi' => 'Selesai & QR Final'],
    ];

    $ringkasanStatus = match ($status) {
        StatusPengajuan::Diajukan,
        StatusPengajuan::DalamVerifikasi,
        StatusPengajuan::Disetujui => $konfig['ringkasan_tahap_3a'],
        StatusPengajuan::MenungguTtdLuar => $konfig['ringkasan_tahap_3b'],
        StatusPengajuan::MenungguKonfirmasiAkhir => 'Tahap 4 · Hasil pindaian persetujuan sedang diperiksa Admin Fakultas untuk konfirmasi akhir.',
        StatusPengajuan::Selesai,
        StatusPengajuan::Diterbitkan => 'Seluruh tahapan selesai. Dokumen dan verifikasi QR kini berstatus Sah & Lengkap.',
        StatusPengajuan::PerluRevisi => 'Perlu perbaikan berkas awal sebelum dilanjutkan ke penerbitan lembar persetujuan.',
        default => null,
    };
@endphp

<div {{ $attributes->merge(['class' => 'p-4 sm:p-5 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-3']) }}>
    @if($langkahAktif !== null)
        <x-stepper :langkah="$langkah" :langkah-aktif="$langkahAktif" />
        @if($ringkasanStatus)
            <p class="text-xs text-[#403E3B] text-center pt-1 border-t border-[#E2DFD9]">
                {{ $ringkasanStatus }}
            </p>
        @endif
    @else
        <div class="p-3 rounded-xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <span class="font-bold">Status Permohonan: {{ $status?->label() ?? ucfirst((string) $pengajuan->status) }}</span>
                @if($pengajuan->alasan_penolakan)
                    <p class="mt-0.5 text-[#403E3B]">{{ $pengajuan->alasan_penolakan }}</p>
                @endif
            </div>
            <x-badge :status="$status?->value ?? (string) $pengajuan->status" ukuran="sm" />
        </div>
    @endif
</div>
