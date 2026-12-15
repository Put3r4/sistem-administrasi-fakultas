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
    <!-- Header Surat Permohonan Keluar -->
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
            <td colspan="2" style="vertical-align: top;">-</td>
        </tr>
        <tr>
            <td style="vertical-align: top;">Perihal</td>
            <td style="text-align: center; vertical-align: top;">:</td>
            <td colspan="2" style="vertical-align: top; font-weight: bold;">Permohonan Peminjaman Gedung</td>
        </tr>
    </table>

    <!-- Tujuan Surat -->
    <div style="margin-bottom: 14px; font-size: 11pt; line-height: 1.35;">
        Yth.<br>
        @php $tampilPejabat = (($pencantuman_penerima ?? null) === 'nama_pejabat') || (empty($pencantuman_penerima) && ((!empty($penerima_jabatan) && $penerima_jabatan !== '-') || (!empty($pejabat_tujuan_jabatan) && $pejabat_tujuan_jabatan !== '-') || (!empty($penerima_nama) && $penerima_nama !== '') || (!empty($pejabat_tujuan_nama) && $pejabat_tujuan_nama !== ''))); $tj = $penerima_jabatan ?? (!empty($pejabat_tujuan_jabatan) && $pejabat_tujuan_jabatan !== '-' ? $pejabat_tujuan_jabatan : null); $tn = $penerima_nama ?? (!empty($pejabat_tujuan_nama) ? $pejabat_tujuan_nama : null); @endphp
        @if($tampilPejabat && !empty($tj))<strong>{{ $tj }}</strong><br>@endif
        @if($tampilPejabat && !empty($tn))<strong>{{ $tn }}</strong><br>@endif
        @if(!empty($tujuan_gedung_kustom))
            @foreach(preg_split("/\r\n|\n|\r/", (string) ($penerima_gedung ?? ($instansi_tujuan_alamat ?? '-'))) as $barisTujuan)
                @if(trim((string) $barisTujuan) !== '')
                    <strong>{{ trim((string) $barisTujuan) }}</strong><br>
                @endif
            @endforeach
        @else
            <strong>{{ $penerima_gedung ?? 'Direktorat Pengelolaan dan Pemeliharaan Fasilitas (DPPF) Universitas Teknologi Sumbawa' }}</strong><br>
            di -<br>
            &nbsp;&nbsp;&nbsp;&nbsp;Tempat
        @endif
    </div>

    <!-- Paragraf Pembuka -->
    <p style="margin-bottom: 8px;">Dengan hormat,</p>
    <p style="margin-bottom: 10px; text-align: justify;">
        Sehubungan dengan akan dilaksanakannya agenda kegiatan “<strong>{{ $agenda_kegiatan ?? '-' }}</strong>” yang diselenggarakan oleh <strong>{{ $nama_penyelenggara ?? '-' }}</strong>, bersama surat ini kami bermaksud mengajukan permohonan izin peminjaman sarana prasarana gedung dengan rincian sebagai berikut :
    </p>

    <!-- Tabel Rincian Peminjaman Gedung -->
    <table class="tabel-rincian" style="margin: 6px 0 12px 0;">
        <tr>
            <td class="label" style="width: 172px;">Nama Gedung</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>{{ $nama_gedung ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="label">Ruangan yang Digunakan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $ruangan_digunakan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Hari / Tanggal Penggunaan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $rentang_tanggal ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Waktu Penggunaan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $waktu ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Agenda Kegiatan</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $agenda_kegiatan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Penanggung Jawab</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nama_pj ?? '-' }} ({{ $kontak_pj ?? '-' }})</td>
        </tr>
    </table>

    <!-- Paragraf Permohonan -->
    <p style="margin-bottom: 8px; text-align: justify;">
        Besar harapan kami agar Bapak/Ibu berkenan mengabulkan permohonan peminjaman sarana prasarana gedung tersebut demi kelancaran pelaksanaan kegiatan yang dimaksud. Pihak penyelenggara berkomitmen untuk menjaga ketertiban, kebersihan, dan keselamatan sarana gedung selama kegiatan berlangsung.
    </p>

    <!-- Paragraf Penutup -->
    <p style="margin-bottom: 12px; text-align: justify;">
        Demikian permohonan ini kami sampaikan. Atas perhatian, perkenan, dan kerja sama yang baik kami ucapkan terima kasih.
    </p>
@endsection
