<x-layouts.app>
    <x-slot:title>Ajukan Prestasi Mahasiswa Baru - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Mahasiswa', 'url' => route('dasbor')],
            ['label' => 'Prestasi Mahasiswa', 'url' => route('dasbor.mahasiswa.prestasi')],
            ['label' => 'Ajukan Prestasi Baru']
        ]
    </x-slot:breadcrumbs>

    <div class="max-w-4xl mx-auto space-y-6">
        <div class="border-b border-[#C9C5BE] pb-5">
            <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Formulir Pelaporan</span>
            <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight mt-1">Ajukan Pencatatan Prestasi</h1>
            <p class="text-xs sm:text-sm text-[#403E3B] mt-1">
                Lengkapi rincian capaian kejuaraan atau rekognisi ilmiah beserta berkas piagam penghargaan resmi.
            </p>
        </div>

        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                <p class="font-bold">Terjadi kendala pada pengisian formulir:</p>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form 
            method="POST" 
            action="{{ route('dasbor.mahasiswa.prestasi.store') }}" 
            enctype="multipart/form-data"
            class="bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-xs space-y-6"
        >
            @csrf

            <!-- Program Studi (Read-only / Terbaca dari Profil) -->
            <div>
                <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-1">Program Studi</label>
                <input 
                    type="text" 
                    value="{{ auth()->user()->profilMahasiswa?->prodi?->nama ?? 'Program Studi FRS' }}" 
                    disabled 
                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/60 text-xs font-medium text-[#403E3B]"
                >
            </div>

            <!-- Nama Kompetisi & Capaian -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="nama_kompetisi" class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-1">
                        Nama Kompetisi / Lomba <span class="text-[#BB080B]">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="nama_kompetisi" 
                        name="nama_kompetisi" 
                        value="{{ old('nama_kompetisi') }}" 
                        placeholder="Contoh: SEMINAR NASIONAL SINERGI 2026"
                        required 
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                </div>
                <div>
                    <label for="capaian" class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-1">
                        Capaian / Gelar Prestasi <span class="text-[#BB080B]">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="capaian" 
                        name="capaian" 
                        value="{{ old('capaian') }}" 
                        placeholder="Contoh: Juara 1 / Presentasi Pemakalah Terbaik / Medali Emas"
                        required 
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                </div>
            </div>

            <!-- Tingkat & Jenis Prestasi -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="tingkat_prestasi" class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-1">
                        Tingkat Kejuaraan <span class="text-[#BB080B]">*</span>
                    </label>
                    <select 
                        id="tingkat_prestasi" 
                        name="tingkat_prestasi" 
                        required 
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <option value="">-- Pilih Tingkat --</option>
                        @foreach(\App\Enums\TingkatPrestasi::cases() as $tingkat)
                            <option value="{{ $tingkat->value }}" {{ old('tingkat_prestasi') === $tingkat->value ? 'selected' : '' }}>
                                {{ $tingkat->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="jenis_prestasi" class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-1">
                        Bidang / Jenis Prestasi <span class="text-[#BB080B]">*</span>
                    </label>
                    <select 
                        id="jenis_prestasi" 
                        name="jenis_prestasi" 
                        required 
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <option value="">-- Pilih Bidang --</option>
                        @foreach(\App\Enums\JenisPrestasi::cases() as $jenis)
                            <option value="{{ $jenis->value }}" {{ old('jenis_prestasi') === $jenis->value ? 'selected' : '' }}>
                                {{ $jenis->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Nama Lengkap Kegiatan -->
            <div>
                <label for="nama_kegiatan" class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-1">
                    Nama / Judul Lengkap Kegiatan <span class="text-[#BB080B]">*</span>
                </label>
                <textarea 
                    id="nama_kegiatan" 
                    name="nama_kegiatan" 
                    rows="2"
                    placeholder="Contoh: Seminar Nasional SINERGI Perkuat Kolaborasi Riset Multidisiplin Menuju Indonesia Emas 2045"
                    required
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >{{ old('nama_kegiatan') }}</textarea>
            </div>

            <!-- Tanggal & Tempat -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="tanggal_kompetisi" class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-1">
                        Tanggal Kompetisi / Penerimaan <span class="text-[#BB080B]">*</span>
                    </label>
                    <input 
                        type="date" 
                        id="tanggal_kompetisi" 
                        name="tanggal_kompetisi" 
                        value="{{ old('tanggal_kompetisi') }}" 
                        required 
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                </div>
                <div>
                    <label for="tempat" class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-1">
                        Tempat / Kota Pelaksanaan
                    </label>
                    <input 
                        type="text" 
                        id="tempat" 
                        name="tempat" 
                        value="{{ old('tempat') }}" 
                        placeholder="Contoh: Sumbawa / Daring (Online)"
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                </div>
            </div>

            <!-- Dosen Pembimbing, URL, No WhatsApp -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="nama_pembimbing" class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-1">
                        Nama Dosen Pembimbing
                    </label>
                    <input 
                        type="text" 
                        id="nama_pembimbing" 
                        name="nama_pembimbing" 
                        value="{{ old('nama_pembimbing') }}" 
                        placeholder="Contoh: Shinta Esabella, S.T., M.TI"
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                </div>
                <div>
                    <label for="url_kegiatan" class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-1">
                        Website / Media Sosial Kegiatan
                    </label>
                    <input 
                        type="url" 
                        id="url_kegiatan" 
                        name="url_kegiatan" 
                        value="{{ old('url_kegiatan') }}" 
                        placeholder="https://..."
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                </div>
                <div>
                    <label for="nomor_wa" class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-1">
                        Nomor WhatsApp Pemohon
                    </label>
                    <input 
                        type="text" 
                        id="nomor_wa" 
                        name="nomor_wa" 
                        value="{{ old('nomor_wa', auth()->user()->profilMahasiswa?->no_hp) }}" 
                        placeholder="08..."
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                </div>
            </div>

            <!-- Slot Berkas Unggahan -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4 border-t border-[#C9C5BE]">
                <div class="space-y-1.5">
                    <label for="sertifikat" class="block text-xs font-bold text-[#191919] uppercase tracking-wider">
                        Sertifikat / Piagam Penghargaan <span class="text-[#BB080B]">*</span>
                    </label>
                    <p class="text-[11px] text-[#66625C]">Pindaian bukti sertifikat asli. Format: PDF, JPG, PNG (Maks 2 MB).</p>
                    <input 
                        type="file" 
                        id="sertifikat" 
                        name="sertifikat" 
                        accept=".pdf,.jpg,.jpeg,.png"
                        required 
                        class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#E8E5DF] file:text-[#191919] hover:file:bg-[#C9C5BE]"
                    >
                </div>

                <div class="space-y-1.5">
                    <label for="dokumentasi" class="block text-xs font-bold text-[#191919] uppercase tracking-wider">
                        Foto Dokumentasi Kegiatan (Opsional)
                    </label>
                    <p class="text-[11px] text-[#66625C]">Foto saat penyerahan piala/medali atau suasana lomba. Maks 2 MB.</p>
                    <input 
                        type="file" 
                        id="dokumentasi" 
                        name="dokumentasi" 
                        accept=".pdf,.jpg,.jpeg,.png"
                        class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#E8E5DF] file:text-[#191919] hover:file:bg-[#C9C5BE]"
                    >
                </div>
            </div>

            <!-- Tombol Aksi -->
            <div class="flex items-center justify-end gap-3 pt-6 border-t border-[#C9C5BE]">
                <a 
                    href="{{ route('dasbor.mahasiswa.prestasi') }}"
                    class="min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-xs font-bold text-[#403E3B] hover:bg-[#F0EDE8] transition-colors"
                >
                    Batal
                </a>
                <button 
                    type="submit"
                    class="min-h-[44px] inline-flex items-center justify-center px-6 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#9B0709] transition-all shadow-xs"
                >
                    Kirim Pengajuan Prestasi
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
