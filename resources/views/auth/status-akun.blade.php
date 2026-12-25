<x-layouts.auth>
    <x-slot:title>Status Verifikasi Akun - FRS UTS</x-slot:title>

    @php
        $currentUser = Auth::user();
        if ($currentUser) {
            $status = is_string($currentUser->status_akun) ? $currentUser->status_akun : $currentUser->status_akun?->value;
        } else {
            $status = request()->query('contoh', 'menunggu');
            if (!in_array($status, ['menunggu', 'ditolak', 'nonaktif', 'aktif'])) {
                $status = 'menunggu';
            }
        }

        $riwayatPenolakan = $riwayatPenolakan ?? collect();

        $peranNama = $currentUser?->perans->first()?->nama ?? 'Pengguna Sivitas';
        if ($currentUser?->profilMahasiswa?->prodi) {
            $peranNama .= ' (' . $currentUser->profilMahasiswa->prodi->nama . ')';
        } elseif ($currentUser?->profilDosen?->prodi) {
            $peranNama .= ' (' . $currentUser->profilDosen->prodi->nama . ')';
        }
    @endphp

    <div 
        x-data="{ 
            bukaFormPerbaikan: @js($errors->any()) 
        }"
        class="bg-white rounded-3xl border border-[#C9C5BE] p-6 sm:p-8 lg:p-10 shadow-xs space-y-6"
    >
        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5EA] border border-[#A3D9A5] text-xs text-[#1E6B37] font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1">
                <div class="font-bold">Terdapat kendala:</div>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Header Status -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#C9C5BE] pb-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#BB080B]">Status Pendaftaran Akun</span>
                <h1 class="text-xl font-extrabold text-[#191919]">Hasil Verifikasi Berkas</h1>
            </div>

            @if(!Auth::check())
                <!-- Pengalih Contoh (Hanya Mode Tamu / Demo) -->
                <div class="inline-flex p-1 rounded-xl bg-[#E8E5DF] border border-[#C9C5BE] text-xs">
                    <a 
                        href="{{ route('status-akun', ['contoh' => 'menunggu']) }}" 
                        class="min-h-[38px] px-3 py-1.5 rounded-lg font-semibold inline-flex items-center transition-all {{ $status === 'menunggu' ? 'bg-[#945B00] text-white shadow-2xs' : 'text-[#191919] hover:bg-white/60' }}"
                    >
                        Menunggu
                    </a>
                    <a 
                        href="{{ route('status-akun', ['contoh' => 'ditolak']) }}" 
                        class="min-h-[38px] px-3 py-1.5 rounded-lg font-semibold inline-flex items-center transition-all {{ $status === 'ditolak' ? 'bg-[#BB080B] text-white shadow-2xs' : 'text-[#191919] hover:bg-white/60' }}"
                    >
                        Ditolak
                    </a>
                    <a 
                        href="{{ route('status-akun', ['contoh' => 'nonaktif']) }}" 
                        class="min-h-[38px] px-3 py-1.5 rounded-lg font-semibold inline-flex items-center transition-all {{ $status === 'nonaktif' ? 'bg-[#191919] text-white shadow-2xs' : 'text-[#191919] hover:bg-white/60' }}"
                    >
                        Nonaktif
                    </a>
                </div>
            @endif
        </div>

        @if($status === 'menunggu')
            <!-- 1. STATUS: MENUNGGU VERIFIKASI -->
            <div class="space-y-6">
                <div class="p-4 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-[#945B00] text-white flex items-center justify-center font-bold text-sm shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#945B00] block">Status Pendaftaran</span>
                        <h2 class="text-base font-extrabold text-[#945B00]">Menunggu Konfirmasi</h2>
                    </div>
                </div>

                <div class="space-y-3 text-xs text-[#403E3B] leading-relaxed">
                    <p>
                        Pendaftaran akun Anda telah berhasil dicatat. Silakan tunggu konfirmasi pengaktifan akun Anda.
                    </p>
                    <p>
                        Setelah akun dikonfirmasi, hak akses dashboard akademik Anda akan langsung aktif.
                    </p>
                </div>

                @if($riwayatPenolakan->isNotEmpty())
                    <div class="p-4 rounded-2xl bg-[#FDE8E8]/70 border border-[#F8B4B4] space-y-2.5 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-[#BB080B] uppercase tracking-wider">Riwayat Catatan Penolakan Sebelumnya</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#BB080B]/10 text-[#BB080B]">
                                {{ $riwayatPenolakan->count() }} Catatan
                            </span>
                        </div>
                        <p class="text-[11px] text-[#403E3B]">
                            Catatan penolakan terdahulu tetap disimpan sebagai referensi selama pengajuan ulang Anda ditinjau.
                        </p>
                        <div class="space-y-2">
                            @foreach($riwayatPenolakan as $idx => $logTolak)
                                <div class="p-3 rounded-xl bg-white border border-[#F8B4B4] space-y-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#66625C]">
                                        <span class="font-bold text-[#BB080B]">Penolakan #{{ $riwayatPenolakan->count() - $idx }}</span>
                                        <span class="font-mono tabular-nums">
                                            {{ $logTolak->created_at?->setTimezone('Asia/Makassar')->format('d/m/Y · H.i') }} WITA
                                        </span>
                                    </div>
                                    <p class="text-[#191919] leading-relaxed font-medium">
                                        &ldquo;{{ $logTolak->data['alasan'] ?? '-' }}&rdquo;
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Kartu Ringkasan Data Pengajuan -->
                <div class="bg-[#F0EDE8]/60 rounded-2xl border border-[#C9C5BE] p-4 text-xs space-y-2">
                    <span class="font-bold text-[#191919] block border-b border-[#C9C5BE] pb-1.5">
                        Ringkasan Data Pendaftar:
                    </span>
                    <div class="grid grid-cols-3 gap-1">
                        <span class="text-[#66625C]">Nama Pendaftar</span>
                        <span class="col-span-2 font-medium text-[#191919]">: {{ $currentUser?->nama ?? 'Ahmad Syahrul Ramadhan' }}</span>
                    </div>
                    <div class="grid grid-cols-3 gap-1">
                        <span class="text-[#66625C]">Peran Diajukan</span>
                        <span class="col-span-2 font-medium text-[#191919]">: {{ $peranNama }}</span>
                    </div>
                    <div class="grid grid-cols-3 gap-1">
                        @if($currentUser && $currentUser->profilMahasiswa && ! $currentUser->email)
                            <span class="text-[#66625C]">NIM Masuk</span>
                            <span class="col-span-2 font-mono font-medium text-[#191919]">: {{ $currentUser->profilMahasiswa->nim }}</span>
                        @else
                            <span class="text-[#66625C]">Surel Masuk</span>
                            <span class="col-span-2 font-medium text-[#191919]">: {{ $currentUser ? ($currentUser->email ?: '-') : 'ahmad.syahrul@uts.ac.id' }}</span>
                        @endif
                    </div>
                    <div class="grid grid-cols-3 gap-1">
                        <span class="text-[#66625C]">Waktu Pendaftaran</span>
                        <span class="col-span-2 font-mono font-medium text-[#191919]">: {{ $currentUser?->created_at ? $currentUser->created_at->format('d/m/Y · H.i') . ' WITA' : '09/11/2026 · 08.45 WITA' }}</span>
                    </div>
                    @if(isset($berkas) && $berkas)
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-2 border-t border-slate-warm/40 items-start">
                            <span class="text-carbon-muted">Berkas Terlampir</span>
                            <div class="sm:col-span-2 space-y-2 min-w-0">
                                <span class="block font-medium text-carbon break-all">{{ $berkas->nama_asli }}</span>
                                <x-aksi-berkas
                                    :lihat-url="route('berkas.lihat', $berkas->id)"
                                    label-lihat="Lihat Berkas"
                                />
                            </div>
                        </div>
                    @endif

                    @if(Auth::check())
                        <div class="pt-3 border-t border-slate-warm/50 space-y-2" x-data="{ bukaGantiBerkas: @js($errors->has('berkas')) }">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-carbon">Keliru mengunggah berkas identitas?</span>
                                <button
                                    type="button"
                                    @click="bukaGantiBerkas = !bukaGantiBerkas"
                                    class="min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-warm bg-surface text-xs font-semibold text-carbon hover:bg-chalk transition-colors"
                                >
                                    <span x-text="bukaGantiBerkas ? 'Tutup Form' : 'Ganti Berkas Identitas'">Ganti Berkas Identitas</span>
                                </button>
                            </div>
                            <form
                                x-show="bukaGantiBerkas"
                                x-cloak
                                method="POST"
                                action="{{ route('status-akun.ganti-berkas') }}"
                                enctype="multipart/form-data"
                                class="p-3.5 rounded-xl bg-surface border border-slate-warm space-y-3"
                            >
                                @csrf
                                <div class="space-y-1">
                                    <label for="ganti_berkas_menunggu" class="block text-xs font-semibold text-carbon">
                                        Pilih Berkas Identitas Baru <span class="text-status-danger">*</span>
                                    </label>
                                    <input
                                        id="ganti_berkas_menunggu"
                                        type="file"
                                        name="berkas"
                                        required
                                        accept=".jpg,.jpeg,.png,.pdf"
                                        class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-slate-warm bg-surface text-xs text-carbon file:mr-3 file:rounded-lg file:border-0 file:bg-carrara file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-carbon hover:file:bg-chalk"
                                    >
                                    <p class="text-xs text-carbon-muted">Format JPG, JPEG, PNG, atau PDF. Maksimal 2 MB.</p>
                                    @error('berkas')
                                        <p class="text-xs font-medium text-status-danger">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div class="flex justify-end">
                                    <button
                                        type="submit"
                                        class="min-h-[44px] px-4 py-2 rounded-xl bg-milano text-white text-xs font-semibold hover:bg-milano-hover transition-colors"
                                    >
                                        Unggah Berkas Pengganti
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif
                </div>

                <div class="pt-2 flex flex-wrap gap-3">
                    <a 
                        href="{{ route('beranda') }}" 
                        class="min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        Kembali ke Beranda
                    </a>
                    @if(Auth::check())
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button 
                                type="submit" 
                                class="min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-[#403E3B] hover:bg-[#E8E5DF] text-xs font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                                Keluar Akun
                            </button>
                        </form>
                    @endif
                </div>
            </div>

        @elseif($status === 'ditolak')
            <!-- 2. STATUS: DITOLAK -->
            <div class="space-y-6">
                <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-[#BB080B] text-white flex items-center justify-center font-bold text-sm shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    </div>
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#BB080B] block">Hasil Verifikasi</span>
                        <h2 class="text-base font-extrabold text-[#BB080B]">Pendaftaran Akun Ditolak</h2>
                    </div>
                </div>

                <div class="space-y-2 text-xs">
                    <span class="font-bold text-[#191919] uppercase tracking-wider block">Alasan Penolakan Terbaru:</span>
                    <div class="p-4 rounded-xl bg-white border-2 border-[#BB080B]/30 text-[#191919] leading-relaxed font-medium">
                        &ldquo;{{ $currentUser?->alasan_penolakan ?: 'Foto Kartu Tanda Mahasiswa (KTM) yang diunggah buram dan tidak terbaca jelas. Mohon unggah ulang berkas asli yang tampak jelas dan pastikan nomor identitas NIM sesuai.' }}&rdquo;
                    </div>
                    @if($currentUser?->diverifikasi_pada)
                        <p class="text-[11px] text-[#66625C] pt-1">
                            Ditinjau oleh Super Admin pada: <span class="font-mono font-semibold text-[#191919]">{{ $currentUser->diverifikasi_pada->format('d/m/Y · H.i') }} WITA</span>
                        </p>
                    @endif
                </div>

                @if($riwayatPenolakan->count() > 1)
                    <div class="p-4 rounded-2xl bg-[#FDE8E8]/50 border border-[#F8B4B4] space-y-2 text-xs">
                        <span class="font-bold text-[#BB080B] uppercase tracking-wider block">Riwayat Penolakan Sebelumnya</span>
                        <div class="space-y-2">
                            @foreach($riwayatPenolakan as $idx => $logTolak)
                                <div class="p-3 rounded-xl bg-white border border-[#F8B4B4] space-y-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#66625C]">
                                        <span class="font-bold text-[#BB080B]">Penolakan ke-{{ $riwayatPenolakan->count() - $idx }}</span>
                                        <span class="font-mono tabular-nums">
                                            {{ $logTolak->created_at?->setTimezone('Asia/Makassar')->format('d/m/Y · H.i') }} WITA
                                        </span>
                                    </div>
                                    <p class="text-[#191919] leading-relaxed font-medium">
                                        &ldquo;{{ $logTolak->data['alasan'] ?? '-' }}&rdquo;
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Bagian Form Perbaikan Data -->
                <div x-show="bukaFormPerbaikan" x-transition class="p-5 rounded-2xl bg-[#F0EDE8]/70 border border-[#C9C5BE] space-y-4 text-xs">
                    <div class="border-b border-[#C9C5BE] pb-2">
                        <h3 class="font-bold text-sm text-[#191919]">Formulir Perbaikan Data & Unggah Ulang Berkas</h3>
                        <p class="text-[#66625C] text-[11px]">Silakan perbaiki data yang diminta dan lampirkan kembali dokumen pendukung yang valid.</p>
                    </div>

                    @php
                        $catatanPerbaikanAktif = $currentUser?->alasan_penolakan ?: ($riwayatPenolakan->first()?->data['alasan'] ?? null);
                    @endphp
                    @if($catatanPerbaikanAktif)
                        <div class="p-3.5 rounded-xl bg-[#FDE8E8] border border-[#F8B4B4] space-y-1">
                            <span class="font-bold text-[#BB080B] uppercase tracking-wider text-[10px] block">Catatan yang Harus Diperbaiki:</span>
                            <p class="text-[#191919] font-medium leading-relaxed">&ldquo;{{ $catatanPerbaikanAktif }}&rdquo;</p>
                        </div>
                    @endif

                    <form action="{{ route('status-akun.perbaiki') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div>
                            <label class="font-bold text-[#191919] block mb-1">Nama Lengkap <span class="text-[#BB080B]">*</span></label>
                            <input 
                                type="text" 
                                name="nama" 
                                value="{{ old('nama', $currentUser?->nama) }}" 
                                placeholder="Sesuai KTP"
                                required 
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-[#191919] text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                        </div>

                        @php
                            $rawWaStatus = (string) old('no_wa', $currentUser?->profilMahasiswa?->no_wa ?? $currentUser?->profilDosen?->no_wa ?? $currentUser?->profilPejabat?->no_wa ?? '');
                            $digitsWaStatus = preg_replace('/[^0-9]/', '', $rawWaStatus) ?? '';
                            if (str_starts_with($digitsWaStatus, '628')) {
                                $digitsWaStatus = substr($digitsWaStatus, 3);
                            } elseif (str_starts_with($digitsWaStatus, '08')) {
                                $digitsWaStatus = substr($digitsWaStatus, 2);
                            } elseif (str_starts_with($digitsWaStatus, '8')) {
                                $digitsWaStatus = substr($digitsWaStatus, 1);
                            }
                            $waSisaStatus = substr($digitsWaStatus, 0, 11);
                        @endphp
                        <div x-data="{ waSisa: '{{ $waSisaStatus }}' }">
                            <div class="flex items-center justify-between mb-1">
                                <label class="font-bold text-[#191919]">Nomor WhatsApp Aktif <span class="text-[#BB080B]">*</span></label>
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
                                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-[#191919] text-xs font-mono focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                            </div>
                            <input type="hidden" name="no_wa" :value="waSisa ? '08' + waSisa : ''">
                        </div>

                        @if($currentUser?->profilMahasiswa)
                            <div>
                                <label class="font-bold text-[#191919] block mb-1">Alamat Domisili</label>
                                <textarea 
                                    name="alamat" 
                                    rows="2" 
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-[#191919] text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >{{ old('alamat', $currentUser->profilMahasiswa->alamat) }}</textarea>
                            </div>
                        @endif

                        <div>
                            <label class="font-bold text-[#191919] block mb-1">Unggah Berkas Baru (KTM / Bukti Identitas) <span class="text-[#66625C] font-normal">(Opsional)</span></label>
                            <x-unggah-berkas 
                                name="berkas"
                                label=""
                                :max-mb="2"
                                bantuan="Format JPG, JPEG, PNG, atau PDF (Maks. 2 MB)"
                                :galat="$errors->first('berkas')"
                            />
                        </div>

                        <div class="pt-2 flex items-center gap-2">
                            <button 
                                type="submit" 
                                class="min-h-[44px] px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                                Simpan & Ajukan Ulang Verifikasi
                            </button>
                            <button 
                                type="button" 
                                @click="bukaFormPerbaikan = false" 
                                class="min-h-[44px] px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-[#403E3B] hover:bg-[#E8E5DF] text-xs font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                                Batal
                            </button>
                        </div>
                    </form>
                </div>

                <div x-show="!bukaFormPerbaikan" class="pt-2 flex flex-wrap gap-3">
                    <button 
                        type="button"
                        @click="bukaFormPerbaikan = true" 
                        class="min-h-[44px] px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        Perbaiki Data Pendaftaran
                    </button>
                    @if(Auth::check())
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button 
                                type="submit" 
                                class="min-h-[44px] px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-[#403E3B] hover:bg-[#E8E5DF] text-xs font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                                Keluar Akun
                            </button>
                        </form>
                    @endif
                </div>
            </div>

        @elseif($status === 'aktif')
            <!-- 4. STATUS: AKTIF -->
            <div class="space-y-6">
                <div class="p-4 rounded-2xl bg-[#EAF5EA] border border-[#A3D9A5] flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-[#1E6B37] text-white flex items-center justify-center font-bold text-sm shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#1E6B37] block">Status Akun</span>
                        <h2 class="text-base font-extrabold text-[#1E6B37]">Akun Anda Telah Aktif</h2>
                    </div>
                </div>

                <p class="text-xs text-[#403E3B] leading-relaxed">
                    Selamat, akun Anda telah berhasil diverifikasi oleh Super Admin. Seluruh fitur administrasi dan layanan fakultas kini dapat diakses.
                </p>

                <div class="pt-2">
                    <a 
                        href="{{ route('dasbor') }}" 
                        class="min-h-[44px] inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <span>Menuju Halaman Dasbor</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                </div>
            </div>

        @else
            <!-- 3. STATUS: NONAKTIF / MASA BERLAKU HABIS -->
            <div class="space-y-6">
                <div class="p-4 rounded-2xl bg-[#E8E5DF] border border-[#C9C5BE] flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-[#191919] text-white flex items-center justify-center font-bold text-sm shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                    </div>
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#66625C] block">Status Akun</span>
                        <h2 class="text-base font-extrabold text-[#191919]">Akun Nonaktif atau Masa Berlaku Habis</h2>
                    </div>
                </div>

                <div class="space-y-3 text-xs text-[#403E3B] leading-relaxed">
                    <p>
                        Akses akun akademik Anda telah dinonaktifkan sementara atau masa berlaku akun (4 tahun) telah habis.
                    </p>
                    <p>
                        Silakan hubungi Super Admin Fakultas Rekayasa Sistem untuk perpanjangan masa berlaku atau pengaktifan kembali akun Anda.
                    </p>
                </div>

                <div class="pt-2 flex flex-wrap gap-3">
                    <a 
                        href="https://wa.me/6281353840363" 
                        target="_blank" 
                        rel="noopener noreferrer"
                        class="min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        Hubungi Super Admin untuk Aktivasi Kembali
                    </a>
                    <a 
                        href="{{ route('login') }}" 
                        class="min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-[#403E3B] hover:bg-[#E8E5DF] text-xs font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        Kembali ke Halaman Masuk
                    </a>
                </div>
            </div>
        @endif
    </div>
</x-layouts.auth>
