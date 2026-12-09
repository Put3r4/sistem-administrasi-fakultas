<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi tabel master data ormawa, dokumen ormawa, dan riwayat perubahannya.
     */
    public function up(): void
    {
        Schema::create('ormawa', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150)->unique();
            $table->string('jenis', 50)->default('Ormawa');
            $table->string('periode_kepengurusan', 50)->nullable();
            $table->foreignId('penanggung_jawab_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_penanggung_jawab', 150)->nullable();
            $table->string('nim_penanggung_jawab', 30)->nullable();
            $table->string('prodi_penanggung_jawab', 100)->nullable();
            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->string('status', 30)->default('Aktif');
            $table->text('catatan')->nullable();
            $table->uuid('pengajuan_terakhir_id')->nullable();
            $table->foreign('pengajuan_terakhir_id')->references('id')->on('pengajuan')->nullOnDelete();
            $table->foreignId('diperbarui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('jenis');
            $table->index('pengajuan_terakhir_id');
        });

        Schema::create('ormawa_dokumen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ormawa_id')->constrained('ormawa')->cascadeOnDelete();
            $table->uuid('pengajuan_id')->nullable();
            $table->foreign('pengajuan_id')->references('id')->on('pengajuan')->nullOnDelete();
            $table->foreignId('berkas_id')->constrained('berkas')->cascadeOnDelete();
            $table->string('jenis_dokumen', 60);
            $table->string('nama_dokumen', 200);
            $table->string('periode_kepengurusan', 50)->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('diunggah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['ormawa_id', 'berkas_id']);
            $table->index(['ormawa_id', 'jenis_dokumen']);
        });

        Schema::create('ormawa_riwayat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ormawa_id')->constrained('ormawa')->cascadeOnDelete();
            $table->uuid('pengajuan_id')->nullable();
            $table->foreign('pengajuan_id')->references('id')->on('pengajuan')->nullOnDelete();
            $table->string('jenis_perubahan', 60);
            $table->string('ringkasan', 255);
            $table->json('perubahan_data')->nullable();
            $table->json('daftar_dokumen')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('pelaku_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('waktu');
            $table->timestamps();

            $table->index(['ormawa_id', 'waktu']);
            $table->index('waktu');
        });

        $this->backfillPengajuanOrmawa();
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('ormawa_riwayat');
        Schema::dropIfExists('ormawa_dokumen');
        Schema::dropIfExists('ormawa');
    }

    /**
     * Salin data pengajuan SK Ormawa yang sudah disetujui sebelum tabel ormawa dibuat.
     */
    protected function backfillPengajuanOrmawa(): void
    {
        if (! Schema::hasTable('pengajuan') || ! Schema::hasTable('layanan') || ! Schema::hasTable('berkas')) {
            return;
        }

        $layananIds = DB::table('layanan')
            ->where(function ($query) {
                $query->where('kode', 'sk-ormawa')
                    ->orWhere('slug', 'sk-ormawa');
            })
            ->pluck('id');

        if ($layananIds->isEmpty()) {
            return;
        }

        $pengajuanList = DB::table('pengajuan')
            ->whereIn('layanan_id', $layananIds)
            ->whereIn('status', ['Disetujui', 'Selesai'])
            ->orderBy('disetujui_pada')
            ->orderBy('updated_at')
            ->get();

        foreach ($pengajuanList as $pengajuan) {
            $snapshot = is_string($pengajuan->snapshot_data)
                ? json_decode($pengajuan->snapshot_data, true)
                : (array) $pengajuan->snapshot_data;
            $snapshot = is_array($snapshot) ? $snapshot : [];

            $dataForm = is_array($snapshot['data_form'] ?? null) ? $snapshot['data_form'] : [];
            $pemohon = is_array($snapshot['pemohon'] ?? null) ? $snapshot['pemohon'] : [];

            $namaOrmawa = trim((string) ($dataForm['nama_ormawa'] ?? ''));
            if ($namaOrmawa === '') {
                $tiket = $pengajuan->nomor_tiket ?: $pengajuan->id;
                $namaOrmawa = "Ormawa ({$tiket})";
            }

            $periode = trim((string) ($dataForm['periode_kepengurusan'] ?? ''));
            $catatanForm = trim((string) ($dataForm['catatan'] ?? ''));
            $namaPj = trim((string) ($pemohon['nama'] ?? '')) ?: null;
            $nimPj = trim((string) ($pemohon['nim'] ?? '')) ?: null;
            $prodiPj = trim((string) ($pemohon['prodi'] ?? '')) ?: null;
            $jenis = $this->deteksiJenis($namaOrmawa);
            $waktu = $pengajuan->disetujui_pada ?? $pengajuan->updated_at ?? now();
            $pelakuId = $pengajuan->disetujui_oleh ?? $pengajuan->diproses_oleh;

            $existing = DB::table('ormawa')
                ->whereRaw('LOWER(nama) = ?', [mb_strtolower($namaOrmawa)])
                ->first();

            $perubahanData = [];
            if (! $existing) {
                $ormawaId = DB::table('ormawa')->insertGetId([
                    'nama' => $namaOrmawa,
                    'jenis' => $jenis,
                    'periode_kepengurusan' => $periode !== '' ? $periode : null,
                    'penanggung_jawab_user_id' => $pengajuan->user_id,
                    'nama_penanggung_jawab' => $namaPj,
                    'nim_penanggung_jawab' => $nimPj,
                    'prodi_penanggung_jawab' => $prodiPj,
                    'status' => 'Aktif',
                    'catatan' => $catatanForm !== '' ? $catatanForm : null,
                    'pengajuan_terakhir_id' => $pengajuan->id,
                    'diperbarui_oleh' => $pelakuId,
                    'created_at' => $waktu,
                    'updated_at' => $waktu,
                ]);

                $perubahanData = [
                    'nama' => ['lama' => null, 'baru' => $namaOrmawa],
                    'jenis' => ['lama' => null, 'baru' => $jenis],
                    'periode_kepengurusan' => ['lama' => null, 'baru' => $periode !== '' ? $periode : null],
                    'nama_penanggung_jawab' => ['lama' => null, 'baru' => $namaPj],
                    'status' => ['lama' => null, 'baru' => 'Aktif'],
                ];
                $jenisPerubahan = 'Pencatatan Pengajuan SK';
                $ringkasan = "Pencatatan awal ormawa dari tiket {$pengajuan->nomor_tiket}.";
            } else {
                $ormawaId = $existing->id;
                $kandidat = [
                    'periode_kepengurusan' => $periode !== '' ? $periode : $existing->periode_kepengurusan,
                    'nama_penanggung_jawab' => $namaPj ?? $existing->nama_penanggung_jawab,
                    'nim_penanggung_jawab' => $nimPj ?? $existing->nim_penanggung_jawab,
                    'prodi_penanggung_jawab' => $prodiPj ?? $existing->prodi_penanggung_jawab,
                    'status' => 'Aktif',
                ];

                foreach ($kandidat as $kolom => $nilaiBaru) {
                    $nilaiLama = $existing->{$kolom};
                    if ((string) $nilaiLama !== (string) $nilaiBaru) {
                        $perubahanData[$kolom] = ['lama' => $nilaiLama, 'baru' => $nilaiBaru];
                    }
                }

                DB::table('ormawa')
                    ->where('id', $ormawaId)
                    ->update(array_merge($kandidat, [
                        'penanggung_jawab_user_id' => $pengajuan->user_id,
                        'catatan' => $catatanForm !== '' ? $catatanForm : $existing->catatan,
                        'pengajuan_terakhir_id' => $pengajuan->id,
                        'diperbarui_oleh' => $pelakuId,
                        'updated_at' => $waktu,
                    ]));

                $jenisPerubahan = 'Pembaruan dari Pengajuan SK';
                $ringkasan = "Pembaruan data ormawa dari tiket {$pengajuan->nomor_tiket}.";
            }

            $berkasList = DB::table('berkas')
                ->leftJoin('persyaratan_layanan', 'berkas.persyaratan_id', '=', 'persyaratan_layanan.id')
                ->where('berkas.pengajuan_id', $pengajuan->id)
                ->where('berkas.aktif', true)
                ->select([
                    'berkas.id',
                    'berkas.nama_asli',
                    'berkas.diunggah_oleh',
                    'persyaratan_layanan.kode_slot',
                    'persyaratan_layanan.nama_persyaratan',
                ])
                ->get();

            $daftarDokumen = [];
            foreach ($berkasList as $berkas) {
                $jenisDokumen = $berkas->kode_slot ?: 'lainnya';
                $namaDokumen = $berkas->nama_persyaratan ?: $berkas->nama_asli;

                $sudahAda = DB::table('ormawa_dokumen')
                    ->where('ormawa_id', $ormawaId)
                    ->where('berkas_id', $berkas->id)
                    ->exists();

                if (! $sudahAda) {
                    $dokId = DB::table('ormawa_dokumen')->insertGetId([
                        'ormawa_id' => $ormawaId,
                        'pengajuan_id' => $pengajuan->id,
                        'berkas_id' => $berkas->id,
                        'jenis_dokumen' => $jenisDokumen,
                        'nama_dokumen' => $namaDokumen,
                        'periode_kepengurusan' => $periode !== '' ? $periode : null,
                        'keterangan' => "Diserahkan melalui pengajuan {$pengajuan->nomor_tiket}",
                        'diunggah_oleh' => $berkas->diunggah_oleh ?? $pengajuan->user_id,
                        'created_at' => $waktu,
                        'updated_at' => $waktu,
                    ]);
                } else {
                    $dokId = DB::table('ormawa_dokumen')
                        ->where('ormawa_id', $ormawaId)
                        ->where('berkas_id', $berkas->id)
                        ->value('id');
                }

                $daftarDokumen[] = [
                    'ormawa_dokumen_id' => $dokId,
                    'berkas_id' => $berkas->id,
                    'jenis_dokumen' => $jenisDokumen,
                    'nama_dokumen' => $namaDokumen,
                    'nama_asli' => $berkas->nama_asli,
                ];
            }

            DB::table('ormawa_riwayat')->insert([
                'ormawa_id' => $ormawaId,
                'pengajuan_id' => $pengajuan->id,
                'jenis_perubahan' => $jenisPerubahan,
                'ringkasan' => $ringkasan,
                'perubahan_data' => $perubahanData !== [] ? json_encode($perubahanData) : null,
                'daftar_dokumen' => $daftarDokumen !== [] ? json_encode($daftarDokumen) : null,
                'catatan' => $catatanForm !== '' ? $catatanForm : null,
                'pelaku_id' => $pelakuId,
                'waktu' => $waktu,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        }
    }

    /**
     * Deteksi jenis ormawa dari nama organisasi untuk kebutuhan backfill migrasi.
     */
    protected function deteksiJenis(string $nama): string
    {
        $teks = mb_strtolower(trim($nama));

        if (str_contains($teks, 'bem') || str_contains($teks, 'badan eksekutif')) {
            return 'BEM';
        }
        if (str_contains($teks, 'dpm') || str_contains($teks, 'dewan perwakilan')) {
            return 'DPM';
        }
        if (str_contains($teks, 'himpunan') || str_contains($teks, 'himatif') || str_contains($teks, 'hima')) {
            return 'Himpunan';
        }
        if (str_contains($teks, 'ukm') || str_contains($teks, 'unit kegiatan')) {
            return 'UKM';
        }

        return 'Ormawa';
    }
};
