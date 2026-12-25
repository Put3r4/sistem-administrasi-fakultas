<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusOrmawa;
use App\Enums\StatusPengajuan;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Ormawa;
use App\Models\OrmawaDokumen;
use App\Models\OrmawaRiwayat;
use App\Models\Pengajuan;
use App\Models\PenghitungNomorSurat;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use App\Services\BerkasService;
use App\Services\TransisiStatusService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasterDataOrmawaTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $wadek;

    protected User $dosen;

    protected User $mahasiswa;

    protected Layanan $layananOrmawa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->superAdmin = $this->buatPengguna(PeranKode::SuperAdmin, 'Super Admin Test');
        $this->adminFakultas = $this->buatPengguna(PeranKode::AdminFakultas, 'Admin Fakultas Test');
        $this->dekan = $this->buatPengguna(PeranKode::Dekan, 'Dekan Test');
        $this->wadek = $this->buatPengguna(PeranKode::WakilDekan, 'Wakil Dekan Test');
        $this->dosen = $this->buatPengguna(PeranKode::Dosen, 'Dosen Test');
        $this->mahasiswa = $this->buatPengguna(PeranKode::Mahasiswa, 'Ketua BEM Informatika');

        $prodi = Prodi::first();
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010099',
            'prodi_id' => $prodi?->id,
            'angkatan' => '2022',
            'no_wa' => '081234567899',
        ]);

        $this->layananOrmawa = Layanan::where('slug', 'sk-ormawa')->firstOrFail();
    }

    protected function buatPengguna(PeranKode $peran, string $nama): User
    {
        $user = User::factory()->create([
            'nama' => $nama,
            'email' => $peran->value.'_'.uniqid().'@uts.ac.id',
            'status_akun' => 'aktif',
        ]);
        $user->tetapkanPeran($peran);

        return $user;
    }

    /**
     * @return array<int, Berkas>
     */
    protected function lampirkanEmpatBerkasOrmawa(Pengajuan $pengajuan, User $pemohon, string $suffix = 'v1'): array
    {
        $berkasList = [];
        foreach ($this->layananOrmawa->persyaratan()->where('is_active', true)->get() as $syarat) {
            $path = "berkas_privat/pengajuan/{$pengajuan->id}/{$syarat->kode_slot}/{$suffix}.pdf";
            Storage::disk('local')->put($path, "%PDF-1.4\nDummy {$syarat->kode_slot} {$suffix}");

            $berkasList[] = Berkas::create([
                'user_id' => $pemohon->id,
                'pengajuan_id' => $pengajuan->id,
                'persyaratan_id' => $syarat->id,
                'jenis' => JenisBerkas::Persyaratan->value,
                'versi' => 1,
                'aktif' => true,
                'path_privat' => $path,
                'nama_asli' => "{$syarat->kode_slot}_{$suffix}.pdf",
                'mime' => 'application/pdf',
                'ukuran' => 1024,
                'hash_sha256' => hash('sha256', $path),
                'diunggah_oleh' => $pemohon->id,
            ]);
        }

        return $berkasList;
    }

    public function test_halaman_verifikasi_sk_ormawa_menghapus_teks_input_only_dan_menautkan_master_data(): void
    {
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-ORMAWA-UI-001',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananOrmawa->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'diproses_oleh' => $this->adminFakultas->id,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->nama,
                    'nim' => '2201010099',
                    'prodi' => 'Informatika',
                ],
                'data_form' => [
                    'nama_ormawa' => 'BEM Fakultas Rekayasa Sistem',
                    'periode_kepengurusan' => '2026/2027',
                    'catatan' => 'Pengesahan pengurus baru.',
                ],
            ],
        ]);

        $this->lampirkanEmpatBerkasOrmawa($pengajuan, $this->mahasiswa);

        app(TransisiStatusService::class)->setujui($pengajuan, $this->adminFakultas, 'Berkas disetujui.');

        $ormawa = Ormawa::where('nama', 'BEM Fakultas Rekayasa Sistem')->firstOrFail();

        $response = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));

        $response->assertOk();
        $response->assertDontSee('Layanan Input-Only Berhasil Diproses');
        $response->assertDontSee('bertipe input-only');
        $response->assertDontSee('Tidak ada dokumen PDF resmi yang diterbitkan untuk layanan ini');
        $response->assertSee('Legalitas &amp; Berkas Ormawa Tercatat', false);
        $response->assertSee('Lihat di Master Data Ormawa');
        $response->assertSee(route('dasbor.super-admin.master-data.ormawa.show', $ormawa), false);
    }

    public function test_persetujuan_sk_ormawa_otomatis_mencatat_ormawa_dokumen_dan_riwayat(): void
    {
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-ORMAWA-SYNC-001',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananOrmawa->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Ketua BEM Informatika',
                    'nim' => '2201010099',
                    'prodi' => 'Informatika',
                ],
                'data_form' => [
                    'nama_ormawa' => 'BEM Fakultas Rekayasa Sistem',
                    'periode_kepengurusan' => '2026/2027',
                    'catatan' => 'Kepengurusan baru periode 2026/2027.',
                ],
            ],
        ]);

        $this->lampirkanEmpatBerkasOrmawa($pengajuan, $this->mahasiswa, 'periode1');

        $counterAwal = PenghitungNomorSurat::all()->mapWithKeys(fn ($item) => [
            ($item->kode_surat instanceof \BackedEnum ? $item->kode_surat->value : (string) $item->kode_surat) => $item->nomor_terakhir,
        ])->toArray();

        $disetujui = app(TransisiStatusService::class)->setujui(
            $pengajuan,
            $this->adminFakultas,
            'Dokumen legalitas lengkap.'
        );

        $this->assertSame(StatusPengajuan::Disetujui, $disetujui->status);
        $this->assertSame(0, Dokumen::where('pengajuan_id', $pengajuan->id)->count());

        $counterAkhir = PenghitungNomorSurat::all()->mapWithKeys(fn ($item) => [
            ($item->kode_surat instanceof \BackedEnum ? $item->kode_surat->value : (string) $item->kode_surat) => $item->nomor_terakhir,
        ])->toArray();
        $this->assertEquals($counterAwal, $counterAkhir);

        $ormawa = Ormawa::where('nama', 'BEM Fakultas Rekayasa Sistem')->firstOrFail();
        $this->assertSame('BEM', $ormawa->jenis);
        $this->assertSame('2026/2027', $ormawa->periode_kepengurusan);
        $this->assertSame('Ketua BEM Informatika', $ormawa->nama_penanggung_jawab);
        $this->assertSame('2201010099', $ormawa->nim_penanggung_jawab);
        $this->assertSame(StatusOrmawa::Aktif, $ormawa->status);
        $this->assertSame($pengajuan->id, $ormawa->pengajuan_terakhir_id);

        $this->assertSame(4, OrmawaDokumen::where('ormawa_id', $ormawa->id)->count());

        $riwayat = OrmawaRiwayat::where('ormawa_id', $ormawa->id)->firstOrFail();
        $this->assertSame('Pencatatan Pengajuan SK', $riwayat->jenis_perubahan);
        $this->assertSame($pengajuan->id, $riwayat->pengajuan_id);
        $this->assertCount(4, $riwayat->daftar_dokumen ?? []);
    }

    public function test_persetujuan_pengajuan_berikutnya_untuk_ormawa_sama_mencatat_selisih_perubahan(): void
    {
        $transisi = app(TransisiStatusService::class);

        $pengajuan1 = Pengajuan::create([
            'nomor_tiket' => 'TIK-ORMAWA-UPD-001',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananOrmawa->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'snapshot_data' => [
                'pemohon' => ['nama' => 'Ketua Lama', 'nim' => '2101010001', 'prodi' => 'Informatika'],
                'data_form' => [
                    'nama_ormawa' => 'Himpunan Mahasiswa Informatika (HIMATIF)',
                    'periode_kepengurusan' => '2025/2026',
                ],
            ],
        ]);
        $this->lampirkanEmpatBerkasOrmawa($pengajuan1, $this->mahasiswa, 'p1');
        $transisi->setujui($pengajuan1, $this->adminFakultas);

        $mahasiswaBaru = $this->buatPengguna(PeranKode::Mahasiswa, 'Ketua Baru');
        $pengajuan2 = Pengajuan::create([
            'nomor_tiket' => 'TIK-ORMAWA-UPD-002',
            'user_id' => $mahasiswaBaru->id,
            'layanan_id' => $this->layananOrmawa->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'snapshot_data' => [
                'pemohon' => ['nama' => 'Ketua Baru', 'nim' => '2201010002', 'prodi' => 'Informatika'],
                'data_form' => [
                    'nama_ormawa' => 'Himpunan Mahasiswa Informatika (HIMATIF)',
                    'periode_kepengurusan' => '2026/2027',
                ],
            ],
        ]);
        $this->lampirkanEmpatBerkasOrmawa($pengajuan2, $mahasiswaBaru, 'p2');
        $transisi->setujui($pengajuan2, $this->adminFakultas);

        $ormawa = Ormawa::where('nama', 'Himpunan Mahasiswa Informatika (HIMATIF)')->firstOrFail();
        $this->assertSame(1, Ormawa::where('nama', 'Himpunan Mahasiswa Informatika (HIMATIF)')->count());
        $this->assertSame('2026/2027', $ormawa->periode_kepengurusan);
        $this->assertSame('Ketua Baru', $ormawa->nama_penanggung_jawab);
        $this->assertSame(8, OrmawaDokumen::where('ormawa_id', $ormawa->id)->count());
        $this->assertSame(2, OrmawaRiwayat::where('ormawa_id', $ormawa->id)->count());

        $riwayatTerbaru = $ormawa->riwayat()->firstOrFail();
        $this->assertSame('Pembaruan dari Pengajuan SK', $riwayatTerbaru->jenis_perubahan);
        $this->assertSame('2025/2026', $riwayatTerbaru->perubahan_data['periode_kepengurusan']['lama'] ?? null);
        $this->assertSame('2026/2027', $riwayatTerbaru->perubahan_data['periode_kepengurusan']['baru'] ?? null);
        $this->assertSame('Ketua Lama', $riwayatTerbaru->perubahan_data['nama_penanggung_jawab']['lama'] ?? null);
        $this->assertSame('Ketua Baru', $riwayatTerbaru->perubahan_data['nama_penanggung_jawab']['baru'] ?? null);
    }

    public function test_matriks_otorisasi_master_data_ormawa_dan_berkas_dokumen(): void
    {
        $ormawa = Ormawa::create([
            'nama' => 'DPM Fakultas Rekayasa Sistem',
            'jenis' => 'DPM',
            'periode_kepengurusan' => '2026/2027',
            'status' => StatusOrmawa::Aktif,
            'diperbarui_oleh' => $this->superAdmin->id,
        ]);

        $file = UploadedFile::fake()->create('sk_dpm.pdf', 120, 'application/pdf');
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.master-data.ormawa.dokumen.store', $ormawa), [
                'berkas' => $file,
                'jenis_dokumen' => 'sk_pengurus',
                'nama_dokumen' => 'SK Pengurus DPM 2026/2027',
            ])
            ->assertRedirect();

        $dokumen = OrmawaDokumen::where('ormawa_id', $ormawa->id)->firstOrFail();

        // Lihat index, detail, dan dokumen: Super Admin, Admin Fakultas, Dekan, Wakil Dekan diizinkan
        foreach ([$this->superAdmin, $this->adminFakultas, $this->dekan, $this->wadek] as $pembaca) {
            $this->actingAs($pembaca)->get(route('dasbor.super-admin.master-data.ormawa'))->assertOk();
            $this->actingAs($pembaca)->get(route('dasbor.super-admin.master-data.ormawa.show', $ormawa))->assertOk();
            $this->actingAs($pembaca)->get(route('berkas.lihat', $dokumen->berkas_id))->assertOk();
            $this->actingAs($pembaca)->get(route('berkas.unduh', $dokumen->berkas_id))->assertOk();
        }

        // Dosen & Mahasiswa ditolak (403)
        foreach ([$this->dosen, $this->mahasiswa] as $nonAkses) {
            $this->actingAs($nonAkses)->get(route('dasbor.super-admin.master-data.ormawa'))->assertForbidden();
            $this->actingAs($nonAkses)->get(route('dasbor.super-admin.master-data.ormawa.show', $ormawa))->assertForbidden();
            $this->actingAs($nonAkses)->get(route('berkas.lihat', $dokumen->berkas_id))->assertForbidden();
            $this->actingAs($nonAkses)->get(route('berkas.unduh', $dokumen->berkas_id))->assertForbidden();
        }

        // Wakil Dekan, Admin Fakultas, Dosen & Mahasiswa ditolak (403) untuk operasi tulis Master Data Ormawa (hanya Super Admin & Dekan)
        $payload = [
            'nama' => 'UKM Robotika FRS',
            'jenis' => 'UKM',
            'status' => StatusOrmawa::Aktif->value,
        ];
        foreach ([$this->adminFakultas, $this->wadek, $this->dosen, $this->mahasiswa] as $nonPengelola) {
            $this->actingAs($nonPengelola)->post(route('dasbor.super-admin.master-data.ormawa.store'), $payload)->assertForbidden();
            $this->actingAs($nonPengelola)->put(route('dasbor.super-admin.master-data.ormawa.update', $ormawa), $payload)->assertForbidden();
            $this->actingAs($nonPengelola)->delete(route('dasbor.super-admin.master-data.ormawa.destroy', $ormawa))->assertForbidden();
        }
    }

    public function test_crud_manual_ormawa_unggah_dokumen_dan_penjaga_hapus(): void
    {
        $fileAwal = UploadedFile::fake()->create('sk_ukm.pdf', 100, 'application/pdf');

        // 1. Tambah oleh Dekan beserta dokumen awal (hanya Super Admin & Dekan yang berwenang kelola Master Data Ormawa)
        $this->actingAs($this->dekan)
            ->post(route('dasbor.super-admin.master-data.ormawa.store'), [
                'nama' => 'UKM Riset & Inovasi FRS',
                'jenis' => 'UKM',
                'periode_kepengurusan' => '2026/2027',
                'nama_penanggung_jawab' => 'Andi Pratama',
                'nim_penanggung_jawab' => '2201010077',
                'prodi_penanggung_jawab' => 'Teknik Elektro',
                'nomor_sk' => '012/SK/FRS/XII/2026',
                'tanggal_sk' => '2026-12-01',
                'status' => StatusOrmawa::Aktif->value,
                'dokumen_awal' => $fileAwal,
                'jenis_dokumen_awal' => 'sk_pengurus',
                'nama_dokumen_awal' => 'SK Pengurus UKM Riset 2026',
            ])
            ->assertRedirect();

        $ormawa = Ormawa::where('nama', 'UKM Riset & Inovasi FRS')->firstOrFail();
        $dokumenAwal = OrmawaDokumen::where('ormawa_id', $ormawa->id)->firstOrFail();
        $berkasAwal = $dokumenAwal->berkas;

        $this->assertSame(JenisBerkas::DokumenOrmawa, $berkasAwal->jenis);

        // Pastikan bersihkanBerkasYatim tidak menghapus dokumen ormawa walaupun pengajuan_id null
        $berkasAwal->forceFill(['created_at' => now()->subDays(30)])->save();
        $jumlahDihapusYatim = app(BerkasService::class)->bersihkanBerkasYatim(7);
        $this->assertSame(0, $jumlahDihapusYatim);
        $this->assertDatabaseHas('berkas', ['id' => $berkasAwal->id]);

        // 2. Ubah data & verifikasi selisih tercatat pada riwayat
        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.super-admin.master-data.ormawa.update', $ormawa), [
                'nama' => 'UKM Riset & Inovasi FRS',
                'jenis' => 'UKM',
                'periode_kepengurusan' => '2027/2028',
                'nama_penanggung_jawab' => 'Siti Rahma',
                'nim_penanggung_jawab' => '2301010088',
                'prodi_penanggung_jawab' => 'Informatika',
                'nomor_sk' => '015/SK/FRS/XII/2027',
                'tanggal_sk' => '2027-01-10',
                'status' => StatusOrmawa::Aktif->value,
                'catatan' => 'Pergantian kepengurusan tahunan',
                'catatan_perubahan' => 'Pembaruan SK dan ketua baru',
            ])
            ->assertRedirect();

        $riwayatUbah = OrmawaRiwayat::where('ormawa_id', $ormawa->id)
            ->where('jenis_perubahan', 'Perubahan Data')
            ->firstOrFail();
        $this->assertSame('2026/2027', $riwayatUbah->perubahan_data['periode_kepengurusan']['lama'] ?? null);
        $this->assertSame('2027/2028', $riwayatUbah->perubahan_data['periode_kepengurusan']['baru'] ?? null);
        $this->assertSame('Pembaruan SK dan ketua baru', $riwayatUbah->catatan);

        // 3. Penjaga hapus: gagal selama masih memiliki dokumen
        $this->actingAs($this->superAdmin)
            ->delete(route('dasbor.super-admin.master-data.ormawa.destroy', $ormawa))
            ->assertSessionHasErrors('ormawa');
        $this->assertDatabaseHas('ormawa', ['id' => $ormawa->id]);

        // 4. Hapus dokumen terlebih dahulu (oleh Dekan) -> catat riwayat hapus dokumen -> lalu hapus ormawa berhasil
        $this->actingAs($this->dekan)
            ->delete(route('dasbor.super-admin.master-data.ormawa.dokumen.destroy', [$ormawa, $dokumenAwal]))
            ->assertRedirect();
        $this->assertDatabaseMissing('ormawa_dokumen', ['id' => $dokumenAwal->id]);

        $this->actingAs($this->superAdmin)
            ->delete(route('dasbor.super-admin.master-data.ormawa.destroy', $ormawa))
            ->assertRedirect(route('dasbor.super-admin.master-data.ormawa'));
        $this->assertDatabaseMissing('ormawa', ['id' => $ormawa->id]);
    }
}
