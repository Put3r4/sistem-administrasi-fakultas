@extends('pdf.layouts.surat-keluar')

@section('styles')
    <style>
        .blok-ttd .qr-box img {
            width: 33.2mm;
            height: 33.2mm;
        }
    </style>
@endsection

@section('konten')
    <!-- Judul & Nomor Surat Izin Kegiatan -->
    <div class="judul-surat">
        <h1>SURAT PEMBERIAN IZIN KEGIATAN</h1>
        <div class="nomor-surat">Nomor : {{ $nomor_surat }}</div>
    </div>

    <!-- Paragraf Pembuka -->
    <p style="text-align: justify; margin-bottom: 12px;">
        Dekan {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} Universitas Teknologi Sumbawa, dengan ini memberikan rekomendasi dan izin penyelenggaraan kegiatan kepada :
    </p>

    <!-- Tabel Data Penyelenggara -->
    <table class="tabel-rincian" style="margin: 6px 0 12px 0;">
        <tr>
            <td class="label" style="width: 175px;">Penyelenggara / Ormawa</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $nama_penyelenggara ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="label">Nomor Surat Pengajuan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nomor_surat_ormawa ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Nama Penanggung Jawab</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $nama_pj ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="label">{{ $label_identitas_pj ?? 'NIM' }}</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nomor_identitas_pj ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Program Studi</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $prodi_pj ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Nomor Kontak</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $kontak_pj ?? '-' }}</td>
        </tr>
    </table>

    <p style="text-align: justify; margin-bottom: 8px;">
        Untuk melaksanakan kegiatan dengan rincian operasional sebagai berikut :
    </p>

    <!-- Tabel Rincian Kegiatan -->
    <table class="tabel-rincian" style="margin: 6px 0 12px 0;">
        <tr>
            <td class="label" style="width: 175px;">Agenda / Nama Kegiatan</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $agenda_kegiatan ?? '-' }}</strong></td>
        </tr>
        @if(! empty($mode_izin_saja))
            <tr>
                <td class="label">Tempat</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $tempat_kegiatan ?? '-' }}</td>
            </tr>
        @else
            <tr>
                <td class="label">Lokasi / Gedung</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $nama_gedung ?? '-' }} ({{ $ruangan_digunakan ?? '-' }})</td>
            </tr>
        @endif
        <tr>
            <td class="label">Hari / Tanggal</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $rentang_tanggal ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Waktu</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $waktu ?? '-' }}</td>
        </tr>
    </table>

    <!-- Klausul Ketertiban -->
    <p style="text-align: justify; margin-bottom: 8px;">
        Dengan ketentuan bahwa pihak penyelenggara dan seluruh peserta kegiatan wajib menjaga ketertiban, kebersihan, keamanan fasilitas sarana prasarana, serta mematuhi seluruh norma dan ketentuan perundang-undangan dan tata tertib kehidupan kampus yang berlaku di lingkungan Universitas Teknologi Sumbawa.
    </p>

    <!-- Paragraf Penutup -->
    <p style="text-align: justify; margin-bottom: 12px;">
        Demikian Surat Pemberian Izin Kegiatan ini diterbitkan untuk dipergunakan sebagaimana mestinya dan penuh rasa tanggung jawab.
    </p>
@endsection
