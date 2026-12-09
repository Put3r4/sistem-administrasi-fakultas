<?php

namespace App\Services;

use App\Enums\JenisBerkas;
use App\Enums\KelasBerkas;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\Ormawa;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BerkasService
{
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
    ): Berkas {
        $user = $pengunggah ?? (auth()->check() ? auth()->user() : null);
        if (! $user) {
            throw ValidationException::withMessages([
                'berkas' => 'Pengguna tidak terautentikasi.',
            ]);
        }

        // 1. Validasi integritas biner, ukuran, dan format berkas dari database
        $this->validasiBerkas($file, $persyaratan);

        return DB::transaction(function () use ($file, $persyaratan, $pengajuan, $user) {
            $ext = strtolower($file->getClientOriginalExtension());
            $sanitizedName = $this->sanitasiNamaBerkas($file->getClientOriginalName(), $ext);
            $mime = $file->getMimeType();
            $ukuran = $file->getSize();
            $hashSha256 = hash_file('sha256', $file->getRealPath());

            // Tentukan versi baru (hanya 1 berkas aktif per slot per pengajuan)
            $versiBaru = 1;
            if ($pengajuan) {
                $maxVersi = Berkas::where('pengajuan_id', $pengajuan->id)
                    ->where('persyaratan_id', $persyaratan->id)
                    ->max('versi');

                if ($maxVersi !== null) {
                    $versiBaru = $maxVersi + 1;
                    // Nonaktifkan versi lama
                    Berkas::where('pengajuan_id', $pengajuan->id)
                        ->where('persyaratan_id', $persyaratan->id)
                        ->update(['aktif' => false]);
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
                'diunggah_oleh' => $user->id,
            ]);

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

        return DB::transaction(function () use ($file, $jenis, $slot, $user, $ext, $metadata) {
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
                'versi' => 1,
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

        // Naskah skripsi Turnitin (M5-5) mengizinkan PDF, DOC, atau DOCX
        if ($persyaratan->kode_slot === 'turnitin_naskah' && ! in_array('pdf', $ekstensiDiizinkan, true)) {
            $ekstensiDiizinkan[] = 'pdf';
        }

        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, $ekstensiDiizinkan, true) && ! ($ext === 'jpeg' && in_array('jpg', $ekstensiDiizinkan, true))) {
            $formatDisplay = $persyaratan->kode_slot === 'turnitin_naskah' ? 'DOC, DOCX, PDF' : $persyaratan->format_diizinkan;
            throw ValidationException::withMessages([
                'berkas' => "Format berkas .{$ext} tidak diizinkan. Gunakan salah satu format berikut: {$formatDisplay}.",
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
     * Dapatkan riwayat seluruh versi berkas pada sebuah slot persyaratan.
     *
     * @return Collection<int, Berkas>
     */
    public function riwayatVersi(Pengajuan $pengajuan, PersyaratanLayanan $persyaratan): Collection
    {
        return Berkas::where('pengajuan_id', $pengajuan->id)
            ->where('persyaratan_id', $persyaratan->id)
            ->orderBy('versi', 'desc')
            ->get();
    }

    /**
     * Hapus berkas fisik dan rekord berkas (hanya untuk status draf / belum diajukan).
     */
    public function hapusBerkas(Berkas $berkas, ?User $pelaku = null): bool
    {
        $user = $pelaku ?? auth()->user();

        return DB::transaction(function () use ($berkas, $user) {
            if ($berkas->path_privat && Storage::disk('local')->exists($berkas->path_privat)) {
                Storage::disk('local')->delete($berkas->path_privat);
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

            return (bool) $berkas->delete();
        });
    }

    /**
     * Bersihkan berkas draf yatim (berkas draf tanpa pengajuan yang lebih tua dari X hari).
     */
    public function bersihkanBerkasYatim(int $hari = 7): int
    {
        $batasWaktu = now()->subDays($hari);

        $berkasYatim = Berkas::whereNull('pengajuan_id')
            ->where('jenis', '!=', JenisBerkas::DokumenOrmawa->value)
            ->where('jenis', '!=', JenisBerkas::BuktiPembayaranTagihan->value)
            ->where(function ($q): void {
                $q->whereNull('path_privat')
                    ->orWhere('path_privat', 'not like', 'berkas_privat/tagihan/%');
            })
            ->where('created_at', '<', $batasWaktu)
            ->get();

        $jumlahDihapus = 0;
        foreach ($berkasYatim as $berkas) {
            if ($berkas->path_privat && Storage::disk('local')->exists($berkas->path_privat)) {
                Storage::disk('local')->delete($berkas->path_privat);
            }
            $berkas->delete();
            $jumlahDihapus++;
        }

        return $jumlahDihapus;
    }
}
