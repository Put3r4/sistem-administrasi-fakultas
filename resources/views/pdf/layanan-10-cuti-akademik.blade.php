<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $judul_dokumen ?? 'Formulir Cuti Akademik FRS UTS' }}</title>
    <style>
        @page {
            size: 210mm 297mm; /* A4 Portrait */
            margin: 10mm 20mm 12mm 20mm;
        }

        body {
            font-family: 'Times-Roman', Times, 'Times New Roman', serif;
            font-size: 10.5pt;
            line-height: 1.3;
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
            margin-bottom: 12px;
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
            margin-bottom: 10px;
            font-size: 10.5pt;
        }

        p {
            margin: 0 0 6px 0;
            text-align: justify;
        }

        table.tabel-rincian {
            width: 100%;
            border-collapse: collapse;
            margin: 4px 0 8px 0;
            font-size: 10pt;
        }

        table.tabel-rincian td {
            padding: 2px 0;
            vertical-align: top;
        }

        table.tabel-rincian td.label {
            width: 240px;
        }

        table.tabel-rincian td.titik-dua {
            width: 15px;
            text-align: center;
        }

        .kotak-alasan {
            background-color: #fafafa;
            border: 1px solid #e0e0e0;
            padding: 5px 8px;
            margin: 4px 0 8px 0;
            font-style: italic;
        }

        .lampiran-list {
            margin: 4px 0 8px 20px;
            padding: 0;
            font-size: 9.5pt;
        }

        .lampiran-list li {
            margin-bottom: 2px;
        }

        .catatan-biaya {
            font-size: 9pt;
            font-style: italic;
            color: #333333;
            margin-top: 4px;
            margin-bottom: 8px;
        }

        .titimangsa {
            text-align: right;
            margin-top: 6px;
            margin-bottom: 8px;
            font-size: 10.5pt;
        }

        table.tabel-ttd {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            page-break-inside: avoid;
        }

        table.tabel-ttd td {
            width: 33.33%;
            vertical-align: top;
            text-align: center;
            font-size: 10pt;
        }

        .qr-box {
            height: 27mm;
            margin: 3px auto;
        }

        .qr-box img {
            width: 27mm;
            height: 27mm;
            display: block;
            margin: 0 auto;
        }

        .ruang-ttd-basah {
            height: 27mm;
            margin: 3px auto;
        }

        .nama-pejabat {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 2px;
        }

        .tembusan {
            margin-top: 8px;
            font-size: 8.5pt;
            border-top: 1px dashed #cccccc;
            padding-top: 4px;
        }

        .footer-kontrol {
            margin-top: 5px;
            padding-top: 4px;
            border-top: 1px dashed #999999;
            font-size: 7.5pt;
            color: #444444;
            font-family: Helvetica, Arial, sans-serif;
            display: block;
        }
    </style>
</head>
<body>

    @if(!empty($isPratinjau))
        <div class="watermark-pratinjau">{{ $watermark_teks ?? 'DRAF PRATINJAU' }}</div>
    @endif

    <!-- KOP SURAT FRS UTS -->
    <div class="kop-surat">
        @php
            $kopPath = public_path('images/kop-surat-header.png');
            $kopBase64 = file_exists($kopPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($kopPath)) : '';
        @endphp
        @if($kopBase64)
            <img src="{{ $kopBase64 }}" alt="Kop Surat {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} UTS">
        @endif
    </div>

@php
    $isFormulirKosong = ! empty($is_formulir_kosong);
    $isFormulirTtd = ! empty($is_formulir_ttd) || $isFormulirKosong;
    $garisIsianPenuh = str_repeat('.', 100);
    $garisIsianProdi = str_repeat('.', 54);
    $garisIsianKotak = str_repeat('.', 190);
@endphp
    <!-- JUDUL DOKUMEN -->
    <div class="judul-dokumen">
        <h1>FORMULIR CUTI AKADEMIK</h1>
        {{-- Formulir TTD/scan tidak memuat nomor dokumen; nomor tercatat pada pengajuan/layanan. --}}
        @if(! $isFormulirTtd)
            <div class="nomor-dokumen">Nomor: {{ $nomor_surat ?? '-' }}</div>
        @endif
    </div>

    <!-- TUJUAN FORMULIR -->
    <div class="tujuan-surat">
        Yth.<br>
        <strong>Direktur Akademik</strong><br>
        Universitas Teknologi Sumbawa<br>
        di - Tempat
    </div>

    <p>Yang bertanda tangan di bawah ini :</p>

    <table class="tabel-rincian">
        <tr>
            <td class="label">Nama Mahasiswa</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $isFormulirKosong ? $garisIsianPenuh : ($nama_mahasiswa ?? $pemohon['nama'] ?? '-') }}</strong></td>
        </tr>
        <tr>
            <td class="label">NIM</td>
            <td class="titik-dua">:</td>
            <td class="nilai font-mono">{{ $isFormulirKosong ? $garisIsianPenuh : ($nim ?? $pemohon['nim'] ?? '-') }}</td>
        </tr>
        <tr>
            <td class="label">Fakultas / Program Studi</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} / {{ $isFormulirKosong ? $garisIsianProdi : ($prodi ?? $pemohon['prodi'] ?? '-') }}</td>
        </tr>
        <tr>
            <td class="label">Alamat / Nomor Telepon</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $isFormulirKosong ? $garisIsianPenuh : (($pemohon['alamat'] ?? ($data_form['alamat'] ?? 'Sumbawa')).' / '.($kontak_cetak ?? ($pemohon['kontak_cetak'] ?? '-'))) }}</td>
        </tr>
        <tr>
            <td class="label">Semester / Tahun Akademik</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $isFormulirKosong ? $garisIsianPenuh : (($semester ?? $pemohon['semester'] ?? '-').' / '.($tahun_akademik ?? $pemohon['tahun_akademik'] ?? '-')) }}</td>
        </tr>
        <tr>
            <td class="label">Jumlah SKS yang Sudah Ditempuh / IPK</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $isFormulirKosong ? $garisIsianPenuh : (($data_form['sks_lulus'] ?? '0').' SKS / IPK: '.($data_form['ipk'] ?? '0.00')) }}</td>
        </tr>
    </table>

    <p>
        Dengan ini mengajukan permohonan Cuti Akademik selama <strong>{{ $isFormulirKosong ? '..............' : ($data_form['durasi_semester'] ?? '1 Semester') }}</strong>,
        terhitung mulai semester <strong>{{ $isFormulirKosong ? '..............' : ($data_form['semester_mulai'] ?? 'Ganjil') }}</strong>
        Tahun Akademik <strong>{{ $isFormulirKosong ? '..............' : ($data_form['tahun_akademik_mulai'] ?? ($pemohon['tahun_akademik'] ?? '2026/2027')) }}</strong>,
        dengan alasan:
    </p>

    <div class="kotak-alasan">
        @if($isFormulirKosong)
            "{{ $garisIsianKotak }}"
        @else
            "{{ $data_form['alasan_cuti'] ?? 'Kendala studi / urusan keluarga' }}"
        @endif
    </div>

    <p style="margin-bottom: 2px;">Sebagai bahan pertimbangan, bersama ini dilampirkan berkas persyaratan:</p>
    <ol class="lampiran-list">
        <li>Fotocopy Kartu Tanda Mahasiswa (KTM) Aktif</li>
        <li>Transkrip Nilai Sementara / KHS Terakhir</li>
        <li>Riwayat Cuti Akademik dari Fakultas (terverifikasi otomatis di sistem)</li>
        <li>Bukti Bebas Keuangan dari BAUK</li>
        <li>Bukti Bebas Peminjaman Pustaka dari Perpustakaan Pusat</li>
        <li>Formulir permohonan bertanda tangan Orang Tua / Wali</li>
    </ol>

    <div class="catatan-biaya">
        *) Catatan: Membayar Biaya Registrasi Cuti sebesar 25% dari tarif SPP yang berlaku.
    </div>

@php
    $waktuTtd = \Carbon\Carbon::parse($diterbitkan_pada ?? now())->setTimezone('Asia/Makassar');
    $tanggalTtd = $waktuTtd->translatedFormat('d F Y');
    $tanggalWaktuWita = $waktuTtd->translatedFormat('d F Y, H.i').' WITA';
    $tampilkanQr = ! empty($tampilkan_qr) || (! empty($qr_base64) && empty($isPratinjau) && ! $isFormulirTtd);
    $tampilkanBlokTtd = empty($sembunyikan_ttd) || $isFormulirTtd || ! empty($isPratinjau) || $isFormulirKosong;
    $ttdInternal = is_array($ttd_internal ?? null) ? $ttd_internal : [];
    $dataPemohonTtd = is_array($ttdInternal['pemohon'] ?? null) ? $ttdInternal['pemohon'] : [];
    $adaQrPemohon = $tampilkanQr && ! empty($qr_pemohon_base64);
    $formatWaktuSingkat = static function (?string $iso) use ($tanggalWaktuWita): string {
        if (! filled($iso)) {
            return $tanggalWaktuWita;
        }
        try {
            return \Carbon\Carbon::parse($iso)->setTimezone('Asia/Makassar')->translatedFormat('d/m/Y H.i').' WITA';
        } catch (\Throwable) {
            return $tanggalWaktuWita;
        }
    };
@endphp
    <div class="titimangsa">
        @if($isFormulirKosong)
            Sumbawa, ..............................
        @else
            Sumbawa, {{ $tanggalTtd }}
        @endif
    </div>

    @if($tampilkanBlokTtd)
    <!-- PENGESAHAN 3 PIHAK -->
    <table class="tabel-ttd">
        <tr>
            <td>
                Disetujui :<br>
                <strong>Dekan FRS</strong>
                @if($tampilkanQr && ! empty($qr_base64))
                    <div class="qr-box">
                        <img src="{{ $qr_base64 }}" alt="QR Verifikasi Digital">
                    </div>
                    <div class="nama-pejabat">{{ $nama_pejabat ?? 'Muhamad Hidayat, Ph.D' }}</div>
                    <div>NIDN. {{ $nidn_pejabat ?? '0803097102' }}</div>
                    <div style="font-size: 7.5pt; color: #555555; font-family: Arial, Helvetica, sans-serif; margin-top: 3px;">@if(!empty($keterangan_an)) Ditandatangani secara elektronik {{ $keterangan_an }}. @else Ditandatangani secara elektronik oleh Dekan {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }}. @endif Waktu penandatanganan: {{ $tanggalWaktuWita }}</div>
                @else
                    <div class="ruang-ttd-basah"></div>
                    <div class="nama-pejabat">{{ $isFormulirKosong ? '( ............................................ )' : ($nama_pejabat ?? 'Muhamad Hidayat, Ph.D') }}</div>
                    <div>{{ $isFormulirKosong ? 'NIDN. ........................' : ('NIDN. '.($nidn_pejabat ?? '0803097102')) }}</div>
                @endif
            </td>
            <td>
                Mengetahui :<br>
                <strong>Orang Tua / Wali Mahasiswa</strong>
                <div class="ruang-ttd-basah"></div>
                <div class="nama-pejabat">( ............................................ )</div>
                <div>Tanda Tangan &amp; Nama Terang</div>
            </td>
            <td>
                Hormat saya :<br>
                <strong>Pemohon,</strong>
                @if($adaQrPemohon)
                    <div class="qr-box">
                        <img src="{{ $qr_pemohon_base64 }}" alt="QR Verifikasi Pemohon">
                    </div>
                @else
                    <div class="ruang-ttd-basah"></div>
                @endif
                <div class="nama-pejabat">{{ $isFormulirKosong ? '( ............................................ )' : ($nama_mahasiswa ?? $pemohon['nama'] ?? '-') }}</div>
                <div>{{ $isFormulirKosong ? 'NIM. ........................' : ('NIM. '.($nim ?? $pemohon['nim'] ?? '-')) }}</div>
                @if($adaQrPemohon)
                    <div style="font-size: 7.5pt; color: #555555; font-family: Arial, Helvetica, sans-serif; margin-top: 3px;">Ditandatangani secara elektronik oleh Pemohon. {{ $formatWaktuSingkat($dataPemohonTtd['waktu'] ?? null) }}</div>
                @endif
            </td>
        </tr>
    </table>
    @endif

    <!-- TEMBUSAN -->
    <div class="tembusan">
        <strong>Tembusan :</strong><br>
        1. Yth. Ketua Program Studi {{ $isFormulirKosong ? '........................' : ($prodi ?? $pemohon['prodi'] ?? '-') }}<br>
        2. Yth. Dosen Pembimbing Akademik Mahasiswa
        @if($isFormulirKosong || $isFormulirTtd)
            <div style="margin-top: 6px; font-size: 8pt; font-style: italic; color: #555555;">*) Pengesahan Dekan FRS diberikan setelah permohonan diverifikasi dan diterbitkan secara sah.</div>
        @endif
    </div>
    @if(! $isFormulirKosong && ! $isFormulirTtd && ! empty($kode_kontrol))
        <div class="footer-kontrol">
            <strong>Kode Kontrol: {{ $kode_kontrol }}</strong> &bull; Verifikasi keabsahan &amp; status final dokumen melalui pemindaian QR Code. Lembar ini memerlukan TTD basah Orang Tua/Wali serta konfirmasi akhir Fakultas untuk status Sah Lengkap.
        </div>
    @endif

</body>
</html>
