<x-layouts.app>
    <x-slot:title>Verifikasi Yudisium - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Verifikasi Yudisium', 'url' => route('dasbor.dosen.tugas.yudisium')],
            ['label' => $pengajuan->nomor_tiket ?? 'Detail']
        ]
    </x-slot:breadcrumbs>

@php
    $tahap = $pengajuan->yudisium?->tahap;
    $tahapVal = $tahap instanceof \App\Enums\TahapYudisium ? $tahap->value : (string) ($tahap ?? '');
    $labelTahap = $tahap instanceof \App\Enums\TahapYudisium ? $tahap->label() : $tahapVal;
    $py = $pengajuan->yudisium;
    $namaProdi = $pengajuan->user?->profilMahasiswa?->prodi?->nama;
    $kelasBadgeTahap = match ($tahapVal) {
        'SiapDiajukan' => 'bg-[#EAF5ED] text-[#1E6B37] border-[#B6DFCA]',
        'RevisiMahasiswa' => 'bg-[#FDE8E8] text-[#BB080B] border-[#F8B4B4]',
        'VerifikasiPa', 'MenungguKaprodi' => 'bg-[#FEF7E8] text-[#945B00] border-[#F7DCB0]',
        default => 'bg-[#F0EDE8] text-[#191919] border-[#C9C5BE]',
    };
    $kaprodiBelumDitetapkan = $kaprodiBelumDitetapkan ?? false;
    $bisaPutusPa = $bisaPutusPa ?? (! ($adalahKaprodi ?? false));
    $bisaPutusKaprodi = $bisaPutusKaprodi ?? false;
    $berkasSuratPersetujuan = $pengajuan->berkasAktif
        ?->first(fn ($berkas) => ($berkas->persyaratan?->kode_slot ?? null) === \App\Services\YudisiumService::KODE_SLOT_SURAT_PERSETUJUAN);
@endphp

<div class="max-w-6xl mx-auto py-6 space-y-6">
    <div class="bg-white p-5 sm:p-6 rounded-2xl border border-[#C9C5BE] shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1.5 min-w-0">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#BB080B]">Verifikasi Yudisium</p>
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#191919] truncate">{{ $pengajuan->user?->name ?? '-' }}</h1>
            <div class="flex flex-wrap items-center gap-2 text-xs text-neutral-600 pt-0.5">
                <span class="px-2.5 py-1 rounded-lg bg-[#F0EDE8] border border-[#C9C5BE] font-mono font-semibold text-[#191919] tabular-nums">
                    NIM {{ $pengajuan->user?->profilMahasiswa?->nim ?? '-' }}
                </span>
                @if(filled($namaProdi))
                    <span class="px-2.5 py-1 rounded-lg bg-[#F0EDE8]/60 border border-[#C9C5BE] font-medium text-[#191919]">
                        {{ $namaProdi }}
                    </span>
                @endif
                @if(filled($pengajuan->nomor_tiket))
                    <span class="px-2.5 py-1 rounded-lg bg-white border border-[#C9C5BE] font-mono text-neutral-600">
                        {{ $pengajuan->nomor_tiket }}
                    </span>
                @endif
            </div>
        </div>
        <div class="shrink-0 self-start sm:self-center">
            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-bold border {{ $kelasBadgeTahap }}">
                {{ $labelTahap ?: '-' }}
            </span>
        </div>
    </div>

    @if(session('status'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm">
            <ul class="list-disc ml-5">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white p-5 sm:p-6 rounded-2xl border border-[#C9C5BE] space-y-4">
        <h2 class="text-base font-bold text-[#191919] border-b border-[#C9C5BE]/60 pb-2.5">Data mahasiswa</h2>
        <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-sm">
            <div class="sm:col-span-2 lg:col-span-3 p-3.5 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]">
                <dt class="text-xs font-semibold text-neutral-500">Judul Skripsi (ID)</dt>
                <dd class="mt-1 font-semibold text-[#191919] leading-relaxed">{{ $py?->judul_skripsi_id ?? '-' }}</dd>
            </div>
            <div class="sm:col-span-2 lg:col-span-3 p-3.5 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]">
                <dt class="text-xs font-semibold text-neutral-500">Judul Skripsi (EN)</dt>
                <dd class="mt-1 font-medium text-[#191919] leading-relaxed">{{ filled($py?->judul_skripsi_en) ? $py->judul_skripsi_en : '-' }}</dd>
            </div>
            <div class="p-3.5 rounded-xl bg-carrara/40 border border-slate-warm">
                <dt class="text-xs font-semibold text-carbon-muted">Nilai Tugas Akhir</dt>
                <dd class="mt-1 font-semibold text-carbon tabular-nums">{{ \App\Models\PendaftaranYudisium::labelNilaiTa($py?->nilai_ta) }}</dd>
            </div>
            <div class="p-3.5 rounded-xl bg-carrara/40 border border-slate-warm">
                <dt class="text-xs font-semibold text-carbon-muted">Ukuran Toga</dt>
                <dd class="mt-1 font-semibold text-carbon">{{ $py?->ukuran_toga ?? '-' }}</dd>
            </div>
            <div class="p-3.5 rounded-xl bg-carrara/40 border border-slate-warm">
                <dt class="text-xs font-semibold text-carbon-muted">IPK Riil (Transkrip)</dt>
                <dd class="mt-1 font-semibold text-carbon tabular-nums">{{ $py?->ipk_riil !== null ? number_format((float) $py->ipk_riil, 2, '.', '') : 'Belum dicatat PA' }}</dd>
            </div>
            <div class="p-3.5 rounded-xl bg-carrara/40 border border-slate-warm">
                <dt class="text-xs font-semibold text-carbon-muted">SKS Riil (Syarat ≥ 144 SKS)</dt>
                <dd class="mt-1 font-semibold text-carbon tabular-nums">{{ $py?->sks_riil !== null ? $py->sks_riil.' SKS' : 'Belum dicatat PA' }}</dd>
            </div>
            <div class="p-3.5 rounded-xl bg-carrara/40 border border-slate-warm">
                <dt class="text-xs font-semibold text-carbon-muted">Keputusan PA</dt>
                <dd class="mt-1 font-semibold text-carbon">{{ $py?->status_pa ?? '-' }}</dd>
            </div>
            <div class="p-3.5 rounded-xl bg-carrara/40 border border-slate-warm">
                <dt class="text-xs font-semibold text-carbon-muted">Keputusan Kaprodi</dt>
                <dd class="mt-1 font-semibold text-carbon">{{ $py?->status_kaprodi ?? '-' }}</dd>
            </div>
        </dl>
        @php
            $semuaTranskripPa = ($pengajuan->berkas ?? collect())
                ->filter(fn ($berkas) => ($berkas->persyaratan?->kode_slot ?? null) === \App\Services\YudisiumService::KODE_SLOT_TRANSKRIP_PA);
            $berkasTranskripPa = $pengajuan->berkasAktif
                ?->first(fn ($berkas) => ($berkas->persyaratan?->kode_slot ?? null) === \App\Services\YudisiumService::KODE_SLOT_TRANSKRIP_PA);
        @endphp
        <div class="p-4 rounded-xl bg-surface border border-slate-warm space-y-2">
            <p class="text-xs font-bold text-carbon">Transkrip Nilai</p>
            <x-daftar-versi-berkas-penilaian
                :berkas-aktif="$berkasTranskripPa"
                :berkas-versi="$semuaTranskripPa"
                pesan-kosong="Belum diunggah mahasiswa."
            />
        </div>
    </div>

    @if($tahapVal === 'VerifikasiPa')
        @if($kaprodiBelumDitetapkan)
            <div class="bg-[#FEF7E8] p-5 rounded-2xl border border-[#F7DCB0] text-sm text-[#945B00] space-y-1.5" role="alert">
                <h2 class="font-bold">Kaprodi belum ditetapkan</h2>
                <p>Kaprodi belum ditetapkan untuk program studi ini. Belum ada tindakan yang dapat dilakukan sampai jabatan Kaprodi ditetapkan.</p>
            </div>
        @elseif($bisaPutusPa)
            <form method="POST" action="{{ route('dasbor.dosen.tugas.yudisium.putus-pa', $pengajuan) }}" class="bg-white p-5 sm:p-6 rounded-2xl border border-[#C9C5BE] space-y-4"
                x-data="{keputusan:'setujui', konfirmasi:false}">
                @csrf
                <input type="hidden" name="keputusan" :value="keputusan">
                <h2 class="font-bold text-[#191919]">Surat Persetujuan Yudisium (checklist PA)</h2>
                <p class="text-xs text-[#66625C]">Centang butir sesuai dokumen resmi. Setelah disetujui, pengajuan diteruskan ke Ketua Program Studi untuk verifikasi dan pengesahan digital.</p>
                <div class="grid md:grid-cols-2 gap-3 text-sm">
                    <label class="flex gap-2 min-h-[44px] items-center"><input type="checkbox" name="syarat_tidak_ada_de" value="1" @checked(old('syarat_tidak_ada_de', $py?->syarat_tidak_ada_de))> Tidak ada nilai D – E</label>
                    <label class="flex gap-2 min-h-[44px] items-center"><input type="checkbox" name="syarat_keuangan_lunas" value="1" @checked(old('syarat_keuangan_lunas', $py?->syarat_keuangan_lunas))> Kewajiban keuangan akademik lunas</label>
                    <label class="flex gap-2 min-h-[44px] items-center"><input type="checkbox" name="kurikulum_universitas" value="1" @checked(old('kurikulum_universitas', $py?->kurikulum_universitas))> Matakuliah wajib Universitas</label>
                    <label class="flex gap-2 min-h-[44px] items-center"><input type="checkbox" name="kurikulum_fakultas" value="1" @checked(old('kurikulum_fakultas', $py?->kurikulum_fakultas))> Matakuliah wajib Fakultas</label>
                    <label class="flex gap-2 min-h-[44px] items-center"><input type="checkbox" name="kurikulum_prodi" value="1" @checked(old('kurikulum_prodi', $py?->kurikulum_prodi))> Matakuliah wajib Program Studi</label>
                    <label class="flex gap-2 min-h-[44px] items-center"><input type="checkbox" name="kurikulum_peminatan" value="1" @checked(old('kurikulum_peminatan', $py?->kurikulum_peminatan))> Matakuliah wajib Peminatan</label>
                    <label class="flex gap-2 min-h-[44px] items-center"><input type="checkbox" name="kurikulum_pilihan" value="1" @checked(old('kurikulum_pilihan', $py?->kurikulum_pilihan))> Matakuliah pilihan</label>
                    <label class="flex gap-2 min-h-[44px] items-center"><input type="checkbox" name="kurikulum_pkl_ppl_magang" value="1" @checked(old('kurikulum_pkl_ppl_magang', $py?->kurikulum_pkl_ppl_magang))> PKL / PPL / Magang selesai</label>
                    <label class="flex flex-col gap-1">
                        <span>
                            IPK Riil (≥ 2,00)
                            <input
                                name="ipk_riil"
                                type="text"
                                inputmode="decimal"
                                maxlength="4"
                                autocomplete="off"
                                placeholder="Contoh: 3.75"
                                value="{{ old('ipk_riil', $py?->ipk_riil) }}"
                                class="ml-2 border {{ $errors->has('ipk_riil') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE]' }} rounded-lg px-2 py-1 w-28 tabular-nums"
                            >
                        </span>
                        <span class="text-[11px] text-[#66625C]">Gunakan titik (.) sebagai pemisah desimal</span>
                        @error('ipk_riil')
                            <span class="text-[11px] font-medium text-[#BB080B]">{{ $message }}</span>
                        @enderror
                    </label>
                    <label>SKS Riil (≥ 144) <input name="sks_riil" type="number" min="144" value="{{ old('sks_riil', $py?->sks_riil) }}" class="ml-2 border border-[#C9C5BE] rounded-lg px-2 py-1 w-24 tabular-nums"></label>
                </div>
                <div class="space-y-1">
                    <textarea name="catatan" class="w-full border {{ $errors->has('catatan') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE]' }} rounded-lg p-3 text-sm" placeholder="Catatan (wajib saat mengembalikan untuk revisi)">{{ old('catatan') }}</textarea>
                    @error('catatan')
                        <p class="text-xs font-medium text-[#BB080B]">{{ $message }}</p>
                    @enderror
                </div>
                @error('keputusan')
                    <p class="text-xs font-medium text-[#BB080B]">{{ $message }}</p>
                @enderror
                <div class="flex flex-wrap gap-3">
                    <button type="button" @click="keputusan='setujui'; konfirmasi=true" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-[#1E6B37] text-white text-sm font-semibold hover:bg-[#17542b] transition-colors">Setujui Surat Persetujuan</button>
                    <button type="button" @click="keputusan='tolak'; konfirmasi=true" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-sm font-semibold hover:bg-[#990609] transition-colors">Kembalikan untuk Revisi</button>
                </div>
                <div x-show="konfirmasi" x-cloak class="p-4 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] text-sm">
                    <p>Keputusan: <strong x-text="keputusan === 'setujui' ? 'Ya — Setujui & teruskan ke Kaprodi untuk pengesahan digital' : 'Tidak — Kembalikan ke Mahasiswa dengan catatan'"></strong></p>
                    <div class="flex gap-2 mt-3">
                        <button type="submit" class="min-h-[40px] px-4 py-2 rounded-lg bg-[#BB080B] text-white text-xs font-semibold">Ya, Simpan Keputusan</button>
                        <button type="button" @click="konfirmasi=false" class="min-h-[40px] px-4 py-2 rounded-lg border border-[#C9C5BE] bg-white text-xs font-semibold">Batal</button>
                    </div>
                </div>
            </form>
        @else
            <div class="bg-[#FEF7E8] p-5 rounded-2xl border border-[#F7DCB0] text-sm text-[#945B00]">
                Pengajuan masih menunggu verifikasi dan checklist dari Dosen Pembimbing Akademik.
            </div>
        @endif
    @elseif($tahapVal === 'MenungguKaprodi')
        <div class="bg-white p-5 sm:p-6 rounded-2xl border border-[#C9C5BE] space-y-4">
            <div class="border-b border-[#C9C5BE]/60 pb-2.5 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-[#191919]">Ringkasan Checklist Dosen PA</h2>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]">PA: {{ $py?->status_pa ?? 'Disetujui' }}</span>
            </div>
            <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]">
                    <dt class="text-[#66625C]">Dosen PA</dt>
                    <dd class="mt-0.5 font-semibold text-[#191919]">{{ $py?->ttd_pa_nama ?? $py?->dosenPa?->name ?? '-' }}</dd>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]">
                    <dt class="text-[#66625C]">Waktu Persetujuan PA</dt>
                    <dd class="mt-0.5 font-semibold text-[#191919] tabular-nums">{{ $py?->ttd_pa_waktu ? $py->ttd_pa_waktu->copy()->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}</dd>
                </div>
                <div class="p-3 rounded-xl bg-carrara/40 border border-slate-warm">
                    <dt class="text-carbon-muted">IPK Riil (Sudah Termasuk TA)</dt>
                    <dd class="mt-0.5 font-bold text-carbon tabular-nums">{{ $py?->ipk_riil !== null ? number_format((float) $py->ipk_riil, 2, '.', '') : '-' }}</dd>
                </div>
                <div class="p-3 rounded-xl bg-carrara/40 border border-slate-warm">
                    <dt class="text-carbon-muted">SKS Riil (Minimal 144 SKS)</dt>
                    <dd class="mt-0.5 font-bold text-carbon tabular-nums">{{ $py?->sks_riil !== null ? $py->sks_riil.' SKS' : '-' }}</dd>
                </div>
            </dl>
            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-[#403E3B]">
                @foreach([
                    ['syarat_tidak_ada_de', 'Tidak ada nilai D – E'],
                    ['syarat_keuangan_lunas', 'Kewajiban keuangan akademik lunas'],
                    ['kurikulum_universitas', 'Matakuliah wajib Universitas'],
                    ['kurikulum_fakultas', 'Matakuliah wajib Fakultas'],
                    ['kurikulum_prodi', 'Matakuliah wajib Program Studi'],
                    ['kurikulum_peminatan', 'Matakuliah wajib Peminatan'],
                    ['kurikulum_pilihan', 'Matakuliah pilihan'],
                    ['kurikulum_pkl_ppl_magang', 'PKL / PPL / Magang selesai'],
                ] as [$kolom, $labelButir])
                    <li class="flex items-center gap-2 p-2.5 rounded-xl bg-[#F0EDE8]/40 border border-[#E2DFD9]">
                        <span class="font-bold {{ ($py?->$kolom ?? false) ? 'text-[#1E6B37]' : 'text-[#BB080B]' }}">{{ ($py?->$kolom ?? false) ? '✓' : '×' }}</span>
                        <span>{{ $labelButir }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        @if($kaprodiBelumDitetapkan)
            <div class="bg-[#FEF7E8] p-5 rounded-2xl border border-[#F7DCB0] text-sm text-[#945B00] space-y-1.5" role="alert">
                <h2 class="font-bold">Kaprodi belum ditetapkan</h2>
                <p>Kaprodi belum ditetapkan untuk program studi ini. Belum ada tindakan yang dapat dilakukan sampai jabatan Kaprodi ditetapkan.</p>
            </div>
        @elseif($bisaPutusKaprodi)
            @if(filled($py?->catatan_kaprodi))
                <div class="p-4 rounded-2xl bg-status-warning-bg border border-status-warning-border text-xs text-status-warning space-y-1" role="alert">
                    <p class="font-bold">Catatan Pengembalian untuk Pemeriksaan Ulang</p>
                    <p class="leading-relaxed">{{ $py->catatan_kaprodi }}</p>
                </div>
            @endif
            <form method="POST" action="{{ route('dasbor.dosen.tugas.yudisium.putus-kaprodi', $pengajuan) }}" class="bg-surface p-5 sm:p-6 rounded-2xl border border-slate-warm space-y-4"
                x-data="{keputusan:'setujui', konfirmasi:false}">
                @csrf
                <input type="hidden" name="keputusan" :value="keputusan">
                <div>
                    <h2 class="text-base font-bold text-carbon">Verifikasi &amp; Pengesahan Ketua Program Studi</h2>
                    <p class="mt-1 text-xs text-carbon-muted">
                        Periksa angka akademik di bawah. Anda dapat mengoreksi IPK Riil, SKS Riil, atau Nilai Tugas Akhir secara langsung sebelum mengesahkan ulang Surat Persetujuan Yudisium, atau mengembalikan ke Dosen PA / Mahasiswa.
                    </p>
                </div>

                <div class="p-4 rounded-xl bg-carrara/50 border border-slate-warm space-y-3">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-carbon">Koreksi Nilai Akademik (Opsional)</h3>
                        <p class="text-xs text-carbon-muted mt-0.5">Biarkan sesuai nilai yang tertera jika tidak ada kekeliruan. Perubahan akan tercatat pada jejak audit dan otomatis tercetak di SPY terbaru.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="space-y-1">
                            <label for="kaprodi_ipk_riil" class="block font-semibold text-carbon">IPK Riil (2.00 – 4.00)</label>
                            <input
                                id="kaprodi_ipk_riil"
                                name="ipk_riil"
                                type="text"
                                inputmode="decimal"
                                maxlength="4"
                                autocomplete="off"
                                placeholder="Contoh: 3.75"
                                value="{{ old('ipk_riil', $py?->ipk_riil !== null ? number_format((float) $py->ipk_riil, 2, '.', '') : '') }}"
                                class="w-full min-h-[44px] px-3 py-2 rounded-xl border {{ $errors->has('ipk_riil') ? 'border-status-danger bg-status-danger-bg/20' : 'border-slate-warm bg-surface' }} text-sm text-carbon tabular-nums"
                            >
                            @error('ipk_riil')
                                <p class="text-xs font-medium text-status-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-1">
                            <label for="kaprodi_sks_riil" class="block font-semibold text-carbon">SKS Riil (≥ 144)</label>
                            <input
                                id="kaprodi_sks_riil"
                                name="sks_riil"
                                type="number"
                                min="144"
                                max="250"
                                placeholder="Contoh: 144"
                                value="{{ old('sks_riil', $py?->sks_riil) }}"
                                class="w-full min-h-[44px] px-3 py-2 rounded-xl border {{ $errors->has('sks_riil') ? 'border-status-danger bg-status-danger-bg/20' : 'border-slate-warm bg-surface' }} text-sm text-carbon tabular-nums"
                            >
                            @error('sks_riil')
                                <p class="text-xs font-medium text-status-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        @php
                            $opsiNilaiTaKaprodi = \App\Models\PendaftaranYudisium::opsiDropdownNilaiTa();
                            $nilaiTaTerpilihKaprodi = (string) old('nilai_ta', $py?->nilai_ta ?? '');
                            $nilaiTaTerpilihKaprodiNormal = strtoupper(trim($nilaiTaTerpilihKaprodi));
                            $adalahNilaiTaLama = $nilaiTaTerpilihKaprodiNormal !== '' && ! array_key_exists($nilaiTaTerpilihKaprodiNormal, $opsiNilaiTaKaprodi);
                        @endphp
                        <div class="space-y-1">
                            <label for="kaprodi_nilai_ta" class="block font-semibold text-carbon">Nilai Tugas Akhir (Minimal B)</label>
                            <select
                                id="kaprodi_nilai_ta"
                                name="nilai_ta"
                                class="w-full min-h-[44px] px-3 py-2 rounded-xl border {{ $errors->has('nilai_ta') ? 'border-status-danger bg-status-danger-bg/20' : 'border-slate-warm bg-surface' }} text-sm text-carbon"
                            >
                                <option value="">Pertahankan nilai saat ini</option>
                                @if($adalahNilaiTaLama)
                                    <option value="{{ $nilaiTaTerpilihKaprodi }}" selected>{{ \App\Models\PendaftaranYudisium::labelNilaiTa($nilaiTaTerpilihKaprodi) }} (Data Lama)</option>
                                @endif
                                @foreach($opsiNilaiTaKaprodi as $kodeNilai => $labelNilai)
                                    <option value="{{ $kodeNilai }}" @selected($nilaiTaTerpilihKaprodiNormal === $kodeNilai)>{{ $labelNilai }}</option>
                                @endforeach
                            </select>
                            @error('nilai_ta')
                                <p class="text-xs font-medium text-status-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <label class="flex items-start gap-2.5 p-3.5 rounded-xl bg-carrara/40 border {{ $errors->has('konfirmasi_kaprodi') ? 'border-status-danger bg-status-danger-bg/20' : 'border-slate-warm' }} text-sm cursor-pointer">
                    <input type="checkbox" name="konfirmasi_kaprodi" value="1" @checked(old('konfirmasi_kaprodi')) class="mt-0.5 w-4 h-4 rounded border-slate-warm text-milano focus:ring-milano">
                    <span>Saya telah memeriksa data mahasiswa, Transkrip Nilai, dan checklist Dosen PA untuk pengesahan Surat Persetujuan Yudisium.</span>
                </label>
                @error('konfirmasi_kaprodi')
                    <p class="text-xs font-medium text-status-danger">{{ $message }}</p>
                @enderror
                <div class="space-y-1">
                    <label for="kaprodi_catatan" class="block text-xs font-semibold text-carbon">
                        Keterangan Hasil Pemeriksaan Kaprodi <span class="text-milano">*</span>
                    </label>
                    <textarea
                        id="kaprodi_catatan"
                        name="catatan"
                        rows="3"
                        required
                        minlength="3"
                        class="w-full border {{ $errors->has('catatan') ? 'border-status-danger bg-status-danger-bg/20' : 'border-slate-warm bg-surface' }} rounded-xl p-3 text-sm text-carbon"
                        placeholder="Contoh: Transkrip nilai, IPK, SKS (≥ 144), dan kelengkapan yudisium telah diperiksa dan sesuai."
                    >{{ old('catatan') }}</textarea>
                    <p class="text-xs text-carbon-muted">Wajib diisi sebagai keterangan resmi hasil pemeriksaan Kaprodi untuk semua keputusan (setujui, kembalikan ke Dosen PA, maupun kembalikan ke mahasiswa).</p>
                    @error('catatan')
                        <p class="text-xs font-medium text-status-danger">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex flex-wrap gap-3">
                    <button type="button" @click="keputusan='setujui'; konfirmasi=true" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-status-success text-white text-sm font-semibold hover:bg-status-success/90 transition-colors">Setujui &amp; Terbitkan TTD Digital</button>
                    <button type="button" @click="keputusan='kembalikan_pa'; konfirmasi=true" class="min-h-[44px] px-4 py-2.5 rounded-xl border border-status-warning bg-status-warning-bg text-status-warning text-sm font-semibold hover:bg-status-warning-border/40 transition-colors">Kembalikan ke Dosen PA</button>
                    <button type="button" @click="keputusan='tolak'; konfirmasi=true" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-milano text-white text-sm font-semibold hover:bg-milano-hover transition-colors">Kembalikan ke Mahasiswa</button>
                </div>
                <div x-show="konfirmasi" x-cloak class="p-4 rounded-xl bg-status-warning-bg border border-status-warning-border text-sm text-carbon">
                    <p>Keputusan: <strong x-text="keputusan === 'setujui' ? 'Setujui — Terbitkan QR digital Kaprodi & masukkan surat otomatis ke berkas' : (keputusan === 'kembalikan_pa' ? 'Kembalikan ke Dosen PA — Minta Dosen PA memeriksa ulang checklist & angka riil' : 'Kembalikan ke Mahasiswa — Minta mahasiswa memperbaiki data yudisium')"></strong></p>
                    <div class="flex gap-2 mt-3">
                        <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl bg-milano text-white text-xs font-semibold hover:bg-milano-hover transition-colors">Ya, Simpan Keputusan</button>
                        <button type="button" @click="konfirmasi=false" class="min-h-[44px] px-4 py-2 rounded-xl border border-slate-warm bg-surface text-carbon-body text-xs font-semibold hover:bg-carrara transition-colors">Batal</button>
                    </div>
                </div>
            </form>
        @else
            <div class="bg-[#FEF7E8] p-5 rounded-2xl border border-[#F7DCB0] text-sm text-[#945B00]">
                Checklist Dosen PA telah disetujui. Menunggu verifikasi dan pengesahan digital Ketua Program Studi.
            </div>
        @endif
    @elseif($tahapVal === 'SiapDiajukan')
        <div class="bg-[#EAF5ED] p-5 rounded-2xl border border-[#B6DFCA] text-sm text-[#1E6B37] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1">
                <h2 class="font-bold">Surat Persetujuan Yudisium telah disahkan</h2>
                <p class="text-xs text-status-success/90">
                    Disetujui Dosen PA dan Ketua Program Studi dengan kode QR terpisah. Berkas telah masuk otomatis ke persyaratan mahasiswa.
                </p>
                @if(filled($py?->catatan_kaprodi))
                    <p class="text-xs text-carbon bg-surface/80 border border-status-success-border rounded-xl px-3 py-2 mt-2">
                        <strong>Keterangan Pemeriksaan Kaprodi:</strong> {{ $py->catatan_kaprodi }}
                    </p>
                @endif
            </div>
            @if($berkasSuratPersetujuan)
                <div class="flex flex-wrap gap-2 shrink-0">
                    <a href="{{ route('berkas.lihat', $berkasSuratPersetujuan) }}" target="_blank" rel="noopener" class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl bg-white border border-[#B6DFCA] text-[#1E6B37] text-xs font-semibold hover:bg-[#EAF5ED]">Lihat PDF</a>
                    <a href="{{ route('berkas.unduh', $berkasSuratPersetujuan) }}" class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl bg-[#1E6B37] text-white text-xs font-semibold hover:bg-[#17542b]">Unduh PDF</a>
                </div>
            @endif
        </div>
    @else
        <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE] text-sm text-neutral-700">
            Pengajuan tidak sedang menunggu keputusan PA maupun Kaprodi (tahap: <strong>{{ $labelTahap }}</strong>).
        </div>
    @endif

    @php
        $jejak = $logTrail ?? ['items' => [], 'total' => 0, 'dipotong' => false];
    @endphp
    <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE] space-y-4">
        <div class="border-b border-[#C9C5BE]/60 pb-3">
            <h2 class="text-base font-bold text-[#191919]">Jejak Kegiatan</h2>
            <p class="text-xs text-neutral-500">
                @if($jejak['dipotong'] ?? false)
                    Menampilkan 5 kegiatan terakhir dari {{ $jejak['total'] }} kegiatan (waktu WITA).
                @else
                    Riwayat proses pengajuan yudisium (waktu WITA).
                @endif
            </p>
        </div>
        <x-linimasa :items="$jejak['items'] ?? []" />
    </div>
</div>
</x-layouts.app>
