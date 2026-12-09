<x-layouts.publik>
    <x-slot:title>Kontak & Layanan Bantuan Terpadu - FRS UTS</x-slot:title>

    @php
        $kontak = \App\Support\DataDummyUi::kontak();
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 lg:py-16 space-y-8 sm:space-y-12">
        <!-- Header Halaman Kontak -->
        <div class="border-b border-[#C9C5BE] pb-6">
            <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Pusat Informasi & Layanan</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#191919] tracking-tight mt-1">
                Kontak & Alamat Tata Usaha Fakultas
            </h1>
            <p class="text-xs sm:text-sm text-[#403E3B] mt-1 max-w-2xl">
                Hubungi Fakultas Rekayasa Sistem untuk pengajuan kerja sama, informasi umum, konsultasi layanan akademik, kendala akun, maupun verifikasi dokumen resmi.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
            <!-- Kolom Kiri: Rincian Kontak Resmi (7 Kolom) -->
            <div class="lg:col-span-7 flex flex-col gap-6">
                <!-- Kartu WhatsApp Utama (One Click Direct Chat) -->
                @if(pengaturan()->whatsappUrl())
                    <div class="bg-white rounded-2xl border-2 border-[#1E6B37]/40 p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-start gap-3.5">
                            <div class="w-12 h-12 rounded-xl bg-[#EAF5ED] text-[#1E6B37] flex items-center justify-center shrink-0 border border-[#B6DFCA]">
                                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-[#1E6B37] uppercase tracking-wider">Layanan Percakapan Cepat</span>
                                <h3 class="text-base sm:text-lg font-bold text-[#191919] mt-0.5">WhatsApp Tata Usaha FRS</h3>
                                <p class="text-xs text-[#403E3B] mt-1">
                                    Nomor Resmi: <span class="font-bold text-[#191919]">{{ pengaturan()->whatsappLabel() }}</span>
                                </p>
                            </div>
                        </div>

                        <a 
                            href="{{ pengaturan()->whatsappUrl('Halo Admin FRS UTS, saya ingin menanyakan administrasi') }}" 
                            target="_blank" 
                            rel="noopener noreferrer"
                            class="min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#1E6B37] text-white text-xs font-semibold hover:bg-[#155229] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37] shadow-2xs shrink-0"
                        >
                            <span>Buka Chat WhatsApp</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                    </div>
                @endif

                <!-- Kartu Informasi Kontak Terperinci -->
                <div class="bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-xs flex-1 flex flex-col justify-between space-y-6">
                    <!-- Alamat Kampus -->
                    @if(setting('kontak_alamat'))
                        <div class="flex items-start gap-3.5">
                            <div class="w-9 h-9 rounded-lg bg-[#E8E5DF] text-[#BB080B] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </div>
                            <div class="space-y-1">
                                <h4 class="text-xs font-bold text-[#191919] uppercase tracking-wider">Alamat Kampus</h4>
                                <p class="text-xs text-[#191919] font-medium leading-relaxed">
                                    {{ setting('instansi_nama_universitas', 'Universitas Teknologi Sumbawa') }} &bull; {{ setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }}
                                </p>
                                <p class="text-xs text-[#403E3B] leading-relaxed">
                                    {{ setting('kontak_alamat') }}
                                </p>
                            </div>
                        </div>
                    @endif

                    <!-- Surel Resmi -->
                    @if(setting('kontak_email_tu'))
                        <div class="flex items-start gap-3.5 pt-4 border-t border-[#C9C5BE]">
                            <div class="w-9 h-9 rounded-lg bg-[#E8E5DF] text-[#BB080B] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            </div>
                            <div class="space-y-0.5">
                                <h4 class="text-xs font-bold text-[#191919] uppercase tracking-wider">Surel Resmi Fakultas</h4>
                                <a href="mailto:{{ setting('kontak_email_tu', 'frs@uts.ac.id') }}" class="text-xs font-semibold text-[#BB080B] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                                    {{ setting('kontak_email_tu', 'frs@uts.ac.id') }}
                                </a>
                                <p class="text-[11px] text-[#66625C]">Menerima permohonan kerjasama, verifikasi ijazah, dan surat dinas.</p>
                            </div>
                        </div>
                    @endif

                    <!-- Jam Operasional Layanan (2 baris rapi) -->
                    <div class="flex items-start gap-3.5 pt-4 border-t border-[#C9C5BE]">
                        <div class="w-9 h-9 rounded-lg bg-[#E8E5DF] text-[#BB080B] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div class="space-y-0.5">
                            <h4 class="text-xs font-bold text-[#191919] uppercase tracking-wider">Jam Operasional Layanan</h4>
                            <div class="text-xs text-[#191919] space-y-0.5">
                                <p class="font-semibold">Senin &ndash; Jumat</p>
                                <p class="text-[#403E3B]">08.00 &ndash; 16.00 WITA</p>
                            </div>
                        </div>
                    </div>

                    <!-- Saluran Media Sosial Resmi -->
                    <div class="pt-4 border-t border-[#C9C5BE] space-y-2">
                        <h4 class="text-xs font-bold text-[#191919] uppercase tracking-wider">Saluran Media Sosial Resmi</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1">
                            @foreach($kontak['media_sosial'] as $medsos)
                                @php
                                    $linkMedsos = $medsos['platform'] === 'YouTube' 
                                        ? 'http://www.youtube.com/@fakultasrekayasasistem-uts8078' 
                                        : $medsos['url'];
                                    $akunMedsos = $medsos['platform'] === 'YouTube' 
                                        ? '@fakultasrekayasasistem-uts8078' 
                                        : $medsos['akun'];
                                @endphp
                                <a 
                                    href="{{ $linkMedsos }}" 
                                    target="_blank" 
                                    rel="noopener noreferrer"
                                    class="min-h-[44px] p-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 hover:bg-[#E8E5DF] hover:border-[#BB080B] transition-all flex items-center gap-2 text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    <span class="w-6 h-6 rounded-md bg-[#BB080B] text-white flex items-center justify-center text-[10px] font-bold shrink-0">
                                        {{ substr($medsos['platform'], 0, 1) }}
                                    </span>
                                    <div class="truncate">
                                        <p class="font-bold text-[#191919]">{{ $medsos['platform'] }}</p>
                                        <p class="text-[10px] text-[#66625C] truncate">{{ $akunMedsos }}</p>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Formulir Kirim Pesan Resmi (5 Kolom - sama tinggi) -->
            <div 
                id="formulir-pesan"
                x-data="{
                    perihal: @js(old('perihal', '')),
                    mengirim: false
                }"
                class="lg:col-span-5 bg-white rounded-2xl border border-[#C9C5BE] p-6 lg:p-7 shadow-xs flex flex-col justify-between h-full space-y-5"
            >
                <div class="border-b border-[#C9C5BE] pb-4">
                    <span class="text-xs font-bold text-[#BB080B] uppercase tracking-wider">Formulir Pesan</span>
                    <h3 class="text-base sm:text-lg font-bold text-[#191919] mt-0.5">Kirim Pesan &amp; Pengajuan Kerja Sama</h3>
                    <p class="text-xs text-[#66625C] mt-1">
                        Sampaikan pengajuan kerja sama instansi, pertanyaan layanan akademik, kendala sistem, atau informasi umum lainnya kepada tim Fakultas Rekayasa Sistem.
                    </p>
                </div>

                @if (session('kontak_terkirim'))
                    @php
                        $pesanTerkirim = session('kontak_terkirim');
                    @endphp
                    <!-- Keadaan Berhasil Kirim -->
                    <div class="p-6 rounded-xl bg-[#EAF5ED] border border-[#B6DFCA] text-center space-y-3 my-auto">
                        <div class="w-10 h-10 rounded-full bg-[#1E6B37] text-white flex items-center justify-center mx-auto">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <h4 class="text-sm font-bold text-[#1E6B37]">Pesan Anda Berhasil Diteruskan!</h4>
                        <p class="text-xs text-[#403E3B] leading-relaxed">
                            Terima kasih <span class="font-bold text-[#191919]">{{ $pesanTerkirim['nama'] ?? '' }}</span>@if(! empty($pesanTerkirim['instansi'])) (<span class="font-semibold text-[#191919]">{{ $pesanTerkirim['instansi'] }}</span>)@endif.
                            Pesan Anda telah diteruskan ke surel resmi fakultas (<span class="font-semibold text-[#191919]">{{ $pesanTerkirim['tujuan'] ?? setting('kontak_email_tu', 'frs@uts.ac.id') }}</span>). Tanggapan akan dikirimkan ke surel Anda dalam waktu 1x24 jam kerja.
                        </p>
                        <a 
                            href="{{ route('kontak') }}#formulir-pesan"
                            class="min-h-[44px] text-xs font-semibold text-[#BB080B] hover:underline pt-2 inline-flex items-center justify-center mx-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                            Kirim Pesan Lain
                        </a>
                    </div>
                @else
                    <!-- Formulir Input -->
                    <form method="POST" action="{{ route('kontak.kirim') }}#formulir-pesan" @submit="mengirim = true" class="space-y-4 text-xs">
                        @csrf

                        @if (session('kontak_galat'))
                            <x-alert tipe="bahaya" judul="Pengiriman Gagal">
                                {{ session('kontak_galat') }}
                            </x-alert>
                        @endif

                        <div>
                            <label for="input-nama" class="font-bold text-[#191919] block mb-1">
                                Nama Lengkap / PIC <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                id="input-nama" 
                                type="text" 
                                name="nama"
                                value="{{ old('nama') }}"
                                required
                                maxlength="120"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border {{ $errors->has('nama') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40' }} text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:border-[#BB080B]"
                            >
                            @error('nama')
                                <p class="mt-1 text-[11px] font-medium text-[#BB080B]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="input-instansi" class="font-bold text-[#191919] block mb-1">
                                Asal Instansi / Lembaga
                                <span x-show="perihal === 'pengajuan_kerjasama'" x-cloak class="text-[#BB080B]">*</span>
                                <span x-show="perihal !== 'pengajuan_kerjasama'" class="font-normal text-[#66625C]">(Opsional)</span>
                            </label>
                            <input 
                                id="input-instansi" 
                                type="text" 
                                name="instansi"
                                value="{{ old('instansi') }}"
                                :required="perihal === 'pengajuan_kerjasama'"
                                maxlength="150"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border {{ $errors->has('instansi') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40' }} text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:border-[#BB080B]"
                            >
                            @error('instansi')
                                <p class="mt-1 text-[11px] font-medium text-[#BB080B]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="input-surel" class="font-bold text-[#191919] block mb-1">
                                Alamat Surel Aktif <span class="text-[#BB080B]">*</span>
                            </label>
                            <input 
                                id="input-surel" 
                                type="email" 
                                name="surel"
                                value="{{ old('surel') }}"
                                required
                                maxlength="150"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border {{ $errors->has('surel') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40' }} text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:border-[#BB080B]"
                            >
                            @error('surel')
                                <p class="mt-1 text-[11px] font-medium text-[#BB080B]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="input-perihal" class="font-bold text-[#191919] block mb-1">
                                Perihal / Keperluan <span class="text-[#BB080B]">*</span>
                            </label>
                            <select 
                                id="input-perihal" 
                                name="perihal"
                                x-model="perihal"
                                required
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border {{ $errors->has('perihal') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40' }} text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:border-[#BB080B]"
                            >
                                <option value="">Pilih perihal pesan atau pengajuan...</option>
                                @foreach(\App\Enums\PerihalKontak::cases() as $opsiPerihal)
                                    <option value="{{ $opsiPerihal->value }}" @selected(old('perihal') === $opsiPerihal->value)>
                                        {{ $opsiPerihal->label() }}
                                    </option>
                                @endforeach
                            </select>
                            @error('perihal')
                                <p class="mt-1 text-[11px] font-medium text-[#BB080B]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="input-pesan" class="font-bold text-[#191919] block mb-1">
                                Isi Pesan / Rincian <span class="text-[#BB080B]">*</span>
                            </label>
                            <textarea 
                                id="input-pesan" 
                                name="pesan"
                                rows="4" 
                                required
                                minlength="10"
                                maxlength="3000"
                                class="w-full px-3.5 py-2.5 rounded-xl border {{ $errors->has('pesan') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-[#F0EDE8]/40' }} text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:border-[#BB080B]"
                            >{{ old('pesan') }}</textarea>
                            @error('pesan')
                                <p class="mt-1 text-[11px] font-medium text-[#BB080B]">{{ $message }}</p>
                            @enderror
                        </div>

                        <button 
                            type="submit" 
                            :disabled="mengirim"
                            class="w-full min-h-[44px] py-3 rounded-xl bg-[#BB080B] text-white font-semibold hover:bg-[#990609] disabled:opacity-60 disabled:cursor-not-allowed transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] shadow-2xs"
                        >
                            <span x-show="!mengirim">Kirim Pesan Sekarang</span>
                            <span x-show="mengirim" x-cloak>Mengirim Pesan...</span>
                        </button>
                        <p class="text-[10px] text-[#66625C] text-center">
                            Pesan akan diteruskan langsung ke surel resmi fakultas ({{ setting('kontak_email_tu', 'frs@uts.ac.id') }}) dan ditindaklanjuti oleh tim terkait.
                        </p>
                    </form>
                @endif
            </div>
        </div>

        <!-- AREA PETA INTERAKTIF RESMI (FULL WIDTH SAMPAI KANAN SELURUH HALAMAN) -->
        @if(pengaturan()->googleMapsEmbedUrl())
            <div class="w-full bg-white rounded-2xl border border-[#C9C5BE] p-6 sm:p-7 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-[#C9C5BE] pb-3">
                    <div>
                        <span class="text-xs font-bold text-[#BB080B] uppercase tracking-wider">Lokasi Kampus Utama</span>
                        <h3 class="text-base sm:text-lg font-bold text-[#191919] mt-0.5">Peta Lokasi FRS UTS</h3>
                    </div>
                    @if(setting('kontak_peta_lat') && setting('kontak_peta_lng'))
                        <span class="text-[11px] font-mono text-[#66625C]">{{ setting('kontak_peta_lat') }}, {{ setting('kontak_peta_lng') }}</span>
                    @endif
                </div>

                <!-- Iframe Google Maps Koordinat Embed Full Width -->
                <div class="relative w-full h-80 sm:h-96 rounded-xl border border-[#C9C5BE] overflow-hidden bg-[#F0EDE8]">
                    <iframe 
                        src="{{ pengaturan()->googleMapsEmbedUrl() }}" 
                        width="100%" 
                        height="100%" 
                        style="border:0;" 
                        allowfullscreen="" 
                        loading="lazy" 
                        referrerpolicy="no-referrer-when-downgrade"
                        sandbox="allow-scripts allow-same-origin"
                        title="Area peta lokasi Kampus FRS UTS"
                    ></iframe>
                </div>

                @if(pengaturan()->googleMapsTautan())
                    <div class="pt-1 text-center">
                        <a 
                            href="{{ pengaturan()->googleMapsTautan() }}" 
                            target="_blank" 
                            rel="noopener noreferrer"
                            class="min-h-[44px] inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8] text-xs font-semibold text-[#191919] hover:bg-[#E8E5DF] transition-all"
                        >
                            <svg class="w-4 h-4 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>Buka di Google Maps</span>
                        </a>
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-layouts.publik>
