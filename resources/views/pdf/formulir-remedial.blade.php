@php
    $kopPath = public_path('images/kop-surat-header.png');
    $kopBase64 = file_exists($kopPath) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($kopPath)) : '';
    $rowsMk = is_array($rincian_mk ?? null) ? $rincian_mk : [];
    $jumlahBarisTabel = max(5, count($rowsMk));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Formulir Pendaftaran Remedial</title>
    <style>
        @page {
            size: 210mm 297mm;
            margin: 12mm 18mm 14mm 18mm;
        }
        body {
            font-family: 'DejaVu Serif', Georgia, serif;
            font-size: 10pt;
            line-height: 1.35;
            color: #191919;
            margin: 0;
        }
        .watermark {
            position: fixed;
            top: 38%;
            left: 6%;
            width: 88%;
            text-align: center;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 46pt;
            font-weight: bold;
            color: rgba(187, 8, 11, 0.13);
            transform: rotate(-30deg);
            z-index: -100;
            text-transform: uppercase;
            letter-spacing: 4px;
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
        }
        .judul {
            text-align: center;
            margin: 6px 0 12px;
        }
        .judul h1 {
            font-size: 12pt;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
            margin: 0;
            letter-spacing: 0.4px;
        }
        .judul .sub {
            font-size: 10.5pt;
            font-weight: bold;
            margin: 3px 0 0;
            text-transform: uppercase;
        }
        .judul .nomor {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8.5pt;
            color: #403E3B;
            margin: 3px 0 0;
        }
        p {
            margin: 0 0 7px 0;
        }
        table.identitas {
            width: 100%;
            border-collapse: collapse;
            margin: 4px 0 10px 12px;
        }
        table.identitas td {
            padding: 2.5px 0;
            vertical-align: top;
        }
        table.identitas td.label {
            width: 118px;
        }
        table.identitas td.titik {
            width: 14px;
            text-align: center;
        }
        ol.ketentuan {
            margin: 4px 0 10px 0;
            padding-left: 24px;
        }
        ol.ketentuan li {
            margin-bottom: 2px;
        }
        table.mk {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 14px;
            font-size: 9.5pt;
        }
        table.mk th,
        table.mk td {
            border: 1px solid #191919;
            padding: 5px 7px;
            vertical-align: middle;
        }
        table.mk th {
            background-color: #F0EDE8;
            font-weight: bold;
            text-align: center;
        }
        table.mk td.tengah {
            text-align: center;
        }
        table.mk td.kode {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 8.8pt;
            text-align: center;
        }
        table.mk tr.jumlah td {
            font-weight: bold;
            background-color: #FAF8F5;
        }
        table.ttd {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        table.ttd td {
            width: 50%;
            vertical-align: top;
            padding-right: 12px;
        }
        table.ttd td + td {
            padding-right: 0;
            padding-left: 16px;
        }
        .ruang-qr {
            height: 98px;
            padding: 4px 0 3px;
        }
        .ruang-qr img {
            width: 92px;
            height: 92px;
            display: block;
        }
        .kotak-menunggu {
            width: 92px;
            height: 82px;
            border: 1px dashed #888;
            text-align: center;
            padding-top: 26px;
            box-sizing: border-box;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 7.5pt;
            color: #666;
        }
        .label-qr {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 7pt;
            color: #403E3B;
            margin: 0 0 3px;
        }
        .nama-ttd {
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
        }
        .meta-ttd {
            margin: 1px 0 0;
            font-size: 9.5pt;
        }
        .perhatian {
            margin-top: 16px;
            font-size: 9pt;
            line-height: 1.4;
        }
        .catatan-verifikasi {
            margin-top: 12px;
            padding-top: 6px;
            border-top: 1px solid #999;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 7pt;
            color: #444;
            line-height: 1.45;
        }
        .mono {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 7pt;
            color: #222;
        }
    </style>
</head>
<body>
    @if(! empty($is_pratinjau))
        <div class="watermark">PRATINJAU FORMULIR</div>
    @endif

    @if($kopBase64 !== '')
        <div class="kop-surat">
            <img src="{{ $kopBase64 }}" alt="Kop Surat {{ $nama_fakultas ?? 'Fakultas Rekayasa Sistem' }} UTS">
        </div>
    @endif

    <div class="judul">
        <h1>Formulir Pendaftaran</h1>
        <p class="sub">REMEDIAL T.A {{ $semester_periode ?? 'GANJIL' }} {{ $tahun_akademik ?? '' }}</p>
        @if(! empty($nomor_surat))
            <p class="nomor">Nomor: {{ $nomor_surat }}</p>
        @endif
    </div>

    <p>Yang bertanda tangan di bawah ini :</p>

    <table class="identitas">
        <tr>
            <td class="label">Nama</td>
            <td class="titik">:</td>
            <td><strong>{{ $pemohon['nama'] ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="label">N I M</td>
            <td class="titik">:</td>
            <td>{{ $pemohon['nim'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Program Studi</td>
            <td class="titik">:</td>
            <td>{{ $pemohon['prodi'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Semester</td>
            <td class="titik">:</td>
            <td>{{ $pemohon['semester'] ?? '-' }}</td>
        </tr>
    </table>

    <p>Mendaftar untuk mengikuti REMEDIAL sebanyak <strong>{{ (int) ($total_sks ?? 0) }}</strong> SKS. Adapun ketentuan pendaftaran remedial adalah sebagai berikut :</p>

    <ol class="ketentuan">
        <li>Nilai yang dapat diperbaiki adalah Nilai Mutu <strong>B- sampai E</strong>;</li>
        <li>Nilai akhir Remedial maksimum adalah <strong>B</strong>;</li>
        <li>Akumulasi maksimal pengambilan mata kuliah remedial adalah <strong>9 SKS</strong>.</li>
    </ol>

    <p>Adapun mata kuliah yang saya programkan adalah :</p>

    <table class="mk">
        <thead>
            <tr>
                <th style="width: 34px;">No.</th>
                <th style="width: 96px;">Kode MK</th>
                <th>Nama Mata Kuliah</th>
                <th style="width: 78px;">Nilai Lama</th>
                <th style="width: 52px;">SKS</th>
            </tr>
        </thead>
        <tbody>
            @for($i = 0; $i < $jumlahBarisTabel; $i++)
                @php $baris = $rowsMk[$i] ?? null; @endphp
                <tr>
                    <td class="tengah">{{ $i + 1 }}.</td>
                    <td class="kode">{{ $baris ? ($baris['kode'] ?? '-') : '' }}</td>
                    <td>{{ $baris ? ($baris['nama'] ?? '-') : '' }}</td>
                    <td class="tengah">{{ $baris ? ($baris['nilai_lama'] ?? '-') : '' }}</td>
                    <td class="tengah">{{ $baris ? (int) ($baris['sks'] ?? 0) : '' }}</td>
                </tr>
            @endfor
            <tr class="jumlah">
                <td colspan="4" style="text-align: center; letter-spacing: 2px;">J U M L A H</td>
                <td class="tengah">{{ (int) ($total_sks ?? 0) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="ttd">
        <tr>
            <td>
                <p class="meta-ttd">Sumbawa, {{ $tanggal_mahasiswa ?? '........................' }}</p>
                <p class="meta-ttd">Mahasiswa,</p>
                <div class="ruang-qr">
                    @if(! empty($qr_mahasiswa_base64))
                        <img src="{{ $qr_mahasiswa_base64 }}" alt="QR Code Tanda Tangan Mahasiswa">
                    @else
                        <div class="kotak-menunggu">TTD Digital<br>Mahasiswa<br>(Otomatis saat Kirim)</div>
                    @endif
                </div>
                @if(! empty($qr_mahasiswa_base64))
                    <p class="label-qr">Ditandatangani digital oleh Mahasiswa</p>
                @endif
                <p class="nama-ttd">{{ $pemohon['nama'] ?? '........................' }}</p>
                <p class="meta-ttd">NIM. {{ $pemohon['nim'] ?? '........................' }}</p>
            </td>
            <td>
                <p class="meta-ttd">Menyetujui,</p>
                @if(! empty($kaprodi['keterangan_an']))
                    <p class="meta-ttd">{{ $kaprodi['keterangan_an'] }}</p>
                    <p class="meta-ttd">{{ $kaprodi['jabatan_atas'] ?? '' }},</p>
                @else
                    <p class="meta-ttd">{{ $kaprodi['jabatan_atas'] ?? 'Ketua Program Studi' }},</p>
                @endif
                <div class="ruang-qr">
                    @if(! empty($kaprodi_disahkan) && ! empty($qr_kaprodi_base64))
                        <img src="{{ $qr_kaprodi_base64 }}" alt="QR Code Pengesahan Ketua Program Studi">
                    @else
                        <div class="kotak-menunggu">Menunggu Pengesahan<br>Digital Kaprodi</div>
                    @endif
                </div>
                @if(! empty($kaprodi_disahkan) && ! empty($qr_kaprodi_base64))
                    <p class="label-qr">
                        @if(! empty($kaprodi['keterangan_an']))
                            Disahkan digital {{ $kaprodi['keterangan_an'] }} ({{ $kaprodi['tanggal'] ?? '-' }})
                        @else
                            Disahkan digital oleh Ketua Program Studi ({{ $kaprodi['tanggal'] ?? '-' }})
                        @endif
                    </p>
                @endif
                <p class="nama-ttd">{{ ! empty($kaprodi['nama']) ? $kaprodi['nama'] : '................................' }}</p>
                <p class="meta-ttd">NIDN. {{ ! empty($kaprodi['nidn']) ? $kaprodi['nidn'] : '........................' }}</p>
            </td>
        </tr>
    </table>

    <div class="perhatian">
        <strong>Perhatian :</strong><br>
        Sebelum mendaftar pastikan sudah <strong>melakukan pembayaran Remedial</strong> ke {{ $rekening['nama_bank'] ?? 'Bank Mandiri' }}
        <strong>{{ $rekening['nomor_rekening'] ?? '161-00-0766375-5' }}</strong> (a.n. {{ $rekening['atas_nama_rekening'] ?? 'Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa' }})
        sebesar <strong>Rp {{ number_format((int) ($nominal_bayar ?? 0), 0, ',', '.') }}</strong> ({{ (int) ($total_sks ?? 0) }} SKS &times; Rp {{ number_format((int) ($tarif_per_sks ?? 75000), 0, ',', '.') }}) dan batas maksimal <strong>9 SKS</strong>.
    </div>

    @if(empty($is_pratinjau))
        <p class="catatan-verifikasi">
            @if(! empty($token_qr_mahasiswa))
                <em>Token QR Mahasiswa:</em> <span class="mono">{{ $token_qr_mahasiswa }}</span><br>
            @endif
            @if(! empty($token_qr_kaprodi))
                <em>Token QR Kaprodi:</em> <span class="mono">{{ $token_qr_kaprodi }}</span><br>
            @endif
            @if(! empty($token_qr))
                <em>Token Dokumen:</em> <span class="mono">{{ $token_qr }}</span>
            @endif
        </p>
    @endif
</body>
</html>
