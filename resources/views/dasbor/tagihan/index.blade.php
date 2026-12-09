<x-layouts.app>
    <x-slot:title>Tagihan Fakultas - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Tagihan']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <x-judul-halaman
            judul="Manajemen Tagihan (Praktikum &amp; Skripsi)"
            deskripsi="Rekapitulasi pembayaran mahasiswa per angkatan &amp; program studi, pembuatan tagihan massal, serta pemantauan antrean verifikasi."
        >
            <x-slot:aksi>
                <div class="flex flex-wrap items-center gap-2.5">
                    @if(Route::has('dasbor.tagihan.ekspor'))
                        <div x-data="{ eksporTerbuka: false }" class="relative">
                            <button
                                type="button"
                                @click="eksporTerbuka = !eksporTerbuka"
                                class="min-h-[42px] inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-[#1E6B37] bg-[#EAF5ED] hover:bg-[#D9EFE0] text-[#1E6B37] text-xs font-bold transition-colors cursor-pointer"
                            >
                                <span>Unduh Excel (.xlsx)</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div
                                x-show="eksporTerbuka"
                                x-cloak
                                @click.outside="eksporTerbuka = false"
                                class="absolute right-0 mt-1.5 w-60 rounded-xl bg-white border border-[#C9C5BE] shadow-lg py-1.5 z-30 text-xs"
                            >
                                <a href="{{ route('dasbor.tagihan.ekspor', array_merge($filter, ['kategori' => 'keduanya'])) }}" class="block px-3.5 py-2 hover:bg-[#F0EDE8] font-semibold text-[#191919]">
                                    Keduanya (Praktikum &amp; Skripsi)
                                </a>
                                <a href="{{ route('dasbor.tagihan.ekspor', array_merge($filter, ['kategori' => 'praktikum'])) }}" class="block px-3.5 py-2 hover:bg-[#F0EDE8] text-[#191919]">
                                    Praktikum Saja
                                </a>
                                <a href="{{ route('dasbor.tagihan.ekspor', array_merge($filter, ['kategori' => 'skripsi'])) }}" class="block px-3.5 py-2 hover:bg-[#F0EDE8] text-[#191919]">
                                    Skripsi Saja
                                </a>
                            </div>
                        </div>
                    @endif

                    @if($bisaKelola)
                        <a
                            href="{{ route('dasbor.tagihan.create') }}"
                            class="min-h-[42px] inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-bold transition-colors shadow-xs"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Buat Tagihan Baru</span>
                        </a>
                    @endif
                </div>
            </x-slot:aksi>
        </x-judul-halaman>

        @if(session('status'))
            <div class="p-4 rounded-xl bg-[#EAF5ED] border border-[#B6DFCA] text-[#1E6B37] text-xs font-medium flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <!-- Navigasi Tab -->
        <div class="flex flex-wrap items-center gap-2 border-b border-[#C9C5BE] pb-3">
            <a
                href="{{ route('dasbor.tagihan.index', array_merge(request()->query(), ['tab' => 'ringkasan'])) }}"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-colors {{ $tab === 'ringkasan' ? 'bg-[#191919] text-white' : 'bg-white border border-[#C9C5BE] text-[#403E3B] hover:bg-[#F0EDE8]' }}"
            >
                Ringkasan Statistik
            </a>
            <a
                href="{{ route('dasbor.tagihan.index', array_merge(request()->query(), ['tab' => 'daftar'])) }}"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-colors {{ $tab === 'daftar' ? 'bg-[#191919] text-white' : 'bg-white border border-[#C9C5BE] text-[#403E3B] hover:bg-[#F0EDE8]' }}"
            >
                Daftar Tagihan ({{ $daftarTagihan->total() }})
            </a>
            @if(Route::has('dasbor.tagihan.verifikasi.index') && auth()->user()?->can('verifikasi-tagihan'))
                <a
                    href="{{ route('dasbor.tagihan.verifikasi.index') }}"
                    class="px-4 py-2 rounded-xl text-xs font-bold bg-white border border-[#C9C5BE] text-[#403E3B] hover:bg-[#F0EDE8] inline-flex items-center gap-2"
                >
                    <span>Antrean Verifikasi</span>
                    @if($statistik['antrean_count'] > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#BB080B] text-white tabular-nums">
                            {{ $statistik['antrean_count'] }}
                        </span>
                    @endif
                </a>
            @endif
        </div>

        <!-- 6 Kartu Statistik -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <x-kartu-statistik
                judul="Lunas"
                :nilai="number_format($statistik['lunas_count'], 0, ',', '.')"
                satuan="Mahasiswa ({{ $statistik['persentase_lunas'] }}%)"
            />
            <x-kartu-statistik
                judul="Belum Lunas"
                :nilai="number_format($statistik['belum_lunas_count'], 0, ',', '.')"
                satuan="Mahasiswa aktif"
            />
            <x-kartu-statistik
                judul="Tidak Bayar (Lewat Batas)"
                :nilai="number_format($statistik['tidak_bayar_count'], 0, ',', '.')"
                satuan="Mahasiswa ditutup"
            />
            <x-kartu-statistik
                judul="Antrean Verifikasi"
                :nilai="number_format($statistik['antrean_count'], 0, ',', '.')"
                satuan="Menunggu cek admin"
            />
            <x-kartu-statistik
                judul="Total Dana Masuk"
                :nilai="'Rp ' . number_format($statistik['dana_masuk'], 0, ',', '.')"
            />
            <div class="rounded-2xl border border-[#C9C5BE] bg-white p-5 shadow-xs flex flex-col justify-between">
                <div>
                    <p class="text-xs font-semibold text-[#66625C] uppercase tracking-wider">Total Dana Belum Dibayar</p>
                    <p class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#191919] tabular-nums tracking-tight">
                        Rp {{ number_format($statistik['dana_belum_dibayar'], 0, ',', '.') }}
                    </p>
                </div>
                <p class="mt-2 text-[11px] text-[#66625C]">
                    Aktif: <strong class="text-[#191919]">Rp {{ number_format($statistik['dana_belum_dibayar_aktif'], 0, ',', '.') }}</strong>
                    &bull; Tidak Bayar: <strong class="text-[#191919]">Rp {{ number_format($statistik['dana_tidak_bayar'], 0, ',', '.') }}</strong>
                </p>
            </div>
        </div>

        <!-- Filter Rekapitulasi -->
        <form method="GET" action="{{ route('dasbor.tagihan.index') }}" class="p-4 rounded-2xl bg-white border border-[#C9C5BE] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div>
                <label class="block text-[11px] font-bold text-[#66625C] mb-1">Kategori</label>
                <select name="kategori" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                    <option value="semua" @selected($filter['kategori'] === 'semua')>Semua Kategori</option>
                    <option value="praktikum" @selected($filter['kategori'] === 'praktikum')>Praktikum</option>
                    <option value="skripsi" @selected($filter['kategori'] === 'skripsi')>Skripsi</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-[#66625C] mb-1">Periode Akademik</label>
                <select name="periode_id" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                    <option value="semua">Semua Periode</option>
                    @foreach($daftarPeriode as $periode)
                        <option value="{{ $periode->id }}" @selected((string) $filter['periode_id'] === (string) $periode->id)>{{ $periode->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-[#66625C] mb-1">Program Studi</label>
                <select name="prodi_id" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                    <option value="semua">Semua Prodi</option>
                    @foreach($daftarProdi as $prodi)
                        <option value="{{ $prodi->id }}" @selected((string) $filter['prodi_id'] === (string) $prodi->id)>{{ $prodi->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-[#66625C] mb-1">Angkatan</label>
                <select name="angkatan" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                    <option value="semua">Semua Angkatan</option>
                    @foreach($daftarAngkatan as $angk)
                        <option value="{{ $angk }}" @selected((string) $filter['angkatan'] === (string) $angk)>{{ $angk }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-[#66625C] mb-1">Tagihan Spesifik</label>
                <select name="tagihan_id" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                    <option value="">Semua Tagihan</option>
                    @foreach($pilihanTagihan as $tOpt)
                        <option value="{{ $tOpt->id }}" @selected((string) $filter['tagihan_id'] === (string) $tOpt->id)>
                            [{{ $tOpt->kategori?->label() }}] {{ $tOpt->judul }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 min-h-[40px] px-4 py-1.5 rounded-xl bg-[#191919] text-white text-xs font-bold cursor-pointer">
                    Terapkan
                </button>
                <a href="{{ route('dasbor.tagihan.index', ['tab' => $tab]) }}" class="min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-semibold flex items-center">
                    Reset
                </a>
            </div>
        </form>

        @if($tab === 'ringkasan')
            <!-- Progres Pembayaran Per Prodi -->
            <div class="p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                <h2 class="text-sm font-bold text-[#191919]">Progres Pelunasan Per Program Studi</h2>
                @if(empty($statistik['progres_prodi']))
                    <p class="text-xs text-[#66625C]">Belum ada data tagihan mahasiswa sesuai filter yang dipilih.</p>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($statistik['progres_prodi'] as $row)
                            <div class="p-4 rounded-xl border border-[#C9C5BE] bg-[#FAF8F5] space-y-2">
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="font-bold text-[#191919]">{{ $row['nama_prodi'] }}</span>
                                    <span class="font-bold tabular-nums text-[#1E6B37]">
                                        {{ $row['lunas'] }}/{{ $row['total'] }} Lunas ({{ $row['persentase'] }}%)
                                    </span>
                                </div>
                                <div class="w-full h-2.5 rounded-full bg-[#E8E5DF] overflow-hidden">
                                    <div class="h-full bg-[#1E6B37] rounded-full" style="width: {{ min(100, $row['persentase']) }}%"></div>
                                </div>
                                <div class="flex flex-wrap items-center justify-between text-[11px] text-[#66625C]">
                                    <span>Masuk: <strong class="text-[#191919]">Rp {{ number_format($row['dana_masuk'], 0, ',', '.') }}</strong></span>
                                    <span>Belum: <strong class="text-[#191919]">Rp {{ number_format($row['dana_belum_dibayar'], 0, ',', '.') }}</strong></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Rekap Per Tagihan -->
            <div class="p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                <h2 class="text-sm font-bold text-[#191919]">Rekapitulasi Per Kegiatan Tagihan</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-[#C9C5BE] text-[11px] font-bold uppercase tracking-wider text-[#66625C]">
                                <th class="py-3 px-3">Judul Tagihan</th>
                                <th class="py-3 px-3">Kategori</th>
                                <th class="py-3 px-3 text-right">Lunas / Total</th>
                                <th class="py-3 px-3 text-right">Antrean</th>
                                <th class="py-3 px-3 text-right">Tidak Bayar</th>
                                <th class="py-3 px-3 text-right">Dana Masuk</th>
                                <th class="py-3 px-3 text-right">Belum Dibayar</th>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#C9C5BE]/60">
                            @forelse($statistik['rekap_tagihan'] as $rekap)
                                @php $t = $rekap['tagihan']; @endphp
                                <tr>
                                    <td class="py-3 px-3 font-semibold text-[#191919]">{{ $t->judul }}</td>
                                    <td class="py-3 px-3">
                                        <span class="px-2 py-0.5 rounded-full border text-[11px] font-semibold {{ $t->kategori->badgeClass() }}">
                                            {{ $t->kategori->label() }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 text-right tabular-nums">{{ $rekap['lunas'] }} / {{ $rekap['total'] }}</td>
                                    <td class="py-3 px-3 text-right tabular-nums">{{ $rekap['antrean'] }}</td>
                                    <td class="py-3 px-3 text-right tabular-nums">{{ $rekap['tidak_bayar'] }}</td>
                                    <td class="py-3 px-3 text-right font-bold tabular-nums text-[#1E6B37]">
                                        Rp {{ number_format($rekap['dana_masuk'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-3 text-right tabular-nums text-[#945B00]">
                                        Rp {{ number_format($rekap['dana_belum_dibayar'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        <a href="{{ route('dasbor.tagihan.show', $t) }}" class="text-[#BB080B] font-semibold hover:underline">
                                            Kelola / Detail
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-6 text-center text-[#66625C]">Belum ada data tagihan sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <!-- Tab Daftar Tagihan -->
            <div class="p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-[#C9C5BE] text-[11px] font-bold uppercase tracking-wider text-[#66625C]">
                                <th class="py-3 px-3">Judul Tagihan</th>
                                <th class="py-3 px-3">Kategori</th>
                                <th class="py-3 px-3">Periode</th>
                                <th class="py-3 px-3">Batas Bayar</th>
                                <th class="py-3 px-3 text-right">Lunas / Penerima</th>
                                <th class="py-3 px-3 text-right">Dana Masuk</th>
                                <th class="py-3 px-3">Status</th>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#C9C5BE]/60">
                            @forelse($daftarTagihan as $t)
                                <tr>
                                    <td class="py-3 px-3">
                                        <p class="font-bold text-[#191919]">{{ $t->judul }}</p>
                                        <p class="text-[11px] text-[#66625C]">
                                            {{ $t->tagihanProdi->map(fn ($tp) => $tp->prodi?->nama)->filter()->implode(', ') }}
                                        </p>
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="px-2 py-0.5 rounded-full border text-[11px] font-semibold {{ $t->kategori->badgeClass() }}">
                                            {{ $t->kategori->label() }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 text-[#403E3B]">{{ $t->periode?->nama ?? '-' }}</td>
                                    <td class="py-3 px-3 text-[#403E3B]">
                                        {{ $t->batas_bayar ? $t->batas_bayar->translatedFormat('d M Y') : 'Tanpa batas' }}
                                    </td>
                                    <td class="py-3 px-3 text-right tabular-nums">
                                        <span class="font-bold text-[#191919]">{{ $t->lunas_count }}</span> / {{ $t->total_penerima_count }}
                                        @if($t->antrean_count > 0)
                                            <span class="block text-[10px] text-[#1D4E89]">{{ $t->antrean_count }} antrean cek</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 text-right font-bold tabular-nums text-[#1E6B37]">
                                        Rp {{ number_format((int) ($t->total_dana_lunas ?? 0), 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="px-2 py-0.5 rounded-full border text-[11px] font-semibold {{ $t->status->badgeClass() }}">
                                            {{ $t->status->label() }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        <a href="{{ route('dasbor.tagihan.show', $t) }}" class="px-3 py-1.5 rounded-lg border border-[#C9C5BE] hover:bg-[#F0EDE8] font-semibold text-[#191919] inline-block">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-6 text-center text-[#66625C]">Belum ada tagihan yang diterbitkan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($daftarTagihan->hasPages())
                    <div class="pt-3">
                        {{ $daftarTagihan->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-layouts.app>
