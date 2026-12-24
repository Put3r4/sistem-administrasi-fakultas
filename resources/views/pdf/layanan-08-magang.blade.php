@extends('pdf.layouts.surat-keluar')

@section('styles')
    <style>
        table.tabel-lampiran {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            font-size: 10.5pt;
        }
        table.tabel-lampiran th, table.tabel-lampiran td {
            border: 1px solid #333333;
            padding: 5px 8px;
            vertical-align: middle;
        }
        table.tabel-lampiran th {
            background-color: #EFEFEF;
            font-weight: bold;
            text-align: center;
        }
        .page-break {
            page-break-before: always;
        }
        .blok-ttd {
            width: 91mm;
        }
        .blok-ttd .qr-box img {
            width: 35mm;
            height: 35mm;
        }
    </style>
@endsection

@section('konten')
    @php
        $isKelompok = ($jenis_pengajuan ?? 'Personal') === 'Kelompok';
    @endphp

    <!-- Header Surat Keluar -->
    <table style="width: 100%; margin-bottom: 12px; font-size: 11pt;">
        <tr>
            <td style="width: 80px; vertical-align: top;">Nomor</td>
            <td style="width: 15px; text-align: center; vertical-align: top;">:</td>
            <td style="vertical-align: top;">{{ $nomor_surat }}</td>
            <td style="text-align: right; vertical-align: top;">Sumbawa, {{ $tanggal_terbit }}</td>
        </tr>
        <tr>
            <td style="vertical-align: top;">Lampiran</td>
            <td style="text-align: center; vertical-align: top;">:</td>
            <td colspan="2" style="vertical-align: top;">{{ $isKelompok ? '1 Lembar' : '-' }}</td>
        </tr>
        <tr>
            <td style="vertical-align: top;">Hal</td>
            <td style="text-align: center; vertical-align: top;">:</td>
            <td colspan="2" style="vertical-align: top; font-weight: bold;">Permohonan Magang</td>
        </tr>
    </table>

    <!-- Tujuan Surat -->
    <div style="margin-bottom: 14px; font-size: 11pt; line-height: 1.35;">
        Yth.<br>
        @php $tampilPejabat = (($pencantuman_penerima ?? null) === 'nama_pejabat') || (empty($pencantuman_penerima) && ((!empty($penerima_jabatan) && $penerima_jabatan !== '-') || (!empty($jabatan_tujuan) && $jabatan_tujuan !== '-'))); $tj = $penerima_jabatan ?? (!empty($jabatan_tujuan) && $jabatan_tujuan !== '-' ? $jabatan_tujuan : null); $tn = $penerima_nama ?? (!empty($pejabat_tujuan_nama) ? $pejabat_tujuan_nama : null); @endphp
        @if($tampilPejabat && !empty($tj))<strong>{{ $tj }}</strong><br>@endif
        @if($tampilPejabat && !empty($tn))<strong>{{ $tn }}</strong><br>@endif
        <strong>{{ $nama_instansi ?? 'Instansi Tujuan' }}</strong><br>
        di -<br>
        &nbsp;&nbsp;&nbsp;&nbsp;Tempat
    </div>

    <!-- Paragraf Pembuka -->
    <p style="margin-bottom: 8px;">Dengan hormat,</p>
    <p style="margin-bottom: 10px; text-align: justify;">
        Universitas Teknologi Sumbawa (UTS) merupakan perguruan tinggi yang bertujuan untuk menghasilkan lulusan yang berdaya saing, berkarakter, dan berjiwa technopreneur. Sehubungan dengan hal tersebut, {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} mewajibkan setiap mahasiswa untuk melaksanakan kegiatan Magang / Praktik Kerja Lapangan (PKL) sebagai bagian dari kurikulum akademik guna memperluas wawasan dan pengalaman di dunia industri.
    </p>

    <p style="margin-bottom: 8px; text-align: justify;">
        Berdasarkan hal di atas, maka kami mohon kesediaan Bapak/Ibu untuk dapat menerima mahasiswa/i kami berikut :
    </p>

    @if(!$isKelompok)
        <!-- Rincian Mahasiswa Personal -->
        <table class="tabel-rincian" style="margin: 6px 0 10px 0;">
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
            <tr>
                <td class="label">Periode Magang</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $periode_magang ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Narahubung</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $nama_mahasiswa ?? '-' }} ({{ $kontak_cetak ?? '-' }})</td>
            </tr>
        </table>
    @else
        <!-- Rincian Mahasiswa Kelompok (Rujukan Terlampir) -->
        <table class="tabel-rincian" style="margin: 6px 0 10px 0;">
            <tr>
                <td class="label" style="width: 170px;">Nama</td>
                <td class="titik-dua">:</td>
                <td class="nilai"><em>Terlampir</em></td>
            </tr>
            <tr>
                <td class="label">NIM</td>
                <td class="titik-dua">:</td>
                <td class="nilai"><em>Terlampir</em></td>
            </tr>
            <tr>
                <td class="label">Program Studi</td>
                <td class="titik-dua">:</td>
                <td class="nilai"><em>Terlampir</em></td>
            </tr>
            <tr>
                <td class="label">Periode Magang</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $periode_magang ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Narahubung</td>
                <td class="titik-dua">:</td>
                <td class="nilai"><strong>{{ $nama_mahasiswa ?? '-' }} (Ketua)</strong> - {{ $kontak_cetak ?? '-' }}</td>
            </tr>
        </table>
    @endif

    <!-- Paragraf Penutup -->
    <p style="margin-bottom: 12px; text-align: justify;">
        Demikian surat permohonan ini kami sampaikan, atas perhatian dan kerja sama yang baik dari Bapak/Ibu kami ucapkan terima kasih.
    </p>
@endsection

@section('lampiran')
    @php
        $isKelompok = ($jenis_pengajuan ?? 'Personal') === 'Kelompok';
    @endphp
    @if($isKelompok)
        <!-- ================= HALAMAN 2: LEMBAR LAMPIRAN ANGGOTA KELOMPOK ================= -->
        <div class="page-break"></div>

        <div style="margin-top: 10px; margin-bottom: 12px;">
            <table style="width: 100%; font-size: 11pt;">
                <tr>
                    <td style="width: 105px; font-weight: bold;">Lampiran</td>
                    <td style="width: 15px; text-align: center;">:</td>
                    <td>Daftar Anggota Kelompok Magang</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Nomor Surat</td>
                    <td style="text-align: center;">:</td>
                    <td>{{ $nomor_surat }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Instansi Tujuan</td>
                    <td style="text-align: center;">:</td>
                    <td>{{ $nama_instansi ?? '-' }}</td>
                </tr>
            </table>
        </div>

        <table class="tabel-lampiran">
            <thead>
                <tr>
                    <th style="width: 35px;">No.</th>
                    <th>Nama Mahasiswa</th>
                    <th style="width: 110px;">NIM</th>
                    <th style="width: 140px;">Program Studi</th>
                    <th style="width: 80px;">Peran</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $listAnggota = $anggota_kelompok ?? [];
                    if (empty($listAnggota)) {
                        $listAnggota = [
                            ['nama' => $nama_mahasiswa ?? '-', 'nim' => $nim ?? '-', 'prodi' => $prodi ?? '-', 'is_ketua' => true]
                        ];
                    }
                @endphp
                @foreach($listAnggota as $idx => $mhs)
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}.</td>
                        <td><strong>{{ $mhs['nama'] ?? '-' }}</strong></td>
                        <td style="text-align: center; font-family: monospace;">{{ $mhs['nim'] ?? '-' }}</td>
                        <td>{{ $mhs['prodi'] ?? ($prodi ?? '-') }}</td>
                        <td style="text-align: center;">
                            @if(!empty($mhs['is_ketua']) || $idx === 0)
                                <span style="font-weight: bold;">Ketua</span>
                            @else
                                Anggota
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div style="margin-top: 14px; font-size: 10.5pt;">
            <p>Periode Pelaksanaan Magang : <strong>{{ $periode_magang ?? '-' }}</strong></p>
        </div>
    @endif
@endsection

@section('blok-ttd')
@php
    $waktuTtd = \Carbon\Carbon::parse($diterbitkan_pada ?? now())->setTimezone('Asia/Makassar');
    $tanggalTtd = $waktuTtd->translatedFormat('d F Y');
    $tanggalWaktuWita = $waktuTtd->translatedFormat('d F Y, H.i').' WITA';
@endphp
    <div class="blok-ttd-container">
        <div class="blok-ttd">
            <div class="titimangsa">Sumbawa, {{ $tanggalTtd }}</div>
            <div class="jabatan">Dekan {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }}</div>
            
            <div class="qr-box">
                @if(!empty($qr_base64))
                    <img src="{{ $qr_base64 }}" alt="QR Code Verifikasi Dokumen Resmi">
                @else
                    <div style="width: 35mm; height: 35mm; border: 1px dashed #999; text-align: center; font-size: 8pt; line-height: 35mm; color: #777;">
                        [ QR CODE ]
                    </div>
                @endif
            </div>

            <div class="nama-pejabat">{{ $nama_pejabat ?? 'Muhamad Hidayat, Ph.D' }}</div>
            <div class="nidn-pejabat">NIDN. {{ $nidn_pejabat ?? '0803097102' }}</div>
            <div class="qr-keterangan">
                @if(!empty($keterangan_an))
                    Dokumen ini sah &amp; ditandatangani secara elektronik {{ $keterangan_an }}. Waktu penandatanganan: {{ $tanggalWaktuWita }}.
                @else
                    Dokumen ini sah &amp; ditandatangani secara elektronik oleh Dekan {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }}. Waktu penandatanganan: {{ $tanggalWaktuWita }}.
                @endif
            </div>
        </div>
        <div class="clear"></div>
    </div>
@endsection
