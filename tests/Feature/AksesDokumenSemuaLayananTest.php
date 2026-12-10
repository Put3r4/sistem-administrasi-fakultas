<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Enums\StatusPengajuan;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\Inventaris;
use App\Models\Layanan;
use App\Models\PeminjamanGedung;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\PenerbitanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AksesDokumenSemuaLayananTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $mahasiswaLain;

    protected User $dosen;

    protected User $adminFakultas;

    protected User $dekan;

    protected Prodi $prodi;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->prodi = Prodi::firstOrFail();

        $this->mahasiswa = User::factory()->create([
            'name' => 'Mahasiswa Uji Dokumen',
            'email' => 'mhs.dokumen@uts.ac.id',
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '2201010123',
            'angkatan' => '2022',
            'no_wa' => '081234567123',
        ]);

        $this->mahasiswaLain = User::factory()->create([
            'name' => 'Mahasiswa Lain',
            'email' => 'mhs.lain@uts.ac.id',
        ]);
        $this->mahasiswaLain->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswaLain->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '2201010456',
            'angkatan' => '2022',
            'no_wa' => '081234567456',
        ]);

        $this->dosen = User::factory()->create([
            'name' => 'Dr. Dosen Uji',
            'email' => 'dosen.dokumen@uts.ac.id',
        ]);
        $this->dosen->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosen->id,
            'prodi_id' => $this->prodi->id,
            'nidn' => '0812345678',
            'gelar' => 'S.T., M.T.',
            'no_hp' => '081234567800',
        ]);

        $this->adminFakultas = User::factory()->create([
            'name' => 'Admin Fakultas Uji',
            'email' => 'admin.dokumen@uts.ac.id',
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->dekan = User::factory()->create([
            'name' => 'Muhamad Hidayat, Ph.D',
            'email' => 'dekan.dokumen@uts.ac.id',
        ]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'nip_nidn' => '0803097102',
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
        ]);
    }

    public function test_mahasiswa_dapat_melihat_dan_mengunduh_kedua_dokumen_peminjaman_gedung_tanpa_404(): void
    {
        $layananGedung = Layanan::where('slug', 'peminjaman-gedung')->firstOrFail();

        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-GDG-2026-001',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananGedung->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2201010123',
                    'prodi' => $this->prodi->nama,
                    'no_hp' => '081234567123',
                ],
                'data_form' => [
                    'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
                    'jenis_pemohon' => 'Ormawa',
                    'nama_ormawa' => 'Himpunan Mahasiswa Informatika',
                    'nama_gedung' => 'Gedung Rektorat Lantai 3',
                    'ruangan_digunakan' => 'Aula Utama',
                    'agenda_kegiatan' => 'Seminar Nasional Rekayasa Sistem',
                    'tanggal_mulai' => '2026-12-10',
                    'tanggal_selesai' => '2026-12-10',
                    'waktu_mulai' => '08.00',
                    'waktu_selesai' => '15.00',
                    'jenis_tujuan_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
                ],
            ],
        ]);

        app(PenerbitanService::class)->terbitkan($pengajuan, $this->adminFakultas);

        $gedung = PeminjamanGedung::where('pengajuan_id', $pengajuan->id)->firstOrFail();
        $dokPP = Dokumen::findOrFail($gedung->dokumen_pengantar_id);
        $dokPIK = Dokumen::findOrFail($gedung->dokumen_izin_id);

        // Pemohon menerima notifikasi penerbitan untuk kedua dokumen
        $this->assertGreaterThanOrEqual(2, $this->mahasiswa->fresh()->notifications()->count());

        // 1. Detail pengajuan mahasiswa menampilkan KEDUA dokumen (PP & PIK) dan bebas dari tautan rusak /berkas/0/unduh
        $detailResp = $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id));

        $detailResp->assertOk()
            ->assertSee($dokPP->nomor_surat)
            ->assertSee($dokPIK->nomor_surat)
            ->assertSee('Surat Permohonan Peminjaman Gedung')
            ->assertSee('Surat Pemberian Izin Kegiatan')
            ->assertSee(route('dokumen.lihat', $dokPP->id), false)
            ->assertSee(route('dokumen.unduh', $dokPP->id), false)
            ->assertSee(route('dokumen.lihat', $dokPIK->id), false)
            ->assertSee(route('dokumen.unduh', $dokPIK->id), false)
            ->assertDontSee('/berkas/0/unduh', false);

        // 2. Mahasiswa dapat membuka (inline), mengunduh (attachment), melihat detail, dan cek QR kedua dokumen
        foreach ([$dokPP, $dokPIK] as $dok) {
            $lihatResp = $this->actingAs($this->mahasiswa)
                ->withSession(['peran_aktif' => 'mahasiswa'])
                ->get(route('dokumen.lihat', $dok->id));
            $lihatResp->assertOk();
            $this->assertSame('application/pdf', $lihatResp->headers->get('Content-Type'));
            $this->assertStringContainsString('inline;', (string) $lihatResp->headers->get('Content-Disposition'));

            $unduhResp = $this->actingAs($this->mahasiswa)
                ->withSession(['peran_aktif' => 'mahasiswa'])
                ->get(route('dokumen.unduh', $dok->id));
            $unduhResp->assertOk();
            $this->assertSame('application/pdf', $unduhResp->headers->get('Content-Type'));
            $this->assertStringContainsString('attachment;', (string) $unduhResp->headers->get('Content-Disposition'));

            $this->actingAs($this->mahasiswa)
                ->withSession(['peran_aktif' => 'mahasiswa'])
                ->get(route('dokumen.show', $dok->id))
                ->assertOk()
                ->assertSee($dok->nomor_surat)
                ->assertSee(route('dokumen.lihat', $dok->id), false)
                ->assertSee(route('dokumen.unduh', $dok->id), false);

            $this->get(route('verifikasi', $dok->token_qr))
                ->assertOk()
                ->assertSee($dok->nomor_surat);
        }

        // 3. Halaman Dokumen Saya mahasiswa menampilkan kedua dokumen dengan tautan dokumen.lihat & dokumen.unduh
        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.dokumen'))
            ->assertOk()
            ->assertSee($dokPP->nomor_surat)
            ->assertSee($dokPIK->nomor_surat)
            ->assertSee('Surat Permohonan Peminjaman Gedung')
            ->assertSee('Surat Pemberian Izin Kegiatan')
            ->assertSee(route('dokumen.lihat', $dokPP->id), false)
            ->assertSee(route('dokumen.unduh', $dokPP->id), false)
            ->assertSee(route('dokumen.lihat', $dokPIK->id), false)
            ->assertSee(route('dokumen.unduh', $dokPIK->id), false);

        // 4. Dasbor mahasiswa menampilkan tautan dokumen.lihat & dokumen.unduh (bukan hanya verifikasi)
        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor'))
            ->assertOk()
            ->assertSee(route('dokumen.lihat', $dokPP->id), false)
            ->assertSee(route('dokumen.unduh', $dokPP->id), false);

        // 5. Detail antrean & arsip dokumen Admin Fakultas dan Dekan juga menampilkan kedua dokumen dengan tautan valid
        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->assertOk()
            ->assertSee($dokPP->nomor_surat)
            ->assertSee($dokPIK->nomor_surat)
            ->assertSee(route('dokumen.lihat', $dokPP->id), false)
            ->assertSee(route('dokumen.unduh', $dokPIK->id), false);

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.admin-fakultas.dokumen-terbit'))
            ->assertOk()
            ->assertSee(route('dokumen.lihat', $dokPP->id), false)
            ->assertSee(route('dokumen.unduh', $dokPIK->id), false);

        $this->actingAs($this->dekan)
            ->withSession(['peran_aktif' => 'dekan'])
            ->get(route('dasbor.dekan.dokumen-terbit'))
            ->assertOk()
            ->assertSee(route('dokumen.lihat', $dokPP->id), false)
            ->assertSee(route('dokumen.unduh', $dokPIK->id), false);
    }

    public function test_semua_layanan_persuratan_dapat_diterbitkan_dilihat_dan_diunduh_tanpa_404(): void
    {
        $penerbitan = app(PenerbitanService::class);

        $daftarSlugMahasiswa = [
            'aktif-kuliah',
            'penelitian-tugas-akhir',
            'observasi-mata-kuliah',
            'magang-mbkm',
            'cuti-akademik',
            'aktif-kuliah-kembali',
            'pindah-universitas',
            'cek-turnitin',
            'surat-permohonan-data-penelitian',
            'surat-izin-kunjungan-industri',
            'surat-rekomendasi-prodi',
        ];

        foreach ($daftarSlugMahasiswa as $idx => $slug) {
            $layanan = Layanan::where('slug', $slug)->firstOrFail();

            $pengajuan = Pengajuan::create([
                'nomor_tiket' => 'TIK-MHS-'.sprintf('%03d', $idx + 1),
                'user_id' => $this->mahasiswa->id,
                'layanan_id' => $layanan->id,
                'status' => StatusPengajuan::Disetujui,
                'snapshot_data' => [
                    'pemohon' => [
                        'nama' => $this->mahasiswa->name,
                        'nim' => '2201010123',
                        'prodi' => $this->prodi->nama,
                        'semester' => 'V (Lima)',
                        'angkatan' => '2022',
                        'tahun_akademik' => '2026/2027 Ganjil',
                        'no_hp' => '081234567123',
                    ],
                    'data_form' => [
                        'judul_penelitian' => 'Analisis Sistem Informasi',
                        'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                        'judul_skripsi' => 'Analisis Sistem Informasi',
                        'nama_instansi' => 'PT Sumbawa Teknologi',
                        'alamat_instansi' => 'Sumbawa Besar',
                        'tanggal_mulai' => '2026-12-01',
                        'tanggal_selesai' => '2026-12-30',
                        'keperluan' => 'Keperluan akademik',
                    ],
                    'hasil_turnitin' => [
                        'persentase_similaritas' => 12,
                        'status_kelolosan' => 'LOLOS',
                        'kategori' => 'Layak Sidang',
                        'tanggal_pemeriksaan' => '03/12/2026',
                        'keterangan_anjuran' => 'Memenuhi syarat.',
                    ],
                ],
            ]);

            if ($slug === 'cek-turnitin') {
                $slotLaporan = $layanan->persyaratan()->where('kode_slot', 'turnitin_laporan')->first();
                Storage::disk('local')->put("turnitin/2026/12/laporan_{$idx}.pdf", '%PDF-1.4 dummy');
                $laporan = Berkas::create([
                    'pengajuan_id' => $pengajuan->id,
                    'persyaratan_id' => $slotLaporan?->id,
                    'jenis' => JenisBerkas::Persyaratan->value,
                    'nama_asli' => 'laporan_turnitin_lengkap.pdf',
                    'path_privat' => "turnitin/2026/12/laporan_{$idx}.pdf",
                    'mime' => 'application/pdf',
                    'ukuran' => 14,
                    'hash_sha256' => hash('sha256', '%PDF-1.4 dummy'),
                    'versi' => 1,
                    'aktif' => true,
                    'sensitif' => true,
                    'diunggah_oleh' => $this->adminFakultas->id,
                ]);
                $snap = $pengajuan->snapshot_data;
                $snap['hasil_turnitin']['laporan_berkas_id'] = $laporan->id;
                $pengajuan->update(['snapshot_data' => $snap]);
            }

            $dokumen = $penerbitan->terbitkan($pengajuan, $this->adminFakultas);

            $this->actingAs($this->mahasiswa)
                ->withSession(['peran_aktif' => 'mahasiswa'])
                ->get(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id))
                ->assertOk()
                ->assertSee(route('dokumen.lihat', $dokumen->id), false)
                ->assertSee(route('dokumen.unduh', $dokumen->id), false)
                ->assertDontSee('/berkas/0/unduh', false);

            $this->actingAs($this->mahasiswa)
                ->withSession(['peran_aktif' => 'mahasiswa'])
                ->get(route('dokumen.lihat', $dokumen->id))
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf');

            $this->actingAs($this->mahasiswa)
                ->withSession(['peran_aktif' => 'mahasiswa'])
                ->get(route('dokumen.unduh', $dokumen->id))
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf');
        }

        $daftarSlugDosen = [
            'surat-tugas-dosen',
            'surat-izin-penelitian-dosen',
            'surat-izin-pengabdian-dosen',
            'peminjaman-gedung',
        ];

        foreach ($daftarSlugDosen as $idx => $slug) {
            $layanan = Layanan::where('slug', $slug)->firstOrFail();

            $pengajuan = Pengajuan::create([
                'nomor_tiket' => 'TIK-DSN-'.sprintf('%03d', $idx + 1),
                'user_id' => $this->dosen->id,
                'layanan_id' => $layanan->id,
                'status' => StatusPengajuan::Disetujui,
                'snapshot_data' => [
                    'pemohon' => [
                        'nama' => $this->dosen->name,
                        'nidn' => '0812345678',
                        'prodi' => $this->prodi->nama,
                        'no_hp' => '081234567800',
                    ],
                    'data_form' => [
                        'penugasan_sebagai' => 'Pemakalah Seminar Nasional',
                        'penyelenggara' => 'Universitas Teknologi Sumbawa',
                        'tempat' => 'Aula Rektorat UTS',
                        'agenda' => 'Seminar Nasional Teknologi',
                        'agenda_kegiatan' => 'Seminar Nasional Teknologi',
                        'nama_instansi' => 'Bappeda Sumbawa',
                        'alamat_instansi' => 'Sumbawa Besar',
                        'nama_gedung' => 'Gedung Rektorat UTS',
                        'ruangan_digunakan' => 'Ruang Rapat Utama',
                        'tanggal_mulai' => '2026-12-10',
                        'tanggal_selesai' => '2026-12-11',
                    ],
                ],
            ]);

            $dokumen = $penerbitan->terbitkan($pengajuan, $this->adminFakultas);

            $this->actingAs($this->dosen)
                ->withSession(['peran_aktif' => 'dosen'])
                ->get(route('dasbor.dosen.pengajuan.show', $pengajuan->id))
                ->assertOk()
                ->assertSee(route('dokumen.lihat', $dokumen->id), false)
                ->assertSee(route('dokumen.unduh', $dokumen->id), false);

            $this->actingAs($this->dosen)
                ->withSession(['peran_aktif' => 'dosen'])
                ->get(route('dokumen.lihat', $dokumen->id))
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf');

            $this->actingAs($this->dosen)
                ->withSession(['peran_aktif' => 'dosen'])
                ->get(route('dokumen.unduh', $dokumen->id))
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf');
        }
    }

    public function test_dokumen_saya_mahasiswa_menampilkan_disposisi_ruangan_dan_inventaris_dengan_filter_dan_isolasi(): void
    {
        $ruangan = Ruangan::factory()->create([
            'nama' => 'Lab Rekayasa Perangkat Lunak',
            'aktif' => true,
        ]);

        $inventaris = Inventaris::factory()->create([
            'kode' => 'INV-PRJ-01',
            'nama' => 'Proyektor Epson EB-X51',
            'ruangan_id' => $ruangan->id,
            'total' => 5,
            'tersedia' => 4,
            'aktif' => true,
        ]);

        $pathRuangan = 'dokumen/2026/12/DISP_R_TEST.pdf';
        $pathInventaris = 'dokumen/2026/12/DISP_B_TEST.pdf';
        Storage::disk('local')->put($pathRuangan, '%PDF-1.4 disposisi ruangan');
        Storage::disk('local')->put($pathInventaris, '%PDF-1.4 disposisi inventaris');

        $dokRuangan = Dokumen::create([
            'uuid' => (string) Str::uuid(),
            'jenis_dokumen' => 'disposisi_ruangan',
            'nomor_surat' => 'PRM-2026-0001',
            'kode_surat' => KodeSurat::DISP,
            'nomor_urut' => 1,
            'tahun' => 2026,
            'token_qr' => Str::random(32),
            'hash_sha256' => hash('sha256', '%PDF-1.4 disposisi ruangan'),
            'path_berkas' => $pathRuangan,
            'ukuran_bita' => 26,
            'mime_type' => 'application/pdf',
            'penandatangan_snapshot' => ['nama' => 'Admin Fakultas Uji', 'jabatan' => 'Dekan Fakultas Rekayasa Sistem'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->adminFakultas->id,
            'diterbitkan_pada' => now(),
        ]);

        PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PRM-2026-0001',
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $ruangan->id,
            'dokumen_id' => $dokRuangan->id,
            'kategori' => 'pribadi',
            'tanggal_pinjam' => '2026-12-15',
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'durasi_menit' => 120,
            'keperluan' => 'Latihan Presentasi',
            'jumlah_peserta' => 15,
            'status' => StatusPeminjamanRuangan::Disetujui,
        ]);

        $dokInventaris = Dokumen::create([
            'uuid' => (string) Str::uuid(),
            'jenis_dokumen' => 'disposisi_inventaris',
            'nomor_surat' => 'PINV-2026-0001',
            'kode_surat' => KodeSurat::DISP,
            'nomor_urut' => 2,
            'tahun' => 2026,
            'token_qr' => Str::random(32),
            'hash_sha256' => hash('sha256', '%PDF-1.4 disposisi inventaris'),
            'path_berkas' => $pathInventaris,
            'ukuran_bita' => 29,
            'mime_type' => 'application/pdf',
            'penandatangan_snapshot' => ['nama' => 'Admin Fakultas Uji', 'jabatan' => 'Dekan Fakultas Rekayasa Sistem'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->adminFakultas->id,
            'diterbitkan_pada' => now(),
        ]);

        $pinjamInv = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINV-2026-0001',
            'user_id' => $this->mahasiswa->id,
            'dokumen_id' => $dokInventaris->id,
            'tanggal_pinjam' => '2026-12-15',
            'rencana_kembali' => '2026-12-16',
            'keperluan' => 'Workshop Mahasiswa',
            'status' => StatusPeminjamanInventaris::Disetujui,
        ]);

        $pinjamInv->details()->create([
            'inventaris_id' => $inventaris->id,
            'jumlah_pinjam' => 1,
        ]);

        // Tampil di Dokumen Saya Mahasiswa dan filter disposisi
        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.dokumen'))
            ->assertOk()
            ->assertSee('PRM-2026-0001')
            ->assertSee('PINV-2026-0001')
            ->assertSee(route('dokumen.lihat', $dokRuangan->id), false)
            ->assertSee(route('dokumen.unduh', $dokInventaris->id), false);

        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.dokumen', ['jenis' => 'disposisi']))
            ->assertOk()
            ->assertSee('PRM-2026-0001')
            ->assertSee('PINV-2026-0001');

        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.dokumen', ['jenis' => 'persuratan']))
            ->assertOk()
            ->assertDontSee('PRM-2026-0001')
            ->assertDontSee('PINV-2026-0001');

        // Mahasiswa pemilik dapat lihat & unduh kedua disposisi
        $this->actingAs($this->mahasiswa)
            ->get(route('dokumen.lihat', $dokRuangan->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($this->mahasiswa)
            ->get(route('dokumen.unduh', $dokInventaris->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // Mahasiswa lain diblokir 403
        $this->actingAs($this->mahasiswaLain)
            ->get(route('dokumen.lihat', $dokRuangan->id))
            ->assertForbidden();
        $this->actingAs($this->mahasiswaLain)
            ->get(route('dokumen.unduh', $dokInventaris->id))
            ->assertForbidden();
        $this->actingAs($this->mahasiswaLain)
            ->get(route('dokumen.show', $dokRuangan->id))
            ->assertForbidden();
    }

    public function test_keamanan_akses_dokumen_orang_lain_pembatalan_ganda_dan_fallback_berkas_lama(): void
    {
        $layananGedung = Layanan::where('slug', 'peminjaman-gedung')->firstOrFail();

        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-GDG-2026-002',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananGedung->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2201010123',
                    'prodi' => $this->prodi->nama,
                ],
                'data_form' => [
                    'nama_gedung' => 'Gedung Serbaguna UTS',
                    'ruangan_digunakan' => 'Ruang Utama',
                    'agenda_kegiatan' => 'Pelatihan Kepemimpinan',
                    'tanggal_mulai' => '2026-12-20',
                    'tanggal_selesai' => '2026-12-20',
                ],
            ],
        ]);

        $penerbitan = app(PenerbitanService::class);
        $penerbitan->terbitkan($pengajuan, $this->adminFakultas);

        $gedung = PeminjamanGedung::where('pengajuan_id', $pengajuan->id)->firstOrFail();
        $dokPP = Dokumen::findOrFail($gedung->dokumen_pengantar_id);
        $dokPIK = Dokumen::findOrFail($gedung->dokumen_izin_id);

        // Tamu dialihkan ke login
        $this->get(route('dokumen.lihat', $dokPP->id))->assertRedirect(route('login'));
        $this->get(route('dokumen.unduh', $dokPIK->id))->assertRedirect(route('login'));

        // Mahasiswa lain diblokir 403 untuk kedua dokumen
        $this->actingAs($this->mahasiswaLain)->get(route('dokumen.lihat', $dokPP->id))->assertForbidden();
        $this->actingAs($this->mahasiswaLain)->get(route('dokumen.unduh', $dokPP->id))->assertForbidden();
        $this->actingAs($this->mahasiswaLain)->get(route('dokumen.lihat', $dokPIK->id))->assertForbidden();
        $this->actingAs($this->mahasiswaLain)->get(route('dokumen.unduh', $dokPIK->id))->assertForbidden();

        // Pembatalan salah satu dokumen membatalkan pasangan (PP & PIK), mengunci pemohon (403),
        // dan mengembalikan pengajuan sebagai Perlu Revisi (tanpa penolakan permanen)
        $penerbitan->batalkanDokumen($dokPP, 'Jadwal gedung berubah karena agenda rektorat.', $this->adminFakultas);

        $this->assertSame(StatusPengajuan::PerluRevisi, $pengajuan->fresh()->status);
        $this->assertSame(StatusDokumen::Dibatalkan, $dokPP->fresh()->status);
        $this->assertSame(StatusDokumen::Dibatalkan, $dokPIK->fresh()->status);
        $this->assertNull($pengajuan->fresh()->peminjamanGedung->dokumen_pengantar_id);
        $this->assertNull($pengajuan->fresh()->peminjamanGedung->dokumen_izin_id);

        $this->actingAs($this->mahasiswa)->get(route('dokumen.lihat', $dokPP->id))->assertForbidden();
        $this->actingAs($this->mahasiswa)->get(route('dokumen.unduh', $dokPP->id))->assertForbidden();
        $this->actingAs($this->mahasiswa)->get(route('dokumen.lihat', $dokPIK->id))->assertForbidden();
        $this->actingAs($this->mahasiswa)->get(route('dokumen.unduh', $dokPIK->id))->assertForbidden();

        // Admin Fakultas & Dekan tetap dapat membuka/mengunduh dokumen dibatalkan untuk kepentingan arsip audit
        $this->actingAs($this->adminFakultas)->get(route('dokumen.lihat', $dokPP->id))->assertOk();
        $this->actingAs($this->dekan)->get(route('dokumen.unduh', $dokPIK->id))->assertOk();

        // Fallback dokumen legacy yang hanya menyimpan path di model Berkas (path_berkas kosong)
        $layananAktif = Layanan::where('slug', 'aktif-kuliah')->firstOrFail();
        $pengajuanLegacy = Pengajuan::create([
            'nomor_tiket' => 'TIK-LGC-001',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananAktif->id,
            'status' => StatusPengajuan::Diterbitkan,
        ]);

        $legacyPath = 'dokumen/2026/12/LEGACY_TEST.pdf';
        Storage::disk('local')->put($legacyPath, '%PDF-1.4 dokumen legacy');

        Berkas::create([
            'pengajuan_id' => $pengajuanLegacy->id,
            'jenis' => JenisBerkas::DokumenTerbit->value,
            'nama_asli' => 'aktif_kuliah_legacy.pdf',
            'path_privat' => $legacyPath,
            'mime' => 'application/pdf',
            'ukuran' => 23,
            'hash_sha256' => hash('sha256', '%PDF-1.4 dokumen legacy'),
            'versi' => 1,
            'aktif' => true,
            'sensitif' => false,
            'diunggah_oleh' => $this->adminFakultas->id,
        ]);

        $dokLegacy = Dokumen::create([
            'uuid' => (string) Str::uuid(),
            'pengajuan_id' => $pengajuanLegacy->id,
            'nomor_surat' => '099/UTS/FRS/AK/XII/2026',
            'kode_surat' => KodeSurat::AK,
            'nomor_urut' => 99,
            'tahun' => 2026,
            'token_qr' => Str::random(32),
            'hash_sha256' => hash('sha256', '%PDF-1.4 dokumen legacy'),
            'path_berkas' => '',
            'ukuran_bita' => 23,
            'mime_type' => 'application/pdf',
            'penandatangan_snapshot' => ['nama' => 'Muhamad Hidayat, Ph.D', 'jabatan' => 'Dekan Fakultas Rekayasa Sistem'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->adminFakultas->id,
            'diterbitkan_pada' => now(),
        ]);

        $this->actingAs($this->mahasiswa)
            ->get(route('dokumen.lihat', $dokLegacy->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($this->mahasiswa)
            ->get(route('dokumen.unduh', $dokLegacy->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }
}
