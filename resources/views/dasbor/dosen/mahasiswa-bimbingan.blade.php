<x-layouts.app>
    <x-slot:title>Daftar Mahasiswa Bimbingan - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Mahasiswa Bimbingan']
        ]
    </x-slot:breadcrumbs>

    @php
        $tabs = [
            ['id' => 'tab-pa', 'label' => 'Bimbingan Akademik (PA)', 'badge' => $bimbinganPa->count()],
            ['id' => 'tab-p1', 'label' => 'Pembimbing 1 Skripsi', 'badge' => $bimbinganP1->count()],
            ['id' => 'tab-p2', 'label' => 'Pembimbing 2 Skripsi', 'badge' => $bimbinganP2->count()],
        ];
    @endphp

    <div
        x-data="{
            akhiriModal: {
                relasi_id: '',
                mahasiswa_nama: '',
                jenis_label: '',
                alasan: '',
                url: ''
            },
            bukaAkhiri(relasiId, mahasiswaNama, jenisLabel) {
                this.akhiriModal.relasi_id = relasiId;
                this.akhiriModal.mahasiswa_nama = mahasiswaNama;
                this.akhiriModal.jenis_label = jenisLabel;
                this.akhiriModal.alasan = '';
                this.akhiriModal.url = '/relasi/' + relasiId + '/akhiri';
                window.dispatchEvent(new CustomEvent('buka-modal-akhiri-relasi'));
            }
        }"
        class="space-y-6"
    >
        <!-- Judul Halaman -->
        <x-judul-halaman 
            judul="Daftar Mahasiswa Bimbingan" 
            deskripsi="Pantau dan kelola seluruh mahasiswa aktif di bawah bimbingan akademik (PA) dan pembimbingan skripsi tugas akhir Anda."
        >
            <x-slot:aksi>
                <div class="px-4 py-2 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs text-xs flex items-center gap-2">
                    <span class="text-neutral-500">Total Mahasiswa Aktif:</span>
                    <span class="font-extrabold text-[#191919] tabular-nums text-sm">{{ $totalBimbingan }}</span>
                </div>
            </x-slot:aksi>
        </x-judul-halaman>

        <!-- Pesan Status & Kesalahan -->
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

        <!-- Tab Pengelompokan Berdasarkan Jenis Relasi -->
        <div class="bg-white p-6 rounded-3xl border border-[#C9C5BE] shadow-xs">
            <x-tab :tabs="$tabs" aktifBawaan="tab-pa">
                <!-- 1. TAB BIMBINGAN AKADEMIK (PA) -->
                <div x-show="tabAktif === 'tab-pa'" class="space-y-4 pt-2">
                    <div class="flex items-center justify-between border-b border-[#C9C5BE]/60 pb-3">
                        <div>
                            <h3 class="text-base font-extrabold text-[#191919]">Daftar Mahasiswa Bimbingan Akademik (PA)</h3>
                            <p class="text-xs text-neutral-500 mt-0.5">Mahasiswa aktif yang Anda dampingi dalam konsultasi rencana studi dan akademik.</p>
                        </div>
                    </div>

                    @if($bimbinganPa->isEmpty())
                        <div class="py-12 text-center text-xs text-neutral-500 space-y-2">
                            <div class="w-12 h-12 rounded-2xl bg-[#F0EDE8] text-neutral-400 flex items-center justify-center mx-auto">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            </div>
                            <p class="font-semibold text-neutral-700">Belum Ada Mahasiswa Bimbingan Akademik</p>
                            <p class="text-neutral-500 max-w-sm mx-auto">Permintaan bimbingan yang masuk dari mahasiswa dapat Anda setujui melalui menu Konfirmasi Relasi.</p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="border-b border-[#C9C5BE] bg-[#F0EDE8]/60 text-neutral-600 font-bold uppercase tracking-wider text-[10px]">
                                        <th class="p-3">Nama Mahasiswa</th>
                                        <th class="p-3">NIM</th>
                                        <th class="p-3">Program Studi</th>
                                        <th class="p-3">Angkatan</th>
                                        <th class="p-3">Mulai Bimbingan</th>
                                        <th class="p-3">Kontak WhatsApp</th>
                                        <th class="p-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#C9C5BE]/50">
                                    @foreach($bimbinganPa as $rel)
                                        @php
                                            $mhs = $rel->mahasiswa;
                                            $profil = $mhs?->profilMahasiswa;
                                        @endphp
                                        <tr class="hover:bg-[#F0EDE8]/30 transition-colors">
                                            <td class="p-3 font-bold text-[#191919]">
                                                {{ $mhs?->nama }}
                                            </td>
                                            <td class="p-3 font-mono text-neutral-600 tabular-nums font-bold">
                                                {{ $profil?->nim ?? '-' }}
                                            </td>
                                            <td class="p-3 text-neutral-700">
                                                {{ $profil?->prodi?->nama ?? '-' }}
                                            </td>
                                            <td class="p-3 font-mono text-neutral-600 tabular-nums">
                                                {{ $profil?->angkatan ?? '-' }}
                                            </td>
                                            <td class="p-3 font-mono text-neutral-600 tabular-nums">
                                                {{ $rel->mulai ? $rel->mulai->format('d/m/Y') : ($rel->dikonfirmasi_pada ? $rel->dikonfirmasi_pada->format('d/m/Y') : '-') }}
                                            </td>
                                            <td class="p-3">
                                                @if($profil?->no_wa)
                                                    <a 
                                                        href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $profil->no_wa) }}" 
                                                        target="_blank"
                                                        class="font-mono text-[#1E6B37] hover:underline font-semibold"
                                                    >
                                                        {{ $profil->no_wa }}
                                                    </a>
                                                @else
                                                    <span class="text-neutral-400">-</span>
                                                @endif
                                            </td>
                                            <td class="p-3 text-right">
                                                <button
                                                    type="button"
                                                    @click="bukaAkhiri('{{ $rel->id }}', '{{ addslashes($mhs?->nama ?? '') }}', 'Dosen Pembimbing Akademik')"
                                                    class="min-h-[40px] px-3.5 py-1.5 rounded-xl bg-[#FDE8E8] hover:bg-[#F8B4B4] text-[#BB080B] text-xs font-bold transition-all shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                                >
                                                    Akhiri Relasi
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <!-- 2. TAB PEMBIMBING 1 SKRIPSI -->
                <div x-show="tabAktif === 'tab-p1'" class="space-y-4 pt-2">
                    <div class="flex items-center justify-between border-b border-[#C9C5BE]/60 pb-3">
                        <div>
                            <h3 class="text-base font-extrabold text-[#191919]">Daftar Mahasiswa Pembimbing 1 Skripsi</h3>
                            <p class="text-xs text-neutral-500 mt-0.5">Bimbingan tugas akhir dan skripsi sebagai pembimbing utama.</p>
                        </div>
                    </div>

                    @if($bimbinganP1->isEmpty())
                        <div class="py-12 text-center text-xs text-neutral-500 space-y-2">
                            <p class="font-semibold text-neutral-700">Belum Ada Mahasiswa Bimbingan Pembimbing 1</p>
                            <p class="text-neutral-500">Tidak ada mahasiswa aktif pada bimbingan skripsi utama saat ini.</p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="border-b border-[#C9C5BE] bg-[#F0EDE8]/60 text-neutral-600 font-bold uppercase tracking-wider text-[10px]">
                                        <th class="p-3">Nama Mahasiswa</th>
                                        <th class="p-3">NIM</th>
                                        <th class="p-3">Program Studi</th>
                                        <th class="p-3">Mulai Bimbingan</th>
                                        <th class="p-3">Kontak WhatsApp</th>
                                        <th class="p-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#C9C5BE]/50">
                                    @foreach($bimbinganP1 as $rel)
                                        @php
                                            $mhs = $rel->mahasiswa;
                                            $profil = $mhs?->profilMahasiswa;
                                        @endphp
                                        <tr class="hover:bg-[#F0EDE8]/30 transition-colors">
                                            <td class="p-3 font-bold text-[#191919]">{{ $mhs?->nama }}</td>
                                            <td class="p-3 font-mono text-neutral-600 tabular-nums font-bold">{{ $profil?->nim ?? '-' }}</td>
                                            <td class="p-3 text-neutral-700">{{ $profil?->prodi?->nama ?? '-' }}</td>
                                            <td class="p-3 font-mono text-neutral-600 tabular-nums">
                                                {{ $rel->mulai ? $rel->mulai->format('d/m/Y') : ($rel->dikonfirmasi_pada ? $rel->dikonfirmasi_pada->format('d/m/Y') : '-') }}
                                            </td>
                                            <td class="p-3">
                                                @if($profil?->no_wa)
                                                    <a 
                                                        href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $profil->no_wa) }}" 
                                                        target="_blank"
                                                        class="font-mono text-[#1E6B37] hover:underline font-semibold"
                                                    >
                                                        {{ $profil->no_wa }}
                                                    </a>
                                                @else
                                                    <span class="text-neutral-400">-</span>
                                                @endif
                                            </td>
                                            <td class="p-3 text-right">
                                                <button
                                                    type="button"
                                                    @click="bukaAkhiri('{{ $rel->id }}', '{{ addslashes($mhs?->nama ?? '') }}', 'Pembimbing 1')"
                                                    class="min-h-[40px] px-3.5 py-1.5 rounded-xl bg-[#FDE8E8] hover:bg-[#F8B4B4] text-[#BB080B] text-xs font-bold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                                >
                                                    Akhiri Relasi
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <!-- 3. TAB PEMBIMBING 2 SKRIPSI -->
                <div x-show="tabAktif === 'tab-p2'" class="space-y-4 pt-2">
                    <div class="flex items-center justify-between border-b border-[#C9C5BE]/60 pb-3">
                        <div>
                            <h3 class="text-base font-extrabold text-[#191919]">Daftar Mahasiswa Pembimbing 2 Skripsi</h3>
                            <p class="text-xs text-neutral-500 mt-0.5">Bimbingan tugas akhir dan skripsi sebagai pendamping teknis / metodologi.</p>
                        </div>
                    </div>

                    @if($bimbinganP2->isEmpty())
                        <div class="py-12 text-center text-xs text-neutral-500 space-y-2">
                            <p class="font-semibold text-neutral-700">Belum Ada Mahasiswa Bimbingan Pembimbing 2</p>
                            <p class="text-neutral-500">Tidak ada mahasiswa aktif pada bimbingan skripsi pendamping saat ini.</p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="border-b border-[#C9C5BE] bg-[#F0EDE8]/60 text-neutral-600 font-bold uppercase tracking-wider text-[10px]">
                                        <th class="p-3">Nama Mahasiswa</th>
                                        <th class="p-3">NIM</th>
                                        <th class="p-3">Program Studi</th>
                                        <th class="p-3">Mulai Bimbingan</th>
                                        <th class="p-3">Kontak WhatsApp</th>
                                        <th class="p-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#C9C5BE]/50">
                                    @foreach($bimbinganP2 as $rel)
                                        @php
                                            $mhs = $rel->mahasiswa;
                                            $profil = $mhs?->profilMahasiswa;
                                        @endphp
                                        <tr class="hover:bg-[#F0EDE8]/30 transition-colors">
                                            <td class="p-3 font-bold text-[#191919]">{{ $mhs?->nama }}</td>
                                            <td class="p-3 font-mono text-neutral-600 tabular-nums font-bold">{{ $profil?->nim ?? '-' }}</td>
                                            <td class="p-3 text-neutral-700">{{ $profil?->prodi?->nama ?? '-' }}</td>
                                            <td class="p-3 font-mono text-neutral-600 tabular-nums">
                                                {{ $rel->mulai ? $rel->mulai->format('d/m/Y') : ($rel->dikonfirmasi_pada ? $rel->dikonfirmasi_pada->format('d/m/Y') : '-') }}
                                            </td>
                                            <td class="p-3">
                                                @if($profil?->no_wa)
                                                    <a 
                                                        href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $profil->no_wa) }}" 
                                                        target="_blank"
                                                        class="font-mono text-[#1E6B37] hover:underline font-semibold"
                                                    >
                                                        {{ $profil->no_wa }}
                                                    </a>
                                                @else
                                                    <span class="text-neutral-400">-</span>
                                                @endif
                                            </td>
                                            <td class="p-3 text-right">
                                                <button
                                                    type="button"
                                                    @click="bukaAkhiri('{{ $rel->id }}', '{{ addslashes($mhs?->nama ?? '') }}', 'Pembimbing 2')"
                                                    class="min-h-[40px] px-3.5 py-1.5 rounded-xl bg-[#FDE8E8] hover:bg-[#F8B4B4] text-[#BB080B] text-xs font-bold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                                >
                                                    Akhiri Relasi
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </x-tab>
        </div>

        <!-- MODAL AKHIRI RELASI (ALASAN WAJIB) -->
        <x-modal nama="akhiri-relasi" judul="Konfirmasi Pengakhiran Relasi Bimbingan">
            <form :action="akhiriModal.url" method="POST" class="space-y-4 text-xs">
                @csrf
                <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs space-y-1 text-[#BB080B]">
                    <div class="font-extrabold flex items-center gap-1.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        Konfirmasi Pengakhiran Bimbingan
                    </div>
                    <p class="leading-relaxed text-[11px]">
                        Anda akan mengakhiri relasi bimbingan <strong x-text="akhiriModal.jenis_label"></strong> dengan mahasiswa <strong x-text="akhiriModal.mahasiswa_nama"></strong>. Mahasiswa bersangkutan akan menerima notifikasi resmi.
                    </p>
                </div>

                <div>
                    <label class="block font-semibold text-[#191919] mb-1">
                        Alasan Pengakhiran Bimbingan <span class="text-[#BB080B]">*</span>
                    </label>
                    <textarea
                        name="alasan"
                        x-model="akhiriModal.alasan"
                        rows="3"
                        required
                        minlength="5"
                        maxlength="500"
                        placeholder="Wajib mengisi alasan pengakhiran bimbingan (misal: mahasiswa telah lulus/yudisium, mutasi pembimbing, dll)..."
                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    ></textarea>
                </div>

                <div class="pt-4 border-t border-[#C9C5BE] flex items-center justify-end gap-2">
                    <button
                        type="button"
                        @click="window.dispatchEvent(new CustomEvent('tutup-modal-akhiri-relasi'))"
                        class="px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-neutral-700 transition-all"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="(akhiriModal.alasan || '').trim().length < 5"
                        class="px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold transition-all shadow-xs"
                    >
                        Akhiri Bimbingan Ini
                    </button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
