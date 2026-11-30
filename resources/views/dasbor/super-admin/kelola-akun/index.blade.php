<x-layouts.app>
    <x-slot:title>Kelola Akun Pengguna - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Super Admin', 'url' => route('dasbor.super-admin')],
            ['label' => 'Kelola Akun']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <!-- Banner Header -->
        <div class="p-6 sm:p-8 rounded-3xl bg-[#191919] text-white shadow-md relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1.5 bg-[#BB080B]"></div>
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
                <div class="space-y-2 max-w-2xl">
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Kelola Akun Civitas Akademika
                    </h1>
                    <p class="text-xs sm:text-sm text-neutral-300 leading-relaxed">
                        Pantau status keaktifan akun, masa berlaku (kedaluwarsa 4 tahun), reset autentikasi dua langkah, serta pengarsipan data pengguna di lingkungan FRS UTS.
                    </p>
                </div>
            </div>
        </div>

        <!-- Alert Status / Notifikasi -->
        @if (session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5ED] border border-[#B6DFCA] text-xs text-[#1E6B37] font-medium flex items-center gap-2.5">
                <svg class="w-4 h-4 text-[#1E6B37] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] space-y-1 text-xs text-[#BB080B]">
                <span class="font-bold block">Terjadi Kesalahan:</span>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Panel Filter & Pencarian -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <form method="GET" action="{{ route('dasbor.super-admin.kelola-akun') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5 text-xs">
                <!-- Filter Peran -->
                <div>
                    <label class="block font-semibold text-[#191919] mb-1">Peran Pengguna</label>
                    <select name="peran" class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                        <option value="">Semua Peran</option>
                        @foreach($daftarPeran as $peran)
                            <option value="{{ $peran->kode }}" @selected(request('peran') === $peran->kode)>{{ $peran->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Status Akun -->
                <div>
                    <label class="block font-semibold text-[#191919] mb-1">Status Akun</label>
                    <select name="status" class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                        <option value="">Semua Status</option>
                        <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                        <option value="menunggu" @selected(request('status') === 'menunggu')>Menunggu Verifikasi</option>
                        <option value="ditolak" @selected(request('status') === 'ditolak')>Ditolak</option>
                        <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                    </select>
                </div>

                <!-- Filter Program Studi -->
                <div>
                    <label class="block font-semibold text-[#191919] mb-1">Program Studi</label>
                    <select name="prodi_id" class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                        <option value="">Semua Prodi</option>
                        @foreach($daftarProdi as $prodi)
                            <option value="{{ $prodi->id }}" @selected((string)request('prodi_id') === (string)$prodi->id)>{{ $prodi->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Kata Kunci Pencarian -->
                <div>
                    <label class="block font-semibold text-[#191919] mb-1">Cari Akun</label>
                    <input 
                        type="text" 
                        name="q" 
                        value="{{ request('q') }}" 
                        placeholder="Nama, email, NIM, NIDN..." 
                        class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                </div>

                <!-- Tombol Terapkan & Reset -->
                <div class="flex items-end gap-2">
                    <button 
                        type="submit" 
                        class="px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs flex-1 text-center"
                    >
                        Terapkan
                    </button>
                    @if(request()->hasAny(['peran', 'status', 'prodi_id', 'q']))
                        <a 
                            href="{{ route('dasbor.super-admin.kelola-akun') }}" 
                            class="px-3 py-2 rounded-xl border border-[#C9C5BE] hover:bg-[#F0EDE8] text-xs font-semibold text-neutral-700 transition-colors"
                            title="Reset Filter"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Daftar Akun Pengguna -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Daftar Akun Pengguna (Total: {{ $semuaAkun->total() }})</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Seluruh akun yang terdaftar pada pangkalan data Fakultas Rekayasa Sistem UTS.</p>
                </div>
                <form method="GET" action="{{ route('dasbor.super-admin.kelola-akun') }}" class="flex items-center gap-2 text-xs shrink-0">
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
                        @foreach([10, 15, 25, 50] as $ukuran)
                            <option value="{{ $ukuran }}" @selected(($perPage ?? 10) === $ukuran)>{{ $ukuran }} baris</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Pengguna</th>
                        <th class="px-4 py-3 text-left">Peran</th>
                        <th class="px-4 py-3 text-left">Identitas / Prodi</th>
                        <th class="px-4 py-3 text-left">Status Akun</th>
                        <th class="px-4 py-3 text-left">Masa Berlaku</th>
                        <th class="px-4 py-3 text-left">Dua Langkah</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:header>

                @forelse($semuaAkun as $akun)
                    @php
                        $peranUtama = $akun->perans->first();
                        $statusStr = is_string($akun->status_akun) ? $akun->status_akun : $akun->status_akun?->value;
                        $duaLangkahAktif = $akun->hasEnabledTwoFactorAuthentication();
                        $isSuperAdmin = $akun->punyaPeranDiDb(\App\Enums\PeranKode::SuperAdmin);

                        // Identitas
                        $identitas = '-';
                        $prodiNama = '-';
                        if ($akun->profilMahasiswa) {
                            $identitas = $akun->profilMahasiswa->nim;
                            $prodiNama = $akun->profilMahasiswa->prodi?->nama ?? '-';
                        } elseif ($akun->profilDosen) {
                            $identitas = $akun->profilDosen->nidn;
                            $prodiNama = $akun->profilDosen->prodi?->nama ?? '-';
                        } elseif ($akun->profilPejabat) {
                            $identitas = $akun->profilPejabat->nip_nidn;
                            $prodiNama = $akun->profilPejabat->jabatan_struktural;
                        }

                        // Pemeriksaan masa kedaluwarsa (< 60 hari)
                        $sisaHari = null;
                        $segeraKedaluwarsa = false;
                        if ($akun->berlaku_hingga && ! $isSuperAdmin) {
                            $sisaHari = (int) now()->diffInDays($akun->berlaku_hingga, false);
                            if ($sisaHari >= 0 && $sisaHari <= 60 && $statusStr === 'aktif') {
                                $segeraKedaluwarsa = true;
                            }
                        }
                    @endphp
                    <tr class="hover:bg-[#F0EDE8]/40 transition-colors">
                        <!-- Nama & Email -->
                        <td class="px-4 py-3.5">
                            <p class="font-bold text-xs text-[#191919]">{{ $akun->nama }}</p>
                            <p class="text-[11px] text-neutral-500 font-mono">{{ $akun->email }}</p>
                            @if($akun->dianonimkan_pada)
                                <span class="inline-block mt-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-neutral-200 text-neutral-700">Dianonimkan</span>
                            @endif
                        </td>

                        <!-- Peran -->
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <div class="flex flex-wrap gap-1 max-w-[220px]">
                                @foreach($akun->perans as $p)
                                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-neutral-100 text-neutral-800 border border-neutral-300">
                                        {{ $p->nama }}
                                    </span>
                                @endforeach
                                @if($akun->profilDosen?->is_pembimbing_akademik)
                                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                        Dosen PA
                                    </span>
                                @endif
                                @foreach($akun->jabatanAktif as $jabAktif)
                                    @php
                                        $jKode = $jabAktif->jenis instanceof \App\Enums\JenisJabatan ? $jabAktif->jenis->label() : $jabAktif->jenis;
                                    @endphp
                                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-semibold bg-[#FDE8E8] text-[#BB080B] border border-[#F8B4B4]">
                                        {{ $jKode }} {{ $jabAktif->prodi?->kode ?? '' }}
                                    </span>
                                @endforeach
                            </div>
                        </td>

                        <!-- Identitas & Prodi -->
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <p class="font-mono text-xs font-bold text-[#191919]">{{ $identitas }}</p>
                            <p class="text-[11px] text-neutral-500">{{ $prodiNama }}</p>
                        </td>

                        <!-- Status Akun -->
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            @if($statusStr === 'aktif')
                                <x-badge varian="sukses" teks="Aktif" />
                            @elseif($statusStr === 'menunggu')
                                <x-badge varian="peringatan" teks="Menunggu Verifikasi" />
                            @elseif($statusStr === 'ditolak')
                                <x-badge varian="bahaya" teks="Ditolak" />
                            @else
                                <x-badge varian="netral" teks="Nonaktif" />
                            @endif
                        </td>

                        <!-- Masa Berlaku -->
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            @if($isSuperAdmin || ! $akun->berlaku_hingga)
                                <span class="text-xs text-neutral-500 italic">Tanpa Batas</span>
                            @else
                                <p class="text-xs font-mono text-[#191919] tabular-nums">
                                    {{ $akun->berlaku_hingga->format('d/m/Y') }}
                                </p>
                                @if($akun->apakahKedaluwarsa())
                                    <span class="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded text-[10px] font-bold bg-[#FDE8E8] text-[#BB080B] border border-[#F8B4B4]">
                                        Telah Kedaluwarsa
                                    </span>
                                @elseif($segeraKedaluwarsa)
                                    <span class="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded text-[10px] font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">
                                        Kedaluwarsa dalam {{ $sisaHari }} hari
                                    </span>
                                @endif
                            @endif
                        </td>

                        <!-- Status 2FA -->
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            @if($duaLangkahAktif)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#1E6B37]"></span>
                                    <span>Aktif</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-neutral-100 text-neutral-500 border border-neutral-200">
                                    <span>Nonaktif</span>
                                </span>
                            @endif
                        </td>

                        <!-- Tombol Aksi -->
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <a 
                                href="{{ route('dasbor.super-admin.kelola-akun.detail', $akun->id) }}" 
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors shadow-2xs"
                            >
                                <svg class="w-3.5 h-3.5 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <span>Detail</span>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-xs text-neutral-500">
                            Tidak ditemukan akun yang sesuai dengan kriteria filter pencarian.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>

            <!-- Paginasi -->
            <div class="pt-3 border-t border-[#C9C5BE]/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-neutral-600">
                <div>
                    Menampilkan <span class="font-bold text-[#191919]">{{ $semuaAkun->firstItem() ?? 0 }}&ndash;{{ $semuaAkun->lastItem() ?? 0 }}</span> dari <span class="font-bold text-[#191919]">{{ $semuaAkun->total() }}</span> akun (Halaman <span class="font-bold text-[#191919]">{{ $semuaAkun->currentPage() }}</span> dari <span class="font-bold text-[#191919]">{{ $semuaAkun->lastPage() }}</span>)
                </div>
                <div>
                    {{ $semuaAkun->links() }}
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
