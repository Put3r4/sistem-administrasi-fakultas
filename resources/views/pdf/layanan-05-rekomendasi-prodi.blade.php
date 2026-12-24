@extends('pdf.layouts.surat-keluar')

@section('styles')
    <style>
        body {
            font-size: 10.5pt;
            line-height: 1.25;
        }
        .kop-surat {
            margin-bottom: 4px;
        }
        p {
            margin: 0 0 6px 0;
        }
        table.tabel-rincian {
            margin: 4px 0 6px 0;
            font-size: 10.5pt;
        }
        table.tabel-rincian td {
            padding: 1px 0;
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
    @php
        $isProdi = $is_atas_nama_prodi ?? false;
        $isDosen = $is_dosen_pribadi ?? false;
        $instansiMentah = array_key_exists('instansi_tujuan', get_defined_vars())
            ? $instansi_tujuan
            : ($nama_instansi ?? null);
        $instansiDituju = trim((string) ($instansiMentah ?? ''));
        $punyaInstansi = $instansiDituju !== '' && $instansiDituju !== '-';
    @endphp

    <!-- Judul & Nomor Surat Rekomendasi -->
    <div class="judul-surat">
        <h1>SURAT REKOMENDASI</h1>
        <div class="nomor-surat">Nomor: {{ $nomor_surat }}</div>
    </div>

    <!-- Identitas Pejabat Penandatangan -->
    <p>Yang bertanda tangan di bawah ini:</p>

    <table class="tabel-rincian">
        <tr>
            <td class="label">Nama</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nama_pejabat ?? 'Muhamad Hidayat, Ph.D' }}</td>
        </tr>
        <tr>
            <td class="label">NIDN</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nidn_pejabat ?? '0803097102' }}</td>
        </tr>
        <tr>
            <td class="label">Jabatan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $jabatan_pejabat ?? 'Dekan Fakultas Rekayasa Sistem' }}</td>
        </tr>
    </table>

    <!-- Identitas Pemohon -->
    @if($isProdi)
        <p>Dengan ini memberikan rekomendasi kepada Program Studi {{ $nama_program_studi ?? $prodi ?? '-' }} {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} Universitas Teknologi Sumbawa di bawah ini:</p>
    @elseif($isDosen)
        <p>Dengan ini memberikan rekomendasi kepada Dosen {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} Universitas Teknologi Sumbawa di bawah ini:</p>
    @else
        <p>Dengan ini memberikan rekomendasi kepada mahasiswa {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} Universitas Teknologi Sumbawa di bawah ini:</p>
    @endif

    <table class="tabel-rincian">
        @if($isProdi)
            <tr>
                <td class="label">Program Studi</td>
                <td class="titik-dua">:</td>
                <td class="nilai"><strong>Program Studi {{ $nama_program_studi ?? $prodi ?? '-' }}</strong></td>
            </tr>
            <tr>
                <td class="label">Diajukan oleh</td>
                <td class="titik-dua">:</td>
                <td class="nilai"><strong>{{ $nama_pengaju_prodi ?? $nama_mahasiswa ?? '-' }}</strong> — {{ $jabatan_pengaju_prodi ?? 'Ketua Program Studi' }} (NIDN: {{ $nidn_pengaju_prodi ?? '-' }})</td>
            </tr>
        @elseif($isDosen)
            <tr>
                <td class="label">Nama Dosen</td>
                <td class="titik-dua">:</td>
                <td class="nilai"><strong>{{ $nama_dosen ?? $nama_mahasiswa ?? '-' }}</strong></td>
            </tr>
            <tr>
                <td class="label">NIDN</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $nidn_dosen ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Program Studi</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $prodi_dosen ?? $prodi ?? '-' }}</td>
            </tr>
        @else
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
                <td class="label">Semester / Angkatan</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $semester ?? '-' }} / {{ $angkatan ?? '-' }}</td>
            </tr>
        @endif
        @if($punyaInstansi)
            <tr>
                <td class="label">Instansi Dituju</td>
                <td class="titik-dua">:</td>
                <td class="nilai"><strong>{{ $instansiDituju }}</strong></td>
            </tr>
        @endif
        <tr>
            <td class="label">Keperluan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $keperluan_rekomendasi ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Nomor Kontak</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $kontak_cetak ?? '-' }}</td>
        </tr>
    </table>

    <!-- Paragraf Pernyataan & Penutup -->
    <p style="text-align: justify;">
        @if($isProdi)
            Program Studi {{ $nama_program_studi ?? $prodi ?? '-' }} yang mengajukan melalui {{ $jabatan_pengaju_prodi ?? 'Ketua Program Studi' }} tercatat aktif di {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} Universitas Teknologi Sumbawa. Berdasarkan pertimbangan akademik dan kemahasiswaan,
            @if($punyaInstansi)
                kami merekomendasikan pengajuan kepada <strong>{{ $instansiDituju }}</strong> sesuai keperluan tersebut di atas.
            @else
                kami merekomendasikan pengajuan dari Program Studi tersebut sesuai keperluan tersebut di atas.
            @endif
        @elseif($isDosen)
            Yang bersangkutan tercatat aktif sebagai Dosen Program Studi {{ $prodi_dosen ?? $prodi ?? '-' }} {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} Universitas Teknologi Sumbawa. Berdasarkan pertimbangan akademik,
            @if($punyaInstansi)
                kami merekomendasikan yang bersangkutan untuk mengikuti dan/atau melengkapi persyaratan pada <strong>{{ $instansiDituju }}</strong> sesuai keperluan tersebut di atas.
            @else
                kami merekomendasikan yang bersangkutan untuk dapat dipergunakan sesuai keperluan tersebut di atas.
            @endif
        @else
            Mahasiswa yang bersangkutan tercatat aktif di Program Studi {{ $prodi ?? '-' }} {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} Universitas Teknologi Sumbawa serta berkelakuan baik. Berdasarkan pertimbangan akademik dan kemahasiswaan,
            @if($punyaInstansi)
                kami merekomendasikan yang bersangkutan untuk mengikuti dan/atau melengkapi persyaratan pada <strong>{{ $instansiDituju }}</strong> sesuai keperluan tersebut di atas.
            @else
                kami merekomendasikan yang bersangkutan untuk dapat dipergunakan sesuai keperluan tersebut di atas.
            @endif
        @endif
    </p>
    <p style="text-align: justify;">
        Demikian surat rekomendasi ini dibuat dengan sebenar-benarnya untuk dapat dipergunakan sebagaimana mestinya.
    </p>
@endsection
