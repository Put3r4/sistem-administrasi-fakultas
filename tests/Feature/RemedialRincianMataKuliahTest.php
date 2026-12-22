<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Peran;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use App\Services\PengajuanService;
use Database\Seeders\LayananKatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RemedialRincianMataKuliahTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected Layanan $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LayananKatalogSeeder::class);

        $peranMhs = Peran::firstOrCreate(
            ['kode' => PeranKode::Mahasiswa->value],
            ['nama' => 'Mahasiswa']
        );

        $this->mahasiswa = User::factory()->create(['status_akun' => 'aktif']);
        $this->mahasiswa->perans()->attach($peranMhs);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2301010077',
            'angkatan' => '2023',
            'no_wa' => '081234567877',
        ]);

        $this->layanan = Layanan::query()->where('kode', '17_18')->firstOrFail();
    }

    protected function buatDrafDenganBerkasWajib(): Pengajuan
    {
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan->id,
            'status' => StatusPengajuan::Draf,
            'snapshot_data' => ['data_form' => []],
        ]);

        $syaratFormulir = $this->layanan->persyaratan()->where('kode_slot', 'remedial_formulir')->firstOrFail();
        $syaratBayar = $this->layanan->persyaratan()->where('kode_slot', 'remedial_bukti_bayar')->firstOrFail();

        Berkas::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratFormulir->id,
            'jenis' => JenisBerkas::Persyaratan->value,
            'path_privat' => 'berkas/formulir.pdf',
            'nama_asli' => 'formulir.pdf',
            'mime' => 'application/pdf',
            'ukuran' => 1024,
            'hash_sha256' => hash('sha256', 'formulir'),
            'diunggah_oleh' => $this->mahasiswa->id,
            'aktif' => true,
        ]);

        Berkas::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratBayar->id,
            'jenis' => JenisBerkas::Persyaratan->value,
            'path_privat' => 'berkas/struk.png',
            'nama_asli' => 'struk.png',
            'mime' => 'image/png',
            'ukuran' => 2048,
            'hash_sha256' => hash('sha256', 'struk'),
            'diunggah_oleh' => $this->mahasiswa->id,
            'aktif' => true,
        ]);

        return $pengajuan;
    }

    public function test_rincian_mk_berulang_tersimpan_pada_snapshot(): void
    {
        $pengajuan = $this->buatDrafDenganBerkasWajib();

        $hasil = app(PengajuanService::class)->ajukan($pengajuan, [
            'semester_aktif' => '5',
            'total_sks' => 4,
            'rincian_mk' => [
                ['nama' => 'Kalkulus', 'kode' => 'MTK101', 'sks' => 2],
                ['nama' => 'Algoritma', 'kode' => 'INF102', 'sks' => 2],
            ],
        ]);

        $dataForm = $hasil->snapshot_data['data_form'] ?? [];
        $this->assertIsArray($dataForm['rincian_mk'] ?? null);
        $this->assertCount(2, $dataForm['rincian_mk']);
        $this->assertSame(4, $dataForm['total_sks']);
        $this->assertSame(300000, $dataForm['nominal_bayar']);
        $this->assertStringContainsString('Kalkulus', (string) ($dataForm['mata_kuliah'] ?? ''));
        $this->assertStringContainsString('Algoritma', (string) ($dataForm['mata_kuliah'] ?? ''));
    }

    public function test_halaman_formulir_remedial_menampilkan_total_sks_otomatis_dan_batas_sks_1_sampai_3(): void
    {
        $respons = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', ['layanan' => $this->layanan->slug]));

        $respons->assertOk();
        $respons->assertSee('Total SKS yang Diajukan');
        $respons->assertSee('(Otomatis dari Rincian MK)');
        $respons->assertSee('aria-readonly="true"', false);
        $respons->assertSee('min="1"', false);
        $respons->assertSee('max="3"', false);
        $respons->assertSee('step="1"', false);
        $respons->assertSee('ubahSksRincianMk', false);
        $respons->assertSee('sinkronTotalSksRemedial', false);
    }

    public function test_total_sks_disinkronkan_otomatis_meski_nilai_total_sks_dikirim_tidak_sesuai_atau_kosong(): void
    {
        $pengajuan = $this->buatDrafDenganBerkasWajib();

        $respons = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.kirim', [
                'layanan' => $this->layanan->slug,
                'pengajuan' => $pengajuan->id,
            ]),
            [
                'semester_aktif' => '5',
                'total_sks' => 99,
                'rincian_mk' => [
                    ['nama' => 'Kalkulus Dasar', 'kode' => 'MTK101', 'sks' => '1'],
                    ['nama' => 'Struktur Data', 'kode' => 'INF201', 'sks' => '2'],
                    ['nama' => 'Basis Data', 'kode' => 'INF202', 'sks' => '3'],
                ],
            ]
        );

        $respons->assertRedirect(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id));
        $respons->assertSessionHasNoErrors();

        $segar = $pengajuan->fresh();
        $this->assertSame(StatusPengajuan::Diajukan, $segar->status);
        $this->assertSame(6, $segar->snapshot_data['data_form']['total_sks']);
        $this->assertSame(450000, $segar->snapshot_data['data_form']['nominal_bayar']);
        $this->assertSame([
            ['nama' => 'Kalkulus Dasar', 'kode' => 'MTK101', 'sks' => 1],
            ['nama' => 'Struktur Data', 'kode' => 'INF201', 'sks' => 2],
            ['nama' => 'Basis Data', 'kode' => 'INF202', 'sks' => 3],
        ], $segar->snapshot_data['data_form']['rincian_mk']);
    }

    public function test_simpan_draf_remedial_menyinkronkan_total_sks_otomatis_dan_menampilkan_saat_dibuka_kembali(): void
    {
        $respons = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.draf', ['layanan' => $this->layanan->slug]),
            [
                'semester_aktif' => '4',
                'total_sks' => 1,
                'rincian_mk' => [
                    ['nama' => 'Matematika Diskrit', 'kode' => 'INF104', 'sks' => '2'],
                    ['nama' => 'Sistem Operasi', 'kode' => 'INF205', 'sks' => '3'],
                ],
            ]
        );

        $draf = Pengajuan::query()
            ->where('user_id', $this->mahasiswa->id)
            ->where('layanan_id', $this->layanan->id)
            ->firstOrFail();

        $respons->assertRedirect(route('dasbor.mahasiswa.ajukan.edit', [
            'layanan' => $this->layanan->slug,
            'pengajuan' => $draf->id,
        ]));
        $this->assertSame(5, $draf->snapshot_data['data_form']['total_sks']);

        $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.draf', [
                'layanan' => $this->layanan->slug,
                'pengajuan' => $draf->id,
            ]),
            [
                'semester_aktif' => '4',
                'total_sks' => 5,
                'rincian_mk' => [
                    ['nama' => 'Matematika Diskrit', 'kode' => 'INF104', 'sks' => '2'],
                ],
            ]
        );

        $this->assertSame(2, $draf->fresh()->snapshot_data['data_form']['total_sks']);

        $halamanEdit = $this->actingAs($this->mahasiswa)->get(
            route('dasbor.mahasiswa.ajukan.edit', [
                'layanan' => $this->layanan->slug,
                'pengajuan' => $draf->id,
            ])
        );
        $halamanEdit->assertOk();

        $kontenHtml = html_entity_decode((string) $halamanEdit->getContent(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $this->assertMatchesRegularExpression('/formPengajuan\(JSON\.parse\(\'([^\']+)\'\)\)/', $kontenHtml);
        preg_match('/formPengajuan\(JSON\.parse\(\'([^\']+)\'\)\)/', $kontenHtml, $cocok);
        $jsonKonfigurasi = json_decode('"'.$cocok[1].'"', false, 512, JSON_THROW_ON_ERROR);
        $konfigurasi = json_decode($jsonKonfigurasi, true, 512, JSON_THROW_ON_ERROR);

        $this->assertTrue($konfigurasi['isLayananRemedial'] ?? false);
        $this->assertSame('2', $konfigurasi['nilai']['total_sks'] ?? null);
        $this->assertSame([
            ['nama' => 'Matematika Diskrit', 'kode' => 'INF104', 'sks' => '2'],
        ], $konfigurasi['rincianMkList'] ?? null);
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function nilaiSksPerMataKuliahTidakSah(): array
    {
        return [
            'nol' => [0],
            'nol string' => ['0'],
            'negatif' => [-1],
            'lebih dari tiga (4)' => [4],
            'lebih dari tiga (6)' => ['6'],
            'desimal float' => [1.5],
            'desimal string' => ['2.5'],
            'desimal nol string' => ['2.0'],
            'kosong' => [''],
            'huruf' => ['abc'],
        ];
    }

    #[DataProvider('nilaiSksPerMataKuliahTidakSah')]
    public function test_sks_per_mata_kuliah_wajib_bilangan_bulat_lebih_dari_nol_dan_maksimal_tiga(mixed $sksTidakSah): void
    {
        $pengajuan = $this->buatDrafDenganBerkasWajib();

        try {
            app(PengajuanService::class)->ajukan($pengajuan, [
                'semester_aktif' => '5',
                'total_sks' => 2,
                'rincian_mk' => [
                    ['nama' => 'Kalkulus', 'kode' => 'MTK101', 'sks' => $sksTidakSah],
                ],
            ]);
            $this->fail('Pengajuan harus ditolak bila SKS mata kuliah tidak berupa bilangan bulat 1 sampai 3.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('mata_kuliah', $exception->errors());
            $this->assertSame(
                'SKS pada mata kuliah Kalkulus (baris 1) hanya bisa diambil di rentang 1-3.',
                $exception->errors()['mata_kuliah'][0]
            );
            $this->assertSame(StatusPengajuan::Draf, $pengajuan->fresh()->status);
        }
    }

    public function test_total_sks_otomatis_menolak_akumulasi_melebihi_9_sks_meski_total_sks_dikirim_kecil(): void
    {
        $pengajuan = $this->buatDrafDenganBerkasWajib();

        $respons = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.kirim', [
                'layanan' => $this->layanan->slug,
                'pengajuan' => $pengajuan->id,
            ]),
            [
                'semester_aktif' => '6',
                'total_sks' => 6,
                'rincian_mk' => [
                    ['nama' => 'Algoritma', 'kode' => 'INF101', 'sks' => '3'],
                    ['nama' => 'Basis Data', 'kode' => 'INF102', 'sks' => '3'],
                    ['nama' => 'Jaringan Komputer', 'kode' => 'INF103', 'sks' => '3'],
                    ['nama' => 'Etika Profesi', 'kode' => 'INF104', 'sks' => '1'],
                ],
            ]
        );

        $respons->assertSessionHasErrors([
            'total_sks' => 'Total SKS remedial tidak boleh melebihi batas kumulatif 9 SKS.',
        ]);
        $this->assertSame(StatusPengajuan::Draf, $pengajuan->fresh()->status);
    }

    public function test_baris_rincian_mk_tanpa_nama_atau_semua_kosong_ditolak_meski_total_sks_diisi(): void
    {
        $pengajuan = $this->buatDrafDenganBerkasWajib();

        try {
            app(PengajuanService::class)->ajukan($pengajuan, [
                'semester_aktif' => '5',
                'total_sks' => 3,
                'rincian_mk' => [
                    ['nama' => '', 'kode' => 'MTK101', 'sks' => 2],
                ],
            ]);
            $this->fail('Baris tanpa nama mata kuliah harus ditolak.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Nama mata kuliah pada baris 1 wajib diisi.',
                $exception->errors()['mata_kuliah'][0] ?? null
            );
        }

        try {
            app(PengajuanService::class)->ajukan($pengajuan, [
                'semester_aktif' => '5',
                'total_sks' => 3,
                'rincian_mk' => [
                    ['nama' => '', 'kode' => '', 'sks' => ''],
                ],
            ]);
            $this->fail('Rincian mata kuliah kosong harus ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('mata_kuliah', $exception->errors());
            $this->assertArrayHasKey('total_sks', $exception->errors());
        }
    }
}
