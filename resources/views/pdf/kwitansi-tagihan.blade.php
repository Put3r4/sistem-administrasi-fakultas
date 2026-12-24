<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $judul_dokumen ?? 'Kwitansi Pembayaran FRS UTS' }}</title>
    <style>
        @page {
            size: 210mm 148mm; /* A5 Lanskap */
            margin: 10mm 12mm;
        }

        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.3;
            color: #111827;
            margin: 0;
            padding: 0;
        }

        .kop-tabel {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }

        .kop-logo-sel {
            width: 58mm;
            vertical-align: middle;
        }

        .kop-logo-sel img {
            width: 55mm;
            height: auto;
            display: block;
        }

        .kop-info-sel {
            text-align: right;
            vertical-align: middle;
            font-size: 8.5pt;
            color: #1F2937;
            padding-right: 6px;
        }

        .kop-info-sel .baris-kontak {
            font-weight: bold;
            color: #111827;
            margin-top: 2px;
        }

        .kop-aksen-sel {
            width: 3mm;
            vertical-align: middle;
        }

        .aksen-atas {
            height: 10mm;
            background-color: #7F1D1D;
            margin-bottom: 1.5mm;
        }

        .aksen-bawah {
            height: 7mm;
            background-color: #1E1B4B;
        }

        .garis-kop {
            border-top: 2pt solid #111827;
            border-bottom: 0.75pt solid #111827;
            height: 1.5pt;
            margin-bottom: 7px;
        }

        .judul-blok {
            text-align: center;
            margin-bottom: 8px;
        }

        .judul-blok h1 {
            display: inline-block;
            margin: 0;
            padding: 0 6px 1px 6px;
            font-size: 14.5pt;
            font-weight: bold;
            letter-spacing: 1.5px;
            border-bottom: 1.5pt solid #111827;
            text-transform: uppercase;
        }

        .judul-blok .nomor-kwitansi {
            margin-top: 2px;
            font-size: 9pt;
            font-weight: bold;
            color: #374151;
        }

        table.isian {
            width: 100%;
            border-collapse: collapse;
            font-size: 10pt;
            margin-bottom: 8px;
        }

        table.isian td {
            padding: 3.5px 2px;
            vertical-align: bottom;
        }

        table.isian td.label {
            width: 36mm;
            font-weight: bold;
            color: #111827;
        }

        table.isian td.label-miring {
            font-style: italic;
        }

        table.isian td.titik-dua {
            width: 4mm;
            font-weight: bold;
            text-align: center;
        }

        table.isian td.nilai {
            border-bottom: 0.75pt solid #9CA3AF;
            color: #111827;
        }

        table.isian td.nilai-nominal {
            font-weight: bold;
            font-size: 10.5pt;
        }

        table.isian td.nilai-terbilang {
            font-style: italic;
            color: #1F2937;
        }

        table.footer-ttd {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            font-size: 9.5pt;
        }

        table.footer-ttd td.kolom-kiri {
            width: 42%;
            text-align: center;
            vertical-align: top;
        }

        table.footer-ttd td.kolom-tengah {
            width: 18%;
            text-align: center;
            vertical-align: bottom;
            font-size: 7.5pt;
            color: #6B7280;
            padding-bottom: 2px;
        }

        table.footer-ttd td.kolom-kanan {
            width: 40%;
            text-align: center;
            vertical-align: top;
        }

        .qr-wadah {
            height: 24mm;
            margin: 3px auto;
            text-align: center;
        }

        .qr-wadah img {
            width: 22mm;
            height: 22mm;
            display: inline-block;
        }

        .spasi-ttd-pembayar {
            height: 21mm;
        }

        .nama-penanda {
            display: inline-block;
            min-width: 48mm;
            font-weight: bold;
            border-bottom: 0.75pt dashed #374151;
            padding-bottom: 2px;
        }
    </style>
</head>
<body>
    <!-- Kop Surat Resmi -->
    <table class="kop-tabel">
        <tr>
            <td class="kop-logo-sel">
                @if(!empty($logo_data_uri))
                    <img src="{{ $logo_data_uri }}" alt="Logo {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }}">
                @else
                    <strong>{{ mb_strtoupper($nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem')) }}</strong>
                @endif
            </td>
            <td class="kop-info-sel">
                <div>{{ $alamat_kampus }}</div>
                <div class="baris-kontak">Email: {{ $email_tu }} &bull; Telp. {{ $telepon_tu }}</div>
            </td>
            <td class="kop-aksen-sel">
                <div class="aksen-atas"></div>
                <div class="aksen-bawah"></div>
            </td>
        </tr>
    </table>
    <div class="garis-kop"></div>

    <!-- Judul & Nomor -->
    <div class="judul-blok">
        <h1>KWITANSI</h1>
        <div class="nomor-kwitansi">No. {{ $nomor_surat }}</div>
    </div>

    <!-- Isian Otomatis -->
    <table class="isian">
        <tr>
            <td class="label">NIM</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $nim }}</strong></td>
        </tr>
        <tr>
            <td class="label label-miring">Nama / Prodi</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nama_mahasiswa }} / {{ $prodi_nama }}</td>
        </tr>
        <tr>
            <td class="label label-miring">Untuk Pembayaran</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $untuk_pembayaran }}</td>
        </tr>
        <tr>
            <td class="label">Jumlah</td>
            <td class="titik-dua">:</td>
            <td class="nilai nilai-nominal">{{ $nominal_formatted }}</td>
        </tr>
        <tr>
            <td class="label">Terbilang</td>
            <td class="titik-dua">:</td>
            <td class="nilai nilai-terbilang">{{ $terbilang }}</td>
        </tr>
    </table>

    <!-- Footer Pengesahan Sejajar -->
    <table class="footer-ttd">
        <tr>
            <td class="kolom-kiri">
                <div>Yang Menerima,</div>
                <div class="qr-wadah">
                    @if(!empty($qr_base64))
                        <img src="{{ $qr_base64 }}" alt="QR Verifikasi Kwitansi">
                    @else
                        <span style="font-size: 7pt; color: #6B7280;">[QR VERIFIKASI]</span>
                    @endif
                </div>
                <div class="nama-penanda">{{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }}</div>
            </td>
            <td class="kolom-tengah">
                Sah secara elektronik<br>Verifikasi QR
            </td>
            <td class="kolom-kanan">
                <div>Sumbawa, {{ $tanggal_terbit }}</div>
                <div>Yang Membayar,</div>
                <div class="spasi-ttd-pembayar"></div>
                <div class="nama-penanda">{{ $nama_mahasiswa }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
