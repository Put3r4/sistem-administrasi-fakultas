<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\PersyaratanLayanan;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\ContohDokumenRegistry;
use App\Services\PenerbitanService;
use App\Services\TemplatePersyaratanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ValidasiFormCutiAkademikTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $admin;

    protected Layanan $layanan10;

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

        $this->mahasiswa = User::factory()->mahasiswa()->create(['name' => 'Ahmad Dahlan Saputra']);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $prodi->id,
            'nim' => '2201010001',
            'angkatan' => '2022',
            'no_wa' => '081234567890',
        ]);

        $this->admin = User::factory()->adminFakultas()->create();
        $dekan = User::factory()->dekan()->create(['name' => 'Muhamad Hidayat, Ph.D']);
        ProfilPejabat::create([
            'user_id' => $dekan->id,
            'nip_nidn' => '0803097102',
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
        ]);

        $this->layanan10 = Layanan::where('kode', '10')->firstOrFail();
        $this->layanan10->update(['is_active' => true]);

        PeriodeAkademik::firstOrCreate([
            'nama' => 'Semester Ganjil 2026/2027',
        ], [
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'Ganjil',
            'tanggal_mulai' => now()->subMonth(),
            'tanggal_selesai' => now()->addMonths(5),
            'is_active' => true,
        ]);
    }

    public function test_tampilan_formulir_cuti_akademik_sesuai_aturan_dan_kuota(): void
    {
        $response = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan10->slug));

        $response->assertOk();
        $response->assertSee('Jumlah SKS yang Sudah Ditempuh');
        $response->assertDontSee('Jumlah SKS Lulus');
        $response->assertSee('IPK Terakhir');
        $response->assertSee('inputmode="decimal"', false);
        $response->assertSee('min="0"', false);
        $response->assertSee('value="1 Semester"', false);
        $response->assertDontSee('2 Semester</option>', false);
        $response->assertSee('Kuota Cuti Akademik: terpakai 0 dari 2 semester');
        $response->assertDontSee('Rincian pemakaian:');
        $response->assertDontSee('Sisa kuota tersedia:');

        // Simulasikan kuota 2 semester sudah habis
        foreach (['FRS-2026-CUTI-A', 'FRS-2026-CUTI-B'] as $tiket) {
            Pengajuan::create([
                'user_id' => $this->mahasiswa->id,
                'layanan_id' => $this->layanan10->id,
                'nomor_tiket' => $tiket,
                'status' => StatusPengajuan::Diterbitkan,
                'snapshot_data' => [
                    'data_form' => ['durasi_semester' => '1 Semester'],
                ],
            ]);
        }

        $responseHabis = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan10->slug));

        $responseHabis->assertOk();
        $responseHabis->assertSee('Kuota Cuti Akademik: terpakai 2 dari 2 semester');
        $responseHabis->assertSee('Batas maksimal akumulasi cuti akademik (2 semester) telah tercapai');
    }

    public function test_validasi_ipk_hanya_angka_desimal_titik_nol_sampai_empat(): void
    {
        foreach (['3,75', 'abc', '-1.00', '4.01', '3.123'] as $ipkTidakValid) {
            $pengajuan = $this->buatDrafDenganBerkas();

            $resp = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
                'layanan' => $this->layanan10->slug,
                'pengajuan' => $pengajuan->id,
            ]), $this->isianValid(['ipk' => $ipkTidakValid]));

            $resp->assertSessionHasErrors(['ipk']);
        }

        foreach (['3.75', '4', '4.00', '0', '0.00'] as $indeks => $ipkSah) {
            $mahasiswa = User::factory()->mahasiswa()->create(['name' => 'Mhs IPK '.$indeks]);
            ProfilMahasiswa::factory()->create([
                'user_id' => $mahasiswa->id,
                'prodi_id' => Prodi::where('kode', 'IF')->firstOrFail()->id,
                'nim' => '22010101'.str_pad((string) $indeks, 2, '0', STR_PAD_LEFT),
                'angkatan' => '2022',
            ]);
            $pengajuan = $this->buatDrafDenganBerkas($mahasiswa);

            $resp = $this->actingAs($mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
                'layanan' => $this->layanan10->slug,
                'pengajuan' => $pengajuan->id,
            ]), $this->isianValid(['ipk' => $ipkSah]));

            $resp->assertSessionHasNoErrors();
        }
    }

    public function test_validasi_sks_ditempuh_batas_bawah_nol_dan_durasi_terkunci_satu_semester(): void
    {
        $pengajuanNegatif = $this->buatDrafDenganBerkas();
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan10->slug,
            'pengajuan' => $pengajuanNegatif->id,
        ]), $this->isianValid(['sks_lulus' => -1]))->assertSessionHasErrors(['sks_lulus']);

        $pengajuanDesimal = $this->buatDrafDenganBerkas();
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan10->slug,
            'pengajuan' => $pengajuanDesimal->id,
        ]), $this->isianValid(['sks_lulus' => '10.5']))->assertSessionHasErrors(['sks_lulus']);

        $pengajuanLebih = $this->buatDrafDenganBerkas();
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan10->slug,
            'pengajuan' => $pengajuanLebih->id,
        ]), $this->isianValid(['sks_lulus' => 161]))->assertSessionHasErrors(['sks_lulus']);

        $pengajuanDuaSemester = $this->buatDrafDenganBerkas();
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan10->slug,
            'pengajuan' => $pengajuanDuaSemester->id,
        ]), $this->isianValid(['durasi_semester' => '2 Semester']))->assertSessionHasErrors(['durasi_semester']);

        $pengajuanNol = $this->buatDrafDenganBerkas();
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan10->slug,
            'pengajuan' => $pengajuanNol->id,
        ]), $this->isianValid(['sks_lulus' => 0]))->assertSessionHasNoErrors();
        $this->assertSame(0, (int) $pengajuanNol->fresh()->snapshot_data['data_form']['sks_lulus']);
        $this->assertSame('1 Semester', $pengajuanNol->fresh()->snapshot_data['data_form']['durasi_semester']);
    }

    public function test_validasi_tahun_akademik_cuti_input_angka_dan_normalisasi(): void
    {
        foreach (['Ganjil 2026', '2026/2028', '-2026', '202a'] as $tahunTidakValid) {
            $pengajuan = $this->buatDrafDenganBerkas();
            $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
                'layanan' => $this->layanan10->slug,
                'pengajuan' => $pengajuan->id,
            ]), $this->isianValid(['tahun_akademik_mulai' => $tahunTidakValid]))->assertSessionHasErrors(['tahun_akademik_mulai']);
        }

        $pengajuanEmpatDigit = $this->buatDrafDenganBerkas();
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan10->slug,
            'pengajuan' => $pengajuanEmpatDigit->id,
        ]), $this->isianValid(['tahun_akademik_mulai' => '2026']))->assertSessionHasNoErrors();

        $this->assertSame('2026/2027', $pengajuanEmpatDigit->fresh()->snapshot_data['data_form']['tahun_akademik_mulai']);
    }

    public function test_template_formulir_cuti_ttd_kosong_tanpa_qr_dekan(): void
    {
        $syarat = PersyaratanLayanan::where('kode_slot', 'cuti_formulir_ttd')->firstOrFail();
        $templateService = app(TemplatePersyaratanService::class);

        $pathDocx = $templateService->pathUntuk($syarat, $this->mahasiswa);
        $pathPdf = $templateService->pathPratinjauUntuk($syarat, $this->mahasiswa);

        $this->assertNotNull($pathDocx);
        $this->assertNotNull($pathPdf);
        $this->assertStringEndsWith(
            DIRECTORY_SEPARATOR.'formulir-unduh'.DIRECTORY_SEPARATOR.'cuti-akademik'.DIRECTORY_SEPARATOR.'formulir-cuti-akademik.docx',
            $pathDocx
        );
        $this->assertStringEndsWith(
            DIRECTORY_SEPARATOR.'formulir-unduh'.DIRECTORY_SEPARATOR.'cuti-akademik'.DIRECTORY_SEPARATOR.'formulir-cuti-akademik.pdf',
            $pathPdf
        );

        $respUnduh = $this->actingAs($this->mahasiswa)->get(route('layanan.template-unduh', $syarat));
        $respUnduh->assertOk();

        $respLihat = $this->actingAs($this->mahasiswa)->get(route('layanan.template-lihat', $syarat));
        $respLihat->assertOk();
        $this->assertSame('application/pdf', $respLihat->headers->get('Content-Type'));
        $isiPdf = $respLihat->getContent();
        $this->assertIsString($isiPdf);
        $this->assertStringStartsWith('%PDF-', $isiPdf);
        $this->assertStringNotContainsString('Ditandatangani secara elektronik', $isiPdf);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($pathDocx) === true);
        $xml = (string) $zip->getFromName('word/document.xml');
        $media = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama = (string) $zip->getNameIndex($i);
            if (str_starts_with($nama, 'word/media/')) {
                $media[] = $nama;
            }
        }
        $zip->close();

        $teksDocx = html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $this->assertStringContainsString('Jumlah SKS yang Sudah Ditempuh / IPK', $teksDocx);
        $this->assertStringNotContainsString('Ditandatangani secara elektronik', $teksDocx);
        $this->assertStringNotContainsString('Waktu penandatanganan', $teksDocx);
        $this->assertStringNotContainsString('Ahmad Dahlan', $teksDocx);
        $this->assertStringNotContainsString('Nomor:', $teksDocx);
        $this->assertStringContainsString('Pengesahan Dekan FRS diberikan setelah permohonan diverifikasi dan diterbitkan secara sah.', $teksDocx);
        $this->assertCount(1, $media, 'Formulir kosong hanya boleh memuat gambar kop surat tanpa QR TTD Dekan.');

        $contohTerbit = app(ContohDokumenRegistry::class)->pathUntuk($this->layanan10);
        $this->assertNotNull($contohTerbit);
        $this->assertNotSame($pathPdf, $contohTerbit);

        $htmlKosong = view('pdf.layanan-10-cuti-akademik', [
            'is_formulir_kosong' => true,
            'is_formulir_ttd' => true,
            'qr_base64' => '',
            'nomor_surat' => null,
        ])->render();
        $this->assertStringNotContainsString('QR Verifikasi Digital', $htmlKosong);
        $this->assertStringNotContainsString('Ditandatangani secara elektronik', $htmlKosong);
        $this->assertStringNotContainsString('class="nomor-dokumen"', $htmlKosong);
        $this->assertDoesNotMatchRegularExpression('/Nomor:\s/', $htmlKosong);

        $htmlTtdDinamis = view('pdf.layanan-10-cuti-akademik', [
            'is_formulir_ttd' => true,
            'qr_base64' => '',
            'nomor_surat' => '0123/UTS/FRS/FCA/XI/2026',
            'nama_mahasiswa' => $this->mahasiswa->name,
            'nim' => '2201010001',
            'prodi' => 'Teknik Informatika',
            'pemohon' => ['nama' => $this->mahasiswa->name, 'nim' => '2201010001', 'prodi' => 'Teknik Informatika'],
            'data_form' => $this->isianValid(),
        ])->render();
        $this->assertStringNotContainsString('class="nomor-dokumen"', $htmlTtdDinamis);
        $this->assertStringNotContainsString('0123/UTS/FRS/FCA/XI/2026', $htmlTtdDinamis);
    }

    public function test_template_surat_keterangan_belum_pernah_cuti_tersedia_untuk_lihat_dan_unduh(): void
    {
        $syarat = PersyaratanLayanan::query()
            ->where('layanan_id', $this->layanan10->id)
            ->where('kode_slot', 'cuti_ket_fakultas')
            ->firstOrFail();

        $this->assertFalse($syarat->wajib);

        $templateService = app(TemplatePersyaratanService::class);
        $pathDocx = $templateService->pathUntuk($syarat, $this->mahasiswa);
        $pathPdf = $templateService->pathPratinjauUntuk($syarat, $this->mahasiswa);

        $this->assertNotNull($pathDocx);
        $this->assertNotNull($pathPdf);
        $this->assertStringEndsWith(
            DIRECTORY_SEPARATOR.'formulir-unduh'.DIRECTORY_SEPARATOR.'cuti-akademik'.DIRECTORY_SEPARATOR.'surat-keterangan-belum-pernah-cuti.docx',
            $pathDocx
        );
        $this->assertStringEndsWith(
            DIRECTORY_SEPARATOR.'formulir-unduh'.DIRECTORY_SEPARATOR.'cuti-akademik'.DIRECTORY_SEPARATOR.'surat-keterangan-belum-pernah-cuti.pdf',
            $pathPdf
        );

        $respForm = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan10->slug));
        $respForm->assertOk();
        $respForm->assertSee(route('layanan.template-lihat', $syarat), false);
        $respForm->assertSee(route('layanan.template-unduh', $syarat), false);

        $respUnduh = $this->actingAs($this->mahasiswa)
            ->get(route('layanan.template-unduh', $syarat));
        $respUnduh->assertOk();
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            $respUnduh->headers->get('Content-Type')
        );
        $this->assertStringContainsString('attachment;', (string) $respUnduh->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Template_cuti_ket_fakultas.docx', (string) $respUnduh->headers->get('Content-Disposition'));

        $respLihat = $this->actingAs($this->mahasiswa)
            ->get(route('layanan.template-lihat', $syarat));
        $respLihat->assertOk();
        $this->assertSame('application/pdf', $respLihat->headers->get('Content-Type'));
        $this->assertStringStartsWith('inline;', (string) $respLihat->headers->get('Content-Disposition'));
        $this->assertStringNotContainsString('no-store', (string) $respLihat->headers->get('Cache-Control'));

        $isiPdf = file_get_contents($respLihat->baseResponse->getFile()->getPathname());
        $this->assertIsString($isiPdf);
        $this->assertStringStartsWith('%PDF-', $isiPdf);
        preg_match_all('/\/Type\s*\/Page(?!s)/', $isiPdf, $halaman);
        $this->assertCount(1, $halaman[0]);

        $this->actingAs($this->mahasiswa)
            ->post(route('layanan.template-lihat.dinamis', $syarat))
            ->assertNotFound();

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($pathDocx) === true);
        $xml = (string) $zip->getFromName('word/document.xml');
        $media = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama = (string) $zip->getNameIndex($i);
            if (str_starts_with($nama, 'word/media/')) {
                $media[] = $nama;
            }
        }
        $zip->close();

        $teksDocx = html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $this->assertStringContainsString('SURAT KETERANGAN', $teksDocx);
        $this->assertStringContainsString('BELUM/SUDAH PERNAH CUTI AKADEMIK', $teksDocx);
        $this->assertStringContainsString('belum pernah Cuti Akademik', $teksDocx);
        $this->assertStringContainsString('Muhamad Hidayat, Ph.D', $teksDocx);
        $this->assertStringContainsString('0803097102', $teksDocx);
        $this->assertStringNotContainsString('Mietra Anggara', $teksDocx);
        $this->assertStringNotContainsString('Ditandatangani secara elektronik', $teksDocx);
        $this->assertCount(1, $media, 'Template surat keterangan hanya memuat kop surat tanpa QR TTD.');

        auth()->logout();
        $this->get(route('layanan.template-lihat', $syarat))->assertRedirect(route('login'));
        $this->get(route('layanan.template-unduh', $syarat))->assertRedirect(route('login'));
    }

    public function test_pdf_dan_pratinjau_cuti_akademik_sinkron_dengan_label_sks_ditempuh(): void
    {
        $pengajuan = $this->buatDrafDenganBerkas();
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan10->slug,
            'pengajuan' => $pengajuan->id,
        ]), $this->isianValid([
            'sks_lulus' => 90,
            'ipk' => '3.75',
            'tahun_akademik_mulai' => '2026',
        ]))->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $pengajuan->update(['status' => StatusPengajuan::Disetujui]);
        $dokumen = app(PenerbitanService::class)->terbitkan($pengajuan, $this->admin);
        $pdfResmi = Storage::disk('local')->get($dokumen->path_berkas);
        $this->assertIsString($pdfResmi);
        preg_match_all('/\/Type\s*\/Page(?!s)/', $pdfResmi, $halaman);
        $this->assertCount(1, $halaman[0]);

        $html = view('pdf.layanan-10-cuti-akademik', [
            'nomor_surat' => $dokumen->nomor_surat,
            'nama_mahasiswa' => $this->mahasiswa->name,
            'nim' => '2201010001',
            'prodi' => 'Teknik Informatika',
            'semester' => 'V (Lima)',
            'tahun_akademik' => 'Ganjil 2026/2027',
            'kontak_cetak' => '081234567890',
            'pemohon' => $pengajuan->snapshot_data['pemohon'],
            'data_form' => $pengajuan->snapshot_data['data_form'],
            'qr_base64' => '',
            'isPratinjau' => false,
        ])->render();

        $this->assertStringContainsString('Jumlah SKS yang Sudah Ditempuh / IPK', $html);
        $this->assertStringNotContainsString('Jumlah SKS Lulus / IPK', $html);
        $this->assertStringContainsString('90 SKS / IPK: 3.75', $html);
        $this->assertStringContainsString('2026/2027', $html);
        $this->assertStringContainsString('Nomor: '.$dokumen->nomor_surat, $html);
        $this->assertNotEmpty($dokumen->nomor_surat);
        $this->assertNotEmpty($pengajuan->fresh()->nomor_tiket);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function isianValid(array $override = []): array
    {
        return array_merge([
            'sks_lulus' => 84,
            'ipk' => '3.75',
            'durasi_semester' => '1 Semester',
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026',
            'alasan_cuti' => 'Mengikuti program pelatihan mandiri dan sertifikasi industri.',
        ], $override);
    }

    private function buatDrafDenganBerkas(?User $pemohon = null): Pengajuan
    {
        $pemohon ??= $this->mahasiswa;

        $pengajuan = Pengajuan::create([
            'user_id' => $pemohon->id,
            'layanan_id' => $this->layanan10->id,
            'status' => StatusPengajuan::Draf,
        ]);

        foreach ($this->layanan10->persyaratan()->where('wajib', true)->get() as $syarat) {
            $this->actingAs($pemohon)->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $pengajuan->id,
            ]), ['berkas' => UploadedFile::fake()->create("{$syarat->kode_slot}.pdf", 100, 'application/pdf')]);
        }

        return $pengajuan;
    }
}
