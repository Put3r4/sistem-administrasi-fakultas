@extends('pdf.layouts.surat-keluar')

@section('styles')
    <style>
        .blok-ttd .qr-box img {
            width: 36mm;
            height: 36mm;
        }
    </style>
@endsection

@section('konten')
    <!-- Judul & Nomor Surat Tugas Dosen -->
    <div class="judul-surat">
        <h1>SURAT TUGAS</h1>
        <div class="nomor-surat">Nomor : {{ $nomor_surat }}</div>
    </div>

    <!-- Paragraf Pembuka Sesuai Template Baku 2026-024 -->
    <p style="text-align: justify; margin-bottom: 12px;">
        Dekan {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} Universitas Teknologi Sumbawa, dengan ini menugaskan kepada :
    </p>

    <!-- Tabel Rincian Data Penugasan -->
    <table class="tabel-rincian" style="margin: 8px 0 16px 0;">
        <tr>
            <td class="label" style="width: 160px;">Nama</td>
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
            <td class="nilai">Dosen {{ $prodi_dosen ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Unit Kerja</td>
            <td class="titik-dua">:</td>
            <td class="nilai">Program Studi {{ $prodi_dosen ?? '-' }} {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} UTS</td>
        </tr>
        <tr>
            <td class="label">Agenda</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $agenda ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Penyelenggara</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $penyelenggara ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Penugasan Sebagai</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $penugasan_sebagai ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="label">Tempat</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $tempat ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Waktu</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $waktu ?? '-' }}</td>
        </tr>
    </table>

    <!-- Paragraf Penutup -->
    <p style="text-align: justify; margin-bottom: 12px;">
        Demikian surat tugas ini dibuat agar dapat dilaksanakan dengan penuh tanggung jawab.
    </p>
@endsection
