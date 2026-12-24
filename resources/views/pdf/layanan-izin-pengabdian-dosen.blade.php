@extends('pdf.layouts.surat-keluar')

@section('styles')
    <style>
        table.tabel-rincian td {
            padding: 1.5px 0;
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
    <!-- Header Surat Pengantar Izin Pengabdian (PkM) Dosen -->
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
            <td colspan="2" style="vertical-align: top; font-weight: bold;">Surat Pengantar Pengabdian Kepada Masyarakat (PkM)</td>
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
        Sehubungan dengan pelaksanaan kegiatan Tri Dharma Perguruan Tinggi di bidang Pengabdian Kepada Masyarakat (PkM) bagi Dosen {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} (FRS) Universitas Teknologi Sumbawa (UTS), dengan ini kami memohon perkenan Bapak/Ibu untuk memberikan izin dan dukungan kerja sama pelaksanaan kegiatan pengabdian kepada dosen kami:
    </p>

    <!-- Tabel Rincian Kegiatan Pengabdian Dosen -->
    <table class="tabel-rincian" style="margin: 4px 0 10px 0;">
        <tr>
            <td class="label" style="width: 174px;">Nama Dosen</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $nama_dosen ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="label">NIDN</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nidn_dosen ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Unit Kerja</td>
            <td class="titik-dua">:</td>
            <td class="nilai">Dosen Program Studi {{ $prodi_dosen ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Tema / Judul PkM</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>“{{ $tema_pengabdian ?? '-' }}”</strong></td>
        </tr>
        <tr>
            <td class="label">Bentuk Kegiatan &amp; Sasaran</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $bentuk_kegiatan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Waktu Pelaksanaan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $periode_kegiatan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Lokasi / Mitra</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nama_instansi ?? '-' }} ({{ $alamat_instansi ?? '-' }})</td>
        </tr>
        @if(! empty($sumber_dana))
            <tr>
                <td class="label">Sumber Dana</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $sumber_dana }}</td>
            </tr>
        @endif
        <tr>
            <td class="label">Nomor Kontak</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $kontak_cetak ?? '-' }}</td>
        </tr>
    </table>

    <!-- Paragraf Permohonan & Penutup -->
    <p style="margin-bottom: 6px; text-align: justify;">
        Dengan ini kami mohon agar Bapak/Ibu berkenan memberikan izin pelaksanaan kegiatan pengabdian masyarakat tersebut sesuai jadwal yang telah direncanakan.
    </p>
    <p style="margin-bottom: 8px; text-align: justify;">
        Demikian surat pengantar pelaksanaan kegiatan PkM ini kami sampaikan, atas perhatian dan kerja sama yang baik kami ucapkan terima kasih.
    </p>
@endsection
