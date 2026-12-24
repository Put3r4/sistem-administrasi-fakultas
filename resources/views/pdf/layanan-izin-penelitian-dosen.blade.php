@extends('pdf.layouts.surat-keluar')

@section('styles')
    <style>
        .blok-ttd .qr-box img {
            width: 29mm;
            height: 29mm;
        }
    </style>
@endsection

@section('konten')
    <!-- Header Surat Permohonan Izin Penelitian Dosen -->
    <table style="width: 100%; margin-bottom: 10px; font-size: 11pt;">
        <tr>
            <td style="width: 75px; vertical-align: top;">Nomor</td>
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
            <td colspan="2" style="vertical-align: top; font-weight: bold;">Permohonan Izin Penelitian</td>
        </tr>
    </table>

    <!-- Tujuan Surat -->
    <div style="margin-bottom: 12px; font-size: 11pt; line-height: 1.3;">
        Yth.<br>
        @php $tampilPejabat = (($pencantuman_penerima ?? null) === 'nama_pejabat') || (empty($pencantuman_penerima) && ((!empty($penerima_jabatan) && $penerima_jabatan !== '-') || (!empty($jabatan_tujuan) && $jabatan_tujuan !== '-'))); $tj = $penerima_jabatan ?? (!empty($jabatan_tujuan) && $jabatan_tujuan !== '-' ? $jabatan_tujuan : null); $tn = $penerima_nama ?? (!empty($pejabat_tujuan_nama) ? $pejabat_tujuan_nama : null); @endphp
        @if($tampilPejabat && !empty($tj))<strong>{{ $tj }}</strong><br>@endif
        @if($tampilPejabat && !empty($tn))<strong>{{ $tn }}</strong><br>@endif
        <strong>{{ $nama_instansi ?? '-' }}</strong><br>
        di -<br>
        &nbsp;&nbsp;&nbsp;&nbsp;Tempat
    </div>

    <!-- Paragraf Pembuka -->
    <p style="margin-bottom: 6px;">Dengan hormat,</p>
    <p style="margin-bottom: 8px; text-align: justify;">
        Dalam rangka mendukung pelaksanaan kegiatan penelitian dosen di lingkungan {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} Universitas Teknologi Sumbawa, dengan ini kami memohon kesediaan Bapak/Ibu untuk memberikan izin kepada:
    </p>

    <!-- Tabel Identitas Dosen Peneliti -->
    <table class="tabel-rincian" style="margin: 4px 0 8px 0;">
        <tr>
            <td class="label" style="width: 150px;">Nama</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $nama_dosen ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="label">NIDN</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nidn_dosen ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Jabatan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">Dosen Program Studi {{ $prodi_dosen ?? '-' }}</td>
        </tr>
    </table>

    <p style="margin-bottom: 6px; text-align: justify;">
        Untuk melaksanakan kegiatan penelitian di {{ $nama_instansi ?? '-' }}. Adapun rincian penelitian yang akan dilaksanakan adalah sebagai berikut:
    </p>

    <!-- Tabel Rincian Penelitian -->
    <table class="tabel-rincian" style="margin: 4px 0 8px 0;">
        <tr>
            <td class="label" style="width: 150px;">Judul Penelitian</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>“{{ $judul_penelitian ?? '-' }}”</strong></td>
        </tr>
        <tr>
            <td class="label">Waktu Pelaksanaan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $periode_penelitian ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Kegiatan Penelitian</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $kegiatan_penelitian ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Nomor Kontak</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $kontak_cetak ?? '-' }}</td>
        </tr>
    </table>

    <!-- Paragraf Jaminan & Penutup -->
    <p style="margin-bottom: 6px; text-align: justify;">
        Sehubungan dengan hal tersebut, kami sangat mengharapkan kiranya Bapak/Ibu berkenan memberikan izin serta memfasilitasi pelaksanaan penelitian sesuai ketentuan dan tata tertib yang berlaku. Kami menjamin seluruh kegiatan akan dilaksanakan dengan penuh tanggung jawab dan mematuhi prosedur keselamatan kerja yang ditetapkan.
    </p>
    <p style="margin-bottom: 10px; text-align: justify;">
        Demikian surat permohonan ini kami sampaikan. Atas perhatian, bantuan, dan kerja sama yang baik kami ucapkan terima kasih.
    </p>
@endsection
