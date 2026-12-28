<?php

namespace App\Console\Commands;

use App\Enums\JenisBerkas;
use App\Enums\JenisPrestasi;
use App\Enums\StatusPrestasi;
use App\Enums\TingkatPrestasi;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\PrestasiMahasiswa;
use App\Models\PrestasiRiwayat;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use SimpleXMLElement;
use ZipArchive;

class PrestasiImporCommand extends Command
{
    /**
     * Nama dan signature perintah konsol.
     */
    protected $signature = 'prestasi:impor 
                            {--berkas= : Lokasi berkas spreadsheet jawaban XLSX}
                            {--terapkan : Terapkan impor data ke basis data (status menunggu verifikasi)}';

    /**
     * Deskripsi perintah konsol.
     */
    protected $description = 'Pencocokan dan impor data awal prestasi mahasiswa dari berkas formulir jawaban XLSX.';

    /**
     * Eksekusi perintah konsol.
     */
    public function handle(): int
    {
        $berkasJalur = $this->option('berkas') ?: base_path('PENDATAAN PRESTASI MAHASISWA FAKULTAS REKAYASA SISTEM (Jawaban).xlsx');
        $terapkan = (bool) $this->option('terapkan');

        if (! file_exists($berkasJalur)) {
            $this->error("Berkas spreadsheet tidak ditemukan pada jalur: {$berkasJalur}");

            return Command::FAILURE;
        }

        $this->info($terapkan
            ? 'Menjalankan Impor Data Prestasi Mahasiswa (MODE EKSEKUSI / TERAPKAN)...'
            : 'Menjalankan Impor Data Prestasi Mahasiswa (MODE DRY-RUN / SIMULASI)...'
        );
        $this->line("Sumber Berkas: {$berkasJalur}");

        $rows = $this->bacaDataXlsx($berkasJalur);
        if (count($rows) <= 1) {
            $this->warn('Berkas spreadsheet tidak memuat baris data jawaban.');

            return Command::SUCCESS;
        }

        $barisTabel = [];
        $cocokList = [];
        $tidakCocokCount = 0;
        $duplikatCount = 0;

        // Baris 0 adalah Header, baris 1 s.d. n adalah Data
        for ($r = 1; $r < count($rows); $r++) {
            $row = $rows[$r];
            $rawTimestamp = $row[1] ?? '';
            $rawEmail = trim($row[2] ?? '');
            $rawNama = trim($row[3] ?? '');
            $rawNim = trim((string) ($row[4] ?? ''));
            // Bersihkan format numerik ilmiah / floating point dari Excel (misal 2.21001024E8 atau 221001024.0)
            if (is_numeric($rawNim)) {
                $rawNim = number_format((float) $rawNim, 0, '', '');
            }
            $rawProdi = trim($row[5] ?? '');
            $rawWa = trim($row[6] ?? '');
            $rawKompetisi = trim($row[7] ?? '');
            $rawTanggal = trim($row[8] ?? '');
            $rawTingkat = trim($row[9] ?? '');
            $rawJenis = trim($row[10] ?? '');
            $rawKegiatan = trim($row[11] ?? '');
            $rawCapaian = trim($row[12] ?? '');
            $rawPembimbing = trim($row[13] ?? '');
            $rawUrl = trim($row[14] ?? '');
            $rawSertifikat = trim($row[15] ?? '');
            $rawDokumentasi = trim($row[16] ?? '');

            // 1. Cocokkan ke akun mahasiswa berdasarkan NIM atau Email
            $profil = ProfilMahasiswa::where('nim', $rawNim)->with('user', 'prodi')->first();
            $user = $profil?->user;
            if (! $user && ! empty($rawEmail)) {
                $user = User::where('email', $rawEmail)->first();
                $profil = $user?->profilMahasiswa;
            }

            if (! $user) {
                $statusPencocokan = 'TIDAK COCOK (Akun Belum Ada)';
                $tidakCocokCount++;
            } else {
                // Periksa apakah duplikat
                $sudahAda = PrestasiMahasiswa::where('user_id', $user->id)
                    ->where('nama_kompetisi', $rawKompetisi)
                    ->where('capaian', $rawCapaian)
                    ->exists();

                if ($sudahAda) {
                    $statusPencocokan = 'DUPLIKAT (Sudah Tercatat)';
                    $duplikatCount++;
                } else {
                    $statusPencocokan = 'COCOK (Siap Diimpor)';
                    $cocokList[] = [
                        'user' => $user,
                        'prodi_id' => $profil?->prodi_id ?? $user->profilMahasiswa?->prodi_id,
                        'nama_kompetisi' => $rawKompetisi,
                        'jenis_prestasi' => JenisPrestasi::fromInput($rawJenis),
                        'tingkat_prestasi' => TingkatPrestasi::fromInput($rawTingkat),
                        'capaian' => $rawCapaian,
                        'nama_kegiatan' => $rawKegiatan ?: $rawKompetisi,
                        'tanggal_kompetisi' => $this->parseTanggal($rawTanggal),
                        'tempat' => null,
                        'nama_pembimbing' => $rawPembimbing ?: null,
                        'url_kegiatan' => $rawUrl ?: null,
                        'nomor_wa' => $rawWa ?: null,
                    ];
                }
            }

            $barisTabel[] = [
                'baris' => $r + 1,
                'nim' => $rawNim ?: '-',
                'nama' => $rawNama ?: ($user?->name ?? '-'),
                'kompetisi' => mb_strimwidth($rawKompetisi, 0, 30, '...'),
                'capaian' => mb_strimwidth($rawCapaian, 0, 25, '...'),
                'status' => $statusPencocokan,
            ];
        }

        $this->table(
            ['Baris', 'NIM', 'Nama Mahasiswa', 'Nama Kompetisi', 'Capaian', 'Status Pencocokan'],
            $barisTabel
        );

        $totalCocok = count($cocokList);
        $totalData = count($rows) - 1;

        $this->line('');
        $this->info("Rekapitulasi: Total {$totalData} baris | Cocok: {$totalCocok} | Tidak Cocok: {$tidakCocokCount} | Duplikat: {$duplikatCount}");

        if (! $terapkan) {
            $this->warn('');
            $this->warn('[DRY-RUN] Basis data TIDAK diubah. Jalankan dengan opsi --terapkan untuk memasukkan data.');

            return Command::SUCCESS;
        }

        if ($totalCocok === 0) {
            $this->warn('Tidak ada data prestasi yang cocok untuk diterapkan.');

            return Command::SUCCESS;
        }

        DB::transaction(function () use ($cocokList) {
            foreach ($cocokList as $item) {
                $user = $item['user'];

                // Buat berkas placeholder untuk sertifikat awal impor
                $berkasPlaceholder = Berkas::create([
                    'pengajuan_id' => null,
                    'persyaratan_id' => null,
                    'jenis' => JenisBerkas::Pengajuan->value,
                    'versi' => 1,
                    'aktif' => true,
                    'path_privat' => 'berkas_privat/prestasi/impor_awal.bin',
                    'nama_asli' => 'Sertifikat_Impor_Awal.pdf',
                    'mime' => 'application/pdf',
                    'ukuran' => 1024,
                    'hash_sha256' => hash('sha256', 'impor_awal_'.$item['nama_kompetisi']),
                    'sensitif' => false,
                    'diunggah_oleh' => $user->id,
                ]);

                $prestasi = PrestasiMahasiswa::create([
                    'user_id' => $user->id,
                    'prodi_id' => $item['prodi_id'] ?? 1,
                    'nama_kompetisi' => $item['nama_kompetisi'],
                    'jenis_prestasi' => $item['jenis_prestasi'],
                    'tingkat_prestasi' => $item['tingkat_prestasi'],
                    'capaian' => $item['capaian'],
                    'nama_kegiatan' => $item['nama_kegiatan'],
                    'tanggal_kompetisi' => $item['tanggal_kompetisi'],
                    'tempat' => $item['tempat'],
                    'nama_pembimbing' => $item['nama_pembimbing'],
                    'url_kegiatan' => $item['url_kegiatan'],
                    'nomor_wa' => $item['nomor_wa'],
                    'status' => StatusPrestasi::Menunggu,
                    'diverifikasi_oleh' => null,
                    'diverifikasi_pada' => null,
                    'berkas_sertifikat_id' => $berkasPlaceholder->id,
                    'berkas_dokumentasi_id' => null,
                ]);

                PrestasiRiwayat::create([
                    'prestasi_id' => $prestasi->id,
                    'aksi' => 'diajukan',
                    'catatan' => 'Diimpor otomatis dari berkas jawaban formulir prestasi awal.',
                    'aktor_id' => $user->id,
                    'waktu' => now(),
                ]);

                AuditLog::catat(
                    aksi: 'impor_prestasi_mahasiswa',
                    objekTipe: 'prestasi_mahasiswa',
                    objekId: (string) $prestasi->id,
                    data: [
                        'nama_kompetisi' => $prestasi->nama_kompetisi,
                        'capaian' => $prestasi->capaian,
                        'nim' => $user->profilMahasiswa?->nim,
                    ],
                    pelaku: null
                );
            }
        });

        $this->info("Berhasil menerapkan {$totalCocok} data prestasi mahasiswa berstatus menunggu verifikasi ke basis data.");

        return Command::SUCCESS;
    }

    /**
     * Parsing tanggal fleksibel dari Excel serial number atau string.
     */
    protected function parseTanggal(string $val): string
    {
        if (empty($val)) {
            return now()->format('Y-m-d');
        }

        // Jika berupa Excel serial date number (misal 45674)
        if (is_numeric($val) && (float) $val > 30000 && (float) $val < 60000) {
            $base = Carbon::create(1899, 12, 30);

            return $base->addDays((int) $val)->format('Y-m-d');
        }

        try {
            return Carbon::parse($val)->format('Y-m-d');
        } catch (\Throwable) {
            return now()->format('Y-m-d');
        }
    }

    /**
     * Membaca seluruh baris dari sheet pertama file .xlsx murni dengan ZipArchive.
     *
     * @return array<int, array<int, string>>
     */
    protected function bacaDataXlsx(string $filePath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            return [];
        }

        $prevUseErrors = libxml_use_internal_errors(true);

        try {
            $strings = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($sharedXml) {
                $sx = simplexml_load_string($sharedXml);
                if ($sx instanceof SimpleXMLElement) {
                    foreach ($sx->si as $val) {
                        if (isset($val->t)) {
                            $strings[] = (string) $val->t;
                        } elseif (isset($val->r)) {
                            $teks = '';
                            foreach ($val->r as $run) {
                                $teks .= (string) ($run->t ?? '');
                            }
                            $strings[] = $teks;
                        } else {
                            $strings[] = '';
                        }
                    }
                }
            }

            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if (! $sheetXml) {
                return [];
            }

            $ws = simplexml_load_string($sheetXml);
            if (! $ws instanceof SimpleXMLElement) {
                return [];
            }

            $rows = [];

            foreach ($ws->sheetData->row as $rowNode) {
                $rowCells = [];
                foreach ($rowNode->c as $c) {
                    $rAttr = (string) $c['r'];
                    preg_match('/([A-Z]+)(\d+)/', $rAttr, $m);
                    $colStr = $m[1] ?? 'A';
                    $colIdx = 0;
                    for ($i = 0; $i < strlen($colStr); $i++) {
                        $colIdx = $colIdx * 26 + (ord($colStr[$i]) - ord('A') + 1);
                    }

                    $tipe = (string) $c['t'];
                    if ($tipe === 's') {
                        $val = $strings[(int) $c->v] ?? (string) $c->v;
                    } elseif ($tipe === 'inlineStr') {
                        if (isset($c->is->t)) {
                            $val = (string) $c->is->t;
                        } elseif (isset($c->is->r)) {
                            $val = '';
                            foreach ($c->is->r as $run) {
                                $val .= (string) ($run->t ?? '');
                            }
                        } else {
                            $val = '';
                        }
                    } else {
                        $val = (string) $c->v;
                    }
                    $rowCells[$colIdx] = $val;
                }
                $rows[] = $rowCells;
            }

            return $rows;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prevUseErrors);
            $zip->close();
        }
    }
}
