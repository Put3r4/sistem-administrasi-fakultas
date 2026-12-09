<?php

namespace App\Services;

use App\Enums\JenisBerkas;
use App\Enums\StatusOrmawa;
use App\Models\AuditLog;
use App\Models\Ormawa;
use App\Models\OrmawaDokumen;
use App\Models\OrmawaRiwayat;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class OrmawaService
{
    public function __construct(
        protected BerkasService $berkasService,
    ) {}

    /**
     * Sinkronkan data ormawa dan seluruh dokumen persyaratan aktif dari pengajuan SK Ormawa yang disetujui.
     */
    public function sinkronkanDariPengajuanDisetujui(
        Pengajuan $pengajuan,
        User $pelaku,
        ?string $catatan = null
    ): ?Ormawa {
        $pengajuan->loadMissing(['layanan', 'user.profilMahasiswa.prodi']);
        $layanan = $pengajuan->layanan;

        if (! $layanan || ($layanan->kode !== 'sk-ormawa' && $layanan->slug !== 'sk-ormawa')) {
            return null;
        }

        return DB::transaction(function () use ($pengajuan, $pelaku, $catatan): Ormawa {
            $snapshot = is_array($pengajuan->snapshot_data) ? $pengajuan->snapshot_data : [];
            $dataForm = is_array($snapshot['data_form'] ?? null) ? $snapshot['data_form'] : [];
            $pemohon = is_array($snapshot['pemohon'] ?? null) ? $snapshot['pemohon'] : [];

            $namaOrmawa = trim((string) ($dataForm['nama_ormawa'] ?? ''));
            if ($namaOrmawa === '') {
                $tiket = $pengajuan->nomor_tiket ?: $pengajuan->id;
                $namaOrmawa = "Ormawa ({$tiket})";
            }

            $periode = $this->nullJikaKosong($dataForm['periode_kepengurusan'] ?? null);
            $catatanForm = $this->nullJikaKosong($dataForm['catatan'] ?? null);
            $namaPj = $this->nullJikaKosong($pemohon['nama'] ?? $pengajuan->user?->nama ?? $pengajuan->user?->name);
            $nimPj = $this->nullJikaKosong($pemohon['nim'] ?? $pengajuan->user?->profilMahasiswa?->nim);
            $prodiPj = $this->nullJikaKosong($pemohon['prodi'] ?? $pengajuan->user?->profilMahasiswa?->prodi?->nama);
            $jenis = Ormawa::deteksiJenisDariNama($namaOrmawa);

            $ormawa = Ormawa::query()
                ->whereRaw('LOWER(nama) = ?', [mb_strtolower($namaOrmawa)])
                ->lockForUpdate()
                ->first();

            $perubahanData = [];
            if (! $ormawa) {
                $atributBaru = [
                    'nama' => $namaOrmawa,
                    'jenis' => $jenis,
                    'periode_kepengurusan' => $periode,
                    'penanggung_jawab_user_id' => $pengajuan->user_id,
                    'nama_penanggung_jawab' => $namaPj,
                    'nim_penanggung_jawab' => $nimPj,
                    'prodi_penanggung_jawab' => $prodiPj,
                    'status' => StatusOrmawa::Aktif,
                    'catatan' => $catatanForm,
                    'pengajuan_terakhir_id' => $pengajuan->id,
                    'diperbarui_oleh' => $pelaku->id,
                ];

                $ormawa = Ormawa::create($atributBaru);
                $perubahanData = $this->catatNilaiAwal($atributBaru);
                $jenisPerubahan = 'Pencatatan Pengajuan SK';
                $ringkasan = "Pencatatan awal ormawa dari pengajuan {$pengajuan->nomor_tiket}.";
            } else {
                $nilaiLama = $this->ambilNilaiTerpantau($ormawa);
                $atributUpdate = [
                    'periode_kepengurusan' => $periode ?? $ormawa->periode_kepengurusan,
                    'penanggung_jawab_user_id' => $pengajuan->user_id,
                    'nama_penanggung_jawab' => $namaPj ?? $ormawa->nama_penanggung_jawab,
                    'nim_penanggung_jawab' => $nimPj ?? $ormawa->nim_penanggung_jawab,
                    'prodi_penanggung_jawab' => $prodiPj ?? $ormawa->prodi_penanggung_jawab,
                    'status' => StatusOrmawa::Aktif,
                    'catatan' => $catatanForm ?? $ormawa->catatan,
                    'pengajuan_terakhir_id' => $pengajuan->id,
                    'diperbarui_oleh' => $pelaku->id,
                ];

                $ormawa->fill($atributUpdate);
                $ormawa->save();

                $perubahanData = $this->hitungSelisih($nilaiLama, $this->ambilNilaiTerpantau($ormawa));
                $jenisPerubahan = 'Pembaruan dari Pengajuan SK';
                $ringkasan = "Pembaruan data & dokumen dari pengajuan {$pengajuan->nomor_tiket}.";
            }

            $berkasAktif = $pengajuan->berkasAktif()->with('persyaratan')->get();
            $daftarDokumen = [];
            foreach ($berkasAktif as $berkas) {
                $jenisDokumen = $berkas->persyaratan?->kode_slot ?: 'lainnya';
                $namaDokumen = $berkas->persyaratan?->nama_persyaratan ?: $berkas->nama_asli;

                $dokumen = OrmawaDokumen::firstOrCreate(
                    [
                        'ormawa_id' => $ormawa->id,
                        'berkas_id' => $berkas->id,
                    ],
                    [
                        'pengajuan_id' => $pengajuan->id,
                        'jenis_dokumen' => $jenisDokumen,
                        'nama_dokumen' => $namaDokumen,
                        'periode_kepengurusan' => $periode,
                        'keterangan' => "Diserahkan melalui pengajuan {$pengajuan->nomor_tiket}",
                        'diunggah_oleh' => $berkas->diunggah_oleh ?? $pengajuan->user_id,
                    ]
                );

                $daftarDokumen[] = $this->formatItemDokumenRiwayat($dokumen, $berkas->nama_asli);
            }

            OrmawaRiwayat::create([
                'ormawa_id' => $ormawa->id,
                'pengajuan_id' => $pengajuan->id,
                'jenis_perubahan' => $jenisPerubahan,
                'ringkasan' => $ringkasan,
                'perubahan_data' => $perubahanData !== [] ? $perubahanData : null,
                'daftar_dokumen' => $daftarDokumen !== [] ? $daftarDokumen : null,
                'catatan' => $this->nullJikaKosong($catatan) ?? $catatanForm,
                'pelaku_id' => $pelaku->id,
                'waktu' => now(),
            ]);

            AuditLog::catat(
                aksi: 'sinkron_ormawa_pengajuan',
                objekTipe: 'Ormawa',
                objekId: (string) $ormawa->id,
                data: [
                    'nama' => $ormawa->nama,
                    'pengajuan_id' => $pengajuan->id,
                    'nomor_tiket' => $pengajuan->nomor_tiket,
                    'jumlah_dokumen' => count($daftarDokumen),
                ],
                pelaku: $pelaku
            );

            return $ormawa;
        });
    }

    /**
     * Tambah data organisasi mahasiswa baru beserta dokumen awal opsional.
     */
    public function buatOrmawa(
        array $data,
        User $pelaku,
        ?UploadedFile $fileDokumen = null,
        ?string $jenisDokumen = null,
        ?string $namaDokumen = null,
        ?string $keteranganDokumen = null
    ): Ormawa {
        return DB::transaction(function () use ($data, $pelaku, $fileDokumen, $jenisDokumen, $namaDokumen, $keteranganDokumen): Ormawa {
            $atribut = [
                'nama' => trim((string) $data['nama']),
                'jenis' => trim((string) ($data['jenis'] ?? 'Ormawa')),
                'periode_kepengurusan' => $this->nullJikaKosong($data['periode_kepengurusan'] ?? null),
                'nama_penanggung_jawab' => $this->nullJikaKosong($data['nama_penanggung_jawab'] ?? null),
                'nim_penanggung_jawab' => $this->nullJikaKosong($data['nim_penanggung_jawab'] ?? null),
                'prodi_penanggung_jawab' => $this->nullJikaKosong($data['prodi_penanggung_jawab'] ?? null),
                'nomor_sk' => $this->nullJikaKosong($data['nomor_sk'] ?? null),
                'tanggal_sk' => $this->nullJikaKosong($data['tanggal_sk'] ?? null),
                'status' => $data['status'] ?? StatusOrmawa::Aktif->value,
                'catatan' => $this->nullJikaKosong($data['catatan'] ?? null),
                'diperbarui_oleh' => $pelaku->id,
            ];

            $ormawa = Ormawa::create($atribut);
            $perubahanData = $this->catatNilaiAwal($this->ambilNilaiTerpantau($ormawa));
            $daftarDokumen = [];

            if ($fileDokumen instanceof UploadedFile) {
                $jenisDoc = $this->nullJikaKosong($jenisDokumen) ?? 'sk_pengurus';
                $judulDoc = $this->nullJikaKosong($namaDokumen) ?? $fileDokumen->getClientOriginalName();
                $berkas = $this->berkasService->simpanBerkasOrmawa($fileDokumen, $ormawa, $jenisDoc, $pelaku);

                $dokumen = OrmawaDokumen::create([
                    'ormawa_id' => $ormawa->id,
                    'berkas_id' => $berkas->id,
                    'jenis_dokumen' => $jenisDoc,
                    'nama_dokumen' => $judulDoc,
                    'periode_kepengurusan' => $ormawa->periode_kepengurusan,
                    'keterangan' => $this->nullJikaKosong($keteranganDokumen),
                    'diunggah_oleh' => $pelaku->id,
                ]);

                $daftarDokumen[] = $this->formatItemDokumenRiwayat($dokumen, $berkas->nama_asli);
            }

            OrmawaRiwayat::create([
                'ormawa_id' => $ormawa->id,
                'jenis_perubahan' => 'Tambah Data',
                'ringkasan' => "Penambahan data organisasi {$ormawa->nama}.",
                'perubahan_data' => $perubahanData !== [] ? $perubahanData : null,
                'daftar_dokumen' => $daftarDokumen !== [] ? $daftarDokumen : null,
                'catatan' => $ormawa->catatan,
                'pelaku_id' => $pelaku->id,
                'waktu' => now(),
            ]);

            AuditLog::catat(
                aksi: 'tambah_ormawa',
                objekTipe: 'Ormawa',
                objekId: (string) $ormawa->id,
                data: [
                    'nama' => $ormawa->nama,
                    'jenis' => $ormawa->jenis,
                    'periode_kepengurusan' => $ormawa->periode_kepengurusan,
                ],
                pelaku: $pelaku
            );

            return $ormawa;
        });
    }

    /**
     * Perbarui data organisasi mahasiswa dan catat selisih perubahan pada riwayat.
     */
    public function perbaruiOrmawa(
        Ormawa $ormawa,
        array $data,
        User $pelaku,
        ?string $catatanPerubahan = null
    ): Ormawa {
        return DB::transaction(function () use ($ormawa, $data, $pelaku, $catatanPerubahan): Ormawa {
            $nilaiLama = $this->ambilNilaiTerpantau($ormawa);

            $ormawa->fill([
                'nama' => trim((string) $data['nama']),
                'jenis' => trim((string) ($data['jenis'] ?? $ormawa->jenis)),
                'periode_kepengurusan' => $this->nullJikaKosong($data['periode_kepengurusan'] ?? null),
                'nama_penanggung_jawab' => $this->nullJikaKosong($data['nama_penanggung_jawab'] ?? null),
                'nim_penanggung_jawab' => $this->nullJikaKosong($data['nim_penanggung_jawab'] ?? null),
                'prodi_penanggung_jawab' => $this->nullJikaKosong($data['prodi_penanggung_jawab'] ?? null),
                'nomor_sk' => $this->nullJikaKosong($data['nomor_sk'] ?? null),
                'tanggal_sk' => $this->nullJikaKosong($data['tanggal_sk'] ?? null),
                'status' => $data['status'] ?? ($ormawa->status instanceof StatusOrmawa ? $ormawa->status->value : $ormawa->status),
                'catatan' => $this->nullJikaKosong($data['catatan'] ?? null),
                'diperbarui_oleh' => $pelaku->id,
            ]);
            $ormawa->save();

            $perubahanData = $this->hitungSelisih($nilaiLama, $this->ambilNilaiTerpantau($ormawa));
            $jumlahUbah = count($perubahanData);
            $ringkasan = $jumlahUbah > 0
                ? "Pembaruan {$jumlahUbah} data pada {$ormawa->nama}."
                : "Konfirmasi / simpan ulang data {$ormawa->nama}.";

            OrmawaRiwayat::create([
                'ormawa_id' => $ormawa->id,
                'jenis_perubahan' => 'Perubahan Data',
                'ringkasan' => $ringkasan,
                'perubahan_data' => $perubahanData !== [] ? $perubahanData : null,
                'catatan' => $this->nullJikaKosong($catatanPerubahan),
                'pelaku_id' => $pelaku->id,
                'waktu' => now(),
            ]);

            AuditLog::catat(
                aksi: 'ubah_ormawa',
                objekTipe: 'Ormawa',
                objekId: (string) $ormawa->id,
                data: [
                    'nama' => $ormawa->nama,
                    'perubahan' => $perubahanData,
                    'catatan' => $this->nullJikaKosong($catatanPerubahan),
                ],
                pelaku: $pelaku
            );

            return $ormawa;
        });
    }

    /**
     * Unggah dan arsipkan dokumen baru untuk sebuah ormawa.
     */
    public function tambahDokumen(
        Ormawa $ormawa,
        UploadedFile $file,
        array $meta,
        User $pelaku
    ): OrmawaDokumen {
        return DB::transaction(function () use ($ormawa, $file, $meta, $pelaku): OrmawaDokumen {
            $jenisDokumen = trim((string) ($meta['jenis_dokumen'] ?? 'lainnya'));
            $namaDokumen = trim((string) ($meta['nama_dokumen'] ?? $file->getClientOriginalName()));
            $periode = $this->nullJikaKosong($meta['periode_kepengurusan'] ?? null) ?? $ormawa->periode_kepengurusan;
            $keterangan = $this->nullJikaKosong($meta['keterangan'] ?? null);

            $berkas = $this->berkasService->simpanBerkasOrmawa($file, $ormawa, $jenisDokumen, $pelaku);

            $dokumen = OrmawaDokumen::create([
                'ormawa_id' => $ormawa->id,
                'berkas_id' => $berkas->id,
                'jenis_dokumen' => $jenisDokumen,
                'nama_dokumen' => $namaDokumen,
                'periode_kepengurusan' => $periode,
                'keterangan' => $keterangan,
                'diunggah_oleh' => $pelaku->id,
            ]);

            $ormawa->forceFill(['diperbarui_oleh' => $pelaku->id])->save();

            OrmawaRiwayat::create([
                'ormawa_id' => $ormawa->id,
                'jenis_perubahan' => 'Unggah Dokumen',
                'ringkasan' => "Dokumen '{$namaDokumen}' ditambahkan ke arsip {$ormawa->nama}.",
                'daftar_dokumen' => [$this->formatItemDokumenRiwayat($dokumen, $berkas->nama_asli)],
                'catatan' => $keterangan,
                'pelaku_id' => $pelaku->id,
                'waktu' => now(),
            ]);

            AuditLog::catat(
                aksi: 'tambah_dokumen_ormawa',
                objekTipe: 'Ormawa',
                objekId: (string) $ormawa->id,
                data: [
                    'ormawa_dokumen_id' => $dokumen->id,
                    'berkas_id' => $berkas->id,
                    'jenis_dokumen' => $jenisDokumen,
                    'nama_dokumen' => $namaDokumen,
                ],
                pelaku: $pelaku
            );

            return $dokumen;
        });
    }

    /**
     * Hapus dokumen dari daftar arsip ormawa (berkas pengajuan tetap dipertahankan untuk jejak audit).
     */
    public function hapusDokumen(
        Ormawa $ormawa,
        OrmawaDokumen $dokumen,
        User $pelaku,
        ?string $alasan = null
    ): void {
        DB::transaction(function () use ($ormawa, $dokumen, $pelaku, $alasan): void {
            $dokumen->loadMissing('berkas');
            $berkas = $dokumen->berkas;
            $itemDokumen = $this->formatItemDokumenRiwayat($dokumen, $berkas?->nama_asli);
            $namaDokumen = $dokumen->nama_dokumen;
            $dokumenId = $dokumen->id;

            $dokumen->delete();

            if (
                $berkas
                && $berkas->pengajuan_id === null
                && $berkas->jenis === JenisBerkas::DokumenOrmawa
            ) {
                if ($berkas->path_privat && Storage::disk('local')->exists($berkas->path_privat)) {
                    Storage::disk('local')->delete($berkas->path_privat);
                }
                $berkas->delete();
                $itemDokumen['berkas_id'] = null;
            }

            $ormawa->forceFill(['diperbarui_oleh' => $pelaku->id])->save();

            OrmawaRiwayat::create([
                'ormawa_id' => $ormawa->id,
                'jenis_perubahan' => 'Hapus Dokumen',
                'ringkasan' => "Dokumen '{$namaDokumen}' dihapus dari arsip {$ormawa->nama}.",
                'daftar_dokumen' => [$itemDokumen],
                'catatan' => $this->nullJikaKosong($alasan),
                'pelaku_id' => $pelaku->id,
                'waktu' => now(),
            ]);

            AuditLog::catat(
                aksi: 'hapus_dokumen_ormawa',
                objekTipe: 'Ormawa',
                objekId: (string) $ormawa->id,
                data: [
                    'ormawa_dokumen_id' => $dokumenId,
                    'nama_dokumen' => $namaDokumen,
                    'alasan' => $this->nullJikaKosong($alasan),
                ],
                pelaku: $pelaku
            );
        });
    }

    /**
     * Ambil nilai kolom yang dipantau untuk pencatatan selisih perubahan.
     *
     * @return array<string, string|null>
     */
    private function ambilNilaiTerpantau(Ormawa $ormawa): array
    {
        $status = $ormawa->status instanceof StatusOrmawa
            ? $ormawa->status->value
            : (string) $ormawa->status;

        return [
            'nama' => $this->nullJikaKosong($ormawa->nama),
            'jenis' => $this->nullJikaKosong($ormawa->jenis),
            'periode_kepengurusan' => $this->nullJikaKosong($ormawa->periode_kepengurusan),
            'nama_penanggung_jawab' => $this->nullJikaKosong($ormawa->nama_penanggung_jawab),
            'nim_penanggung_jawab' => $this->nullJikaKosong($ormawa->nim_penanggung_jawab),
            'prodi_penanggung_jawab' => $this->nullJikaKosong($ormawa->prodi_penanggung_jawab),
            'nomor_sk' => $this->nullJikaKosong($ormawa->nomor_sk),
            'tanggal_sk' => $ormawa->tanggal_sk ? $ormawa->tanggal_sk->format('Y-m-d') : null,
            'status' => $this->nullJikaKosong($status),
            'catatan' => $this->nullJikaKosong($ormawa->catatan),
        ];
    }

    /**
     * Bangun peta nilai awal saat entitas baru dibuat.
     *
     * @param  array<string, mixed>  $nilai
     * @return array<string, array{lama: null, baru: string}>
     */
    private function catatNilaiAwal(array $nilai): array
    {
        $hasil = [];
        $kolomTampil = [
            'nama',
            'jenis',
            'periode_kepengurusan',
            'nama_penanggung_jawab',
            'nim_penanggung_jawab',
            'prodi_penanggung_jawab',
            'nomor_sk',
            'tanggal_sk',
            'status',
        ];

        foreach ($kolomTampil as $kolom) {
            $val = $nilai[$kolom] ?? null;
            if ($val instanceof StatusOrmawa) {
                $val = $val->value;
            }
            $str = $this->nullJikaKosong($val);
            if ($str !== null) {
                $hasil[$kolom] = ['lama' => null, 'baru' => $str];
            }
        }

        return $hasil;
    }

    /**
     * Hitung selisih nilai lama vs nilai baru untuk kolom yang berubah saja.
     *
     * @param  array<string, string|null>  $lama
     * @param  array<string, string|null>  $baru
     * @return array<string, array{lama: string|null, baru: string|null}>
     */
    private function hitungSelisih(array $lama, array $baru): array
    {
        $selisih = [];
        foreach ($baru as $kolom => $nilaiBaru) {
            $nilaiLama = $lama[$kolom] ?? null;
            if ((string) ($nilaiLama ?? '') !== (string) ($nilaiBaru ?? '')) {
                $selisih[$kolom] = [
                    'lama' => $nilaiLama,
                    'baru' => $nilaiBaru,
                ];
            }
        }

        return $selisih;
    }

    /**
     * Format metadata dokumen untuk disimpan di kolom JSON daftar_dokumen riwayat.
     *
     * @return array{ormawa_dokumen_id: int, berkas_id: int|null, jenis_dokumen: string, label_jenis: string, nama_dokumen: string, nama_asli: string|null}
     */
    private function formatItemDokumenRiwayat(OrmawaDokumen $dokumen, ?string $namaAsli): array
    {
        return [
            'ormawa_dokumen_id' => $dokumen->id,
            'berkas_id' => $dokumen->berkas_id,
            'jenis_dokumen' => $dokumen->jenis_dokumen,
            'label_jenis' => $dokumen->labelJenisDokumen(),
            'nama_dokumen' => $dokumen->nama_dokumen,
            'nama_asli' => $namaAsli,
        ];
    }

    private function nullJikaKosong(mixed $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        $trimmed = trim((string) $nilai);

        return $trimmed === '' ? null : $trimmed;
    }
}
