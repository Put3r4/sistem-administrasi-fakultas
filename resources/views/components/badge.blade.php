@props([
    'status' => null,   // status kode otomatis
    'varian' => null,   // manual varian: sukses, peringatan, info, bahaya, netral
    'ukuran' => 'md',   // sm, md
    'dot' => false,
    'label' => null,
])

@php
    $mapStatus = [
        'draf' => ['label' => 'Draf', 'varian' => 'netral'],
        'diajukan' => ['label' => 'Diajukan', 'varian' => 'info'],
        'dalam_verifikasi' => ['label' => 'Dalam Verifikasi', 'varian' => 'info'],
        'perlu_revisi' => ['label' => 'Perlu Revisi', 'varian' => 'peringatan'],
        'disetujui' => ['label' => 'Disetujui', 'varian' => 'sukses'],
        'menunggu_ttd_luar' => ['label' => 'Menunggu TTD & Paraf Luar', 'varian' => 'peringatan'],
        'menunggu_konfirmasi_akhir' => ['label' => 'Menunggu Konfirmasi Akhir', 'varian' => 'info'],
        'menunggu_pengesahan_luar' => ['label' => 'Menunggu Pengesahan Luar', 'varian' => 'peringatan'],
        'diterbitkan' => ['label' => 'Diterbitkan', 'varian' => 'sukses'],
        'selesai' => ['label' => 'Selesai', 'varian' => 'sukses'],
        'selesai_catatan' => ['label' => 'Selesai (Catatan)', 'varian' => 'peringatan'],
        'digunakan' => ['label' => 'Sedang Digunakan', 'varian' => 'info'],
        'menunggu_verifikasi_selesai' => ['label' => 'Menunggu Verifikasi Selesai', 'varian' => 'peringatan'],
        'dikembalikan' => ['label' => 'Dikembalikan', 'varian' => 'peringatan'],
        'menunggu_konfirmasi' => ['label' => 'Menunggu Konfirmasi', 'varian' => 'peringatan'],
        'dikonfirmasi' => ['label' => 'Dikonfirmasi', 'varian' => 'sukses'],
        'berakhir' => ['label' => 'Berakhir', 'varian' => 'netral'],
        'dipinjam' => ['label' => 'Dipinjam', 'varian' => 'info'],
        'terlambat' => ['label' => 'Terlambat', 'varian' => 'bahaya'],
        'ditolak' => ['label' => 'Ditolak', 'varian' => 'bahaya'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'varian' => 'bahaya'],
        
        // Akun
        'menunggu' => ['label' => 'Menunggu Verifikasi', 'varian' => 'peringatan'],
        'aktif' => ['label' => 'Aktif', 'varian' => 'sukses'],
        'nonaktif' => ['label' => 'Nonaktif', 'varian' => 'netral'],
        
        // Dokumen & Berkas
        'sah' => ['label' => 'Sah', 'varian' => 'sukses'],
        'sesuai' => ['label' => 'Sesuai', 'varian' => 'sukses'],
    ];

    $statusKey = str_replace(' ', '_', strtolower(trim((string) $status)));
    $config = $mapStatus[$statusKey] ?? null;

    $finalVarian = $varian ?? ($config['varian'] ?? 'netral');
    $fallbackLabel = $status !== null && trim((string) $status) !== ''
        ? \Illuminate\Support\Str::title(str_replace('_', ' ', trim((string) $status)))
        : $slot;
    $finalLabel = $label ?? ($config['label'] ?? $fallbackLabel);

    $colorClasses = match($finalVarian) {
        'sukses' => 'bg-[#EAF5ED] text-[#1E6B37] border-[#B6DFCA]',
        'peringatan' => 'bg-[#FEF7E8] text-[#945B00] border-[#F7DCB0]',
        'info' => 'bg-[#EBF3FC] text-[#1B4D89] border-[#BCD8FA]',
        'bahaya' => 'bg-[#FDE8E8] text-[#BB080B] border-[#F8B4B4]',
        default => 'bg-[#E8E5DF] text-[#191919] border-[#C9C5BE]',
    };

    $dotClasses = match($finalVarian) {
        'sukses' => 'bg-[#1E6B37]',
        'peringatan' => 'bg-[#945B00]',
        'info' => 'bg-[#1B4D89]',
        'bahaya' => 'bg-[#BB080B]',
        default => 'bg-neutral-500',
    };

    $sizeClasses = $ukuran === 'sm' ? 'px-2 py-0.5 text-[11px]' : 'px-2.5 py-1 text-xs';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 font-semibold rounded-full border shadow-2xs {$colorClasses} {$sizeClasses} select-none"]) }}>
    @if($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ $dotClasses }} shrink-0" aria-hidden="true"></span>
    @endif
    <span>{{ $finalLabel }}</span>
</span>
