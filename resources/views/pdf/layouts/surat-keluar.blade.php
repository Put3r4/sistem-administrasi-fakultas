<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $judul_dokumen ?? 'Surat Keluar Resmi FRS UTS' }}</title>
    <style>
        @page {
            size: 210mm 297mm; /* A4 Portrait */
            margin: 15mm 22mm 15mm 22mm;
        }

        body {
            font-family: 'Times-Roman', Times, 'Times New Roman', serif;
            font-size: 11pt;
            line-height: 1.35;
            color: #191919;
            margin: 0;
            padding: 0;
        }

        /* Kop Surat Resmi FRS UTS */
        .kop-surat {
            width: 100%;
            text-align: center;
            margin-bottom: 8px;
            padding-bottom: 2px;
        }

        .kop-surat img {
            width: 100%;
            height: auto;
            display: block;
            margin: 0 auto;
        }

        /* Watermark Pratinjau */
        .watermark-pratinjau {
            position: fixed;
            top: 35%;
            left: 5%;
            width: 90%;
            text-align: center;
            font-size: 65pt;
            font-weight: bold;
            color: rgba(220, 38, 38, 0.14);
            transform: rotate(-35deg);
            z-index: -1000;
            text-transform: uppercase;
            letter-spacing: 6px;
            font-family: Helvetica, Arial, sans-serif;
        }

        /* Judul Surat */
        .judul-surat {
            text-align: center;
            margin-top: 10px;
            margin-bottom: 16px;
        }

        .judul-surat h1 {
            font-size: 12pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
            padding: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .judul-surat .nomor-surat {
            font-size: 11pt;
            margin-top: 2px;
            font-weight: normal;
        }

        /* Paragraf & Teks Badan */
        p {
            margin: 0 0 10px 0;
            text-align: justify;
            text-justify: inter-word;
        }

        /* Tabel Rincian Data */
        table.tabel-rincian {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 14px 0;
            font-size: 11pt;
        }

        table.tabel-rincian td {
            padding: 2.5px 0;
            vertical-align: top;
        }

        table.tabel-rincian td.label {
            width: 135px;
        }

        table.tabel-rincian td.titik-dua {
            width: 15px;
            text-align: center;
        }

        table.tabel-rincian td.nilai {
            font-weight: normal;
        }

        /* Blok Tanda Tangan & QR Code */
        .blok-ttd-container {
            width: 100%;
            margin-top: 18px;
            page-break-inside: avoid;
        }

        .blok-ttd {
            float: right;
            width: 85mm;
            text-align: left;
        }

        .blok-ttd .titimangsa {
            margin-bottom: 3px;
        }

        .blok-ttd .jabatan {
            font-weight: normal;
            margin-bottom: 6px;
        }

        .blok-ttd .qr-box {
            margin: 6px 0;
            height: auto;
        }

        .blok-ttd .qr-box img {
            width: 32mm;
            height: 32mm;
            display: block;
        }

        .blok-ttd .qr-keterangan {
            font-size: 7.5pt;
            color: #555555;
            line-height: 1.15;
            margin-top: 4px;
            font-family: Arial, Helvetica, sans-serif;
        }

        .blok-ttd .nama-pejabat {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 4px;
            margin-bottom: 1px;
        }

        .blok-ttd .nidn-pejabat {
            font-size: 10.5pt;
        }

        .clear {
            clear: both;
        }

        /* Catatan Kaki Legalitas */
        .catatan-kaki {
            position: fixed;
            bottom: -7mm;
            left: 0;
            right: 0;
            border-top: 0.5pt solid #C9C5BE;
            padding-top: 4px;
            font-size: 8pt;
            color: #666666;
            font-family: Arial, Helvetica, sans-serif;
            display: flex;
            justify-content: space-between;
        }
    </style>
    @yield('styles')
</head>
<body>
    @if(!empty($isPratinjau))
        <div class="watermark-pratinjau">{{ $watermark_teks ?? 'DOKUMEN PRATINJAU' }}</div>
    @endif

    <!-- Kop Surat Gambar Resmi FRS UTS -->
    <div class="kop-surat">
        @php
            $kopPath = public_path('images/kop-surat-header.png');
            $kopBase64 = file_exists($kopPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($kopPath)) : '';
        @endphp
        @if($kopBase64)
            <img src="{{ $kopBase64 }}" alt="Kop Surat {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} UTS">
        @endif
    </div>

    <!-- Konten Utama Surat Keluar -->
    <div class="konten-surat">
        @yield('konten')
    </div>

    <!-- Blok Tanda Tangan Dekan / Pejabat -->
    @if(empty($sembunyikan_ttd))
    @hasSection('blok-ttd')
        @yield('blok-ttd')
    @else
    @php
        $waktuCetak = \Carbon\Carbon::parse($diterbitkan_pada ?? now())->setTimezone('Asia/Makassar');
        $tanggalTtd = $waktuCetak->translatedFormat('d F Y');
        $tanggalWaktuWita = $waktuCetak->translatedFormat('d F Y, H.i').' WITA';
    @endphp
    <div class="blok-ttd-container">
        <div class="blok-ttd">
            <div class="titimangsa">Sumbawa, {{ $tanggalTtd }}</div>
            <div class="jabatan">{{ $jabatan_pejabat ?? ('Dekan '.($nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem')).',') }}</div>
            
            <div class="qr-box">
                @if(!empty($qr_base64))
                    <img src="{{ $qr_base64 }}" alt="QR Code Verifikasi Dokumen Resmi">
                @else
                    <div style="width: 32mm; height: 32mm; border: 1px dashed #999; text-align: center; font-size: 8pt; line-height: 32mm; color: #777;">
                        [ QR CODE ]
                    </div>
                @endif
            </div>

            <div class="nama-pejabat">{{ $nama_pejabat ?? 'Muhamad Hidayat, Ph.D' }}</div>
            <div class="nidn-pejabat">NIDN. {{ $nidn_pejabat ?? '0803097102' }}</div>
            <div class="qr-keterangan">
                @if(!empty($keterangan_an))
                    Dokumen ini sah &amp; ditandatangani secara elektronik {{ $keterangan_an }}. Waktu penandatanganan: {{ $tanggalWaktuWita }}.
                @else
                    Dokumen ini sah &amp; ditandatangani secara elektronik oleh Dekan {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }}. Waktu penandatanganan: {{ $tanggalWaktuWita }}.
                @endif
            </div>
        </div>
        <div class="clear"></div>
    </div>
    @endif
    @endif

    {{-- Lampiran harus setelah TTD agar QR tetap di halaman utama surat. --}}
    @hasSection('lampiran')
        @yield('lampiran')
    @endif

    <!-- Catatan Kaki Dokumen -->
    <div class="catatan-kaki">
        <span style="float: left;">{{ setting('footer_teks', 'Sistem Administrasi Terpadu '.($nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem')).' (FRS) Universitas Teknologi Sumbawa') }}</span>
        <span style="float: right; font-family: monospace;">Token: {{ substr($token_verifikasi ?? 'PRATINJAU-DOKUMEN-OFFLINE', 0, 16) }}</span>
        <div style="clear: both;"></div>
    </div>
</body>
</html>
