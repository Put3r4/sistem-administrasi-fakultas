@php
    $user = auth()->user();
    $jumlahBelumDibaca = $user ? $user->unreadNotifications()->count() : 0;
    $notifikasiList = [];

    if ($user) {
        $notifikasiList = $user->notifications()->latest()->take(5)->get()->map(function ($n) {
            $created = $n->created_at->timezone('Asia/Makassar');
            return [
                'id' => $n->id,
                'judul' => $n->data['judul'] ?? 'Pemberitahuan Sistem',
                'pesan' => $n->data['pesan'] ?? '',
                'tautan' => $n->data['tautan'] ?? null,
                'waktu' => $created->format('d/m/Y · H.i') . ' WITA',
                'dibaca' => ! is_null($n->read_at),
                'tipe' => $n->data['tipe'] ?? 'info',
            ];
        })->values()->all();
    }
@endphp

<div 
    x-data="{
        buka: false,
        daftar: {{ json_encode($notifikasiList) }},
        jumlah: {{ $jumlahBelumDibaca }},
        token: '{{ csrf_token() }}',
        async tandaiDibaca(item) {
            if (!item.dibaca) {
                item.dibaca = true;
                if (this.jumlah > 0) this.jumlah--;
                try {
                    await fetch('{{ url('/notifikasi') }}/' + item.id + '/baca', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.token,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        }
                    });
                } catch (e) {}
            }
            if (item.tautan) {
                window.location.href = item.tautan;
            }
        },
        async tandaiSemuaDibaca() {
            this.daftar.forEach(n => n.dibaca = true);
            this.jumlah = 0;
            try {
                await fetch('{{ route('notifikasi.baca-semua') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.token,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    }
                });
            } catch (e) {}
        }
    }"
    @click.outside="buka = false"
    @keydown.escape.window="buka = false"
    class="relative inline-block text-left"
>
    <!-- Tombol Lonceng -->
    <button
        type="button"
        @click="buka = !buka"
        class="relative min-h-[44px] min-w-[44px] flex items-center justify-center p-2 rounded-xl text-neutral-600 hover:text-[#191919] hover:bg-[#E8E5DF] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
        aria-label="Pemberitahuan Sistem"
    >
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
        </svg>

        <!-- Lencana Jumlah Belum Dibaca -->
        <span
            x-show="jumlah > 0"
            x-text="jumlah"
            class="absolute top-1.5 right-1.5 flex items-center justify-center min-w-4 h-4 px-1 text-[10px] font-extrabold text-white bg-[#BB080B] rounded-full tabular-nums shadow-xs"
        ></span>
    </button>

    <!-- Dropdown Daftar Notifikasi -->
    <div
        x-show="buka"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-1"
        x-cloak
        class="absolute right-0 z-50 mt-2 w-80 sm:w-96 rounded-2xl bg-white border border-[#C9C5BE] shadow-xl overflow-hidden"
    >
        <div class="px-4 py-3 bg-[#E8E5DF] border-b border-[#C9C5BE] flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="text-sm font-semibold text-[#191919]">Notifikasi</span>
                <span x-show="jumlah > 0" class="text-xs bg-[#BB080B] text-white font-bold px-2 py-0.5 rounded-full tabular-nums" x-text="jumlah + ' baru'"></span>
            </div>
            <button
                type="button"
                @click="tandaiSemuaDibaca()"
                class="text-xs font-medium text-[#BB080B] hover:underline"
            >
                Tandai dibaca
            </button>
        </div>

        <div class="max-h-80 overflow-y-auto divide-y divide-[#C9C5BE]/50">
            <template x-for="item in daftar" :key="item.id">
                <div 
                    class="p-3.5 hover:bg-[#E8E5DF]/50 transition-colors cursor-pointer"
                    :class="!item.dibaca ? 'bg-[#FDE8E8]/20' : 'bg-white'"
                    @click="tandaiDibaca(item)"
                >
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-semibold text-[#191919]" x-text="item.judul"></p>
                        <span x-show="!item.dibaca" class="w-2 h-2 rounded-full bg-[#BB080B] shrink-0 mt-1"></span>
                    </div>
                    <p class="text-xs text-neutral-600 mt-1 leading-relaxed line-clamp-2" x-text="item.pesan"></p>
                    <p class="text-[11px] text-neutral-400 mt-1.5 tabular-nums" x-text="item.waktu"></p>
                </div>
            </template>

            <template x-if="daftar.length === 0">
                <div class="p-6 text-center text-xs text-neutral-500">
                    Tidak ada notifikasi baru saat ini.
                </div>
            </template>
        </div>

        <div class="p-2.5 bg-[#E8E5DF]/40 border-t border-[#C9C5BE] text-center">
            <a href="{{ route('notifikasi') }}" class="min-h-[44px] inline-flex items-center justify-center text-xs font-semibold text-[#191919] hover:text-[#BB080B] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] px-3 rounded-lg">
                Lihat Semua Pemberitahuan &rarr;
            </a>
        </div>
    </div>
</div>
