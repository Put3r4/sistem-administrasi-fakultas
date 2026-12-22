<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\JenisJabatan;
use App\Enums\KelasBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusOrmawa;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPrestasi;
use App\Enums\StatusTagihanMahasiswa;
use App\Models\Berkas;
use App\Models\BerkasProfil;
use App\Models\JabatanDosen;
use App\Models\Layanan;
use App\Models\Ormawa;
use App\Models\OrmawaDokumen;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\PrestasiMahasiswa;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TombolAksiBerkasLayananTest extends TestCase
{
    use RefreshDatabase;

    private function assertTombolAksiBerkasTampil(string $html, int $berkasId, bool $denganUnduh = true): void
    {
        $lihatUrl = route('berkas.lihat', $berkasId);
        $this->assertStringContainsString('href="'.$lihatUrl.'"', $html);
        $this->assertStringContainsString('<span>Lihat Berkas</span>', $html);
        $this->assertStringContainsString('bg-status-info', $html);
        $this->assertStringNotContainsString(
            'href="'.$lihatUrl.'" target="_blank" rel="noopener" class="text-[#1B4D89] font-semibold hover:underline"',
            $html
        );

        if ($denganUnduh) {
            $unduhUrl = route('berkas.unduh', $berkasId);
            $this->assertStringContainsString('href="'.$unduhUrl.'"', $html);
            $this->assertStringContainsString('<span>Unduh</span>', $html);
        }
    }

    public function test_detail_pengajuan_turnitin_dan_layanan_lainnya_menampilkan_tombol_lihat_berkas_dan_unduh(): void
    {
        $this->seed([PeranSeeder::class, ProdiSeeder::class, LayananKatalogSeeder::class]);

        $prodi = Prodi::firstOrFail();
        $mahasiswa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $mahasiswa->id,
            'prodi_id' => $prodi->id,
        ]);

        $layananTurnitin = Layanan::query()->where('kode', '13')->firstOrFail();
        $layananLain = Layanan::query()
            ->where('is_active', true)
            ->where('kode', '!=', '13')
            ->where('kelompok', '!=', 'dosen')
            ->whereHas('persyaratan', fn ($q) => $q->where('kelas_berkas', '!=', KelasBerkas::Admin->value))
            ->firstOrFail();

        $this->actingAs($mahasiswa);
        session(['peran_aktif' => PeranKode::Mahasiswa->value]);

        foreach ([$layananTurnitin, $layananLain] as $layanan) {
            $syarat = PersyaratanLayanan::query()
                ->where('layanan_id', $layanan->id)
                ->where('kelas_berkas', '!=', KelasBerkas::Admin->value)
                ->orderBy('urutan')
                ->firstOrFail();

            $pengajuan = Pengajuan::factory()->create([
                'user_id' => $mahasiswa->id,
                'layanan_id' => $layanan->id,
                'status' => StatusPengajuan::Diajukan,
            ]);

            $berkas = Berkas::factory()->create([
                'pengajuan_id' => $pengajuan->id,
                'persyaratan_id' => $syarat->id,
                'jenis' => JenisBerkas::Pengajuan,
                'versi' => 1,
                'aktif' => true,
                'nama_asli' => 'dokumen-'.$layanan->kode.'.pdf',
                'diunggah_oleh' => $mahasiswa->id,
            ]);

            $response = $this->get(route('dasbor.mahasiswa.pengajuan.show', $pengajuan));
            $response->assertOk();
            $this->assertTombolAksiBerkasTampil($response->getContent(), $berkas->id);
        }
    }

    public function test_detail_pengajuan_tugas_jabatan_dosen_menampilkan_tombol_lihat_berkas_dan_unduh(): void
    {
        $this->seed([PeranSeeder::class, ProdiSeeder::class, LayananKatalogSeeder::class]);

        $prodi = Prodi::firstOrFail();
        $mahasiswa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $mahasiswa->id,
            'prodi_id' => $prodi->id,
        ]);

        $dosen = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $dosen->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::factory()->create([
            'user_id' => $dosen->id,
            'prodi_id' => $prodi->id,
        ]);
        JabatanDosen::factory()->create([
            'dosen_id' => $dosen->id,
            'prodi_id' => $prodi->id,
            'jenis' => JenisJabatan::Kaprodi,
            'mulai' => now()->subMonth(),
            'berakhir' => now()->addYear(),
        ]);

        $layanan = Layanan::query()->where('kode', '13')->firstOrFail();
        $syarat = PersyaratanLayanan::query()
            ->where('layanan_id', $layanan->id)
            ->where('kelas_berkas', '!=', KelasBerkas::Admin->value)
            ->orderBy('urutan')
            ->firstOrFail();

        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Diajukan,
        ]);

        $berkas = Berkas::factory()->create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'jenis' => JenisBerkas::Pengajuan,
            'versi' => 1,
            'aktif' => true,
            'nama_asli' => 'naskah-turnitin.pdf',
            'diunggah_oleh' => $mahasiswa->id,
        ]);

        $this->actingAs($dosen);
        session(['peran_aktif' => PeranKode::Dosen->value]);

        $response = $this->get(route('dasbor.dosen.tugas.pengajuan.show', $pengajuan));
        $response->assertOk();
        $this->assertTombolAksiBerkasTampil($response->getContent(), $berkas->id);
    }

    public function test_detail_tagihan_prestasi_dan_peminjaman_pemohon_menampilkan_tombol_lihat_berkas_dan_unduh(): void
    {
        $this->seed([PeranSeeder::class, ProdiSeeder::class]);

        $prodi = Prodi::firstOrFail();
        $mahasiswa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $mahasiswa->id,
            'prodi_id' => $prodi->id,
        ]);

        $berkasKrs = Berkas::factory()->create([
            'jenis' => JenisBerkas::Lainnya,
            'nama_asli' => 'krs-mahasiswa.pdf',
            'diunggah_oleh' => $mahasiswa->id,
        ]);
        $berkasTransfer = Berkas::factory()->create([
            'jenis' => JenisBerkas::Lainnya,
            'nama_asli' => 'bukti-transfer.jpg',
            'diunggah_oleh' => $mahasiswa->id,
        ]);
        $tagihanMahasiswa = TagihanMahasiswa::factory()->create([
            'user_id' => $mahasiswa->id,
            'status' => StatusTagihanMahasiswa::MenungguVerifikasi,
            'berkas_krs_id' => $berkasKrs->id,
            'berkas_bukti_transfer_id' => $berkasTransfer->id,
        ]);

        $berkasSertifikat = Berkas::factory()->create([
            'jenis' => JenisBerkas::Lainnya,
            'nama_asli' => 'sertifikat-juara.pdf',
            'diunggah_oleh' => $mahasiswa->id,
        ]);
        $berkasDokumentasi = Berkas::factory()->create([
            'jenis' => JenisBerkas::Lainnya,
            'nama_asli' => 'foto-dokumentasi.jpg',
            'diunggah_oleh' => $mahasiswa->id,
        ]);
        $prestasi = PrestasiMahasiswa::factory()->create([
            'user_id' => $mahasiswa->id,
            'prodi_id' => $prodi->id,
            'status' => StatusPrestasi::Ditolak,
            'berkas_sertifikat_id' => $berkasSertifikat->id,
            'berkas_dokumentasi_id' => $berkasDokumentasi->id,
        ]);

        $berkasSuratInv = Berkas::factory()->create([
            'jenis' => JenisBerkas::Lainnya,
            'nama_asli' => 'pengantar-inventaris.pdf',
            'diunggah_oleh' => $mahasiswa->id,
        ]);
        $peminjamanInv = PeminjamanInventaris::factory()->create([
            'user_id' => $mahasiswa->id,
            'status' => StatusPeminjamanInventaris::Diajukan,
            'surat_pengantar_berkas_id' => $berkasSuratInv->id,
        ]);

        $berkasSuratRuang = Berkas::factory()->create([
            'jenis' => JenisBerkas::Lainnya,
            'nama_asli' => 'pengantar-ruangan.pdf',
            'diunggah_oleh' => $mahasiswa->id,
        ]);
        $peminjamanRuang = PeminjamanRuangan::factory()->create([
            'user_id' => $mahasiswa->id,
            'status' => StatusPeminjamanRuangan::Diajukan,
            'surat_pengantar_berkas_id' => $berkasSuratRuang->id,
        ]);

        $this->actingAs($mahasiswa);
        session(['peran_aktif' => PeranKode::Mahasiswa->value]);

        $resTagihan = $this->get(route('dasbor.mahasiswa.tagihan.show', $tagihanMahasiswa));
        $resTagihan->assertOk();
        $this->assertTombolAksiBerkasTampil($resTagihan->getContent(), $berkasKrs->id);
        $this->assertTombolAksiBerkasTampil($resTagihan->getContent(), $berkasTransfer->id);

        $resPrestasiShow = $this->get(route('dasbor.mahasiswa.prestasi.show', $prestasi));
        $resPrestasiShow->assertOk();
        $this->assertTombolAksiBerkasTampil($resPrestasiShow->getContent(), $berkasSertifikat->id);
        $this->assertTombolAksiBerkasTampil($resPrestasiShow->getContent(), $berkasDokumentasi->id);

        $resPrestasiEdit = $this->get(route('dasbor.mahasiswa.prestasi.edit', $prestasi));
        $resPrestasiEdit->assertOk();
        $this->assertTombolAksiBerkasTampil($resPrestasiEdit->getContent(), $berkasSertifikat->id);
        $this->assertTombolAksiBerkasTampil($resPrestasiEdit->getContent(), $berkasDokumentasi->id);

        $resInv = $this->get(route('dasbor.mahasiswa.peminjaman-inventaris.show', $peminjamanInv));
        $resInv->assertOk();
        $this->assertTombolAksiBerkasTampil($resInv->getContent(), $berkasSuratInv->id);

        $resRuang = $this->get(route('dasbor.mahasiswa.peminjaman-ruangan.show', $peminjamanRuang));
        $resRuang->assertOk();
        $this->assertTombolAksiBerkasTampil($resRuang->getContent(), $berkasSuratRuang->id);
    }

    public function test_status_akun_dan_master_data_ormawa_menampilkan_tombol_lihat_berkas(): void
    {
        $this->seed([PeranSeeder::class, ProdiSeeder::class]);

        $pendaftar = User::factory()->create(['status_akun' => StatusAkun::Menunggu]);
        $pendaftar->tetapkanPeran(PeranKode::Mahasiswa);
        $berkasKtm = Berkas::factory()->create([
            'jenis' => JenisBerkas::Ktm,
            'nama_asli' => 'ktm-pendaftar.jpg',
            'diunggah_oleh' => $pendaftar->id,
        ]);
        BerkasProfil::create([
            'user_id' => $pendaftar->id,
            'berkas_id' => $berkasKtm->id,
            'jenis' => JenisBerkas::Ktm->value,
        ]);

        $resStatus = $this->actingAs($pendaftar)->get(route('status-akun'));
        $resStatus->assertOk();
        $this->assertTombolAksiBerkasTampil($resStatus->getContent(), $berkasKtm->id, false);
        $resStatus->assertDontSee(route('berkas.unduh', $berkasKtm->id), false);

        $superAdmin = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        $berkasOrmawa = Berkas::factory()->create([
            'jenis' => JenisBerkas::Lainnya,
            'nama_asli' => 'sk-bem.pdf',
            'diunggah_oleh' => $superAdmin->id,
        ]);
        $ormawa = Ormawa::create([
            'nama' => 'BEM Fakultas Rekayasa Sistem',
            'jenis' => 'BEM',
            'status' => StatusOrmawa::Aktif,
        ]);
        OrmawaDokumen::create([
            'ormawa_id' => $ormawa->id,
            'berkas_id' => $berkasOrmawa->id,
            'jenis_dokumen' => 'sk_kepengurusan',
            'nama_dokumen' => 'SK Kepengurusan BEM',
            'diunggah_oleh' => $superAdmin->id,
        ]);

        $this->actingAs($superAdmin);
        session(['peran_aktif' => PeranKode::SuperAdmin->value]);

        $resOrmawaIndex = $this->get(route('dasbor.super-admin.master-data.ormawa'));
        $resOrmawaIndex->assertOk();
        $this->assertTombolAksiBerkasTampil($resOrmawaIndex->getContent(), $berkasOrmawa->id);

        $resOrmawaShow = $this->get(route('dasbor.super-admin.master-data.ormawa.show', $ormawa));
        $resOrmawaShow->assertOk();
        $this->assertTombolAksiBerkasTampil($resOrmawaShow->getContent(), $berkasOrmawa->id);
    }
}
