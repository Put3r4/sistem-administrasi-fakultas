@php
    $py = $pendaftaran;
    $centang = static fn (?bool $v): string => $v ? '✓' : '□';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Persetujuan Yudisium</title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; color: #000; margin: 24px 28px; }
        h1 { font-size: 14pt; text-align: center; text-transform: uppercase; margin: 0 0 4px; }
        .sub { text-align: center; font-size: 9pt; margin-bottom: 18px; }
        table.identitas td { padding: 3px 0; vertical-align: top; }
        table.checklist { width: 100%; border-collapse: collapse; margin: 12px 0 18px; }
        table.checklist td { border: 1px solid #333; padding: 6px 8px; vertical-align: top; }
        table.checklist td.no { width: 28px; text-align: center; }
        table.checklist td.cek { width: 36px; text-align: center; font-size: 14pt; }
        .pernyataan { text-align: justify; margin: 12px 0 28px; line-height: 1.5; }
        table.ttd { width: 100%; margin-top: 12px; border-collapse: collapse; }
        table.ttd td { width: 50%; vertical-align: top; padding: 0 12px; }
        .ruang-ttd { height: 72px; }
        .petunjuk { font-size: 8.5pt; color: #555; margin-top: 20px; }
        .nama { font-weight: bold; margin: 0; }
        .meta { margin: 0; font-size: 10pt; }
    </style>
</head>
<body>
    <h1>Surat Persetujuan Yudisium</h1>
    <p class="sub">Dokumen untuk ditandatangani basah oleh Pembimbing Akademik dan Kaprodi</p>

    <table class="identitas" style="width:100%;">
        <tr><td style="width:180px;">NAMA</td><td>: {{ $pemohon['nama'] ?? '-' }}</td></tr>
        <tr><td>NIM</td><td>: {{ $pemohon['nim'] ?? '-' }}</td></tr>
        <tr><td>PROGRAM STUDI</td><td>: {{ $pemohon['prodi'] ?? '-' }}</td></tr>
    </table>

    <p style="margin: 14px 0 6px;">Dengan ini menyatakan bahwa mahasiswa tersebut telah memenuhi persyaratan berikut (√ = memenuhi):</p>

    <table class="checklist">
        <tr>
            <td class="no">1</td>
            <td>Tidak ada nilai D – E</td>
            <td class="cek">{{ $centang($py->syarat_tidak_ada_de ?? null) }}</td>
        </tr>
        <tr>
            <td class="no">2</td>
            <td>IPK ≥ 2,00, yaitu: <strong>{{ $py->ipk_riil !== null ? number_format((float) $py->ipk_riil, 2, ',', '.') : '…………' }}</strong></td>
            <td class="cek">{{ $centang($py->ipk_riil !== null) }}</td>
        </tr>
        <tr>
            <td class="no">3</td>
            <td>Total beban SKS ≥ 144 SKS, yaitu: <strong>{{ $py->sks_riil !== null ? (int) $py->sks_riil : '…………' }}</strong></td>
            <td class="cek">{{ $centang($py->sks_riil !== null && (int) $py->sks_riil >= 144) }}</td>
        </tr>
        <tr>
            <td class="no">4</td>
            <td>
                Pemenuhan Kurikulum Program Studi:
                <div style="margin-top:4px; padding-left:8px; font-size:10pt; line-height:1.45;">
                    4.1 Telah memenuhi matakuliah wajib Universitas {{ $centang($py->kurikulum_universitas ?? null) }}<br>
                    4.2 Telah memenuhi matakuliah wajib Fakultas {{ $centang($py->kurikulum_fakultas ?? null) }}<br>
                    4.3 Telah memenuhi matakuliah wajib Program Studi {{ $centang($py->kurikulum_prodi ?? null) }}<br>
                    4.4 Telah memenuhi matakuliah wajib Peminatan {{ $centang($py->kurikulum_peminatan ?? null) }}<br>
                    4.5 Telah memenuhi matakuliah pilihan / shopping around {{ $centang($py->kurikulum_pilihan ?? null) }}<br>
                    4.6 Telah menyelesaikan semua PKL / PPL / Magang dll. {{ $centang($py->kurikulum_pkl_ppl_magang ?? null) }}
                </div>
            </td>
            <td class="cek">{{ $centang(
                ($py->kurikulum_universitas ?? false)
                && ($py->kurikulum_fakultas ?? false)
                && ($py->kurikulum_prodi ?? false)
                && ($py->kurikulum_peminatan ?? false)
                && ($py->kurikulum_pilihan ?? false)
                && ($py->kurikulum_pkl_ppl_magang ?? false)
            ) }}</td>
        </tr>
        <tr>
            <td class="no">5</td>
            <td>Segala kewajiban keuangan akademik telah lunas</td>
            <td class="cek">{{ $centang($py->syarat_keuangan_lunas ?? null) }}</td>
        </tr>
    </table>

    <p class="pernyataan">
        Dengan ini kami menyetujui mahasiswa tersebut di atas untuk mendaftarkan diri pada YUDISIUM.
        Formulir ini dicetak dari sistem setelah Dosen PA mengisi checklist; mohon ditandatangani basah
        oleh Pembimbing Akademik dan Kaprodi, lalu diunggah (scan) bersama Daftar Persyaratan Yudisium.
    </p>

    <table class="ttd">
        <tr>
            <td>
                <p class="meta">Mengetahui,</p>
                <p class="meta">Ketua Program Studi,</p>
                <div class="ruang-ttd"></div>
                <p class="nama">{{ $kaprodi['nama'] ?: '................................' }}</p>
                @if(!empty($kaprodi['nidn']))
                    <p class="meta">NIDN. {{ $kaprodi['nidn'] }}</p>
                @else
                    <p class="meta">NIDN. ........................</p>
                @endif
            </td>
            <td>
                <p class="meta">Sumbawa, ........................</p>
                <p class="meta">Pembimbing Akademik,</p>
                <div class="ruang-ttd"></div>
                <p class="nama">{{ $dosen_pa['nama'] ?: '................................' }}</p>
                @if(!empty($dosen_pa['nidn']))
                    <p class="meta">NIDN. {{ $dosen_pa['nidn'] }}</p>
                @else
                    <p class="meta">NIDN. ........................</p>
                @endif
            </td>
        </tr>
    </table>

    <p class="petunjuk">Dokumen ini bukan tanda tangan elektronik. Gunakan ruang kosong di atas untuk TTD basah, lalu unggah hasil scan ke sistem.</p>
</body>
</html>
