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
@endphp

<div class="max-w-6xl mx-auto py-6 space-y-6">
    <div>
        <h1 class="text-xl font-bold text-[#191919]">Verifikasi Yudisium — {{ $pengajuan->user?->name }}</h1>
        <p class="text-sm text-neutral-600">
            NIM {{ $pengajuan->user?->profilMahasiswa?->nim ?? '-' }}
            &bull; {{ $pengajuan->user?->profilMahasiswa?->prodi?->nama ?? '' }}
            &bull; Tahap: <strong>{{ $labelTahap }}</strong>
        </p>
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

    <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE] space-y-2 text-sm">
        <h2 class="font-bold">Data mahasiswa</h2>
        <p>Judul skripsi: <strong>{{ $py?->judul_skripsi_id ?? '-' }}</strong></p>
        @if($py?->judul_skripsi_en)
            <p>Judul (EN): {{ $py->judul_skripsi_en }}</p>
        @endif
        <p>Nilai Tugas Akhir: {{ $py?->nilai_ta ?? '-' }} &bull; Ukuran toga: {{ $py?->ukuran_toga ?? '-' }}</p>
        <p>Keputusan PA: <strong>{{ $py?->status_pa ?? '-' }}</strong></p>
        @php
            $berkasTranskripPa = $pengajuan->berkasAktif
                ?->first(fn ($berkas) => ($berkas->persyaratan?->kode_slot ?? null) === \App\Services\YudisiumService::KODE_SLOT_TRANSKRIP_PA);
        @endphp
        <div class="pt-2 border-t border-[#C9C5BE]/60">
            <p class="text-xs font-semibold text-neutral-500 mb-1">Transkrip Nilai</p>
            @if($berkasTranskripPa)
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-medium text-[#191919]">{{ $berkasTranskripPa->nama_asli }}</span>
                    <a href="{{ route('berkas.lihat', $berkasTranskripPa) }}" target="_blank" rel="noopener" class="text-xs font-semibold text-[#BB080B] underline">Lihat</a>
                    <a href="{{ route('berkas.unduh', $berkasTranskripPa) }}" class="text-xs font-semibold text-[#BB080B] underline">Unduh</a>
                </div>
            @else
                <p class="text-xs text-[#945B00]">Belum diunggah mahasiswa.</p>
            @endif
        </div>
    </div>

    @if($adalahKaprodi)
        <div class="bg-[#FEF7E8] p-5 rounded-2xl border border-[#F7DCB0] text-sm text-[#945B00] space-y-2">
            <h2 class="font-bold">Mode pantau Kaprodi</h2>
            <p>
                Kaprodi tidak mengisi checklist atau memberi putusan digital.
                Persetujuan Kaprodi diwakili TTD basah pada Surat Persetujuan Yudisium yang dicetak mahasiswa setelah PA menyetujui.
            </p>
        </div>
    @elseif($tahapVal === 'VerifikasiPa')
        <form method="POST" action="{{ route('dasbor.dosen.tugas.yudisium.putus-pa', $pengajuan) }}" class="bg-white p-5 rounded-2xl border border-[#C9C5BE] space-y-4"
            x-data="{keputusan:'setujui', konfirmasi:false}">
            @csrf
            <input type="hidden" name="keputusan" :value="keputusan">
            <h2 class="font-bold">Surat Persetujuan Yudisium (checklist PA)</h2>
            <p class="text-xs text-neutral-600">Centang butir sesuai dokumen resmi. Setelah disetujui, mahasiswa mencetak surat untuk TTD basah PA &amp; Kaprodi.</p>
            <div class="grid md:grid-cols-2 gap-3 text-sm">
                <label class="flex gap-2"><input type="checkbox" name="syarat_tidak_ada_de" value="1" @checked(old('syarat_tidak_ada_de', $py?->syarat_tidak_ada_de))> Tidak ada nilai D – E</label>
                <label class="flex gap-2"><input type="checkbox" name="syarat_keuangan_lunas" value="1" @checked(old('syarat_keuangan_lunas', $py?->syarat_keuangan_lunas))> Kewajiban keuangan akademik lunas</label>
                <label class="flex gap-2"><input type="checkbox" name="kurikulum_universitas" value="1" @checked(old('kurikulum_universitas', $py?->kurikulum_universitas))> Matakuliah wajib Universitas</label>
                <label class="flex gap-2"><input type="checkbox" name="kurikulum_fakultas" value="1" @checked(old('kurikulum_fakultas', $py?->kurikulum_fakultas))> Matakuliah wajib Fakultas</label>
                <label class="flex gap-2"><input type="checkbox" name="kurikulum_prodi" value="1" @checked(old('kurikulum_prodi', $py?->kurikulum_prodi))> Matakuliah wajib Program Studi</label>
                <label class="flex gap-2"><input type="checkbox" name="kurikulum_peminatan" value="1" @checked(old('kurikulum_peminatan', $py?->kurikulum_peminatan))> Matakuliah wajib Peminatan</label>
                <label class="flex gap-2"><input type="checkbox" name="kurikulum_pilihan" value="1" @checked(old('kurikulum_pilihan', $py?->kurikulum_pilihan))> Matakuliah pilihan / shopping around</label>
                <label class="flex gap-2"><input type="checkbox" name="kurikulum_pkl_ppl_magang" value="1" @checked(old('kurikulum_pkl_ppl_magang', $py?->kurikulum_pkl_ppl_magang))> PKL / PPL / Magang selesai</label>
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
                            class="ml-2 border {{ $errors->has('ipk_riil') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE]' }} rounded-lg px-2 py-1 w-28"
                        >
                    </span>
                    <span class="text-[11px] text-neutral-500">Gunakan titik (.) sebagai pemisah desimal</span>
                    @error('ipk_riil')
                        <span class="text-[11px] font-medium text-[#BB080B]">{{ $message }}</span>
                    @enderror
                </label>
                <label>SKS Riil (≥ 144) <input name="sks_riil" type="number" min="144" value="{{ old('sks_riil', $py?->sks_riil) }}" class="ml-2 border border-[#C9C5BE] rounded-lg px-2 py-1 w-24"></label>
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
            <div class="flex gap-3">
                <button type="button" @click="keputusan='setujui'; konfirmasi=true" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold">Setujui Surat Persetujuan</button>
                <button type="button" @click="keputusan='tolak'; konfirmasi=true" class="px-5 py-2.5 rounded-xl bg-red-600 text-white text-sm font-semibold">Kembalikan untuk Revisi</button>
            </div>
            <div x-show="konfirmasi" x-cloak class="p-4 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] text-sm">
                <p>Keputusan: <strong x-text="keputusan === 'setujui' ? 'Ya — Setujui; mahasiswa dapat mencetak surat untuk TTD basah' : 'Tidak — Kembalikan dengan catatan'"></strong></p>
                <div class="flex gap-2 mt-3">
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#BB080B] text-white text-xs font-semibold">Ya, Simpan Keputusan</button>
                    <button type="button" @click="konfirmasi=false" class="px-4 py-2 rounded-lg border border-[#C9C5BE] text-xs">Batal</button>
                </div>
            </div>
        </form>
    @else
        <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE] text-sm text-neutral-700">
            Pengajuan tidak sedang menunggu keputusan PA (tahap: <strong>{{ $labelTahap }}</strong>).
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
