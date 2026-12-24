@extends('pdf.layouts.surat-keluar')

@section('styles')
<style>
    .subjudul-bagian {
        font-size: 10pt;
        font-weight: bold;
        text-transform: uppercase;
        color: #191919;
        margin-top: 10px;
        margin-bottom: 4px;
        border-bottom: 0.5pt solid #C9C5BE;
        padding-bottom: 2px;
        letter-spacing: 0.5px;
    }

    .tabel-barang {
        width: 100%;
        border-collapse: collapse;
        margin: 6px 0 10px 0;
        font-size: 9pt;
        page-break-inside: auto;
    }

    .tabel-barang th {
        background-color: #F0EDE8;
        border: 0.5pt solid #C9C5BE;
        padding: 5px 6px;
        text-align: left;
        font-weight: bold;
        text-transform: uppercase;
        font-size: 8pt;
    }

    .tabel-barang td {
        border: 0.5pt solid #C9C5BE;
        padding: 4px 6px;
        vertical-align: top;
    }

    .tabel-barang tr {
        page-break-inside: avoid;
        page-break-after: auto;
    }

    .tata-tertib-box {
        background-color: #F8F7F5;
        border: 0.5pt solid #C9C5BE;
        padding: 6px 10px;
        margin-top: 8px;
        margin-bottom: 10px;
        font-size: 8.5pt;
        line-height: 1.3;
    }

    .tata-tertib-box ol {
        margin: 2px 0 0 16px;
        padding: 0;
    }

    .tata-tertib-box li {
        margin-bottom: 2px;
    }

    .blok-ttd {
        width: 91mm;
    }

    .blok-ttd .qr-box img {
        width: 28.5mm;
        height: 28.5mm;
    }
</style>
@endsection

@section('konten')
    <!-- Judul & Nomor Surat Keluar -->
    <div class="judul-surat">
        <h1>LEMBAR DISPOSISI PEMINJAMAN INVENTARIS/SARPRAS</h1>
        <div class="nomor-surat">Nomor: {{ $nomor_surat }}</div>
    </div>

    <!-- 1. Identitas Pemohon -->
    <div class="subjudul-bagian">I. Identitas Pemohon</div>
    <table class="tabel-rincian">
        <tr>
            <td class="label">Nama Pemohon</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $pemohon['nama'] }}</td>
        </tr>
        <tr>
            <td class="label">{{ $pemohon['jenis_identitas'] ?? 'NIM / NIDN' }}</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $pemohon['identitas'] }}</td>
        </tr>
        <tr>
            <td class="label">Program Studi</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $pemohon['prodi'] }}</td>
        </tr>
        <tr>
            <td class="label">Kategori / Status</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ ucfirst($pemohon['kategori'] ?? 'Pribadi') }}</td>
        </tr>
        @if(!empty($pemohon['nama_organisasi']))
        <tr>
            <td class="label">Nama Ormawa</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $pemohon['nama_organisasi'] }}</td>
        </tr>
        @endif
        @if(!empty($pemohon['kontak']))
        <tr>
            <td class="label">Nomor Kontak</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $pemohon['kontak'] }}</td>
        </tr>
        @endif
    </table>

    <!-- 2. Rincian Peminjaman Inventaris -->
    <div class="subjudul-bagian">II. Rincian Jadwal Peminjaman</div>
    <table class="tabel-rincian">
        @if(!empty($nomor_peminjaman))
        <tr>
            <td class="label" style="width: 147px;">Kode Tiket Peminjaman</td>
            <td class="titik-dua">:</td>
            <td class="nilai" style="font-family: monospace;">{{ $nomor_peminjaman }}</td>
        </tr>
        @endif
        <tr>
            <td class="label" style="width: 147px;">Tanggal Pengambilan</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $tanggal_pinjam }}</strong></td>
        </tr>
        <tr>
            <td class="label">Batas Pengembalian</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $rencana_kembali }}</strong></td>
        </tr>
        <tr>
            <td class="label">Keperluan Penggunaan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $keperluan }}</td>
        </tr>
    </table>

    <!-- 3. Daftar Barang yang Dipinjam -->
    <div class="subjudul-bagian">III. Daftar Inventaris &amp; Sarana Prasarana</div>
    <table class="tabel-barang">
        <thead>
            <tr>
                <th style="width: 25px; text-align: center;">No</th>
                <th style="width: 100px;">Kode Barang</th>
                <th>Nama Inventaris</th>
                <th style="width: 110px;">Ruangan / Asal</th>
                <th style="width: 45px; text-align: center;">Jumlah</th>
                <th style="width: 110px;">Kondisi Awal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $idx => $item)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td style="font-family: monospace;">{{ $item['kode_barang'] }}</td>
                    <td>
                        <strong>{{ $item['nama_barang'] }}</strong>
                        @if(!empty($item['kelengkapan']))
                            <div style="font-size: 8pt; color: #444; margin-top: 2px;">Termasuk: {{ implode(', ', $item['kelengkapan']) }}</div>
                        @endif
                    </td>
                    <td>{{ $item['ruangan'] ?? '-' }}</td>
                    <td style="text-align: center; font-weight: bold;">{{ $item['jumlah'] }}</td>
                    <td>{{ $item['kondisi_awal'] ?? 'Baik, layak' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- 4. Klausul Tata Tertib SOP-06 -->
    <div class="tata-tertib-box">
        <strong>Tata Tertib Peminjaman Inventaris &amp; Peralatan Laboratorium (SOP-06 Sarpras FRS UTS):</strong>
        <ol>
            <li>Peminjam wajib memeriksa kelengkapan dan fungsi peralatan bersama petugas saat serah terima fisik.</li>
            <li>Dilarang memindahtangankan peralatan kepada pihak lain tanpa persetujuan tertulis dari pihak Fakultas/Laboratorium.</li>
            <li>Peminjam bertanggung jawab penuh atas segala kerusakan atau kehilangan aset, dan berkewajiban mengganti aset yang rusak atau hilang sesuai spesifikasi yang sama atau setara.</li>
            <li>Peralatan wajib dikembalikan tepat waktu dalam kondisi bersih, lengkap, dan berfungsi normal.</li>
        </ol>
    </div>
@endsection

@section('blok-ttd')
@php
    $waktuTtd = \Carbon\Carbon::parse($diterbitkan_pada ?? now())->setTimezone('Asia/Makassar');
    $tanggalTtd = $waktuTtd->translatedFormat('d F Y');
    $tanggalWaktuWita = $waktuTtd->translatedFormat('d F Y, H.i').' WITA';
@endphp
    <div class="blok-ttd-container">
        <div class="blok-ttd">
            <div class="titimangsa">Sumbawa, {{ $tanggalTtd }}</div>
            <div class="jabatan"><div>Dekan {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }}</div></div>

            <div class="qr-box">
                @if(!empty($qr_base64))
                    <img src="{{ $qr_base64 }}" alt="QR Code Verifikasi Lembar Disposisi Resmi">
                @else
                    <div style="width: 28.5mm; height: 28.5mm; border: 1px dashed #999; text-align: center; font-size: 8pt; line-height: 28.5mm; color: #777;">
                        [ QR CODE ]
                    </div>
                @endif
            </div>

            <div class="nama-pejabat">{{ $penandatangan['nama'] ?? 'Tata Usaha FRS' }}</div>
            <div class="nidn-pejabat">{{ !empty($penandatangan['nip']) ? 'NIP. '.$penandatangan['nip'] : (!empty($penandatangan['nidn']) ? 'NIDN. '.$penandatangan['nidn'] : 'Staf Administrasi Fakultas') }}</div>
            <div class="qr-keterangan">
                @if(!empty($penandatangan['keterangan_an']))
                    Dokumen ini sah &amp; ditandatangani secara elektronik {{ $penandatangan['keterangan_an'] }}. Waktu penandatanganan: {{ $tanggalWaktuWita }}.
                @else
                    Dokumen ini sah &amp; ditandatangani secara elektronik oleh Dekan {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }}. Waktu penandatanganan: {{ $tanggalWaktuWita }}.
                @endif
            </div>
        </div>
        <div class="clear"></div>
    </div>
@endsection
