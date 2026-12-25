<x-layouts.app>
    <x-slot:title>Detail Akun: {{ $targetUser->nama }} - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Super Admin', 'url' => route('dasbor.super-admin')],
            ['label' => 'Kelola Akun', 'url' => route('dasbor.super-admin.kelola-akun')],
            ['label' => $targetUser->nama]
        ]
    </x-slot:breadcrumbs>

    @php
        $statusStr = is_string($targetUser->status_akun) ? $targetUser->status_akun : $targetUser->status_akun?->value;
        $isSuperAdmin = $targetUser->punyaPeranDiDb(\App\Enums\PeranKode::SuperAdmin);
        $isAkunSendiri = (int) $targetUser->id === (int) auth()->id();
        $duaLangkahAktif = $targetUser->hasEnabledTwoFactorAuthentication();
        $peranSekarangKodes = $targetUser->perans->pluck('kode')->values()->all();
        $jabatanAktifMap = $targetUser->jabatanAktif->keyBy(fn ($j) => $j->jenis instanceof \App\Enums\JenisJabatan ? $j->jenis->value : (string) $j->jenis);
        $kaprodiAktifUser = $jabatanAktifMap->get('kaprodi');
        $sekprodiAktifUser = $jabatanAktifMap->get('sekprodi');
        $kepalaLabAktifUser = $jabatanAktifMap->get('kepala_lab');
        $namaLabTerpilih = old('nama_lab', $kepalaLabAktifUser?->nama_lab);
        $slotFakultasMap = $jabatanAktifFakultas->groupBy(fn ($j) => $j->jenis instanceof \App\Enums\JenisJabatan ? $j->jenis->value : (string) $j->jenis);

        $identitas = '-';
        $prodiNama = '-';
        $noWa = '-';
        $alamat = '-';
        $ttl = '-';

        if ($targetUser->profilMahasiswa) {
            $identitas = 'NIM: ' . $targetUser->profilMahasiswa->nim;
            $prodiNama = $targetUser->profilMahasiswa->prodi?->nama ?? '-';
            $noWa = $targetUser->profilMahasiswa->no_wa ?? '-';
            $alamat = $targetUser->profilMahasiswa->alamat ?? '-';
            $ttl = ($targetUser->profilMahasiswa->tempat_lahir ?? '-') . ', ' . ($targetUser->profilMahasiswa->tanggal_lahir ? $targetUser->profilMahasiswa->tanggal_lahir->format('d/m/Y') : '-');
        } elseif ($targetUser->profilDosen) {
            $identitas = 'NIDN: ' . ($targetUser->profilDosen->nidn ?: 'Belum diisi');
            $prodiNama = $targetUser->profilDosen->prodi?->nama ?? '-';
            $noWa = $targetUser->profilDosen->no_wa ?? '-';
        } elseif ($targetUser->profilPejabat) {
            $identitas = 'NIP/NIDN: ' . $targetUser->profilPejabat->nip_nidn;
            $prodiNama = $targetUser->profilPejabat->jabatan_struktural;
            $noWa = $targetUser->profilPejabat->no_wa ?? '-';
        }
    @endphp

    <div 
        class="space-y-6"
        x-data="{
            teksKonfirmasiHapus: '',
            alasanHapus: '',
            passwordHapus: '',
            bisaHapus() {
                return this.teksKonfirmasiHapus === 'KONFIRMASI' && this.alasanHapus.trim().length >= 5 && this.passwordHapus.length > 0;
            }
        }"
    >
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

        <!-- Header Profil & Ringkasan -->
        <div class="p-6 sm:p-8 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex items-start gap-4">
                <div class="w-16 h-16 rounded-2xl bg-[#BB080B]/10 text-[#BB080B] font-extrabold text-2xl flex items-center justify-center shrink-0 border border-[#BB080B]/20">
                    {{ strtoupper(substr($targetUser->nama, 0, 2)) }}
                </div>
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-bold text-[#191919]">{{ $targetUser->nama }}</h1>
                        @if($statusStr === 'aktif')
                            <x-badge varian="sukses" teks="Aktif" />
                        @elseif($statusStr === 'menunggu')
                            <x-badge varian="peringatan" teks="Menunggu Verifikasi" />
                        @elseif($statusStr === 'ditolak')
                            <x-badge varian="bahaya" teks="Ditolak" />
                        @else
                            <x-badge varian="netral" teks="Nonaktif" />
                        @endif

                        @if($targetUser->dianonimkan_pada)
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-neutral-200 text-neutral-700">Dianonimkan</span>
                        @endif
                    </div>
                    <p class="text-xs text-neutral-500 font-mono">{{ $targetUser->email ?: 'Tanpa surel' }} · {{ $identitas }}</p>
                    <div class="flex flex-wrap gap-1.5 pt-1">
                        @foreach($targetUser->perans as $peran)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-neutral-100 text-neutral-800 border border-neutral-300">
                                {{ $peran->nama }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Tombol Aksi Administratif Cepat -->
            <div class="flex flex-wrap items-center gap-2">
                @if(! $isAkunSendiri)
                    @if($statusStr === 'aktif')
                        <button 
                            type="button" 
                            onclick="window.dispatchEvent(new CustomEvent('buka-modal-nonaktifkan-akun'))"
                            class="px-3.5 py-2 rounded-xl border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-all shadow-2xs"
                        >
                            Nonaktifkan Akun
                        </button>
                    @elseif(! $targetUser->dianonimkan_pada)
                        <button 
                            type="button" 
                            onclick="window.dispatchEvent(new CustomEvent('buka-modal-aktifkan-akun'))"
                            class="px-3.5 py-2 rounded-xl bg-[#1E6B37] hover:bg-[#165129] text-white text-xs font-semibold transition-all shadow-2xs"
                        >
                            Aktifkan Kembali
                        </button>
                    @endif

                    @if(! $isSuperAdmin && ! $targetUser->dianonimkan_pada)
                        <button 
                            type="button" 
                            onclick="window.dispatchEvent(new CustomEvent('buka-modal-perpanjang-akun'))"
                            class="px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-all shadow-2xs"
                        >
                            Perpanjang (+4 Thn)
                        </button>
                    @endif

                    @if($duaLangkahAktif)
                        <button 
                            type="button" 
                            onclick="window.dispatchEvent(new CustomEvent('buka-modal-reset-2fa'))"
                            class="px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#FEF7E8] text-[#945B00] text-xs font-semibold transition-all shadow-2xs"
                        >
                            Reset 2FA
                        </button>
                    @endif

                    <button 
                        type="button" 
                        onclick="window.dispatchEvent(new CustomEvent('buka-modal-hapus-permanen'))"
                        class="px-3.5 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-2xs"
                    >
                        Hapus Permanen
                    </button>
                @else
                    <span class="px-3 py-1.5 rounded-xl bg-neutral-100 text-neutral-500 text-xs font-semibold border border-neutral-300">
                        Akun Anda Sendiri
                    </span>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kolom Kiri: Rincian Data Diri, Peran Multi-Jabatan & Keamanan -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Pengelolaan Peran & Penugasan Multi-Jabatan (Sinkron dengan Jabatan Dosen & Switch Role) -->
                <div
                    class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4"
                    x-data="{
                        peranDipilih: @js(old('peran_kodes', $peranSekarangKodes)),
                        kaprodiProdiId: @js((string) old('kaprodi_prodi_id', $kaprodiAktifUser?->prodi_id ?? '')),
                        sekprodiProdiId: @js((string) old('sekprodi_prodi_id', $sekprodiAktifUser?->prodi_id ?? '')),
                        punyaPeran(kode) {
                            return this.peranDipilih.includes(kode);
                        }
                    }"
                >
                    <div class="pb-3 border-b border-[#C9C5BE] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-[#191919]">Pengelolaan Peran &amp; Penugasan Aktif</h3>
                            <p class="text-xs text-neutral-500">Perubahan peran berlaku langsung, mengaktifkan Switch Role di topbar, dan tersinkronisasi dengan Manajemen Jabatan Dosen.</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#F0EDE8] text-[#191919] border border-[#C9C5BE] shrink-0">
                            {{ count($peranSekarangKodes) }} Peran Dasar
                        </span>
                    </div>

                    <form action="{{ route('dasbor.super-admin.kelola-akun.peran', $targetUser->id) }}" method="POST" class="space-y-4 text-xs">
                        @csrf

                        <div>
                            <label class="block font-bold text-[#191919] mb-2">Peran Sistem (Pilih 1 atau Lebih)</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                @foreach($daftarPeran as $pr)
                                    <label class="flex items-start gap-2.5 p-3 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/30 hover:bg-[#F0EDE8]/70 cursor-pointer transition-colors">
                                        <input
                                            type="checkbox"
                                            name="peran_kodes[]"
                                            value="{{ $pr->kode }}"
                                            x-model="peranDipilih"
                                            class="mt-0.5 rounded border-[#C9C5BE] text-[#BB080B] focus:ring-[#BB080B]"
                                        >
                                        <div>
                                            <span class="font-bold text-[#191919] block">{{ $pr->nama }}</span>
                                            <span class="text-[10px] font-mono text-neutral-500">{{ $pr->kode }}</span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <!-- Peringatan Aturan Dekan Tunggal -->
                        @if($dekanAktif && (int) $dekanAktif->id !== (int) $targetUser->id)
                            <div x-show="punyaPeran('dekan')" x-cloak class="p-3.5 rounded-2xl bg-[#FFF8E6] border border-[#FEE685] space-y-2 text-[#945B00]">
                                <p class="font-bold">Aturan Peran Dekan (Maksimal 1 Orang):</p>
                                <p class="text-[11px] leading-relaxed">
                                    Saat ini peran Dekan dipegang oleh <strong>{{ $dekanAktif->nama }}</strong>.
                                </p>
                                <label class="inline-flex items-center gap-2 text-[11px] font-semibold text-[#191919] cursor-pointer">
                                    <input type="checkbox" name="ganti_dekan_lama" value="1" class="rounded border-[#C9C5BE] text-[#BB080B] focus:ring-[#BB080B]">
                                    <span>Alihkan peran Dekan dari {{ $dekanAktif->nama }} ke akun ini</span>
                                </label>
                            </div>
                        @else
                            <div x-show="punyaPeran('dekan')" x-cloak class="p-3 rounded-xl bg-[#F0EDE8]/60 border border-[#C9C5BE] text-[11px] text-neutral-600">
                                Aturan sistem: Hanya diperbolehkan <strong>1 orang Dekan aktif</strong> di lingkungan fakultas.
                            </div>
                        @endif

                        <!-- Penugasan Multi-Jabatan Khusus Dosen -->
                        <div x-show="punyaPeran('dosen')" x-cloak class="p-4 rounded-2xl border border-[#C9C5BE] bg-[#FBF9F5] space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-[#C9C5BE]/60 pb-2.5">
                                <div>
                                    <h4 class="font-bold text-[#191919]">Penugasan Multi-Peran Dosen &amp; Jabatan Prodi</h4>
                                    <p class="text-[11px] text-neutral-500">Kuota Kaprodi dan Sekretaris Program Studi masing-masing 1 per Prodi serta tidak dapat dirangkap oleh 1 dosen yang sama. Keduanya tetap dapat merangkap Dosen PA maupun Kepala Lab.</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-[#191919] mb-1">Homebase Program Studi Dosen</label>
                                    <select name="dosen_prodi_id" class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:ring-2 focus:ring-[#BB080B]">
                                        @foreach($daftarProdi as $prodi)
                                            <option value="{{ $prodi->id }}" @selected((int) old('dosen_prodi_id', $targetUser->profilDosen?->prodi_id) === (int) $prodi->id)>
                                                {{ $prodi->nama }} ({{ $prodi->kode }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold text-carbon mb-1">NIDN / Nomor Induk Dosen <span class="font-normal text-carbon-muted">(Opsional)</span></label>
                                    <input
                                        type="text"
                                        name="dosen_nidn"
                                        value="{{ old('dosen_nidn', $targetUser->profilDosen?->nidn) }}"
                                        placeholder="Opsional — angka saja, maks. 20 digit"
                                        class="w-full px-3 py-2 rounded-xl border border-slate-warm bg-surface text-xs font-mono text-carbon focus:ring-2 focus:ring-milano"
                                    >
                                </div>
                            </div>

                            <label class="flex items-center gap-2.5 p-3 rounded-xl border border-[#C9C5BE] bg-white cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="is_pembimbing_akademik"
                                    value="1"
                                    @checked((bool) old('is_pembimbing_akademik', $targetUser->profilDosen?->is_pembimbing_akademik ?? false))
                                    class="rounded border-[#C9C5BE] text-[#BB080B] focus:ring-[#BB080B]"
                                >
                                <div>
                                    <span class="font-bold text-[#191919] block">Pembimbing Akademik (Dosen PA)</span>
                                    <span class="text-[11px] text-neutral-500">Menambahkan konteks &amp; menu tugas Dosen PA pada pengalih peran akun ini.</span>
                                </div>
                            </label>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-[#191919] mb-1">Kaprodi (Maks. 1 per Prodi)</label>
                                    <select
                                        name="kaprodi_prodi_id"
                                        x-model="kaprodiProdiId"
                                        @change="if (kaprodiProdiId) sekprodiProdiId = ''"
                                        :disabled="sekprodiProdiId !== ''"
                                        class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:ring-2 focus:ring-[#BB080B] disabled:bg-neutral-100 disabled:text-neutral-500 disabled:cursor-not-allowed"
                                    >
                                        <option value="">-- Tidak Menjabat Kaprodi --</option>
                                        @foreach($daftarProdi as $prodi)
                                            @php
                                                $pemegangKaprodi = $slotFakultasMap->get('kaprodi')?->first(fn ($j) => (int) $j->prodi_id === (int) $prodi->id);
                                                $diisiLain = $pemegangKaprodi && (int) $pemegangKaprodi->dosen_id !== (int) $targetUser->id;
                                            @endphp
                                            <option
                                                value="{{ $prodi->id }}"
                                                @disabled($diisiLain)
                                                @selected((int) old('kaprodi_prodi_id', $kaprodiAktifUser?->prodi_id) === (int) $prodi->id)
                                            >
                                                {{ $prodi->nama }} ({{ $prodi->kode }}){{ $diisiLain ? ' — Terisi: ' . ($pemegangKaprodi->dosen?->nama ?? 'Dosen Lain') : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <p x-show="sekprodiProdiId !== ''" x-cloak class="mt-1 text-[10px] text-amber-700 font-medium">
                                        Terkunci karena dosen ini ditetapkan sebagai Sekretaris Program Studi.
                                    </p>
                                </div>

                                <div>
                                    <label class="block font-semibold text-[#191919] mb-1">Sekretaris Program Studi (Maks. 1 per Prodi)</label>
                                    <select
                                        name="sekprodi_prodi_id"
                                        x-model="sekprodiProdiId"
                                        @change="if (sekprodiProdiId) kaprodiProdiId = ''"
                                        :disabled="kaprodiProdiId !== ''"
                                        class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:ring-2 focus:ring-[#BB080B] disabled:bg-neutral-100 disabled:text-neutral-500 disabled:cursor-not-allowed"
                                    >
                                        <option value="">-- Tidak Menjabat Sekprodi --</option>
                                        @foreach($daftarProdi as $prodi)
                                            @php
                                                $pemegangSekprodi = $slotFakultasMap->get('sekprodi')?->first(fn ($j) => (int) $j->prodi_id === (int) $prodi->id);
                                                $diisiLain = $pemegangSekprodi && (int) $pemegangSekprodi->dosen_id !== (int) $targetUser->id;
                                            @endphp
                                            <option
                                                value="{{ $prodi->id }}"
                                                @disabled($diisiLain)
                                                @selected((int) old('sekprodi_prodi_id', $sekprodiAktifUser?->prodi_id) === (int) $prodi->id)
                                            >
                                                {{ $prodi->nama }} ({{ $prodi->kode }}){{ $diisiLain ? ' — Terisi: ' . ($pemegangSekprodi->dosen?->nama ?? 'Dosen Lain') : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <p x-show="kaprodiProdiId !== ''" x-cloak class="mt-1 text-[10px] text-amber-700 font-medium">
                                        Terkunci karena dosen ini ditetapkan sebagai Kaprodi.
                                    </p>
                                </div>

                                <div>
                                    <label class="block font-semibold text-[#191919] mb-1">Kepala Laboratorium Program Studi</label>
                                    <select name="kepala_lab_prodi_id" class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:ring-2 focus:ring-[#BB080B]">
                                        <option value="">-- Tidak Menjabat Kepala Lab --</option>
                                        @foreach($daftarProdi as $prodi)
                                            @php
                                                $pemegangLab = $slotFakultasMap->get('kepala_lab')?->first(fn ($j) => (int) $j->prodi_id === (int) $prodi->id);
                                                $diisiLain = $pemegangLab && (int) $pemegangLab->dosen_id !== (int) $targetUser->id;
                                            @endphp
                                            <option
                                                value="{{ $prodi->id }}"
                                                @selected((int) old('kepala_lab_prodi_id', $kepalaLabAktifUser?->prodi_id) === (int) $prodi->id)
                                            >
                                                {{ $prodi->nama }} ({{ $prodi->kode }}){{ $diisiLain ? ' — Terisi: ' . ($pemegangLab->dosen?->nama ?? 'Dosen Lain') : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block font-semibold text-[#191919] mb-1">Nama Laboratorium (Jika Kepala Lab)</label>
                                    <select name="nama_lab" class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:ring-2 focus:ring-[#BB080B]">
                                        <option value="">-- Pilih Laboratorium Terdaftar --</option>
                                        @foreach($daftarLaboratorium as $lab)
                                            <option value="{{ $lab->nama }}" @selected($namaLabTerpilih === $lab->nama)>
                                                {{ $lab->nama }}
                                            </option>
                                        @endforeach
                                        @if($namaLabTerpilih && ! $daftarLaboratorium->contains('nama', $namaLabTerpilih))
                                            <option value="{{ $namaLabTerpilih }}" selected>
                                                {{ $namaLabTerpilih }} (Tersimpan sebelumnya)
                                            </option>
                                        @endif
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <button
                                type="submit"
                                class="min-h-[42px] px-5 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-bold transition-all shadow-xs"
                            >
                                Simpan Peran &amp; Penugasan
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Rincian Data Pribadi -->
                <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                    <div class="pb-3 border-b border-[#C9C5BE]">
                        <h3 class="text-sm font-bold text-[#191919]">Informasi Lengkap Pengguna</h3>
                        <p class="text-xs text-neutral-500">Data pendaftaran dan profil terverifikasi.</p>
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-3 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60">
                            <dt class="font-bold text-neutral-500 uppercase tracking-wider text-[10px]">Alamat Surel</dt>
                            <dd class="mt-1 font-mono font-medium text-[#191919]">{{ $targetUser->email ?: '-' }}</dd>
                        </div>
                        <div class="p-3 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60">
                            <dt class="font-bold text-neutral-500 uppercase tracking-wider text-[10px]">Identitas Resmi</dt>
                            <dd class="mt-1 font-mono font-bold text-[#191919]">{{ $identitas }}</dd>
                        </div>
                        <div class="p-3 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60">
                            <dt class="font-bold text-neutral-500 uppercase tracking-wider text-[10px]">Program Studi / Unit</dt>
                            <dd class="mt-1 font-medium text-[#191919]">{{ $prodiNama }}</dd>
                        </div>
                        <div class="p-3 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60">
                            <dt class="font-bold text-neutral-500 uppercase tracking-wider text-[10px]">Nomor WhatsApp</dt>
                            <dd class="mt-1 font-mono font-medium text-[#191919]">{{ $noWa }}</dd>
                        </div>
                        <div class="p-3 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60">
                            <dt class="font-bold text-neutral-500 uppercase tracking-wider text-[10px]">Masa Berlaku Akun</dt>
                            <dd class="mt-1 font-mono font-medium text-[#191919]">
                                @if($isSuperAdmin || ! $targetUser->berlaku_hingga)
                                    Tanpa Batas Waktu
                                @else
                                    {{ $targetUser->berlaku_hingga->format('d/m/Y') }}
                                    @if($targetUser->apakahKedaluwarsa())
                                        <span class="text-[#BB080B] font-bold">(Kedaluwarsa)</span>
                                    @endif
                                @endif
                            </dd>
                        </div>
                        <div class="p-3 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60">
                            <dt class="font-bold text-neutral-500 uppercase tracking-wider text-[10px]">Autentikasi Dua Langkah (TOTP)</dt>
                            <dd class="mt-1 font-medium text-[#191919]">
                                {{ $duaLangkahAktif ? 'Aktif dan Terkonfirmasi' : 'Belum Aktif' }}
                            </dd>
                        </div>
                        @if($ttl !== '-')
                            <div class="p-3 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60 sm:col-span-2">
                                <dt class="font-bold text-neutral-500 uppercase tracking-wider text-[10px]">Tempat & Tanggal Lahir</dt>
                                <dd class="mt-1 font-medium text-[#191919]">{{ $ttl }}</dd>
                            </div>
                        @endif
                        @if($alamat !== '-')
                            <div class="p-3 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60 sm:col-span-2">
                                <dt class="font-bold text-neutral-500 uppercase tracking-wider text-[10px]">Alamat Domisili</dt>
                                <dd class="mt-1 font-medium text-[#191919]">{{ $alamat }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                <!-- Ubah Identitas Langsung (Khusus Super Admin; tercatat pada log khusus Super Admin) -->
                <section id="ubah-identitas" class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-5">
                    <div class="border-b border-[#C9C5BE] pb-4">
                        <h3 class="text-base font-bold text-[#191919]">Ubah Identitas Langsung</h3>
                    </div>

                    <x-form-perubahan-identitas
                        :target="$targetUser"
                        :kolom="$kolomIdentitas"
                        :action="route('dasbor.super-admin.kelola-akun.ubah-identitas', $targetUser)"
                        mode="langsung"
                        :daftar-prodi="$daftarProdi"
                        :daftar-angkatan="$daftarAngkatan"
                        label-kata-sandi="Kata Sandi Super Admin"
                    />

                    @if($riwayatUbahLangsung->isNotEmpty())
                        <div class="pt-5 border-t border-[#C9C5BE] space-y-3">
                            <h4 class="font-bold text-xs uppercase tracking-wider text-neutral-600">Log Perubahan Langsung (Khusus Super Admin)</h4>
                            <div class="space-y-2.5">
                                @foreach($riwayatUbahLangsung as $log)
                                    <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/45 border border-[#C9C5BE]/80 space-y-1.5 text-xs">
                                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-neutral-500">
                                            <span class="font-semibold text-[#191919]">{{ $log->nama_pelaku }}</span>
                                            <span class="font-mono tabular-nums">{{ $log->created_at?->format('d/m/Y H:i') }} WITA</span>
                                        </div>
                                        <ul class="space-y-1">
                                            @foreach(($log->data['perubahan'] ?? []) as $kunciKolom => $nilai)
                                                @php $kolomLog = \App\Enums\KolomIdentitas::tryFrom((string) $kunciKolom); @endphp
                                                <li class="break-words">
                                                    <span class="font-semibold text-[#191919]">{{ $kolomLog?->label() ?? $kunciKolom }}:</span>
                                                    <span class="text-neutral-500 line-through">{{ $kolomLog?->tampilkan($nilai['lama'] ?? null) ?? ($nilai['lama'] ?? '-') }}</span>
                                                    <span class="text-neutral-400">&rarr;</span>
                                                    <span class="font-bold text-[#191919]">{{ $kolomLog?->tampilkan($nilai['baru'] ?? null) ?? ($nilai['baru'] ?? '-') }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                        <p class="text-[11px] text-neutral-600"><span class="font-semibold">Alasan:</span> {{ $log->data['alasan'] ?? '-' }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </section>

                <!-- Riwayat Jabatan Struktural (Khusus Dosen / Pejabat) -->
                @if($targetUser->jabatanDosen && $targetUser->jabatanDosen->isNotEmpty())
                    <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                        <div class="pb-3 border-b border-[#C9C5BE]">
                            <h3 class="text-sm font-bold text-[#191919]">Riwayat Jabatan Struktural</h3>
                            <p class="text-xs text-neutral-500">Kaprodi, Sekprodi, atau Kepala Lab yang diemban.</p>
                        </div>

                        <div class="space-y-2.5">
                            @foreach($targetUser->jabatanDosen as $jab)
                                <div class="p-3.5 rounded-2xl border border-[#C9C5BE] bg-[#F0EDE8]/40 flex items-center justify-between text-xs">
                                    <div>
                                        <p class="font-bold text-[#191919]">
                                            {{ $jab->jenis instanceof \App\Enums\JenisJabatan ? $jab->jenis->label() : strtoupper((string) $jab->jenis) }} · {{ $jab->prodi?->nama ?? 'Fakultas' }}@if($jab->nama_lab) · {{ $jab->nama_lab }}@endif
                                        </p>
                                        <p class="text-[11px] text-neutral-500 font-mono">
                                            Mulai: {{ $jab->mulai ? $jab->mulai->format('d/m/Y') : '-' }} 
                                            · Berakhir: {{ $jab->berakhir ? $jab->berakhir->format('d/m/Y') : 'Masih Menjabat' }}
                                        </p>
                                    </div>
                                    @if(! $jab->berakhir || $jab->berakhir->isFuture())
                                        <x-badge varian="sukses" teks="Aktif" />
                                    @else
                                        <x-badge varian="netral" teks="Selesai" />
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Riwayat Relasi Akademik (PA / Pembimbing) -->
                @php
                    $semuaRelasi = $targetUser->relasiSebagaiMahasiswa->merge($targetUser->relasiSebagaiDosen);
                @endphp
                @if($semuaRelasi->isNotEmpty())
                    <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                        <div class="pb-3 border-b border-[#C9C5BE]">
                            <h3 class="text-sm font-bold text-[#191919]">Riwayat Relasi Akademik (PA & Pembimbing)</h3>
                            <p class="text-xs text-neutral-500">Persetujuan pendampingan akademik mahasiswa dan dosen.</p>
                        </div>

                        <div class="space-y-2.5">
                            @foreach($semuaRelasi as $rel)
                                <div class="p-3.5 rounded-2xl border border-[#C9C5BE] bg-[#F0EDE8]/40 flex items-center justify-between text-xs">
                                    <div>
                                        <p class="font-bold text-[#191919]">
                                            {{ strtoupper($rel->jenis instanceof \App\Enums\JenisRelasi ? $rel->jenis->value : (string) $rel->jenis) }} · {{ $targetUser->punyaPeranDiDb(\App\Enums\PeranKode::Mahasiswa) ? 'Dosen: ' . ($rel->dosen?->nama ?? '-') : 'Mahasiswa: ' . ($rel->mahasiswa?->nama ?? '-') }}
                                        </p>
                                        <p class="text-[11px] text-neutral-500 font-mono">
                                            Status: {{ $rel->status instanceof \App\Enums\StatusRelasi ? $rel->status->label() : ucfirst(str_replace('_', ' ', (string) $rel->status)) }}
                                            · {{ $rel->created_at ? $rel->created_at->format('d/m/Y') : '-' }}
                                        </p>
                                    </div>
                                    @if($rel->status === \App\Enums\StatusRelasi::Dikonfirmasi)
                                        <x-badge varian="sukses" teks="Dikonfirmasi" />
                                    @elseif($rel->status === \App\Enums\StatusRelasi::MenungguKonfirmasi)
                                        <x-badge varian="peringatan" teks="Menunggu" />
                                    @elseif($rel->status === \App\Enums\StatusRelasi::Ditolak)
                                        <x-badge varian="bahaya" teks="Ditolak" />
                                    @else
                                        <x-badge varian="netral" teks="Berakhir" />
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Kolom Kanan: Status Riwayat & Audit Trail -->
            <div class="space-y-6">
                <!-- Status Integritas Bisnis & Kebijakan Hapus -->
                <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-3">
                    <h3 class="text-sm font-bold text-[#191919]">Status Integritas Data</h3>
                    @if($punyaRiwayat)
                        <div class="p-3.5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-xs text-[#945B00] space-y-1">
                            <span class="font-bold block">Memiliki Riwayat Transaksional</span>
                            <p class="text-[11px] leading-relaxed">
                                Akun ini pernah tercatat dalam relasi akademik atau jabatan struktural fakultas. Jika dihapus permanen, sistem akan menempuh jalur <strong>Anonimisasi</strong> demi menjaga integritas data rujukan dan foreign keys.
                            </p>
                        </div>
                    @else
                        <div class="p-3.5 rounded-2xl bg-[#EAF5ED] border border-[#B6DFCA] text-xs text-[#1E6B37]">
                            <span class="font-bold block">Belum Memiliki Relasi</span>
                        </div>
                    @endif
                </div>

                <!-- Berkas Bukti Identitas / Profil -->
                <div id="berkas-profil" class="p-6 rounded-2xl bg-surface border border-slate-warm shadow-xs space-y-4 scroll-mt-24">
                    <div class="pb-3 border-b border-slate-subtle">
                        <h3 class="text-sm font-bold text-carbon">Berkas Bukti Identitas</h3>
                        <p class="text-xs text-carbon-muted">KTM, identitas dosen, atau SK jabatan yang tersimpan pada profil akun.</p>
                    </div>

                    @php
                        $berkasProfilPerJenis = collect($berkasProfilList ?? [])
                            ->filter()
                            ->unique('id')
                            ->groupBy(static fn ($item): string => $item->jenis instanceof \BackedEnum ? $item->jenis->value : (string) $item->jenis);
                    @endphp
                    @forelse($berkasProfilPerJenis as $grupBerkasProfil)
                        @php
                            $contohBerkasProfil = $grupBerkasProfil->first();
                        @endphp
                        <div class="p-3.5 rounded-xl border border-slate-warm bg-carrara/40 space-y-2">
                            <span class="block text-xs font-bold uppercase tracking-wider text-milano">
                                {{ $contohBerkasProfil->jenis->label() }}
                            </span>
                            <x-daftar-versi-berkas-penilaian
                                :berkas-versi="$grupBerkasProfil"
                                label-lihat-sebelumnya="Buka Versi Sebelumnya"
                                label-lihat-aktif="Buka Berkas Aktif"
                                label-badge-sebelumnya="Sebelumnya"
                                label-badge-aktif-revisi="Diperbarui"
                            />
                        </div>
                    @empty
                        <div class="p-3.5 rounded-xl border border-slate-subtle bg-carrara/40 text-xs text-carbon-muted">
                            Belum ada berkas bukti identitas tersimpan pada akun ini.
                        </div>
                    @endforelse

                    @if(! $targetUser->dianonimkan_pada)
                        <form
                            method="POST"
                            action="{{ route('dasbor.super-admin.kelola-akun.ganti-berkas-profil', $targetUser->id) }}"
                            enctype="multipart/form-data"
                            class="pt-3 border-t border-slate-subtle space-y-3"
                        >
                            @csrf
                            <div class="space-y-1">
                                <label for="berkas_profil_admin" class="block text-xs font-semibold text-carbon">
                                    Ganti / Unggah Berkas Identitas <span class="text-status-danger">*</span>
                                </label>
                                <input
                                    id="berkas_profil_admin"
                                    type="file"
                                    name="berkas"
                                    required
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-slate-warm bg-surface text-xs text-carbon file:mr-3 file:rounded-lg file:border-0 file:bg-carrara file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-carbon hover:file:bg-chalk"
                                >
                                <p class="text-xs text-carbon-muted">Format JPG, JPEG, PNG, atau PDF. Maksimal 2 MB.</p>
                            </div>
                            <div class="space-y-1">
                                <label for="alasan_berkas_profil_admin" class="block text-xs font-semibold text-carbon">
                                    Alasan Penggantian (Opsional)
                                </label>
                                <input
                                    id="alasan_berkas_profil_admin"
                                    type="text"
                                    name="alasan"
                                    maxlength="500"
                                    placeholder="Contoh: Pembaruan KTM terbaru mahasiswa"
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

                <!-- Jejak Audit Trail Pengguna -->
                <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                    <div class="pb-3 border-b border-[#C9C5BE]">
                        <h3 class="text-sm font-bold text-[#191919]">Audit Log Trail</h3>
                        <p class="text-xs text-neutral-500">Catatan aktivitas terkini terkait akun ini.</p>
                    </div>

                    <div class="space-y-3 max-h-96 overflow-y-auto pr-1">
                        @forelse($auditLogs as $log)
                            <div class="p-3 rounded-2xl border border-[#C9C5BE]/60 bg-[#F0EDE8]/30 text-xs space-y-1">
                                <div class="flex items-center justify-between text-[10px] text-neutral-500 font-mono">
                                    <span>{{ $log->created_at ? $log->created_at->format('d/m/Y H:i') : '-' }} WITA</span>
                                    <span>{{ $log->ip_address }}</span>
                                </div>
                                <p class="font-bold text-carbon">{{ $log->aksi_label }}</p>
                                @if(!empty($log->data))
                                    <p class="text-[11px] text-neutral-600 font-mono truncate">
                                        {{ json_encode($log->data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}
                                    </p>
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-neutral-500 italic text-center py-4">Belum ada jejak audit log yang tercatat.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL 1: Nonaktifkan Akun -->
        <x-modal nama="nonaktifkan-akun" judul="Konfirmasi Nonaktifkan Akun" ukuran="md">
            <form action="{{ route('dasbor.super-admin.kelola-akun.nonaktifkan', $targetUser->id) }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div class="p-3.5 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-[#BB080B] space-y-1">
                    <span class="font-bold block">Peringatan Penonaktifan:</span>
                    <p class="leading-relaxed">
                        Akun yang dinonaktifkan akan segera diputuskan seluruh sesinya. Pengguna tidak akan dapat masuk kembali hingga diaktifkan oleh Super Admin.
                    </p>
                </div>

                <div class="space-y-1.5">
                    <label class="block font-semibold text-[#191919]">Alasan Penonaktifan <span class="text-[#BB080B]">*</span></label>
                    <textarea 
                        name="alasan" 
                        required 
                        minlength="5"
                        maxlength="500"
                        rows="3" 
                        placeholder="Wajib menyebutkan alasan penonaktifan akun (misal: cuti studi, pelanggaran etik, mutasi)..." 
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    ></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                    <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-nonaktifkan-akun'))">
                        Batal
                    </x-tombol>
                    <x-tombol type="submit" varian="bahaya" ukuran="sm">
                        Konfirmasi Nonaktifkan
                    </x-tombol>
                </div>
            </form>
        </x-modal>

        @if(! $targetUser->dianonimkan_pada)
            <!-- MODAL 2: Aktifkan Kembali Akun -->
            <x-modal nama="aktifkan-akun" judul="Aktivasi Kembali Akun" ukuran="md">
            <form action="{{ route('dasbor.super-admin.kelola-akun.aktifkan', $targetUser->id) }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div class="p-3.5 rounded-2xl bg-[#EAF5ED] border border-[#B6DFCA] text-[#1E6B37] space-y-1">
                    <span class="font-bold block">Aktivasi Akun:</span>
                    <p class="leading-relaxed">
                        Status akun akan dikembalikan menjadi <strong>Aktif</strong> dan masa berlaku diperbarui secara otomatis (+4 tahun dari tanggal aktivasi).
                    </p>
                </div>

                <div class="space-y-1.5">
                    <label class="block font-semibold text-[#191919]">Alasan Pengaktifan <span class="text-[#BB080B]">*</span></label>
                    <textarea 
                        name="alasan" 
                        required 
                        minlength="5"
                        maxlength="500"
                        rows="3" 
                        placeholder="Wajib menyebutkan alasan pengaktifan kembali akun..." 
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    ></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                    <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-aktifkan-akun'))">
                        Batal
                    </x-tombol>
                    <x-tombol type="submit" varian="sukses" ukuran="sm">
                        Aktifkan Akun
                    </x-tombol>
                </div>
            </form>
        </x-modal>
        @endif

        @if(! $targetUser->dianonimkan_pada)
            <!-- MODAL 3: Perpanjang Masa Berlaku (+4 Tahun) -->
            <x-modal nama="perpanjang-akun" judul="Perpanjang Masa Berlaku Akun" ukuran="md">
            <form action="{{ route('dasbor.super-admin.kelola-akun.perpanjang', $targetUser->id) }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <p class="text-neutral-600 leading-relaxed">
                    Masa berlaku akun akan diatur ulang menjadi <strong>4 tahun</strong> dari hari ini (hingga {{ now()->addYears(config('frs.masa_berlaku_tahun', 4))->format('d/m/Y') }}).
                </p>

                <div class="space-y-1.5">
                    <label class="block font-semibold text-[#191919]">Alasan Perpanjangan <span class="text-[#BB080B]">*</span></label>
                    <textarea 
                        name="alasan" 
                        required 
                        minlength="5"
                        maxlength="500"
                        rows="3" 
                        placeholder="Alasan perpanjangan masa aktif (misal: perpanjangan masa studi, penugasan berlanjut)..." 
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    ></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                    <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-perpanjang-akun'))">
                        Batal
                    </x-tombol>
                    <x-tombol type="submit" varian="utama" ukuran="sm">
                        Perpanjang Masa Aktif
                    </x-tombol>
                </div>
            </form>
        </x-modal>
        @endif

        <!-- MODAL 4: Reset Dua Langkah (TOTP) -->
        <x-modal nama="reset-2fa" judul="Reset Autentikasi Dua Langkah" ukuran="md">
            <form action="{{ route('dasbor.super-admin.kelola-akun.reset-2fa', $targetUser->id) }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div class="p-3.5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] space-y-1">
                    <span class="font-bold block">Tindakan Keamanan Super Admin:</span>
                    <p class="leading-relaxed">
                        Aksi ini akan menghapus konfigurasi 2FA akun target (untuk kasus perangkat ponsel hilang). Diperlukan verifikasi kata sandi Super Admin Anda.
                    </p>
                </div>

                <div class="space-y-1.5">
                    <label class="block font-semibold text-[#191919]">Kata Sandi Super Admin <span class="text-[#BB080B]">*</span></label>
                    <input 
                        type="password" 
                        name="password_super_admin" 
                        required 
                        placeholder="Masukkan kata sandi akun Anda" 
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                </div>

                <div class="space-y-1.5">
                    <label class="block font-semibold text-[#191919]">Alasan Reset <span class="text-[#BB080B]">*</span></label>
                    <textarea 
                        name="alasan" 
                        required 
                        minlength="5"
                        maxlength="500"
                        rows="3" 
                        placeholder="Sebutkan alasan permohonan reset 2FA..." 
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    ></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                    <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-reset-2fa'))">
                        Batal
                    </x-tombol>
                    <x-tombol type="submit" varian="bahaya" ukuran="sm">
                        Konfirmasi Reset 2FA
                    </x-tombol>
                </div>
            </form>
        </x-modal>

        <!-- MODAL 5: Hapus Permanen Akun (3 Isian Wajib) -->
        <x-modal nama="hapus-permanen" judul="Hapus Permanen Akun Pengguna" ukuran="md">
            <form action="{{ route('dasbor.super-admin.kelola-akun.hapus', $targetUser->id) }}" method="POST" class="space-y-4 text-xs">
                @csrf
                @method('DELETE')

                <div class="p-3.5 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-[#BB080B] space-y-1.5">
                    <span class="font-bold block text-sm">Tindakan Tidak Dapat Dibatalkan!</span>
                    <p class="leading-relaxed">
                        @if($punyaRiwayat)
                            Akun ini memiliki riwayat relasi/jabatan. Akun akan <strong>dianonimkan</strong> secara permanen, surel & nama disamarkan, dan berkas fisik dihapus.
                        @else
                            Akun ini tidak memiliki riwayat. Seluruh data akun, profil, berkas fisik, dan hak akses akan <strong>dihapus total</strong> dari sistem.
                        @endif
                    </p>
                </div>

                <!-- 1. Kata Sandi Super Admin -->
                <div class="space-y-1.5">
                    <label class="block font-semibold text-[#191919]">
                        1. Kata Sandi Super Admin Anda <span class="text-[#BB080B]">*</span>
                    </label>
                    <input 
                        type="password" 
                        name="password_super_admin" 
                        x-model="passwordHapus" 
                        required 
                        placeholder="Masukkan kata sandi akun Anda" 
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                </div>

                <!-- 2. Alasan Penghapusan -->
                <div class="space-y-1.5">
                    <label class="block font-semibold text-[#191919]">
                        2. Alasan Penghapusan Akun <span class="text-[#BB080B]">*</span>
                    </label>
                    <textarea 
                        name="alasan" 
                        x-model="alasanHapus" 
                        required 
                        minlength="5"
                        maxlength="500"
                        rows="3" 
                        placeholder="Wajib menyebutkan alasan penghapusan akun secara spesifik (min. 5 karakter)..." 
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    ></textarea>
                </div>

                <!-- 3. Teks Konfirmasi Persis "KONFIRMASI" -->
                <div class="space-y-1.5">
                    <label class="block font-semibold text-[#191919]">
                        3. Ketik persis teks <span class="font-mono text-[#BB080B] font-bold">KONFIRMASI</span> <span class="text-[#BB080B]">*</span>
                    </label>
                    <input 
                        type="text" 
                        name="konfirmasi" 
                        x-model="teksKonfirmasiHapus" 
                        required 
                        autocomplete="off"
                        placeholder="Ketik KONFIRMASI (huruf kapital semua)" 
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white font-mono text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                    <p class="text-[11px] text-neutral-500">Tombol konfirmasi di bawah akan aktif setelah Anda mengetik KONFIRMASI.</p>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                    <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-hapus-permanen'))">
                        Batal
                    </x-tombol>
                    <button 
                        type="submit" 
                        :disabled="!bisaHapus()" 
                        :class="bisaHapus() ? 'bg-[#BB080B] hover:bg-[#990609] cursor-pointer' : 'bg-neutral-300 text-neutral-500 cursor-not-allowed'" 
                        class="px-4 py-2 rounded-xl text-white text-xs font-semibold transition-all shadow-xs"
                    >
                        Konfirmasi Hapus Permanen
                    </button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
