@props([
    'total' => 45,
    'dari' => 1,
    'sampai' => 10,
    'halamanSekarang' => 1,
    'totalHalaman' => 5,
])

<div class="flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#66625C]">
    <div>
        Menampilkan <span class="font-bold text-[#191919] tabular-nums">{{ $dari }}</span> s.d. <span class="font-bold text-[#191919] tabular-nums">{{ $sampai }}</span> dari <span class="font-bold text-[#191919] tabular-nums">{{ $total }}</span> data
    </div>

    <div class="flex items-center gap-1.5 select-none">
        <!-- Tombol Sebelumnya -->
        <button
            type="button"
            class="px-3 py-2 min-h-[40px] rounded-lg border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#E8E5DF] disabled:opacity-40 disabled:cursor-not-allowed transition-colors font-semibold flex items-center gap-1 cursor-pointer focus-visible:ring-2 focus-visible:ring-[#BB080B]"
            @disabled($halamanSekarang <= 1)
        >
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            <span>Sebelumnya</span>
        </button>

        <!-- Angka Halaman -->
        @for($i = 1; $i <= $totalHalaman; $i++)
            <button
                type="button"
                class="min-w-[40px] min-h-[40px] px-2 rounded-lg text-xs font-bold tabular-nums transition-colors cursor-pointer focus-visible:ring-2 focus-visible:ring-[#BB080B] {{ $i === $halamanSekarang ? 'bg-[#BB080B] text-white shadow-2xs' : 'bg-white border border-[#C9C5BE] text-[#191919] hover:bg-[#E8E5DF]' }}"
            >
                {{ $i }}
            </button>
        @endfor

        <!-- Tombol Berikutnya -->
        <button
            type="button"
            class="px-3 py-2 min-h-[40px] rounded-lg border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#E8E5DF] disabled:opacity-40 disabled:cursor-not-allowed transition-colors font-semibold flex items-center gap-1 cursor-pointer focus-visible:ring-2 focus-visible:ring-[#BB080B]"
            @disabled($halamanSekarang >= $totalHalaman)
        >
            <span>Berikutnya</span>
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        </button>
    </div>
</div>
