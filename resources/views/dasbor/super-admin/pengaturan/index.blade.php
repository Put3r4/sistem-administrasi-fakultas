<x-layouts.app>
    <x-slot:title>Pengaturan Sistem Terpusat - Super Admin</x-slot:title>

    <div class="space-y-6" x-data="{ tabAktif: 'identitas' }">
        <!-- Header Halaman -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-[#C9C5BE]">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#BB080B]">Konfigurasi Sistem</span>
                <h1 class="text-xl sm:text-2xl font-black text-[#191919] tracking-tight mt-0.5">
                    Pengaturan Terpusat Institusi & Tata Usaha
                </h1>
                <p class="text-xs text-[#66625C] mt-1">
                    Kelola nama instansi, nomor saluran kontak resmi, koordinat peta kampus, dan teks footer dokumen.
                </p>
            </div>

            <div class="inline-flex p-1 rounded-xl bg-[#E8E5DF] border border-[#C9C5BE] shrink-0">
                <button 
                    type="button" 
                    @click="tabAktif = 'identitas'"
                    :class="tabAktif === 'identitas' ? 'bg-white text-[#BB080B] shadow-2xs font-bold' : 'text-[#191919] hover:text-[#BB080B] font-medium'"
                    class="min-h-[40px] px-3.5 py-1.5 rounded-lg text-xs transition-all"
                >
                    Identitas
                </button>
                <button 
                    type="button" 
                    @click="tabAktif = 'kontak'"
                    :class="tabAktif === 'kontak' ? 'bg-white text-[#BB080B] shadow-2xs font-bold' : 'text-[#191919] hover:text-[#BB080B] font-medium'"
                    class="min-h-[40px] px-3.5 py-1.5 rounded-lg text-xs transition-all"
                >
                    Kontak & Peta
                </button>
                <button 
                    type="button" 
                    @click="tabAktif = 'tampilan'"
                    :class="tabAktif === 'tampilan' ? 'bg-white text-[#BB080B] shadow-2xs font-bold' : 'text-[#191919] hover:text-[#BB080B] font-medium'"
                    class="min-h-[40px] px-3.5 py-1.5 rounded-lg text-xs transition-all"
                >
                    Tampilan & Footer
                </button>
            </div>
        </div>

        <!-- Panel Pejabat Dekanat Saat Ini (Read-Only Sesuai Ketentuan M7-3) -->
        <div class="bg-white rounded-2xl border border-[#C9C5BE] p-5 sm:p-6 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-[#C9C5BE]/60">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#BB080B]">Informasi Pimpinan Terdaftar (Read-Only)</span>
                    <h3 class="text-sm font-bold text-[#191919] mt-0.5">Dekanat & Pejabat Penandatangan Resmi</h3>
                    <p class="text-[11px] text-[#66625C]">Data pejabat bersumber tunggal dari master jabatan & snapshot penandatangan dokumen sah.</p>
                </div>
                <a 
                    href="{{ route('dasbor.super-admin.jabatan-dosen') }}" 
                    class="min-h-[38px] inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8] text-xs font-semibold text-[#191919] hover:bg-[#E8E5DF] transition-all"
                >
                    <svg class="w-3.5 h-3.5 text-[#66625C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span>Kelola Pejabat di Manajemen Jabatan</span>
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 pt-4 text-xs">
                <div class="p-3.5 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE] space-y-1">
                    <span class="text-[10px] uppercase font-bold text-[#BB080B]">Dekan Fakultas</span>
                    <p class="font-bold text-[#191919] text-sm">{{ $dekan->nama ?? 'Muhamad Hidayat, Ph.D' }}</p>
                    <p class="text-[#66625C] font-mono">NIDN: {{ $dekan->profilPejabat->nidn ?? '0803097102' }}</p>
                </div>

                <div class="p-3.5 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE] space-y-1">
                    <span class="text-[10px] uppercase font-bold text-[#BB080B]">Wakil Dekan</span>
                    <p class="font-bold text-[#191919] text-sm">{{ $wakilDekan->nama ?? 'Nora Dery Sofya, S.Kom., M.M.Inov' }}</p>
                    <p class="text-[#66625C]">Bidang Akademik & Kemahasiswaan</p>
                </div>

                <div class="p-3.5 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE] space-y-1 sm:col-span-2 lg:col-span-1">
                    <span class="text-[10px] uppercase font-bold text-[#BB080B]">Ketua Program Studi Aktif</span>
                    <p class="font-bold text-[#191919] text-sm">{{ $kaprodis->count() }} Kaprodi Ditetapkan</p>
                    <p class="text-[#66625C]">{{ \App\Models\Prodi::orderBy('id')->pluck('nama')->implode(', ') ?: 'Informatika, Teknik Elektro, Teknik Mesin, Teknik Industri' }}</p>
                </div>
            </div>
        </div>

        <!-- Formulir Pembaruan Pengaturan Sistem -->
        <form method="POST" action="{{ route('dasbor.super-admin.pengaturan-sistem.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- TAB 1: IDENTITAS INSTITUSI -->
            <div x-show="tabAktif === 'identitas'" x-transition class="bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-xs space-y-5">
                <div class="border-b border-[#C9C5BE]/60 pb-3">
                    <h2 class="text-sm font-bold text-[#191919]">Identitas Resmi Lembaga</h2>
                    <p class="text-xs text-[#66625C]">Nama fakultas dan universitas yang akan tertera pada kop surat dan sistem.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="instansi_nama_fakultas" class="block text-xs font-bold text-[#191919] mb-1.5">
                            Nama Resmi Fakultas <span class="text-[#BB080B]">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="instansi_nama_fakultas" 
                            name="instansi_nama_fakultas" 
                            value="{{ old('instansi_nama_fakultas', $pengaturan['instansi_nama_fakultas'] ?? '') }}" 
                            required 
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                        @error('instansi_nama_fakultas')
                            <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="instansi_nama_universitas" class="block text-xs font-bold text-[#191919] mb-1.5">
                            Nama Resmi Universitas <span class="text-[#BB080B]">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="instansi_nama_universitas" 
                            name="instansi_nama_universitas" 
                            value="{{ old('instansi_nama_universitas', $pengaturan['instansi_nama_universitas'] ?? '') }}" 
                            required 
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                        @error('instansi_nama_universitas')
                            <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- TAB 2: KONTAK & PETA KAMPUS -->
            <div x-show="tabAktif === 'kontak'" x-transition class="bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-xs space-y-5">
                <div class="border-b border-[#C9C5BE]/60 pb-3">
                    <h2 class="text-sm font-bold text-[#191919]">Saluran Kontak & Titik Peta Google Maps</h2>
                    <p class="text-xs text-[#66625C]">Informasi resmi Tata Usaha FRS untuk mahasiswa, dosen, dan masyarakat umum.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="kontak_whatsapp_tu" class="block text-xs font-bold text-[#191919] mb-1.5">
                            Nomor WhatsApp Tata Usaha
                        </label>
                        <input 
                            type="text" 
                            id="kontak_whatsapp_tu" 
                            name="kontak_whatsapp_tu" 
                            value="{{ old('kontak_whatsapp_tu', $pengaturan['kontak_whatsapp_tu'] ?? '') }}" 
                            placeholder="Contoh: 6281353840363 atau 081353840363"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                        <p class="text-[11px] text-[#66625C] mt-1">Hanya angka. Otomatis dibentuk menjadi tautan chat wa.me.</p>
                        @error('kontak_whatsapp_tu')
                            <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="kontak_email_tu" class="block text-xs font-bold text-[#191919] mb-1.5">
                            Surel Resmi Tata Usaha
                        </label>
                        <input 
                            type="email" 
                            id="kontak_email_tu" 
                            name="kontak_email_tu" 
                            value="{{ old('kontak_email_tu', $pengaturan['kontak_email_tu'] ?? '') }}" 
                            placeholder="frs@uts.ac.id"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                        @error('kontak_email_tu')
                            <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="kontak_alamat" class="block text-xs font-bold text-[#191919] mb-1.5">
                            Alamat Kampus Fisik
                        </label>
                        <textarea 
                            id="kontak_alamat" 
                            name="kontak_alamat" 
                            rows="2"
                            class="w-full px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >{{ old('kontak_alamat', $pengaturan['kontak_alamat'] ?? '') }}</textarea>
                        @error('kontak_alamat')
                            <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="bantuan_jam_layanan" class="block text-xs font-bold text-[#191919] mb-1.5">
                            Jam Operasional Layanan Tata Usaha
                        </label>
                        <input 
                            type="text" 
                            id="bantuan_jam_layanan" 
                            name="bantuan_jam_layanan" 
                            value="{{ old('bantuan_jam_layanan', $pengaturan['bantuan_jam_layanan'] ?? '') }}" 
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                        @error('bantuan_jam_layanan')
                            <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="kontak_peta_lat" class="block text-xs font-bold text-[#191919] mb-1.5">
                            Titik Lintang (Latitude)
                        </label>
                        <input 
                            type="text" 
                            id="kontak_peta_lat" 
                            name="kontak_peta_lat" 
                            value="{{ old('kontak_peta_lat', $pengaturan['kontak_peta_lat'] ?? '') }}" 
                            placeholder="-8.570304281531843"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs font-mono text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                        <p class="text-[11px] text-[#66625C] mt-1">Nilai antara -90 hingga 90.</p>
                        @error('kontak_peta_lat')
                            <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="kontak_peta_lng" class="block text-xs font-bold text-[#191919] mb-1.5">
                            Titik Bujur (Longitude)
                        </label>
                        <input 
                            type="text" 
                            id="kontak_peta_lng" 
                            name="kontak_peta_lng" 
                            value="{{ old('kontak_peta_lng', $pengaturan['kontak_peta_lng'] ?? '') }}" 
                            placeholder="117.43166316314387"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs font-mono text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                        <p class="text-[11px] text-[#66625C] mt-1">Nilai antara -180 hingga 180.</p>
                        @error('kontak_peta_lng')
                            <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="kontak_peta_tautan" class="block text-xs font-bold text-[#191919] mb-1.5">
                            Tautan Google Maps Langsung
                        </label>
                        <input 
                            type="url" 
                            id="kontak_peta_tautan" 
                            name="kontak_peta_tautan" 
                            value="{{ old('kontak_peta_tautan', $pengaturan['kontak_peta_tautan'] ?? '') }}" 
                            placeholder="https://maps.app.goo.gl/WHgEa5Gvd6cE2tDf7"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                        <p class="text-[11px] text-[#66625C] mt-1">Hanya menerima tautan resmi domain maps.app.goo.gl atau google.com/maps.</p>
                        @error('kontak_peta_tautan')
                            <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @if($service->googleMapsEmbedUrl())
                    <div class="pt-4 border-t border-[#C9C5BE]/60 space-y-2">
                        <span class="text-xs font-bold text-[#191919] block">Pratinjau Peta Interaktif (Tanpa API Key):</span>
                        <div class="rounded-xl overflow-hidden border border-[#C9C5BE] h-64 bg-[#F0EDE8]">
                            <iframe 
                                src="{{ $service->googleMapsEmbedUrl() }}" 
                                width="100%" 
                                height="100%" 
                                style="border:0;" 
                                allowfullscreen="" 
                                loading="lazy" 
                                referrerpolicy="no-referrer-when-downgrade"
                                sandbox="allow-scripts allow-same-origin"
                            ></iframe>
                        </div>
                    </div>
                @endif
            </div>

            <!-- TAB 3: TAMPILAN & FOOTER -->
            <div x-show="tabAktif === 'tampilan'" x-transition class="bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-xs space-y-5">
                <div class="border-b border-[#C9C5BE]/60 pb-3">
                    <h2 class="text-sm font-bold text-[#191919]">Tampilan & Footer Dokumen</h2>
                    <p class="text-xs text-[#66625C]">Konfigurasi teks penutup pada footer situs web dan catatan kaki dokumen PDF resmi.</p>
                </div>

                <div>
                    <label for="footer_teks" class="block text-xs font-bold text-[#191919] mb-1.5">
                        Teks Footer Hak Cipta & Dokumen
                    </label>
                    <textarea 
                        id="footer_teks" 
                        name="footer_teks" 
                        rows="3"
                        class="w-full px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >{{ old('footer_teks', $pengaturan['footer_teks'] ?? '') }}</textarea>
                    <p class="text-[11px] text-[#66625C] mt-1">Ditampilkan pada catatan kaki PDF surat-keluar dan footer halaman publik.</p>
                    @error('footer_teks')
                        <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Tombol Aksi Simpan -->
            <div class="flex items-center justify-end gap-3 pt-2">
                <button 
                    type="submit" 
                    class="min-h-[44px] px-6 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#9B0709] transition-all shadow-xs"
                >
                    Simpan Perubahan Pengaturan
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
