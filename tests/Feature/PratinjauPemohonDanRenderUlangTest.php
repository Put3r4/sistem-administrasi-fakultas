<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\AuditLog;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PenghitungNomorSurat;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\PenerbitanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class PratinjauPemohonDanRenderUlangTest extends TestCase
{
    use RefreshDatabase;

    private const ALAMAT = 'Jl. Pendidikan No. 123, Mataram';

    protected User $mahasiswa;

    protected User $dosen;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $prodi = Prodi::where('kode', 'IF')->firstOrFail();

        $this->mahasiswa = User::factory()->mahasiswa()->create(['nama' => 'Siti Aminah']);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $prodi->id,
            'nim' => '2201010001',
            'angkatan' => '2022',
        ]);

        $this->dosen = User::factory()->dosen()->create(['nama' => 'Ahmad Dahlan']);
        ProfilDosen::create([
            'user_id' => $this->dosen->id,
            'nidn' => '0812345678',
            'prodi_id' => $prodi->id,
            'gelar' => 'S.T., M.T.',
            'no_wa' => '081234567890',
        ]);

        $this->admin = User::factory()->adminFakultas()->create();
        $dekan = User::factory()->dekan()->create(['nama' => 'Muhamad Hidayat, Ph.D']);
        ProfilPejabat::create([
            'user_id' => $dekan->id,
            'nip_nidn' => '0803097102',
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
        ]);
    }

    public function test_render_ulang_surat_sah_mempertahankan_nomor_dan_memperbarui_hash(): void
    {
        $layanan = Layanan::where('kode', '06')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Siti Aminah',
                    'nim' => '2201010001',
                    'prodi' => 'Teknik Informatika',
                ],
                'data_form' => [
                    'judul_penelitian' => 'Sistem Antrian Layanan',
                    'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                    'jabatan_tujuan' => 'Kepala Dinas',
                    'nama_instansi' => 'Dinas Komunikasi dan Informatika',
                    'alamat_instansi' => self::ALAMAT,
                    'tanggal_mulai' => '2026-12-01',
                    'tanggal_selesai' => '2026-12-20',
                ],
            ],
        ]);

        $dokumen = app(PenerbitanService::class)->terbitkan($pengajuan, $this->admin);
        $nomor = $dokumen->nomor_surat;
        $token = $dokumen->token_qr;
        $terbit = $dokumen->diterbitkan_pada?->toDateTimeString();

        $hasil = app(PenerbitanService::class)->renderUlangArsip($dokumen->fresh(), $this->admin);
        $berkas = Storage::disk('local')->get($hasil->path_berkas);

        $this->assertSame($nomor, $hasil->nomor_surat);
        $this->assertSame($token, $hasil->token_qr);
        $this->assertSame($terbit, $hasil->diterbitkan_pada?->toDateTimeString());
        $this->assertSame(hash('sha256', $berkas), $hasil->hash_sha256);
        $this->assertSame($hasil->hash_sha256, $hasil->berkas?->hash_sha256);
        $teks = $this->teksPdf($berkas);
        $this->assertStringContainsString(self::ALAMAT, $teks);
        $this->assertStringContainsString('Tempat', $teks);
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'render_ulang_arsip',
            'objek_id' => (string) $hasil->id,
        ]);
        $this->assertSame(1, AuditLog::where('aksi', 'render_ulang_arsip')->count());
    }

    public function test_pratinjau_mahasiswa_memuat_isian_tanpa_tanda_tangan_dan_tanpa_menyimpan(): void
    {
        $layanan = Layanan::where('kode', '06')->firstOrFail();
        $penghitungAwal = PenghitungNomorSurat::query()->sum('nomor_terakhir');

        $susunan = app(PenerbitanService::class)->susunPratinjauPemohon(
            $this->mahasiswa->fresh(['profilMahasiswa.prodi']),
            $layanan,
            [
                'judul_penelitian' => 'Sistem Antrian Layanan',
                'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                'jabatan_tujuan' => 'Kepala Dinas',
                'nama_instansi' => 'Dinas Komunikasi dan Informatika',
                'alamat_instansi' => self::ALAMAT,
                'tanggal_mulai' => '2026-12-01',
                'tanggal_selesai' => '2026-12-20',
            ]
        );
        $html = view($susunan[0]['view'], $susunan[0]['data'])->render();
        $blokPenerima = $this->blokPenerima($html);

        $this->assertStringContainsString('[DRAF]', $html);
        $this->assertStringContainsString('DRAF BELUM DITANDATANGANI', $html);
        $this->assertStringContainsString('&nbsp;&nbsp;&nbsp;&nbsp;Tempat', $blokPenerima);
        $this->assertStringNotContainsString(self::ALAMAT, $blokPenerima);
        $this->assertSame(1, substr_count($html, self::ALAMAT));
        $this->assertStringNotContainsString('ditandatangani secara elektronik', $html);
        $this->assertStringNotContainsString('<img', $blokPenerima);

        $response = $this->actingAs($this->mahasiswa)->followingRedirects()->post(
            route('dasbor.mahasiswa.ajukan.pratinjau', $layanan->slug),
            [
                'judul_penelitian' => 'Sistem Antrian Layanan',
                'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                'nama_instansi' => 'Dinas Komunikasi dan Informatika',
                'alamat_instansi' => self::ALAMAT,
                'jenis_pratinjau' => 'utama',
            ]
        );

        $response->assertOk();
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertSame(0, Dokumen::count());
        $this->assertSame(0, Pengajuan::count());
        $this->assertSame($penghitungAwal, PenghitungNomorSurat::query()->sum('nomor_terakhir'));
    }

    public function test_pratinjau_dosen_berhasil_dan_mahasiswa_ditolak_pada_layanan_dosen(): void
    {
        $layanan = Layanan::where('kode', '05_izin_pengabdian_dosen')->firstOrFail();

        $susunan = app(PenerbitanService::class)->susunPratinjauPemohon(
            $this->dosen->fresh(['profilDosen.prodi']),
            $layanan,
            [
                'jabatan_tujuan' => 'Pimpinan Mitra',
                'nama_instansi' => 'Desa Moyo',
                'alamat_instansi' => self::ALAMAT,
                'tema_pengabdian' => 'Pelatihan Layanan Digital',
                'bentuk_kegiatan' => 'Pelatihan perangkat desa',
                'tanggal_mulai' => '2026-12-10',
                'tanggal_selesai' => '2026-12-12',
            ]
        );
        $html = view($susunan[0]['view'], $susunan[0]['data'])->render();

        $this->assertStringContainsString('&nbsp;&nbsp;&nbsp;&nbsp;Tempat', $this->blokPenerima($html));
        $this->assertSame(1, substr_count($html, self::ALAMAT));
        $this->assertStringNotContainsString('ditandatangani secara elektronik', $html);

        $this->actingAs($this->dosen)
            ->followingRedirects()
            ->post(route('dasbor.dosen.ajukan.pratinjau', $layanan->slug), [
                'nama_instansi' => 'Desa Moyo',
                'alamat_instansi' => self::ALAMAT,
            ])
            ->assertOk();

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.pratinjau', $layanan->slug), [
                'nama_instansi' => 'Desa Moyo',
                'alamat_instansi' => self::ALAMAT,
            ])
            ->assertForbidden();
    }

    public function test_pratinjau_gedung_menyediakan_permohonan_dan_izin_tanpa_tanda_tangan(): void
    {
        $layanan = Layanan::where('kode', '05_peminjaman_gedung')->firstOrFail();
        $isian = [
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
            'jenis_pemohon' => 'Perorangan',
            'nama_gedung' => 'Gedung Rektorat',
            'ruangan_digunakan' => 'Aula Utama',
            'agenda_kegiatan' => 'Seminar Nasional',
            'tanggal_mulai' => '2026-12-18',
            'tanggal_selesai' => '2026-12-18',
            'waktu_mulai' => '08.00',
            'waktu_selesai' => '12.00',
            'jenis_tujuan_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
        ];

        $susunan = app(PenerbitanService::class)->susunPratinjauPemohon(
            $this->mahasiswa->fresh(['profilMahasiswa.prodi']),
            $layanan,
            $isian
        );

        $this->assertSame(['permohonan', 'izin'], array_column($susunan, 'kunci'));
        foreach ($susunan as $bagian) {
            $html = view($bagian['view'], $bagian['data'])->render();
            $this->assertStringContainsString('DRAF BELUM DITANDATANGANI', $html);
            $this->assertStringContainsString('Seminar Nasional', $html);
            $this->assertStringNotContainsString('ditandatangani secara elektronik', $html);
        }

        $this->actingAs($this->mahasiswa)
            ->followingRedirects()
            ->post(route('dasbor.mahasiswa.ajukan.pratinjau', $layanan->slug), $isian + ['jenis_pratinjau' => 'permohonan'])
            ->assertOk();
        $this->actingAs($this->mahasiswa)
            ->followingRedirects()
            ->post(route('dasbor.mahasiswa.ajukan.pratinjau', $layanan->slug), $isian + ['jenis_pratinjau' => 'izin'])
            ->assertOk();
        $this->assertSame(0, Dokumen::count());
    }

    public function test_layanan_tanpa_dokumen_tidak_menawarkan_pratinjau(): void
    {
        $layanan = Layanan::where('kode', '17_18')->firstOrFail();

        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $layanan->slug))
            ->assertOk()
            ->assertDontSee('Pratinjau Surat');

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.pratinjau', $layanan->slug), [])
            ->assertStatus(400);
    }

    public function test_formulir_berdokumen_menampilkan_tombol_pratinjau(): void
    {
        $penelitian = Layanan::where('kode', '06')->firstOrFail();
        $pengabdian = Layanan::where('kode', '05_izin_pengabdian_dosen')->firstOrFail();
        $gedung = Layanan::where('kode', '05_peminjaman_gedung')->firstOrFail();

        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $penelitian->slug))
            ->assertOk()
            ->assertSee('Pratinjau Surat')
            ->assertSee('data-pratinjau="true"', false);

        $this->actingAs($this->dosen)
            ->get(route('dasbor.dosen.ajukan.buat', $pengabdian->slug))
            ->assertOk()
            ->assertSee('Pratinjau Surat');

        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $gedung->slug))
            ->assertOk()
            ->assertSee('Pratinjau Surat Permohonan')
            ->assertSee('Pratinjau Surat Izin Kegiatan')
            ->assertSee('data-pratinjau="true"', false);
    }

    public function test_pratinjau_semua_layanan_berdokumen_menghasilkan_pdf_valid(): void
    {
        $isian = [
            'judul_penelitian' => 'Judul Uji Pratinjau',
            'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
            'judul' => 'Judul Uji',
            'judul_tugas' => 'Tugas Uji',
            'judul_skripsi' => 'Skripsi Uji',
            'nama_instansi' => 'Instansi Uji',
            'instansi_tujuan' => 'Instansi Uji',
            'tempat_kunjungan' => 'Tempat Uji',
            'alamat_instansi' => self::ALAMAT,
            'alamat_perusahaan' => self::ALAMAT,
            'rincian_data' => 'Rincian data uji',
            'tujuan_kunjungan' => 'Kunjungan uji',
            'keperluan' => 'Keperluan uji',
            'tujuan_surat' => 'Tujuan uji',
            'data_yang_dihimpun' => 'Data uji',
            'data_observasi' => 'Observasi uji',
            'mata_kuliah' => 'Mata Kuliah Uji',
            'dosen_pengampu' => 'Dosen Uji',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-20',
            'tanggal_kunjungan' => '2026-12-10',
            'jenis_pengajuan' => 'Personal',
            'keperluan_rekomendasi' => 'Beasiswa',
            'tema_pengabdian' => 'Tema uji',
            'bentuk_kegiatan' => 'Pelatihan',
            'penugasan_sebagai' => 'Pemateri',
            'penyelenggara' => 'Panitia',
            'tempat' => 'Aula',
            'jenis_pemohon' => 'Perorangan',
            'nama_gedung' => 'Gedung A',
            'ruangan_digunakan' => 'Ruang 1',
            'agenda_kegiatan' => 'Seminar',
            'waktu_mulai' => '08.00',
            'waktu_selesai' => '12.00',
            'similarity_score' => '15',
            'jenis_pratinjau' => 'utama',
        ];

        $layananList = Layanan::query()
            ->where('is_active', true)
            ->where('kerangka_pdf', '!=', 'tanpa_dokumen')
            ->orderBy('urutan')
            ->get();

        $this->assertNotEmpty($layananList);
        $this->assertTrue($layananList->contains(fn (Layanan $l) => $l->kode === '05_data_penelitian'));
        $this->assertTrue($layananList->contains(fn (Layanan $l) => $l->kode === '05_kunjungan_industri'));
        $this->assertTrue($layananList->contains(fn (Layanan $l) => $l->kode === '05_rekomendasi_prodi'));

        foreach ($layananList as $layanan) {
            $isDosen = $layanan->kelompok === 'dosen' || str_contains($layanan->kode, 'dosen');
            $pemohon = $isDosen ? $this->dosen : $this->mahasiswa;
            $rute = $isDosen ? 'dasbor.dosen.ajukan.pratinjau' : 'dasbor.mahasiswa.ajukan.pratinjau';

            $kunciList = $layanan->kode === '05_peminjaman_gedung'
                ? ['permohonan', 'izin']
                : ['utama'];

            foreach ($kunciList as $kunci) {
                $this->assertPratinjauDapatDimuatUlang(
                    $pemohon,
                    $rute,
                    $layanan,
                    array_merge($isian, ['jenis_pratinjau' => $kunci]),
                    'lengkap'
                );
                $this->assertPratinjauDapatDimuatUlang(
                    $pemohon,
                    $rute,
                    $layanan,
                    ['jenis_pratinjau' => $kunci],
                    'kosong'
                );
                $this->assertPratinjauDapatDimuatUlang(
                    $pemohon,
                    $rute,
                    $layanan,
                    [
                        'jenis_pratinjau' => $kunci,
                        'tanggal_kunjungan' => 'bukan-tanggal',
                        'tanggal_mulai' => '01/12/2026',
                        'tanggal_selesai' => 'juga-bukan',
                    ],
                    'tanggal-aneh'
                );
            }
        }

        $this->assertSame(0, Dokumen::count());
        $this->assertSame(0, Pengajuan::count());
    }

    public function test_pratinjau_format_template_data_penelitian_berupa_pdf_valid(): void
    {
        $layanan = Layanan::where('kode', '05_data_penelitian')->firstOrFail();

        $response = $this->get(route('layanan.pratinjau-template', $layanan->slug));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');

        $berkas = $response->baseResponse;
        $this->assertInstanceOf(BinaryFileResponse::class, $berkas);
        $isi = file_get_contents($berkas->getFile()->getPathname());
        $this->assertNotFalse($isi);
        $this->assertStringStartsWith('%PDF-', $isi);
    }

    public function test_pratinjau_isian_kosong_parsial_dan_tanggal_invalid_tetap_pdf(): void
    {
        $kasusKhusus = [
            '05_kunjungan_industri',
            '05_data_penelitian',
            '05_rekomendasi_prodi',
            '06',
        ];

        foreach ($kasusKhusus as $kode) {
            $layanan = Layanan::where('kode', $kode)->firstOrFail();
            $rute = 'dasbor.mahasiswa.ajukan.pratinjau';

            $payloads = [
                'kosong' => ['jenis_pratinjau' => 'utama'],
                'parsial' => [
                    'jenis_pratinjau' => 'utama',
                    'nama_instansi' => 'Instansi Uji',
                    'tempat_kunjungan' => 'PT Uji',
                    'tujuan_kunjungan' => 'Kunjungan uji',
                ],
                'tanggal_dmy' => [
                    'jenis_pratinjau' => 'utama',
                    'tanggal_kunjungan' => '10/12/2026',
                    'tanggal_mulai' => '01/12/2026',
                    'tanggal_selesai' => '20/12/2026',
                ],
                'tanggal_invalid' => [
                    'jenis_pratinjau' => 'utama',
                    'tanggal_kunjungan' => 'bukan-tanggal',
                    'tanggal_mulai' => 'bukan-tanggal',
                    'tanggal_selesai' => 'juga-bukan',
                ],
            ];

            foreach ($payloads as $label => $payload) {
                $response = $this->actingAs($this->mahasiswa)->followingRedirects()->post(route($rute, $layanan->slug), $payload);

                $this->assertSame(
                    200,
                    $response->status(),
                    "Pratinjau {$label} gagal untuk {$kode}: HTTP {$response->status()}"
                );
                $response->assertHeader('content-type', 'application/pdf');
                $this->assertStringStartsWith(
                    '%PDF-',
                    $response->getContent(),
                    "PDF tidak valid untuk {$kode} kasus {$label}"
                );
            }
        }

        $this->assertSame(0, Dokumen::count());
        $this->assertSame(0, Pengajuan::count());
    }

    public function test_formulir_menyertakan_fallback_deteksi_pratinjau_klien(): void
    {
        $layanan = Layanan::where('kode', '05_kunjungan_industri')->firstOrFail();

        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $layanan->slug))
            ->assertOk()
            ->assertSee('data-pratinjau="true"', false)
            ->assertSee('catatTombolSubmit', false)
            ->assertSee('adalahAksiRingan', false)
            ->assertSee('adalahPratinjau', false)
            ->assertSee('bukaPratinjau', false)
            ->assertSee('Pratinjau Surat');
    }

    public function test_get_pratinjau_tidak_mengembalikan_html_404(): void
    {
        $layanan = Layanan::where('kode', '05_kunjungan_industri')->firstOrFail();

        $response = $this->actingAs($this->mahasiswa)
            ->get('/dasbor/mahasiswa/ajukan/'.$layanan->slug.'/pratinjau');

        $response->assertStatus(405);
        $this->assertStringContainsString('text/plain', (string) $response->headers->get('Content-Type'));
        $this->assertStringNotContainsString('<html', strtolower($response->getContent()));
        $this->assertStringContainsString('hanya tersedia lewat tombol', $response->getContent());
    }

    public function test_pratinjau_kunjungan_industri_dibuka_lewat_get_yang_bisa_dimuat_ulang(): void
    {
        $layanan = Layanan::where('kode', '05_kunjungan_industri')->firstOrFail();
        $payload = [
            'atas_nama' => 'Perorangan',
            'tempat_kunjungan' => 'PT Sumbawa Industri',
            'alamat_perusahaan' => self::ALAMAT,
            'tujuan_kunjungan' => 'Studi proses produksi',
            'tanggal_kunjungan' => '2026-12-10',
            'jenis_pratinjau' => 'utama',
        ];

        $pengalihan = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.pratinjau', $layanan->slug), $payload);

        $pengalihan->assertStatus(303);
        $lokasi = (string) $pengalihan->headers->get('Location');
        $this->assertStringContainsString('/pratinjau/', $lokasi);
        $this->assertStringNotContainsString('no-store', (string) $pengalihan->headers->get('Cache-Control'));

        $pertama = $this->actingAs($this->mahasiswa)->get($lokasi);
        $kedua = $this->actingAs($this->mahasiswa)->get($lokasi);

        foreach ([$pertama, $kedua] as $response) {
            $response->assertOk();
            $response->assertHeader('content-type', 'application/pdf');
            $this->assertStringNotContainsString('no-store', (string) $response->headers->get('Cache-Control'));
            $this->assertStringStartsWith('%PDF-', $response->getContent());
            $teks = $this->teksPdf($response->getContent());
            $this->assertStringContainsString('PT Sumbawa Industri', $teks);
            $this->assertStringContainsString(self::ALAMAT, $teks);
        }

        $lain = User::factory()->mahasiswa()->create(['nama' => 'Budi Lain']);
        ProfilMahasiswa::factory()->create([
            'user_id' => $lain->id,
            'prodi_id' => Prodi::where('kode', 'IF')->firstOrFail()->id,
            'nim' => '2201010099',
            'angkatan' => '2022',
        ]);

        $asing = $this->actingAs($lain)->get($lokasi);
        $asing->assertNotFound();
        $this->assertStringContainsString('text/plain', (string) $asing->headers->get('Content-Type'));
        $this->assertStringNotContainsString('%PDF-', $asing->getContent());
        $this->assertStringNotContainsString('<html', strtolower($asing->getContent()));
    }

    public function test_pratinjau_dan_output_cuti_akademik_muat_satu_halaman(): void
    {
        $layanan = Layanan::where('kode', '10')->firstOrFail();
        $layanan->update(['is_active' => true]);

        $isian = [
            'sks_lulus' => 90,
            'ipk' => '3.75',
            'durasi_semester' => '1 Semester',
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'alasan_cuti' => 'Mengikuti program pelatihan mandiri dan sertifikasi industri di luar kampus.',
        ];

        $pengalihan = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.pratinjau', $layanan->slug), $isian + ['jenis_pratinjau' => 'utama']);
        $pengalihan->assertStatus(303);

        $respPratinjauPemohon = $this->actingAs($this->mahasiswa)->get((string) $pengalihan->headers->get('Location'));
        $respPratinjauPemohon->assertOk();
        $pdfPratinjauPemohon = $respPratinjauPemohon->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfPratinjauPemohon);
        preg_match_all('/\/Type\s*\/Page(?!s)/', $pdfPratinjauPemohon, $halamanPemohon);
        $this->assertCount(1, $halamanPemohon[0]);
        $teksPemohon = $this->teksPdf($pdfPratinjauPemohon);
        $this->assertStringContainsString('DRAF', $teksPemohon);
        $this->assertStringContainsString('BELUM', $teksPemohon);
        $this->assertStringContainsString('DITANDATANGANI', $teksPemohon);
        $this->assertStringNotContainsString('Ditandatangani secara elektronik', $teksPemohon);

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Siti Aminah',
                    'nim' => '2201010001',
                    'prodi' => 'Teknik Informatika',
                    'semester' => 'V (Lima)',
                    'tahun_akademik' => 'Ganjil 2026/2027',
                    'kontak_cetak' => '081234567890',
                    'alamat' => 'Jl. Raya Olat Maras, Batu Alang, Kec. Moyo Hulu, Kab. Sumbawa, NTB',
                ],
                'data_form' => $isian,
            ],
        ]);

        $pdfAdmin = app(PenerbitanService::class)->pratinjau($pengajuan, $this->admin)->output();
        $this->assertStringStartsWith('%PDF-', $pdfAdmin);
        preg_match_all('/\/Type\s*\/Page(?!s)/', $pdfAdmin, $halamanAdmin);
        $this->assertCount(1, $halamanAdmin[0]);
        $teksAdmin = $this->teksPdf($pdfAdmin);
        $this->assertStringContainsString('Dekan FRS', $teksAdmin);
        $this->assertStringContainsString('Orang Tua / Wali Mahasiswa', $teksAdmin);
        $this->assertStringContainsString('Tembusan', $teksAdmin);

        $dokumen = app(PenerbitanService::class)->terbitkan($pengajuan, $this->admin);
        $pdfResmi = Storage::disk('local')->get($dokumen->path_berkas);
        $this->assertIsString($pdfResmi);
        $this->assertStringStartsWith('%PDF-', $pdfResmi);
        preg_match_all('/\/Type\s*\/Page(?!s)/', $pdfResmi, $halamanResmi);
        $this->assertCount(1, $halamanResmi[0]);
        $teksResmi = $this->teksPdf($pdfResmi);
        $this->assertStringContainsString('Siti Aminah', $teksResmi);
        $this->assertStringContainsString('Mengikuti program pelatihan mandiri', $teksResmi);
        $this->assertStringContainsString('Tembusan', $teksResmi);
    }

    private function assertPratinjauDapatDimuatUlang(User $pemohon, string $rute, Layanan $layanan, array $payload, string $label): void
    {
        $pengalihan = $this->actingAs($pemohon)->post(route($rute, $layanan->slug), $payload);

        $this->assertSame(
            303,
            $pengalihan->status(),
            "Pratinjau {$label} untuk {$layanan->kode} tidak dialihkan ke GET: HTTP {$pengalihan->status()} {$pengalihan->getContent()}"
        );

        $lokasi = (string) $pengalihan->headers->get('Location');
        $this->assertStringContainsString('/pratinjau/', $lokasi, $layanan->kode);

        foreach ([$this->actingAs($pemohon)->get($lokasi), $this->actingAs($pemohon)->get($lokasi)] as $response) {
            $this->assertSame(
                200,
                $response->status(),
                "Muat ulang pratinjau {$label} gagal untuk {$layanan->kode}: HTTP {$response->status()} {$response->getContent()}"
            );
            $response->assertHeader('content-type', 'application/pdf');
            $this->assertStringNotContainsString(
                'no-store',
                (string) $response->headers->get('Cache-Control'),
                $layanan->kode
            );
            $this->assertStringStartsWith(
                '%PDF-',
                $response->getContent(),
                "PDF tidak valid untuk {$layanan->kode} ({$label})"
            );
        }
    }

    private function teksPdf(string $berkas): string
    {
        $teks = '';
        if (! preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $berkas, $aliran)) {
            return $berkas;
        }

        foreach ($aliran[1] as $isi) {
            $terbaca = @gzuncompress($isi);
            $teks .= $terbaca === false ? $isi : $terbaca;
        }

        return $teks;
    }

    private function blokPenerima(string $html): string
    {
        $awal = strpos($html, '<!-- Tujuan Surat -->');
        $this->assertNotFalse($awal);
        $akhir = strpos($html, '</div>', $awal);
        $this->assertNotFalse($akhir);

        return substr($html, $awal, $akhir - $awal);
    }
}
