<?php

namespace App\Services;

use App\Enums\PeranKode;
use App\Enums\StatusPrestasi;
use App\Models\PrestasiMahasiswa;
use App\Models\User;
use App\Support\XlsxWorkbook;
use Illuminate\Auth\Access\AuthorizationException;

class PrestasiEksporService
{
    /**
     * Otorisasi hak akses ekspor: Admin Fakultas, Super Admin, Dekan, Wakil Dekan.
     * Mahasiswa dan Dosen ditolak (403).
     *
     * @throws AuthorizationException
     */
    public function otorisasi(User $user): void
    {
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin, PeranKode::Dekan, PeranKode::WakilDekan])) {
            throw new AuthorizationException('Anda tidak memiliki wewenang untuk mengekspor rekapitulasi prestasi mahasiswa.');
        }
    }

    /**
     * Hasilkan file binary spreadsheet .xlsx murni berformat OpenXML dengan header persis berkas acuan.
     */
    public function eksporXlsx(
        User $user,
        ?string $prodiId = null,
        ?string $tingkat = null,
        ?string $tglMulai = null,
        ?string $tglSelesai = null
    ): string {
        $this->otorisasi($user);

        $query = PrestasiMahasiswa::with(['user.profilMahasiswa', 'prodi', 'sertifikat', 'dokumentasi'])
            ->where('status', StatusPrestasi::Disetujui);

        if ($prodiId && $prodiId !== 'semua') {
            $query->where('prodi_id', $prodiId);
        }

        if ($tingkat && $tingkat !== 'semua') {
            $query->where('tingkat_prestasi', $tingkat);
        }

        if ($tglMulai) {
            $query->whereDate('tanggal_kompetisi', '>=', $tglMulai);
        }

        if ($tglSelesai) {
            $query->whereDate('tanggal_kompetisi', '<=', $tglSelesai);
        }

        $daftarPrestasi = $query->orderBy('tanggal_kompetisi', 'desc')->get();

        $rows = [];
        foreach ($daftarPrestasi as $p) {
            $mhs = $p->user;
            $profil = $mhs?->profilMahasiswa;

            $timestampStr = $p->created_at ? $p->created_at->format('Y-m-d H:i:s') : '';
            $email = $mhs?->email ?? '';
            $nama = $mhs?->name ?? '';
            $nim = $profil?->nim ?? '';
            $prodi = $p->prodi?->nama ?? $profil?->prodi?->nama ?? '';
            $noWa = $p->nomor_wa ?? $profil?->no_hp ?? '';
            $namaKompetisi = $p->nama_kompetisi;
            $tanggalKompetisi = $p->tanggal_kompetisi ? $p->tanggal_kompetisi->format('Y-m-d') : '';
            $tingkatLabel = $p->tingkat_prestasi?->label() ?? (string) $p->tingkat_prestasi;
            $jenisLabel = $p->jenis_prestasi?->label() ?? (string) $p->jenis_prestasi;
            $namaKegiatan = $p->nama_kegiatan;
            $capaian = $p->capaian;
            $pembimbing = $p->nama_pembimbing ?? '';
            $url = $p->url_kegiatan ?? '';
            $sertifikatUrl = $p->berkas_sertifikat_id ? route('berkas.lihat', $p->berkas_sertifikat_id) : '';
            $dokumentasiUrl = $p->berkas_dokumentasi_id ? route('berkas.lihat', $p->berkas_dokumentasi_id) : '';

            $rows[] = [
                $timestampStr,
                $email,
                $nama,
                $nim,
                $prodi,
                $noWa,
                $namaKompetisi,
                $tanggalKompetisi,
                $tingkatLabel,
                $jenisLabel,
                $namaKegiatan,
                $capaian,
                $pembimbing,
                $url,
                $sertifikatUrl,
                $dokumentasiUrl,
            ];
        }

        return $this->buatSpreadsheetXlsx($rows);
    }

    /**
     * Membangun berkas OpenXML Spreadsheet (.xlsx) melalui pembangun bersama.
     * Header dan nama sheet 'Form Responses 1' sama persis dengan berkas acuan.
     *
     * @param  list<list<string>>  $rows
     */
    protected function buatSpreadsheetXlsx(array $rows): string
    {
        $headers = [
            'Timestamp',
            'Email Address',
            'Nama',
            'NIM',
            'Program Studi',
            'Nomor Whatsapp',
            'Nama Kompetisi',
            'Tanggal Kompetisi',
            'Tingkat Kompetisi',
            'Jenis Kompetisi',
            'Nama/Judul Kegiatan',
            'Prestasi',
            'Nama Pembimbing',
            'Website/Laman Medsos Penyelenggara Kegiatan',
            'Sertifikat',
            'Bukti Dokumentasi Kegiatan',
        ];

        $barisWorkbook = array_map(
            fn (array $row): array => array_map(
                fn (string $val): array => XlsxWorkbook::selTeks($val),
                $row
            ),
            $rows
        );

        return XlsxWorkbook::buat([
            [
                'nama' => 'Form Responses 1',
                'headers' => $headers,
                'rows' => $barisWorkbook,
            ],
        ]);
    }
}
