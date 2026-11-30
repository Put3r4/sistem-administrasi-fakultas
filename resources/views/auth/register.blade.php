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

            @if($errors->any())
                <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] space-y-1.5 text-xs text-[#BB080B]">
                    <div class="font-bold flex items-center gap-1.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>Mohon periksa kembali formulir Anda. Terdapat beberapa kesalahan pengisian:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 pl-1 font-medium text-neutral-800">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Form Registrasi -->
            <form 
                action="{{ route('register.submit') }}" 
                method="POST" 
                enctype="multipart/form-data" 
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
                                @change="sentuh.prodi = true"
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
                            <label class="font-bold text-[#191919] block mb-1">
                                Angkatan Masuk <span class="text-[#BB080B]">*</span>
                            </label>
                            <select 
                                name="mhs_angkatan" 
                                x-model="mhs.angkatan"
                                @change="sentuh.angkatan = true"
                                :class="(galatMhs('angkatan') || {{ $errors->has('angkatan') ? 'true' : 'false' }}) ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                                <option value="">-- Pilih Angkatan Masuk --</option>
                                @foreach([2026, 2025, 2024, 2023, 2022, 2021, 2020] as $tahun)
                                    <option value="{{ $tahun }}" {{ old('mhs_angkatan', old('angkatan')) == $tahun ? 'selected' : '' }}>{{ $tahun }}</option>
                                @endforeach
                            </select>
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
                    <div>
                        <label class="font-bold text-[#191919] block mb-1">
                            Unggah Foto Kartu Tanda Mahasiswa (KTM) <span class="text-[#66625C] font-normal">(Opsional)</span>
                        </label>
                        <x-unggah-berkas 
                            name="mhs_foto_ktm" 
                            label=""
                            bantuan="Format JPG, JPEG, PNG, atau PDF (Maks. 10 MB). Opsional — dapat ditambahkan nanti di halaman Profil."
                            :galat="$errors->first('mhs_foto_ktm') ?: $errors->first('foto_ktm')"
                        />
                    </div>

                    <!-- Pilihan Dosen PA (Opsional) -->
                    <div>
                        <label class="font-bold text-[#191919] block mb-1">
                            Pilihan Dosen Pembimbing Akademik (PA) <span class="text-[#66625C] font-normal">(Opsional)</span>
                        </label>
                        <select 
                            name="mhs_dosen_pa" 
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                            <option value="">-- Pilih Dosen PA (Opsional) --</option>
                            @if(isset($daftarDosenPa))
                                @foreach($daftarDosenPa as $dosen)
                                    <option value="{{ $dosen->id }}" {{ old('mhs_dosen_pa', old('dosen_pa_id')) == $dosen->id ? 'selected' : '' }}>
                                        {{ $dosen->nama }} ({{ $dosen->profilDosen?->prodi?->nama ?? 'Dosen FRS' }})
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>

                <!-- 2. BIDANG KHUSUS DOSEN -->
                <div x-show="peran === 'dosen'" @if(old('peran', 'mahasiswa') !== 'dosen') x-cloak @endif class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="font-bold text-[#191919] block mb-1">
                                Nama Lengkap beserta Gelar <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="dosen_nama" 
                                value="{{ old('dosen_nama') }}"
                                placeholder="Contoh: Rodianto, S.Kom., M.Kom" 
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                        </div>
                        <div>
                            <label class="font-bold text-[#191919] block mb-1">
                                Nomor Induk Dosen Nasional (NIDN) <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="dosen_nidn" 
                                value="{{ old('dosen_nidn') }}"
                                inputmode="numeric"
                                maxlength="20"
                                placeholder="Contoh: 0807039002" 
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 font-mono text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="font-bold text-[#191919] block mb-1">
                                Program Studi Homebase <span class="text-[#BB080B]">*</span>
                            </label>
                            <select 
                                name="dosen_prodi" 
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                                <option value="">-- Pilih Program Studi --</option>
                                @foreach($daftarProdiList as $prodi)
                                    @php $val = is_object($prodi) ? $prodi->id : $prodi; $label = is_object($prodi) ? $prodi->nama : $prodi; @endphp
                                    <option value="{{ $val }}" {{ old('dosen_prodi', old('prodi_id')) == $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="font-bold text-[#191919]">
                                    Nomor WhatsApp Aktif <span class="text-[#BB080B]">*</span>
                                </label>
                                <span class="text-[11px] font-mono tabular-nums" :class="(dosenWaSisa.length >= 10 && dosenWaSisa.length <= 11) ? 'text-[#1E6B37] font-semibold' : 'text-[#66625C]'" x-text="(2 + dosenWaSisa.length) + '/13 digit'"></span>
                            </div>
                            <div class="flex items-stretch gap-2">
                                <div class="min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#E8E5DF] font-mono font-bold text-[#191919] flex items-center justify-center select-none shrink-0">
                                    08
                                </div>
                                <input 
                                    type="tel" 
                                    inputmode="numeric"
                                    maxlength="11"
                                    x-model="dosenWaSisa"
                                    @input="filterWaSisa($event, 'dosen')"
                                    placeholder="1234567890" 
                                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 font-mono text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                            </div>
                            <input type="hidden" name="dosen_whatsapp" :value="dosenWaSisa ? '08' + dosenWaSisa : ''">
                        </div>
                    </div>

                    <div>
                        <label class="font-bold text-[#191919] block mb-1">
                            Bukti Identitas / Kartu Pegawai <span class="text-[#66625C] font-normal">(Opsional)</span>
                        </label>
                        <x-unggah-berkas 
                            name="dosen_identitas" 
                            label=""
                            bantuan="Format JPG, JPEG, PNG, atau PDF (Maks. 10 MB)" 
                        />
                    </div>
                </div>

                <!-- 3. BIDANG KHUSUS ADMIN FAKULTAS -->
                <div x-show="peran === 'admin_fakultas'" @if(old('peran', 'mahasiswa') !== 'admin_fakultas') x-cloak @endif class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="font-bold text-[#191919] block mb-1">
                                Nama Lengkap <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="admin_nama" 
                                value="{{ old('admin_nama') }}"
                                placeholder="Sesuai KTP" 
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                        </div>
                        <div>
                            <label class="font-bold text-[#191919] block mb-1">
                                NIP atau NIDN <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="admin_nip" 
                                value="{{ old('admin_nip') }}"
                                inputmode="numeric"
                                maxlength="20"
                                placeholder="Nomor induk kepegawaian" 
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 font-mono text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="font-bold text-[#191919] block mb-1">
                                Jabatan Administrasi <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="admin_jabatan" 
                                value="{{ old('admin_jabatan') }}"
                                placeholder="Contoh: Tata Usaha / Staf Administrasi Akademik" 
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="font-bold text-[#191919]">
                                    Nomor WhatsApp Aktif <span class="text-[#BB080B]">*</span>
                                </label>
                                <span class="text-[11px] font-mono tabular-nums" :class="(adminWaSisa.length >= 10 && adminWaSisa.length <= 11) ? 'text-[#1E6B37] font-semibold' : 'text-[#66625C]'" x-text="(2 + adminWaSisa.length) + '/13 digit'"></span>
                            </div>
                            <div class="flex items-stretch gap-2">
                                <div class="min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#E8E5DF] font-mono font-bold text-[#191919] flex items-center justify-center select-none shrink-0">
                                    08
                                </div>
                                <input 
                                    type="tel" 
                                    inputmode="numeric"
                                    maxlength="11"
                                    x-model="adminWaSisa"
                                    @input="filterWaSisa($event, 'admin')"
                                    placeholder="1234567890" 
                                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 font-mono text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                            </div>
                            <input type="hidden" name="admin_whatsapp" :value="adminWaSisa ? '08' + adminWaSisa : ''">
                        </div>
                    </div>

                    <div>
                        <label class="font-bold text-[#191919] block mb-1">
                            Bukti Identitas / SK Penugasan <span class="text-[#66625C] font-normal">(Disarankan)</span>
                        </label>
                        <x-unggah-berkas 
                            name="admin_sk" 
                            label=""
                            bantuan="Format JPG, JPEG, PNG, atau PDF (Maks. 10 MB)" 
                        />
                    </div>
                </div>

                <!-- 4. BIDANG KHUSUS DEKAN & WAKIL DEKAN -->
                <div x-show="peran === 'dekan' || peran === 'wakil_dekan'" @if(!in_array(old('peran', 'mahasiswa'), ['dekan', 'wakil_dekan'], true)) x-cloak @endif class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="font-bold text-[#191919] block mb-1">
                                Nama Lengkap beserta Gelar <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="pimpinan_nama" 
                                value="{{ old('pimpinan_nama') }}"
                                placeholder="Contoh: Mietra Anggara, S.T., M.T." 
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                        </div>
                        <div>
                            <label class="font-bold text-[#191919] block mb-1">
                                NIP atau NIDN <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="pimpinan_nip" 
                                value="{{ old('pimpinan_nip') }}"
                                inputmode="numeric"
                                maxlength="20"
                                placeholder="Nomor induk pegawai/dosen" 
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 font-mono text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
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
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="font-bold text-[#191919]">
                                    Nomor WhatsApp Pribadi <span class="text-[#BB080B]">*</span>
                                </label>
                                <span class="text-[11px] font-mono tabular-nums" :class="(pimpinanWaSisa.length >= 10 && pimpinanWaSisa.length <= 11) ? 'text-[#1E6B37] font-semibold' : 'text-[#66625C]'" x-text="(2 + pimpinanWaSisa.length) + '/13 digit'"></span>
                            </div>
                            <div class="flex items-stretch gap-2">
                                <div class="min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#E8E5DF] font-mono font-bold text-[#191919] flex items-center justify-center select-none shrink-0">
                                    08
                                </div>
                                <input 
                                    type="tel" 
                                    inputmode="numeric"
                                    maxlength="11"
                                    x-model="pimpinanWaSisa"
                                    @input="filterWaSisa($event, 'pimpinan')"
                                    placeholder="1234567890" 
                                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 font-mono text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                            </div>
                            <input type="hidden" name="pimpinan_whatsapp" :value="pimpinanWaSisa ? '08' + pimpinanWaSisa : ''">
                        </div>
                    </div>

                    <div>
                        <label class="font-bold text-[#191919] block mb-1">
                            Salinan SK Pengangkatan Jabatan <span class="text-[#66625C] font-normal">(Disarankan)</span>
                        </label>
                        <x-unggah-berkas 
                            name="pimpinan_sk" 
                            label=""
                            bantuan="Format PDF SK Rektor (Maks. 10 MB)" 
                        />
                    </div>
                </div>

                <!-- 5. BIDANG BERSAMA: SUREL (NON-MAHASISWA), KATA SANDI & INDIKATOR KEKUATAN -->
                <div class="pt-4 border-t border-[#C9C5BE] space-y-4">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#BB080B] block" x-text="peran === 'mahasiswa' ? 'Kata Sandi Akun' : 'Kredensial Akses Akun'">
                        Kredensial Akses Akun
                    </span>

                    <div x-show="peran !== 'mahasiswa'" @if(old('peran', 'mahasiswa') === 'mahasiswa') x-cloak @endif>
                        <label class="font-bold text-[#191919] block mb-1">
                            Alamat Surel Resmi Kampus <span class="text-[#BB080B]">*</span>
                        </label>
                        <input 
                            type="email" 
                            name="email" 
                            value="{{ old('email') }}"
                            :disabled="peran === 'mahasiswa'"
                            :required="peran !== 'mahasiswa'"
                            placeholder="nama@uts.ac.id" 
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                        <p class="text-[11px] text-[#66625C] mt-0.5">
                            Gunakan surel dengan domain resmi @uts.ac.id untuk percepatan proses verifikasi akun.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div :data-field-error="galatMhs('password') !== '' || {{ $errors->has('password') ? 'true' : 'false' }}">
                            <label class="font-bold text-[#191919] block mb-1">
                                Kata Sandi <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="password" 
                                name="password" 
                                x-model="password" 
                                @input="sentuh.password = true"
                                @blur="sentuh.password = true"
                                required 
                                minlength="8"
                                placeholder="Minimal 8 karakter" 
                                :class="(galatMhs('password') || {{ $errors->has('password') ? 'true' : 'false' }}) ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                            <p x-show="galatMhs('password')" x-text="galatMhs('password')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
                            @error('password')
                                <p class="mt-1 text-[11px] font-medium text-[#BB080B]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div :data-field-error="galatMhs('password_confirmation') !== ''">
                            <label class="font-bold text-[#191919] block mb-1">
                                Konfirmasi Kata Sandi <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                type="password" 
                                name="password_confirmation" 
                                x-model="passwordConfirmation" 
                                @input="sentuh.password_confirmation = true"
                                @blur="sentuh.password_confirmation = true"
                                required 
                                placeholder="Ulangi kata sandi" 
                                :class="galatMhs('password_confirmation') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40'"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                            <p x-show="galatMhs('password_confirmation')" x-text="galatMhs('password_confirmation')" class="mt-1 text-[11px] font-medium text-[#BB080B]" x-cloak></p>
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
                    password: '',
                    passwordConfirmation: '',
                    kekuatanKataSandi: 0,
                    dosenWaSisa: ekstrakSisaWa(@json(old('dosen_whatsapp', old('no_wa', '')))),
                    adminWaSisa: ekstrakSisaWa(@json(old('admin_whatsapp', old('no_wa', '')))),
                    pimpinanWaSisa: ekstrakSisaWa(@json(old('pimpinan_whatsapp', old('no_wa', '')))),
                    mhs: {
                        nama: @json(old('mhs_nama', old('nama', ''))),
                        nim: @json(old('mhs_nim', old('nim', ''))),
                        prodi: @json((string) old('mhs_prodi', old('prodi_id', ''))),
                        angkatan: @json((string) old('mhs_angkatan', old('angkatan', ''))),
                        tempat_lahir: @json(old('mhs_tempat_lahir', old('tempat_lahir', ''))),
                        tanggal_lahir: @json(old('mhs_tanggal_lahir', old('tanggal_lahir', ''))),
                        alamat: @json(old('mhs_alamat', old('alamat', ''))),
                        waSisa: ekstrakSisaWa(@json(old('mhs_whatsapp', old('no_wa', '')))),
                    },
                    sentuh: {
                        nama: false,
                        nim: false,
                        prodi: false,
                        angkatan: false,
                        tempat_lahir: false,
                        tanggal_lahir: false,
                        alamat: false,
                        whatsapp: false,
                        password: false,
                        password_confirmation: false,
                    },
                    init() {
                        this.$watch('password', (val) => {
                            this.kekuatanKataSandi = this.hitungKekuatan(val);
                        });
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
                        this.sentuh.nim = true;
                    },
                    filterWaSisa(e, target) {
                        let val = e.target.value.replace(/[^0-9]/g, '');
                        if (val.startsWith('628')) val = val.slice(3);
                        else if (val.startsWith('08')) val = val.slice(2);
                        val = val.slice(0, 11);
                        e.target.value = val;
                        if (target === 'mhs') {
                            this.mhs.waSisa = val;
                            this.sentuh.whatsapp = true;
                        } else if (target === 'dosen') {
                            this.dosenWaSisa = val;
                        } else if (target === 'admin') {
                            this.adminWaSisa = val;
                        } else if (target === 'pimpinan') {
                            this.pimpinanWaSisa = val;
                        }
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
                    galatMhs(field) {
                        if (this.peran !== 'mahasiswa') return '';
                        if (!this.sentuh[field] && !this.sudahSubmit) return '';
                        if (field === 'nama') {
                            const v = (this.mhs.nama || '').trim();
                            if (!v) return 'Nama lengkap wajib diisi.';
                            if (v.length < 3) return 'Nama lengkap minimal 3 karakter.';
                        }
                        if (field === 'nim') {
                            const v = (this.mhs.nim || '').trim();
                            if (!v) return 'Nomor Induk Mahasiswa (NIM) wajib diisi.';
                            if (!/^[0-9]+$/.test(v)) return 'NIM hanya boleh berisi angka.';
                        }
                        if (field === 'prodi') {
                            if (!this.mhs.prodi) return 'Program studi wajib dipilih.';
                        }
                        if (field === 'angkatan') {
                            if (!this.mhs.angkatan) return 'Angkatan masuk wajib dipilih.';
                        }
                        if (field === 'tempat_lahir') {
                            const v = (this.mhs.tempat_lahir || '').trim();
                            if (!v) return 'Tempat lahir wajib diisi.';
                            if (/[0-9]/.test(v)) return 'Tempat lahir tidak boleh mengandung angka.';
                            if (v.length < 2) return 'Tempat lahir minimal 2 karakter.';
                        }
                        if (field === 'tanggal_lahir') {
                            return this.cekTanggalLahir(this.mhs.tanggal_lahir);
                        }
                        if (field === 'alamat') {
                            const v = (this.mhs.alamat || '').trim();
                            if (!v) return 'Alamat tinggal wajib diisi.';
                            if (v.length < 5) return 'Alamat tinggal minimal 5 karakter.';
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
                    validasiForm(e) {
                        if (this.peran !== 'mahasiswa') return;
                        this.sudahSubmit = true;
                        const daftarField = ['nama', 'nim', 'prodi', 'angkatan', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'password', 'password_confirmation'];
                        const adaGalat = daftarField.some((f) => this.galatMhs(f) !== '');
                        if (adaGalat) {
                            e.preventDefault();
                            this.$nextTick(() => {
                                const pertama = this.$el.querySelector('[data-field-error="true"]');
                                if (pertama) {
                                    pertama.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                }
                            });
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
