@extends('pdf.layouts.surat-keluar')

@section('styles')
    <style>
        table.tabel-lampiran {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            font-size: 10.5pt;
        }
        table.tabel-lampiran th, table.tabel-lampiran td {
            border: 1px solid #333333;
            padding: 5px 8px;
            vertical-align: middle;
        }
        table.tabel-lampiran th {
            background-color: #EFEFEF;
            font-weight: bold;
            text-align: center;
        }
        .page-break {
            page-break-before: always;
        }
    </style>
@endsection

@section('konten')
    @php
        $isKelompok = ($jenis_pengajuan ?? 'Mandiri') === 'Kelompok';
    @endphp

    <!-- Header Surat Keluar -->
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
            <td colspan="2" style="vertical-align: top;">{{ $isKelompok ? '1 Lembar' : '-' }}</td>
        </tr>
        <tr>
            <td style="vertical-align: top;">Perihal</td>
            <td style="text-align: center; vertical-align: top;">:</td>
            <td colspan="2" style="vertical-align: top; font-weight: bold;">Surat Izin Observasi</td>
        </tr>
    </table>

    <!-- Tujuan Surat -->
    <div style="margin-bottom: 14px; font-size: 11pt; line-height: 1.35;">
        Yth.<br>
        @php $tampilPejabat = (($pencantuman_penerima ?? null) === 'nama_pejabat') || (empty($pencantuman_penerima) && ((!empty($penerima_jabatan) && $penerima_jabatan !== '-') || (!empty($jabatan_tujuan) && $jabatan_tujuan !== '-'))); $tj = $penerima_jabatan ?? (!empty($jabatan_tujuan) && $jabatan_tujuan !== '-' ? $jabatan_tujuan : null); $tn = $penerima_nama ?? (!empty($pejabat_tujuan_nama) ? $pejabat_tujuan_nama : null); @endphp
        @if($tampilPejabat && !empty($tj))<strong>{{ $tj }}</strong><br>@endif
        @if($tampilPejabat && !empty($tn))<strong>{{ $tn }}</strong><br>@endif
        <strong>{{ $tujuan_surat ?? ($nama_instansi ?? 'Instansi Tujuan') }}</strong><br>
        di -<br>
        &nbsp;&nbsp;&nbsp;&nbsp;Tempat
    </div>

    <!-- Paragraf Pembuka -->
    <p style="margin-bottom: 8px;">Dengan hormat,</p>
    <p style="margin-bottom: 10px; text-align: justify; line-height: 1.4;">
        Kami dari {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }} bermaksud memohon izin observasi, wawancara dan mencari data untuk melengkapi tugas perkuliahan &ldquo;{{ $judul_tugas ?? '-' }}&rdquo; yang dibimbing oleh {{ $dosen_pengampu ?? '-' }}. Adapun mahasiswa tersebut adalah sebagai berikut :
    </p>

    @if(!$isKelompok)
        <!-- Rincian Mahasiswa Mandiri -->
        <table class="tabel-rincian" style="margin: 6px 0 10px 0;">
            <tr>
                <td class="label" style="width: 160px;">Nama</td>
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
                <td class="label">Periode Observasi</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $periode_observasi ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Alamat</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $alamat_instansi ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Data Observasi</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $data_observasi ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Narahubung</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $nama_mahasiswa ?? '-' }} - {{ $kontak_cetak ?? '-' }}</td>
            </tr>
        </table>
    @else
        <!-- Rincian Mahasiswa Kelompok (Rujukan Terlampir) -->
        <table class="tabel-rincian" style="margin: 6px 0 10px 0;">
            <tr>
                <td class="label" style="width: 160px;">Nama</td>
                <td class="titik-dua">:</td>
                <td class="nilai"><em>Terlampir</em></td>
            </tr>
            <tr>
                <td class="label">NIM</td>
                <td class="titik-dua">:</td>
                <td class="nilai"><em>Terlampir</em></td>
            </tr>
            <tr>
                <td class="label">Program Studi</td>
                <td class="titik-dua">:</td>
                <td class="nilai"><em>Terlampir</em></td>
            </tr>
            <tr>
                <td class="label">Periode Observasi</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $periode_observasi ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Alamat</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $alamat_instansi ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Data Observasi</td>
                <td class="titik-dua">:</td>
                <td class="nilai">{{ $data_observasi ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Narahubung</td>
                <td class="titik-dua">:</td>
                <td class="nilai"><strong>{{ $nama_mahasiswa ?? '-' }} (Ketua)</strong> - {{ $kontak_cetak ?? '-' }}</td>
            </tr>
        </table>
    @endif

    <!-- Paragraf Penutup -->
    <p style="margin-bottom: 8px; text-align: justify; line-height: 1.4;">
        Dengan ini kami mohon agar Bapak/Ibu berkenan untuk memberikan izin untuk melakukan observasi kepada mahasiswa/i kami tersebut diatas.
    </p>
    <p style="margin-bottom: 12px; text-align: justify; line-height: 1.4;">
        Demikian surat pengantar observasi ini, atas perhatian dan kerjasamanya kami ucapkan terima kasih.
    </p>
@endsection

@section('lampiran')
    @php
        $isKelompok = ($jenis_pengajuan ?? 'Mandiri') === 'Kelompok';
    @endphp
    @if($isKelompok)
        <!-- ================= HALAMAN 2: LEMBAR LAMPIRAN ANGGOTA KELOMPOK ================= -->
        <div class="page-break"></div>

        <div style="margin-top: 10px; margin-bottom: 12px;">
            <table style="width: 100%; font-size: 11pt;">
                <tr>
                    <td style="width: 90px; font-weight: bold;">Lampiran</td>
                    <td style="width: 15px; text-align: center;">:</td>
                    <td>Daftar Mahasiswa Pelaksana Observasi</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Nomor Surat</td>
                    <td style="text-align: center;">:</td>
                    <td>{{ $nomor_surat }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Tanggal</td>
                    <td style="text-align: center;">:</td>
                    <td>{{ $tanggal_terbit }}</td>
                </tr>
            </table>
        </div>

        <table class="tabel-lampiran">
            <thead>
                <tr>
                    <th style="width: 35px;">No</th>
                    <th>Nama</th>
                    <th style="width: 110px;">NIM</th>
                    <th style="width: 140px;">Prodi</th>
                    <th style="width: 150px;">Periode Observasi</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $listAnggota = $anggota_kelompok ?? [];
                    if (empty($listAnggota)) {
                        $listAnggota = [
                            [
                                'nama' => $nama_mahasiswa ?? '-',
                                'nim' => $nim ?? '-',
                                'prodi' => $prodi ?? '-',
                                'is_ketua' => true,
                            ]
                        ];
                    }
                @endphp
                @foreach($listAnggota as $idx => $mhs)
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td>
                            <strong>{{ $mhs['nama'] ?? '-' }}</strong>
                            @if(!empty($mhs['is_ketua']) || $idx === 0)
                                <span style="font-size: 9pt; font-weight: bold;">(Ketua)</span>
                            @endif
                        </td>
                        <td style="text-align: center; font-family: monospace;">{{ $mhs['nim'] ?? '-' }}</td>
                        <td style="text-align: center;">{{ $mhs['prodi'] ?? ($prodi ?? '-') }}</td>
                        @if($idx === 0)
                            <td rowspan="{{ count($listAnggota) }}" style="text-align: center; vertical-align: middle;">{{ $periode_observasi ?? '-' }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
