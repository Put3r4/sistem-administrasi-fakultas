<x-layouts.auth>
    <x-slot:title>Daftar Akun Baru - Sistem Administrasi FRS UTS</x-slot:title>

    @php
        $fallbackProdi = [
            (object)['id' => 1, 'nama' => 'Informatika'],
            (object)['id' => 2, 'nama' => 'Teknik Elektro'],
            (object)['id' => 3, 'nama' => 'Teknik Mesin'],
            (object)['id' => 4, 'nama' => 'Teknik Industri'],
        ];
        $daftarProdiList = (isset($daftarProdi) && count($daftarProdi) > 0) ? $daftarProdi : $fallbackProdi;
        $daftarAngkatanList = (isset($daftarAngkatan) && count($daftarAngkatan) > 0)
            ? $daftarAngkatan
            : \App\Models\ProfilMahasiswa::daftarAngkatanTersedia();
    @endphp

    <div 
        x-data="formRegistrasi()"
        class="bg-white rounded-3xl border border-[#C9C5BE] p-6 sm:p-8 lg:p-10 shadow-xs"
    >
        <!-- Header Stepper 2 Langkah -->
        <div class="space-y-4 mb-6 sm:mb-7">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-[#BB080B]">Pendaftaran Sivitas Akademika</span>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-[#191919] tracking-tight mt-0.5">Daftar Akun Baru</h1>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#E8E5DF] text-[#191919] tabular-nums" x-text="'Langkah ' + langkah + ' dari 2'"></span>
            </div>

            <!-- Komponen x-stepper -->
            <div class="p-4 sm:px-6 sm:py-4 rounded-2xl bg-[#F0EDE8]/45 border border-[#C9C5BE]/70">
                <x-stepper 
                    :langkah="[
                        ['nomor' => 1, 'judul' => 'Pilih Peran', 'deskripsi' => 'Kategori pengguna'],
                        ['nomor' => 2, 'judul' => 'Isi Formulir', 'deskripsi' => 'Biodata & berkas'],
                    ]" 
                    :langkahAktif="$errors->any() ? 2 : 1"
                    alpineLangkah="langkah"
                />
            </div>
        </div>

        <!-- LANGKAH 1: PILIH PERAN (5 PERAN, TANPA SUPER ADMIN) -->
        <div x-show="langkah === 1" @if($errors->any()) x-cloak @endif class="space-y-5">
            <div class="space-y-1">
                <h2 class="text-base font-bold text-[#191919]">Pilih Peran Anda di Fakultas</h2>
                <p class="text-xs text-[#403E3B]">
                    Formulir pendaftaran berikutnya akan disesuaikan secara otomatis berdasarkan peran yang Anda pilih.
                </p>
            </div>

            <div class="space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- 1. Mahasiswa -->
                <label 
                    class="relative p-4 rounded-2xl border-2 cursor-pointer transition-all flex items-start gap-3.5 select-none focus-within:ring-2 focus-within:ring-[#BB080B]"
                    :class="peran === 'mahasiswa' ? 'border-[#BB080B] bg-[#FDE8E8]/30 shadow-2xs' : 'border-[#C9C5BE] hover:border-[#191919]/40 bg-white'"
                >
                    <input type="radio" name="pilih_peran" value="mahasiswa" x-model="peran" class="sr-only">
                    <div class="w-10 h-10 rounded-xl bg-[#E8E5DF] text-[#BB080B] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 14l9-5-9-5-9 5 9 5z"/><path d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>
                    </div>
                    <div class="space-y-0.5">
                        <span class="text-sm font-bold text-[#191919] block">Mahasiswa</span>
                        <p class="text-xs text-[#403E3B] leading-relaxed">
                            Mengajukan surat pengantar, permohonan riset skripsi, cuti akademik, dan cek plagiasi Turnitin.
                        </p>
                    </div>
                </label>

                <!-- 2. Dosen -->
                <label 
                    class="relative p-4 rounded-2xl border-2 cursor-pointer transition-all flex items-start gap-3.5 select-none focus-within:ring-2 focus-within:ring-[#BB080B]"
                    :class="peran === 'dosen' ? 'border-[#BB080B] bg-[#FDE8E8]/30 shadow-2xs' : 'border-[#C9C5BE] hover:border-[#191919]/40 bg-white'"
                >
                    <input type="radio" name="pilih_peran" value="dosen" x-model="peran" class="sr-only">
                    <div class="w-10 h-10 rounded-xl bg-[#E8E5DF] text-[#BB080B] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    </div>
                    <div class="space-y-0.5">
                        <span class="text-sm font-bold text-[#191919] block">Dosen</span>
                        <p class="text-xs text-[#403E3B] leading-relaxed">
                            Mengajukan surat tugas dan memberikan persetujuan akademik mahasiswa bimbingan PA/Skripsi.
                        </p>
                    </div>
                </label>

                <!-- 3. Admin Fakultas -->
                <label 
                    class="relative p-4 rounded-2xl border-2 cursor-pointer transition-all flex items-start gap-3.5 select-none focus-within:ring-2 focus-within:ring-[#BB080B]"
                    :class="peran === 'admin_fakultas' ? 'border-[#BB080B] bg-[#FDE8E8]/30 shadow-2xs' : 'border-[#C9C5BE] hover:border-[#191919]/40 bg-white'"
                >
                    <input type="radio" name="pilih_peran" value="admin_fakultas" x-model="peran" class="sr-only">
                    <div class="w-10 h-10 rounded-xl bg-[#E8E5DF] text-[#BB080B] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <div class="space-y-0.5">
                        <span class="text-sm font-bold text-[#191919] block">Admin Fakultas</span>
                        <p class="text-xs text-[#403E3B] leading-relaxed">
                            Memverifikasi berkas, menerbitkan dokumen sah QR Code, dan mengelola inventaris/ruangan.
                        </p>
                    </div>
                </label>

                <!-- 4. Dekan -->
                <label 
                    class="relative p-4 rounded-2xl border-2 cursor-pointer transition-all flex items-start gap-3.5 select-none focus-within:ring-2 focus-within:ring-[#BB080B]"
                    :class="peran === 'dekan' ? 'border-[#BB080B] bg-[#FDE8E8]/30 shadow-2xs' : 'border-[#C9C5BE] hover:border-[#191919]/40 bg-white'"
                >
                    <input type="radio" name="pilih_peran" value="dekan" x-model="peran" class="sr-only">
                    <div class="w-10 h-10 rounded-xl bg-[#E8E5DF] text-[#BB080B] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                    <div class="space-y-0.5">
                        <span class="text-sm font-bold text-[#191919] block">Dekan</span>
                        <p class="text-xs text-[#403E3B] leading-relaxed">
                            Menyetujui permohonan tingkat dekanat, mengatur periode akademik, dan membatalkan dokumen.
                        </p>
                    </div>
                </label>

                <!-- 5. Wakil Dekan -->
                <label 
                    class="sm:col-span-2 relative p-4 rounded-2xl border-2 cursor-pointer transition-all flex items-start gap-3.5 select-none focus-within:ring-2 focus-within:ring-[#BB080B]"
                    :class="peran === 'wakil_dekan' ? 'border-[#BB080B] bg-[#FDE8E8]/30 shadow-2xs' : 'border-[#C9C5BE] hover:border-[#191919]/40 bg-white'"
                >
                    <input type="radio" name="pilih_peran" value="wakil_dekan" x-model="peran" class="sr-only">
                    <div class="w-10 h-10 rounded-xl bg-[#E8E5DF] text-[#BB080B] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                    <div class="space-y-0.5">
                        <span class="text-sm font-bold text-[#191919] block">Wakil Dekan</span>
                        <p class="text-xs text-[#403E3B] leading-relaxed">
                            Otorisasi verifikasi dokumen akademik, penelitian, dan koordinasi operasional fakultas.
                        </p>
                    </div>
                </label>
                </div>

                <!-- Catatan Eksklusi Super Admin -->
                <p class="text-[11px] text-[#66625C] italic">
                    * Catatan: Akun Super Admin diinisialisasi khusus melalui Master Seed sistem dan tidak dapat didaftarkan secara publik.
                </p>
            </div>

            <!-- Tombol Lanjut ke Langkah 2 (Min 44px) -->
            <div class="pt-4 border-t border-[#C9C5BE] flex items-center justify-between">
                <a href="{{ route('login') }}" class="min-h-[44px] inline-flex items-center text-xs font-semibold text-[#403E3B] hover:text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] rounded-lg px-2">
                    Sudah punya akun? Masuk
                </a>
                <button 
                    type="button" 
                    @click="langkah = 2"
                    class="min-h-[44px] inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                    <span>Lanjut ke Pengisian Data</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </button>
            </div>
        </div>

        <!-- LANGKAH 2: FORMULIR ISIAN DINAMIS MENYESUAIKAN PERAN (ALPINE) -->
        <div x-show="langkah === 2" @if(!$errors->any()) x-cloak @endif class="space-y-6">
            <div class="flex items-center justify-between border-b border-[#C9C5BE] pb-3">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Kelengkapan Data Pendaftaran</h2>
                    <p class="text-xs text-[#403E3B]">
                        Peran dipilih: <span class="font-bold text-[#BB080B] uppercase" x-text="peran.replace('_', ' ')"></span>
                    </p>
                </div>
                <button 
                    type="button" 
                    @click="langkah = 1"
                    class="min-h-[44px] text-xs font-semibold text-[#BB080B] hover:underline inline-flex items-center gap-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] rounded-lg px-2"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Ganti Peran</span>
                </button>
            </div>

            <!-- Form Registrasi -->
            <form 
                action="{{ route('register.submit') }}" 
                method="POST" 
                enctype="multipart/form-data"
                data-segar-csrf="true"
                data-csrf-url="{{ route('sesi.token-csrf') }}" 
                @submit="validasiForm($event)"
                novalidate
                class="space-y-5 text-xs"
            >
                @csrf
                <input type="hidden" name="peran" :value="peran">

                <!-- 1. BIDANG KHUSUS MAHASISWA -->
                <div x-show="peran === 'mahasiswa'" @if(old('peran', 'mahasiswa') !== 'mahasiswa') x-cloak @endif class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div :data-field-error="galatMhs('nama') !== '' || {{ $errors->has('nama') ? 'true' : 'false' }}">
                            <label class="font-bold text-[#191919] block mb-1">
                                Nama Lengkap <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="mhs_nama" 
                                x-model="mhs.nama"
                                @input="sentuh.nama = true"
                                @blur="sentuh.nama = true"
                                minlength="3"
                                placeholder="Sesuai KTP" 
                                :class="(galatMhs('nama') || {{ $errors->has('nama') ? 'true' : 'false' }}) ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                            <p x-show="galatMhs('nama')" x-text="galatMhs('nama')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                            @error('nama')
                                <p class="mt-1 text-[11px] font-medium text-[#BB080B]">{{ $message }}</p>
                            @enderror
                        </div>
                        <div :data-field-error="galatMhs('nim') !== '' || {{ $errors->has('nim') ? 'true' : 'false' }}">
                            <label class="font-bold text-[#191919] block mb-1">
                                Nomor Induk Mahasiswa (NIM) <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="mhs_nim" 
                                inputmode="numeric"
                                x-model="mhs.nim"
                                @input="filterNim($event)"
                                @blur="sentuh.nim = true"
                                maxlength="20"
                                placeholder="Contoh: 2410550049" 
                                :class="(galatMhs('nim') || {{ $errors->has('nim') ? 'true' : 'false' }}) ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border font-mono text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                            <p x-show="galatMhs('nim')" x-text="galatMhs('nim')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                            @error('nim')
                                <p class="mt-1 text-[11px] font-medium text-[#BB080B]">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div :data-field-error="galatMhs('prodi') !== '' || {{ $errors->has('prodi_id') ? 'true' : 'false' }}">
                            <label class="font-bold text-[#191919] block mb-1">
                                Program Studi <span class="text-[#BB080B]">*</span>
                            </label>
                            <select 
                                name="mhs_prodi" 
                                x-model="mhs.prodi"
                                @change="sentuh.prodi = true; $dispatch('prodi-pengaju-berubah', mhs.prodi)"
                                :class="(galatMhs('prodi') || {{ $errors->has('prodi_id') ? 'true' : 'false' }}) ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                                <option value="">-- Pilih Program Studi --</option>
                                @foreach($daftarProdiList as $prodi)
                                    @php $val = is_object($prodi) ? $prodi->id : $prodi; $label = is_object($prodi) ? $prodi->nama : $prodi; @endphp
                                    <option value="{{ $val }}" {{ old('mhs_prodi', old('prodi_id')) == $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p x-show="galatMhs('prodi')" x-text="galatMhs('prodi')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                            @error('prodi_id')
                                <p class="mt-1 text-[11px] font-medium text-[#BB080B]">{{ $message }}</p>
                            @enderror
                        </div>
                        <div :data-field-error="galatMhs('angkatan') !== '' || {{ $errors->has('angkatan') ? 'true' : 'false' }}">
                            <label for="tampilan-angkatan" class="font-bold text-[#191919] block mb-1">
                                Angkatan Masuk <span class="text-[#BB080B]">*</span>
                            </label>
                            <div
                                id="tampilan-angkatan"
                                data-angkatan-dari-nim="true"
                                data-tahun-angkatan="{{ implode(',', $daftarAngkatanList) }}"
                                role="status"
                                aria-live="polite"
                                :class="(galatMhs('angkatan') || {{ $errors->has('angkatan') ? 'true' : 'false' }}) ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]'"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border font-mono tabular-nums text-[#191919]"
                            >
                                <span x-show="mhs.angkatan !== ''" x-text="mhs.angkatan"></span>
                                <span x-show="mhs.angkatan === ''" x-cloak class="font-sans text-[#66625C]">Angkatan Masuk</span>
                            </div>
                            <p x-show="galatMhs('angkatan')" x-text="galatMhs('angkatan')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                            @error('angkatan')
                                <p class="mt-1 text-[11px] font-medium text-[#BB080B]">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div :data-field-error="galatMhs('tempat_lahir') !== '' || {{ $errors->has('tempat_lahir') ? 'true' : 'false' }}">
                            <label class="font-bold text-[#191919] block mb-1">
                                Tempat Lahir <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="mhs_tempat_lahir" 
                                x-model="mhs.tempat_lahir"
                                @input="sentuh.tempat_lahir = true"
                                @blur="sentuh.tempat_lahir = true"
                                placeholder="Contoh: Sumbawa Besar" 
                                :class="(galatMhs('tempat_lahir') || {{ $errors->has('tempat_lahir') ? 'true' : 'false' }}) ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                            <p x-show="galatMhs('tempat_lahir')" x-text="galatMhs('tempat_lahir')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                            @error('tempat_lahir')
                                <p class="mt-1 text-[11px] font-medium text-[#BB080B]">{{ $message }}</p>
                            @enderror
                        </div>
                        <div :data-field-error="galatMhs('tanggal_lahir') !== '' || {{ $errors->has('tanggal_lahir') ? 'true' : 'false' }}">
                            <label class="font-bold text-[#191919] block mb-1">
                                Tanggal Lahir (dd/mm/yyyy) <span class="text-[#BB080B]">*</span>
                            </label>
                            <x-input-tanggal 
                                name="mhs_tanggal_lahir" 
                                placeholder="dd/mm/yyyy"
                                x-model="mhs.tanggal_lahir"
                                @input="mhs.tanggal_lahir = $event.target.value; sentuh.tanggal_lahir = true"
                                @change="mhs.tanggal_lahir = $event.target.value; sentuh.tanggal_lahir = true"
                                @blur="sentuh.tanggal_lahir = true"
                            />
                            <p x-show="galatMhs('tanggal_lahir')" x-text="galatMhs('tanggal_lahir')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                            @error('tanggal_lahir')
                                <p class="mt-1 text-[11px] font-medium text-[#BB080B]">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div :data-field-error="galatMhs('alamat') !== '' || {{ $errors->has('alamat') ? 'true' : 'false' }}">
                        <label class="font-bold text-[#191919] block mb-1">
                            Alamat Tinggal di Sumbawa <span class="text-[#BB080B]">*</span>
                        </label>
                        <input 
                            type="text" 
                            name="mhs_alamat" 
                            x-model="mhs.alamat"
                            @input="sentuh.alamat = true"
                            @blur="sentuh.alamat = true"
                            placeholder="Contoh: Jl. Raya Olat Maras, Dusun Batu Alang, RT 02/RW 01, Desa Pernek, Kec. Moyo Hulu" 
                            :class="(galatMhs('alamat') || {{ $errors->has('alamat') ? 'true' : 'false' }}) ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                        <p x-show="galatMhs('alamat')" x-text="galatMhs('alamat')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                        @error('alamat')
                            <p class="mt-1 text-[11px] font-medium text-[#BB080B]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div :data-field-error="galatMhs('whatsapp') !== '' || {{ $errors->has('no_wa') ? 'true' : 'false' }}">
                        <div class="flex items-center justify-between mb-1">
                            <label class="font-bold text-[#191919]">
                                Nomor WhatsApp Aktif <span class="text-[#BB080B]">*</span>
                            </label>
                            <span class="text-[11px] font-mono tabular-nums" :class="(mhs.waSisa.length >= 10 && mhs.waSisa.length <= 11) ? 'text-[#1E6B37] font-semibold' : 'text-[#66625C]'" x-text="(2 + mhs.waSisa.length) + '/13 digit'"></span>
                        </div>
                        <div class="flex items-stretch gap-2">
                            <div class="min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#E8E5DF] font-mono font-bold text-[#191919] flex items-center justify-center select-none shrink-0">
                                08
                            </div>
                            <input 
                                type="tel" 
                                inputmode="numeric"
                                maxlength="11"
                                x-model="mhs.waSisa"
                                @input="filterWaSisa($event, 'mhs')"
                                @blur="sentuh.whatsapp = true"
                                placeholder="1234567890" 
                                :class="(galatMhs('whatsapp') || {{ $errors->has('no_wa') ? 'true' : 'false' }}) ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border font-mono text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                        </div>
                        <input type="hidden" name="mhs_whatsapp" :value="mhs.waSisa ? '08' + mhs.waSisa : ''">
                        <p x-show="galatMhs('whatsapp')" x-text="galatMhs('whatsapp')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                        @error('no_wa')
                            <p class="mt-1 text-[11px] font-medium text-[#BB080B]">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Foto KTM Opsional -->
                    <div data-field-error="{{ $errors->hasAny(['mhs_foto_ktm', 'foto_ktm', 'berkas']) ? 'true' : 'false' }}">
                        <label class="font-bold text-[#191919] block mb-1">
                            Unggah Foto Kartu Tanda Mahasiswa (KTM) <span class="text-[#66625C] font-normal">(Opsional)</span>
                        </label>
                        <x-unggah-berkas 
                            name="mhs_foto_ktm" 
                            label=""
                            :max-mb="2"
                            bantuan="Format JPG, JPEG, PNG, atau PDF (Maks. 2 MB). Opsional — dapat ditambahkan nanti di halaman Profil."
                            :galat="$errors->first('mhs_foto_ktm') ?: ($errors->first('foto_ktm') ?: $errors->first('berkas'))"
                        />
                    </div>

                    <!-- Pilihan Dosen PA (Opsional), mengikuti prodi yang dipilih di form ini -->
                    <x-pemilih-dosen
                        name="mhs_dosen_pa"
                        id="mhs_dosen_pa"
                        label="Pilihan Dosen Pembimbing Akademik (PA)"
                        :wajib="false"
                        :selected="old('mhs_dosen_pa', old('dosen_pa_id'))"
                        :prodi-id="old('mhs_prodi', old('prodi_id'))"
                        prodi-alpine="mhs.prodi"
                        placeholder="Pilih Dosen PA (Opsional)"
                        bantuan="Daftar mengikuti program studi yang Anda pilih. Lintas prodi menampilkan dosen program studi lain."
                    />
                </div>

                <!-- 2. BIDANG KHUSUS DOSEN -->
                <div x-show="peran === 'dosen'" @if(old('peran', 'mahasiswa') !== 'dosen') x-cloak @endif class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div :data-field-error="galat('nama') !== ''">
                            <label class="font-bold text-[#191919] block mb-1">
                                Nama Lengkap beserta Gelar <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="dosen_nama" 
                                x-model="dosen.nama"
                                @input="sentuh.nama = true"
                                @blur="sentuh.nama = true"
                                placeholder="Contoh: Rodianto, S.Kom., M.Kom" 
                                :class="galat('nama') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                            <p x-show="galat('nama')" x-text="galat('nama')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                        </div>
                        <div :data-field-error="galat('nip') !== ''">
                            <label class="font-bold text-carbon block mb-1">
                                Nomor Induk Dosen Nasional (NIDN) <span class="font-normal text-carbon-muted">(Opsional)</span>
                            </label>
                            <input 
                                type="text" 
                                name="dosen_nidn" 
                                inputmode="numeric"
                                x-model="dosen.nip"
                                @input="filterNip($event)"
                                @blur="sentuh.nip = true"
                                maxlength="20"
                                placeholder="Kosongkan jika belum memiliki NIDN" 
                                :class="galat('nip') ? 'border-milano bg-milano-subtle/20' : 'border-slate-warm bg-carrara/40'"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border font-mono text-carbon focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano"
                            >
                            <p x-show="galat('nip')" x-text="galat('nip')" class="mt-1 text-[11px] font-medium text-milano" x-cloak></p>
                            <p x-show="!galat('nip')" class="mt-0.5 text-[11px] text-carbon-muted">Opsional — hanya angka (maksimal 20 digit). Dapat diisi nanti setelah akun aktif.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div :data-field-error="galat('prodi') !== ''">
                            <label class="font-bold text-[#191919] block mb-1">
                                Program Studi <span class="text-[#BB080B]">*</span>
                            </label>
                            <select 
                                name="dosen_prodi" 
                                x-model="dosen.prodi"
                                @change="sentuh.prodi = true"
                                :class="galat('prodi') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                                <option value="">-- Pilih Program Studi --</option>
                                @foreach($daftarProdiList as $prodi)
                                    @php $val = is_object($prodi) ? $prodi->id : $prodi; $label = is_object($prodi) ? $prodi->nama : $prodi; @endphp
                                    <option value="{{ $val }}" {{ old('dosen_prodi', old('prodi_id')) == $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p x-show="galat('prodi')" x-text="galat('prodi')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                        </div>
                        <div :data-field-error="galat('whatsapp') !== ''">
                            <div class="flex items-center justify-between mb-1">
                                <label class="font-bold text-[#191919]">
                                    Nomor WhatsApp Aktif <span class="text-[#BB080B]">*</span>
                                </label>
                                <span class="text-[11px] font-mono tabular-nums" :class="(dosen.waSisa.length >= 10 && dosen.waSisa.length <= 11) ? 'text-[#1E6B37] font-semibold' : 'text-[#66625C]'" x-text="(2 + dosen.waSisa.length) + '/13 digit'"></span>
                            </div>
                            <div class="flex items-stretch gap-2">
                                <div class="min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#E8E5DF] font-mono font-bold text-[#191919] flex items-center justify-center select-none shrink-0">
                                    08
                                </div>
                                <input 
                                    type="tel" 
                                    inputmode="numeric"
                                    maxlength="11"
                                    x-model="dosen.waSisa"
                                    @input="filterWaSisa($event, 'dosen')"
                                    @blur="sentuh.whatsapp = true"
                                    placeholder="1234567890" 
                                    :class="galat('whatsapp') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border font-mono text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                            </div>
                            <input type="hidden" name="dosen_whatsapp" :value="dosen.waSisa ? '08' + dosen.waSisa : ''">
                            <p x-show="galat('whatsapp')" x-text="galat('whatsapp')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                        </div>
                    </div>

                    <div data-field-error="{{ $errors->hasAny(['dosen_identitas', 'identitas', 'berkas']) ? 'true' : 'false' }}">
                        <label class="font-bold text-[#191919] block mb-1">
                            Bukti Identitas / Kartu Pegawai <span class="text-[#66625C] font-normal">(Opsional)</span>
                        </label>
                        <x-unggah-berkas 
                            name="dosen_identitas" 
                            label=""
                            :max-mb="2"
                            bantuan="Format JPG, JPEG, PNG, atau PDF (Maks. 2 MB)" 
                            :galat="$errors->first('dosen_identitas') ?: ($errors->first('identitas') ?: $errors->first('berkas'))"
                        />
                    </div>
                </div>

                <!-- 3. BIDANG KHUSUS ADMIN FAKULTAS -->
                <div x-show="peran === 'admin_fakultas'" @if(old('peran', 'mahasiswa') !== 'admin_fakultas') x-cloak @endif class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div :data-field-error="galat('nama') !== ''">
                            <label class="font-bold text-[#191919] block mb-1">
                                Nama Lengkap <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="admin_nama" 
                                x-model="admin.nama"
                                @input="sentuh.nama = true"
                                @blur="sentuh.nama = true"
                                placeholder="Sesuai KTP" 
                                :class="galat('nama') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                            <p x-show="galat('nama')" x-text="galat('nama')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                        </div>
                        <div :data-field-error="galat('nip') !== ''">
                            <label class="font-bold text-[#191919] block mb-1">
                                NIP atau NIDN <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="admin_nip" 
                                inputmode="numeric"
                                x-model="admin.nip"
                                @input="filterNip($event)"
                                @blur="sentuh.nip = true"
                                maxlength="20"
                                placeholder="Nomor induk kepegawaian" 
                                :class="galat('nip') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border font-mono text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                            <p x-show="galat('nip')" x-text="galat('nip')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div :data-field-error="galat('jabatan') !== ''">
                            <label class="font-bold text-[#191919] block mb-1">
                                Jabatan Administrasi <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="admin_jabatan" 
                                x-model="admin.jabatan"
                                @input="sentuh.jabatan = true"
                                @blur="sentuh.jabatan = true"
                                placeholder="Contoh: Tata Usaha / Staf Administrasi Akademik" 
                                :class="galat('jabatan') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                            <p x-show="galat('jabatan')" x-text="galat('jabatan')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                        </div>
                        <div :data-field-error="galat('whatsapp') !== ''">
                            <div class="flex items-center justify-between mb-1">
                                <label class="font-bold text-[#191919]">
                                    Nomor WhatsApp Aktif <span class="text-[#BB080B]">*</span>
                                </label>
                                <span class="text-[11px] font-mono tabular-nums" :class="(admin.waSisa.length >= 10 && admin.waSisa.length <= 11) ? 'text-[#1E6B37] font-semibold' : 'text-[#66625C]'" x-text="(2 + admin.waSisa.length) + '/13 digit'"></span>
                            </div>
                            <div class="flex items-stretch gap-2">
                                <div class="min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#E8E5DF] font-mono font-bold text-[#191919] flex items-center justify-center select-none shrink-0">
                                    08
                                </div>
                                <input 
                                    type="tel" 
                                    inputmode="numeric"
                                    maxlength="11"
                                    x-model="admin.waSisa"
                                    @input="filterWaSisa($event, 'admin')"
                                    @blur="sentuh.whatsapp = true"
                                    placeholder="1234567890" 
                                    :class="galat('whatsapp') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border font-mono text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                            </div>
                            <input type="hidden" name="admin_whatsapp" :value="admin.waSisa ? '08' + admin.waSisa : ''">
                            <p x-show="galat('whatsapp')" x-text="galat('whatsapp')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                        </div>
                    </div>

                    <div data-field-error="{{ $errors->hasAny(['admin_sk', 'sk_jabatan', 'berkas']) ? 'true' : 'false' }}">
                        <label class="font-bold text-[#191919] block mb-1">
                            Bukti Identitas / SK Penugasan <span class="text-[#66625C] font-normal">(Disarankan)</span>
                        </label>
                        <x-unggah-berkas 
                            name="admin_sk" 
                            label=""
                            :max-mb="2"
                            bantuan="Format JPG, JPEG, PNG, atau PDF (Maks. 2 MB)" 
                            :galat="$errors->first('admin_sk') ?: ($errors->first('sk_jabatan') ?: $errors->first('berkas'))"
                        />
                    </div>
                </div>

                <!-- 4. BIDANG KHUSUS DEKAN & WAKIL DEKAN -->
                <div x-show="peran === 'dekan' || peran === 'wakil_dekan'" @if(!in_array(old('peran', 'mahasiswa'), ['dekan', 'wakil_dekan'], true)) x-cloak @endif class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div :data-field-error="galat('nama') !== ''">
                            <label class="font-bold text-[#191919] block mb-1">
                                Nama Lengkap beserta Gelar <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="pimpinan_nama" 
                                x-model="pimpinan.nama"
                                @input="sentuh.nama = true"
                                @blur="sentuh.nama = true"
                                placeholder="Contoh: Mietra Anggara, S.T., M.T." 
                                :class="galat('nama') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                            <p x-show="galat('nama')" x-text="galat('nama')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                        </div>
                        <div :data-field-error="galat('nip') !== ''">
                            <label class="font-bold text-[#191919] block mb-1">
                                NIP atau NIDN <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="pimpinan_nip" 
                                inputmode="numeric"
                                x-model="pimpinan.nip"
                                @input="filterNip($event)"
                                @blur="sentuh.nip = true"
                                maxlength="20"
                                placeholder="Nomor induk pegawai/dosen" 
                                :class="galat('nip') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border font-mono text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                            <p x-show="galat('nip')" x-text="galat('nip')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="font-bold text-[#191919] block mb-1">
                                Jabatan Resmi (Terisi Otomatis)
                            </label>
                            <input 
                                type="text" 
                                name="pimpinan_jabatan" 
                                :value="jabatanOtomatis()" 
                                readonly 
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#E8E5DF] text-[#191919] font-medium"
                            >
                        </div>
                        <div :data-field-error="galat('whatsapp') !== ''">
                            <div class="flex items-center justify-between mb-1">
                                <label class="font-bold text-[#191919]">
                                    Nomor WhatsApp Pribadi <span class="text-[#BB080B]">*</span>
                                </label>
                                <span class="text-[11px] font-mono tabular-nums" :class="(pimpinan.waSisa.length >= 10 && pimpinan.waSisa.length <= 11) ? 'text-[#1E6B37] font-semibold' : 'text-[#66625C]'" x-text="(2 + pimpinan.waSisa.length) + '/13 digit'"></span>
                            </div>
                            <div class="flex items-stretch gap-2">
                                <div class="min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#E8E5DF] font-mono font-bold text-[#191919] flex items-center justify-center select-none shrink-0">
                                    08
                                </div>
                                <input 
                                    type="tel" 
                                    inputmode="numeric"
                                    maxlength="11"
                                    x-model="pimpinan.waSisa"
                                    @input="filterWaSisa($event, 'pimpinan')"
                                    @blur="sentuh.whatsapp = true"
                                    placeholder="1234567890" 
                                    :class="galat('whatsapp') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border font-mono text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                            </div>
                            <input type="hidden" name="pimpinan_whatsapp" :value="pimpinan.waSisa ? '08' + pimpinan.waSisa : ''">
                            <p x-show="galat('whatsapp')" x-text="galat('whatsapp')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                        </div>
                    </div>

                    <div data-field-error="{{ $errors->hasAny(['pimpinan_sk', 'sk_jabatan', 'berkas']) ? 'true' : 'false' }}">
                        <label class="font-bold text-[#191919] block mb-1">
                            Salinan SK Pengangkatan Jabatan <span class="text-[#66625C] font-normal">(Disarankan)</span>
                        </label>
                        <x-unggah-berkas 
                            name="pimpinan_sk" 
                            label=""
                            :max-mb="2"
                            bantuan="Format JPG, JPEG, PNG, atau PDF SK Rektor (Maks. 2 MB)" 
                            :galat="$errors->first('pimpinan_sk') ?: ($errors->first('sk_jabatan') ?: $errors->first('berkas'))"
                        />
                    </div>
                </div>

                <!-- 5. BIDANG BERSAMA: SUREL (SEMUA PERAN), KATA SANDI & INDIKATOR KEKUATAN -->
                <div class="pt-4 border-t border-[#C9C5BE] space-y-4">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#BB080B] block">
                        Kredensial Akses Akun
                    </span>

                    <div :data-field-error="galat('email') !== ''">
                        <label class="font-bold text-[#191919] block mb-1">
                            <span x-text="peran === 'mahasiswa' ? 'Alamat Surel (Email) Aktif' : 'Alamat Surel Resmi Kampus'">Alamat Surel Resmi Kampus</span>
                            <span class="text-[#BB080B]">*</span>
                        </label>
                        <input 
                            type="email" 
                            name="email" 
                            x-model="email"
                            @input="sentuh.email = true"
                            @blur="sentuh.email = true"
                            autocomplete="email"
                            :placeholder="peran === 'mahasiswa' ? 'nama@gmail.com' : 'nama@uts.ac.id'" 
                            :class="galat('email') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                        <p x-show="galat('email')" x-text="galat('email')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                        <p x-show="!galat('email') && peran === 'mahasiswa'" class="text-[11px] text-[#66625C] mt-0.5">
                            Email ini dapat dipakai untuk masuk, selain NIM.
                        </p>
                        <p x-show="!galat('email') && peran !== 'mahasiswa'" class="text-[11px] text-[#66625C] mt-0.5">
                            Gunakan surel dengan domain resmi @uts.ac.id untuk percepatan proses verifikasi akun.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div :data-field-error="galat('password') !== ''">
                            <label class="font-bold text-[#191919] block mb-1">
                                Kata Sandi <span class="text-[#BB080B]">*</span>
                            </label>
                            <div class="relative">
                                <input 
                                    type="password" 
                                    :type="tampilPassword ? 'text' : 'password'"
                                    name="password" 
                                    x-model="password" 
                                    @input="sentuh.password = true"
                                    @blur="sentuh.password = true"
                                    minlength="8"
                                    autocomplete="new-password"
                                    placeholder="Minimal 8 karakter" 
                                    :class="galat('password') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                    class="w-full min-h-[44px] pl-3.5 pr-12 py-2.5 rounded-xl border text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                <button 
                                    type="button" 
                                    @click="tampilPassword = !tampilPassword"
                                    class="absolute inset-y-0 right-0 min-w-[44px] min-h-[44px] flex items-center justify-center text-[#66625C] hover:text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] rounded-r-xl"
                                    :aria-label="tampilPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                    :aria-pressed="tampilPassword.toString()"
                                >
                                    <svg x-show="!tampilPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg x-show="tampilPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                </button>
                            </div>
                            <p x-show="galat('password')" x-text="galat('password')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                        </div>

                        <div :data-field-error="galat('password_confirmation') !== ''">
                            <label class="font-bold text-[#191919] block mb-1">
                                Konfirmasi Kata Sandi <span class="text-[#BB080B]">*</span>
                            </label>
                            <div class="relative">
                                <input 
                                    type="password" 
                                    :type="tampilKonfirmasi ? 'text' : 'password'"
                                    name="password_confirmation" 
                                    x-model="passwordConfirmation" 
                                    @input="sentuh.password_confirmation = true"
                                    @blur="sentuh.password_confirmation = true"
                                    autocomplete="new-password"
                                    placeholder="Ulangi kata sandi" 
                                    :class="galat('password_confirmation') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                    class="w-full min-h-[44px] pl-3.5 pr-12 py-2.5 rounded-xl border text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                <button 
                                    type="button" 
                                    @click="tampilKonfirmasi = !tampilKonfirmasi"
                                    class="absolute inset-y-0 right-0 min-w-[44px] min-h-[44px] flex items-center justify-center text-[#66625C] hover:text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] rounded-r-xl"
                                    :aria-label="tampilKonfirmasi ? 'Sembunyikan konfirmasi kata sandi' : 'Tampilkan konfirmasi kata sandi'"
                                    :aria-pressed="tampilKonfirmasi.toString()"
                                >
                                    <svg x-show="!tampilKonfirmasi" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg x-show="tampilKonfirmasi" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                </button>
                            </div>
                            <p x-show="galat('password_confirmation')" x-text="galat('password_confirmation')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                        </div>
                    </div>

                    <!-- Indikator Kekuatan Kata Sandi Dinamis -->
                    <div class="bg-[#F0EDE8]/60 p-3.5 rounded-xl border border-[#C9C5BE] space-y-2">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-semibold text-[#403E3B]">Kekuatan Kata Sandi:</span>
                            <span class="font-bold" :class="warnaKekuatan.split(' ')[1]" x-text="labelKekuatan"></span>
                        </div>
                        <div class="w-full bg-[#E8E5DF] h-2 rounded-full overflow-hidden flex gap-1">
                            <div class="h-full flex-1 rounded-full transition-all duration-300" :class="kekuatanKataSandi >= 1 ? warnaKekuatan.split(' ')[0] : 'bg-transparent'"></div>
                            <div class="h-full flex-1 rounded-full transition-all duration-300" :class="kekuatanKataSandi >= 2 ? warnaKekuatan.split(' ')[0] : 'bg-transparent'"></div>
                            <div class="h-full flex-1 rounded-full transition-all duration-300" :class="kekuatanKataSandi >= 3 ? warnaKekuatan.split(' ')[0] : 'bg-transparent'"></div>
                            <div class="h-full flex-1 rounded-full transition-all duration-300" :class="kekuatanKataSandi >= 4 ? warnaKekuatan.split(' ')[0] : 'bg-transparent'"></div>
                        </div>
                        <p class="text-[10px] text-[#66625C]">
                            Syarat minimal keamanan (<span class="font-semibold text-[#1E6B37]">Kuat</span>): minimal 8 karakter dengan huruf besar, huruf kecil, dan angka. Simbol bersifat opsional.
                        </p>
                    </div>
                </div>

                <!-- Tombol Aksi Formulir (Min 44px) -->
                <div class="pt-4 border-t border-[#C9C5BE] flex items-center justify-between">
                    <button 
                        type="button" 
                        @click="langkah = 1"
                        class="min-h-[44px] px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-[#403E3B] hover:bg-[#E8E5DF] text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        Kembali ke Pilih Peran
                    </button>

                    <button 
                        type="submit" 
                        class="min-h-[44px] px-6 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        Daftar Akun Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            window.formRegistrasi = function () {
                const nimMentah = @json((string) old('mhs_nim', old('nim', '')));
                const nimAngkaAwal = String(nimMentah).replace(/[^0-9]/g, '');
                const angkatanAwal = nimAngkaAwal.length >= 2 ? String(2000 + parseInt(nimAngkaAwal.slice(0, 2), 10)) : '';

                const ekstrakSisaWa = (raw) => {
                    let v = String(raw || '').replace(/[^0-9]/g, '');
                    if (v.startsWith('628')) v = v.slice(3);
                    else if (v.startsWith('08')) v = v.slice(2);
                    else if (v.startsWith('8')) v = v.slice(1);
                    return v.slice(0, 11);
                };

                return {
                    langkah: {{ $errors->any() ? 2 : 1 }},
                    peran: @json(old('peran', 'mahasiswa')),
                    sudahSubmit: false,
                    galatServer: @json($errors->messages()),
                    email: @json(old('email', '')),
                    password: '',
                    passwordConfirmation: '',
                    tampilPassword: false,
                    tampilKonfirmasi: false,
                    kekuatanKataSandi: 0,
                    tahunAngkatanDiterima: @json(array_map('intval', array_values($daftarAngkatanList))),
                    domainEmailDosen: @json((array) config('frs.domain_email_dosen', ['uts.ac.id'])),
                    mhs: {
                        nama: @json(old('mhs_nama', old('nama', ''))),
                        nim: @json(old('mhs_nim', old('nim', ''))),
                        prodi: @json((string) old('mhs_prodi', old('prodi_id', ''))),
                        angkatan: angkatanAwal,
                        tempat_lahir: @json(old('mhs_tempat_lahir', old('tempat_lahir', ''))),
                        tanggal_lahir: @json(old('mhs_tanggal_lahir', old('tanggal_lahir', ''))),
                        alamat: @json(old('mhs_alamat', old('alamat', ''))),
                        waSisa: ekstrakSisaWa(@json(old('mhs_whatsapp', old('no_wa', '')))),
                    },
                    dosen: {
                        nama: @json(old('dosen_nama', old('nama', ''))),
                        nip: @json(old('dosen_nidn', old('nidn', ''))),
                        prodi: @json((string) old('dosen_prodi', old('prodi_id', ''))),
                        waSisa: ekstrakSisaWa(@json(old('dosen_whatsapp', old('no_wa', '')))),
                    },
                    admin: {
                        nama: @json(old('admin_nama', old('nama', ''))),
                        nip: @json(old('admin_nip', old('nip_nidn', ''))),
                        jabatan: @json(old('admin_jabatan', '')),
                        waSisa: ekstrakSisaWa(@json(old('admin_whatsapp', old('no_wa', '')))),
                    },
                    pimpinan: {
                        nama: @json(old('pimpinan_nama', old('nama', ''))),
                        nip: @json(old('pimpinan_nip', old('nip_nidn', ''))),
                        waSisa: ekstrakSisaWa(@json(old('pimpinan_whatsapp', old('no_wa', '')))),
                    },
                    sentuh: {
                        nama: false,
                        nim: false,
                        nip: false,
                        prodi: false,
                        angkatan: false,
                        tempat_lahir: false,
                        tanggal_lahir: false,
                        alamat: false,
                        jabatan: false,
                        whatsapp: false,
                        email: false,
                        password: false,
                        password_confirmation: false,
                    },
                    init() {
                        this.$watch('password', (val) => {
                            this.kekuatanKataSandi = this.hitungKekuatan(val);
                        });
                        this.$watch('peran', (baru, lama) => {
                            Object.keys(this.sentuh).forEach((k) => { this.sentuh[k] = false; });
                            this.sudahSubmit = false;
                            if (lama && this.kelompokUntuk(baru) !== this.kelompokUntuk(lama)) {
                                const slotAktif = {
                                    mhs: 'mhs_foto_ktm',
                                    dosen: 'dosen_identitas',
                                    admin: 'admin_sk',
                                    pimpinan: 'pimpinan_sk',
                                }[this.kelompokUntuk(baru)];
                                this.$dispatch('reset-berkas-lokal', {
                                    names: ['mhs_foto_ktm', 'dosen_identitas', 'admin_sk', 'pimpinan_sk'].filter((n) => n !== slotAktif),
                                });
                            }
                        });
                        @if($errors->any())
                            setTimeout(() => this.gulirKeGalatPertama(), 200);
                        @endif
                    },
                    kelompokUntuk(peranKode) {
                        if (peranKode === 'mahasiswa') return 'mhs';
                        if (peranKode === 'dosen') return 'dosen';
                        if (peranKode === 'admin_fakultas') return 'admin';
                        return 'pimpinan';
                    },
                    get kelompok() {
                        return this.kelompokUntuk(this.peran);
                    },
                    hitungKekuatan(pass) {
                        let skor = 0;
                        if (!pass) return 0;
                        if (pass.length >= 8) skor += 1;
                        if (/[A-Z]/.test(pass) && /[a-z]/.test(pass)) skor += 1;
                        if (/[0-9]/.test(pass)) skor += 1;
                        if (/[^A-Za-z0-9]/.test(pass)) skor += 1;
                        return skor;
                    },
                    get labelKekuatan() {
                        if (!this.password) return 'Belum diisi';
                        if (this.kekuatanKataSandi <= 1) return 'Sangat Lemah';
                        if (this.kekuatanKataSandi === 2) return 'Cukup (Sedang)';
                        if (this.kekuatanKataSandi === 3) return 'Kuat';
                        return 'Sangat Kuat (Aman)';
                    },
                    get warnaKekuatan() {
                        if (!this.password) return 'bg-[#C9C5BE] text-neutral-500';
                        if (this.kekuatanKataSandi <= 1) return 'bg-[#BB080B] text-[#BB080B]';
                        if (this.kekuatanKataSandi === 2) return 'bg-[#945B00] text-[#945B00]';
                        return 'bg-[#1E6B37] text-[#1E6B37]';
                    },
                    filterNim(e) {
                        const bersih = e.target.value.replace(/[^0-9]/g, '').slice(0, 20);
                        e.target.value = bersih;
                        this.mhs.nim = bersih;
                        this.mhs.angkatan = bersih.length >= 2 ? String(2000 + parseInt(bersih.slice(0, 2), 10)) : '';
                        this.sentuh.nim = true;
                        this.sentuh.angkatan = bersih.length >= 2;
                    },
                    filterNip(e) {
                        const bersih = e.target.value.replace(/[^0-9]/g, '').slice(0, 20);
                        e.target.value = bersih;
                        this[this.kelompok].nip = bersih;
                        this.sentuh.nip = true;
                    },
                    filterWaSisa(e, target) {
                        let val = e.target.value.replace(/[^0-9]/g, '');
                        if (val.startsWith('628')) val = val.slice(3);
                        else if (val.startsWith('08')) val = val.slice(2);
                        val = val.slice(0, 11);
                        e.target.value = val;
                        this[target].waSisa = val;
                        this.sentuh.whatsapp = true;
                    },
                    cekTanggalLahir(val) {
                        const teks = (val || '').trim();
                        if (!teks) return 'Tanggal lahir wajib diisi.';
                        let tanggalObj = null;
                        const match = teks.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
                        if (match) {
                            const hari = parseInt(match[1], 10);
                            const bulan = parseInt(match[2], 10);
                            const tahun = parseInt(match[3], 10);
                            const d = new Date(tahun, bulan - 1, hari);
                            if (d.getFullYear() === tahun && d.getMonth() === bulan - 1 && d.getDate() === hari) {
                                tanggalObj = d;
                            }
                        } else if (/^\d{4}-\d{2}-\d{2}$/.test(teks)) {
                            const bagian = teks.split('-').map(Number);
                            const d = new Date(bagian[0], bagian[1] - 1, bagian[2]);
                            if (d.getFullYear() === bagian[0] && d.getMonth() === bagian[1] - 1 && d.getDate() === bagian[2]) {
                                tanggalObj = d;
                            }
                        }
                        if (!tanggalObj) {
                            return 'Format tanggal lahir tidak valid (gunakan dd/mm/yyyy).';
                        }
                        const hariIni = new Date();
                        const batasTermuda = new Date(hariIni.getFullYear() - 15, hariIni.getMonth(), hariIni.getDate());
                        const batasTertua = new Date(hariIni.getFullYear() - 70, hariIni.getMonth(), hariIni.getDate());
                        if (tanggalObj > batasTermuda) {
                            return 'Tanggal lahir tidak logis (usia mahasiswa minimal 15 tahun).';
                        }
                        if (tanggalObj < batasTertua) {
                            return 'Tanggal lahir tidak logis (usia mahasiswa maksimal 70 tahun).';
                        }
                        return '';
                    },
                    /**
                     * Aturan validasi sisi klien (tanpa memperhatikan status sentuh) untuk peran aktif.
                     */
                    galatKlien(field) {
                        const g = this.kelompok;
                        const d = this[g];

                        if (field === 'nama') {
                            const v = (d.nama || '').trim();
                            if (!v) return g === 'dosen' ? 'Nama lengkap beserta gelar wajib diisi.' : 'Nama lengkap wajib diisi.';
                            if (v.length < 3) return 'Nama lengkap minimal 3 karakter.';
                        }
                        if (field === 'nim' && g === 'mhs') {
                            const v = (d.nim || '').trim();
                            if (!v) return 'Nomor Induk Mahasiswa (NIM) wajib diisi.';
                            if (!/^[0-9]+$/.test(v)) return 'NIM hanya boleh berisi angka.';
                            if (v.length < 2) return 'NIM minimal 2 digit karena dua digit awal menentukan angkatan masuk.';
                        }
                        if (field === 'nip' && g !== 'mhs') {
                            const v = (d.nip || '').trim();
                            if (!v) return g === 'dosen' ? '' : 'NIP atau NIDN wajib diisi.';
                            if (!/^[0-9]+$/.test(v)) return 'Hanya boleh angka, maksimal 20 karakter';
                        }
                        if (field === 'prodi' && (g === 'mhs' || g === 'dosen')) {
                            if (!d.prodi) return 'Program studi wajib dipilih.';
                        }
                        if (field === 'jabatan' && g === 'admin') {
                            if (!(d.jabatan || '').trim()) return 'Jabatan struktural wajib diisi.';
                        }
                        if (field === 'angkatan' && g === 'mhs') {
                            const nim = (d.nim || '').trim();
                            if (nim.length < 2) return '';
                            const tahun = parseInt(d.angkatan, 10);
                            if (!tahun || !this.tahunAngkatanDiterima.includes(tahun)) {
                                const terendah = Math.min(...this.tahunAngkatanDiterima);
                                if (tahun && tahun < terendah) {
                                    return 'Angkatan ' + tahun + ' sudah tidak dapat diterima karena sudah melewati masa studi.';
                                }
                                return 'Angkatan ' + (tahun || 'dari NIM') + ' belum termasuk angkatan yang dapat didaftarkan.';
                            }
                        }
                        if (field === 'tempat_lahir' && g === 'mhs') {
                            const v = (d.tempat_lahir || '').trim();
                            if (!v) return 'Tempat lahir wajib diisi.';
                            if (/[0-9]/.test(v)) return 'Tempat lahir tidak boleh mengandung angka.';
                            if (v.length < 2) return 'Tempat lahir minimal 2 karakter.';
                        }
                        if (field === 'tanggal_lahir' && g === 'mhs') {
                            return this.cekTanggalLahir(d.tanggal_lahir);
                        }
                        if (field === 'alamat' && g === 'mhs') {
                            const v = (d.alamat || '').trim();
                            if (!v) return 'Alamat tinggal wajib diisi.';
                            if (v.length < 5) return 'Alamat tinggal minimal 5 karakter.';
                        }
                        if (field === 'whatsapp') {
                            const panjang = (d.waSisa || '').length;
                            if (panjang === 0) return 'Nomor WhatsApp wajib diisi.';
                            if (panjang < 10 || panjang > 11) return 'Nomor WhatsApp wajib diawali 08 dan berjumlah tepat 12–13 digit angka.';
                        }
                        if (field === 'email') {
                            const v = (this.email || '').trim().toLowerCase();
                            if (!v) return 'Alamat surel wajib diisi.';
                            if (!v.includes('@')) return 'Alamat surel harus mengandung tanda @, contoh: nama@gmail.com.';
                            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Format alamat surel tidak valid.';
                            if (g === 'dosen' && Array.isArray(this.domainEmailDosen) && this.domainEmailDosen.length > 0) {
                                const domain = v.split('@')[1] || '';
                                const cocok = this.domainEmailDosen.some((allowed) => {
                                    const d = String(allowed || '').trim().toLowerCase();
                                    return d !== '' && (domain === d || domain.endsWith('.' + d));
                                });
                                if (!cocok) {
                                    return 'Pendaftaran akun dosen wajib menggunakan email resmi kampus (@' + this.domainEmailDosen.join(', @') + ').';
                                }
                            }
                        }
                        if (field === 'password') {
                            if (!this.password) return 'Kata sandi wajib diisi.';
                            if (this.password.length < 8) return 'Kata sandi minimal 8 karakter.';
                            if (!/[A-Z]/.test(this.password) || !/[a-z]/.test(this.password)) {
                                return 'Kata sandi harus mengandung huruf besar dan huruf kecil.';
                            }
                            if (!/[0-9]/.test(this.password)) return 'Kata sandi harus mengandung minimal satu angka.';
                        }
                        if (field === 'password_confirmation') {
                            if (!this.passwordConfirmation) return 'Konfirmasi kata sandi wajib diisi.';
                            if (this.passwordConfirmation !== this.password) return 'Konfirmasi kata sandi tidak cocok.';
                        }
                        return '';
                    },
                    galatSentuh(field) {
                        if (!this.sentuh[field] && !this.sudahSubmit) return '';
                        return this.galatKlien(field);
                    },
                    /**
                     * Galat khusus mahasiswa (galat server mahasiswa ditampilkan lewat blok terpisah di templat).
                     */
                    galatMhs(field) {
                        if (this.peran !== 'mahasiswa') return '';
                        return this.galatSentuh(field);
                    },
                    galatServerUntuk(field) {
                        const peta = {
                            nama: 'nama',
                            email: 'email',
                            nim: 'nim',
                            nip: this.peran === 'dosen' ? 'nidn' : 'nip_nidn',
                            prodi: 'prodi_id',
                            jabatan: 'jabatan_struktural',
                            whatsapp: 'no_wa',
                            password: 'password',
                        };
                        const kunci = peta[field];
                        if (!kunci) return '';
                        const pesan = this.galatServer[kunci];
                        return Array.isArray(pesan) ? (pesan[0] || '') : (pesan || '');
                    },
                    /**
                     * Galat yang ditampilkan di bawah kolom: validasi klien bila kolom sudah disentuh,
                     * selain itu galat dari server (hasil kiriman sebelumnya).
                     */
                    galat(field) {
                        if (this.sentuh[field] || this.sudahSubmit) {
                            return this.galatKlien(field);
                        }
                        return this.galatServerUntuk(field);
                    },
                    daftarFieldWajib() {
                        const sandi = ['password', 'password_confirmation'];
                        switch (this.kelompok) {
                            case 'mhs':
                                return ['nama', 'nim', 'prodi', 'angkatan', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'whatsapp', 'email', ...sandi];
                            case 'dosen':
                                return ['nama', 'nip', 'prodi', 'whatsapp', 'email', ...sandi];
                            case 'admin':
                                return ['nama', 'nip', 'jabatan', 'whatsapp', 'email', ...sandi];
                            default:
                                return ['nama', 'nip', 'whatsapp', 'email', ...sandi];
                        }
                    },
                    gulirKeGalatPertama() {
                        const semua = this.$root.querySelectorAll('[data-field-error="true"]');
                        const pertama = Array.from(semua).find((el) => el.offsetParent !== null);
                        if (pertama) {
                            pertama.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                    },
                    validasiForm(e) {
                        this.sudahSubmit = true;
                        const adaGalat = this.daftarFieldWajib().some((f) => this.galatKlien(f) !== '');
                        if (adaGalat) {
                            e.preventDefault();
                            this.$nextTick(() => this.gulirKeGalatPertama());
                        }
                    },
                    jabatanOtomatis() {
                        if (this.peran === 'dekan') return 'Dekan Fakultas Rekayasa Sistem';
                        if (this.peran === 'wakil_dekan') return 'Wakil Dekan Fakultas Rekayasa Sistem';
                        return '';
                    }
                };
            };
        </script>
    @endpush
</x-layouts.auth>
