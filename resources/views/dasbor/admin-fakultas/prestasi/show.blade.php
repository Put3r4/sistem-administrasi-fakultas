<x-layouts.app>
    <x-slot:title>Verifikasi Prestasi Mahasiswa - Admin Fakultas</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Admin Fakultas', 'url' => route('dasbor')],
            ['label' => 'Verifikasi Prestasi', 'url' => route('dasbor.admin-fakultas.prestasi')],
            ['label' => 'Detail & Keputusan']
        ]
    </x-slot:breadcrumbs>

    <div class="max-w-5xl mx-auto space-y-6">
        <!-- Header Halaman -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#C9C5BE] pb-5">
            <div>
                <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Verifikasi Portofolio</span>
                <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight mt-1">{{ $prestasi->nama_kompetisi }}</h1>
                <p class="text-xs sm:text-sm text-[#403E3B] mt-1">
                    Pemohon: <span class="font-bold text-[#191919]">{{ $prestasi->user?->name }}</span> (NIM: {{ $prestasi->user?->profilMahasiswa?->nim ?? '-' }}) &bull; {{ $prestasi->prodi?->nama }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-block px-3 py-1.5 rounded-full text-xs font-bold border {{ $prestasi->status?->badgeClass() }}">
                    {{ $prestasi->status?->label() }}
                </span>
            </div>
        </div>

        @if(session('status'))
            <div class="p-4 rounded-xl bg-[#EAF5ED] border border-[#B6DFCA] text-[#1E6B37] text-xs font-medium flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                <p class="font-bold">Terjadi kesalahan validasi:</p>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kolom Kiri: Rincian Lengkap & Berkas (2 Kolom) -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Data Kompetisi -->
                <div class="bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-xs space-y-5">
                    <h2 class="text-sm font-bold text-[#191919] uppercase tracking-wider border-b border-[#C9C5BE] pb-3">
                        Rincian Capaian Prestasi
                    </h2>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-xs">
                        <div>
                            <dt class="font-bold text-[#66625C] uppercase tracking-wider">Capaian / Gelar</dt>
                            <dd class="text-sm font-extrabold text-[#BB080B] mt-0.5">{{ $prestasi->capaian }}</dd>
                        </div>
                        <div>
                            <dt class="font-bold text-[#66625C] uppercase tracking-wider">Tingkat Kejuaraan</dt>
                            <dd class="font-medium text-[#191919] mt-0.5">{{ $prestasi->tingkat_prestasi?->label() }}</dd>
                        </div>
                        <div>
                            <dt class="font-bold text-[#66625C] uppercase tracking-wider">Bidang Prestasi</dt>
                            <dd class="font-medium text-[#191919] mt-0.5">{{ $prestasi->jenis_prestasi?->label() }}</dd>
                        </div>
                        <div>
                            <dt class="font-bold text-[#66625C] uppercase tracking-wider">Tanggal Pelaksanaan</dt>
                            <dd class="font-medium text-[#191919] mt-0.5">{{ $prestasi->tanggal_kompetisi?->format('d/m/Y') }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="font-bold text-[#66625C] uppercase tracking-wider">Nama Lengkap Kegiatan</dt>
                            <dd class="font-medium text-[#191919] mt-0.5">{{ $prestasi->nama_kegiatan }}</dd>
                        </div>
                        <div>
                            <dt class="font-bold text-[#66625C] uppercase tracking-wider">Tempat Pelaksanaan</dt>
                            <dd class="font-medium text-[#191919] mt-0.5">{{ $prestasi->tempat ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="font-bold text-[#66625C] uppercase tracking-wider">Dosen Pembimbing</dt>
                            <dd class="font-medium text-[#191919] mt-0.5">{{ $prestasi->nama_pembimbing ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="font-bold text-[#66625C] uppercase tracking-wider">Kontak WhatsApp</dt>
                            <dd class="font-medium text-[#191919] mt-0.5">{{ $prestasi->nomor_wa ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="font-bold text-[#66625C] uppercase tracking-wider">Tautan Kegiatan</dt>
                            <dd class="font-medium text-[#191919] mt-0.5 truncate">
                                @if($prestasi->url_kegiatan)
                                    <a href="{{ $prestasi->url_kegiatan }}" target="_blank" class="text-[#BB080B] hover:underline">{{ $prestasi->url_kegiatan }}</a>
                                @else
                                    -
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>

                <!-- Pemeriksaan Berkas -->
                <div class="bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-xs space-y-4">
                    <h2 class="text-sm font-bold text-[#191919] uppercase tracking-wider border-b border-[#C9C5BE] pb-3">
                        Pemeriksaan Berkas Asli
                    </h2>

                    <div class="space-y-3">
                        <div class="p-4 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <span class="text-[10px] uppercase font-bold text-[#66625C]">Sertifikat / Piagam (Wajib)</span>
                                <p class="text-xs font-bold text-[#191919] mt-0.5">{{ $prestasi->sertifikat?->nama_asli ?? 'Berkas Sertifikat' }}</p>
                                <p class="text-[10px] text-[#66625C] font-mono mt-0.5">SHA256: {{ substr($prestasi->sertifikat?->hash_sha256 ?? '', 0, 16) }}...</p>
                            </div>
                            @if($prestasi->berkas_sertifikat_id)
                                <div class="flex items-center gap-2">
                                    <a 
                                        href="{{ route('berkas.lihat', $prestasi->berkas_sertifikat_id) }}" 
                                        target="_blank"
                                        class="min-h-[44px] px-4 py-2 rounded-xl bg-white border border-[#C9C5BE] text-xs font-bold hover:bg-[#E8E5DF] transition-colors inline-flex items-center"
                                    >
                                        Pratinjau
                                    </a>
                                    <a 
                                        href="{{ route('berkas.unduh', $prestasi->berkas_sertifikat_id) }}" 
                                        class="min-h-[44px] px-4 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#9B0709] transition-colors inline-flex items-center"
                                    >
                                        Unduh
                                    </a>
                                </div>
                            @endif
                        </div>

                        <div class="p-4 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <span class="text-[10px] uppercase font-bold text-[#66625C]">Foto Dokumentasi Kegiatan</span>
                                <p class="text-xs font-bold text-[#191919] mt-0.5">{{ $prestasi->dokumentasi?->nama_asli ?? 'Tidak ada berkas dokumentasi' }}</p>
                            </div>
                            @if($prestasi->berkas_dokumentasi_id)
                                <div class="flex items-center gap-2">
                                    <a 
                                        href="{{ route('berkas.lihat', $prestasi->berkas_dokumentasi_id) }}" 
                                        target="_blank"
                                        class="min-h-[44px] px-4 py-2 rounded-xl bg-white border border-[#C9C5BE] text-xs font-bold hover:bg-[#E8E5DF] transition-colors inline-flex items-center"
                                    >
                                        Pratinjau
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Riwayat Aktivitas Kronologis -->
                <div class="bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-xs space-y-4">
                    <h2 class="text-sm font-bold text-[#191919] uppercase tracking-wider border-b border-[#C9C5BE] pb-3">
                        Riwayat Verifikasi
                    </h2>

                    <ol class="relative border-l border-[#C9C5BE] ml-3 space-y-6">
                        @forelse($prestasi->riwayat as $item)
                            <li class="ml-6">
                                <span class="absolute -left-2.5 flex items-center justify-center w-5 h-5 rounded-full bg-white border-2 border-[#BB080B]"></span>
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                                    <span class="text-xs font-bold text-[#191919] uppercase tracking-wider">
                                        Aksi: {{ ucfirst($item->aksi) }}
                                    </span>
                                    <span class="text-[11px] text-[#66625C] tabular-nums font-mono">
                                        {{ $item->waktu?->format('d/m/Y H:i:s') }}
                                    </span>
                                </div>
                                <p class="text-xs text-[#403E3B] mt-1">{{ $item->catatan ?: '-' }}</p>
                                <p class="text-[10px] text-[#66625C] mt-0.5">Aktor: {{ $item->aktor?->name ?? 'Sistem' }}</p>
                            </li>
                        @empty
                            <li class="ml-6 text-xs text-[#66625C]">Belum ada riwayat aktivitas.</li>
                        @endforelse
                    </ol>
                </div>
            </div>

            <!-- Kolom Kanan: Panel Keputusan Verifikasi (1 Kolom) -->
            <div class="space-y-6">
                @php
                    $bolehVerifikasi = auth()->user()->punyaPeran([\App\Enums\PeranKode::AdminFakultas, \App\Enums\PeranKode::SuperAdmin]);
                @endphp

                @if($bolehVerifikasi)
                    <!-- Form Setujui -->
                    <div x-data="{ bukaSetujui: false }" class="bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-xs space-y-4">
                        <div class="border-b border-[#C9C5BE] pb-3">
                            <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Aksi Validasi</span>
                            <h3 class="text-base font-bold text-[#191919] mt-0.5">Setujui Prestasi</h3>
                            <p class="text-xs text-[#66625C] mt-0.5">Validasi berkas sah dan masukkan ke laporan resmi.</p>
                        </div>

                        <form x-ref="formSetujuiPrestasi" method="POST" action="{{ route('dasbor.admin-fakultas.prestasi.setujui', $prestasi->id) }}" class="space-y-3">
                            @csrf
                            <div>
                                <label for="catatan_setujui" class="block text-xs font-bold text-[#191919] mb-1">
                                    Catatan Persetujuan (Opsional)
                                </label>
                                <textarea 
                                    id="catatan_setujui" 
                                    name="catatan" 
                                    rows="2" 
                                    placeholder="Contoh: Berkas sertifikat asli terverifikasi sah."
                                    class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                                ></textarea>
                            </div>

                            <button 
                                type="button"
                                @click="bukaSetujui = true"
                                {{ $prestasi->status === \App\Enums\StatusPrestasi::Disetujui ? 'disabled' : '' }}
                                class="w-full min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-[#1E6B37] text-white text-xs font-bold hover:bg-[#155229] transition-all disabled:opacity-50 disabled:cursor-not-allowed shadow-xs"
                            >
                                Setujui Prestasi Ini
                            </button>
                        </form>

                        <!-- Modal Konfirmasi Setujui Prestasi -->
                        <div x-show="bukaSetujui" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-2xs">
                            <div @click.away="bukaSetujui = false" class="bg-white rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4">
                                <h3 class="text-sm font-bold text-[#191919]">Konfirmasi Persetujuan Prestasi</h3>
                                <p class="text-xs text-neutral-600 leading-relaxed">
                                    Apakah Anda yakin ingin menyetujui dan mengesahkan data prestasi mahasiswa ini?
                                </p>
                                <div class="flex items-center justify-end gap-2 pt-2">
                                    <button type="button" @click="bukaSetujui = false" class="min-h-[40px] px-4 py-1.5 text-xs rounded-xl border border-[#C9C5BE] text-neutral-700 font-semibold hover:bg-[#F0EDE8] transition-colors">
                                        Tidak
                                    </button>
                                    <button type="button" @click="$refs.formSetujuiPrestasi.submit()" class="min-h-[40px] px-5 py-1.5 text-xs rounded-xl bg-[#1E6B37] text-white font-bold hover:bg-[#155229] transition-colors">
                                        Ya
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Form Tolak -->
                    <div class="bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-xs space-y-4">
                        <div class="border-b border-[#C9C5BE] pb-3">
                            <span class="text-xs font-bold text-rose-700 uppercase tracking-wider">Perlu Perbaikan</span>
                            <h3 class="text-base font-bold text-[#191919] mt-0.5">Tolak Pengajuan</h3>
                            <p class="text-xs text-[#66625C] mt-0.5">Berikan alasan penolakan wajib agar mahasiswa dapat memperbaiki.</p>
                        </div>

                        <form method="POST" action="{{ route('dasbor.admin-fakultas.prestasi.tolak', $prestasi->id) }}" class="space-y-3">
                            @csrf
                            <div>
                                <label for="catatan_tolak" class="block text-xs font-bold text-[#191919] mb-1">
                                    Alasan Penolakan <span class="text-[#BB080B]">*</span>
                                </label>
                                <textarea 
                                    id="catatan_tolak" 
                                    name="catatan" 
                                    rows="3" 
                                    placeholder="Jelaskan alasan penolakan atau berkas yang belum sesuai..."
                                    required
                                    minlength="5"
                                    maxlength="1000"
                                    class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-600"
                                ></textarea>
                            </div>

                            <button 
                                type="submit"
                                class="w-full min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-rose-700 text-white text-xs font-bold hover:bg-rose-800 transition-all shadow-xs"
                            >
                                Tolak dengan Catatan
                            </button>
                        </form>
                    </div>

                    @if($prestasi->status === \App\Enums\StatusPrestasi::Disetujui)
                        <!-- Form Batalkan Persetujuan -->
                        <div class="bg-amber-50 rounded-2xl border border-amber-200 p-6 shadow-xs space-y-4">
                            <div class="border-b border-amber-200 pb-3">
                                <span class="text-xs font-bold text-amber-800 uppercase tracking-wider">Koreksi Status</span>
                                <h3 class="text-base font-bold text-amber-900 mt-0.5">Batalkan Persetujuan</h3>
                                <p class="text-xs text-amber-700 mt-0.5">Kembalikan status ke Menunggu Verifikasi bila terdapat kekeliruan data.</p>
                            </div>

                            <form method="POST" action="{{ route('dasbor.admin-fakultas.prestasi.batalkan', $prestasi->id) }}" class="space-y-3">
                                @csrf
                                <div>
                                    <label for="catatan_batal" class="block text-xs font-bold text-amber-900 mb-1">
                                        Alasan Pembatalan <span class="text-rose-700">*</span>
                                    </label>
                                    <textarea 
                                        id="catatan_batal" 
                                        name="catatan" 
                                        rows="2" 
                                        placeholder="Tuliskan alasan pembatalan persetujuan..."
                                        required
                                        minlength="5"
                                        maxlength="1000"
                                        class="w-full px-3 py-2 rounded-xl border border-amber-300 bg-white text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-600"
                                    ></textarea>
                                </div>

                                <button 
                                    type="submit"
                                    class="w-full min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-amber-700 text-white text-xs font-bold hover:bg-amber-800 transition-all shadow-xs"
                                >
                                    Batalkan Persetujuan
                                </button>
                            </form>
                        </div>
                    @endif
                @else
                    <div class="bg-white rounded-2xl border border-[#C9C5BE] p-6 text-center text-xs text-[#66625C]">
                        <p class="font-bold text-[#191919]">Akses Hanya-Lihat</p>
                        <p class="mt-1">Akun Anda berkedudukan eksekutif/pimpinan dan hanya berhak memantau data serta mengunduh rekap spreadsheet.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
