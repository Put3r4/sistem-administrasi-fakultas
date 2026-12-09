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
            width: 150px;
        }
        .blok-ttd-container {
            margin-top: 8px;
        }
        .blok-ttd .qr-box img {
            width: 28mm;
            height: 28mm;
        }
    </style>
@endsection

@section('konten')
    @php
        $isProdi = $is_atas_nama_prodi ?? false;
        $isDosen = $is_dosen_pribadi ?? false;
        $alamatKunjungan = filled($alamat_perusahaan ?? null)
            ? trim((string) $alamat_perusahaan)
            : (filled($alamat_instansi ?? null) ? trim((string) $alamat_instansi) : '-');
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
            <td colspan="2" style="vertical-align: top; font-weight: bold;">Izin Kunjungan Industri / Lapangan</td>
        </tr>
    </table>

    <!-- Tujuan Surat -->
    <div style="margin-bottom: 6px; font-size: 10.5pt; line-height: 1.25;">
        Yth.<br>
        @php $tampilPejabat = (($pencantuman_penerima ?? null) === 'nama_pejabat') || (empty($pencantuman_penerima) && ((!empty($penerima_jabatan) && $penerima_jabatan !== '-') || (!empty($jabatan_tujuan) && $jabatan_tujuan !== '-'))); $tj = $penerima_jabatan ?? (!empty($jabatan_tujuan) && $jabatan_tujuan !== '-' ? $jabatan_tujuan : null); $tn = $penerima_nama ?? (!empty($pejabat_tujuan_nama) ? $pejabat_tujuan_nama : null); @endphp
        @if($tampilPejabat && !empty($tj))<strong>{{ $tj }}</strong><br>@endif
        @if($tampilPejabat && !empty($tn))<strong>{{ $tn }}</strong><br>@endif
        <strong>{{ $tempat_kunjungan ?? ($nama_instansi ?? 'Perusahaan / Mitra') }}</strong><br>
        di Tempat
    </div>

    <!-- Paragraf Pembuka -->
    <p style="margin-bottom: 6px; text-align: justify;">
        @if($isProdi)
            Dengan hormat, dalam rangka menambah wawasan praktis Mahasiswa Program Studi {{ $nama_program_studi ?? $prodi ?? '-' }} Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa, kami Program Studi {{ $nama_program_studi ?? $prodi ?? '-' }} mengajukan permohonan izin pelaksanaan kunjungan industri dengan rincian berikut:
        @elseif($isDosen)
            Dengan hormat, dalam rangka menambah wawasan praktis mahasiswa Program Studi {{ $prodi ?? '-' }} Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa, kami memohon izin pelaksanaan kunjungan industri dengan rincian berikut:
        @else
            Dengan hormat, dalam rangka menambah wawasan praktis mahasiswa Program Studi {{ $prodi ?? '-' }} Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa, kami memohon izin pelaksanaan kunjungan industri dengan rincian berikut:
        @endif
    </p>

    <!-- Tabel Rincian Kunjungan Industri -->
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
            <td class="label">Tempat</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $tempat_kunjungan ?? ($nama_instansi ?? '-') }}</strong></td>
        </tr>
        <tr>
            <td class="label">Alamat Instansi</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $alamatKunjungan }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Pelaksanaan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $tanggal_kunjungan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Keperluan / Tujuan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $tujuan_kunjungan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Nomor Kontak</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $kontak_cetak ?? '-' }}</td>
        </tr>
    </table>

    <!-- Paragraf Permohonan & Penutup -->
    <p style="margin-bottom: 6px; text-align: justify;">
        Besar harapan kami Bapak/Ibu berkenan mengizinkan pelaksanaan kegiatan dimaksud. Demikian surat ini kami sampaikan, atas perhatian dan kerja samanya kami ucapkan terima kasih.
    </p>
@endsection
