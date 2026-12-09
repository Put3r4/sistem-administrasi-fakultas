@php
    $bisaKelola = auth()->user()?->can('kelola-ormawa') ?? false;
    $statusEnum = $ormawa->status instanceof \App\Enums\StatusOrmawa
        ? $ormawa->status
        : (\App\Enums\StatusOrmawa::tryFrom((string) $ormawa->status) ?? \App\Enums\StatusOrmawa::Aktif);
@endphp
<x-layouts.app>
    <x-slot:title>{{ $ormawa->nama }} - Master Data Ormawa - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Master Data', 'url' => route('dasbor.super-admin.master-data')],
            ['label' => 'Organisasi Mahasiswa (Ormawa)', 'url' => route('dasbor.super-admin.master-data.ormawa')],
            ['label' => $ormawa->nama]
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <x-judul-halaman
            :judul="$ormawa->nama"
            deskripsi="Detail profil organisasi mahasiswa, daftar dokumen yang diberikan, serta riwayat perubahan kepengurusan."
        >
            <x-slot:aksi>
                <a
                    href="{{ route('dasbor.super-admin.master-data.ormawa') }}"
                    class="px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-neutral-700 transition-colors"
                >
                    Kembali ke Daftar
                </a>
                @if($bisaKelola)
                    <button
                        type="button"
                        onclick="window.dispatchEvent(new CustomEvent('buka-modal-edit-detail-ormawa'))"
                        class="px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors cursor-pointer"
                    >
                        Ubah Data
                    </button>
                    <button
                        type="button"
                        onclick="window.dispatchEvent(new CustomEvent('buka-modal-unggah-dokumen-detail'))"
                        class="px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors shadow-xs cursor-pointer"
                    >
                        Unggah Dokumen
                    </button>
                @endif
            </x-slot:aksi>
        </x-judul-halaman>

        @if (session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5ED] border border-[#B6DFCA] text-xs text-[#1E6B37] font-medium flex items-center gap-2.5">
                <svg class="w-4 h-4 text-[#1E6B37] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] space-y-1 text-xs text-[#BB080B]">
                <span class="font-bold block">Peringatan:</span>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Ringkasan Profil Ormawa -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div class="flex items-center gap-2.5">
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold uppercase bg-[#E8E5DF] text-[#191919]">{{ $ormawa->jenis }}</span>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold border {{ $statusEnum->warnaLencana() }}">{{ $statusEnum->label() }}</span>
                </div>
                @if($ormawa->pengajuanTerakhir)
                    <a
                        href="{{ route('dasbor.admin-fakultas.antrean.show', $ormawa->pengajuanTerakhir->id) }}"
                        class="text-xs font-semibold text-[#1B4D89] hover:underline font-mono"
                    >
                        Pengajuan Terakhir: {{ $ormawa->pengajuanTerakhir->nomor_tiket }}
                    </a>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Periode Kepengurusan</span>
                    <strong class="text-[#191919]">{{ $ormawa->periode_kepengurusan ?: '-' }}</strong>
                </div>
                <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Nomor &amp; Tanggal SK</span>
                    <strong class="text-[#191919] font-mono block">{{ $ormawa->nomor_sk ?: '-' }}</strong>
                    @if($ormawa->tanggal_sk)
                        <span class="text-[11px] text-neutral-500">{{ $ormawa->tanggal_sk->format('d/m/Y') }}</span>
                    @endif
                </div>
                <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Penanggung Jawab</span>
                    <strong class="text-[#191919] block">{{ $ormawa->nama_penanggung_jawab ?: '-' }}</strong>
                    @if($ormawa->nim_penanggung_jawab || $ormawa->prodi_penanggung_jawab)
                        <span class="text-[11px] text-neutral-600 block">
                            {{ $ormawa->nim_penanggung_jawab ? 'NIM '.$ormawa->nim_penanggung_jawab : '' }}
                            {{ ($ormawa->nim_penanggung_jawab && $ormawa->prodi_penanggung_jawab) ? '·' : '' }}
                            {{ $ormawa->prodi_penanggung_jawab ?: '' }}
                        </span>
                    @endif
                </div>
                <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Diperbarui Terakhir</span>
                    <strong class="text-[#191919] block">{{ $ormawa->updated_at ? $ormawa->updated_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}</strong>
                    <span class="text-[11px] text-neutral-500">{{ $ormawa->diperbaruiOleh?->nama ?? $ormawa->diperbaruiOleh?->name ?? 'Sistem' }}</span>
                </div>
            </div>

            @if($ormawa->catatan)
                <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60 text-xs">
                    <span class="text-neutral-500 block mb-1">Catatan Organisasi</span>
                    <p class="text-[#191919] leading-relaxed">{{ $ormawa->catatan }}</p>
                </div>
            @endif
        </div>

        <!-- Tabel Dokumen yang Diberikan -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Dokumen yang Diberikan ({{ $ormawa->dokumen->count() }})</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Arsip dokumen legalitas yang masuk melalui pengajuan SK Ormawa maupun unggahan admin.</p>
                </div>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Jenis Dokumen</th>
                        <th class="px-4 py-3 text-left">Nama Dokumen &amp; Berkas</th>
                        <th class="px-4 py-3 text-left">Periode</th>
                        <th class="px-4 py-3 text-left">Sumber</th>
                        <th class="px-4 py-3 text-left">Diarsipkan</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:header>

                @forelse($ormawa->dokumen as $dok)
                    <tr class="hover:bg-[#F0EDE8]/40 transition-colors align-top">
                        <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#E8E5DF] text-[#191919]">
                                {{ $dok->labelJenisDokumen() }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            <span class="font-bold text-[#191919] block">{{ $dok->nama_dokumen }}</span>
                            @if($dok->berkas)
                                <span class="text-[11px] font-mono text-neutral-500 block">{{ $dok->berkas->nama_asli }}</span>
                            @endif
                            @if($dok->keterangan)
                                <span class="text-[11px] text-neutral-600 block mt-0.5">{{ $dok->keterangan }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-700 whitespace-nowrap">
                            {{ $dok->periode_kepengurusan ?: '-' }}
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            @if($dok->pengajuan)
                                <a href="{{ route('dasbor.admin-fakultas.antrean.show', $dok->pengajuan_id) }}" class="font-mono font-semibold text-[#1B4D89] hover:underline">
                                    {{ $dok->pengajuan->nomor_tiket }}
                                </a>
                            @else
                                <span class="text-neutral-600">Unggahan Admin</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-600 whitespace-nowrap">
                            <span class="block text-[#191919]">{{ $dok->created_at ? $dok->created_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}</span>
                            <span class="text-[11px] text-neutral-500">{{ $dok->diunggahOleh?->nama ?? $dok->diunggahOleh?->name ?? 'Sistem' }}</span>
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                @if($dok->berkas)
                                    <a href="{{ route('berkas.lihat', $dok->berkas_id) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg border border-[#1B4D89]/40 text-[#1B4D89] hover:bg-blue-50 text-xs font-semibold transition-colors">
                                        Lihat
                                    </a>
                                    <a href="{{ route('berkas.unduh', $dok->berkas_id) }}" class="px-2.5 py-1.5 rounded-lg border border-[#1E6B37]/40 text-[#1E6B37] hover:bg-[#EAF5ED] text-xs font-semibold transition-colors">
                                        Unduh
                                    </a>
                                @endif
                                @if($bisaKelola)
                                    <form method="POST" action="{{ route('dasbor.super-admin.master-data.ormawa.dokumen.destroy', [$ormawa, $dok]) }}" onsubmit="return confirm('Hapus dokumen ini dari arsip Ormawa?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-xs text-neutral-500">
                            Belum ada dokumen yang diarsipkan untuk organisasi ini.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>
        </div>

        <!-- Tabel Riwayat Perubahan Ormawa -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="pb-3 border-b border-[#C9C5BE]">
                <h2 class="text-base font-bold text-[#191919]">Riwayat Perubahan Data &amp; Dokumen ({{ $ormawa->riwayat->count() }})</h2>
                <p class="text-xs text-neutral-500 mt-0.5">Catatan kronologis seluruh perubahan informasi organisasi dan dokumen yang diserahkan.</p>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Waktu</th>
                        <th class="px-4 py-3 text-left">Jenis Perubahan</th>
                        <th class="px-4 py-3 text-left">Rincian Perubahan</th>
                        <th class="px-4 py-3 text-left">Dokumen Terkait</th>
                        <th class="px-4 py-3 text-left">Pelaku &amp; Catatan</th>
                    </tr>
                </x-slot:header>

                @forelse($ormawa->riwayat as $rw)
                    <tr class="hover:bg-[#F0EDE8]/40 transition-colors align-top">
                        <td class="px-4 py-3.5 text-xs font-mono whitespace-nowrap text-neutral-700">
                            {{ $rw->waktu ? $rw->waktu->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}
                        </td>
                        <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#E8E5DF] text-[#191919]">
                                {{ $rw->jenis_perubahan }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-700 space-y-1.5">
                            <p class="font-semibold text-[#191919]">{{ $rw->ringkasan }}</p>
                            @if(is_array($rw->perubahan_data) && count($rw->perubahan_data) > 0)
                                <ul class="space-y-1 text-[11px] bg-[#F0EDE8]/50 p-2.5 rounded-xl border border-[#C9C5BE]/60">
                                    @foreach($rw->perubahan_data as $kolom => $diff)
                                        <li>
                                            <strong class="text-[#191919]">{{ \App\Models\OrmawaRiwayat::labelKolom((string) $kolom) }}:</strong>
                                            @if(($diff['lama'] ?? null) !== null && ($diff['lama'] ?? '') !== '')
                                                <span class="line-through text-neutral-400">{{ $diff['lama'] }}</span>
                                                <span class="mx-1 text-neutral-400">&rarr;</span>
                                            @endif
                                            <span class="font-semibold text-[#1E6B37]">{{ ($diff['baru'] ?? null) !== null && ($diff['baru'] ?? '') !== '' ? $diff['baru'] : '-' }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            @if(is_array($rw->daftar_dokumen) && count($rw->daftar_dokumen) > 0)
                                <ul class="space-y-1.5">
                                    @foreach($rw->daftar_dokumen as $dok)
                                        <li class="p-2 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60 text-[11px] space-y-0.5">
                                            <div class="font-semibold text-[#191919]">{{ $dok['nama_dokumen'] ?? ($dok['nama_asli'] ?? 'Dokumen') }}</div>
                                            @if(! empty($dok['berkas_id']))
                                                <div class="flex items-center gap-2">
                                                    <a href="{{ route('berkas.lihat', $dok['berkas_id']) }}" target="_blank" class="text-[#1B4D89] font-semibold hover:underline">Lihat</a>
                                                    <span class="text-neutral-300">|</span>
                                                    <a href="{{ route('berkas.unduh', $dok['berkas_id']) }}" class="text-[#1E6B37] font-semibold hover:underline">Unduh</a>
                                                </div>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <span class="text-[11px] text-neutral-400 italic">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-700 space-y-1">
                            <span class="font-semibold text-[#191919] block">{{ $rw->pelaku?->nama ?? $rw->pelaku?->name ?? 'Sistem' }}</span>
                            @if($rw->pengajuan)
                                <a href="{{ route('dasbor.admin-fakultas.antrean.show', $rw->pengajuan_id) }}" class="inline-block font-mono text-[11px] font-semibold text-[#1B4D89] hover:underline">
                                    Tiket {{ $rw->pengajuan->nomor_tiket }}
                                </a>
                            @endif
                            @if($rw->catatan)
                                <p class="text-[11px] text-neutral-600">{{ $rw->catatan }}</p>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-xs text-neutral-500">
                            Belum ada catatan perubahan.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>
        </div>

        @if($bisaKelola)
            <!-- MODAL UBAH DATA ORMAWA -->
            <x-modal nama="edit-detail-ormawa" judul="Ubah Data Organisasi Mahasiswa" ukuran="lg">
                <form action="{{ route('dasbor.super-admin.master-data.ormawa.update', $ormawa) }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1 sm:col-span-2">
                            <label class="block font-semibold text-[#191919]">Nama Organisasi Mahasiswa <span class="text-[#BB080B]">*</span></label>
                            <input type="text" name="nama" value="{{ old('nama', $ormawa->nama) }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                        </div>
                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Jenis Organisasi <span class="text-[#BB080B]">*</span></label>
                            <select name="jenis" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                                @foreach($daftarJenis as $jns)
                                    <option value="{{ $jns }}" @selected(old('jenis', $ormawa->jenis) === $jns)>{{ $jns }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Status <span class="text-[#BB080B]">*</span></label>
                            <select name="status" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                                @foreach($daftarStatus as $st)
                                    <option value="{{ $st->value }}" @selected(old('status', $statusEnum->value) === $st->value)>{{ $st->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Periode Kepengurusan</label>
                            <input type="text" name="periode_kepengurusan" value="{{ old('periode_kepengurusan', $ormawa->periode_kepengurusan) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                        </div>
                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Nomor SK</label>
                            <input type="text" name="nomor_sk" value="{{ old('nomor_sk', $ormawa->nomor_sk) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white font-mono text-xs text-[#191919]">
                        </div>
                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Tanggal SK</label>
                            <input type="date" name="tanggal_sk" value="{{ old('tanggal_sk', $ormawa->tanggal_sk?->format('Y-m-d')) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                        </div>
                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Nama Penanggung Jawab</label>
                            <input type="text" name="nama_penanggung_jawab" value="{{ old('nama_penanggung_jawab', $ormawa->nama_penanggung_jawab) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                        </div>
                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">NIM Penanggung Jawab</label>
                            <input type="text" name="nim_penanggung_jawab" value="{{ old('nim_penanggung_jawab', $ormawa->nim_penanggung_jawab) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white font-mono text-xs text-[#191919]">
                        </div>
                        <div class="space-y-1">
                            <label class="block font-semibold text-[#191919]">Program Studi</label>
                            <input type="text" name="prodi_penanggung_jawab" value="{{ old('prodi_penanggung_jawab', $ormawa->prodi_penanggung_jawab) }}" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                        </div>
                        <div class="space-y-1 sm:col-span-2">
                            <label class="block font-semibold text-[#191919]">Catatan Data</label>
                            <textarea name="catatan" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">{{ old('catatan', $ormawa->catatan) }}</textarea>
                        </div>
                        <div class="space-y-1 sm:col-span-2">
                            <label class="block font-semibold text-[#191919]">Keterangan Perubahan</label>
                            <input type="text" name="catatan_perubahan" placeholder="Alasan atau ringkasan perubahan data..." class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                        </div>
                    </div>
                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-edit-detail-ormawa'))">Batal</x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">Simpan Perubahan</x-tombol>
                    </div>
                </form>
            </x-modal>

            <!-- MODAL UNGGAH DOKUMEN BARU -->
            <x-modal nama="unggah-dokumen-detail" judul="Unggah Dokumen Baru" ukuran="md">
                <form action="{{ route('dasbor.super-admin.master-data.ormawa.dokumen.store', $ormawa) }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                    @csrf
                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Jenis Dokumen <span class="text-[#BB080B]">*</span></label>
                        <select name="jenis_dokumen" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                            @foreach($daftarJenisDokumen as $kodeDok => $labelDok)
                                <option value="{{ $kodeDok }}">{{ $labelDok }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Nama Dokumen <span class="text-[#BB080B]">*</span></label>
                        <input type="text" name="nama_dokumen" required placeholder="Contoh: SK Kepengurusan Terbaru" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                    </div>
                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Periode Kepengurusan</label>
                        <input type="text" name="periode_kepengurusan" value="{{ $ormawa->periode_kepengurusan }}" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                    </div>
                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Berkas Dokumen <span class="text-[#BB080B]">*</span></label>
                        <input type="file" name="berkas" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="w-full text-xs text-neutral-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#1B4D89] file:text-white hover:file:bg-[#153D6D]">
                    </div>
                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Keterangan</label>
                        <textarea name="keterangan" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]"></textarea>
                    </div>
                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-unggah-dokumen-detail'))">Batal</x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">Simpan &amp; Arsipkan</x-tombol>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
