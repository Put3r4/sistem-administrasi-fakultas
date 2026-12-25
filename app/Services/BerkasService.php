<?php

namespace App\Services;

use App\Enums\JenisBerkas;
use App\Enums\KelasBerkas;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\BerkasProfil;
use App\Models\Dokumen;
use App\Models\Ormawa;
use App\Models\OrmawaDokumen;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\PrestasiMahasiswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BerkasService
{
    /** Penanda metadata bahwa berkas pernah diserahkan/dikembalikan dalam siklus pengajuan. */
    public const META_PERNAH_DIAJUKAN = 'pernah_diajukan';

    /**
     * Peta ekstensi ke MIME type biner yang sah.
     *
     * @var array<string, array<int, string>>
     */
    protected array $petaMimeEkstensi = [
        'pdf' => ['application/pdf', 'application/x-pdf'],
        'jpg' => ['image/jpeg', 'image/pjpeg'],
        'jpeg' => ['image/jpeg', 'image/pjpeg'],
        'png' => ['image/png', 'image/x-png'],
        'doc' => ['application/msword', 'application/vnd.ms-office'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/octet-stream',
        ],
    ];

    /**
     * Simpan berkas unggahan pemohon pada sebuah slot persyaratan layanan.
     *
     * @throws ValidationException
     */
    public function simpanBerkasPengajuan(
        UploadedFile $file,
        PersyaratanLayanan $persyaratan,
        ?Pengajuan $pengajuan = null,
        ?User $pengunggah = null,
        array $metadataTambahan = [],
    ): Berkas {
        $user = $pengunggah ?? (auth()->check() ? auth()->user() : null);
        if (! $user) {
            throw ValidationException::withMessages([
                'berkas' => 'Pengguna tidak terautentikasi.',
            ]);
        }

        // 1. Validasi integritas biner, ukuran, dan format berkas dari database
        $this->validasiBerkas($file, $persyaratan);

        return DB::transaction(function () use ($file, $persyaratan, $pengajuan, $user, $metadataTambahan) {
            $ext = strtolower($file->getClientOriginalExtension());
            $sanitizedName = $this->sanitasiNamaBerkas($file->getClientOriginalName(), $ext);
            $mime = $file->getMimeType();
            $ukuran = $file->getSize();
            $hashSha256 = hash_file('sha256', $file->getRealPath());

            // Tentukan versi baru dan pertahankan maksimal 2 berkas unik per slot:
            // 1 dokumen pengajuan tepat sebelumnya (jika sudah pernah diajukan) + 1 dokumen terbaru.
            $versiBaru = 1;
            $berkasSebelumnya = null;
            $berkasSlotEksisting = new Collection;

            if ($pengajuan) {
                $pengajuanTerkunci = Pengajuan::query()
                    ->with('yudisium')
                    ->whereKey($pengajuan->id)
                    ->lockForUpdate()
                    ->first() ?? $pengajuan;

                $berkasSlotEksisting = Berkas::query()
                    ->where('pengajuan_id', $pengajuanTerkunci->id)
                    ->where('persyaratan_id', $persyaratan->id)
                    ->orderByDesc('versi')
                    ->orderByDesc('id')
                    ->get();

                $berkasSebelumnya = $this->tentukanBerkasPengajuanSebelumnya($pengajuanTerkunci, $berkasSlotEksisting);

                if ($berkasSebelumnya instanceof Berkas) {
                    $versiBaru = ((int) $berkasSebelumnya->versi) + 1;
                    $metadataSebelumnya = is_array($berkasSebelumnya->metadata) ? $berkasSebelumnya->metadata : [];
                    $metadataSebelumnya[self::META_PERNAH_DIAJUKAN] = true;

                    $berkasSebelumnya->aktif = false;
                    $berkasSebelumnya->metadata = $metadataSebelumnya;
                    $berkasSebelumnya->save();
                }
            }

            // Simpan berkas fisik ke disk privat 'local' dengan nama acak UUID
            $subfolder = $pengajuan
                ? "pengajuan/{$pengajuan->id}/{$persyaratan->kode_slot}"
                : "draf/{$persyaratan->kode_slot}";
            $namaFisikAcak = (string) Str::uuid().'.bin';
            $pathPrivat = $file->storeAs("berkas_privat/{$subfolder}", $namaFisikAcak, 'local');

            $isSensitif = $persyaratan->kelas_berkas === KelasBerkas::Naskah
                || str_contains(strtolower($persyaratan->kode_slot), 'naskah')
                || str_contains(strtolower($persyaratan->kode_slot), 'transkrip')
                || str_contains(strtolower($persyaratan->kode_slot), 'ktm')
                || str_contains(strtolower($persyaratan->kode_slot), 'ortu')
                || str_contains(strtolower($persyaratan->kode_slot), 'wali')
                || str_contains(strtolower($persyaratan->kode_slot), 'ttd')
                || str_contains(strtolower($persyaratan->kode_slot), 'paraf')
                || str_contains(strtolower($persyaratan->kode_slot), 'keuangan')
                || str_contains(strtolower($persyaratan->kode_slot), 'bayar');

            $berkas = Berkas::create([
                'pengajuan_id' => $pengajuan?->id,
                'persyaratan_id' => $persyaratan->id,
                'jenis' => JenisBerkas::Pengajuan,
                'versi' => $versiBaru,
                'aktif' => true,
                'path_privat' => $pathPrivat,
                'nama_asli' => $sanitizedName,
                'mime' => $mime,
                'ukuran' => $ukuran,
                'hash_sha256' => $hashSha256,
                'sensitif' => $isSensitif,
                'metadata' => array_merge([
                    self::META_PERNAH_DIAJUKAN => false,
                ], $metadataTambahan),
                'diunggah_oleh' => $user->id,
            ]);

            if ($pengajuan && $berkasSlotEksisting->isNotEmpty()) {
                $this->pangkasKeMaksimalDuaBerkas(
                    kandidat: $berkasSlotEksisting,
                    berkasAktifId: (int) $berkas->id,
                    berkasSebelumnyaId: $berkasSebelumnya?->id !== null ? (int) $berkasSebelumnya->id : null,
                );
            }

            // Catat log audit unggah berkas
            AuditLog::catat(
                aksi: $versiBaru > 1 ? 'unggah_ulang_berkas_revisi' : 'unggah_berkas_slot',
                objekTipe: 'berkas',
                objekId: (string) $berkas->id,
                data: [
                    'kode_slot' => $persyaratan->kode_slot,
                    'nama_asli' => $sanitizedName,
                    'versi' => $versiBaru,
                    'ukuran' => $ukuran,
                    'pengajuan_id' => $pengajuan?->id,
                ],
                pelaku: $user
            );

            return $berkas;
        });
    }

    /**
     * Simpan berkas surat pengantar kegiatan untuk peminjaman ruangan / inventaris.
     * Hanya berkas PDF maksimal 2 MB yang diizinkan (divalidasi magic bytes biner).
     *
     * @throws ValidationException
     */
    public function simpanSuratPengantar(UploadedFile $file, ?User $pengunggah = null): Berkas
    {
        $user = $pengunggah ?? (auth()->check() ? auth()->user() : null);
        if (! $user) {
            throw ValidationException::withMessages([
                'surat_pengantar' => 'Pengguna tidak terautentikasi.',
            ]);
        }

        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'surat_pengantar' => 'Berkas surat pengantar gagal diunggah atau rusak.',
            ]);
        }

        // Batas ukuran 2 MB (2 * 1024 * 1024 bita)
        $ukuranMaks = 2 * 1024 * 1024;
        if ($file->getSize() > $ukuranMaks) {
            throw ValidationException::withMessages([
                'surat_pengantar' => 'Ukuran berkas surat pengantar melebihi batas maksimal 2 MB.',
            ]);
        }

        // Ekstensi harus PDF
        $ext = strtolower($file->getClientOriginalExtension());
        if ($ext !== 'pdf') {
            throw ValidationException::withMessages([
                'surat_pengantar' => 'Berkas surat pengantar harus berformat PDF (.pdf).',
            ]);
        }

        // Periksa magic bytes / mime type
        $mimeSebenarnya = $file->getMimeType();
        $mimeValid = $this->petaMimeEkstensi['pdf'] ?? ['application/pdf'];
        if (! in_array($mimeSebenarnya, $mimeValid, true)) {
            throw ValidationException::withMessages([
                'surat_pengantar' => 'Isi berkas tidak cocok dengan format PDF yang sah. Berkas dicurigai rusak atau dipalsukan.',
            ]);
        }

        return DB::transaction(function () use ($file, $user, $ext) {
            $sanitizedName = $this->sanitasiNamaBerkas($file->getClientOriginalName(), $ext);
            $mime = $file->getMimeType();
            $ukuran = $file->getSize();
            $hashSha256 = hash_file('sha256', $file->getRealPath());

            $tahun = now()->year;
            $bulan = sprintf('%02d', now()->month);
            $hashNama = Str::random(32).'.'.$ext;
            $relPath = "berkas/{$tahun}/{$bulan}/{$hashNama}";

            Storage::disk('local')->putFileAs("berkas/{$tahun}/{$bulan}", $file, $hashNama);

            $berkas = Berkas::create([
                'pengajuan_id' => null,
                'persyaratan_id' => null,
                'jenis' => JenisBerkas::Pengajuan->value,
                'versi' => 1,
                'aktif' => true,
                'path_privat' => $relPath,
                'nama_asli' => $sanitizedName,
                'mime' => $mime,
                'ukuran' => $ukuran,
                'hash_sha256' => $hashSha256,
                'sensitif' => false,
                'diunggah_oleh' => $user->id,
            ]);

            AuditLog::catat(
                aksi: 'unggah_surat_pengantar_peminjaman',
                objekTipe: 'berkas',
                objekId: (string) $berkas->id,
                data: [
                    'nama_asli' => $sanitizedName,
                    'ukuran' => $ukuran,
                    'hash_sha256' => $hashSha256,
                ],
                pelaku: $user
            );

            return $berkas;
        });
    }

    /**
     * Simpan foto selfie peminjaman real-time (kamera browser) ke penyimpanan privat (UU PDP).
     *
     * @throws ValidationException
     */
    /**
     * @param  array{lat?: float|string|null, lng?: float|string|null, akurasi?: float|string|null, waktu_lokal?: string|null}|null  $metadata
     */
    public function simpanSelfie(UploadedFile $file, ?User $pengunggah = null, ?array $metadata = null): Berkas
    {
        $user = $pengunggah ?? (auth()->check() ? auth()->user() : null);
        if (! $user) {
            throw ValidationException::withMessages([
                'selfie' => 'Pengguna tidak terautentikasi.',
            ]);
        }

        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'selfie' => 'Foto selfie gagal diunggah atau data kamera rusak.',
            ]);
        }

        // Batas ukuran 5 MB
        $ukuranMaks = 5 * 1024 * 1024;
        if ($file->getSize() > $ukuranMaks) {
            throw ValidationException::withMessages([
                'selfie' => 'Ukuran foto selfie melebihi batas maksimal 5 MB.',
            ]);
        }

        // Ekstensi gambar yang sah
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            $ext = 'jpg';
        }

        $mimeSebenarnya = $file->getMimeType();
        $mimeValid = ['image/jpeg', 'image/png', 'image/jpg'];
        if (! in_array($mimeSebenarnya, $mimeValid, true)) {
            throw ValidationException::withMessages([
                'selfie' => 'Isi berkas selfie harus berupa citra gambar sah (JPG/PNG).',
            ]);
        }

        $metadataBersih = $this->bersihkanMetadataSelfie($metadata);

        return DB::transaction(function () use ($file, $user, $ext, $metadataBersih) {
            $sanitizedName = 'selfie_'.date('YmdHis').'_'.Str::random(8).'.'.$ext;
            $mime = $file->getMimeType();
            $ukuran = $file->getSize();
            $hashSha256 = hash_file('sha256', $file->getRealPath());

            $tahun = now()->year;
            $bulan = sprintf('%02d', now()->month);
            $hashNama = Str::random(32).'.'.$ext;
            $relPath = "berkas/selfie/{$tahun}/{$bulan}/{$hashNama}";

            Storage::disk('local')->putFileAs("berkas/selfie/{$tahun}/{$bulan}", $file, $hashNama);

            $berkas = Berkas::create([
                'pengajuan_id' => null,
                'persyaratan_id' => null,
                'jenis' => JenisBerkas::SelfiePeminjaman->value,
                'versi' => 1,
                'aktif' => true,
                'path_privat' => $relPath,
                'nama_asli' => $sanitizedName,
                'mime' => $mime,
                'ukuran' => $ukuran,
                'hash_sha256' => $hashSha256,
                'sensitif' => true, // UU PDP: foto wajah merupakan data privat sensitif
                'metadata' => $metadataBersih,
                'diunggah_oleh' => $user->id,
            ]);

            AuditLog::catat(
                aksi: 'unggah_foto_selfie_sarpras',
                objekTipe: 'berkas',
                objekId: (string) $berkas->id,
                data: [
                    'nama_asli' => $sanitizedName,
                    'ukuran' => $ukuran,
                    'hash_sha256' => $hashSha256,
                    'metadata' => $metadataBersih,
                ],
                pelaku: $user
            );

            return $berkas;
        });
    }

    /**
     * Normalisasi metadata swafoto dari request. GPS kosong tetap lolos.
     *
     * @param  array<string, mixed>|null  $metadata
     * @return array{lat: float|null, lng: float|null, akurasi: float|null, waktu_lokal: string|null, lokasi_tersedia: bool, jarak_kampus_m: int|null}
     */
    public function bersihkanMetadataSelfie(?array $metadata): array
    {
        $lat = isset($metadata['lat']) && $metadata['lat'] !== '' && is_numeric($metadata['lat'])
            ? (float) $metadata['lat']
            : null;
        $lng = isset($metadata['lng']) && $metadata['lng'] !== '' && is_numeric($metadata['lng'])
            ? (float) $metadata['lng']
            : null;
        $akurasi = isset($metadata['akurasi']) && $metadata['akurasi'] !== '' && is_numeric($metadata['akurasi'])
            ? (float) $metadata['akurasi']
            : null;
        $waktuLokal = isset($metadata['waktu_lokal']) && is_string($metadata['waktu_lokal']) && trim($metadata['waktu_lokal']) !== ''
            ? Str::limit(trim($metadata['waktu_lokal']), 80, '')
            : null;

        if ($lat !== null && ($lat < -90 || $lat > 90)) {
            $lat = null;
        }
        if ($lng !== null && ($lng < -180 || $lng > 180)) {
            $lng = null;
        }

        $jarakKampusM = ($lat !== null && $lng !== null)
            ? app(PengaturanService::class)->jarakDariKampusMeter($lat, $lng)
            : null;

        return [
            'lat' => $lat,
            'lng' => $lng,
            'akurasi' => $akurasi,
            'waktu_lokal' => $waktuLokal,
            'lokasi_tersedia' => $lat !== null && $lng !== null,
            'jarak_kampus_m' => $jarakKampusM,
        ];
    }

    /**
     * Simpan berkas prestasi mahasiswa (sertifikat atau dokumentasi).
     * Format: PDF, JPG, JPEG, PNG (maksimal 2 MB, validasi magic bytes).
     *
     * @throws ValidationException
     */
    public function simpanBerkasPrestasi(UploadedFile $file, string $tipe = 'sertifikat', ?User $pengunggah = null): Berkas
    {
        $user = $pengunggah ?? (auth()->check() ? auth()->user() : null);
        if (! $user) {
            throw ValidationException::withMessages([
                $tipe => 'Pengguna tidak terautentikasi.',
            ]);
        }

        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                $tipe => "Berkas {$tipe} gagal diunggah atau rusak.",
            ]);
        }

        // Batas ukuran 2 MB (2 * 1024 * 1024 bita)
        $ukuranMaks = 2 * 1024 * 1024;
        if ($file->getSize() > $ukuranMaks) {
            throw ValidationException::withMessages([
                $tipe => "Ukuran berkas {$tipe} melebihi batas maksimal 2 MB.",
            ]);
        }

        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            throw ValidationException::withMessages([
                $tipe => "Berkas {$tipe} harus berformat PDF, JPG, atau PNG.",
            ]);
        }

        // Periksa magic bytes / mime type
        $mimeSebenarnya = $file->getMimeType();
        $mimeValid = $this->petaMimeEkstensi[$ext] ?? ['application/pdf', 'image/jpeg', 'image/png'];
        if (! in_array($mimeSebenarnya, $mimeValid, true)) {
            throw ValidationException::withMessages([
                $tipe => "Isi biner berkas {$tipe} tidak cocok dengan format {$ext} yang sah. Berkas dicurigai rusak atau dipalsukan.",
            ]);
        }

        return DB::transaction(function () use ($file, $user, $ext, $tipe) {
            $sanitizedName = $this->sanitasiNamaBerkas($file->getClientOriginalName(), $ext);
            $mime = $file->getMimeType();
            $ukuran = $file->getSize();
            $hashSha256 = hash_file('sha256', $file->getRealPath());

            $tahun = now()->year;
            $bulan = sprintf('%02d', now()->month);
            $hashNama = Str::random(32).'.'.$ext;
            $relPath = "berkas_privat/prestasi/{$tahun}/{$bulan}/{$hashNama}";

            Storage::disk('local')->putFileAs("berkas_privat/prestasi/{$tahun}/{$bulan}", $file, $hashNama);

            $berkas = Berkas::create([
                'pengajuan_id' => null,
                'persyaratan_id' => null,
                'jenis' => JenisBerkas::Pengajuan->value,
                'versi' => 1,
                'aktif' => true,
                'path_privat' => $relPath,
                'nama_asli' => $sanitizedName,
                'mime' => $mime,
                'ukuran' => $ukuran,
                'hash_sha256' => $hashSha256,
                'sensitif' => false,
                'diunggah_oleh' => $user->id,
            ]);

            AuditLog::catat(
                aksi: "unggah_berkas_prestasi_{$tipe}",
                objekTipe: 'berkas',
                objekId: (string) $berkas->id,
                data: [
                    'tipe' => $tipe,
                    'nama_asli' => $sanitizedName,
                    'ukuran' => $ukuran,
                    'hash_sha256' => $hashSha256,
                ],
                pelaku: $user
            );

            return $berkas;
        });
    }

    /**
     * Simpan dokumen arsip organisasi mahasiswa (Ormawa) ke penyimpanan privat.
     * Format: PDF, DOC, DOCX, JPG, JPEG, PNG (maksimal 10 MB).
     *
     * @throws ValidationException
     */
    public function simpanBerkasOrmawa(
        UploadedFile $file,
        Ormawa $ormawa,
        string $jenisDokumen,
        ?User $pengunggah = null,
    ): Berkas {
        $user = $pengunggah ?? (auth()->check() ? auth()->user() : null);
        if (! $user) {
            throw ValidationException::withMessages([
                'berkas' => 'Pengguna tidak terautentikasi.',
            ]);
        }

        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'berkas' => 'Berkas gagal diunggah atau rusak. Silakan coba lagi.',
            ]);
        }

        if ($file->getSize() <= 0) {
            throw ValidationException::withMessages([
                'berkas' => 'Berkas kosong (0 bita) tidak diizinkan.',
            ]);
        }

        $ukuranMaksBita = 10 * 1024 * 1024;
        if ($file->getSize() > $ukuranMaksBita) {
            throw ValidationException::withMessages([
                'berkas' => 'Ukuran berkas melebihi batas maksimal 10 MB.',
            ]);
        }

        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'], true)) {
            throw ValidationException::withMessages([
                'berkas' => "Format berkas .{$ext} tidak diizinkan. Gunakan PDF, DOC, DOCX, JPG, atau PNG.",
            ]);
        }

        $mimeSebenarnya = $file->getMimeType();
        $mimeValid = $this->petaMimeEkstensi[$ext] ?? [];
        $cocokDocx = $ext === 'docx' && ($mimeSebenarnya === 'application/zip' || str_contains((string) $mimeSebenarnya, 'officedocument'));
        if (! $cocokDocx && (empty($mimeValid) || ! in_array($mimeSebenarnya, $mimeValid, true))) {
            throw ValidationException::withMessages([
                'berkas' => "Isi berkas tidak cocok dengan ekstensi .{$ext}. Berkas dicurigai rusak atau ekstensinya dipalsukan.",
            ]);
        }

        return DB::transaction(function () use ($file, $ormawa, $jenisDokumen, $user, $ext, $mimeSebenarnya) {
            $sanitizedName = $this->sanitasiNamaBerkas($file->getClientOriginalName(), $ext);
            $ukuran = $file->getSize();
            $hashSha256 = hash_file('sha256', $file->getRealPath());

            $namaFisikAcak = (string) Str::uuid().'.bin';
            $subfolder = "berkas_privat/ormawa/{$ormawa->id}/{$jenisDokumen}";
            $pathPrivat = $file->storeAs($subfolder, $namaFisikAcak, 'local');

            $berkas = Berkas::create([
                'pengajuan_id' => null,
                'persyaratan_id' => null,
                'jenis' => JenisBerkas::DokumenOrmawa,
                'versi' => 1,
                'aktif' => true,
                'path_privat' => $pathPrivat,
                'nama_asli' => $sanitizedName,
                'mime' => $mimeSebenarnya,
                'ukuran' => $ukuran,
                'hash_sha256' => $hashSha256,
                'sensitif' => false,
                'diunggah_oleh' => $user->id,
            ]);

            AuditLog::catat(
                aksi: 'unggah_berkas_ormawa',
                objekTipe: 'berkas',
                objekId: (string) $berkas->id,
                data: [
                    'ormawa_id' => $ormawa->id,
                    'jenis_dokumen' => $jenisDokumen,
                    'nama_asli' => $sanitizedName,
                    'ukuran' => $ukuran,
                    'hash_sha256' => $hashSha256,
                ],
                pelaku: $user
            );

            return $berkas;
        });
    }

    /**
     * Simpan berkas persyaratan pembayaran tagihan (KRS atau bukti transfer bank).
     * Format: PDF, JPG, JPEG, PNG (maksimal 2 MB, validasi magic bytes).
     *
     * @param  array<string, mixed>|null  $metadata
     *
     * @throws ValidationException
     */
    public function simpanBerkasTagihan(
        UploadedFile $file,
        JenisBerkas $jenis,
        string $slot = 'bukti_transfer',
        ?User $pengunggah = null,
        ?array $metadata = null,
        int $versi = 1,
    ): Berkas {
        $user = $pengunggah ?? (auth()->check() ? auth()->user() : null);
        if (! $user) {
            throw ValidationException::withMessages([
                $slot => 'Pengguna tidak terautentikasi.',
            ]);
        }

        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                $slot => "Berkas {$slot} gagal diunggah atau rusak.",
            ]);
        }

        $ukuranMaksMb = KelasBerkas::Bukti->ukuranMaksMb();
        $ukuranMaks = $ukuranMaksMb * 1024 * 1024;
        if ($file->getSize() > $ukuranMaks) {
            throw ValidationException::withMessages([
                $slot => "Ukuran berkas melebihi batas maksimal {$ukuranMaksMb} MB.",
            ]);
        }

        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            throw ValidationException::withMessages([
                $slot => 'Berkas harus berformat PDF, JPG, atau PNG.',
            ]);
        }

        $mimeSebenarnya = $file->getMimeType();
        $mimeValid = $this->petaMimeEkstensi[$ext] ?? ['application/pdf', 'image/jpeg', 'image/png'];
        if (! in_array($mimeSebenarnya, $mimeValid, true)) {
            throw ValidationException::withMessages([
                $slot => "Isi biner berkas tidak cocok dengan format {$ext} yang sah. Berkas dicurigai rusak atau dipalsukan.",
            ]);
        }

        return DB::transaction(function () use ($file, $jenis, $slot, $user, $ext, $metadata, $versi) {
            $sanitizedName = $this->sanitasiNamaBerkas($file->getClientOriginalName(), $ext);
            $mime = $file->getMimeType();
            $ukuran = $file->getSize();
            $hashSha256 = hash_file('sha256', $file->getRealPath());

            $tahun = now()->year;
            $bulan = sprintf('%02d', now()->month);
            $hashNama = Str::random(32).'.'.$ext;
            $folder = "berkas_privat/tagihan/{$tahun}/{$bulan}";
            $relPath = "{$folder}/{$hashNama}";

            Storage::disk('local')->putFileAs($folder, $file, $hashNama);

            $berkas = Berkas::create([
                'pengajuan_id' => null,
                'persyaratan_id' => null,
                'jenis' => $jenis->value,
                'versi' => max(1, $versi),
                'aktif' => true,
                'path_privat' => $relPath,
                'nama_asli' => $sanitizedName,
                'mime' => $mime,
                'ukuran' => $ukuran,
                'hash_sha256' => $hashSha256,
                'sensitif' => false,
                'metadata' => $metadata,
                'diunggah_oleh' => $user->id,
            ]);

            AuditLog::catat(
                aksi: "unggah_berkas_tagihan_{$slot}",
                objekTipe: 'berkas',
                objekId: (string) $berkas->id,
                data: [
                    'nama_asli' => $sanitizedName,
                    'jenis' => $jenis->value,
                    'ukuran' => $ukuran,
                    'hash_sha256' => $hashSha256,
                    'metadata' => $metadata,
                ],
                pelaku: $user
            );

            return $berkas;
        });
    }

    /**
     * Validasi biner, ukuran maksimum dinamis, dan ekstensi berkas.
     *
     * @throws ValidationException
     */
    public function validasiBerkas(UploadedFile $file, PersyaratanLayanan $persyaratan): void
    {
        // 1. Periksa berkas rusak atau gagal unggah
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'berkas' => 'Berkas rusak atau gagal diunggah ke server. Silakan coba lagi.',
            ]);
        }

        // 2. Periksa berkas kosong (0 bita)
        if ($file->getSize() <= 0) {
            throw ValidationException::withMessages([
                'berkas' => 'Berkas kosong (0 bita) tidak diizinkan. Unggah berkas yang memiliki konten.',
            ]);
        }

        // 3. Periksa ukuran maksimum yang dibaca dari basis data (bukan kode mati)
        $ukuranMaksMb = $persyaratan->ukuran_maks_mb;
        $ukuranMaksBita = $ukuranMaksMb * 1024 * 1024;

        if ($file->getSize() > $ukuranMaksBita) {
            throw ValidationException::withMessages([
                'berkas' => "Berkas melebihi {$ukuranMaksMb} MB. Perkecil ukuran atau ubah format.",
            ]);
        }

        // 4. Periksa ekstensi berkas
        $ekstensiDiizinkan = array_map(
            fn ($item) => strtolower(trim($item)),
            explode(',', $persyaratan->format_diizinkan)
        );

        // Naskah plagiasi Turnitin khusus format Microsoft Word (.doc / .docx), bukan PDF
        if ($persyaratan->kode_slot === 'turnitin_naskah') {
            $ekstensiDiizinkan = ['doc', 'docx'];
        }

        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, $ekstensiDiizinkan, true) && ! ($ext === 'jpeg' && in_array('jpg', $ekstensiDiizinkan, true))) {
            if ($persyaratan->kode_slot === 'turnitin_naskah') {
                throw ValidationException::withMessages([
                    'berkas' => "Naskah Turnitin hanya menerima berkas format Microsoft Word (.doc atau .docx), bukan .{$ext}.",
                ]);
            }

            throw ValidationException::withMessages([
                'berkas' => "Format berkas .{$ext} tidak diizinkan. Gunakan salah satu format berikut: {$persyaratan->format_diizinkan}.",
            ]);
        }

        // 5. Periksa tanda tangan biner dan MIME sebenarnya untuk mencegah pemalsuan ekstensi
        $mimeSebenarnya = $file->getMimeType();
        $mimeValid = $this->petaMimeEkstensi[$ext] ?? [];

        if (empty($mimeValid) || ! in_array($mimeSebenarnya, $mimeValid, true)) {
            // Toleransi kasus khusus DOCX di beberapa sistem operasi yang mendeteksi application/zip
            if ($ext === 'docx' && ($mimeSebenarnya === 'application/zip' || str_contains($mimeSebenarnya, 'officedocument'))) {
                return;
            }

            throw ValidationException::withMessages([
                'berkas' => "Isi berkas tidak cocok dengan ekstensi .{$ext}. Berkas dicurigai rusak atau ekstensinya dipalsukan.",
            ]);
        }
    }

    /**
     * Sanitasi nama asli berkas untuk mencegah path traversal dan injeksi karakter berbahaya.
     */
    public function sanitasiNamaBerkas(string $namaAsli, string $ekstensi): string
    {
        $namaDasar = pathinfo($namaAsli, PATHINFO_FILENAME);
        // Hapus karakter selain alfanumerik, spasi, dash, dan underscore
        $bersih = preg_replace('/[^a-zA-Z0-9_\-\s]/', '', $namaDasar);
        $bersih = trim(preg_replace('/\s+/', ' ', (string) $bersih));

        if (empty($bersih)) {
            $bersih = 'dokumen_'.substr(md5(uniqid((string) mt_rand(), true)), 0, 8);
        }

        return substr($bersih, 0, 150).'.'.$ekstensi;
    }

    /**
     * Simpan berkas identitas/profil pengguna (KTM, Identitas, SK Jabatan) dengan batas maksimal
     * 2 berkas unik per jenis (1 berkas tepat sebelumnya + 1 berkas terbaru).
     */
    public function simpanBerkasProfil(
        UploadedFile $file,
        User $user,
        JenisBerkas $jenisBerkas,
        ?User $pelaku = null,
    ): Berkas {
        return DB::transaction(function () use ($file, $user, $jenisBerkas, $pelaku): Berkas {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $profilEksisting = BerkasProfil::query()
                ->where('user_id', $user->id)
                ->where('jenis', $jenisBerkas->value)
                ->with('berkas')
                ->orderByDesc('id')
                ->get();

            $berkasEksisting = $profilEksisting
                ->pluck('berkas')
                ->filter(static fn (mixed $item): bool => $item instanceof Berkas)
                ->unique(static fn (Berkas $item): int => (int) $item->id)
                ->sort(static function (Berkas $a, Berkas $b): int {
                    $cmpVersi = (int) $b->versi <=> (int) $a->versi;

                    return $cmpVersi !== 0 ? $cmpVersi : ((int) $b->id <=> (int) $a->id);
                })
                ->values();

            /** @var Berkas|null $berkasSebelumnya */
            $berkasSebelumnya = $berkasEksisting->firstWhere('aktif', true) ?? $berkasEksisting->first();
            $versiBaru = $berkasSebelumnya instanceof Berkas ? ((int) $berkasSebelumnya->versi) + 1 : 1;

            if ($berkasSebelumnya instanceof Berkas) {
                $metadataSebelumnya = is_array($berkasSebelumnya->metadata) ? $berkasSebelumnya->metadata : [];
                $metadataSebelumnya[self::META_PERNAH_DIAJUKAN] = true;
                $berkasSebelumnya->aktif = false;
                $berkasSebelumnya->metadata = $metadataSebelumnya;
                $berkasSebelumnya->save();
            }

            $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
            $sanitizedName = $this->sanitasiNamaBerkas($file->getClientOriginalName(), $ext);
            $randomName = Str::random(40).'.'.$ext;
            $pathPrivat = $file->storeAs('berkas/identitas', $randomName, 'local');
            $hashSha256 = hash_file('sha256', $file->getRealPath());
            $mime = $file->getMimeType() ?: ($file->getClientMimeType() ?: 'application/octet-stream');

            $metadataBaru = [
                'user_profil_id' => (int) $user->id,
                'jenis_profil' => $jenisBerkas->value,
                self::META_PERNAH_DIAJUKAN => true,
            ];
            if ($pelaku instanceof User && (int) $pelaku->id !== (int) $user->id) {
                $metadataBaru['diganti_oleh_id'] = (int) $pelaku->id;
            }

            $berkasBaru = Berkas::create([
                'pengajuan_id' => null,
                'persyaratan_id' => null,
                'jenis' => $jenisBerkas,
                'versi' => $versiBaru,
                'aktif' => true,
                'path_privat' => $pathPrivat,
                'nama_asli' => $sanitizedName,
                'mime' => $mime,
                'ukuran' => $file->getSize(),
                'hash_sha256' => $hashSha256,
                'sensitif' => true,
                'metadata' => $metadataBaru,
                'diunggah_oleh' => $user->id,
            ]);

            BerkasProfil::create([
                'user_id' => $user->id,
                'jenis' => $jenisBerkas->value,
                'periode_id' => null,
                'berkas_id' => $berkasBaru->id,
            ]);

            $berkasSebelumnyaId = $berkasSebelumnya instanceof Berkas ? (int) $berkasSebelumnya->id : null;

            $idsDipertahankan = array_values(array_filter([(int) $berkasBaru->id, $berkasSebelumnyaId]));
            BerkasProfil::query()
                ->where('user_id', $user->id)
                ->where('jenis', $jenisBerkas->value)
                ->whereNotIn('berkas_id', $idsDipertahankan)
                ->delete();

            $this->pangkasKeMaksimalDuaBerkas(
                kandidat: $berkasEksisting,
                berkasAktifId: (int) $berkasBaru->id,
                berkasSebelumnyaId: $berkasSebelumnyaId,
            );

            return $berkasBaru;
        });
    }

    /**
     * Perbarui metadata (serta status aktif/versi opsional) pada satu berkas secara aman.
     *
     * @param  array<string, mixed>  $metadataTambahan
     */
    public function perbaruiMetadataBerkas(
        int $berkasId,
        array $metadataTambahan,
        ?bool $aktif = null,
        ?int $versi = null,
    ): ?Berkas {
        $berkas = Berkas::query()->find($berkasId);
        if (! $berkas instanceof Berkas) {
            return null;
        }

        $metadata = is_array($berkas->metadata) ? $berkas->metadata : [];
        $berkas->metadata = array_merge($metadata, $metadataTambahan);

        if ($aktif !== null) {
            $berkas->aktif = $aktif;
        }

        if ($versi !== null) {
            $berkas->versi = max(1, $versi);
        }

        $berkas->save();

        return $berkas;
    }

    /**
     * Ringkas daftar berkas pada satu slot menjadi maksimal 2 berkas unik:
     * 1 dokumen aktif terbaru dan maksimal 1 dokumen tepat sebelumnya.
     *
     * @param  iterable<int, Berkas>  $berkasSlot
     * @return array{aktif: Berkas|null, sebelumnya: Berkas|null, daftar: SupportCollection<int, Berkas>}
     */
    public static function ringkasDuaVersiSlot(iterable $berkasSlot, ?Berkas $berkasAktif = null): array
    {
        $koleksi = collect($berkasSlot)
            ->filter(static fn (mixed $item): bool => $item instanceof Berkas);

        if ($berkasAktif instanceof Berkas) {
            $koleksi->push($berkasAktif);
        }

        $terurutDesc = $koleksi
            ->unique(static fn (Berkas $item): int => (int) $item->id)
            ->sort(static function (Berkas $a, Berkas $b): int {
                $cmpVersi = (int) $b->versi <=> (int) $a->versi;

                return $cmpVersi !== 0 ? $cmpVersi : ((int) $b->id <=> (int) $a->id);
            })
            ->values();

        $aktif = $terurutDesc->firstWhere('aktif', true)
            ?? ($berkasAktif instanceof Berkas && $berkasAktif->aktif ? $berkasAktif : null);

        $kandidatSebelumnya = $aktif instanceof Berkas
            ? $terurutDesc
                ->reject(static fn (Berkas $item): bool => (int) $item->id === (int) $aktif->id)
                ->values()
            : $terurutDesc;

        $sebelumnya = $kandidatSebelumnya->first(
            static fn (Berkas $item): bool => (bool) ($item->metadata[self::META_PERNAH_DIAJUKAN] ?? false) === true
        ) ?? $kandidatSebelumnya->first();

        $daftar = collect([$sebelumnya, $aktif])
            ->filter(static fn (mixed $item): bool => $item instanceof Berkas)
            ->unique(static fn (Berkas $item): int => (int) $item->id)
            ->values();

        return [
            'aktif' => $aktif instanceof Berkas ? $aktif : null,
            'sebelumnya' => $sebelumnya instanceof Berkas ? $sebelumnya : null,
            'daftar' => $daftar,
        ];
    }

    /**
     * Tandai berkas aktif setiap slot pengajuan sebagai telah diajukan,
     * lalu pangkas setiap slot agar hanya menyisakan maksimal 2 berkas unik
     * (dokumen pengajuan tepat sebelumnya dan dokumen terbaru).
     */
    public function tandaiBerkasPengajuanDiajukan(Pengajuan $pengajuan): void
    {
        $berkasPerSlot = Berkas::query()
            ->with('persyaratan')
            ->where('pengajuan_id', $pengajuan->id)
            ->whereNotNull('persyaratan_id')
            ->orderByDesc('versi')
            ->orderByDesc('id')
            ->get()
            ->groupBy('persyaratan_id');

        foreach ($berkasPerSlot as $slotBerkas) {
            $contoh = $slotBerkas->first();
            if ($contoh?->persyaratan?->kelas_berkas === KelasBerkas::Admin) {
                continue;
            }

            /** @var Berkas|null $aktif */
            $aktif = $slotBerkas->firstWhere('aktif', true);
            if (! $aktif instanceof Berkas) {
                continue;
            }

            $metadataAktif = is_array($aktif->metadata) ? $aktif->metadata : [];
            $metadataAktif[self::META_PERNAH_DIAJUKAN] = true;
            $aktif->metadata = $metadataAktif;
            $aktif->save();

            $sebelumnya = $slotBerkas
                ->reject(static fn (Berkas $item): bool => (int) $item->id === (int) $aktif->id)
                ->first(static fn (Berkas $item): bool => (bool) ($item->metadata[self::META_PERNAH_DIAJUKAN] ?? false) === true);

            $this->pangkasKeMaksimalDuaBerkas(
                kandidat: $slotBerkas,
                berkasAktifId: (int) $aktif->id,
                berkasSebelumnyaId: $sebelumnya instanceof Berkas ? (int) $sebelumnya->id : null,
            );
        }
    }

    /**
     * Tandai berkas aktif pengajuan sebagai dokumen yang pernah diajukan / dikembalikan
     * agar menjadi acuan tunggal "dokumen pengajuan tepat sebelumnya" saat pemohon merevisi.
     */
    public function tandaiBerkasPengajuanDikembalikan(Pengajuan $pengajuan): void
    {
        $berkasAktif = Berkas::query()
            ->with('persyaratan')
            ->where('pengajuan_id', $pengajuan->id)
            ->whereNotNull('persyaratan_id')
            ->where('aktif', true)
            ->get();

        foreach ($berkasAktif as $berkas) {
            if ($berkas->persyaratan?->kelas_berkas === KelasBerkas::Admin) {
                continue;
            }

            $metadata = is_array($berkas->metadata) ? $berkas->metadata : [];
            if (($metadata[self::META_PERNAH_DIAJUKAN] ?? false) !== true) {
                $metadata[self::META_PERNAH_DIAJUKAN] = true;
                $berkas->metadata = $metadata;
                $berkas->save();
            }
        }
    }

    /**
     * Pertahankan maksimal 2 berkas unik dalam satu slot (berkas aktif terbaru dan maksimal
     * 1 berkas tepat sebelumnya); berkas lain yang lebih lama dihapus beserta fisik tak terpakai.
     *
     * @param  iterable<int, Berkas>  $kandidat
     */
    public function pangkasKeMaksimalDuaBerkas(
        iterable $kandidat,
        int $berkasAktifId,
        ?int $berkasSebelumnyaId = null,
    ): void {
        if ($berkasSebelumnyaId === $berkasAktifId) {
            $berkasSebelumnyaId = null;
        }

        $unik = collect($kandidat)
            ->filter(static fn (mixed $item): bool => $item instanceof Berkas)
            ->unique(static fn (Berkas $item): int => (int) $item->id)
            ->values();

        foreach ($unik as $item) {
            $id = (int) $item->id;

            if ($id === $berkasAktifId) {
                if (! $item->aktif) {
                    $item->aktif = true;
                    $item->save();
                }

                continue;
            }

            if ($berkasSebelumnyaId !== null && $id === $berkasSebelumnyaId) {
                if ($item->aktif) {
                    $item->aktif = false;
                    $item->save();
                }

                continue;
            }

            $this->hapusBerkasInternal($item);
        }
    }

    /**
     * Periksa apakah berkas masih direferensikan secara aktif oleh tabel non-pengajuan
     * (profil, peminjaman sarpras, prestasi, perubahan data, tagihan, ormawa, atau penilaian PA).
     */
    public function berkasDireferensikanAktif(Berkas $berkas): bool
    {
        $id = $berkas->id;

        if (Schema::hasTable('ormawa_dokumen') && OrmawaDokumen::query()->where('berkas_id', $id)->exists()) {
            return true;
        }

        if (Schema::hasTable('prestasi_mahasiswa') && PrestasiMahasiswa::query()
            ->where('berkas_sertifikat_id', $id)
            ->orWhere('berkas_dokumentasi_id', $id)
            ->exists()) {
            return true;
        }

        if (Schema::hasTable('berkas_profil') && BerkasProfil::query()->where('berkas_id', $id)->exists()) {
            return true;
        }

        if (Schema::hasTable('peminjaman_ruangan') && DB::table('peminjaman_ruangan')
            ->where('surat_pengantar_berkas_id', $id)
            ->orWhere('selfie_mulai_berkas_id', $id)
            ->orWhere('selfie_selesai_berkas_id', $id)
            ->exists()) {
            return true;
        }

        if (Schema::hasTable('peminjaman_inventaris') && DB::table('peminjaman_inventaris')
            ->where('surat_pengantar_berkas_id', $id)
            ->orWhere('selfie_mulai_berkas_id', $id)
            ->orWhere('selfie_selesai_berkas_id', $id)
            ->exists()) {
            return true;
        }

        if (Schema::hasTable('permohonan_perubahan_data') && DB::table('permohonan_perubahan_data')
            ->where('berkas_bukti_id', $id)
            ->exists()) {
            return true;
        }

        if (Schema::hasTable('tagihan_mahasiswa') && DB::table('tagihan_mahasiswa')
            ->where('berkas_krs_id', $id)
            ->orWhere('berkas_bukti_transfer_id', $id)
            ->orWhere('berkas_bukti_siakad_id', $id)
            ->exists()) {
            return true;
        }

        if (Schema::hasTable('penilaian_persyaratan_pa') && DB::table('penilaian_persyaratan_pa')
            ->where('berkas_id', $id)
            ->exists()) {
            return true;
        }

        if (Schema::hasTable('cuti_mahasiswa') && Schema::hasColumn('cuti_mahasiswa', 'berkas_sk_id') && DB::table('cuti_mahasiswa')
            ->where('berkas_sk_id', $id)
            ->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Hapus baris berkas beserta berkas fisiknya secara aman
     * (tidak menghapus baris yang masih direferensikan tabel aktif lain
     * dan tidak menghapus berkas fisik yang masih dirujuk Berkas atau Dokumen lain).
     */
    public function hapusBerkasInternal(Berkas $berkas): bool
    {
        if ($this->berkasDireferensikanAktif($berkas)) {
            return false;
        }

        $path = $berkas->path_privat;
        $terhapus = (bool) $berkas->delete();

        if ($terhapus && $path) {
            $masihDipakaiBerkas = Berkas::query()
                ->where('path_privat', $path)
                ->exists();
            $masihDipakaiDokumen = Schema::hasTable('dokumen')
                && Dokumen::query()->where('path_berkas', $path)->exists();

            if (! $masihDipakaiBerkas && ! $masihDipakaiDokumen && Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
        }

        return $terhapus;
    }

    /**
     * Tentukan dokumen pengajuan tepat sebelumnya untuk sebuah slot pengajuan.
     * Mengembalikan null bila pengajuan masih draf murni yang belum pernah diserahkan.
     *
     * @param  Collection<int, Berkas>  $berkasSlotTerurutDesc
     */
    protected function tentukanBerkasPengajuanSebelumnya(Pengajuan $pengajuan, Collection $berkasSlotTerurutDesc): ?Berkas
    {
        if ($berkasSlotTerurutDesc->isEmpty()) {
            return null;
        }

        // Prioritas 1: berkas terakhir yang secara eksplisit pernah diajukan / dikembalikan.
        $pernahDiajukan = $berkasSlotTerurutDesc->first(
            static fn (Berkas $item): bool => (bool) ($item->metadata[self::META_PERNAH_DIAJUKAN] ?? false) === true
        );
        if ($pernahDiajukan instanceof Berkas) {
            return $pernahDiajukan;
        }

        // Prioritas 2 (kompatibilitas data lama): pengajuan sudah punya tiket / status non-draf / revisi PA yudisium.
        $tahapYudisium = $pengajuan->yudisium?->tahap;
        $tahapYudisiumValue = $tahapYudisium instanceof TahapYudisium ? $tahapYudisium->value : (string) ($tahapYudisium ?? '');
        $sudahMasukSiklusPengajuan = $pengajuan->status !== StatusPengajuan::Draf
            || $tahapYudisiumValue === TahapYudisium::RevisiMahasiswa->value
            || filled($pengajuan->nomor_tiket);

        if (! $sudahMasukSiklusPengajuan) {
            return null;
        }

        $kandidat = $berkasSlotTerurutDesc->firstWhere('aktif', true) ?? $berkasSlotTerurutDesc->first();

        return $kandidat instanceof Berkas ? $kandidat : null;
    }

    /**
     * Periksa apakah berkas yang ingin dihapus pemohon merupakan dokumen pengajuan sebelumnya
     * yang wajib dipertahankan sebagai arsip nonaktif saat masa revisi.
     */
    protected function harusSimpanSebagaiRiwayatSebelumnya(Berkas $berkas): bool
    {
        if (! $berkas->pengajuan_id || ! $berkas->persyaratan_id) {
            return false;
        }

        $pengajuan = $berkas->pengajuan()->with('yudisium')->first();
        if (! $pengajuan instanceof Pengajuan) {
            return false;
        }

        $tahapYudisium = $pengajuan->yudisium?->tahap;
        $tahapYudisiumValue = $tahapYudisium instanceof TahapYudisium ? $tahapYudisium->value : (string) ($tahapYudisium ?? '');

        $dalamMasaRevisi = in_array($pengajuan->status, [StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak], true)
            || $tahapYudisiumValue === TahapYudisium::RevisiMahasiswa->value;

        if (! $dalamMasaRevisi) {
            return false;
        }

        if ((bool) ($berkas->metadata[self::META_PERNAH_DIAJUKAN] ?? false) === true) {
            return true;
        }

        // Kompatibilitas data lama: bila belum ada satupun berkas bertanda pernah_diajukan pada slot ini,
        // berkas aktif yang sedang dikembalikan tetap dipertahankan sebagai riwayat pengajuan sebelumnya.
        $adaBertanda = Berkas::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('persyaratan_id', $berkas->persyaratan_id)
            ->get()
            ->contains(static fn (Berkas $item): bool => (bool) ($item->metadata[self::META_PERNAH_DIAJUKAN] ?? false) === true);

        return ! $adaBertanda && (bool) $berkas->aktif;
    }

    /**
     * Dapatkan riwayat versi berkas pada sebuah slot persyaratan (maksimal 2 versi unik: terbaru & tepat sebelumnya).
     *
     * @return Collection<int, Berkas>
     */
    public function riwayatVersi(Pengajuan $pengajuan, PersyaratanLayanan $persyaratan): Collection
    {
        $berkasSlot = Berkas::where('pengajuan_id', $pengajuan->id)
            ->where('persyaratan_id', $persyaratan->id)
            ->orderByDesc('versi')
            ->orderByDesc('id')
            ->get();

        $ringkas = self::ringkasDuaVersiSlot($berkasSlot);

        return new Collection(array_values(array_filter([
            $ringkas['aktif'],
            $ringkas['sebelumnya'],
        ])));
    }

    /**
     * Hapus berkas fisik dan rekord berkas (atau nonaktifkan sebagai riwayat bila berkas pengajuan sebelumnya saat revisi).
     */
    public function hapusBerkas(Berkas $berkas, ?User $pelaku = null): bool
    {
        $user = $pelaku ?? auth()->user();

        return DB::transaction(function () use ($berkas, $user) {
            if ($this->harusSimpanSebagaiRiwayatSebelumnya($berkas)) {
                $metadata = is_array($berkas->metadata) ? $berkas->metadata : [];
                $metadata[self::META_PERNAH_DIAJUKAN] = true;

                $berkas->aktif = false;
                $berkas->metadata = $metadata;
                $berkas->save();

                AuditLog::catat(
                    aksi: 'hapus_berkas_slot',
                    objekTipe: 'berkas',
                    objekId: (string) $berkas->id,
                    data: [
                        'nama_asli' => $berkas->nama_asli,
                        'versi' => $berkas->versi,
                        'pengajuan_id' => $berkas->pengajuan_id,
                        'dipertahankan_sebagai_riwayat' => true,
                    ],
                    pelaku: $user
                );

                return true;
            }

            AuditLog::catat(
                aksi: 'hapus_berkas_slot',
                objekTipe: 'berkas',
                objekId: (string) $berkas->id,
                data: [
                    'nama_asli' => $berkas->nama_asli,
                    'versi' => $berkas->versi,
                    'pengajuan_id' => $berkas->pengajuan_id,
                ],
                pelaku: $user
            );

            return $this->hapusBerkasInternal($berkas);
        });
    }

    /**
     * Bersihkan berkas draf yatim (hanya berkas persyaratan/pengajuan tanpa pengajuan yang lebih tua dari X hari
     * dan tidak direferensikan oleh entitas aktif mana pun).
     */
    public function bersihkanBerkasYatim(int $hari = 7): int
    {
        $batasWaktu = now()->subDays($hari);

        $berkasYatim = Berkas::whereNull('pengajuan_id')
            ->whereIn('jenis', [
                JenisBerkas::Persyaratan->value,
                JenisBerkas::Pengajuan->value,
            ])
            ->where(function ($q): void {
                $q->whereNull('path_privat')
                    ->orWhere('path_privat', 'not like', 'berkas_privat/tagihan/%');
            })
            ->where('created_at', '<', $batasWaktu)
            ->get();

        $jumlahDihapus = 0;
        foreach ($berkasYatim as $berkas) {
            if ($this->hapusBerkasInternal($berkas)) {
                $jumlahDihapus++;
            }
        }

        return $jumlahDihapus;
    }
}
