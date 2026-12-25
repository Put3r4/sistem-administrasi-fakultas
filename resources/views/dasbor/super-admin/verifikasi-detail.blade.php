<x-layouts.app>
    <x-slot:title>Detail Pendaftar - Super Admin FRS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Verifikasi Akun', 'url' => route('dasbor.super-admin.verifikasi-akun')],
            ['label' => 'Detail Pendaftar']
        ]
    </x-slot:breadcrumbs>

    @php
        $peranKode = $pendaftar->perans->first()?->kode ?? 'mahasiswa';
        $peranNama = $pendaftar->perans->first()?->nama ?? 'Mahasiswa';

        $nomorIndukLabel = 'Nomor Induk';
        $nomorInduk = '-';
        $prodiNama = '-';
        $noWa = '-';
        $alamat = '-';

        if ($pendaftar->profilMahasiswa) {
            $nomorIndukLabel = 'Nomor Induk Mahasiswa (NIM)';
            $nomorInduk = $pendaftar->profilMahasiswa->nim;
            $prodiNama = $pendaftar->profilMahasiswa->prodi?->nama ?? '-';
            $noWa = $pendaftar->profilMahasiswa->no_wa;
            $alamat = $pendaftar->profilMahasiswa->alamat;
        } elseif ($pendaftar->profilDosen) {
            $nomorIndukLabel = 'Nomor Induk Dosen Nasional (NIDN)';
            $nomorInduk = $pendaftar->profilDosen->nidn;
            $prodiNama = $pendaftar->profilDosen->prodi?->nama ?? '-';
            $noWa = $pendaftar->profilDosen->no_wa;
        } elseif ($pendaftar->profilPejabat) {
            $nomorIndukLabel = 'NIP atau NIDN Pejabat';
            $nomorInduk = $pendaftar->profilPejabat->nip_nidn;
            $prodiNama = $pendaftar->profilPejabat->jabatan_struktural;
            $noWa = $pendaftar->profilPejabat->no_wa;
        }
    @endphp

    <div 
        x-data="{
            modalSetujui: false,
            modalTolak: false,
            alasanPenolakan: ''
        }"
        class="space-y-6"
    >
        <x-judul-halaman 
            judul="Pemeriksaan Berkas & Data Pendaftar"
        />

        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5EA] border border-[#A3D9A5] text-xs text-[#1E6B37] font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1">
                <div class="font-bold">Peringatan Validasi:</div>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kolom Kiri: Rincian Data Diri -->
            <div class="lg:col-span-2 space-y-6">
                <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-6">
                    <div class="flex items-center justify-between border-b border-[#C9C5BE] pb-4">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#945B00] block">Status: Menunggu Verifikasi</span>
                            <h2 class="text-lg font-extrabold text-[#191919] mt-0.5">{{ $pendaftar->nama }}</h2>
                            <p class="text-xs text-neutral-500">{{ $pendaftar->email ?: ($pendaftar->profilMahasiswa ? 'NIM ' . $pendaftar->profilMahasiswa->nim : '-') }}</p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#E8E5DF] text-[#191919]">
                            {{ $peranNama }}
                        </span>
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/50">
                            <dt class="font-bold text-neutral-500 text-[10px] uppercase tracking-wider">{{ $nomorIndukLabel }}</dt>
                            <dd class="mt-1 font-bold text-[#191919] text-sm font-mono tabular-nums">{{ $nomorInduk }}</dd>
                        </div>

                        <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/50">
                            <dt class="font-bold text-neutral-500 text-[10px] uppercase tracking-wider">Program Studi / Jabatan</dt>
                            <dd class="mt-1 font-bold text-[#191919] text-sm">{{ $prodiNama }}</dd>
                        </div>

                        <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/50">
                            <dt class="font-bold text-neutral-500 text-[10px] uppercase tracking-wider">Nomor WhatsApp</dt>
                            <dd class="mt-1 font-bold text-[#191919] text-sm font-mono tabular-nums">{{ $noWa }}</dd>
                        </div>

                        <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/50">
                            <dt class="font-bold text-neutral-500 text-[10px] uppercase tracking-wider">Waktu Registrasi</dt>
                            <dd class="mt-1 font-semibold text-neutral-700 font-mono">{{ $pendaftar->created_at->format('d/m/Y · H.i') }} WITA</dd>
                        </div>

                        @if($pendaftar->profilMahasiswa)
                            <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/50">
                                <dt class="font-bold text-neutral-500 text-[10px] uppercase tracking-wider">Angkatan Masuk</dt>
                                <dd class="mt-1 font-bold text-[#191919] text-sm tabular-nums">{{ $pendaftar->profilMahasiswa->angkatan }}</dd>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/50">
                                <dt class="font-bold text-neutral-500 text-[10px] uppercase tracking-wider">Tempat, Tanggal Lahir</dt>
                                <dd class="mt-1 font-medium text-neutral-700">
                                    {{ $pendaftar->profilMahasiswa->tempat_lahir }}, {{ $pendaftar->profilMahasiswa->tanggal_lahir ? $pendaftar->profilMahasiswa->tanggal_lahir->format('d/m/Y') : '-' }}
                                </dd>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/50 sm:col-span-2">
                                <dt class="font-bold text-neutral-500 text-[10px] uppercase tracking-wider">Alamat Domisili</dt>
                                <dd class="mt-1 font-medium text-neutral-700 leading-relaxed">{{ $alamat }}</dd>
                            </div>

                            @if($pendaftar->profilMahasiswa->dosenPaSementara)
                                <div class="p-3.5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] sm:col-span-2">
                                    <dt class="font-bold text-[#945B00] text-[10px] uppercase tracking-wider">Pilihan Dosen PA yang Diajukan Mahasiswa</dt>
                                    <dd class="mt-1 font-extrabold text-[#191919] text-sm">
                                        {{ $pendaftar->profilMahasiswa->dosenPaSementara->nama }}
                                        <span class="text-xs font-normal text-neutral-600">(Relasi PA akan otomatis terkirim saat disetujui)</span>
                                    </dd>
                                </div>
                            @endif
                        @elseif($pendaftar->profilDosen && $pendaftar->profilDosen->gelar)
                            <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/50 sm:col-span-2">
                                <dt class="font-bold text-neutral-500 text-[10px] uppercase tracking-wider">Gelar Akademik</dt>
                                <dd class="mt-1 font-bold text-[#191919] text-sm">{{ $pendaftar->profilDosen->gelar }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if(($riwayatPenolakan ?? collect())->isNotEmpty())
                        <div class="p-4 rounded-2xl bg-[#FDE8E8]/70 border border-[#F8B4B4] space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-xs font-bold text-[#BB080B]">Riwayat Penolakan Sebelumnya</h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#BB080B]/10 text-[#BB080B]">
                                    {{ $riwayatPenolakan->count() }} Kali Ditolak
                                </span>
                            </div>
                            <div class="space-y-2">
                                @foreach($riwayatPenolakan as $logTolak)
                                    <div class="p-3 rounded-xl bg-white border border-[#F8B4B4] text-xs space-y-1">
                                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-neutral-500">
                                            <span class="font-semibold text-[#191919]">
                                                {{ $logTolak->nama_pelaku ?: ($logTolak->user?->nama ?? 'Super Admin') }}
                                            </span>
                                            <span class="font-mono tabular-nums">
                                                {{ $logTolak->created_at?->setTimezone('Asia/Makassar')->format('d/m/Y · H.i') }} WITA
                                            </span>
                                        </div>
                                        <p class="text-[#191919] leading-relaxed font-medium">
                                            {{ $logTolak->data['alasan'] ?? '-' }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Tombol Aksi Verifikasi -->
                    <div class="pt-4 border-t border-[#C9C5BE] flex items-center justify-between gap-3">
                        <a 
                            href="{{ route('dasbor.super-admin.verifikasi-akun') }}" 
                            class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-neutral-700 hover:bg-[#E8E5DF] text-xs font-semibold"
                        >
                            &larr; Kembali ke Daftar
                        </a>

                        <div class="flex items-center gap-2">
                            <button 
                                type="button" 
                                @click="modalTolak = true" 
                                class="px-5 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs"
                            >
                                Tolak Pendaftaran
                            </button>

                            <button 
                                type="button" 
                                @click="modalSetujui = true" 
                                class="px-6 py-2.5 rounded-xl bg-[#1E6B37] hover:bg-[#16522A] text-white text-xs font-semibold transition-all shadow-xs"
                            >
                                Setujui & Aktifkan Akun
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Pratinjau Berkas Identitas Resmi -->
            <div class="space-y-6">
                <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                    <div class="border-b border-[#C9C5BE] pb-3">
                        <h3 class="font-bold text-sm text-[#191919]">Berkas Bukti Identitas</h3>
                    </div>

                    @php
                        $berkasPerJenis = collect($berkasList ?? [])
                            ->filter()
                            ->unique('id')
                            ->groupBy(static fn ($item): string => $item->jenis instanceof \BackedEnum ? $item->jenis->value : (string) $item->jenis);
                    @endphp
                    @forelse($berkasPerJenis as $grupBerkas)
                        @php
                            $contohBerkas = $grupBerkas->first();
                        @endphp
                        <div class="p-4 rounded-xl border border-slate-warm bg-surface space-y-2">
                            <span class="block text-xs font-bold uppercase tracking-wider text-milano">
                                {{ $contohBerkas->jenis->label() }}
                            </span>
                            <x-daftar-versi-berkas-penilaian
                                :berkas-versi="$grupBerkas"
                                label-lihat-sebelumnya="Buka Versi Sebelumnya"
                                label-lihat-aktif="Buka Dokumen Resmi"
                                label-badge-sebelumnya="Sebelumnya"
                                label-badge-aktif-revisi="Diperbaiki pendaftar"
                            />
                        </div>
                    @empty
                        <div class="p-4 rounded-xl border border-status-warning-border bg-status-warning-bg text-xs text-status-warning">
                            Tidak ada berkas bukti identitas yang dilampirkan oleh pendaftar.
                        </div>
                    @endforelse

                    @if(! $pendaftar->dianonimkan_pada)
                        <form
                            method="POST"
                            action="{{ route('dasbor.super-admin.verifikasi-ganti-berkas', $pendaftar->id) }}"
                            enctype="multipart/form-data"
                            class="pt-4 border-t border-slate-subtle space-y-3"
                        >
                            @csrf
                            <div class="space-y-1">
                                <label for="berkas_verifikasi_admin" class="block text-xs font-semibold text-carbon">
                                    Ganti / Lengkapi Berkas Identitas <span class="text-status-danger">*</span>
                                </label>
                                <input
                                    id="berkas_verifikasi_admin"
                                    type="file"
                                    name="berkas"
                                    required
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-slate-warm bg-surface text-xs text-carbon file:mr-3 file:rounded-lg file:border-0 file:bg-carrara file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-carbon hover:file:bg-chalk"
                                >
                                <p class="text-xs text-carbon-muted">Format JPG, JPEG, PNG, atau PDF. Maksimal 2 MB.</p>
                            </div>
                            <div class="space-y-1">
                                <label for="alasan_berkas_verifikasi_admin" class="block text-xs font-semibold text-carbon">
                                    Catatan Penggantian (Opsional)
                                </label>
                                <input
                                    id="alasan_berkas_verifikasi_admin"
                                    type="text"
                                    name="alasan"
                                    maxlength="500"
                                    placeholder="Contoh: Scan KTM diserahkan langsung ke admin"
                                    class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-slate-warm bg-surface text-xs text-carbon"
                                >
                            </div>
                            <button
                                type="submit"
                                class="w-full min-h-[44px] px-4 py-2 rounded-xl bg-milano text-white text-xs font-semibold hover:bg-milano-hover transition-colors"
                            >
                                Simpan Berkas Identitas
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <!-- Modal Konfirmasi Penolakan dengan Alasan Wajib -->
        <div 
            x-show="modalTolak" 
            x-transition 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs" 
            style="display: none;"
        >
            <div 
                @click.away="modalTolak = false" 
                class="w-full max-w-lg bg-white rounded-3xl border border-[#C9C5BE] shadow-xl p-6 space-y-4 text-xs"
            >
                <div class="flex items-center justify-between border-b border-[#C9C5BE] pb-3">
                    <h3 class="font-extrabold text-sm text-[#BB080B]">Tolak Pendaftaran Akun</h3>
                    <button type="button" @click="modalTolak = false" class="text-neutral-400 hover:text-neutral-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <p class="text-neutral-600 leading-relaxed">
                    Catat alasan penolakan untuk pendaftar <span class="font-bold text-[#191919]">{{ $pendaftar->nama }}</span>. Alasan ini akan tampil di halaman status akun pendaftar.
                </p>

                <form action="{{ route('dasbor.super-admin.verifikasi-tolak', $pendaftar->id) }}" method="POST" class="space-y-4">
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
                            placeholder="Tuliskan alasan penolakan secara jelas..."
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
                            Konfirmasi Tolak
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
                    Apakah Anda yakin ingin menyetujui pendaftaran akun <span class="font-bold text-[#191919]">{{ $pendaftar->nama }}</span>? Akun akan langsung aktif.
                </p>
                <form action="{{ route('dasbor.super-admin.verifikasi-setujui', $pendaftar->id) }}" method="POST" class="flex items-center justify-end gap-2 pt-2">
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
