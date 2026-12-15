<x-layouts.app>
    <x-slot:title>Konfirmasi Relasi Bimbingan - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Konfirmasi Relasi']
        ]
    </x-slot:breadcrumbs>

    <div
        x-data="{
            tolakModal: {
                relasi_id: '',
                mahasiswa_nama: '',
                jenis_label: '',
                alasan_penolakan: '',
                url: ''
            },
            bukaTolak(relasiId, mahasiswaNama, jenisLabel) {
                this.tolakModal.relasi_id = relasiId;
                this.tolakModal.mahasiswa_nama = mahasiswaNama;
                this.tolakModal.jenis_label = jenisLabel;
                this.tolakModal.alasan_penolakan = '';
                this.tolakModal.url = '/relasi/' + relasiId + '/tolak';
                window.dispatchEvent(new CustomEvent('buka-modal-tolak-relasi'));
            }
        }"
        class="space-y-6"
    >
        <!-- Judul Halaman -->
        <x-judul-halaman 
            judul="Konfirmasi Permintaan Bimbingan" 
            deskripsi="Tinjau dan pastikan kebenaran permohonan penetapan Dosen Pembimbing Akademik (PA) maupun Pembimbing Tugas Akhir dari mahasiswa."
        >
            <x-slot:aksi>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">
                        <span class="w-2 h-2 rounded-full bg-[#945B00] animate-pulse"></span>
                        <span class="tabular-nums">{{ $permintaanMenunggu->count() }}</span> Permintaan Menunggu
                    </span>
                </div>
            </x-slot:aksi>
        </x-judul-halaman>

        <!-- Notifikasi Sukses & Error -->
        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5EA] border border-[#A3D9A5] text-xs text-[#1E6B37] font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1">
                <div class="font-bold">Terjadi kesalahan:</div>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Bagian 1: Antrean Permintaan Menunggu Konfirmasi -->
        <div class="space-y-4">
            <div class="flex items-center justify-between border-b border-[#C9C5BE] pb-2">
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-[#191919]">
                    Antrean Permintaan Baru
                </h3>
                <span class="text-xs text-neutral-500">
                    Menampilkan <span class="font-bold text-[#191919]">{{ $permintaanMenunggu->count() }}</span> pengajuan
                </span>
            </div>

            @if($permintaanMenunggu->isEmpty())
                <div class="p-8 text-center bg-white rounded-3xl border border-[#C9C5BE] space-y-3">
                    <div class="w-14 h-14 rounded-2xl bg-[#EAF5EA] text-[#1E6B37] flex items-center justify-center mx-auto">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <h4 class="text-base font-bold text-[#191919]">Semua Permintaan Telah Ditanggapi</h4>
                    <p class="text-xs text-neutral-500 max-w-sm mx-auto">
                        Tidak ada mahasiswa yang sedang menunggu konfirmasi relasi bimbingan akademik Anda saat ini.
                    </p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($permintaanMenunggu as $permintaan)
                        @php
                            $mhs = $permintaan->mahasiswa;
                            $profilMhs = $mhs?->profilMahasiswa;
                            $jenisLabel = $permintaan->jenis instanceof \App\Enums\JenisRelasi ? $permintaan->jenis->label() : $permintaan->jenis;
                        @endphp

                        <div class="p-5 rounded-3xl bg-white border border-[#BB080B]/20 ring-1 ring-[#BB080B]/10 shadow-xs flex flex-col justify-between space-y-4">
                            <div class="space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-[#FDE8E8] text-[#BB080B] uppercase tracking-wider">
                                        {{ $jenisLabel }}
                                    </span>
                                    <span class="text-[11px] text-neutral-400 font-medium">
                                        {{ $permintaan->created_at ? $permintaan->created_at->format('d/m/Y H:i') : '-' }} WITA
                                    </span>
                                </div>

                                <div>
                                    <h4 class="text-base font-extrabold text-[#191919] leading-snug">
                                        {{ $mhs?->nama ?? 'Mahasiswa' }}
                                    </h4>
                                    <p class="text-xs text-neutral-500 font-mono mt-0.5">
                                        NIM: {{ $profilMhs?->nim ?? '-' }}
                                    </p>
                                </div>

                                <dl class="grid grid-cols-2 gap-2 text-xs pt-2 border-t border-[#C9C5BE]/50">
                                    <div class="p-2.5 rounded-xl bg-[#F0EDE8]/60">
                                        <dt class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Program Studi</dt>
                                        <dd class="font-extrabold text-[#191919] mt-0.5 truncate">{{ $profilMhs?->prodi?->nama ?? '-' }}</dd>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-[#F0EDE8]/60">
                                        <dt class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Tahun Angkatan</dt>
                                        <dd class="font-extrabold text-[#191919] mt-0.5 tabular-nums">{{ $profilMhs?->angkatan ?? '-' }}</dd>
                                    </div>
                                </dl>

                                @if($profilMhs?->no_wa)
                                    <div class="text-[11px] text-neutral-500 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                        <span>WhatsApp: <span class="font-mono font-semibold text-neutral-700">{{ $profilMhs->no_wa }}</span></span>
                                    </div>
                                @endif
                            </div>

                            <!-- Tombol Konfirmasi & Tolak -->
                            <div class="pt-3 border-t border-[#C9C5BE]/60 flex items-center gap-2">
                                <form action="{{ route('relasi.konfirmasi', $permintaan) }}" method="POST" class="flex-1">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-[#1E6B37] hover:bg-[#16532B] text-white text-xs font-bold transition-all shadow-xs flex items-center justify-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        <span>Konfirmasi</span>
                                    </button>
                                </form>

                                <button
                                    type="button"
                                    @click="bukaTolak(
                                        '{{ $permintaan->id }}',
                                        '{{ addslashes($mhs?->nama ?? '') }}',
                                        '{{ addslashes($jenisLabel) }}'
                                    )"
                                    class="min-h-[44px] py-2.5 px-4 rounded-xl bg-[#FDE8E8] hover:bg-[#F8B4B4] text-[#BB080B] text-xs font-bold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    Tolak
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Bagian 2: Riwayat Tanggapan Terakhir -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-[#C9C5BE] pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-[#191919]">Riwayat Tanggapan Permintaan</h3>
                    <p class="text-xs text-neutral-500 mt-0.5">Daftar permohonan bimbingan yang telah Anda tanggapi sebelumnya.</p>
                </div>
                <span class="text-xs text-neutral-500">
                    Total riwayat: <span class="font-bold text-[#191919]">{{ $riwayatTanggapan->count() }}</span>
                </span>
            </div>

            @if($riwayatTanggapan->isEmpty())
                <div class="py-6 text-center text-xs text-neutral-500">
                    Belum ada riwayat tanggapan permohonan bimbingan.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-[#C9C5BE] bg-[#F0EDE8]/60 text-neutral-600 font-bold uppercase tracking-wider text-[10px]">
                                <th class="p-3">Nama Mahasiswa</th>
                                <th class="p-3">NIM</th>
                                <th class="p-3">Program Studi</th>
                                <th class="p-3">Jenis Relasi</th>
                                <th class="p-3">Status</th>
                                <th class="p-3">Catatan / Alasan</th>
                                <th class="p-3">Tanggal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#C9C5BE]/50">
                            @foreach($riwayatTanggapan as $rt)
                                @php
                                    $rtStatus = $rt->status instanceof \App\Enums\StatusRelasi ? $rt->status->value : $rt->status;
                                @endphp
                                <tr class="hover:bg-[#F0EDE8]/30 transition-colors">
                                    <td class="p-3 font-bold text-[#191919]">
                                        {{ $rt->mahasiswa?->nama ?? 'Akun Terhapus' }}
                                    </td>
                                    <td class="p-3 font-mono text-neutral-600 tabular-nums">
                                        {{ $rt->mahasiswa?->profilMahasiswa?->nim ?? '-' }}
                                    </td>
                                    <td class="p-3 text-neutral-700">
                                        {{ $rt->mahasiswa?->profilMahasiswa?->prodi?->nama ?? '-' }}
                                    </td>
                                    <td class="p-3 font-semibold text-neutral-800">
                                        {{ $rt->jenis instanceof \App\Enums\JenisRelasi ? $rt->jenis->label() : $rt->jenis }}
                                    </td>
                                    <td class="p-3">
                                        @if($rtStatus === 'dikonfirmasi')
                                            <x-badge varian="sukses" teks="Dikonfirmasi" />
                                        @elseif($rtStatus === 'ditolak')
                                            <x-badge varian="bahaya" teks="Ditolak" />
                                        @else
                                            <x-badge varian="netral" teks="Berakhir" />
                                        @endif
                                    </td>
                                    <td class="p-3 text-neutral-600 max-w-xs truncate">
                                        {{ $rt->alasan_penolakan ?: '-' }}
                                    </td>
                                    <td class="p-3 font-mono text-neutral-500 tabular-nums">
                                        {{ $rt->updated_at ? $rt->updated_at->format('d/m/Y') : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- MODAL TOLAK PERMINTAAN (ALASAN WAJIB) -->
        <x-modal nama="tolak-relasi" judul="Tolak Permintaan Bimbingan">
            <form :action="tolakModal.url" method="POST" class="space-y-4 text-xs">
                @csrf
                <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs space-y-1 text-[#BB080B]">
                    <div class="font-extrabold flex items-center gap-1.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        Konfirmasi Penolakan Pengajuan
                    </div>
                    <p class="leading-relaxed text-[11px]">
                        Anda akan menolak pengajuan <strong x-text="tolakModal.jenis_label"></strong> dari mahasiswa <strong x-text="tolakModal.mahasiswa_nama"></strong>. Mahasiswa akan menerima notifikasi berisi alasan ini dan dapat memilih dosen lain.
                    </p>
                </div>

                <div>
                    <label class="block font-semibold text-[#191919] mb-1">
                        Alasan Penolakan <span class="text-[#BB080B]">*</span>
                    </label>
                    <textarea
                        name="alasan_penolakan"
                        x-model="tolakModal.alasan_penolakan"
                        rows="3"
                        required
                        minlength="5"
                        maxlength="500"
                        placeholder="Contoh: Kuota bimbingan semester ini sudah penuh, bidang kajian belum sesuai topik riset, dll..."
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    ></textarea>
                </div>

                <div class="pt-4 border-t border-[#C9C5BE] flex items-center justify-end gap-2">
                    <button
                        type="button"
                        @click="window.dispatchEvent(new CustomEvent('tutup-modal-tolak-relasi'))"
                        class="px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-neutral-700 transition-all"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="(tolakModal.alasan_penolakan || '').trim().length < 5"
                        class="px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold transition-all shadow-xs"
                    >
                        Tolak Pengajuan
                    </button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
