<x-layouts.app>
    <x-slot:title>Pengumuman Fakultas - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Pengumuman']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <!-- Header Halaman -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-[#C9C5BE]">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#BB080B]">Informasi &amp; Edaran Resmi</span>
                <h1 class="text-xl sm:text-2xl font-black text-[#191919] tracking-tight mt-0.5">
                    Pusat Pengumuman Fakultas
                </h1>
                <p class="text-xs text-[#66625C] mt-1">
                    {{ $bisaKelola
                        ? 'Lihat pengumuman aktif atau buat dan jadwalkan pengumuman baru untuk dikirim ke notifikasi peran tertentu (Zona Waktu WITA).'
                        : 'Daftar pengumuman resmi fakultas yang aktif dan ditujukan untuk peran Anda.' }}
                </p>
            </div>

            @if($bisaKelola)
                <div class="flex flex-wrap items-center gap-2.5">
                    <a 
                        href="{{ route($routePrefix . '.create') }}" 
                        class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#9B0709] transition-all shadow-xs"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Buat Pengumuman</span>
                    </a>
                </div>
            @endif
        </div>

        @if(session('sukses'))
            <x-alert tipe="sukses" :pesan="session('sukses')" />
        @endif
        @if(session('bahaya'))
            <x-alert tipe="bahaya" :pesan="session('bahaya')" />
        @endif

        <!-- Dua Opsi Mode untuk Pengelola (Lihat Pengumuman vs Buat / Kelola Pengumuman) -->
        @if($bisaKelola)
            <div class="flex flex-wrap items-center justify-center gap-2 p-1.5 rounded-2xl bg-[#E8E5DF] border border-[#C9C5BE] max-w-md mx-auto text-xs font-semibold">
                <a
                    href="{{ route($routePrefix . '.index', ['tampilan' => 'lihat', 'cari' => request('cari')]) }}"
                    class="flex-1 text-center px-4 py-2 rounded-xl transition-all {{ $tampilan === 'lihat' ? 'bg-[#BB080B] text-white shadow-xs' : 'text-[#191919] hover:bg-white/60' }}"
                >
                    Lihat Pengumuman
                </a>
                <a
                    href="{{ route($routePrefix . '.index', ['tampilan' => 'kelola', 'cari' => request('cari'), 'status' => request('status')]) }}"
                    class="flex-1 text-center px-4 py-2 rounded-xl transition-all {{ $tampilan === 'kelola' ? 'bg-[#BB080B] text-white shadow-xs' : 'text-[#191919] hover:bg-white/60' }}"
                >
                    Buat &amp; Kelola Pengumuman
                </a>
            </div>
        @endif

        @if($tampilan === 'lihat')
            <!-- Filter Pencarian (Mode Lihat) -->
            <div class="bg-white rounded-2xl border border-[#C9C5BE] p-4 shadow-2xs">
                <form method="GET" action="{{ route($routePrefix . '.index') }}" class="flex flex-col sm:flex-row gap-3">
                    @if($bisaKelola)
                        <input type="hidden" name="tampilan" value="lihat">
                    @endif
                    <input 
                        type="text" 
                        name="cari" 
                        value="{{ request('cari') }}" 
                        placeholder="Cari judul atau isi pengumuman..." 
                        class="flex-1 min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                    <button type="submit" class="min-h-[44px] px-5 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#9B0709] transition-colors">
                        Cari
                    </button>
                </form>
            </div>

            <!-- Daftar Kartu Pengumuman untuk Peran Aktif -->
            @if($daftarLihat->isEmpty())
                <div class="bg-white rounded-2xl border border-[#C9C5BE] p-12 text-center space-y-2 shadow-xs">
                    <h3 class="text-sm font-bold text-[#191919]">Belum Ada Pengumuman Aktif</h3>
                    <p class="text-xs text-[#66625C]">Belum terdapat pengumuman aktif dalam rentang waktu WITA saat ini untuk peran Anda.</p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    @foreach($daftarLihat as $item)
                        <article class="bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-xs flex flex-col justify-between space-y-4 hover:border-[#BB080B]/60 transition-colors">
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-[#EAF5ED] text-[#1E6B37]">
                                        {{ $item->statusJadwalLabel() }}
                                    </span>
                                    <span class="text-[11px] font-mono text-[#66625C]">
                                        {{ $item->formatRentangWita() }}
                                    </span>
                                </div>

                                <h2 class="text-base font-bold text-[#191919] leading-snug">
                                    <a href="{{ route($routePrefix . '.show', $item) }}" class="hover:text-[#BB080B] transition-colors">
                                        {{ $item->judul }}
                                    </a>
                                </h2>

                                <p class="text-xs text-[#403E3B] leading-relaxed line-clamp-3">
                                    {{ $item->ringkasan }}
                                </p>

                                <div class="flex flex-wrap gap-1.5 pt-1">
                                    @foreach($item->targetPeranLabels() as $lbl)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-[#F0EDE8] text-[#191919] border border-[#C9C5BE]">
                                            {{ $lbl }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>

                            <div class="pt-4 border-t border-[#C9C5BE]/60 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <a 
                                        href="{{ route($routePrefix . '.show', $item) }}" 
                                        class="px-3 py-1.5 rounded-xl bg-[#191919] text-white text-xs font-semibold hover:bg-neutral-800 transition-colors"
                                    >
                                        Baca Pengumuman
                                    </a>
                                    @if($item->lampiran_path)
                                        <a 
                                            href="{{ route($routePrefix . '.lampiran', $item) }}" 
                                            class="px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] inline-flex items-center gap-1"
                                        >
                                            <svg class="w-3.5 h-3.5 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            <span>Lampiran</span>
                                        </a>
                                    @endif
                                </div>
                                <span class="text-[11px] text-[#66625C]">
                                    Oleh: {{ $item->penulis->nama ?? 'Pimpinan / Admin FRS' }}
                                </span>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if($daftarLihat->hasPages())
                    <div class="pt-2">
                        {{ $daftarLihat->links() }}
                    </div>
                @endif
            @endif
        @else
            <!-- Filter & Pencarian (Mode Kelola) -->
            <div class="bg-white rounded-2xl border border-[#C9C5BE] p-4 shadow-2xs">
                <form method="GET" action="{{ route($routePrefix . '.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <input type="hidden" name="tampilan" value="kelola">
                    <div class="sm:col-span-2">
                        <input 
                            type="text" 
                            name="cari" 
                            value="{{ request('cari') }}" 
                            placeholder="Cari judul atau isi pengumuman..." 
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                    </div>
                    <div>
                        <select 
                            name="status" 
                            onchange="this.form.submit()" 
                            class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                            <option value="">Semua Status</option>
                            <option value="tayang" {{ request('status') === 'tayang' ? 'selected' : '' }}>Diterbitkan (Tayang)</option>
                            <option value="draf" {{ request('status') === 'draf' ? 'selected' : '' }}>Draf Tersimpan</option>
                        </select>
                    </div>
                </form>
            </div>

            <!-- Tabel Kelola Pengumuman -->
            <div class="bg-white rounded-2xl border border-[#C9C5BE] shadow-xs overflow-hidden">
                @if($daftarKonten->isEmpty())
                    <div class="p-12 text-center space-y-3">
                        <h3 class="text-sm font-bold text-[#191919]">Belum Ada Pengumuman</h3>
                        <p class="text-xs text-[#66625C]">Klik tombol "Buat Pengumuman" untuk menyusun draf atau menerbitkan pengumuman pertama.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-[#C9C5BE] bg-[#F0EDE8]/60 text-[#66625C] font-semibold uppercase tracking-wider">
                                    <th class="py-3.5 px-4">Judul &amp; Target Peran</th>
                                    <th class="py-3.5 px-4">Rentang Waktu (WITA)</th>
                                    <th class="py-3.5 px-4">Lampiran</th>
                                    <th class="py-3.5 px-4">Status</th>
                                    <th class="py-3.5 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#C9C5BE]">
                                @foreach($daftarKonten as $item)
                                    @php
                                        $jadwalStatus = $item->statusJadwalLabel();
                                    @endphp
                                    <tr class="hover:bg-[#F0EDE8]/30 transition-colors">
                                        <td class="py-3.5 px-4 max-w-sm">
                                            <a href="{{ route($routePrefix . '.show', $item) }}" class="font-bold text-[#191919] text-sm hover:text-[#BB080B] line-clamp-1">
                                                {{ $item->judul }}
                                            </a>
                                            <div class="text-[11px] text-[#66625C] line-clamp-1 mt-0.5">
                                                {{ $item->ringkasan }}
                                            </div>
                                            <div class="flex flex-wrap gap-1 mt-1.5">
                                                @foreach($item->targetPeranLabels() as $lbl)
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-[#F0EDE8] text-[#191919] border border-[#C9C5BE]/80">
                                                        {{ $lbl }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4 text-[11px] text-[#403E3B] whitespace-nowrap">
                                            {{ $item->formatRentangWita() }}
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            @if($item->lampiran_path)
                                                <a 
                                                    href="{{ route($routePrefix . '.lampiran', $item) }}" 
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-[11px] font-semibold text-[#191919]"
                                                    title="{{ $item->lampiran_nama }}"
                                                >
                                                    <svg class="w-3.5 h-3.5 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                    <span>Unduh</span>
                                                </a>
                                            @else
                                                <span class="text-neutral-400">-</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            @if($jadwalStatus === 'Tayang Aktif')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#EAF5ED] text-[#1E6B37]">Tayang Aktif</span>
                                            @elseif($jadwalStatus === 'Terjadwal')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#EBF3FB] text-[#1B4D89]">Terjadwal</span>
                                            @elseif($jadwalStatus === 'Berakhir')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-neutral-200 text-neutral-700">Berakhir</span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#FEF7E8] text-[#945B00]">Draf Tersimpan</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                @if($item->status === 'draf')
                                                    <form method="POST" action="{{ route($routePrefix . '.terbitkan', $item) }}">
                                                        @csrf
                                                        <button 
                                                            type="submit" 
                                                            class="px-3 py-1.5 rounded-lg bg-[#1E6B37] text-white text-[11px] font-bold hover:bg-[#155229] transition-colors"
                                                        >
                                                            Terbitkan
                                                        </button>
                                                    </form>
                                                @endif
                                                <a 
                                                    href="{{ route($routePrefix . '.edit', $item) }}" 
                                                    class="px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-[11px] font-semibold text-[#191919]"
                                                >
                                                    Sunting
                                                </a>
                                                <form 
                                                    method="POST" 
                                                    action="{{ route($routePrefix . '.destroy', $item) }}" 
                                                    onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengumuman ini?')"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button 
                                                        type="submit" 
                                                        class="px-2.5 py-1.5 rounded-lg border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-[11px] font-semibold"
                                                    >
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if($daftarKonten->hasPages())
                        <div class="p-4 border-t border-[#C9C5BE]">
                            {{ $daftarKonten->links() }}
                        </div>
                    @endif
                @endif
            </div>
        @endif
    </div>
</x-layouts.app>
