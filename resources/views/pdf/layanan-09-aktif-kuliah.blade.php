@extends('pdf.layouts.surat-keluar')

@section('konten')
    <!-- Judul & Nomor Surat Keluar -->
    <div class="judul-surat">
        <h1>SURAT KETERANGAN AKTIF KULIAH</h1>
        <div class="nomor-surat">Nomor: {{ $nomor_surat }}</div>
    </div>

    <!-- Teks Pembuka & Identitas Pejabat Penandatangan -->
    <p>Yang bertanda tangan dibawah ini:</p>

    <table class="tabel-rincian">
        <tr>
            <td class="label">Nama</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nama_pejabat }}</td>
        </tr>
        <tr>
            <td class="label">NIDN</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nidn_pejabat }}</td>
        </tr>
        <tr>
            <td class="label">Jabatan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $jabatan_pejabat ?? 'Dekan Fakultas Rekayasa Sistem' }}</td>
        </tr>
    </table>

    <!-- Teks Penghubung & Identitas Mahasiswa Pemohon -->
    <p>Dengan ini menerangkan bahwa :</p>

    <table class="tabel-rincian">
        <tr>
            <td class="label">Nama</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nama_mahasiswa }}</td>
        </tr>
        <tr>
            <td class="label">NIM</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nim }}</td>
        </tr>
        <tr>
            <td class="label">Prodi</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $prodi }}</td>
        </tr>
        <tr>
            <td class="label">Semester</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $semester }}</td>
        </tr>
        <tr>
            <td class="label">Angkatan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $angkatan }}</td>
        </tr>
    </table>

    <!-- Paragraf Pernyataan Substantif -->
    <p>
        Nama tersebut diatas benar mahasiswa/i {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} Universitas Teknologi Sumbawa yang terdaftar dan aktif sebagai mahasiswa/i pada Semester {{ $tahun_akademik }}.
    </p>

    <!-- Paragraf Penutup -->
    <p>
        Demikianlah surat keterangan ini diberikan untuk dapat digunakan sebagaimana mestinya.
    </p>
@endsection
