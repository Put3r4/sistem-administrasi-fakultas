<x-layouts.app>
    <x-slot:title>Verifikasi Yudisium - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Verifikasi Yudisium', 'url' => route('dasbor.dosen.tugas.yudisium')],
            ['label' => $pengajuan->nomor_tiket ?? 'Detail']
        ]
    </x-slot:breadcrumbs>

<div class="max-w-6xl mx-auto py-6 space-y-6">
    <div>
        <h1 class="text-xl font-bold text-[#191919]">Verifikasi Yudisium — {{ $pengajuan->pemohon?->name }}</h1>
        <p class="text-sm text-neutral-600">NIM {{ $pengajuan->pemohon?->profilMahasiswa?->nim ?? '-' }} &bull; {{ $pengajuan->pemohon?->profilMahasiswa?->prodi?->nama ?? '' }} &bull; Tahap: <strong>{{ $pengajuan->yudisium?->tahap }}</strong></p>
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

    <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE] space-y-4">
        <div>
            <h2 class="font-bold">Penilaian Berkas</h2>
            <p class="text-xs text-neutral-500 mt-0.5">
                Tandai <strong>Revisi Berkas</strong> hanya pada butir bermasalah (catatan wajib).
                Berkas yang dikembalikan tetap ditampilkan; unggahan revisi pemohon ditandai.
                <strong>Setujui</strong> di akhir menandai semua berkas Sesuai sekaligus.
            </p>
        </div>

        @foreach($persyaratan as $syarat)
            @php
                $pen = $penilaian->get($syarat->id);
                $berkas = $pengajuan->berkasAktif->firstWhere('persyaratan_id', $syarat->id);
                $berkasVersiSlot = $pengajuan->berkas->where('persyaratan_id', $syarat->id)->sortBy('versi');
                $statusPen = $pen?->status;
                $perluRevisi = $statusPen === \App\Enums\StatusPersyaratan::Ditolak->value || $statusPen === \App\Enums\StatusPersyaratan::Ditolak;
            @endphp
            <div class="p-4 rounded-xl border border-[#C9C5BE]/70 grid md:grid-cols-[1fr_auto] gap-3">
                <div>
                    <p class="font-semibold text-sm">{{ $syarat->nama_persyaratan }}</p>
                    <p class="text-xs text-neutral-500">
                        @if($perluRevisi)
                            <strong class="text-[#945B00]">Perlu Revisi</strong>
                        @elseif($statusPen === \App\Enums\StatusPersyaratan::Sesuai->value || $statusPen === \App\Enums\StatusPersyaratan::Sesuai)
                            <strong class="text-emerald-700">Sesuai</strong>
                        @else
                            Belum ditandai
                        @endif
                        @if($berkas && (int) $berkas->versi > 1 && ! $perluRevisi)
                            &bull; <strong class="text-[#1E6B37]">Direvisi pemohon</strong>
                        @endif
                    </p>
                    @if($pen?->catatan && $perluRevisi)
                        <p class="text-xs text-[#945B00] mt-1">Catatan: {{ $pen->catatan }}</p>
                    @endif
                    <x-daftar-versi-berkas-penilaian
                        :berkas-aktif="$berkas"
                        :berkas-versi="$berkasVersiSlot"
                    />
                </div>
                <div class="flex flex-col gap-2">
                    <form method="POST" action="{{ route('dasbor.dosen.tugas.yudisium.nilai', $pengajuan) }}" class="flex flex-col gap-2">
                        @csrf
                        <input type="hidden" name="persyaratan_id" value="{{ $syarat->id }}">
                        <input type="hidden" name="status" value="{{ \App\Enums\StatusPersyaratan::Ditolak->value }}">
                        <input name="catatan" required minlength="5" class="border border-[#C9C5BE] rounded-lg px-2 py-1 text-xs" placeholder="Catatan revisi (wajib)" value="{{ old('catatan', $perluRevisi ? ($pen?->catatan ?? '') : '') }}">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#945B00] text-white text-xs font-semibold">Revisi Berkas</button>
                    </form>
                    @if($perluRevisi)
                        <form method="POST" action="{{ route('dasbor.dosen.tugas.yudisium.nilai', $pengajuan) }}">
                            @csrf
                            <input type="hidden" name="persyaratan_id" value="{{ $syarat->id }}">
                            <input type="hidden" name="status" value="{{ \App\Enums\StatusPersyaratan::Menunggu->value }}">
                            <button type="submit" class="w-full px-3 py-1.5 rounded-lg border border-[#C9C5BE] text-xs font-semibold text-neutral-700">Batalkan Tanda</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    @if(! $adalahKaprodi)
    <form method="POST" action="{{ route('dasbor.dosen.tugas.yudisium.putus-pa', $pengajuan) }}" class="bg-white p-5 rounded-2xl border border-[#C9C5BE] space-y-4"
        x-data="{keputusan:'setujui', konfirmasi:false}">
        @csrf
        <h2 class="font-bold">Keputusan Dosen PA (Form Persetujuan Yudisium)</h2>
        <div class="grid md:grid-cols-2 gap-3 text-sm">
            <label class="flex gap-2"><input type="checkbox" name="syarat_sks_lengkap" value="1" @checked(old('syarat_sks_lengkap', $pengajuan->yudisium?->syarat_sks_lengkap))> SKS lengkap</label>
            <label class="flex gap-2"><input type="checkbox" name="syarat_bebas_tunggakan" value="1" @checked(old('syarat_bebas_tunggakan', $pengajuan->yudisium?->syarat_bebas_tunggakan))> Bebas tunggakan</label>
            <label class="flex gap-2"><input type="checkbox" name="syarat_nilai_lengkap" value="1" @checked(old('syarat_nilai_lengkap', $pengajuan->yudisium?->syarat_nilai_lengkap))> Nilai lengkap</label>
            <label class="flex gap-2"><input type="checkbox" name="syarat_naskah_skripsi" value="1" @checked(old('syarat_naskah_skripsi', $pengajuan->yudisium?->syarat_naskah_skripsi))> Naskah skripsi siap</label>
            <label class="flex gap-2"><input type="checkbox" name="syarat_rekomendasi_kelulusan" value="1" @checked(old('syarat_rekomendasi_kelulusan', $pengajuan->yudisium?->syarat_rekomendasi_kelulusan))> Rekomendasi Kelulusan</label>
            <label class="flex gap-2"><input type="checkbox" name="syarat_tidak_ada_de" value="1"> Tidak ada nilai D/E</label>
            <label class="flex gap-2"><input type="checkbox" name="syarat_keuangan_lunas" value="1"> Keuangan lunas</label>
            <label class="flex gap-2"><input type="checkbox" name="kurikulum_universitas" value="1"> Kurikulum Universitas</label>
            <label class="flex gap-2"><input type="checkbox" name="kurikulum_fakultas" value="1"> Kurikulum Fakultas</label>
            <label class="flex gap-2"><input type="checkbox" name="kurikulum_prodi" value="1"> Kurikulum Prodi</label>
            <label class="flex gap-2"><input type="checkbox" name="kurikulum_peminatan" value="1"> Kurikulum Peminatan</label>
            <label class="flex gap-2"><input type="checkbox" name="kurikulum_pilihan" value="1"> Kurikulum Pilihan</label>
            <label class="flex gap-2"><input type="checkbox" name="kurikulum_pkl_ppl_magang" value="1"> Kurikulum PKL/PPL/Magang</label>
            <label class="flex flex-col gap-1">
                <span>
                    IPK Riil
                    <input
                        name="ipk_riil"
                        type="text"
                        inputmode="decimal"
                        maxlength="4"
                        autocomplete="off"
                        placeholder="Contoh: 3.75"
                        value="{{ old('ipk_riil', $pengajuan->yudisium?->ipk_riil) }}"
                        @keydown="if (!($event.ctrlKey || $event.metaKey || $event.altKey || ['Backspace','Delete','Tab','Enter','Escape','ArrowLeft','ArrowRight','ArrowUp','ArrowDown','Home','End'].includes($event.key))) { const sel = $el.value.slice($el.selectionStart ?? 0, $el.selectionEnd ?? 0); if (!/^[0-9.]$/.test($event.key) || ($event.key === '.' && $el.value.includes('.') && !sel.includes('.'))) { $event.preventDefault(); } }"
                        class="ml-2 border {{ $errors->has('ipk_riil') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE]' }} rounded-lg px-2 py-1 w-28"
                    >
                </span>
                <span class="text-[11px] text-neutral-500">Gunakan titik (.) sebagai pemisah desimal</span>
                @error('ipk_riil')
                    <span class="text-[11px] font-medium text-[#BB080B]">{{ $message }}</span>
                @enderror
            </label>
            <label>SKS Riil <input name="sks_riil" type="number" value="{{ old('sks_riil', $pengajuan->yudisium?->sks_riil) }}" class="ml-2 border border-[#C9C5BE] rounded-lg px-2 py-1 w-24"></label>
        </div>
        <textarea name="catatan" class="w-full border border-[#C9C5BE] rounded-lg p-3 text-sm" placeholder="Catatan (opsional saat setujui; digabung dari Revisi Berkas saat kembalikan)"></textarea>
        <div class="flex gap-3">
            <button type="button" @click="keputusan='setujui'; konfirmasi=true" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold">Setujui & Teruskan ke Kaprodi</button>
            <button type="button" @click="keputusan='tolak'; konfirmasi=true" class="px-5 py-2.5 rounded-xl bg-red-600 text-white text-sm font-semibold">Kembalikan untuk Revisi</button>
        </div>
        <div x-show="konfirmasi" x-cloak class="p-4 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] text-sm">
            <p>Keputusan: <strong x-text="keputusan === 'setujui' ? 'Ya — Setujui (semua berkas Sesuai) dan teruskan ke Kaprodi' : 'Tidak — Kembalikan revisi sesuai catatan per berkas'"></strong></p>
            <p class="text-xs text-neutral-600">Tanda tangan elektronik berbasis akun akan dicatat (nama/jabatan/NIDN/waktu).</p>
            <div class="flex gap-2 mt-3">
                <button name="keputusan" :value="keputusan" class="px-4 py-2 rounded-lg bg-[#BB080B] text-white text-xs font-semibold">Ya, Simpan Keputusan</button>
                <button type="button" @click="konfirmasi=false" class="px-4 py-2 rounded-lg border border-[#C9C5BE] text-xs">Batal</button>
            </div>
        </div>
    </form>
    @else
    <form method="POST" action="{{ route('dasbor.dosen.tugas.yudisium.putus-kaprodi', $pengajuan) }}" class="bg-white p-5 rounded-2xl border border-[#C9C5BE] space-y-4">
        @csrf
        <h2 class="font-bold">Keputusan Kaprodi</h2>
        <textarea name="catatan" class="w-full border border-[#C9C5BE] rounded-lg p-3 text-sm" placeholder="Catatan (wajib bila menolak)"></textarea>
        <div class="flex gap-3">
            <button name="keputusan" value="setujui" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold">Setujui & Terbitkan Surat Persetujuan</button>
            <button name="keputusan" value="tolak" class="px-5 py-2.5 rounded-xl bg-red-600 text-white text-sm font-semibold">Kembalikan untuk Revisi</button>
        </div>
    </form>
    @endif
</div>
</x-layouts.app>
