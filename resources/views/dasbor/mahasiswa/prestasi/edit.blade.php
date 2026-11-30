<x-layouts.app>
    <x-slot:title>Perbaiki Data Prestasi - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Mahasiswa', 'url' => route('dasbor')],
            ['label' => 'Prestasi Mahasiswa', 'url' => route('dasbor.mahasiswa.prestasi')],
            ['label' => 'Perbaiki Prestasi']
        ]
    </x-slot:breadcrumbs>

    <div class="max-w-4xl mx-auto space-y-6">
        <div class="border-b border-[#C9C5BE] pb-5">
            <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Revisi Data</span>
            <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight mt-1">Perbaiki Data Prestasi</h1>
            <p class="text-xs sm:text-sm text-[#403E3B] mt-1">
                Perbaiki data atau unggah ulang berkas sesuai catatan evaluasi verifikator.
            </p>
        </div>

        @if($prestasi->status === \App\Enums\StatusPrestasi::Ditolak)
            @php
                $penolakanTerakhir = $prestasi->riwayat->where('aksi', 'ditolak')->last();
            @endphp
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                <p class="font-bold">Alasan Penolakan dari Admin Fakultas:</p>
                <p class="text-xs">{{ $penolakanTerakhir?->catatan ?? 'Harap lengkapi dan periksa kembali berkas/isian prestasi Anda.' }}</p>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                <p class="font-bold">Terjadi kendala pada formulir:</p>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form 
            method="POST" 
            action="{{ route('dasbor.mahasiswa.prestasi.update', $prestasi->id) }}" 
            enctype="multipart/form-data"
            class="bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-xs space-y-6"
        >
            @csrf
            @method('PUT')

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
                        value="{{ old('nama_kompetisi', $prestasi->nama_kompetisi) }}" 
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
                        value="{{ old('capaian', $prestasi->capaian) }}" 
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
                        @foreach(\App\Enums\TingkatPrestasi::cases() as $tingkat)
                            <option value="{{ $tingkat->value }}" {{ old('tingkat_prestasi', $prestasi->tingkat_prestasi?->value) === $tingkat->value ? 'selected' : '' }}>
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
                        @foreach(\App\Enums\JenisPrestasi::cases() as $jenis)
                            <option value="{{ $jenis->value }}" {{ old('jenis_prestasi', $prestasi->jenis_prestasi?->value) === $jenis->value ? 'selected' : '' }}>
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
                    required
                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >{{ old('nama_kegiatan', $prestasi->nama_kegiatan) }}</textarea>
            </div>

            <!-- Tanggal & Tempat -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="tanggal_kompetisi" class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-1">
                        Tanggal Kompetisi <span class="text-[#BB080B]">*</span>
                    </label>
                    <input 
                        type="date" 
                        id="tanggal_kompetisi" 
                        name="tanggal_kompetisi" 
                        value="{{ old('tanggal_kompetisi', $prestasi->tanggal_kompetisi?->format('Y-m-d')) }}" 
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
                        value="{{ old('tempat', $prestasi->tempat) }}" 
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
                        value="{{ old('nama_pembimbing', $prestasi->nama_pembimbing) }}" 
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                </div>
                <div>
                    <label for="url_kegiatan" class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-1">
                        Website / Media Sosial
                    </label>
                    <input 
                        type="url" 
                        id="url_kegiatan" 
                        name="url_kegiatan" 
                        value="{{ old('url_kegiatan', $prestasi->url_kegiatan) }}" 
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                </div>
                <div>
                    <label for="nomor_wa" class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-1">
                        Nomor WhatsApp
                    </label>
                    <input 
                        type="text" 
                        id="nomor_wa" 
                        name="nomor_wa" 
                        value="{{ old('nomor_wa', $prestasi->nomor_wa) }}" 
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                </div>
            </div>

            <!-- Slot Berkas Unggahan -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4 border-t border-[#C9C5BE]">
                <div class="space-y-1.5">
                    <label for="sertifikat" class="block text-xs font-bold text-[#191919] uppercase tracking-wider">
                        Sertifikat / Piagam (Opsional jika tidak ganti)
                    </label>
                    <p class="text-[11px] text-[#66625C]">
                        Berkas saat ini: 
                        @if($prestasi->sertifikat)
                            <a href="{{ route('berkas.lihat', $prestasi->berkas_sertifikat_id) }}" target="_blank" class="text-[#BB080B] font-bold hover:underline">
                                {{ $prestasi->sertifikat->nama_asli }}
                            </a>
                        @else
                            -
                        @endif
                    </p>
                    <input 
                        type="file" 
                        id="sertifikat" 
                        name="sertifikat" 
                        accept=".pdf,.jpg,.jpeg,.png"
                        class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#E8E5DF] file:text-[#191919] hover:file:bg-[#C9C5BE]"
                    >
                </div>

                <div class="space-y-1.5">
                    <label for="dokumentasi" class="block text-xs font-bold text-[#191919] uppercase tracking-wider">
                        Foto Dokumentasi (Opsional)
                    </label>
                    <p class="text-[11px] text-[#66625C]">
                        Berkas saat ini: 
                        @if($prestasi->dokumentasi)
                            <a href="{{ route('berkas.lihat', $prestasi->berkas_dokumentasi_id) }}" target="_blank" class="text-[#BB080B] font-bold hover:underline">
                                {{ $prestasi->dokumentasi->nama_asli }}
                            </a>
                        @else
                            (Belum ada)
                        @endif
                    </p>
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
                    Simpan Perbaikan & Ajukan Ulang
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
