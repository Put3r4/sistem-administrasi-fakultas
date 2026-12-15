@extends('pdf.layouts.surat-keluar')

@section('styles')
    <style>
        table.tabel-rincian td.label {
            width: 142px;
        }
        .blok-ttd .qr-box img {
            width: 27mm;
            height: 27mm;
        }
    </style>
@endsection

@section('konten')
    <!-- Judul & Nomor Surat Keluar -->
    <div class="judul-surat">
        <h1>SURAT KETERANGAN HASIL UJI KEMIRIPAN (TURNITIN)</h1>
        <div class="nomor-surat">Nomor: {{ $nomor_surat }}</div>
    </div>

    <!-- Teks Pembuka -->
    <p>
        Dekan Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa, dengan ini menerangkan bahwa telah dilakukan pemeriksaan uji tingkat kemiripan (plagiarisme) naskah karya ilmiah Tugas Akhir/Skripsi mahasiswa di bawah ini:
    </p>

    <!-- Identitas Mahasiswa Pemohon -->
    <table class="tabel-rincian">
        <tr>
            <td class="label">Nama Mahasiswa</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nama_mahasiswa }}</td>
        </tr>
        <tr>
            <td class="label">NIM</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nim }}</td>
        </tr>
        <tr>
            <td class="label">Program Studi</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $prodi }}</td>
        </tr>
        <tr>
            <td class="label">Semester / Angkatan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $semester }} / {{ $angkatan }}</td>
        </tr>
        <tr>
            <td class="label">Judul Skripsi</td>
            <td class="titik-dua">:</td>
            <td class="nilai" style="font-weight: bold; font-style: italic;">"{{ $judul_skripsi ?? ($data_form['judul_skripsi'] ?? '-') }}"</td>
        </tr>
        <tr>
            <td class="label">Dosen Pembimbing I</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $pembimbing_1_nama ?? '-' }}</td>
        </tr>
        @if(!empty($pembimbing_2_nama) && $pembimbing_2_nama !== '-')
        <tr>
            <td class="label">Dosen Pembimbing II</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $pembimbing_2_nama }}</td>
        </tr>
        @endif
    </table>

    <!-- Hasil Pemeriksaan Turnitin -->
    <p>Berdasarkan hasil uji indeks kesamaan naskah menggunakan sistem Turnitin FRS, diperoleh rincian sebagai berikut:</p>

    <table style="width: 100%; border-collapse: collapse; margin: 10px 0 16px 0; font-size: 10.5pt;">
        <thead>
            <tr style="background-color: #f2f2f2;">
                <th style="border: 1px solid #999; padding: 6px; text-align: center; width: 28%;">Tanggal Uji</th>
                <th style="border: 1px solid #999; padding: 6px; text-align: center; width: 22%;">Indeks Kesamaan</th>
                <th style="border: 1px solid #999; padding: 6px; text-align: center; width: 26%;">Kategori</th>
                <th style="border: 1px solid #999; padding: 6px; text-align: center; width: 24%;">Hasil Akhir</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="border: 1px solid #999; padding: 8px; text-align: center;">
                    {{ $hasil_turnitin['tanggal_pemeriksaan'] ?? now()->format('d/m/Y') }}
                </td>
                <td style="border: 1px solid #999; padding: 8px; text-align: center; font-size: 12pt; font-weight: bold;">
                    {{ $hasil_turnitin['persentase_similaritas'] ?? 0 }}%
                </td>
                <td style="border: 1px solid #999; padding: 8px; text-align: center;">
                    {{ $hasil_turnitin['kategori'] ?? 'Tidak Terindikasi Plagiat' }}
                </td>
                <td style="border: 1px solid #999; padding: 8px; text-align: center; font-weight: bold; font-size: 11pt; color: {{ ($hasil_turnitin['status_kelolosan'] ?? 'LOLOS') === 'LOLOS' ? '#1E7E34' : '#BB080B' }};">
                    {{ $hasil_turnitin['status_kelolosan'] ?? ($hasil_turnitin['pernyataan'] ?? 'LOLOS') }}
                </td>
            </tr>
        </tbody>
    </table>

    <div style="background-color: #faf9f6; border-left: 3px solid #1B4D89; padding: 8px 12px; margin-bottom: 14px; font-size: 10pt;">
        <strong>Catatan / Rekomendasi Fakultas:</strong><br>
        {{ $hasil_turnitin['keterangan_anjuran'] ?? 'Naskah memenuhi syarat kelayakan uji plagiarisme.' }}
        @if(!empty($hasil_turnitin['catatan']))
            <br><em>Catatan Tambahan: {{ $hasil_turnitin['catatan'] }}</em>
        @endif
    </div>

    <!-- Paragraf Penutup -->
    <p>
        Demikian Surat Keterangan ini diterbitkan untuk dipergunakan sebagai syarat kelengkapan administrasi pendaftaran Sidang Tugas Akhir / Yudisium di lingkungan Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa.
    </p>
@endsection
