<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $judul_dokumen ?? 'Formulir Pindah Universitas FRS UTS' }}</title>
    <style>
        @page {
            size: 210mm 297mm; /* A4 Portrait */
            margin: 10mm 18mm 12mm 18mm;
        }

        body {
            font-family: 'Times-Roman', Times, 'Times New Roman', serif;
            font-size: 10pt;
            line-height: 1.25;
            color: #191919;
            margin: 0;
            padding: 0;
        }

        .kop-surat {
            width: 100%;
            text-align: center;
            margin-bottom: 4px;
        }

        .kop-surat img {
            width: 100%;
            height: auto;
            display: block;
            margin: 0 auto;
        }

        .watermark-pratinjau {
            position: fixed;
            top: 35%;
            left: 5%;
            width: 90%;
            text-align: center;
            font-size: 60pt;
            font-weight: bold;
            color: rgba(220, 38, 38, 0.14);
            transform: rotate(-35deg);
            z-index: -1000;
            text-transform: uppercase;
            letter-spacing: 5px;
            font-family: Helvetica, Arial, sans-serif;
        }

        .judul-dokumen {
            text-align: center;
            margin-top: 4px;
            margin-bottom: 10px;
        }

        .judul-dokumen h1 {
            font-size: 11.5pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
            padding: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .judul-dokumen .nomor-dokumen {
            font-size: 10pt;
            margin-top: 2px;
        }

        .tujuan-surat {
            margin-bottom: 8px;
            font-size: 10pt;
        }

        p {
            margin: 0 0 5px 0;
            text-align: justify;
        }

        table.tabel-rincian {
            width: 100%;
            border-collapse: collapse;
            margin: 4px 0 6px 0;
            font-size: 9.5pt;
        }

        table.tabel-rincian td {
            padding: 1.5px 0;
            vertical-align: top;
        }

        table.tabel-rincian td.label {
            width: 165px;
        }

        table.tabel-rincian td.titik-dua {
            width: 15px;
            text-align: center;
        }

        .kotak-alasan {
            background-color: #fafafa;
            border: 1px solid #e0e0e0;
            padding: 4px 8px;
            margin: 4px 0 6px 0;
            font-style: italic;
            font-size: 9.5pt;
        }

        .titimangsa {
            text-align: right;
            margin-top: 6px;
            margin-bottom: 6px;
            font-size: 10pt;
        }

        table.tabel-ttd {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            page-break-inside: avoid;
        }

        table.tabel-ttd td {
            width: 25%;
            vertical-align: top;
            text-align: center;
            font-size: 9pt;
            padding: 0 3px;
        }

        .qr-box {
            height: 55px;
            margin: 2px auto;
        }

        .qr-box img {
            width: 52px;
            height: 52px;
            display: inline-block;
        }

        .ruang-ttd-basah {
            height: 52px;
        }

        .nama-pejabat {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 2px;
        }

        /* Lembar Paraf Clearance 4 Pejabat */
        .clearance-section {
            margin-top: 8px;
            border-top: 1px solid #191919;
            padding-top: 6px;
            page-break-inside: avoid;
        }

        .clearance-title {
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 4px;
            text-align: center;
        }

        table.tabel-clearance {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }

        table.tabel-clearance th, table.tabel-clearance td {
            border: 1px solid #333333;
            padding: 4px;
            text-align: center;
        }

        table.tabel-clearance th {
            background-color: #f2f2f2;
            font-weight: bold;
        }

        .kotak-paraf {
            height: 38px;
        }
    </style>
</head>
<body>

    @if(!empty($isPratinjau))
        <div class="watermark-pratinjau">DRAF PRATINJAU</div>
    @endif

    <!-- KOP SURAT FRS UTS -->
    <div class="kop-surat">
        <img src="{{ public_path('images/kop-surat-header.png') }}" alt="Kop Surat Fakultas Rekayasa Sistem UTS">
    </div>

    <!-- JUDUL DOKUMEN -->
    <div class="judul-dokumen">
        <h1>FORMULIR PINDAH KE UNIVERSITAS LAIN</h1>
        <div class="nomor-dokumen">Nomor: {{ $nomor_surat ?? '-' }}</div>
    </div>

    <!-- TUJUAN FORMULIR -->
    <div class="tujuan-surat">
        Kepada Yth : <strong>Rektor Universitas Teknologi Sumbawa</strong><br>
        di - Tempat
    </div>

    <p>Yang bertanda tangan di bawah ini :</p>

    <table class="tabel-rincian">
        <tr>
            <td class="label">Nama Mahasiswa</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $nama_mahasiswa ?? $pemohon['nama'] ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="label">NIM</td>
            <td class="titik-dua">:</td>
            <td class="nilai font-mono">{{ $nim ?? $pemohon['nim'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Fakultas / Program Studi Asal</td>
            <td class="titik-dua">:</td>
            <td class="nilai">Fakultas Rekayasa Sistem / {{ $prodi ?? $pemohon['prodi'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Jumlah SKS Lulus / IPK</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $data_form['sks_lulus'] ?? '0' }} SKS / IPK: {{ $data_form['ipk'] ?? '0.00' }}</td>
        </tr>
        <tr>
            <td class="label">Perguruan Tinggi Tujuan</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $data_form['universitas_tujuan'] ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="label">Program Studi Tujuan</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $data_form['prodi_tujuan'] ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="label">Mulai Pindah Semester / TA</td>
            <td class="titik-dua">:</td>
            <td class="nilai">Semester {{ $data_form['semester_pindah'] ?? 'Ganjil' }} Tahun Akademik {{ $data_form['tahun_akademik_pindah'] ?? ($pemohon['tahun_akademik'] ?? '2026/2027') }}</td>
        </tr>
    </table>

    <p style="margin-bottom: 2px;">Alasan pengajuan kepindahan :</p>
    <div class="kotak-alasan">
        "{{ $data_form['alasan_pindah'] ?? 'Melanjutkan studi mengikuti domisili keluarga.' }}"
    </div>

    <div class="titimangsa">
        Sumbawa, {{ $tanggal_terbit ?? date('d F Y') }}
    </div>

    <!-- PENGESAHAN 4 PIHAK -->
    <table class="tabel-ttd">
        <tr>
            <td>
                Disetujui :<br>
                <strong>Dekan FRS</strong>
                <div class="qr-box">
                    @if(!empty($qr_base64))
                        <img src="{{ $qr_base64 }}" alt="QR Verifikasi Digital">
                    @else
                        <div style="height: 52px;"></div>
                    @endif
                </div>
                <div class="nama-pejabat">{{ $nama_pejabat ?? 'Muhamad Hidayat, Ph.D' }}</div>
                <div>NIDN. {{ $nidn_pejabat ?? '0803097102' }}</div>
            </td>
            <td>
                Mengetahui :<br>
                <strong>Ketua Program Studi</strong>
                <div class="ruang-ttd-basah"></div>
                <div class="nama-pejabat">( ........................................ )</div>
                <div>NIDN/NIP Kaprodi</div>
            </td>
            <td>
                Mengetahui :<br>
                <strong>Orang Tua / Wali</strong>
                <div class="ruang-ttd-basah"></div>
                <div class="nama-pejabat">( ........................................ )</div>
                <div>Tanda Tangan & Nama</div>
            </td>
            <td>
                Hormat saya :<br>
                <strong>Pemohon,</strong>
                <div class="ruang-ttd-basah"></div>
                <div class="nama-pejabat">{{ $nama_mahasiswa ?? $pemohon['nama'] ?? '-' }}</div>
                <div>NIM. {{ $nim ?? $pemohon['nim'] ?? '-' }}</div>
            </td>
        </tr>
    </table>

    <!-- LEMBAR PARAF CLEARANCE BEBAS TANGGUNGAN (4 PEJABAT) -->
    <div class="clearance-section">
        <div class="clearance-title">LEMBAR CLEARANCE BEBAS TANGGUNGAN (4 PEJABAT)</div>
        <table class="tabel-clearance">
            <tr>
                <th style="width: 25%;">1. Dosen Pembimbing Akademik</th>
                <th style="width: 25%;">2. Kepala Perpustakaan</th>
                <th style="width: 25%;">3. Direktur Keuangan</th>
                <th style="width: 25%;">4. Direktur Akademik</th>
            </tr>
            <tr>
                <td>
                    <div class="kotak-paraf"></div>
                    <div>Paraf: ....................</div>
                </td>
                <td>
                    <div class="kotak-paraf"></div>
                    <div>Paraf: ....................</div>
                </td>
                <td>
                    <div class="kotak-paraf"></div>
                    <div>Paraf: ....................</div>
                </td>
                <td>
                    <div class="kotak-paraf"></div>
                    <div>Paraf: ....................</div>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
