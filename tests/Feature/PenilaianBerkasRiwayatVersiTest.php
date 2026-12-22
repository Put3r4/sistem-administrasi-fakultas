<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPengajuan;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\PeminjamanInventaris;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\User;
use App\Support\PenilaianBerkasPeminjaman;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenilaianBerkasRiwayatVersiTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_antrean_menampilkan_versi_dikembalikan_dan_tanda_direvisi_pemohon(): void
    {
        $this->seed([PeranSeeder::class, LayananKatalogSeeder::class]);

        $admin = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $admin->tetapkanPeran(PeranKode::AdminFakultas);

        $mahasiswa = User::factory()->create([
            'nama' => 'Pemohon Revisi',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        $layanan = Layanan::query()->where('is_active', true)->whereHas('persyaratan')->firstOrFail();
        $syarat = PersyaratanLayanan::query()
            ->where('layanan_id', $layanan->id)
            ->where('is_active', true)
            ->orderBy('urutan')
            ->firstOrFail();

        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::DalamVerifikasi,
        ]);

        $berkasLama = Berkas::factory()->create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'jenis' => JenisBerkas::Pengajuan,
            'versi' => 1,
            'aktif' => false,
            'nama_asli' => 'scan-lama-dikembalikan.pdf',
            'diunggah_oleh' => $mahasiswa->id,
        ]);

        $berkasAktif = Berkas::factory()->create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'jenis' => JenisBerkas::Pengajuan,
            'versi' => 2,
            'aktif' => true,
            'nama_asli' => 'scan-baru-revisi.pdf',
            'diunggah_oleh' => $mahasiswa->id,
        ]);

        $this->actingAs($admin);
        session(['peran_aktif' => 'admin_fakultas']);

        $response = $this->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $response->assertOk();
        $response->assertSee('scan-lama-dikembalikan.pdf', false);
        $response->assertSee('Dikembalikan', false);
        $response->assertSee('scan-baru-revisi.pdf', false);
        $response->assertSee('Direvisi pemohon', false);
        $response->assertSee(route('berkas.lihat', $berkasAktif->id), false);
        $response->assertSee(route('berkas.unduh', $berkasAktif->id), false);
        $response->assertSee(route('berkas.lihat', $berkasLama->id), false);
        $response->assertSee(route('berkas.unduh', $berkasLama->id), false);
        $response->assertSee('<span>Buka Dokumen</span>', false);
        $response->assertSee('<span>Buka</span>', false);
        $response->assertSee('<span>Unduh</span>', false);
        $response->assertDontSee('[ Buka Dokumen ]', false);
        $response->assertDontSee('[ Buka ]', false);
    }

    public function test_penilaian_berkas_peminjaman_menampilkan_tombol_aksi_berkas_tanpa_tautan_kurung_siku(): void
    {
        $this->seed(PeranSeeder::class);

        $pemohon = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $pemohon->tetapkanPeran(PeranKode::Mahasiswa);

        $admin = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $admin->tetapkanPeran(PeranKode::AdminFakultas);

        $berkasLama = Berkas::factory()->create([
            'jenis' => JenisBerkas::Lainnya,
            'diunggah_oleh' => $pemohon->id,
            'nama_asli' => 'pengantar-lama.pdf',
        ]);

        $berkasBaru = Berkas::factory()->create([
            'jenis' => JenisBerkas::Lainnya,
            'diunggah_oleh' => $pemohon->id,
            'nama_asli' => 'pengantar-baru.pdf',
        ]);

        $peminjaman = PeminjamanInventaris::factory()->create([
            'user_id' => $pemohon->id,
            'status' => StatusPeminjamanInventaris::Diajukan,
            'surat_pengantar_berkas_id' => $berkasBaru->id,
            'penilaian_berkas' => [
                'surat_pengantar' => [
                    'status' => PenilaianBerkasPeminjaman::STATUS_DIKEMBALIKAN,
                    'catatan' => 'Scan buram',
                    'dinilai_oleh' => $admin->id,
                    'dinilai_pada' => now()->toIso8601String(),
                    'berkas_id' => $berkasLama->id,
                ],
            ],
        ]);

        $this->actingAs($admin);
        session(['peran_aktif' => 'admin_fakultas']);

        $response = $this->get(route('dasbor.sarpras.pemantauan.inventaris', $peminjaman));

        $response->assertOk();
        $response->assertSee(route('berkas.lihat', $berkasBaru->id), false);
        $response->assertSee(route('berkas.unduh', $berkasBaru->id), false);
        $response->assertSee(route('berkas.lihat', $berkasLama->id), false);
        $response->assertSee(route('berkas.unduh', $berkasLama->id), false);
        $response->assertSee('<span>Buka Dokumen</span>', false);
        $response->assertSee('<span>Buka Versi Lama</span>', false);
        $response->assertSee('<span>Unduh</span>', false);
        $response->assertDontSee('[ Buka Dokumen ]', false);
        $response->assertDontSee('[ Buka versi lama ]', false);
    }

    public function test_arsipkan_penilaian_peminjaman_setelah_kirim_ulang_menyimpan_berkas_lama(): void
    {
        $this->seed(PeranSeeder::class);

        $pemohon = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $pemohon->tetapkanPeran(PeranKode::Mahasiswa);

        $petugas = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $petugas->tetapkanPeran(PeranKode::AdminFakultas);

        $berkasLama = Berkas::factory()->create([
            'jenis' => JenisBerkas::Lainnya,
            'diunggah_oleh' => $pemohon->id,
            'nama_asli' => 'pengantar-lama.pdf',
        ]);

        $peminjaman = PeminjamanInventaris::factory()->create([
            'user_id' => $pemohon->id,
            'status' => StatusPeminjamanInventaris::PerluRevisi,
            'surat_pengantar_berkas_id' => $berkasLama->id,
            'penilaian_berkas' => [
                'surat_pengantar' => [
                    'status' => PenilaianBerkasPeminjaman::STATUS_REVISI,
                    'catatan' => 'Scan buram',
                    'dinilai_oleh' => $petugas->id,
                    'dinilai_pada' => now()->toIso8601String(),
                    'berkas_id' => $berkasLama->id,
                ],
            ],
        ]);

        $arsip = PenilaianBerkasPeminjaman::arsipkanSetelahKirimUlang($peminjaman->penilaian_berkas, $peminjaman);

        $this->assertSame(PenilaianBerkasPeminjaman::STATUS_DIKEMBALIKAN, $arsip['surat_pengantar']['status']);
        $this->assertSame($berkasLama->id, $arsip['surat_pengantar']['berkas_id']);
        $this->assertSame('Scan buram', $arsip['surat_pengantar']['catatan']);
    }

    public function test_kunci_berkas_saat_kembalikan_menandai_slot_lain_sebagai_tetap(): void
    {
        $this->seed(PeranSeeder::class);

        $pemohon = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $pemohon->tetapkanPeran(PeranKode::Mahasiswa);
        $petugas = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $petugas->tetapkanPeran(PeranKode::AdminFakultas);

        $berkasPengantar = Berkas::factory()->create([
            'jenis' => JenisBerkas::Lainnya,
            'diunggah_oleh' => $pemohon->id,
        ]);
        $berkasSelfie = Berkas::factory()->create([
            'jenis' => JenisBerkas::SelfiePeminjaman,
            'diunggah_oleh' => $pemohon->id,
        ]);

        $peminjaman = PeminjamanInventaris::factory()->create([
            'user_id' => $pemohon->id,
            'status' => StatusPeminjamanInventaris::Diajukan,
            'surat_pengantar_berkas_id' => $berkasPengantar->id,
            'selfie_mulai_berkas_id' => $berkasSelfie->id,
            'penilaian_berkas' => [
                'surat_pengantar' => [
                    'status' => PenilaianBerkasPeminjaman::STATUS_REVISI,
                    'catatan' => 'Perbaiki surat',
                    'dinilai_oleh' => $petugas->id,
                    'dinilai_pada' => now()->toIso8601String(),
                    'berkas_id' => $berkasPengantar->id,
                ],
            ],
        ]);

        $hasil = PenilaianBerkasPeminjaman::kunciBerkasSaatKembalikan($peminjaman, $petugas);

        $this->assertSame(PenilaianBerkasPeminjaman::STATUS_REVISI, $hasil['surat_pengantar']['status']);
        $this->assertSame(PenilaianBerkasPeminjaman::STATUS_TETAP, $hasil['selfie_mulai']['status']);
        $this->assertSame($berkasSelfie->id, $hasil['selfie_mulai']['berkas_id']);

        $arsip = PenilaianBerkasPeminjaman::arsipkanSetelahKirimUlang($hasil, $peminjaman);
        $this->assertSame(PenilaianBerkasPeminjaman::STATUS_DIKEMBALIKAN, $arsip['surat_pengantar']['status']);
        $this->assertSame(PenilaianBerkasPeminjaman::STATUS_TETAP, $arsip['selfie_mulai']['status']);
    }
}
