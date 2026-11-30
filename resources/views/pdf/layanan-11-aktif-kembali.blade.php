<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $judul_dokumen ?? 'Formulir Aktif Kuliah Kembali FRS UTS' }}</title>
    <style>
        @page {
            size: 210mm 297mm; /* A4 Portrait */
            margin: 12mm 20mm 15mm 20mm;
        }

        body {
            font-family: 'Times-Roman', Times, 'Times New Roman', serif;
            font-size: 10.5pt;
            line-height: 1.35;
            color: #191919;
            margin: 0;
            padding: 0;
        }

        .kop-surat {
            width: 100%;
            text-align: center;
            margin-bottom: 6px;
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
            margin-top: 6px;
            margin-bottom: 14px;
        }

        .judul-dokumen h1 {
            font-size: 12pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
            padding: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .judul-dokumen .nomor-dokumen {
            font-size: 10.5pt;
            margin-top: 2px;
        }

        .tujuan-surat {
            margin-bottom: 12px;
            font-size: 10.5pt;
        }

        p {
            margin: 0 0 8px 0;
            text-align: justify;
        }

        table.tabel-rincian {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 10px 0;
            font-size: 10.5pt;
        }

        table.tabel-rincian td {
            padding: 2.5px 0;
            vertical-align: top;
        }

        table.tabel-rincian td.label {
            width: 175px;
        }

        table.tabel-rincian td.titik-dua {
            width: 15px;
            text-align: center;
        }

        .kotak-alasan {
            background-color: #fafafa;
            border: 1px solid #e0e0e0;
            padding: 6px 10px;
            margin: 6px 0 10px 0;
            font-style: italic;
        }

        .titimangsa {
            text-align: right;
            margin-top: 10px;
            margin-bottom: 10px;
            font-size: 10.5pt;
        }

        table.tabel-ttd {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            page-break-inside: avoid;
        }

        table.tabel-ttd td {
            width: 33.33%;
            vertical-align: top;
            text-align: center;
            font-size: 10pt;
        }

        .qr-box {
            height: 70px;
            margin: 4px auto;
        }

        .qr-box img {
            width: 65px;
            height: 65px;
            display: inline-block;
        }

        .ruang-ttd-basah {
            height: 65px;
        }

        .nama-pejabat {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 2px;
        }

        .tembusan {
            margin-top: 14px;
            font-size: 8.5pt;
            border-top: 1px dashed #cccccc;
            padding-top: 4px;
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
        <h1>FORMULIR AKTIF KULIAH KEMBALI</h1>
        <div class="nomor-dokumen">Nomor: {{ $nomor_surat ?? '-' }}</div>
    </div>

    <!-- TUJUAN FORMULIR -->
    <div class="tujuan-surat">
        Kepada Yth : <strong>Wakil Rektor I Bidang Akademik dan Kemahasiswaan</strong><br>
        C.q. Direktur Akademik Universitas Teknologi Sumbawa<br>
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
            <td class="label">Fakultas / Program Studi</td>
            <td class="titik-dua">:</td>
            <td class="nilai">Fakultas Rekayasa Sistem / {{ $prodi ?? $pemohon['prodi'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Alamat / No. HP</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $pemohon['alamat'] ?? ($data_form['alamat'] ?? 'Sumbawa') }} / {{ $kontak_cetak ?? ($pemohon['kontak_cetak'] ?? '-') }}</td>
        </tr>
    </table>

    <p>
        Dengan ini mengajukan permohonan <strong>Aktif Kuliah Kembali</strong> terhitung mulai semester 
        <strong>{{ $data_form['semester_aktif'] ?? 'Ganjil' }}</strong> 
        Tahun Akademik <strong>{{ $data_form['tahun_akademik_aktif'] ?? ($pemohon['tahun_akademik'] ?? '2026/2027') }}</strong>.
    </p>

    <table class="tabel-rincian">
        <tr>
            <td class="label">Kategori Pemohon</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $data_form['kategori_pemohon'] ?? 'Cuti Resmi' }}</td>
        </tr>
        <tr>
            <td class="label">Surat Persetujuan Cuti Lalu</td>
            <td class="titik-dua">:</td>
            <td class="nilai">
                No. {{ $data_form['nomor_surat_cuti'] ?? ($cuti_sebelumnya?->dokumenSah?->nomor_surat ?? '-') }}
            </td>
        </tr>
    </table>

    <p style="margin-bottom: 2px;">Keterangan kesiapan melanjutkan perkuliahan:</p>
    <div class="kotak-alasan">
        "{{ $data_form['alasan_pengaktifan'] ?? 'Telah menyelesaikan masa cuti dan siap mengikuti seluruh kegiatan perkuliahan semester aktif.' }}"
    </div>

    <div class="titimangsa">
        Sumbawa, {{ $tanggal_terbit ?? date('d F Y') }}
    </div>

    <!-- PENGESAHAN 3 PIHAK -->
    <table class="tabel-ttd">
        <tr>
            <td>
                Disetujui :<br>
                <strong>Dekan Fakultas Rekayasa Sistem</strong>
                <div class="qr-box">
                    @if(!empty($qr_base64))
                        <img src="{{ $qr_base64 }}" alt="QR Verifikasi Digital">
                    @else
                        <div style="height: 65px;"></div>
                    @endif
                </div>
                <div class="nama-pejabat">{{ $nama_pejabat ?? 'Muhamad Hidayat, Ph.D' }}</div>
                <div>NIDN. {{ $nidn_pejabat ?? '0803097102' }}</div>
            </td>
            <td>
                Mengetahui :<br>
                <strong>Orang Tua / Wali Mahasiswa</strong>
                <div class="ruang-ttd-basah"></div>
                <div class="nama-pejabat">( ............................................ )</div>
                <div>Tanda Tangan & Nama Terang</div>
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

    <!-- TEMBUSAN -->
    <div class="tembusan">
        <strong>Tembusan :</strong><br>
        1. Yth. Ketua Program Studi {{ $prodi ?? $pemohon['prodi'] ?? '-' }}<br>
        2. Yth. Dosen Pembimbing Akademik Mahasiswa
    </div>

</body>
</html>
