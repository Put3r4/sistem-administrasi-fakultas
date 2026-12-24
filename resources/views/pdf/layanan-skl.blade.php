@extends('pdf.layouts.surat-keluar')

@section('konten')
    <!-- Judul & Nomor Surat Keterangan Lulus -->
    <div class="judul-surat">
        <h1>SURAT KETERANGAN LULUS</h1>
        <div class="nomor-surat">Nomor : {{ $nomor_surat }}</div>
    </div>

    <!-- Paragraf Pembuka Mengadopsi Dokumen Asli 2024-001-031-SKL-TEKNIK ELEKTRO -->
    <p style="text-align: justify; margin-bottom: 14px;">
        Dekan {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }}, Universitas Teknologi Sumbawa, menerangkan bahwa mahasiswa berikut :
    </p>

    <!-- Tabel Rincian Data Mahasiswa Lulus -->
    <table class="tabel-rincian" style="margin: 10px 0 16px 20px; width: 90%;">
        <tr>
            <td class="label" style="width: 140px;">Nama</td>
            <td class="titik-dua" style="width: 20px;">:</td>
            <td class="nilai"><strong>{{ strtoupper($nama_mahasiswa ?? ($pemohon['nama'] ?? '-')) }}</strong></td>
        </tr>
        <tr>
            <td class="label">N I M</td>
            <td class="titik-dua">:</td>
            <td class="nilai">{{ $nim ?? ($pemohon['nim'] ?? '-') }}</td>
        </tr>
        <tr>
            <td class="label">IPK</td>
            <td class="titik-dua">:</td>
            <td class="nilai"><strong>
                @php
                    $ipkNilai = $ipk ?? ($data_form['ipk'] ?? null);
                    $ipkKosong = $ipkNilai === null || $ipkNilai === '' || $ipkNilai === '-';
                @endphp
                @if(! empty($isPratinjau) && $ipkKosong)
                    Diisi Admin Fakultas
                @else
                    {{ number_format((float) ($ipkNilai ?? 0), 2, '.', '') }}
                @endif
            </strong></td>
        </tr>
    </table>

    <!-- Paragraf Inti Kelulusan -->
    @php
        $tanggalLulusNilai = $tanggal_lulus ?? null;
        $tanggalLulusKosong = $tanggalLulusNilai === null || $tanggalLulusNilai === '' || $tanggalLulusNilai === '-';
        $teksTanggalLulus = (! empty($isPratinjau) && $tanggalLulusKosong)
            ? 'Diisi Admin Fakultas'
            : ($tanggalLulusNilai ?? '-');
    @endphp
    <p style="text-align: justify; margin-bottom: 14px; line-height: 1.5;">
        Adalah benar mahasiswa pada Program Studi {{ $prodi ?? ($pemohon['prodi'] ?? 'Teknik Elektro') }}, {{ $nama_fakultas ?? setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }}, Universitas Teknologi Sumbawa, dan yang bersangkutan telah dinyatakan <strong>LULUS</strong> (Yudisium pada tanggal {{ $teksTanggalLulus }}).
    </p>

    <!-- Paragraf Penutup Sesuai Template Baku -->
    <p style="text-align: justify; margin-bottom: 14px; line-height: 1.5;">
        Demikian Surat Keterangan Lulus ini dibuat untuk dapat dipergunakan sebagaimana mestinya dan berlaku sampai dengan diterbitkannya Ijazah Asli yang bersangkutan.
    </p>
@endsection
