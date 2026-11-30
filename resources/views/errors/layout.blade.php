<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-[#F0EDE8]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title') | Administrasi FRS UTS</title>
    <meta name="description" content="@yield('deskripsi', 'Sistem Administrasi Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa.')">
    <meta name="theme-color" content="#BB080B">

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <!-- Open Graph Dasar -->
    <meta property="og:title" content="@yield('title') | Administrasi FRS UTS">
    <meta property="og:description" content="@yield('deskripsi', 'Sistem Administrasi Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa.')">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="Administrasi FRS UTS">
    <meta property="og:locale" content="id_ID">

    <!-- Fonts & Scripts via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-[#F0EDE8] text-[#191919] font-sans antialiased selection:bg-[#BB080B] selection:text-white flex flex-col justify-between p-4 sm:p-6 lg:p-8">
    <!-- Header Identitas Fakultas -->
    <header class="max-w-4xl w-full mx-auto flex items-center justify-between pb-6 border-b border-[#C9C5BE]">
        <a href="{{ route('beranda') }}" class="inline-flex items-center gap-3 group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] rounded-xl p-1">
            <div class="w-10 h-10 rounded-xl bg-[#BB080B] flex items-center justify-center text-white shadow-xs group-hover:bg-[#990609] transition-colors shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                </svg>
            </div>
            <div>
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-[#BB080B]">Universitas Teknologi Sumbawa</span>
                <span class="block text-sm font-bold text-[#191919]">Fakultas Rekayasa Sistem</span>
            </div>
        </a>

        <div class="hidden sm:block text-right text-xs text-[#66625C] font-mono">
            <span>Zona Waktu: WITA (GMT+8)</span>
        </div>
    </header>

    <!-- Kartu Konten Galat -->
    <main class="my-auto py-8 flex items-center justify-center">
        <div class="w-full max-w-xl mx-auto rounded-3xl bg-white border border-[#C9C5BE] shadow-xs p-6 sm:p-10 lg:p-12 text-center space-y-6 relative overflow-hidden">
            <!-- Aksen Garis Milano Red Atas -->
            <div class="absolute top-0 left-0 right-0 h-1.5 bg-[#BB080B]"></div>

            <!-- Ikon Galat -->
            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-[#FDE8E8] text-[#BB080B] flex items-center justify-center mx-auto shadow-2xs border border-[#BB080B]/20">
                @yield('ikon')
            </div>

            <!-- Kode & Judul Galat -->
            <div class="space-y-2">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-mono font-bold bg-[#E8E5DF] text-[#191919] border border-[#C9C5BE]">
                    <span>Galat @yield('kode')</span>
                </div>
                <h1 class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-[#191919] tracking-tight">
                    @yield('judul')
                </h1>
                <p class="text-xs sm:text-sm text-[#403E3B] max-w-md mx-auto leading-relaxed">
                    @yield('pesan')
                </p>
            </div>

            <!-- Tombol Aksi Kembali (Min 44px) -->
            <div class="pt-4 border-t border-[#C9C5BE] flex flex-col sm:flex-row items-center justify-center gap-3">
                @yield('tombol')
            </div>
        </div>
    </main>

    <!-- Footer Kecil -->
    <footer class="max-w-4xl w-full mx-auto text-center text-xs text-[#66625C] pt-6 border-t border-[#C9C5BE]">
        <p class="font-medium text-[#191919]">
            Sistem Administrasi Fakultas Rekayasa Sistem (FRS) &bull; Universitas Teknologi Sumbawa
        </p>
        <p class="text-[11px] text-[#66625C] mt-0.5">
            Butuh bantuan teknis? Hubungi Tata Usaha FRS di Gedung Rektorat Baru Lantai 2 Kampus UTS.
        </p>
    </footer>
</body>
</html>
