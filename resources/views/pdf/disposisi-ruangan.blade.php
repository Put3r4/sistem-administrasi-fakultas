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
</style>
@endsection

@section('konten')
    <!-- Judul & Nomor Surat Keluar -->
    <div class="judul-surat">
        <h1>LEMBAR DISPOSISI PEMINJAMAN RUANGAN</h1>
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

    <!-- 2. Rincian Fasilitas & Reservasi Jadwal -->
    <div class="subjudul-bagian">II. Rincian Fasilitas &amp; Reservasi Ruangan</div>
    <table class="tabel-rincian">
        @if(!empty($nomor_peminjaman))
        <tr>
            <td class="label">Kode Tiket Peminjaman</td>
            <td class="titik-dua">:</td>
            <td class="nilai" style="font-family: monospace;">{{ $nomor_peminjaman }}</td>
        </tr>
        @endif
        <tr>
            <td class="label">Ruangan Fasilitas</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $ruangan['nama'] }}</strong></td>
        </tr>
        <tr>
            <td class="label">Rentang Pemakaian</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $tanggal_pakai }}</strong></td>
        </tr>
        <tr>
            <td class="label">Durasi</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $label_durasi ?? ($durasi_menit.' menit') }}</td>
        </tr>
        <tr>
            <td class="label">Keperluan Kegiatan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $keperluan }}</td>
        </tr>
        <tr>
            <td class="label">Jumlah Peserta</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $jumlah_peserta ?? '-' }} orang</td>
        </tr>
        @if(!empty($catatan))
        <tr>
            <td class="label">Catatan Disposisi</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $catatan }}</td>
        </tr>
        @endif
    </table>

    <!-- 3. Klausul Tata Tertib SOP-06 -->
    <div class="tata-tertib-box">
        <strong>Tata Tertib Peminjaman Fasilitas &amp; Laboratorium (SOP-06 Sarpras FRS UTS):</strong>
        <ol>
            <li>Peminjam wajib menjaga kebersihan, ketertiban, dan keamanan fasilitas selama masa peminjaman.</li>
            <li>Dilarang keras membawa makanan atau minuman berisiko ke dalam laboratorium komputer dan ruang seminar.</li>
            <li>Peminjam bertanggung jawab penuh atas segala kerusakan atau kehilangan fasilitas, dan berkewajiban mengganti aset yang rusak/hilang sesuai ketentuan yang berlaku.</li>
            <li>Fasilitas wajib diserahkan kembali tepat waktu sesuai jadwal disposisi yang disetujui dalam kondisi bersih dan rapi.</li>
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
                    <div style="width: 32mm; height: 32mm; border: 1px dashed #999; text-align: center; font-size: 8pt; line-height: 32mm; color: #777;">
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
