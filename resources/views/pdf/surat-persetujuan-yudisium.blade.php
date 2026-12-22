@php
    $py = $pendaftaran;
    $statusSemuaKurikulum = ($py->kurikulum_universitas ?? false)
        && ($py->kurikulum_fakultas ?? false)
        && ($py->kurikulum_prodi ?? false)
        && ($py->kurikulum_peminatan ?? false)
        && ($py->kurikulum_pilihan ?? false)
        && ($py->kurikulum_pkl_ppl_magang ?? false);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Persetujuan Yudisium</title>
    <style>
        @page {
            margin: 14mm 18mm 13mm;
        }
        body {
            font-family: 'DejaVu Serif', Georgia, serif;
            font-size: 9.5pt;
            color: #191919;
            margin: 0;
        }
        .kepala-dokumen {
            text-align: center;
            padding-bottom: 8px;
            margin-bottom: 12px;
            border-bottom: 1.5px solid #222;
        }
        h1 {
            font-size: 13pt;
            text-transform: uppercase;
            margin: 0;
            letter-spacing: 0.5px;
        }
        .nomor-dokumen {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8.5pt;
            color: #403E3B;
            margin: 3px 0 0;
        }
        .sym {
            font-family: 'DejaVu Sans', sans-serif;
            font-weight: bold;
        }
        .box-cek {
            display: inline-block;
            width: 11px;
            height: 11px;
            border: 1px solid #333;
            vertical-align: middle;
        }
        .sym-cek {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11.5pt;
            font-weight: bold;
            color: #111;
            line-height: 1;
        }
        .sym-cek-inline {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9.5pt;
            font-weight: bold;
            color: #111;
        }
        table.identitas {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.identitas td {
            padding: 2.5px 0;
            vertical-align: top;
        }
        table.identitas td.label {
            width: 135px;
            font-weight: bold;
        }
        table.identitas td.titik {
            width: 14px;
            text-align: center;
        }
        .pengantar {
            margin: 8px 0 5px;
            line-height: 1.35;
        }
        table.checklist {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 10px;
        }
        table.checklist th,
        table.checklist td {
            border: 1px solid #333;
            padding: 4.5px 7px;
            vertical-align: top;
            line-height: 1.35;
        }
        table.checklist th {
            background-color: #F0EDE8;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8.5pt;
            font-weight: bold;
            text-align: left;
            color: #191919;
        }
        table.checklist th.no,
        table.checklist td.no {
            width: 26px;
            text-align: center;
        }
        table.checklist th.cek,
        table.checklist td.cek {
            width: 78px;
            text-align: center;
            vertical-align: middle;
        }
        .pernyataan {
            text-align: justify;
            margin: 8px 0 10px;
            line-height: 1.4;
        }
        table.ttd {
            width: 100%;
            margin-top: 6px;
            border-collapse: collapse;
        }
        table.ttd td {
            width: 50%;
            vertical-align: top;
            padding: 0 10px 0 0;
        }
        table.ttd td + td {
            padding: 0 0 0 14px;
        }
        .ruang-ttd {
            height: 130px;
        }
        .ruang-qr {
            height: 114px;
            padding: 4px 0 2px;
        }
        .ruang-qr img {
            width: 108px;
            height: 108px;
            display: block;
        }
        .label-qr {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 7pt;
            color: #444;
            margin: 0 0 3px;
            line-height: 12px;
        }
        .nama {
            font-weight: bold;
            margin: 0;
        }
        .meta {
            margin: 0;
            font-size: 9.5pt;
        }
        .catatan-verifikasi {
            margin-top: 14px;
            padding-top: 7px;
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
    <div class="kepala-dokumen">
        <h1>Surat Persetujuan Yudisium</h1>
        @if(!empty($nomor_surat))
            <p class="nomor-dokumen">Nomor: {{ $nomor_surat }}</p>
        @endif
    </div>

    <table class="identitas">
        <tr>
            <td class="label">NAMA</td>
            <td class="titik">:</td>
            <td>{{ !empty($pemohon['nama']) ? $pemohon['nama'] : '-' }}</td>
        </tr>
        <tr>
            <td class="label">NIM</td>
            <td class="titik">:</td>
            <td>{{ !empty($pemohon['nim']) ? $pemohon['nim'] : '-' }}</td>
        </tr>
        <tr>
            <td class="label">PROGRAM STUDI</td>
            <td class="titik">:</td>
            <td>{{ !empty($pemohon['prodi']) ? $pemohon['prodi'] : '-' }}</td>
        </tr>
    </table>

    <p class="pengantar">Dengan ini menyatakan bahwa mahasiswa tersebut telah memenuhi persyaratan yudisium berikut:</p>

    <table class="checklist">
        <thead>
            <tr>
                <th class="no">No</th>
                <th>Butir Persyaratan Akademik &amp; Administratif</th>
                <th class="cek">Status&nbsp;<span class="sym">(&#10003;)</span></th>
            </tr>
        </thead>
        <tbody>
        <tr>
            <td class="no">1</td>
            <td>Tidak ada nilai D &ndash; E</td>
            <td class="cek">
                @if($py->syarat_tidak_ada_de ?? false)
                    <span class="sym-cek">&#10003;</span>
                @else
                    <span class="box-cek"></span>
                @endif
            </td>
        </tr>
        <tr>
            <td class="no">2</td>
            <td>IPK <span class="sym">&#8805;</span> 2,00, yaitu: <strong>{{ $py->ipk_riil !== null ? number_format((float) $py->ipk_riil, 2, ',', '.') : '............' }}</strong></td>
            <td class="cek">
                @if($py->ipk_riil !== null)
                    <span class="sym-cek">&#10003;</span>
                @else
                    <span class="box-cek"></span>
                @endif
            </td>
        </tr>
        <tr>
            <td class="no">3</td>
            <td>Total beban SKS <span class="sym">&#8805;</span> 144 SKS, yaitu: <strong>{{ $py->sks_riil !== null ? (int) $py->sks_riil : '............' }}</strong></td>
            <td class="cek">
                @if($py->sks_riil !== null && (int) $py->sks_riil >= 144)
                    <span class="sym-cek">&#10003;</span>
                @else
                    <span class="box-cek"></span>
                @endif
            </td>
        </tr>
        <tr>
            <td class="no">4</td>
            <td>
                Pemenuhan Kurikulum Program Studi:
                <div style="margin-top:4px; padding-left:8px; font-size:9.5pt; line-height:1.45;">
                    4.1 Telah memenuhi matakuliah wajib Universitas @if($py->kurikulum_universitas ?? false)<span class="sym-cek-inline">&#10003;</span>@else<span class="box-cek" style="width:9px;height:9px;"></span>@endif<br>
                    4.2 Telah memenuhi matakuliah wajib Fakultas @if($py->kurikulum_fakultas ?? false)<span class="sym-cek-inline">&#10003;</span>@else<span class="box-cek" style="width:9px;height:9px;"></span>@endif<br>
                    4.3 Telah memenuhi matakuliah wajib Program Studi @if($py->kurikulum_prodi ?? false)<span class="sym-cek-inline">&#10003;</span>@else<span class="box-cek" style="width:9px;height:9px;"></span>@endif<br>
                    4.4 Telah memenuhi matakuliah wajib Peminatan @if($py->kurikulum_peminatan ?? false)<span class="sym-cek-inline">&#10003;</span>@else<span class="box-cek" style="width:9px;height:9px;"></span>@endif<br>
                    4.5 Telah memenuhi matakuliah pilihan @if($py->kurikulum_pilihan ?? false)<span class="sym-cek-inline">&#10003;</span>@else<span class="box-cek" style="width:9px;height:9px;"></span>@endif<br>
                    4.6 Telah menyelesaikan semua PKL / PPL / Magang dll. @if($py->kurikulum_pkl_ppl_magang ?? false)<span class="sym-cek-inline">&#10003;</span>@else<span class="box-cek" style="width:9px;height:9px;"></span>@endif
                </div>
            </td>
            <td class="cek">
                @if($statusSemuaKurikulum)
                    <span class="sym-cek">&#10003;</span>
                @else
                    <span class="box-cek"></span>
                @endif
            </td>
        </tr>
        <tr>
            <td class="no">5</td>
            <td>Segala kewajiban keuangan akademik telah lunas</td>
            <td class="cek">
                @if($py->syarat_keuangan_lunas ?? false)
                    <span class="sym-cek">&#10003;</span>
                @else
                    <span class="box-cek"></span>
                @endif
            </td>
        </tr>
        </tbody>
    </table>

    <p class="pernyataan">
        @if(!empty($tampilkan_qr_kaprodi) && !empty($qr_kaprodi_base64))
            Dengan ini kami menyetujui mahasiswa tersebut di atas untuk mendaftarkan diri pada YUDISIUM.
            Dokumen ini telah diverifikasi dan disahkan secara digital melalui dua kode QR terpisah oleh Dosen Pembimbing Akademik dan Ketua Program Studi.
        @else
            Dengan ini kami menyetujui mahasiswa tersebut di atas untuk mendaftarkan diri pada YUDISIUM.
            Checklist akademik telah disetujui secara digital oleh Dosen Pembimbing Akademik (terverifikasi melalui kode QR) dan menunggu pengesahan Ketua Program Studi.
        @endif
    </p>

    <table class="ttd">
        <tr>
            <td>
                <p class="meta">Sumbawa, {{ $tanggal_persetujuan_kaprodi ?? '........................' }}</p>
                <p class="meta">Ketua Program Studi,</p>
                @if(!empty($tampilkan_qr_kaprodi) && !empty($qr_kaprodi_base64))
                    <div class="ruang-qr">
                        <img src="{{ $qr_kaprodi_base64 }}" alt="QR Code Tanda Tangan Ketua Program Studi">
                    </div>
                    <p class="label-qr">Ditandatangani digital oleh Ketua Program Studi</p>
                @else
                    <div class="ruang-ttd"></div>
                @endif
                <p class="nama">{{ $kaprodi['nama'] ?: '................................' }}</p>
                @if(!empty($kaprodi['nidn']))
                    <p class="meta">NIDN. {{ $kaprodi['nidn'] }}</p>
                @else
                    <p class="meta">NIDN. ........................</p>
                @endif
            </td>
            <td>
                <p class="meta">Sumbawa, {{ $tanggal_persetujuan_pa ?? '........................' }}</p>
                <p class="meta">Pembimbing Akademik,</p>
                <div class="ruang-qr">
                    @if(!empty($tampilkan_qr) && (!empty($qr_pa_base64) || !empty($qr_base64)))
                        <img src="{{ $qr_pa_base64 ?? $qr_base64 }}" alt="QR Code Tanda Tangan Pembimbing Akademik">
                    @endif
                </div>
                <p class="label-qr">Ditandatangani digital oleh Dosen PA</p>
                <p class="nama">{{ $dosen_pa['nama'] ?: '................................' }}</p>
                @if(!empty($dosen_pa['nidn']))
                    <p class="meta">NIDN. {{ $dosen_pa['nidn'] }}</p>
                @else
                    <p class="meta">NIDN. ........................</p>
                @endif
            </td>
        </tr>
    </table>

    <p class="catatan-verifikasi">
        @if(!empty($token_qr_kaprodi))
            <em>Token QR Kaprodi:</em> <span class="mono">{{ $token_qr_kaprodi }}</span><br>
        @endif
        @if(!empty($token_qr_pa))
            <em>Token QR Dosen PA:</em> <span class="mono">{{ $token_qr_pa }}</span><br>
        @endif
        @if(!empty($token_qr))
            <em>Token Dokumen:</em> <span class="mono">{{ $token_qr }}</span>
        @endif
    </p>
</body>
</html>
