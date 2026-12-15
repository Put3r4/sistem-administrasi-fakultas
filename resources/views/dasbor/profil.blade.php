<x-layouts.app>
    <x-slot:title>Profil Pengguna - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Profil Pengguna']
        ]
    </x-slot:breadcrumbs>

    @php
        $user = $user ?? Auth::user();
        $peranAktif = \App\Support\MenuHelper::peranAktif();
        $peranUtama = $user?->perans->first()?->nama ?? 'Pengguna Sivitas';
        $inisial = collect(explode(' ', $user?->nama ?? 'FRS'))->map(fn($w) => mb_substr($w, 0, 1))->take(2)->implode('');

        $nomorIndukLabel = 'Nomor Induk';
        $nomorInduk = '-';
        $prodiNama = 'Fakultas Rekayasa Sistem';
        $angkatan = '-';
        $noWa = '-';
        $alamat = '-';

        if ($user?->profilMahasiswa) {
            $nomorIndukLabel = 'Nomor Induk Mahasiswa (NIM)';
            $nomorInduk = $user->profilMahasiswa->nim;
            $prodiNama = $user->profilMahasiswa->prodi?->nama ?? '-';
            $angkatan = $user->profilMahasiswa->angkatan;
            $noWa = $user->profilMahasiswa->no_wa;
            $alamat = $user->profilMahasiswa->alamat;
        } elseif ($user?->profilDosen) {
            $nomorIndukLabel = 'Nomor Induk Dosen Nasional (NIDN)';
            $nomorInduk = $user->profilDosen->nidn;
            $prodiNama = $user->profilDosen->prodi?->nama ?? '-';
            $noWa = $user->profilDosen->no_wa;
        } elseif ($user?->profilPejabat) {
            $nomorIndukLabel = 'NIP atau NIDN Pejabat';
            $nomorInduk = $user->profilPejabat->nip_nidn;
            $prodiNama = $user->profilPejabat->jabatan_struktural;
            $noWa = $user->profilPejabat->no_wa;
        } elseif ($user?->punyaPeran('dosen')) {
            $nomorIndukLabel = 'Nomor Induk Dosen Nasional (NIDN)';
            $nomorInduk = '-';
            $prodiNama = 'Fakultas Rekayasa Sistem';
        } elseif ($user?->punyaPeran('mahasiswa')) {
            $nomorIndukLabel = 'Nomor Induk Mahasiswa (NIM)';
            $nomorInduk = '-';
            $prodiNama = 'Fakultas Rekayasa Sistem';
        } elseif ($user?->punyaPeran('super_admin')) {
            $nomorIndukLabel = 'Peran Utama';
            $nomorInduk = 'Super Administrator';
            $prodiNama = 'Fakultas Rekayasa Sistem';
        }
    @endphp

    <div class="space-y-6">
        <x-judul-halaman 
            judul="Profil Pengguna" 
            deskripsi="Rincian identitas akun terdaftar, penugasan peran fakultas, dan pengaturan kata sandi."
        />

        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5EA] border border-[#A3D9A5] text-xs text-[#1E6B37] font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1">
                <div class="font-bold">Terdapat kesalahan:</div>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Ringkasan Identitas Utama -->
        <div class="p-5 sm:p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4 md:gap-6">
            <div class="flex items-start sm:items-center gap-4 min-w-0">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-[#BB080B] text-white flex items-center justify-center font-extrabold text-lg sm:text-xl shadow-md ring-4 ring-[#BB080B]/10 shrink-0">
                    {{ $inisial ?: 'FRS' }}
                </div>
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-lg sm:text-xl font-extrabold text-[#191919] leading-tight break-words">
                            {{ $user?->nama }}
                        </h2>
                        <x-badge varian="sukses" label="Akun Aktif" />
                    </div>
                    <p class="text-xs text-neutral-500 font-medium break-all sm:break-normal">
                        {{ $user?->email ?: ($user?->profilMahasiswa ? 'NIM ' . $user->profilMahasiswa->nim : '-') }}
                    </p>
                    <p class="text-xs font-semibold text-[#BB080B]">
                        {{ $peranUtama }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3 pt-4 md:pt-0 border-t md:border-t-0 border-[#C9C5BE]/60 shrink-0">
                <div class="w-full md:w-auto px-4 py-2.5 rounded-2xl bg-[#F0EDE8] border border-[#C9C5BE] flex md:block items-center justify-between gap-3 text-left md:text-center">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-neutral-500">Terdaftar Sejak</span>
                    <span class="block text-xs font-extrabold text-[#191919] tabular-nums">{{ $user?->created_at ? $user->created_at->format('d/m/Y') : '-' }}</span>
                </div>
            </div>
        </div>

        <!-- Baris Utama: Data Identitas & Keamanan Akun (Seimbang di Desktop & Menumpuk di Mobile) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Kolom Kiri: Informasi Data Diri & Formulir Ubah -->
            <div class="lg:col-span-7 xl:col-span-8 min-w-0 space-y-6">
                <!-- Informasi Identitas Resmi -->
                <div class="p-5 sm:p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#C9C5BE] pb-4">
                        <div class="min-w-0">
                            <h3 class="text-base font-bold text-[#191919]">Data Identitas Resmi</h3>
                            <p class="text-xs text-neutral-500 mt-0.5">Nama, nomor identitas, dan data identitas lain hanya dapat diubah melalui permohonan yang disetujui Admin Fakultas atau Super Admin.</p>
                        </div>
                        <span class="self-start sm:self-center shrink-0 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#E8E5DF] text-neutral-600">
                            Terverifikasi
                        </span>
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4 text-xs">
                        <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/50 min-w-0">
                            <dt class="font-bold text-neutral-500 text-[10px] uppercase tracking-wider">{{ $nomorIndukLabel }}</dt>
                            <dd class="mt-1 font-bold text-[#191919] text-sm tabular-nums break-words">{{ $nomorInduk }}</dd>
                        </div>

                        <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/50 min-w-0">
                            <dt class="font-bold text-neutral-500 text-[10px] uppercase tracking-wider">Program Studi / Homebase</dt>
                            <dd class="mt-1 font-bold text-[#191919] text-sm break-words">{{ $prodiNama }}</dd>
                        </div>

                        @if($angkatan !== '-')
                            <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/50 min-w-0">
                                <dt class="font-bold text-neutral-500 text-[10px] uppercase tracking-wider">Tahun Angkatan</dt>
                                <dd class="mt-1 font-bold text-[#191919] text-sm tabular-nums">{{ $angkatan }}</dd>
                            </div>
                        @endif

                        <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/50 min-w-0">
                            <dt class="font-bold text-neutral-500 text-[10px] uppercase tracking-wider">Nomor WhatsApp</dt>
                            <dd class="mt-1 font-bold text-[#191919] text-sm tabular-nums break-words">{{ $noWa }}</dd>
                        </div>

                        @if($user?->profilMahasiswa)
                            <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/50 min-w-0">
                                <dt class="font-bold text-neutral-500 text-[10px] uppercase tracking-wider">Tempat, Tanggal Lahir</dt>
                                <dd class="mt-1 font-bold text-[#191919] text-sm break-words">{{ $user->profilMahasiswa->tempat_lahir }}, {{ $user->profilMahasiswa->tanggal_lahir?->format('d/m/Y') ?? '-' }}</dd>
                            </div>
                        @endif

                        @if($alamat !== '-')
                            <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/50 sm:col-span-2 min-w-0">
                                <dt class="font-bold text-neutral-500 text-[10px] uppercase tracking-wider">Alamat Domisili</dt>
                                <dd class="mt-1 font-medium text-[#191919] leading-relaxed break-words">{{ $alamat }}</dd>
                            </div>
                        @endif
                    </dl>

                    <!-- Formulir Perbarui Kontak (jalur langsung: nomor WhatsApp dan alamat) -->
                    @if(count($kolomLangsung) > 0)
                        <form action="{{ route('profil.update') }}" method="POST" class="pt-4 border-t border-[#C9C5BE] space-y-4 text-xs">
                            @csrf
                            @method('PUT')

                            <div>
                                <h4 class="font-bold text-xs uppercase tracking-wider text-[#BB080B]">Perbarui Kontak</h4>
                                <p class="text-[11px] text-neutral-500 mt-0.5">Nomor WhatsApp dan alamat domisili dapat diperbarui langsung tanpa permohonan.</p>
                            </div>

                            @php
                                $digitsWaProfil = preg_replace('/[^0-9]/', '', (string) old('no_wa', $noWa !== '-' ? $noWa : '')) ?? '';
                                if (str_starts_with($digitsWaProfil, '628')) {
                                    $digitsWaProfil = substr($digitsWaProfil, 3);
                                } elseif (str_starts_with($digitsWaProfil, '08')) {
                                    $digitsWaProfil = substr($digitsWaProfil, 2);
                                } elseif (str_starts_with($digitsWaProfil, '8')) {
                                    $digitsWaProfil = substr($digitsWaProfil, 1);
                                }
                                $waSisaProfil = substr($digitsWaProfil, 0, 11);
                            @endphp

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div x-data="{ waSisa: '{{ $waSisaProfil }}' }">
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="block font-semibold text-[#191919]">Nomor WhatsApp <span class="text-[#BB080B]">*</span></label>
                                        <span class="text-[11px] font-mono tabular-nums text-[#66625C]" x-text="(2 + waSisa.length) + '/13 digit'"></span>
                                    </div>
                                    <div class="flex items-stretch gap-2">
                                        <div class="min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#E8E5DF] font-mono font-bold text-[#191919] flex items-center justify-center select-none shrink-0">
                                            08
                                        </div>
                                        <input
                                            type="tel"
                                            inputmode="numeric"
                                            maxlength="11"
                                            x-model="waSisa"
                                            @input="waSisa = $event.target.value.replace(/[^0-9]/g, '').replace(/^(628|08)/, '').slice(0, 11); $event.target.value = waSisa"
                                            placeholder="1234567890"
                                            required
                                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-mono text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                        >
                                    </div>
                                    <input type="hidden" name="no_wa" :value="waSisa ? '08' + waSisa : ''">
                                </div>

                                @if($user?->profilMahasiswa)
                                    <div class="sm:col-span-2">
                                        <label class="block font-semibold text-[#191919] mb-1">Alamat Domisili</label>
                                        <textarea
                                            name="alamat"
                                            rows="2"
                                            placeholder="Contoh: Jl. Raya Olat Maras, Dusun Batu Alang, RT 02/RW 01, Desa Pernek, Kec. Moyo Hulu"
                                            class="w-full min-h-[64px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                        >{{ old('alamat', $user->profilMahasiswa->alamat) }}</textarea>
                                    </div>
                                @endif
                            </div>

                            <div class="pt-2">
                                <button
                                    type="submit"
                                    class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    Simpan Kontak
                                </button>
                            </div>
                        </form>
                    @endif
                </div>

                <!-- Permohonan Perubahan Data Identitas (wajib persetujuan Admin Fakultas / Super Admin) -->
                <section id="perubahan-data" class="p-5 sm:p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#C9C5BE] pb-4">
                        <div class="min-w-0">
                            <h3 class="text-base font-bold text-[#191919]">Ajukan Perubahan Data Identitas</h3>
                            <p class="text-xs text-neutral-500 mt-0.5">Data identitas melekat pada keaslian akun Anda sehingga perubahannya harus disetujui Admin Fakultas atau Super Admin terlebih dahulu.</p>
                        </div>
                        <span class="self-start sm:self-center shrink-0 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">
                            Perlu Persetujuan
                        </span>
                    </div>

                    <x-form-perubahan-identitas
                        :target="$user"
                        :kolom="$kolomPermohonan"
                        :action="route('profil.perubahan-data.store')"
                        mode="permohonan"
                        :daftar-prodi="$daftarProdi"
                        :daftar-angkatan="$daftarAngkatan"
                    />

                    @if($riwayatPermohonan->isNotEmpty())
                        <div class="pt-5 border-t border-[#C9C5BE] space-y-3">
                            <h4 class="font-bold text-xs uppercase tracking-wider text-neutral-600">Riwayat Permohonan Anda</h4>

                            <div class="space-y-3">
                                @foreach($riwayatPermohonan as $permohonan)
                                    <div class="p-4 rounded-2xl bg-[#F0EDE8]/45 border border-[#C9C5BE]/80 space-y-2.5 text-xs">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <x-badge :varian="$permohonan->status->varianBadge()" ukuran="sm" :label="$permohonan->status->label()" />
                                            <span class="text-[11px] font-mono tabular-nums text-neutral-500">{{ $permohonan->created_at?->format('d/m/Y H:i') }} WITA</span>
                                        </div>

                                        <ul class="space-y-1.5">
                                            @foreach($permohonan->items as $item)
                                                <li class="break-words">
                                                    <span class="font-semibold text-[#191919]">{{ $item->labelKolom() }}:</span>
                                                    <span class="text-neutral-500 line-through">{{ $item->tampilLama() }}</span>
                                                    <span class="text-neutral-400">&rarr;</span>
                                                    <span class="font-bold text-[#191919]">{{ $item->tampilBaru() }}</span>
                                                </li>
                                            @endforeach
                                        </ul>

                                        <p class="text-[11px] text-neutral-600 leading-relaxed"><span class="font-semibold">Alasan:</span> {{ $permohonan->alasan }}</p>

                                        @if($permohonan->status === \App\Enums\StatusPermohonanPerubahanData::Ditolak && $permohonan->catatan_keputusan)
                                            <p class="p-2.5 rounded-xl bg-[#FDE8E8] border border-[#F8B4B4] text-[11px] text-[#BB080B] leading-relaxed">
                                                <span class="font-bold">Alasan penolakan:</span> {{ $permohonan->catatan_keputusan }}
                                            </p>
                                        @elseif($permohonan->status === \App\Enums\StatusPermohonanPerubahanData::Disetujui)
                                            <p class="text-[11px] text-[#1E6B37]">
                                                Disetujui oleh {{ $permohonan->pemutus?->nama ?? 'pejabat fakultas' }}{{ $permohonan->diputuskan_pada ? ' pada '.$permohonan->diputuskan_pada->format('d/m/Y H:i').' WITA' : '' }}.
                                            </p>
                                        @endif

                                        @if($permohonan->masihMenunggu())
                                            <form action="{{ route('profil.perubahan-data.batal', $permohonan) }}" method="POST">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    onclick="return confirm('Batalkan permohonan perubahan data ini?')"
                                                    class="min-h-[40px] px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#FDE8E8] text-xs font-semibold text-[#BB080B] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                                >
                                                    Batalkan Permohonan
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </section>

                @if($user?->punyaPeran(\App\Enums\PeranKode::Dosen))
                    <section class="p-5 sm:p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-[#C9C5BE] pb-4">
                            <div>
                                <h3 class="text-base font-bold text-[#191919]">Jabatan Struktural &amp; Penugasan Akademik</h3>
                                <p class="text-xs text-neutral-500 mt-0.5">Daftar jabatan struktural aktif (ditetapkan Dekan/Super Admin) dan status pembimbingan akademik Anda.</p>
                            </div>
                            @if($user->profilDosen?->is_pembimbing_akademik)
                                <x-badge varian="sukses" label="Dosen PA Aktif" />
                            @endif
                        </div>

                        @if($user->jabatanAktif->isEmpty())
                            <div class="p-4 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE] text-xs text-neutral-600">
                                Saat ini Anda tidak memiliki jabatan struktural aktif (Kaprodi, Sekprodi, atau Kepala Laboratorium).
                            </div>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                @foreach($user->jabatanAktif as $jab)
                                    @php
                                        $jenisLabel = $jab->jenis instanceof \App\Enums\JenisJabatan ? $jab->jenis->label() : ucfirst((string) $jab->jenis);
                                    @endphp
                                    <div class="p-4 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE] space-y-1">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#BB080B]/10 text-[#BB080B]">
                                            {{ $jenisLabel }}
                                        </span>
                                        <div class="font-bold text-sm text-[#191919] pt-1">
                                            {{ $jab->nama_lab ? $jab->nama_lab . ' (' . ($jab->prodi?->nama ?? 'FRS') . ')' : ($jab->prodi?->nama ?? 'Fakultas Rekayasa Sistem') }}
                                        </div>
                                        <div class="text-[11px] text-neutral-500 tabular-nums">
                                            Berlaku: {{ $jab->mulai ? $jab->mulai->format('d/m/Y') : '-' }}
                                            &ndash;
                                            {{ $jab->berakhir ? $jab->berakhir->format('d/m/Y') : 'Sekarang' }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>
                @endif
            </div>

            <!-- Kolom Kanan: Pengaturan Kata Sandi & 2FA -->
            <div class="lg:col-span-5 xl:col-span-4 min-w-0 space-y-6">
                <div class="p-5 sm:p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-5">
                    <div class="border-b border-[#C9C5BE] pb-4">
                        <h3 class="text-base font-bold text-[#191919]">Keamanan Akun</h3>
                        <p class="text-xs text-neutral-500 mt-0.5">Ubah kata sandi akun masuk Anda secara berkala.</p>
                    </div>

                    <form action="{{ route('profil.password') }}" method="POST" class="space-y-4 text-xs">
                        @csrf
                        @method('PUT')

                        <!-- Kata Sandi Lama -->
                        <div class="space-y-1">
                            <label class="block text-xs font-semibold text-[#191919]">
                                Kata Sandi Saat Ini <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="password" 
                                name="sandi_lama" 
                                required
                                placeholder="Masukkan kata sandi lama"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                        </div>

                        <!-- Kata Sandi Baru -->
                        <div class="space-y-1">
                            <label class="block text-xs font-semibold text-[#191919]">
                                Kata Sandi Baru <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="password" 
                                name="sandi_baru" 
                                required
                                placeholder="Minimal 8 karakter unik (huruf besar, kecil, angka)"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                        </div>

                        <!-- Konfirmasi Kata Sandi Baru -->
                        <div class="space-y-1">
                            <label class="block text-xs font-semibold text-[#191919]">
                                Konfirmasi Kata Sandi Baru <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="password" 
                                name="sandi_baru_confirmation" 
                                required
                                placeholder="Ketik ulang kata sandi baru"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                        </div>

                        <!-- Tombol Submit Perbarui Sandi -->
                        <div class="pt-2">
                            <button
                                type="submit"
                                class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                                Perbarui Kata Sandi
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Kartu Autentikasi Dua Langkah (TOTP) -->
                <div class="p-5 sm:p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-5" x-data="{ bukaNonaktifkan: false }">
                    <div class="border-b border-[#C9C5BE] pb-4 flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="text-base font-bold text-[#191919]">Autentikasi Dua Langkah (2FA)</h3>
                            <p class="text-xs text-neutral-500 mt-0.5">Pengamanan akun berbasis TOTP (Google Authenticator / Aegis).</p>
                        </div>
                        <div class="shrink-0">
                            @if($user?->hasEnabledTwoFactorAuthentication())
                                <x-badge varian="sukses" label="Aktif" />
                            @elseif($user?->two_factor_secret)
                                <x-badge varian="peringatan" label="Menunggu Konfirmasi" />
                            @else
                                <x-badge varian="netral" label="Nonaktif" />
                            @endif
                        </div>
                    </div>

                    <!-- Notifikasi Khusus Sukses 2FA -->
                    @if(session('sukses'))
                        <div class="p-3.5 rounded-xl bg-[#EAF5ED] border border-[#B6DFCA] text-xs text-[#1E6B37] font-medium flex items-center gap-2">
                            <svg class="w-4 h-4 text-[#1E6B37] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>{{ session('sukses') }}</span>
                        </div>
                    @endif

                    @if(session('warning'))
                        <div class="p-3.5 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] text-xs text-[#945B00] font-medium">
                            {{ session('warning') }}
                        </div>
                    @endif

                    <!-- Kasus 1: Belum Diaktifkan sama sekali -->
                    @if(! $user?->two_factor_secret)
                        <div class="space-y-3 text-xs text-neutral-600">
                            <p class="leading-relaxed">
                                Saat aktif, Anda akan diminta memasukkan kode 6 digit dari aplikasi autentikator di ponsel Anda setiap kali melakukan proses masuk ke sistem FRS UTS.
                            </p>
                            <form action="{{ route('profil.two-factor.enable') }}" method="POST">
                                @csrf
                                <button
                                    type="submit"
                                    class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-[#1E6B37] hover:bg-[#165129] text-white text-xs font-semibold transition-all shadow-xs flex items-center justify-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                    <span>Aktifkan Autentikasi Dua Langkah</span>
                                </button>
                            </form>
                        </div>

                    <!-- Kasus 2: Secret sudah dibuat, menunggu verifikasi kode 6-digit pertama -->
                    @elseif($user?->two_factor_secret && ! $user?->two_factor_confirmed_at)
                        <div class="space-y-4 text-xs">
                            <div class="p-3.5 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] space-y-1">
                                <span class="font-bold block">Langkah Konfirmasi:</span>
                                <p class="text-[11px] leading-relaxed">
                                    Pindai kode QR berikut menggunakan aplikasi autentikator (Google Authenticator / Aegis) atau masukkan kunci manual di bawah.
                                </p>
                            </div>

                            <!-- QR Code SVG -->
                            <div class="flex flex-col items-center justify-center p-4 bg-[#F0EDE8]/50 rounded-2xl border border-[#C9C5BE]">
                                <div class="bg-white p-3 rounded-xl border border-[#C9C5BE] shadow-xs max-w-full overflow-hidden">
                                    {!! $user->twoFactorQrCodeSvg() !!}
                                </div>
                                <p class="text-[10px] text-neutral-500 font-bold uppercase tracking-wider mt-2">Kode QR Autentikator</p>
                            </div>

                            <!-- Kunci Rahasia Manual -->
                            <div class="space-y-1">
                                <label class="block text-[11px] font-semibold text-[#191919]">Kunci Rahasia Manual (Setup Key):</label>
                                <div class="p-2.5 bg-neutral-100 rounded-xl border border-[#C9C5BE] font-mono text-xs text-center text-[#191919] select-all break-all">
                                    {{ decrypt($user->two_factor_secret) }}
                                </div>
                            </div>

                            <!-- Formulir Konfirmasi Kode 6 Digit -->
                            <form action="{{ route('profil.two-factor.confirm') }}" method="POST" class="space-y-3 pt-2 border-t border-[#C9C5BE]">
                                @csrf
                                <div class="space-y-1">
                                    <label class="block text-xs font-semibold text-[#191919]">Masukkan Kode 6 Digit dari Aplikasi <span class="text-[#BB080B]">*</span></label>
                                    <input 
                                        type="text" 
                                        inputmode="numeric" 
                                        name="code" 
                                        required 
                                        maxlength="6"
                                        placeholder="123456" 
                                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-center font-mono text-base tracking-widest text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                    >
                                </div>

                                <button 
                                    type="submit" 
                                    class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-[#1E6B37] hover:bg-[#165129] text-white text-xs font-semibold transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                                >
                                    Konfirmasi & Selesaikan Aktivasi
                                </button>
                            </form>
                        </div>

                    <!-- Kasus 3: Dua Langkah Sudah Aktif & Terkonfirmasi -->
                    @else
                        <div class="space-y-4 text-xs">
                            <p class="text-neutral-600 leading-relaxed">
                                Autentikasi dua langkah aktif. Akun Anda terlindungi setiap kali masuk ke FRS UTS.
                            </p>

                            <!-- Kotak Kode Pemulihan (Tampil jika baru konfirmasi atau klik buat ulang) -->
                            @if(session('status') === 'two-factor-confirmed' || session('status') === 'recovery-codes-generated' || session('tampilkan_recovery_codes'))
                                <div class="p-4 rounded-2xl bg-[#EAF5ED] border border-[#B6DFCA] space-y-3">
                                    <div>
                                        <span class="font-bold text-[#1E6B37] block">Kode Pemulihan Darurat:</span>
                                        <p class="text-[11px] text-neutral-600 mt-0.5">
                                            Simpan kode-kode berikut di tempat yang aman. Setiap kode hanya dapat dipakai satu kali jika Anda kehilangan akses ke aplikasi autentikator.
                                        </p>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2 p-3 bg-white rounded-xl border border-[#B6DFCA] font-mono text-xs text-[#191919] text-center">
                                        @foreach($user->recoveryCodes() as $code)
                                            <div class="p-1 bg-[#F0EDE8]/40 rounded">{{ $code }}</div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <div class="flex flex-col gap-2 pt-2">
                                <!-- Tombol Buat Ulang Kode Pemulihan -->
                                <form action="{{ route('profil.two-factor.recovery-codes') }}" method="POST">
                                    @csrf
                                    <button 
                                        type="submit" 
                                        class="w-full min-h-[44px] py-2.5 px-3 rounded-xl border border-[#C9C5BE] hover:bg-[#F0EDE8] text-neutral-700 text-xs font-semibold transition-colors flex items-center justify-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                    >
                                        <svg class="w-3.5 h-3.5 text-neutral-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        <span>Buat Ulang Kode Pemulihan</span>
                                    </button>
                                </form>

                                <!-- Formulir Nonaktifkan 2FA (Wajib Kata Sandi) -->
                                <div class="pt-2 border-t border-[#C9C5BE]">
                                    <button 
                                        type="button" 
                                        @click="bukaNonaktifkan = !bukaNonaktifkan" 
                                        class="w-full min-h-[44px] py-2.5 px-3 rounded-xl border border-[#BB080B]/40 hover:bg-[#FDE8E8] text-[#BB080B] text-xs font-semibold transition-colors flex items-center justify-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                    >
                                        <span x-text="bukaNonaktifkan ? 'Tutup Formulir Nonaktifkan' : 'Nonaktifkan Autentikasi Dua Langkah'"></span>
                                    </button>

                                    <form 
                                        action="{{ route('profil.two-factor.disable') }}" 
                                        method="POST" 
                                        x-show="bukaNonaktifkan" 
                                        style="display: none;" 
                                        class="mt-3 p-3.5 rounded-2xl bg-[#FDE8E8]/40 border border-[#F8B4B4] space-y-3"
                                    >
                                        @csrf
                                        <div class="space-y-1">
                                            <label class="block text-[11px] font-semibold text-[#BB080B]">Kata Sandi Akun Saat Ini <span class="text-[#BB080B]">*</span></label>
                                            <input 
                                                type="password" 
                                                name="password" 
                                                required 
                                                placeholder="Ketik kata sandi Anda" 
                                                class="w-full min-h-[44px] px-3 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                            >
                                        </div>
                                        <button 
                                            type="submit" 
                                            class="w-full min-h-[44px] py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                        >
                                            Konfirmasi Matikan 2FA
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Bagian Khusus Mahasiswa (Lebar Penuh, Responsif Mobile & Desktop Tanpa Whitespace Samping) -->
        @if($user?->punyaPeran(\App\Enums\PeranKode::Mahasiswa))
            <!-- 1. Kartu Tanda Mahasiswa (KTM) -->
            <section class="p-5 sm:p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#C9C5BE] pb-4">
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-[#191919]">Kartu Tanda Mahasiswa (KTM)</h3>
                        <p class="text-xs text-neutral-500 mt-0.5">Unggah atau perbarui foto KTM Anda apabila belum melampirkan saat pendaftaran atau KTM baru telah diterbitkan.</p>
                    </div>
                    <div class="shrink-0 self-start sm:self-center">
                        @if(isset($berkasKtm) && $berkasKtm)
                            <x-badge varian="sukses" label="Sudah Diunggah" />
                        @else
                            <x-badge varian="peringatan" label="Belum Diunggah" />
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-6 items-start">
                    <!-- Kolom Status Berkas KTM Aktif -->
                    <div class="lg:col-span-5 min-w-0">
                        @if(isset($berkasKtm) && $berkasKtm)
                            <div class="p-4 sm:p-5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE] space-y-4 text-xs">
                                <div class="space-y-1 min-w-0">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#1E6B37] block">Berkas KTM Aktif (Versi {{ $berkasKtm->versi }})</span>
                                    <p class="font-bold text-[#191919] text-sm break-all sm:break-words">{{ $berkasKtm->nama_asli }}</p>
                                    <p class="text-[11px] text-neutral-500 tabular-nums">
                                        {{ number_format($berkasKtm->ukuran / 1024, 1) }} KB &bull; Diunggah {{ $berkasKtm->created_at?->format('d/m/Y H:i') }} WITA
                                    </p>
                                </div>
                                <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 pt-1">
                                    <a 
                                        href="{{ route('berkas.lihat', $berkasKtm->id) }}" 
                                        target="_blank"
                                        class="min-h-[44px] inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-[#191919] hover:bg-neutral-800 text-white font-semibold text-xs transition-colors"
                                    >
                                        Lihat KTM
                                    </a>
                                    <a 
                                        href="{{ route('berkas.unduh', $berkasKtm->id) }}"
                                        class="min-h-[44px] inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-[#191919] font-semibold text-xs transition-colors"
                                    >
                                        Unduh
                                    </a>
                                </div>
                            </div>
                        @else
                            <div class="p-4 sm:p-5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] space-y-1.5 text-xs text-[#945B00]">
                                <span class="text-[10px] font-bold uppercase tracking-wider block">Berkas Belum Tersedia</span>
                                <p class="leading-relaxed">
                                    Anda belum mengunggah foto KTM. Silakan unggah berkas KTM Anda melalui formulir unggah berkas.
                                </p>
                            </div>
                        @endif
                    </div>

                    <!-- Kolom Formulir Unggah / Perbarui Foto KTM -->
                    <div class="lg:col-span-7 min-w-0">
                        <form action="{{ route('profil.ktm.unggah') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                            @csrf
                            <x-unggah-berkas 
                                name="foto_ktm"
                                :label="isset($berkasKtm) && $berkasKtm ? 'Perbarui Foto KTM' : 'Unggah Foto KTM'"
                                bantuan="Format JPG, JPEG, PNG, atau PDF (Maks. 10 MB)"
                                :wajib="true"
                                :galat="$errors->first('foto_ktm')"
                            />
                            <div>
                                <button 
                                    type="submit" 
                                    class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    {{ isset($berkasKtm) && $berkasKtm ? 'Perbarui Foto KTM' : 'Simpan Foto KTM' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>

            <!-- 2. Dosen Pembimbing Akademik (PA) -->
            <section class="p-5 sm:p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#C9C5BE] pb-4">
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-[#191919]">Dosen Pembimbing Akademik (PA)</h3>
                        <p class="text-xs text-neutral-500 mt-0.5">Dosen pembimbing yang mendampingi studi, validasi kartu rencana studi, dan pengajuan akademik Anda.</p>
                    </div>
                    <div class="shrink-0 self-start sm:self-center">
                        @if(isset($dosenPaAktif) && $dosenPaAktif)
                            <x-badge varian="sukses" label="PA Aktif" />
                        @elseif(isset($pengajuanMenunggu) && $pengajuanMenunggu)
                            <x-badge varian="peringatan" label="Menunggu Konfirmasi" />
                        @else
                            <x-badge varian="netral" label="Belum Ditetapkan" />
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-6 items-start">
                    <!-- Kolom Kiri: Status Dosen PA Saat Ini & Notifikasi Relasi -->
                    <div class="lg:col-span-5 min-w-0 space-y-4">
                        <!-- 1. Kondisi: Dosen PA Aktif Terkonfirmasi -->
                        @if(isset($dosenPaAktif) && $dosenPaAktif)
                            <div class="p-4 sm:p-5 rounded-2xl bg-[#EAF5EA] border border-[#A3D9A5] space-y-1.5">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#1E6B37]">Dosen PA Terkonfirmasi</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#1E6B37] text-white">Aktif</span>
                                </div>
                                <h4 class="font-extrabold text-sm text-[#191919] break-words">{{ $dosenPaAktif->dosen?->nama }}</h4>
                                <p class="text-xs text-neutral-600 break-words">
                                    NIDN: {{ $dosenPaAktif->dosen?->profilDosen?->nidn ?? '-' }} &bull; {{ $dosenPaAktif->dosen?->profilDosen?->prodi?->nama ?? 'Fakultas Rekayasa Sistem' }}
                                </p>
                                <p class="text-[11px] text-neutral-500 tabular-nums">
                                    Mulai berlaku: {{ $dosenPaAktif->mulai ? $dosenPaAktif->mulai->format('d/m/Y') : ($dosenPaAktif->dikonfirmasi_pada ? $dosenPaAktif->dikonfirmasi_pada->format('d/m/Y') : '-') }}
                                </p>
                            </div>
                        @endif

                        <!-- 2. Kondisi: Pengajuan Masih Menunggu Konfirmasi -->
                        @if(isset($pengajuanMenunggu) && $pengajuanMenunggu)
                            <div class="p-4 sm:p-5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] space-y-3">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#945B00]">Permintaan Terkirim</span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#945B00] text-white">Menunggu Konfirmasi</span>
                                    </div>
                                    <h4 class="font-extrabold text-sm text-[#191919] break-words">{{ $pengajuanMenunggu->dosen?->nama }}</h4>
                                    <p class="text-xs text-neutral-600 leading-relaxed">
                                        Menunggu konfirmasi oleh dosen yang dituju sejak {{ $pengajuanMenunggu->created_at ? $pengajuanMenunggu->created_at->format('d/m/Y H:i') : '-' }} WITA.
                                    </p>
                                    @if(isset($dosenPaAktif) && $dosenPaAktif)
                                        <p class="text-[11px] text-[#945B00] leading-relaxed">
                                            * Dosen PA aktif Anda saat ini tetap berlaku sampai permohonan baru ini dikonfirmasi oleh dosen target.
                                        </p>
                                    @endif
                                </div>
                                <form action="{{ route('profil.dosen-pa.batal', $pengajuanMenunggu) }}" method="POST">
                                    @csrf
                                    <button
                                        type="submit"
                                        onclick="return confirm('Apakah Anda yakin ingin membatalkan permintaan ini?')"
                                        class="w-full sm:w-auto min-h-[44px] px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#FDE8E8] text-xs font-semibold text-[#BB080B] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                    >
                                        Batalkan Permintaan
                                    </button>
                                </form>
                            </div>
                        @endif

                        <!-- 3. Kondisi: Pengajuan Terakhir Ditolak -->
                        @if(isset($pengajuanDitolakTerakhir) && $pengajuanDitolakTerakhir && (!isset($pengajuanMenunggu) || !$pengajuanMenunggu))
                            <div class="p-4 sm:p-5 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] space-y-1.5 text-xs text-[#BB080B]">
                                <div class="flex items-center gap-2 flex-wrap font-bold">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    <span>Pengajuan Relasi Ditolak</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#BB080B] text-white">Ditolak</span>
                                </div>
                                <p class="text-[11px] leading-relaxed">
                                    Permintaan pengajuan Anda kepada <strong>{{ $pengajuanDitolakTerakhir->dosen?->nama }}</strong> telah ditolak.
                                    <br>
                                    <strong>Alasan:</strong> {{ $pengajuanDitolakTerakhir->alasan_penolakan ?: 'Tidak disertakan alasan.' }}
                                </p>
                                <p class="text-[11px] font-medium text-neutral-600">
                                    Anda dapat memilih dosen lain pada formulir pengajuan Dosen PA.
                                </p>
                            </div>
                        @endif

                        <!-- 4. Kondisi: Belum Ada Dosen PA maupun Permintaan -->
                        @if((!isset($dosenPaAktif) || !$dosenPaAktif) && (!isset($pengajuanMenunggu) || !$pengajuanMenunggu) && (!isset($pengajuanDitolakTerakhir) || !$pengajuanDitolakTerakhir))
                            <div class="p-4 sm:p-5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE] space-y-1.5 text-xs text-neutral-600">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500 block">Status Pembimbingan</span>
                                <h4 class="font-bold text-sm text-[#191919]">Belum Memiliki Dosen PA Aktif</h4>
                                <p class="leading-relaxed">
                                    Silakan pilih dosen aktif Fakultas Rekayasa Sistem melalui formulir pengajuan untuk menetapkan Dosen Pembimbing Akademik Anda.
                                </p>
                            </div>
                        @endif
                    </div>

                    <!-- Kolom Kanan: Formulir Pemilihan / Pengajuan Dosen PA Baru -->
                    <div class="lg:col-span-7 min-w-0">
                        <form action="{{ route('profil.dosen-pa.ajukan') }}" method="POST" class="p-4 sm:p-5 rounded-2xl bg-[#F0EDE8]/45 border border-[#C9C5BE]/80 space-y-4 text-xs">
                            @csrf
                            <div>
                                <h4 class="font-bold text-xs uppercase tracking-wider text-[#BB080B]">
                                    {{ isset($dosenPaAktif) && $dosenPaAktif ? 'Ajukan Penggantian Dosen PA' : 'Pilih & Ajukan Dosen PA' }}
                                </h4>
                                <p class="text-xs text-neutral-500 mt-0.5 leading-relaxed">
                                    Pilih dosen dari daftar dosen aktif Fakultas Rekayasa Sistem. Permintaan akan dikirimkan langsung ke dosen terkait untuk dikonfirmasi.
                                </p>
                            </div>

                            <x-pemilih-dosen
                                name="dosen_id"
                                id="dosen_pa_profil"
                                label="Pilih Dosen Pembimbing Akademik"
                                :wajib="true"
                                :selected="old('dosen_id')"
                                :prodi-id="$user->profilMahasiswa?->prodi_id"
                                placeholder="Pilih Dosen Aktif"
                                required
                            />

                            <div>
                                <button 
                                    type="submit" 
                                    class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    Kirim Permintaan Dosen PA
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- 5. Riwayat Pengajuan Relasi PA (Kartu di Mobile, Tabel Penuh di Tablet & Desktop) -->
                @if(isset($riwayatRelasi) && $riwayatRelasi->isNotEmpty())
                    <div class="pt-5 border-t border-[#C9C5BE] space-y-3">
                        <h4 class="font-bold text-xs uppercase tracking-wider text-neutral-600">
                            Riwayat Permintaan Relasi PA
                        </h4>

                        <!-- Tampilan Mobile -->
                        <div class="md:hidden space-y-3">
                            @foreach($riwayatRelasi as $rwt)
                                @php
                                    $rwtStatus = $rwt->status instanceof \App\Enums\StatusRelasi ? $rwt->status->value : $rwt->status;
                                @endphp
                                <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/45 border border-[#C9C5BE]/80 space-y-2 text-xs">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="font-bold text-[#191919] break-words">{{ $rwt->dosen?->nama ?? 'Dosen' }}</p>
                                        <div class="shrink-0">
                                            @if($rwtStatus === 'dikonfirmasi')
                                                <x-badge varian="sukses" ukuran="sm" label="Dikonfirmasi" />
                                            @elseif($rwtStatus === 'menunggu_konfirmasi')
                                                <x-badge varian="peringatan" ukuran="sm" label="Menunggu" />
                                            @elseif($rwtStatus === 'ditolak')
                                                <x-badge varian="bahaya" ukuran="sm" label="Ditolak" />
                                            @else
                                                <x-badge varian="netral" ukuran="sm" label="Berakhir" />
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 text-[11px] text-neutral-500">
                                        <span>Tanggal pengajuan</span>
                                        <span class="font-mono tabular-nums text-[#191919]">{{ $rwt->created_at ? $rwt->created_at->format('d/m/Y') : '-' }}</span>
                                    </div>
                                    @if($rwt->alasan_penolakan)
                                        <div class="pt-2 border-t border-[#C9C5BE]/60 text-[11px] text-neutral-600 leading-relaxed">
                                            <span class="font-semibold text-neutral-700">Catatan / Alasan:</span>
                                            {{ $rwt->alasan_penolakan }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <!-- Tampilan Tablet & Desktop -->
                        <div class="hidden md:block overflow-x-auto rounded-2xl border border-[#C9C5BE]/80">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="border-b border-[#C9C5BE] bg-[#F0EDE8]/60 text-neutral-600 font-bold uppercase tracking-wider text-[10px]">
                                        <th class="px-4 py-3">Nama Dosen</th>
                                        <th class="px-4 py-3">Status</th>
                                        <th class="px-4 py-3">Catatan / Alasan</th>
                                        <th class="px-4 py-3 text-right">Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#C9C5BE]/50">
                                    @foreach($riwayatRelasi as $rwt)
                                        @php
                                            $rwtStatus = $rwt->status instanceof \App\Enums\StatusRelasi ? $rwt->status->value : $rwt->status;
                                        @endphp
                                        <tr class="hover:bg-[#F0EDE8]/30 transition-colors">
                                            <td class="px-4 py-3 font-bold text-[#191919]">
                                                {{ $rwt->dosen?->nama ?? 'Dosen' }}
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                @if($rwtStatus === 'dikonfirmasi')
                                                    <x-badge varian="sukses" ukuran="sm" label="Dikonfirmasi" />
                                                @elseif($rwtStatus === 'menunggu_konfirmasi')
                                                    <x-badge varian="peringatan" ukuran="sm" label="Menunggu" />
                                                @elseif($rwtStatus === 'ditolak')
                                                    <x-badge varian="bahaya" ukuran="sm" label="Ditolak" />
                                                @else
                                                    <x-badge varian="netral" ukuran="sm" label="Berakhir" />
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-neutral-600 leading-relaxed">
                                                {{ $rwt->alasan_penolakan ?: '-' }}
                                            </td>
                                            <td class="px-4 py-3 text-right font-mono text-neutral-500 tabular-nums whitespace-nowrap">
                                                {{ $rwt->created_at ? $rwt->created_at->format('d/m/Y') : '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </section>
        @endif
    </div>
</x-layouts.app>
