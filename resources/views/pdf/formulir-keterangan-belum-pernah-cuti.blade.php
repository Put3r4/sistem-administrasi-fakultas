<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $judul_dokumen ?? 'Surat Keterangan Belum Pernah Cuti Akademik FRS UTS' }}</title>
    <style>
        @page {
            size: 210mm 297mm; /* A4 Portrait */
            margin: 15mm 22mm 15mm 22mm;
        }

        body {
            font-family: 'Times-Roman', Times, 'Times New Roman', serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #191919;
            margin: 0;
            padding: 0;
        }

        .kop-surat {
            width: 100%;
            text-align: center;
            margin-bottom: 10px;
        }

        .kop-surat img {
            width: 100%;
            height: auto;
            display: block;
            margin: 0 auto;
        }

        .judul-surat {
            text-align: center;
            margin-top: 10px;
            margin-bottom: 22px;
        }

        .judul-surat h1 {
            font-size: 12pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
            padding: 0;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            line-height: 1.35;
        }

        .judul-surat .nomor-surat {
            font-size: 11pt;
            margin-top: 3px;
            font-weight: normal;
        }

        p {
            margin: 0 0 10px 0;
            text-align: justify;
            text-justify: inter-word;
        }

        table.tabel-rincian {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 16px 0;
            font-size: 11pt;
        }

        table.tabel-rincian td {
            padding: 2.5px 0;
            vertical-align: top;
        }

        table.tabel-rincian td.label {
            width: 145px;
        }

        table.tabel-rincian td.titik-dua {
            width: 15px;
            text-align: center;
        }

        table.tabel-rincian td.nilai {
            font-weight: normal;
        }

        .blok-ttd-container {
            width: 100%;
            margin-top: 28px;
            page-break-inside: avoid;
        }

        .blok-ttd {
            float: right;
            width: 85mm;
            text-align: left;
        }

        .blok-ttd .titimangsa {
            margin-bottom: 4px;
        }

        .blok-ttd .jabatan {
            font-weight: bold;
            margin-bottom: 4px;
        }

        .blok-ttd .ruang-ttd-basah {
            height: 28mm;
            margin: 4px 0;
        }

        .blok-ttd .nama-pejabat {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 2px;
            margin-bottom: 1px;
        }

        .blok-ttd .nidn-pejabat {
            font-weight: normal;
            font-size: 10.5pt;
        }

        .clear {
            clear: both;
        }

        .catatan-template {
            margin-top: 28px;
            font-size: 8.5pt;
            font-style: italic;
            color: #555555;
        }
    </style>
</head>
<body>
    <!-- KOP SURAT FRS UTS -->
    <div class="kop-surat">
        @php
            $kopPath = public_path('images/kop-surat-header.png');
            $kopBase64 = file_exists($kopPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($kopPath)) : '';
            $garisIsian = str_repeat('.', 100);
        @endphp
        @if($kopBase64)
            <img src="{{ $kopBase64 }}" alt="Kop Surat {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} UTS">
        @endif
    </div>

    <!-- JUDUL & NOMOR SURAT -->
    <div class="judul-surat">
        <h1>SURAT KETERANGAN<br>BELUM/SUDAH PERNAH CUTI AKADEMIK</h1>
        <div class="nomor-surat">Nomor: ....../UTS/FRS/AK/....../20....</div>
    </div>

    <!-- IDENTITAS PEJABAT PENANDATANGAN -->
    <p>Yang bertanda tangan di bawah ini :</p>

    <table class="tabel-rincian">
        <tr>
            <td class="label">Nama</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nama_pejabat ?? 'Muhamad Hidayat, Ph.D' }}</td>
        </tr>
        <tr>
            <td class="label">Jabatan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $jabatan_pejabat ?? 'Dekan Fakultas Rekayasa Sistem' }}</td>
        </tr>
        <tr>
            <td class="label">NIDN</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nidn_pejabat ?? '0803097102' }}</td>
        </tr>
    </table>

    <!-- IDENTITAS MAHASISWA -->
    <p>Menerangkan bahwa mahasiswa yang bernama :</p>

    <table class="tabel-rincian">
        <tr>
            <td class="label">Nama Mahasiswa</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $garisIsian }}</td>
        </tr>
        <tr>
            <td class="label">NIM</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $garisIsian }}</td>
        </tr>
        <tr>
            <td class="label">Program Studi</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $garisIsian }}</td>
        </tr>
        <tr>
            <td class="label">Alamat</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $garisIsian }}</td>
        </tr>
    </table>

    <!-- PERNYATAAN -->
    <p>
        Menerangkan bahwa mahasiswa di atas <strong>belum pernah Cuti Akademik</strong> pada semester
        <strong>Ganjil / Genap *)</strong> Tahun Akademik <strong>20.... / 20....</strong>
    </p>

    <p>
        Demikian surat ini dibuat dengan sebenar-benarnya untuk dapat digunakan sebagaimana mestinya.
    </p>

    <!-- BLOK TANDA TANGAN -->
    <div class="blok-ttd-container">
        <div class="blok-ttd">
            <div class="titimangsa">Sumbawa, ............................ 20....</div>
            <div class="jabatan">{{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }}<br>Dekan,</div>
            <div class="ruang-ttd-basah"></div>
            <div class="nama-pejabat">{{ $nama_pejabat ?? 'Muhamad Hidayat, Ph.D' }}</div>
            <div class="nidn-pejabat">NIDN. {{ $nidn_pejabat ?? '0803097102' }}</div>
        </div>
        <div class="clear"></div>
    </div>

    <div class="catatan-template">
        *) Coret yang tidak perlu.
    </div>
</body>
</html>
