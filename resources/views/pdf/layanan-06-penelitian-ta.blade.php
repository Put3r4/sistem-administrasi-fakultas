@extends('pdf.layouts.surat-keluar')

@section('konten')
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
            <td colspan="2" style="vertical-align: top;">-</td>
        </tr>
        <tr>
            <td style="vertical-align: top;">Perihal</td>
            <td style="text-align: center; vertical-align: top;">:</td>
            <td colspan="2" style="vertical-align: top; font-weight: bold;">Surat Pengantar Penelitian</td>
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
        Sehubungan dengan dilaksanakannya Penelitian Tugas Akhir Skripsi bagi mahasiswa Program Studi {{ $prodi ?? '-' }} Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa dengan judul penelitian : “<strong>{{ $judul_penelitian ?? '-' }}</strong>”, dengan ini kami menerangkan bahwa :
    </p>

    <!-- Tabel Biodata Mahasiswa -->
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
            <td class="label">Periode Penelitian</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $periode_penelitian ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Lokasi Penelitian</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nama_instansi ?? '-' }} ({{ $alamat_instansi ?? '-' }})</td>
        </tr>
        <tr>
            <td class="label">Narahubung</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nama_mahasiswa ?? '-' }} ({{ $kontak_cetak ?? '-' }})</td>
        </tr>
    </table>

    <!-- Paragraf Permohonan Izin -->
    <p style="margin-bottom: 8px; text-align: justify;">
        Dengan ini kami mohon agar Bapak/Ibu berkenan untuk memberikan izin penelitian dan pengambilan data kepada mahasiswa kami tersebut di atas guna penyusunan tugas akhir.
    </p>

    <!-- Paragraf Penutup -->
    <p style="margin-bottom: 12px; text-align: justify;">
        Demikian surat pengantar penelitian ini kami sampaikan, atas perhatian dan kerja sama yang baik kami ucapkan terima kasih.
    </p>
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
            <div class="jabatan">Dekan Fakultas Rekayasa Sistem</div>
            
            <div class="qr-box">
                @if(!empty($qr_base64))
                    <img src="{{ $qr_base64 }}" alt="QR Code Verifikasi Dokumen Resmi">
                @else
                    <div style="width: 32mm; height: 32mm; border: 1px dashed #999; text-align: center; font-size: 8pt; line-height: 32mm; color: #777;">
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
                    Dokumen ini sah &amp; ditandatangani secara elektronik oleh Dekan Fakultas Rekayasa Sistem. Waktu penandatanganan: {{ $tanggalWaktuWita }}.
                @endif
            </div>
        </div>
        <div class="clear"></div>
    </div>
@endsection
