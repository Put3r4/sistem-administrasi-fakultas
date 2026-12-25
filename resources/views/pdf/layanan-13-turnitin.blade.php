@extends('pdf.layouts.surat-keluar')

@section('styles')
    <style>
        @page {
            size: 210mm 297mm;
            margin: 11mm 20mm 13mm 20mm;
        }
        body {
            font-size: 9.5pt;
            line-height: 1.24;
        }
        .kop-surat {
            margin-bottom: 3px;
        }
        .judul-surat {
            margin-top: 2px;
            margin-bottom: 7px;
        }
        .judul-surat h1 {
            font-size: 11pt;
        }
        .judul-surat .nomor-surat {
            font-size: 9.5pt;
        }
        p {
            margin: 0 0 5px 0;
        }
        table.tabel-rincian {
            margin: 2px 0 6px 0;
            font-size: 9.5pt;
        }
        table.tabel-rincian td {
            padding: 1px 0;
        }
        table.tabel-rincian td.label {
            width: 132px;
        }
        table.tabel-hasil {
            width: 100%;
            border-collapse: collapse;
            margin: 4px 0 6px 0;
            font-size: 9.5pt;
        }
        table.tabel-hasil th,
        table.tabel-hasil td {
            border: 1px solid #999;
            padding: 4px 5px;
            text-align: center;
        }
        table.tabel-hasil thead tr {
            background-color: #f2f2f2;
        }
        table.tabel-skala {
            width: 100%;
            border-collapse: collapse;
            margin: 3px 0 4px 0;
            font-size: 8.5pt;
        }
        table.tabel-skala th,
        table.tabel-skala td {
            border: 1px solid #999;
            padding: 3px 5px;
            vertical-align: middle;
        }
        table.tabel-skala thead tr {
            background-color: #f2f2f2;
        }
        table.tabel-skala th {
            text-align: center;
            font-weight: bold;
        }
        table.tabel-skala td.tengah {
            text-align: center;
        }
        .blok-ttd-container {
            margin-top: 6px;
        }
        .blok-ttd {
            font-size: 9.5pt;
        }
        .blok-ttd .jabatan {
            margin-bottom: 3px;
        }
        .blok-ttd .qr-box {
            margin: 3px 0;
        }
        .blok-ttd .qr-box img {
            width: 22mm;
            height: 22mm;
        }
        .blok-ttd .nidn-pejabat {
            font-size: 9.5pt;
        }
        .blok-ttd .qr-keterangan {
            font-size: 7pt;
            margin-top: 2px;
        }
        .page-break {
            page-break-before: always;
        }
    </style>
@endsection

@section('konten')
    @php
        $persenBulat = \App\Models\Pengajuan::bulatkanPersentaseTurnitin($hasil_turnitin['persentase_similaritas'] ?? null) ?? 0;
        $ambangBatasBulat = \App\Models\Pengajuan::bulatkanPersentaseTurnitin($hasil_turnitin['ambang_batas'] ?? config('frs.turnitin.ambang_batas_lolos', 25)) ?? 25;
        $statusKelolosanPdf = $hasil_turnitin['status_kelolosan'] ?? ($hasil_turnitin['pernyataan'] ?? 'LOLOS');
    @endphp

    <!-- Judul & Nomor Surat Keluar -->
    <div class="judul-surat">
        <h1>SURAT KETERANGAN HASIL UJI KEMIRIPAN (TURNITIN)</h1>
        <div class="nomor-surat">Nomor: {{ $nomor_surat }}</div>
    </div>

    <!-- Teks Pembuka -->
    <p>
        Dekan {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} Universitas Teknologi Sumbawa, dengan ini menerangkan bahwa telah dilakukan pemeriksaan uji tingkat kemiripan (plagiarisme) naskah karya ilmiah Tugas Akhir/Skripsi mahasiswa di bawah ini:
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
            <td class="label">{{ (!empty($pembimbing_2_nama) && $pembimbing_2_nama !== '-') ? 'Dosen Pembimbing I' : 'Dosen Pembimbing Tugas Akhir' }}</td>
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

    <table class="tabel-hasil">
        <thead>
            <tr>
                <th style="width: 24%;">Tanggal Uji</th>
                <th style="width: 20%;">Indeks Kesamaan</th>
                <th style="width: 30%;">Kategori</th>
                <th style="width: 26%;">Hasil Akhir</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    {{ $hasil_turnitin['tanggal_pemeriksaan'] ?? now()->format('d/m/Y') }}
                </td>
                <td style="font-size: 11pt; font-weight: bold;">
                    {{ $persenBulat }}%
                </td>
                <td>
                    {{ $hasil_turnitin['kategori'] ?? 'Tidak Terindikasi Plagiat' }}
                </td>
                <td style="font-weight: bold; color: {{ $statusKelolosanPdf === 'LOLOS' ? '#1E7E34' : '#BB080B' }};">
                    {{ $statusKelolosanPdf }}
                </td>
            </tr>
        </tbody>
    </table>

    <div style="background-color: #faf9f6; border-left: 3px solid #1B4D89; padding: 4.5px 8px; margin-bottom: 6px; font-size: 8.8pt;">
        <strong>Catatan / Rekomendasi Fakultas:</strong>
        {{ $hasil_turnitin['keterangan_anjuran'] ?? 'Naskah memenuhi syarat kelayakan uji plagiarisme.' }}
        @if(!empty($hasil_turnitin['catatan']))
            <br><em>Catatan Tambahan: {{ $hasil_turnitin['catatan'] }}</em>
        @endif
    </div>

    <!-- Paragraf Penutup -->
    <p>
        Demikian Surat Keterangan ini diterbitkan untuk dipergunakan sebagai syarat kelengkapan administrasi pendaftaran Sidang Tugas Akhir / Yudisium di lingkungan {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} Universitas Teknologi Sumbawa.
    </p>
@endsection

@section('lampiran')
    @php
        $ambangBatasBulat = \App\Models\Pengajuan::bulatkanPersentaseTurnitin($hasil_turnitin['ambang_batas'] ?? config('frs.turnitin.ambang_batas_lolos', 25)) ?? 25;
    @endphp
    <div class="page-break"></div>
    <div style="margin-top: 8px; margin-bottom: 10px;">
        <h2 style="font-size: 11pt; font-weight: bold; text-align: center; text-transform: uppercase; margin: 0 0 8px 0;">
            Keterangan Klasifikasi Hasil Uji Turnitin
        </h2>
        <p style="font-size: 9pt; margin: 0 0 6px 0; text-align: left;">
            Hasil pemeriksaan Turnitin pada aplikasi diklasifikasikan berdasarkan skala persentase kemiripan berikut:
        </p>
        <table class="tabel-skala">
            <thead>
                <tr>
                    <th style="width: 5%;">No.</th>
                    <th style="width: 18%;">Indeks Kesamaan</th>
                    <th style="width: 24%;">Kategori</th>
                    <th style="width: 16%;">Hasil di Aplikasi</th>
                    <th style="width: 37%;">Keterangan / Tindak Lanjut</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="tengah">1</td>
                    <td class="tengah">0% - {{ $ambangBatasBulat }}%</td>
                    <td>Tidak Terindikasi Plagiat</td>
                    <td class="tengah" style="font-weight: bold;">LOLOS</td>
                    <td>Memenuhi syarat pendaftaran Sidang / Yudisium</td>
                </tr>
                @if($ambangBatasBulat < 49)
                <tr>
                    <td class="tengah">2</td>
                    <td class="tengah">{{ $ambangBatasBulat + 1 }}% - 49%</td>
                    <td>Revisi Minor</td>
                    <td class="tengah" style="font-weight: bold;">TIDAK LOLOS</td>
                    <td>Sitasi ulang, parafrase &amp; ajukan ulang di aplikasi</td>
                </tr>
                @endif
                @if($ambangBatasBulat < 74)
                <tr>
                    <td class="tengah">{{ $ambangBatasBulat < 49 ? 3 : 2 }}</td>
                    <td class="tengah">{{ max($ambangBatasBulat + 1, 50) }}% - 74%</td>
                    <td>Revisi Mayor</td>
                    <td class="tengah" style="font-weight: bold;">TIDAK LOLOS</td>
                    <td>Rekonstruksi naskah &amp; ajukan ulang di aplikasi</td>
                </tr>
                @endif
                @if($ambangBatasBulat < 100)
                <tr>
                    <td class="tengah">{{ $ambangBatasBulat < 49 ? 4 : ($ambangBatasBulat < 74 ? 3 : 2) }}</td>
                    <td class="tengah">{{ max($ambangBatasBulat + 1, 75) }}% - 100%</td>
                    <td>Revisi Total</td>
                    <td class="tengah" style="font-weight: bold;">TIDAK LOLOS</td>
                    <td>Penulisan ulang komprehensif &amp; ajukan ulang</td>
                </tr>
                @endif
            </tbody>
        </table>
        <p style="font-size: 8.5pt; margin: 6px 0 0 0; text-align: left;">
            Mahasiswa dinyatakan <strong>LOLOS</strong> apabila memperoleh indeks kemiripan paling tinggi <strong>{{ $ambangBatasBulat }}%</strong>@if($ambangBatasBulat === 25) (<strong>Tidak Terindikasi Plagiat</strong>)@endif.
        </p>
        <p style="font-size: 8.5pt; margin: 4px 0 0 0; text-align: left;">
            Lampiran klasifikasi ini merupakan bagian tidak terpisahkan dari Surat Keterangan Hasil Uji Kemiripan nomor <strong>{{ $nomor_surat }}</strong>.
        </p>
    </div>
@endsection
