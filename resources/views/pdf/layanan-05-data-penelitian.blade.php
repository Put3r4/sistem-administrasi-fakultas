@extends('pdf.layouts.surat-keluar')

@section('styles')
    <style>
        body {
            font-size: 10.5pt;
            line-height: 1.25;
        }
        .kop-surat {
            margin-bottom: 4px;
        }
        p {
            margin: 0 0 6px 0;
        }
        table.tabel-rincian {
            margin: 4px 0 6px 0;
            font-size: 10.5pt;
        }
        table.tabel-rincian td {
            padding: 1px 0;
        }
        table.tabel-rincian td.label {
            width: 155px;
        }
        .blok-ttd-container {
            margin-top: 8px;
        }
        .blok-ttd .qr-box img {
            width: 32mm;
            height: 32mm;
        }
    </style>
@endsection

@section('konten')
    @php
        $isProdi = $is_atas_nama_prodi ?? false;
        $isDosen = $is_dosen_pribadi ?? false;
    @endphp

    <!-- Header Surat Keluar -->
    <table style="width: 100%; margin-bottom: 6px; font-size: 10.5pt;">
        <tr>
            <td style="width: 80px; vertical-align: top;">Nomor</td>
            <td style="width: 15px; text-align: center; vertical-align: top;">:</td>
            <td style="vertical-align: top;">{{ $nomor_surat }}</td>
            <td style="text-align: right; vertical-align: top;">Sumbawa, {{ $tanggal_terbit }}</td>
        </tr>
        <tr>
            <td style="vertical-align: top;">Lampiran</td>
            <td style="text-align: center; vertical-align: top;">:</td>
            <td colspan="2" style="vertical-align: top;">-</td>
        </tr>
        <tr>
            <td style="vertical-align: top;">Perihal</td>
            <td style="text-align: center; vertical-align: top;">:</td>
            <td colspan="2" style="vertical-align: top; font-weight: bold;">Permohonan Data Penelitian</td>
        </tr>
    </table>

    <!-- Tujuan Surat -->
    <div style="margin-bottom: 6px; font-size: 10.5pt; line-height: 1.25;">
        Yth.<br>
        @php $tampilPejabat = (($pencantuman_penerima ?? null) === 'nama_pejabat') || (empty($pencantuman_penerima) && ((!empty($penerima_jabatan) && $penerima_jabatan !== '-') || (!empty($jabatan_tujuan) && $jabatan_tujuan !== '-'))); $tj = $penerima_jabatan ?? (!empty($jabatan_tujuan) && $jabatan_tujuan !== '-' ? $jabatan_tujuan : null); $tn = $penerima_nama ?? (!empty($pejabat_tujuan_nama) ? $pejabat_tujuan_nama : null); @endphp
        @if($tampilPejabat && !empty($tj))<strong>{{ $tj }}</strong><br>@endif
        @if($tampilPejabat && !empty($tn))<strong>{{ $tn }}</strong><br>@endif
        <strong>{{ $instansi_tujuan ?? ($nama_instansi ?? 'Instansi Tujuan') }}</strong><br>
        di Tempat
    </div>

    <!-- Paragraf Pembuka -->
    <p style="margin-bottom: 6px; text-align: justify;">
        @if($isProdi)
            Sehubungan dengan pelaksanaan kegiatan penelitian Program Studi {{ $nama_program_studi ?? $prodi ?? '-' }} {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} Universitas Teknologi Sumbawa, dengan ini kami mengajukan permohonan data penelitian dengan rincian berikut:
        @elseif($isDosen)
            Sehubungan dengan pelaksanaan kegiatan penelitian Dosen Program Studi {{ $prodi ?? '-' }} {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} Universitas Teknologi Sumbawa, dengan ini kami mengajukan permohonan data penelitian dengan rincian berikut:
        @else
            Sehubungan dengan pelaksanaan kegiatan penelitian bagi mahasiswa Program Studi {{ $prodi ?? '-' }} {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} Universitas Teknologi Sumbawa, dengan ini kami mengajukan permohonan data penelitian dengan rincian berikut:
        @endif
    </p>

    <!-- Tabel Biodata & Rincian Permohonan Data -->
    <table class="tabel-rincian">
        @if($isProdi)
            <tr>
                <td class="label">Program Studi</td>
                <td class="titik-dua">:</td>
                <td class="nilai"><strong>Program Studi {{ $nama_program_studi ?? $prodi ?? '-' }}</strong></td>
            </tr>
            <tr>
                <td class="label">Diajukan oleh</td>
                <td class="titik-dua">:</td>
                <td class="nilai"><strong>{{ $nama_pengaju_prodi ?? $nama_mahasiswa ?? '-' }}</strong> — {{ $jabatan_pengaju_prodi ?? 'Ketua Program Studi' }} (NIDN: {{ $nidn_pengaju_prodi ?? '-' }})</td>
            </tr>
        @elseif($isDosen)
            <tr>
                <td class="label">Nama Dosen</td>
                <td class="titik-dua">:</td>
                <td class="nilai"><strong>{{ $nama_dosen ?? $nama_mahasiswa ?? '-' }}</strong></td>
            </tr>
            <tr>
                <td class="label">NIDN</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $nidn_dosen ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Program Studi</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $prodi_dosen ?? $prodi ?? '-' }}</td>
            </tr>
        @else
            <tr>
                <td class="label">Nama</td>
                <td class="titik-dua">:</td>
                <td class="nilai"><strong>{{ $nama_mahasiswa ?? '-' }}</strong></td>
            </tr>
            <tr>
                <td class="label">NIM</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $nim ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Program Studi</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $prodi ?? '-' }}</td>
            </tr>
        @endif
        <tr>
            <td class="label">Judul Penelitian</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>&ldquo;{{ $judul_penelitian ?? '-' }}&rdquo;</strong></td>
        </tr>
        <tr>
            <td class="label">Instansi Tujuan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $instansi_tujuan ?? ($nama_instansi ?? '-') }}</td>
        </tr>
        <tr>
            <td class="label">Alamat Instansi</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $alamat_instansi ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Rincian Data</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $rincian_data ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Nomor Kontak</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $kontak_cetak ?? '-' }}</td>
        </tr>
    </table>

    <!-- Paragraf Permohonan & Penutup -->
    <p style="margin-bottom: 6px; text-align: justify;">
        Dengan ini kami mohon kesediaan Bapak/Ibu memberikan izin pengambilan data penelitian sebagaimana rincian di atas. Demikian surat ini kami sampaikan, atas perhatian dan kerja samanya kami ucapkan terima kasih.
    </p>
@endsection
