<x-layouts.app>
    <x-slot:title>Verifikasi Akun Pengguna Baru - Super Admin FRS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Verifikasi Akun']
        ]
    </x-slot:breadcrumbs>

    <div 
        x-data="{
            modalSetujui: false,
            modalTolak: false,
            akunTerpilihId: null,
            akunTerpilihNama: '',
            alasanPenolakan: '',
            bukaModalSetujui(id, nama) {
                this.akunTerpilihId = id;
                this.akunTerpilihNama = nama;
                this.modalSetujui = true;
            },
            bukaModalTolak(id, nama) {
                this.akunTerpilihId = id;
                this.akunTerpilihNama = nama;
                this.alasanPenolakan = '';
                this.modalTolak = true;
            },
            modalSetujuiMassal: false,
            terpilih: [],
            idsMassal: @js($idsMassal),
            semuaTerpilih() {
                return this.idsMassal.length > 0 && this.idsMassal.every((id) => this.terpilih.includes(id));
            },
            aturSemua(centang) {
                this.terpilih = centang ? [...this.idsMassal] : [];
            },
            bukaModalSetujuiMassal() {
                if (this.terpilih.length === 0) {
                    return;
                }
                this.modalSetujuiMassal = true;
            }
        }"
        class="space-y-6"
    >
        <x-judul-halaman 
            judul="Verifikasi Akun Pengguna Baru" 
            deskripsi="Pemeriksaan berkas identitas resmi KTM Mahasiswa, SK Dosen, dan aktivasi akun sivitas akademika."
        />

        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5EA] border border-[#A3D9A5] text-xs text-[#1E6B37] font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1">
                <div class="font-bold">Peringatan:</div>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Filter & Pencarian -->
        <div class="p-5 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4 text-xs">
            <div class="flex flex-wrap items-center gap-2">
                <a 
                    href="{{ route('dasbor.super-admin.verifikasi-akun') }}" 
                    class="min-h-[40px] inline-flex items-center px-3.5 py-2 rounded-xl font-bold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] {{ empty($peranFilter) ? 'bg-[#BB080B] text-white shadow-xs' : 'bg-[#E8E5DF] text-neutral-700 hover:bg-[#C9C5BE]' }}"
                >
                    Semua Antrean
                </a>
                <a 
                    href="{{ route('dasbor.super-admin.verifikasi-akun', ['peran' => 'mahasiswa', 'q' => $search]) }}" 
                    class="min-h-[40px] inline-flex items-center px-3.5 py-2 rounded-xl font-bold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] {{ $peranFilter === 'mahasiswa' ? 'bg-[#BB080B] text-white shadow-xs' : 'bg-[#E8E5DF] text-neutral-700 hover:bg-[#C9C5BE]' }}"
                >
                    Mahasiswa
                </a>
                <a 
                    href="{{ route('dasbor.super-admin.verifikasi-akun', ['peran' => 'dosen', 'q' => $search]) }}" 
                    class="min-h-[40px] inline-flex items-center px-3.5 py-2 rounded-xl font-bold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] {{ $peranFilter === 'dosen' ? 'bg-[#BB080B] text-white shadow-xs' : 'bg-[#E8E5DF] text-neutral-700 hover:bg-[#C9C5BE]' }}"
                >
                    Dosen
                </a>
                <a 
                    href="{{ route('dasbor.super-admin.verifikasi-akun', ['peran' => 'admin_fakultas', 'q' => $search]) }}" 
                    class="min-h-[40px] inline-flex items-center px-3.5 py-2 rounded-xl font-bold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] {{ $peranFilter === 'admin_fakultas' ? 'bg-[#BB080B] text-white shadow-xs' : 'bg-[#E8E5DF] text-neutral-700 hover:bg-[#C9C5BE]' }}"
                >
                    Admin Fakultas
                </a>
                <a 
                    href="{{ route('dasbor.super-admin.verifikasi-akun', ['peran' => 'dekan', 'q' => $search]) }}" 
                    class="min-h-[40px] inline-flex items-center px-3.5 py-2 rounded-xl font-bold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] {{ $peranFilter === 'dekan' ? 'bg-[#BB080B] text-white shadow-xs' : 'bg-[#E8E5DF] text-neutral-700 hover:bg-[#C9C5BE]' }}"
                >
                    Dekan
                </a>
                <a 
                    href="{{ route('dasbor.super-admin.verifikasi-akun', ['peran' => 'wakil_dekan', 'q' => $search]) }}" 
                    class="min-h-[40px] inline-flex items-center px-3.5 py-2 rounded-xl font-bold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] {{ $peranFilter === 'wakil_dekan' ? 'bg-[#BB080B] text-white shadow-xs' : 'bg-[#E8E5DF] text-neutral-700 hover:bg-[#C9C5BE]' }}"
                >
                    Wakil Dekan
                </a>
            </div>

            <form action="{{ route('dasbor.super-admin.verifikasi-akun') }}" method="GET" class="flex items-center gap-2">
                @if($peranFilter)
                    <input type="hidden" name="peran" value="{{ $peranFilter }}">
                @endif
                <div class="relative w-full sm:w-64">
                    <input 
                        type="text" 
                        name="q" 
                        value="{{ $search }}" 
                        placeholder="Cari nama, surel, NIM/NIDN..." 
                        class="w-full min-h-[40px] pl-8 pr-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                    <svg class="w-4 h-4 text-neutral-400 absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-[#191919] hover:bg-neutral-800 text-white font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-600">Cari</button>
            </form>
        </div>

        <!-- Tabel Antrean Verifikasi -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col gap-3 pb-3 border-b border-[#C9C5BE] sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-1">
                    <h3 class="font-bold text-base text-[#191919]">Daftar Pendaftar Menunggu Verifikasi</h3>
                    <p class="text-xs text-neutral-600">Persetujuan massal hanya untuk Mahasiswa dan Dosen pada halaman ini. Admin Fakultas, Dekan, dan Wakil Dekan tetap disetujui satu per satu.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">
                        {{ $daftarAkun->total() }} Pendaftar Menunggu
                    </span>
                    <button
                        type="button"
                        @click="bukaModalSetujuiMassal()"
                        :disabled="terpilih.length === 0"
                        class="min-h-[40px] px-4 py-2 rounded-xl bg-[#1E6B37] hover:bg-[#16522A] disabled:opacity-50 disabled:cursor-not-allowed text-white font-semibold text-xs shadow-2xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                    >
                        Setujui Terpilih (<span x-text="terpilih.length"></span>)
                    </button>
                </div>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left font-bold text-neutral-600">
                            <input
                                type="checkbox"
                                aria-label="Pilih semua akun Mahasiswa dan Dosen pada halaman ini"
                                :checked="semuaTerpilih()"
                                :disabled="idsMassal.length === 0"
                                @change="aturSemua($event.target.checked)"
                                class="rounded border-[#C9C5BE] text-[#1E6B37] focus:ring-[#1E6B37] disabled:opacity-40"
                            >
                        </th>
                        <th class="px-4 py-3 text-left font-bold text-neutral-600">Peran</th>
                        <th class="px-4 py-3 text-left font-bold text-neutral-600">Nama Pendaftar</th>
                        <th class="px-4 py-3 text-left font-bold text-neutral-600">Nomor Induk</th>
                        <th class="px-4 py-3 text-left font-bold text-neutral-600">Homebase / Prodi</th>
                        <th class="px-4 py-3 text-left font-bold text-neutral-600">Tanggal Pengajuan</th>
                        <th class="px-4 py-3 text-right font-bold text-neutral-600">Aksi</th>
                    </tr>
                </x-slot:header>

                @forelse($daftarAkun as $akun)
                    @php
                        $nomorInduk = '-';
                        $prodiTeks = '-';
                        if ($akun->profilMahasiswa) {
                            $nomorInduk = $akun->profilMahasiswa->nim;
                            $prodiTeks = $akun->profilMahasiswa->prodi?->nama ?? '-';
                        } elseif ($akun->profilDosen) {
                            $nomorInduk = $akun->profilDosen->nidn;
                            $prodiTeks = $akun->profilDosen->prodi?->nama ?? '-';
                        } elseif ($akun->profilPejabat) {
                            $nomorInduk = $akun->profilPejabat->nip_nidn;
                            $prodiTeks = $akun->profilPejabat->jabatan_struktural;
                        }

                        $peranBadge = $akun->perans->first()?->kode ?? 'mahasiswa';
                        $peranLabel = $akun->perans->first()?->nama ?? 'Mahasiswa';
                    @endphp
                    <tr class="hover:bg-[#F0EDE8]/40 transition-colors">
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            @if($akun->bolehDisetujuiMassal())
                                <input
                                    type="checkbox"
                                    data-pilih-massal="{{ $akun->id }}"
                                    :value="{{ (int) $akun->id }}"
                                    x-model.number="terpilih"
                                    aria-label="Pilih {{ $akun->nama }} untuk persetujuan massal"
                                    class="rounded border-[#C9C5BE] text-[#1E6B37] focus:ring-[#1E6B37]"
                                >
                            @else
                                <span class="text-neutral-300" title="Persetujuan massal hanya untuk Mahasiswa dan Dosen">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold {{ $peranBadge === 'dosen' ? 'bg-[#1B4D89]/10 text-[#1B4D89] border border-[#1B4D89]/25' : ($peranBadge === 'mahasiswa' ? 'bg-[#1E6B37]/10 text-[#1E6B37] border border-[#1E6B37]/25' : 'bg-[#945B00]/10 text-[#945B00] border border-[#945B00]/25') }}">
                                {{ $peranLabel }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="font-bold text-[#191919]">{{ $akun->nama }}</div>
                            <div class="text-[11px] text-neutral-500 font-medium">{{ $akun->email ?: ($akun->profilMahasiswa ? 'NIM ' . $akun->profilMahasiswa->nim : '-') }}</div>
                        </td>
                        <td class="px-4 py-3.5 font-mono text-xs font-semibold text-[#191919]">
                            {{ $nomorInduk }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-700">
                            {{ $prodiTeks }}
                        </td>
                        <td class="px-4 py-3.5 font-mono text-xs text-neutral-500">
                            {{ $akun->created_at->format('d/m/Y · H.i') }} WITA
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a 
                                    href="{{ route('dasbor.super-admin.verifikasi-detail', $akun->id) }}" 
                                    class="min-h-[38px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#C9C5BE] hover:bg-[#F0EDE8] text-neutral-700 font-semibold text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    Detail & Berkas
                                </a>

                                <button 
                                    type="button" 
                                    @click="bukaModalSetujui({{ $akun->id }}, '{{ addslashes($akun->nama) }}')" 
                                    class="min-h-[38px] px-3.5 py-1.5 rounded-xl bg-[#1E6B37] hover:bg-[#16522A] text-white font-semibold text-xs shadow-2xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                                >
                                    Setujui
                                </button>

                                <button 
                                    type="button" 
                                    @click="bukaModalTolak({{ $akun->id }}, '{{ addslashes($akun->nama) }}')" 
                                    class="min-h-[38px] px-3.5 py-1.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white font-semibold text-xs shadow-2xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    Tolak
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-xs text-neutral-500">
                            Tidak ada antrean pendaftaran akun yang menunggu verifikasi.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>

            <div class="pt-2">
                {{ $daftarAkun->links() }}
            </div>
        </div>

        <!-- Modal Konfirmasi Penolakan dengan Alasan Wajib -->
        <div 
            x-show="modalTolak" 
            x-transition:enter="transition ease-out duration-200" 
            x-transition:enter-start="opacity-0" 
            x-transition:enter-end="opacity-100" 
            x-transition:leave="transition ease-in duration-150" 
            x-transition:leave-start="opacity-100" 
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs" 
            style="display: none;"
        >
            <div 
                @click.away="modalTolak = false" 
                class="w-full max-w-lg bg-white rounded-3xl border border-[#C9C5BE] shadow-xl p-6 space-y-4 text-xs"
            >
                <div class="flex items-center justify-between border-b border-[#C9C5BE] pb-3">
                    <h3 class="font-extrabold text-sm text-[#BB080B] flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>Tolak Pendaftaran Akun</span>
                    </h3>
                    <button type="button" @click="modalTolak = false" class="text-neutral-400 hover:text-neutral-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <p class="text-neutral-600 leading-relaxed">
                    Anda akan menolak pendaftaran akun atas nama <span class="font-bold text-[#191919]" x-text="akunTerpilihNama"></span>. Alasan penolakan wajib dicatat dan akan ditampilkan kepada pendaftar di halaman status akun.
                </p>

                <form :action="'{{ url('/dasbor/super-admin/verifikasi-akun') }}/' + akunTerpilihId + '/tolak'" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block font-bold text-[#191919] mb-1">
                            Alasan Penolakan <span class="text-[#BB080B]">* Wajib (Min. 5 Karakter)</span>
                        </label>
                        <textarea 
                            name="alasan_penolakan" 
                            x-model="alasanPenolakan" 
                            required 
                            minlength="5"
                            maxlength="500"
                            rows="3" 
                            placeholder="Contoh: Berkas foto KTM buram dan nomor NIM tidak sesuai identitas resmi."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        ></textarea>
                        <div class="mt-1 flex items-center justify-between text-[11px]">
                            <span
                                :class="alasanPenolakan.trim().length > 0 && alasanPenolakan.trim().length < 5 ? 'text-[#BB080B] font-semibold' : (alasanPenolakan.trim().length >= 5 ? 'text-[#1E6B37] font-semibold' : 'text-neutral-500')"
                                x-text="alasanPenolakan.trim().length < 5 ? 'Minimal 5 karakter (tidak termasuk spasi).' : 'Alasan penolakan memenuhi panjang minimal.'"
                            ></span>
                            <span class="font-mono tabular-nums text-neutral-500" x-text="alasanPenolakan.trim().length + '/500 karakter'"></span>
                        </div>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <button 
                            type="button" 
                            @click="modalTolak = false" 
                            class="px-4 py-2 rounded-xl border border-[#C9C5BE] text-neutral-700 hover:bg-[#E8E5DF] font-medium"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            :disabled="alasanPenolakan.trim().length < 5"
                            class="px-5 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold transition-all shadow-xs"
                        >
                            Konfirmasi Tolak Pendaftaran
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Persetujuan Massal -->
        <div x-show="modalSetujuiMassal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-2xs">
            <div @click.away="modalSetujuiMassal = false" class="w-full max-w-md bg-white rounded-3xl border border-[#C9C5BE] shadow-xl p-6 space-y-4 text-xs">
                <h3 class="font-extrabold text-sm text-[#191919]">Konfirmasi Persetujuan Massal</h3>
                <p class="text-neutral-600 leading-relaxed">
                    Apakah Anda yakin ingin menyetujui dan mengaktifkan <span class="font-bold text-[#191919]" x-text="terpilih.length"></span> akun Mahasiswa dan Dosen yang dipilih? Akun peran lain tidak ikut diproses.
                </p>
                <form action="{{ route('dasbor.super-admin.verifikasi-setujui-massal') }}" method="POST" class="space-y-4">
                    @csrf
                    <template x-for="id in terpilih" :key="id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="modalSetujuiMassal = false" class="min-h-[40px] px-4 py-1.5 rounded-xl border border-[#C9C5BE] text-neutral-700 font-semibold hover:bg-[#F0EDE8] transition-colors">
                            Tidak
                        </button>
                        <button type="submit" class="min-h-[40px] px-5 py-1.5 rounded-xl bg-[#1E6B37] hover:bg-[#16522A] text-white font-bold transition-colors">
                            Ya, Setujui Terpilih
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Persetujuan Akun (Ya / Tidak) -->
        <div x-show="modalSetujui" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-2xs">
            <div @click.away="modalSetujui = false" class="w-full max-w-md bg-white rounded-3xl border border-[#C9C5BE] shadow-xl p-6 space-y-4 text-xs">
                <h3 class="font-extrabold text-sm text-[#191919]">Konfirmasi Persetujuan Akun</h3>
                <p class="text-neutral-600 leading-relaxed">
                    Apakah Anda yakin ingin menyetujui dan langsung mengaktifkan akun atas nama <span class="font-bold text-[#191919]" x-text="akunTerpilihNama"></span>?
                </p>
                <form :action="'{{ url('/dasbor/super-admin/verifikasi-akun') }}/' + akunTerpilihId + '/setujui'" method="POST" class="flex items-center justify-end gap-2 pt-2">
                    @csrf
                    <button type="button" @click="modalSetujui = false" class="min-h-[40px] px-4 py-1.5 rounded-xl border border-[#C9C5BE] text-neutral-700 font-semibold hover:bg-[#F0EDE8] transition-colors">
                        Tidak
                    </button>
                    <button type="submit" class="min-h-[40px] px-5 py-1.5 rounded-xl bg-[#1E6B37] hover:bg-[#16522A] text-white font-bold transition-colors">
                        Ya
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
