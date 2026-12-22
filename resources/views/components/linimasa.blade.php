@props([
    'items' => [], // array of ['status' => 'diajukan', 'judul' => 'Pengajuan Dibuat', 'waktu' => '09/11/2026 · 14.30 WITA', 'aktor' => 'Ahmad (Mahasiswa)', 'catatan' => 'Berkas lengkap']
])

<div class="relative pl-6 space-y-6 before:absolute before:left-[11px] before:top-2 before:bottom-2 before:w-0.5 before:bg-[#C9C5BE]">
    @forelse($items as $i)
        @php
            $statusKode = str_replace(' ', '_', strtolower(trim((string) ($i['status'] ?? ''))));
            $varianDot = $i['varian'] ?? null;
            $dotColor = match($varianDot) {
                'sukses' => 'bg-[#1E6B37] ring-[#B6DFCA]',
                'bahaya' => 'bg-[#BB080B] ring-[#F8B4B4]',
                'peringatan' => 'bg-[#945B00] ring-[#F7DCB0]',
                'info' => 'bg-[#1B4D89] ring-[#BCD8FA]',
                default => match($statusKode) {
                    'disetujui', 'diterbitkan', 'sah', 'selesai', 'aktif', 'dikonfirmasi', 'sesuai' => 'bg-[#1E6B37] ring-[#B6DFCA]',
                    'ditolak', 'dibatalkan', 'terlambat' => 'bg-[#BB080B] ring-[#F8B4B4]',
                    'perlu_revisi', 'menunggu', 'menunggu_verifikasi_selesai', 'menunggu_konfirmasi', 'dikembalikan', 'selesai_catatan' => 'bg-[#945B00] ring-[#F7DCB0]',
                    default => 'bg-[#1B4D89] ring-[#BCD8FA]', // info / diajukan / dalam_verifikasi / digunakan / dipinjam
                },
            };
        @endphp

        <div class="relative group">
            <!-- Lingkaran Penanda Timeline -->
            <div class="absolute -left-[30px] top-1.5 w-4 h-4 rounded-full border-2 border-white {{ $dotColor }} ring-4 shadow-2xs"></div>

            <div class="bg-white border border-[#C9C5BE] rounded-xl p-4 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 mb-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-sm font-semibold text-[#191919]">{{ $i['judul'] ?? \Illuminate\Support\Str::title(str_replace('_', ' ', (string) ($i['status'] ?? 'Proses'))) }}</span>
                        @if(! empty($i['status']) || ! empty($i['label']))
                            <x-badge :status="$i['status'] ?? null" :label="$i['label'] ?? null" :varian="$i['varian'] ?? null" ukuran="sm" />
                        @endif
                    </div>
                    <time class="text-xs text-neutral-500 tabular-nums font-medium">{{ $i['waktu'] ?? '-' }}</time>
                </div>

                @if(isset($i['aktor']))
                    <p class="text-xs text-neutral-600 mb-1 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span>Oleh: <strong class="text-[#191919]">{{ $i['aktor'] }}</strong></span>
                    </p>
                @endif

                @if(isset($i['catatan']) && $i['catatan'])
                    <div class="mt-2 text-xs text-neutral-700 bg-[#E8E5DF]/50 p-2.5 rounded-lg border border-[#C9C5BE]/60 leading-relaxed">
                        {{ $i['catatan'] }}
                    </div>
                @endif
            </div>
        </div>
    @empty
        <p class="text-xs text-neutral-500 italic">Belum ada riwayat aktivitas.</p>
    @endforelse
</div>
