<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $pageTitle = $title ?? $judul ?? 'Autentikasi';
        $pageTitle = preg_replace('/\s*[-|]\s*(FRS UTS|Administrasi FRS UTS)$/i', '', $pageTitle);
        $finalTitle = trim($pageTitle) . ' | Administrasi FRS UTS';
        $metaDeskripsi = 'Masuk dan Registrasi Portal Administrasi Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa.';
    @endphp

    <title>{{ $finalTitle }}</title>
    <meta name="description" content="{{ $metaDeskripsi }}">
    <meta name="theme-color" content="#BB080B">

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <!-- Open Graph Dasar -->
    <meta property="og:title" content="{{ $finalTitle }}">
    <meta property="og:description" content="{{ $metaDeskripsi }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="Administrasi FRS UTS">
    <meta property="og:locale" content="id_ID">

    <!-- Fonts & Scripts via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')

    <script>
        (function () {
            try {
                window.sessionStorage.removeItem('frs_sidebar_scroll');
                window.sessionStorage.removeItem('frs_sidebar_scroll_session');
                window.sessionStorage.removeItem('frs_sidebar_submenus');
                @guest
                window.localStorage.removeItem('frs_sinyal_logout_sesi');
                window.localStorage.removeItem('frs_aktivitas_terakhir');
                window.localStorage.removeItem('frs_sesi_user_id');
                @endguest
            } catch (_) {}
        })();
    </script>
    @include('layouts.partials.page-scroll-script')
</head>
<body class="min-h-full bg-[#F0EDE8] text-[#191919] font-sans antialiased selection:bg-[#BB080B] selection:text-white flex overflow-x-hidden">
    <!-- Komponen Global Toast & Pemantau Keamanan Sesi (Aktif pada Status Akun saat Login) -->
    <x-toast />
    <x-modal-batas-sesi />

    <div class="flex-1 flex min-h-screen">
        <!-- KOLOM KIRI (Carbon Black #191919 dengan aksen Milano Red #BB080B, Disembunyikan pada layar kecil) -->
        <aside class="hidden lg:flex lg:w-5/12 xl:w-1/2 shrink-0 bg-[#191919] text-[#F0EDE8] relative overflow-hidden flex-col border-r border-[#191919]">
            <!-- Pola Motif Kisi Presisi Arsitektural Tanpa Blur Blob -->
            <div class="absolute inset-0 pointer-events-none opacity-20">
                <svg class="w-full h-full" xmlns="http://www.w3.org/2000/svg" width="100%" height="100%">
                    <defs>
                        <pattern id="pattern-auth-grid" width="40" height="40" patternUnits="userSpaceOnUse">
                            <path d="M 40 0 L 0 0 0 40" fill="none" stroke="#C9C5BE" stroke-width="0.75" stroke-opacity="0.5"/>
                        </pattern>
                    </defs>
                    <rect width="100%" height="100%" fill="url(#pattern-auth-grid)" />
                </svg>
            </div>

            <!-- Garis Aksen Sudut Bawah Presisi -->
            <div class="absolute bottom-0 right-0 w-64 h-64 pointer-events-none opacity-10">
                <svg width="100%" height="100%" viewBox="0 0 100 100" preserveAspectRatio="none">
                    <line x1="0" y1="100" x2="100" y2="0" stroke="#BB080B" stroke-width="3"/>
                    <line x1="0" y1="70" x2="70" y2="0" stroke="#BB080B" stroke-width="1.5"/>
                </svg>
            </div>

            <!-- Isi panel kiri: sticky setinggi layar di dalam panel yang mengikuti tinggi form -->
            <div class="relative z-10 flex flex-col justify-between w-full p-10 xl:p-14 lg:sticky lg:top-0 lg:h-screen">
            <!-- Bagian Atas: Identitas Fakultas & Kampus -->
            <div class="relative z-10">
                <a href="{{ route('beranda') }}" class="group inline-flex items-center gap-3.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] rounded-xl p-1">
                    <div class="w-11 h-11 rounded-xl bg-[#BB080B] flex items-center justify-center text-white shadow-xs group-hover:bg-[#990609] transition-colors shrink-0">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                        </svg>
                    </div>
                    <div class="flex flex-col text-left">
                        <span class="text-[11px] font-semibold tracking-wider uppercase text-[#BB080B]">Universitas Teknologi Sumbawa</span>
                        <span class="text-base sm:text-lg font-bold text-white tracking-tight">Fakultas Rekayasa Sistem</span>
                    </div>
                </a>
            </div>

            <!-- Bagian Tengah: Satu Kalimat Nilai Jual & Fitur Utama -->
            <div class="relative z-10 my-auto py-6 space-y-6">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 border border-white/10 text-xs font-medium text-[#F0EDE8]">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    Portal Administrasi Terpadu Resmi
                </div>

                <!-- Satu Kalimat Nilai Jual Wajib -->
                <h2 class="text-2xl xl:text-3xl font-extrabold text-white leading-snug tracking-tight">
                    Satu pintu administrasi terpadu berbasis verifikasi QR Code resmi untuk kemudahan sivitas akademika UTS.
                </h2>

                <p class="text-xs sm:text-sm text-[#C9C5BE] leading-relaxed max-w-md">
                    Menggantikan puluhan formulir Google Form manual. Ajukan persuratan mahasiswa, pengesahan dosen, tugas akhir, remedial, hingga peminjaman laboratorium secara transparan dan akuntabel.
                </p>

                <div class="space-y-2.5 pt-2 text-xs text-[#C9C5BE]">
                    <div class="flex items-center gap-3">
                        <span class="w-5 h-5 rounded-md bg-[#BB080B]/20 text-[#BB080B] border border-[#BB080B]/30 flex items-center justify-center font-bold text-[10px]">✓</span>
                        <span>Dokumen resmi ber-QR Code dengan tanda tangan digital sah</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="w-5 h-5 rounded-md bg-[#BB080B]/20 text-[#BB080B] border border-[#BB080B]/30 flex items-center justify-center font-bold text-[10px]">✓</span>
                        <span>Verifikasi publik mandiri terenkripsi sidik jari kriptografi</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="w-5 h-5 rounded-md bg-[#BB080B]/20 text-[#BB080B] border border-[#BB080B]/30 flex items-center justify-center font-bold text-[10px]">✓</span>
                        <span>Terintegrasi 4 program studi di lingkungan FRS UTS</span>
                    </div>
                </div>
            </div>

            <!-- Bagian Bawah: Informasi Keamanan & Jam WITA -->
            <div class="relative z-10 pt-6 border-t border-white/10 flex items-center justify-between text-xs text-[#C9C5BE]">
                <span>&copy; {{ date('Y') }} FRS UTS</span>
                <span>Waktu Pelayanan: WITA (GMT+8)</span>
            </div>
            </div>
        </aside>

        <!-- KOLOM KANAN (Carrara #F0EDE8 Berisi Formulir) -->
        <main class="flex-1 bg-[#F0EDE8] flex flex-col justify-between gap-5 p-5 sm:p-8 lg:px-10 lg:py-8 min-h-screen">
            <!-- Header Navigasi Formulir (Tombol "Kembali ke Beranda" Selalu Ada) -->
            <div class="flex items-center justify-between w-full max-w-2xl mx-auto">
                <!-- Logo Ringkas untuk Layar Kecil (Mobile) -->
                <div class="flex items-center gap-2 lg:hidden">
                    <div class="w-8 h-8 rounded-lg bg-[#BB080B] text-white flex items-center justify-center font-bold text-xs">
                        FRS
                    </div>
                    <span class="text-xs font-bold text-[#191919]">FRS UTS</span>
                </div>

                <div class="ml-auto">
                    <a 
                        href="{{ route('beranda') }}" 
                        class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold rounded-xl border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#E8E5DF] hover:border-[#403E3B] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <svg class="w-4 h-4 text-[#66625C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        <span>Kembali ke Beranda</span>
                    </a>
                </div>
            </div>

            <!-- Konten Formulir Utama -->
            <div class="w-full max-w-2xl mx-auto my-auto">
                {{ $slot }}
            </div>

            <!-- Footer Ringkas Kolom Kanan -->
            <div class="w-full max-w-2xl mx-auto pt-4 border-t border-[#C9C5BE]/60 text-center text-xs text-[#66625C]">
                <span>Butuh bantuan akun? Hubungi Tata Usaha FRS via WhatsApp: <a href="https://wa.me/6281353840363" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#BB080B] hover:underline">+62 813-5384-0363</a></span>
            </div>
        </main>
    </div>

    @stack('scripts')
</body>
</html>
