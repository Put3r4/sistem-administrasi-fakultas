@extends('pdf.layouts.surat-keluar')

@section('konten')
    <!-- Header Surat Permohonan Keluar -->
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
            <td colspan="2" style="vertical-align: top; font-weight: bold;">Permohonan Peminjaman Gedung</td>
        </tr>
    </table>

    <!-- Tujuan Surat -->
    <div style="margin-bottom: 14px; font-size: 11pt; line-height: 1.35;">
        Kepada Yth.<br>
        <strong>{{ $pejabat_tujuan_jabatan ?? 'Pengelola Gedung' }}</strong><br>
        <strong>{{ $pejabat_tujuan_nama ?? 'Pimpinan Instansi Pengelola' }}</strong><br>
        di -<br>
        &nbsp;&nbsp;&nbsp;&nbsp;{{ $instansi_tujuan_alamat ?? 'Tempat' }}
    </div>

    <!-- Paragraf Pembuka -->
    <p style="margin-bottom: 8px;">Dengan hormat,</p>
    <p style="margin-bottom: 10px; text-align: justify;">
        Sehubungan dengan akan dilaksanakannya agenda kegiatan “<strong>{{ $agenda_kegiatan ?? '-' }}</strong>” yang diselenggarakan oleh <strong>{{ $nama_penyelenggara ?? '-' }}</strong>, bersama surat ini kami bermaksud mengajukan permohonan izin peminjaman sarana prasarana gedung dengan rincian sebagai berikut :
    </p>

    <!-- Tabel Rincian Peminjaman Gedung -->
    <table class="tabel-rincian" style="margin: 6px 0 12px 0;">
        <tr>
            <td class="label" style="width: 165px;">Nama Gedung</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $nama_gedung ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="label">Ruangan yang Digunakan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $ruangan_digunakan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Hari / Tanggal Penggunaan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $rentang_tanggal ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Waktu Penggunaan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $waktu ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Agenda Kegiatan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $agenda_kegiatan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Penanggung Jawab</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nama_pj ?? '-' }} ({{ $kontak_pj ?? '-' }})</td>
        </tr>
    </table>

    <!-- Paragraf Permohonan -->
    <p style="margin-bottom: 8px; text-align: justify;">
        Besar harapan kami agar Bapak/Ibu berkenan mengabulkan permohonan peminjaman sarana prasarana gedung tersebut demi kelancaran pelaksanaan kegiatan yang dimaksud. Pihak penyelenggara berkomitmen untuk menjaga ketertiban, kebersihan, dan keselamatan sarana gedung selama kegiatan berlangsung.
    </p>

    <!-- Paragraf Penutup -->
    <p style="margin-bottom: 12px; text-align: justify;">
        Demikian permohonan ini kami sampaikan. Atas perhatian, perkenan, dan kerja sama yang baik kami ucapkan terima kasih.
    </p>
@endsection
