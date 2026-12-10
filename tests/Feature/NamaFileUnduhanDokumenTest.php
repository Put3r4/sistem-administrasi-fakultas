<?php

namespace Tests\Feature;

use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPengajuan;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\PeminjamanInventaris;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NamaFileUnduhanDokumenTest extends TestCase
{
    use RefreshDatabase;

    public function test_nama_file_unduhan_mengikuti_pola_nomor_kategori_pemohon(): void
    {
        Storage::fake('local');
        $this->seed([PeranSeeder::class, ProdiSeeder::class, LayananKatalogSeeder::class]);

        $prodi = Prodi::firstOrFail();
        $mahasiswa = User::factory()->create(['name' => 'Saputra Budiman']);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $mahasiswa->id,
            'prodi_id' => $prodi->id,
            'nim' => '241001049',
        ]);

        $admin = User::factory()->create(['name' => 'Admin Fakultas']);
        $admin->tetapkanPeran(PeranKode::AdminFakultas);

        $layanan = Layanan::where('kode', '05_data_penelitian')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Diterbitkan,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Saputra Budiman',
                    'nim' => '241001049',
                    'prodi' => $prodi->nama,
                ],
                'data_form' => [
                    'judul_penelitian' => 'Sistem Informasi',
                    'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                    'nama_instansi' => 'Dinas Kominfo',
                ],
            ],
        ]);

        $path = 'dokumen/uji-nama-file.pdf';
        Storage::disk('local')->put($path, '%PDF-1.7 uji nama file');

        $dokumen = Dokumen::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis_dokumen' => $layanan->nama,
            'nomor_surat' => '0002/UTS/FRS/SPP/XII/2026',
            'kode_surat' => KodeSurat::SPP,
            'nomor_urut' => 2,
            'tahun' => 2026,
            'token_qr' => str_repeat('a', 32),
            'hash_sha256' => hash('sha256', 'uji'),
            'path_berkas' => $path,
            'ukuran_bita' => 24,
            'mime_type' => 'application/pdf',
            'penandatangan_snapshot' => ['nama' => 'Muhamad Hidayat, Ph.D', 'jabatan' => 'Dekan'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $admin->id,
            'diterbitkan_pada' => now(),
        ]);

        $nama = $dokumen->fresh([
            'pengajuan.layanan',
            'pengajuan.user',
        ])->namaFileUnduhan();

        $this->assertSame(
            '0002-UTS-FRS-SPP-XII-2026_Surat Permohonan Data Penelitian_Saputra Budiman.pdf',
            $nama
        );

        $response = $this->actingAs($mahasiswa)->get(route('dokumen.unduh', $dokumen->id));

        $response->assertOk();
        $response->assertDownload($nama);
    }

    public function test_nama_file_disposisi_inventaris_tidak_mengulang_nomor_peminjaman(): void
    {
        Storage::fake('local');
        $this->seed([PeranSeeder::class, ProdiSeeder::class]);

        $mahasiswa = User::factory()->create(['nama' => 'Saputra Budiman']);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        $admin = User::factory()->create(['nama' => 'Admin Fakultas']);
        $admin->tetapkanPeran(PeranKode::AdminFakultas);

        $path = 'dokumen/uji-disposisi-inventaris.pdf';
        Storage::disk('local')->put($path, '%PDF-1.7 uji disposisi');

        $dokumen = Dokumen::create([
            'pengajuan_id' => null,
            'jenis_dokumen' => 'disposisi_inventaris',
            'nomor_surat' => 'PINJAM-B-202612-0003',
            'kode_surat' => KodeSurat::DISP,
            'nomor_urut' => 3,
            'tahun' => 2026,
            'token_qr' => str_repeat('b', 32),
            'hash_sha256' => hash('sha256', 'uji-disposisi'),
            'path_berkas' => $path,
            'ukuran_bita' => 24,
            'mime_type' => 'application/pdf',
            'penandatangan_snapshot' => ['nama' => 'Admin Fakultas', 'jabatan' => 'Admin Fakultas'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $admin->id,
            'diterbitkan_pada' => now(),
        ]);

        PeminjamanInventaris::factory()->create([
            'user_id' => $mahasiswa->id,
            'dokumen_id' => $dokumen->id,
            'nomor_peminjaman' => 'PINJAM-B-202612-0003',
            'status' => StatusPeminjamanInventaris::Dipinjam,
        ]);

        $nama = $dokumen->fresh([
            'peminjamanInventaris.user',
        ])->namaFileUnduhan();

        $this->assertSame(
            'PINJAM-B-202612-0003_Lembar Disposisi Peminjaman Inventaris_Saputra Budiman.pdf',
            $nama
        );
        $this->assertSame(1, substr_count($nama, 'PINJAM-B-202612-0003'));
    }
}
