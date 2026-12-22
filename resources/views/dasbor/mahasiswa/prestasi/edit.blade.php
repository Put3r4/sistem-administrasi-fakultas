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
        </div>

        @php
            $riwayatPenolakanPrestasi = $prestasi->riwayat
                ->filter(fn ($r) => in_array($r->aksi, ['ditolak', 'dibatalkan'], true))
                ->sortByDesc('id')
                ->values();
        @endphp

        @if($riwayatPenolakanPrestasi->isNotEmpty() || $prestasi->status === \App\Enums\StatusPrestasi::Ditolak)
            @php
                $penolakanTerbaru = $riwayatPenolakanPrestasi->first();
            @endphp
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-bold">Catatan Penolakan / Evaluasi Verifikator:</p>
                    @if($riwayatPenolakanPrestasi->count() > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">
                            {{ $riwayatPenolakanPrestasi->count() }} Riwayat
                        </span>
                    @endif
                </div>
                <p class="text-xs font-medium text-[#191919] bg-white/90 p-3 rounded-lg border border-rose-200">
                    {{ $penolakanTerbaru?->catatan ?? 'Harap lengkapi dan periksa kembali berkas/isian prestasi Anda.' }}
                </p>

                @if($riwayatPenolakanPrestasi->count() > 1)
                    <div class="space-y-1.5 pt-1 border-t border-rose-200/80">
                        <p class="font-bold text-[11px] uppercase tracking-wider text-rose-900">Riwayat Penolakan Sebelumnya:</p>
                        @foreach($riwayatPenolakanPrestasi->slice(1) as $idx => $itemTolak)
                            <div class="p-2.5 rounded-lg bg-white/80 border border-rose-200 space-y-0.5">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-rose-900">
                                    <span class="font-semibold">
                                        {{ ucfirst($itemTolak->aksi) }} #{{ $riwayatPenolakanPrestasi->count() - ($idx) }}
                                        &middot; {{ $itemTolak->aktor?->nama ?? $itemTolak->aktor?->name ?? 'Verifikator' }}
                                    </span>
                                    <span class="font-mono tabular-nums text-neutral-500">
                                        {{ $itemTolak->waktu?->setTimezone('Asia/Makassar')->format('d/m/Y · H.i') }} WITA
                                    </span>
                                </div>
                                <p class="text-[#191919]">{{ $itemTolak->catatan ?: '-' }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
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
                        type="text" 
                        id="tanggal_kompetisi" 
                        name="tanggal_kompetisi" 
                        value="{{ old('tanggal_kompetisi', $prestasi->tanggal_kompetisi?->format('Y-m-d')) }}" 
                        x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el)"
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
                    <x-pemilih-dosen
                        name="dosen_pembimbing_id"
                        id="dosen_pembimbing_id"
                        label="Nama Dosen Pembimbing"
                        :wajib="false"
                        :selected="old('dosen_pembimbing_id', $prestasi->dosen_pembimbing_id)"
                        :prodi-id="auth()->user()?->profilMahasiswa?->prodi_id"
                        placeholder="Pilih dosen pembimbing"
                    />
                    @if($prestasi->nama_pembimbing && ! $prestasi->dosen_pembimbing_id)
                        <p class="mt-1.5 text-[11px] text-neutral-600">
                            Pembimbing tercatat sebelumnya: {{ $prestasi->nama_pembimbing }}. Pilih ulang dari daftar jika ingin memperbarui.
                        </p>
                    @endif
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
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4 border-t border-slate-warm">
                <div class="space-y-2">
                    <label for="sertifikat" class="block text-xs font-bold text-carbon uppercase tracking-wider">
                        Sertifikat / Piagam (Opsional jika tidak ganti)
                    </label>
                    @if($prestasi->sertifikat)
                        <div class="space-y-2 rounded-md border border-slate-warm bg-carrara/50 p-3 text-xs">
                            <p class="text-carbon-muted">
                                Berkas saat ini: <span class="font-medium text-carbon break-all">{{ $prestasi->sertifikat->nama_asli }}</span>
                            </p>
                            <x-aksi-berkas
                                :lihat-url="route('berkas.lihat', $prestasi->berkas_sertifikat_id)"
                                :unduh-url="route('berkas.unduh', $prestasi->berkas_sertifikat_id)"
                                label-lihat="Lihat Berkas"
                            />
                        </div>
                    @else
                        <p class="text-xs text-carbon-muted">Berkas saat ini: -</p>
                    @endif
                    <input 
                        type="file" 
                        id="sertifikat" 
                        name="sertifikat" 
                        accept=".pdf,.jpg,.jpeg,.png"
                        class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-warm text-xs text-carbon file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-chalk file:text-carbon hover:file:bg-slate-warm"
                    >
                </div>

                <div class="space-y-2">
                    <label for="dokumentasi" class="block text-xs font-bold text-carbon uppercase tracking-wider">
                        Foto Dokumentasi (Opsional)
                    </label>
                    @if($prestasi->dokumentasi)
                        <div class="space-y-2 rounded-md border border-slate-warm bg-carrara/50 p-3 text-xs">
                            <p class="text-carbon-muted">
                                Berkas saat ini: <span class="font-medium text-carbon break-all">{{ $prestasi->dokumentasi->nama_asli }}</span>
                            </p>
                            <x-aksi-berkas
                                :lihat-url="route('berkas.lihat', $prestasi->berkas_dokumentasi_id)"
                                :unduh-url="route('berkas.unduh', $prestasi->berkas_dokumentasi_id)"
                                label-lihat="Lihat Berkas"
                            />
                        </div>
                    @else
                        <p class="text-xs text-carbon-muted">Berkas saat ini: (Belum ada)</p>
                    @endif
                    <input 
                        type="file" 
                        id="dokumentasi" 
                        name="dokumentasi" 
                        accept=".pdf,.jpg,.jpeg,.png"
                        class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-warm text-xs text-carbon file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-chalk file:text-carbon hover:file:bg-slate-warm"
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
