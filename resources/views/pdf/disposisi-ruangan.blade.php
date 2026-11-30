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
            <td class="label">Kontak / No. HP</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $pemohon['kontak'] }}</td>
        </tr>
        @endif
    </table>

    <!-- 2. Rincian Fasilitas & Reservasi Jadwal -->
    <div class="subjudul-bagian">II. Rincian Fasilitas &amp; Reservasi Ruangan</div>
    <table class="tabel-rincian">
        <tr>
            <td class="label">Ruangan Fasilitas</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $ruangan['nama'] }}</strong> (Kapasitas: {{ $ruangan['kapasitas'] ?? '-' }} orang)</td>
        </tr>
        <tr>
            <td class="label">Tanggal Pemakaian</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $tanggal_pakai }}</strong></td>
        </tr>
        <tr>
            <td class="label">Waktu Pemakaian</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $jam_mulai }} - {{ $jam_selesai }} WITA (Durasi: {{ $durasi_menit }} menit)</td>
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
    <div class="blok-ttd-container">
        <div class="blok-ttd">
            <div class="titimangsa">Sumbawa, {{ $tanggal_terbit ?? now()->translatedFormat('d F Y') }}</div>
            <div class="jabatan">
                @if(!empty($penandatangan['keterangan_an']))
                    <div>{{ $penandatangan['keterangan_an'] }}</div>
                @else
                    <div>{{ $penandatangan['jabatan'] ?? 'Admin Fakultas' }}</div>
                @endif
            </div>

            <div class="qr-box">
                @if(!empty($qr_base64))
                    <img src="{{ $qr_base64 }}" alt="QR Code Verifikasi Lembar Disposisi Resmi">
                @else
                    <div style="width: 72px; height: 72px; border: 1px dashed #999; text-align: center; font-size: 8pt; line-height: 72px; color: #777;">
                        [ QR CODE ]
                    </div>
                @endif
            </div>

            <div class="nama-pejabat">{{ $penandatangan['nama'] ?? 'Tata Usaha FRS' }}</div>
            <div class="nidn-pejabat">{{ !empty($penandatangan['nip']) ? 'NIP. '.$penandatangan['nip'] : (!empty($penandatangan['nidn']) ? 'NIDN. '.$penandatangan['nidn'] : 'Staf Administrasi Fakultas') }}</div>
            <div class="qr-keterangan">
                Dokumen ini sah &amp; ditandatangani secara elektronik ({{ !empty($penandatangan['keterangan_an']) ? 'a.n. Dekan' : 'Otoritas Laboratorium' }}).
            </div>
        </div>
        <div class="clear"></div>
    </div>
@endsection
