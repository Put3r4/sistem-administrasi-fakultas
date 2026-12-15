@php
    $waktuPa = $dosen_pa['waktu'] ? \Carbon\Carbon::parse($dosen_pa['waktu'])->setTimezone('Asia/Makassar') : null;
    $waktuKaprodi = $kaprodi['waktu'] ? \Carbon\Carbon::parse($kaprodi['waktu'])->setTimezone('Asia/Makassar') : null;
@endphp
@extends('pdf.layouts.surat-keluar')

@section('konten')
    <div style="text-align: center; line-height: 1.5; margin-bottom: 24px;">
        <h2 style="font-size: 14pt; margin: 0; text-transform: uppercase;">Surat Persetujuan Yudisium</h2>
        <p style="font-size: 9pt; margin: 4px 0 0;">(Tanpa Nomor Surat)</p>
    </div>

    <div style="font-size: 11pt; line-height: 1.6; text-align: justify;">
        <p>Yang bertanda tangan di bawah ini, Dosen Pembimbing Akademik dan Ketua Program Studi mahasiswa berikut:</p>

        <table style="width: 100%; margin: 12px 0; border-collapse: collapse;">
            <tr><td style="width: 200px; padding: 4px 0;">Nama</td><td>: {{ $pemohon['nama'] }}</td></tr>
            <tr><td style="padding: 4px 0;">NIM</td><td>: {{ $pemohon['nim'] }}</td></tr>
            <tr><td style="padding: 4px 0;">Program Studi</td><td>: {{ $pemohon['prodi'] }}</td></tr>
        </table>

        <p>Dengan ini menyatakan bahwa mahasiswa tersebut telah memenuhi persyaratan yudisium dan disetujui untuk didaftarkan pada yudisium program studi.</p>
    </div>

    <div style="width: 100%; margin-top: 40px;">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 50%; vertical-align: top; padding-right: 20px;">
                    <p style="margin: 0;">Dosen Pembimbing Akademik,</p>
                    <div style="height: 80px;"></div>
                    <p style="margin: 0; font-weight: bold;">{{ $dosen_pa['nama'] }}</p>
                    <p style="margin: 0;">{{ $dosen_pa['jabatan'] }}</p>
                    @if($dosen_pa['nidn'])<p style="margin: 0;">NIDN. {{ $dosen_pa['nidn'] }}</p>@endif
                    @if($waktuPa)<p style="margin: 0; font-size: 9pt;">{{ $waktuPa->translatedFormat('d F Y, H.i') }} WITA</p>@endif
                </td>
                <td style="width: 50%; vertical-align: top;">
                    <p style="margin: 0;">Ketua Program Studi,</p>
                    <div style="height: 80px;"></div>
                    <p style="margin: 0; font-weight: bold;">{{ $kaprodi['nama'] }}</p>
                    <p style="margin: 0;">{{ $kaprodi['jabatan'] }}</p>
                    @if($kaprodi['nidn'])<p style="margin: 0;">NIDN. {{ $kaprodi['nidn'] }}</p>@endif
                    @if($waktuKaprodi)<p style="margin: 0; font-size: 9pt;">{{ $waktuKaprodi->translatedFormat('d F Y, H.i') }} WITA</p>@endif
                </td>
            </tr>
        </table>
    </div>
@endsection
