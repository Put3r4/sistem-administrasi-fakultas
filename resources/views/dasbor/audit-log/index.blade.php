<x-layouts.app>
    <x-slot:title>Pencatatan Audit Trail Log - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Audit Log']
        ]
    </x-slot:breadcrumbs>

    <div 
        class="space-y-6"
        x-data="{
            logTerpilih: null,
            bukaDetail(log) {
                this.logTerpilih = log;
                window.dispatchEvent(new CustomEvent('buka-modal-detail-audit'));
            }
        }"
    >
        <!-- Judul Halaman -->
        <x-judul-halaman 
            judul="Pencatatan Audit Trail Log Aktivitas" 
            deskripsi="Rekam jejak seluruh aktivitas otentikasi, keputusan verifikator, penetapan jabatan, dan perubahan data tanpa rekayasa."
        />

        <!-- Panel Filter & Pencarian Audit Log -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <form method="GET" action="{{ url()->current() }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5 text-xs">
                <!-- Filter Aksi -->
                <div>
                    <label class="block font-semibold text-[#191919] mb-1">Aktivitas / Aksi</label>
                    <select name="aksi" class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                        <option value="">Semua Aksi</option>
                        @foreach($daftarAksi as $a)
                            <option value="{{ $a }}" @selected(request('aksi') === $a)>{{ $a }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Pelaku -->
                <div>
                    <label class="block font-semibold text-[#191919] mb-1">Nama / ID Pelaku</label>
                    <input 
                        type="text" 
                        name="pelaku" 
                        value="{{ request('pelaku') }}" 
                        placeholder="Nama atau ID pengguna..." 
                        class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                </div>

                <!-- Tanggal Mulai -->
                <div>
                    <label class="block font-semibold text-[#191919] mb-1">Tanggal Mulai (dd/mm/yyyy)</label>
                    <input 
                        type="text" 
                        name="tanggal_mulai" 
                        value="{{ request('tanggal_mulai') }}" 
                        placeholder="Contoh: 01/11/2026" 
                        class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                </div>

                <!-- Tanggal Selesai -->
                <div>
                    <label class="block font-semibold text-[#191919] mb-1">Tanggal Selesai (dd/mm/yyyy)</label>
                    <input 
                        type="text" 
                        name="tanggal_selesai" 
                        value="{{ request('tanggal_selesai') }}" 
                        placeholder="Contoh: 30/11/2026" 
                        class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                </div>

                <!-- Tombol Aksi Filter -->
                <div class="flex items-end gap-2">
                    <button 
                        type="submit" 
                        class="px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs flex-1 text-center"
                    >
                        Filter Log
                    </button>
                    @if(request()->hasAny(['aksi', 'pelaku', 'tanggal_mulai', 'tanggal_selesai', 'q']))
                        <a 
                            href="{{ url()->current() }}" 
                            class="px-3 py-2 rounded-xl border border-[#C9C5BE] hover:bg-[#F0EDE8] text-xs font-semibold text-neutral-700 transition-colors"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Riwayat Audit Log -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Jejak Audit Trail (Total: {{ $logs->total() }})</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Catatan immutable tersimpan dengan hash IP demi keamanan dan transparansi.</p>
                </div>
                <form method="GET" action="{{ url()->current() }}" class="flex items-center gap-2 text-xs shrink-0">
                    @foreach(request()->except(['per_page', 'page']) as $paramKey => $paramVal)
                        @if(is_scalar($paramVal))
                            <input type="hidden" name="{{ $paramKey }}" value="{{ $paramVal }}">
                        @endif
                    @endforeach
                    <label class="text-neutral-600 font-semibold">Tampilkan:</label>
                    <select
                        name="per_page"
                        onchange="this.form.submit()"
                        class="px-2.5 py-1.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-semibold text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                        @foreach([10, 20, 50, 100] as $ukuran)
                            <option value="{{ $ukuran }}" @selected(($perPage ?? 10) === $ukuran)>{{ $ukuran }} baris</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Waktu (WITA)</th>
                        <th class="px-4 py-3 text-left">Pelaku</th>
                        <th class="px-4 py-3 text-left">Aksi</th>
                        <th class="px-4 py-3 text-left">Objek Rujukan</th>
                        <th class="px-4 py-3 text-left">Rincian Data</th>
                        <th class="px-4 py-3 text-right">Detail</th>
                    </tr>
                </x-slot:header>

                @forelse($logs as $log)
                    @php
                        $waktuWita = $log->created_at ? $log->created_at->timezone('Asia/Makassar')->format('d/m/Y · H:i:s') : '-';
                    @endphp
                    <tr class="hover:bg-[#F0EDE8]/40 transition-colors text-xs">
                        <td class="px-4 py-3.5 whitespace-nowrap font-mono tabular-nums text-neutral-600">
                            {{ $waktuWita }} WITA
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <p class="font-bold text-[#191919]">{{ $log->nama_pelaku }}</p>
                            @if($log->user_id)
                                <p class="text-[10px] text-neutral-400 font-mono">ID: {{ $log->user_id }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-neutral-100 text-neutral-800 border border-neutral-300">
                                {{ $log->aksi }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-neutral-700">
                            {{ $log->objek_tipe ? class_basename($log->objek_tipe) : '-' }} 
                            @if($log->objek_id)
                                <span class="font-mono text-neutral-500 font-bold">#{{ $log->objek_id }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 max-w-xs truncate font-mono text-[11px] text-neutral-500">
                            @if(!empty($log->data))
                                {{ json_encode($log->data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <button 
                                type="button" 
                                @click="bukaDetail({{ json_encode($log) }})"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-[11px] font-semibold text-[#191919] transition-colors"
                            >
                                <svg class="w-3.5 h-3.5 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <span>Lihat Data</span>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-xs text-neutral-500">
                            Tidak ditemukan rekaman jejak audit yang sesuai filter.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>

            <div class="pt-3 border-t border-[#C9C5BE]/60 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-neutral-500">
                <span>
                    Menampilkan <strong class="text-[#191919] tabular-nums">{{ $logs->firstItem() ?? 0 }}&ndash;{{ $logs->lastItem() ?? 0 }}</strong> dari <strong class="text-[#191919] tabular-nums">{{ $logs->total() }}</strong> catatan (Halaman <strong class="text-[#191919]">{{ $logs->currentPage() }}</strong> / {{ $logs->lastPage() }})
                </span>
                <div>
                    {{ $logs->links() }}
                </div>
            </div>
        </div>

        <!-- MODAL DETAIL AUDIT LOG -->
        <x-modal nama="detail-audit" judul="Rincian Rekaman Audit Log" ukuran="lg">
            <div class="space-y-4 text-xs" x-show="logTerpilih">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 p-4 rounded-2xl bg-[#F0EDE8]/50 border border-[#C9C5BE]">
                    <div>
                        <span class="block text-[10px] font-bold text-neutral-500 uppercase tracking-wider">Aktivitas / Aksi:</span>
                        <p class="font-bold text-sm text-[#191919] mt-0.5" x-text="logTerpilih ? logTerpilih.aksi : ''"></p>
                    </div>
                    <div>
                        <span class="block text-[10px] font-bold text-neutral-500 uppercase tracking-wider">Pelaku Tindakan:</span>
                        <p class="font-semibold text-xs text-[#191919] mt-0.5" x-text="logTerpilih ? (logTerpilih.nama_pelaku + (logTerpilih.user_id ? ' (ID: ' + logTerpilih.user_id + ')' : '')) : ''"></p>
                    </div>
                    <div>
                        <span class="block text-[10px] font-bold text-neutral-500 uppercase tracking-wider">Objek yang Terpengaruh:</span>
                        <p class="font-mono text-xs text-[#191919] mt-0.5" x-text="logTerpilih ? ((logTerpilih.objek_tipe || '-') + (logTerpilih.objek_id ? ' #' + logTerpilih.objek_id : '')) : '-'"></p>
                    </div>
                    <div>
                        <span class="block text-[10px] font-bold text-neutral-500 uppercase tracking-wider">Hash Jejak IP:</span>
                        <p class="font-mono text-[11px] text-neutral-600 truncate mt-0.5" x-text="logTerpilih ? (logTerpilih.ip_hash || 'Lokal/Sistem') : '-'"></p>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <span class="block font-bold text-xs text-[#191919]">Data JSON Terstruktur (Tersanitasi Aman):</span>
                    <pre class="p-4 rounded-2xl bg-neutral-900 text-neutral-100 font-mono text-[11px] overflow-x-auto max-h-72 leading-relaxed whitespace-pre-wrap" x-text="logTerpilih ? JSON.stringify(logTerpilih.data, null, 2) : '{}'"></pre>
                </div>

                <div class="pt-2 flex items-center justify-end border-t border-[#C9C5BE]">
                    <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-detail-audit'))">
                        Tutup
                    </x-tombol>
                </div>
            </div>
        </x-modal>
    </div>
</x-layouts.app>
