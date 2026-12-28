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

class ValidasiFormPindahUniversitasTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $admin;

    protected Layanan $layanan12;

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

        $this->layanan12 = Layanan::where('kode', '12')->firstOrFail();
        $this->layanan12->update(['is_active' => true]);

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

    public function test_tampilan_formulir_pindah_universitas_sesuai_label_sks_dan_input_tahun_empat_digit(): void
    {
        $syaratParaf = PersyaratanLayanan::where('kode_slot', 'pindah_formulir_paraf')->firstOrFail();

        $response = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan12->slug));

        $response->assertOk();
        $response->assertSee('Jumlah SKS yang Sudah Ditempuh');
        $response->assertDontSee('Jumlah SKS Lulus');
        $response->assertSee('Tahun Akademik Pindah');
        $response->assertSee('inputmode="numeric"', false);
        $response->assertSee('maxlength="4"', false);
        $response->assertSee('Masukkan 4 digit angka tahun mulai');
        $response->assertSee('Kirim Persetujuan');
        $response->assertSee('Konfirmasi');
        $response->assertDontSee(route('layanan.template-unduh', $syaratParaf), false);
    }

    public function test_validasi_tahun_akademik_pindah_menolak_non_angka_dan_menormalisasi_empat_digit(): void
    {
        foreach (['Ganjil 2027', '2027/2029', '-2027', '202a'] as $tahunTidakValid) {
            $pengajuan = $this->buatDrafDenganBerkas();

            $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
                'layanan' => $this->layanan12->slug,
                'pengajuan' => $pengajuan->id,
            ]), $this->isianValid(['tahun_akademik_pindah' => $tahunTidakValid]))
                ->assertSessionHasErrors([
                    'tahun_akademik_pindah' => 'Tahun Akademik Pindah harus berupa angka tahun yang valid (contoh 2026/2027).',
                ]);
        }

        $pengajuanEmpatDigit = $this->buatDrafDenganBerkas();
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan12->slug,
            'pengajuan' => $pengajuanEmpatDigit->id,
        ]), $this->isianValid(['tahun_akademik_pindah' => '2027']))->assertSessionHasNoErrors();

        $pengajuanEmpatDigit->refresh();
        $this->assertSame('2027/2028', $pengajuanEmpatDigit->snapshot_data['data_form']['tahun_akademik_pindah']);

        $rincian = collect($pengajuanEmpatDigit->rincianFormUntukTampilan())->keyBy('kunci');
        $this->assertSame('Jumlah SKS yang Sudah Ditempuh', $rincian->get('sks_lulus')['label']);

        $mahasiswaLain = User::factory()->mahasiswa()->create(['name' => 'Siti Aminah']);
        ProfilMahasiswa::factory()->create([
            'user_id' => $mahasiswaLain->id,
            'prodi_id' => Prodi::where('kode', 'IF')->firstOrFail()->id,
            'nim' => '2201010002',
            'angkatan' => '2022',
        ]);
        $pengajuanRentang = $this->buatDrafDenganBerkas($mahasiswaLain);
        $this->actingAs($mahasiswaLain)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan12->slug,
            'pengajuan' => $pengajuanRentang->id,
        ]), $this->isianValid(['tahun_akademik_pindah' => '2027/2028']))->assertSessionHasNoErrors();

        $this->assertSame('2027/2028', $pengajuanRentang->fresh()->snapshot_data['data_form']['tahun_akademik_pindah']);
    }

    public function test_koreksi_isian_admin_menormalisasi_tahun_akademik_pindah(): void
    {
        $pengajuan = $this->buatDrafDenganBerkas();
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan12->slug,
            'pengajuan' => $pengajuan->id,
        ]), $this->isianValid(['tahun_akademik_pindah' => '2027']))->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->post(
            route('dasbor.admin-fakultas.antrean.edit-isian', $pengajuan->id),
            $this->isianValid(['tahun_akademik_pindah' => '2028'])
        )->assertSessionHasNoErrors();

        $this->assertSame('2028/2029', $pengajuan->fresh()->snapshot_data['data_form']['tahun_akademik_pindah']);
    }

    public function test_template_formulir_paraf_empat_pejabat_kosong_tanpa_ttd_dekan(): void
    {
        $syarat = PersyaratanLayanan::where('kode_slot', 'pindah_formulir_paraf')->firstOrFail();
        $templateService = app(TemplatePersyaratanService::class);

        $pathDocx = $templateService->pathUntuk($syarat, $this->mahasiswa);
        $pathPdf = $templateService->pathPratinjauUntuk($syarat, $this->mahasiswa);

        $this->assertNotNull($pathDocx);
        $this->assertNotNull($pathPdf);
        $this->assertStringEndsWith(
            DIRECTORY_SEPARATOR.'formulir-unduh'.DIRECTORY_SEPARATOR.'pindah-universitas'.DIRECTORY_SEPARATOR.'formulir-pindah-universitas.docx',
            $pathDocx
        );
        $this->assertStringEndsWith(
            DIRECTORY_SEPARATOR.'formulir-unduh'.DIRECTORY_SEPARATOR.'pindah-universitas'.DIRECTORY_SEPARATOR.'formulir-pindah-universitas.pdf',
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
        preg_match_all('/\/Type\s*\/Page(?!s)/', $isiPdf, $halamanTemplate);
        $this->assertCount(1, $halamanTemplate[0]);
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
        $this->assertStringNotContainsString('Jumlah SKS Lulus', $teksDocx);
        $this->assertStringNotContainsString('Ditandatangani secara elektronik', $teksDocx);
        $this->assertStringNotContainsString('Waktu penandatanganan', $teksDocx);
        $this->assertStringNotContainsString('Ahmad Dahlan', $teksDocx);
        $this->assertStringContainsString('Pengesahan Dekan FRS diberikan setelah permohonan diverifikasi dan diterbitkan secara sah.', $teksDocx);
        $this->assertCount(1, $media, 'Formulir kosong hanya boleh memuat gambar kop surat tanpa QR TTD Dekan.');

        $contohTerbit = app(ContohDokumenRegistry::class)->pathUntuk($this->layanan12);
        $this->assertNotNull($contohTerbit);
        $this->assertNotSame($pathPdf, $contohTerbit);
        $isiContoh = file_get_contents($contohTerbit);
        $this->assertIsString($isiContoh);
        preg_match_all('/\/Type\s*\/Page(?!s)/', $isiContoh, $halamanContoh);
        $this->assertCount(1, $halamanContoh[0]);
    }

    public function test_pdf_pindah_universitas_muat_satu_halaman_dan_baru_berttd_dekan_setelah_diterbitkan(): void
    {
        $htmlKosong = view('pdf.layanan-12-pindah-universitas', [
            'is_formulir_kosong' => true,
            'qr_base64' => '',
            'nomor_surat' => null,
        ])->render();
        $this->assertStringContainsString('Jumlah SKS yang Sudah Ditempuh / IPK', $htmlKosong);
        $this->assertStringNotContainsString('Jumlah SKS Lulus', $htmlKosong);
        $this->assertStringNotContainsString('QR Verifikasi Digital', $htmlKosong);
        $this->assertStringNotContainsString('Ditandatangani secara elektronik', $htmlKosong);

        $htmlBelumTtd = view('pdf.layanan-12-pindah-universitas', [
            'nomor_surat' => '-',
            'nama_mahasiswa' => $this->mahasiswa->name,
            'nim' => '2201010001',
            'prodi' => 'Teknik Informatika',
            'data_form' => $this->isianValid(['tahun_akademik_pindah' => '2027/2028']),
            'qr_base64' => '',
        ])->render();
        $this->assertStringNotContainsString('QR Verifikasi Digital', $htmlBelumTtd);
        $this->assertStringNotContainsString('Ditandatangani secara elektronik', $htmlBelumTtd);

        $isian = $this->isianValid(['sks_lulus' => 90, 'ipk' => '3.50', 'tahun_akademik_pindah' => '2027']);

        $pengalihan = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.pratinjau', $this->layanan12->slug), $isian + ['jenis_pratinjau' => 'utama']);
        $pengalihan->assertStatus(303);

        $respPratinjauPemohon = $this->actingAs($this->mahasiswa)->get((string) $pengalihan->headers->get('Location'));
        $respPratinjauPemohon->assertOk();
        $pdfPratinjauPemohon = $respPratinjauPemohon->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfPratinjauPemohon);
        preg_match_all('/\/Type\s*\/Page(?!s)/', $pdfPratinjauPemohon, $halamanPemohon);
        $this->assertCount(1, $halamanPemohon[0]);

        $pengajuan = $this->buatDrafDenganBerkas();
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan12->slug,
            'pengajuan' => $pengajuan->id,
        ]), $isian)->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $pengajuan->update(['status' => StatusPengajuan::Disetujui]);

        $pdfAdmin = app(PenerbitanService::class)->pratinjau($pengajuan, $this->admin)->output();
        $this->assertStringStartsWith('%PDF-', $pdfAdmin);
        preg_match_all('/\/Type\s*\/Page(?!s)/', $pdfAdmin, $halamanAdmin);
        $this->assertCount(1, $halamanAdmin[0]);

        $dokumen = app(PenerbitanService::class)->terbitkan($pengajuan, $this->admin);
        $pdfResmi = Storage::disk('local')->get($dokumen->path_berkas);
        $this->assertIsString($pdfResmi);
        $this->assertStringStartsWith('%PDF-', $pdfResmi);
        preg_match_all('/\/Type\s*\/Page(?!s)/', $pdfResmi, $halamanResmi);
        $this->assertCount(1, $halamanResmi[0]);

        $htmlTerbit = view('pdf.layanan-12-pindah-universitas', [
            'nomor_surat' => $dokumen->nomor_surat,
            'nama_mahasiswa' => $this->mahasiswa->name,
            'nim' => '2201010001',
            'prodi' => 'Teknik Informatika',
            'pemohon' => $pengajuan->snapshot_data['pemohon'],
            'data_form' => $pengajuan->snapshot_data['data_form'],
            'qr_base64' => 'data:image/png;base64,QQ==',
            'isPratinjau' => false,
        ])->render();

        $this->assertStringContainsString('Jumlah SKS yang Sudah Ditempuh / IPK', $htmlTerbit);
        $this->assertStringNotContainsString('Jumlah SKS Lulus / IPK', $htmlTerbit);
        $this->assertStringContainsString('90 SKS / IPK: 3.50', $htmlTerbit);
        $this->assertStringContainsString('2027/2028', $htmlTerbit);
        $this->assertStringContainsString('QR Verifikasi Digital', $htmlTerbit);
        $this->assertStringContainsString('Ditandatangani secara elektronik', $htmlTerbit);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function isianValid(array $override = []): array
    {
        return array_merge([
            'sks_lulus' => 90,
            'ipk' => '3.50',
            'universitas_tujuan' => 'Universitas Brawijaya',
            'prodi_tujuan' => 'Teknik Informatika',
            'semester_pindah' => 'Ganjil',
            'tahun_akademik_pindah' => '2027',
            'alasan_pindah' => 'Mengikuti domisili orang tua yang pindah tugas dinas ke luar daerah.',
        ], $override);
    }

    private function buatDrafDenganBerkas(?User $pemohon = null): Pengajuan
    {
        $pemohon ??= $this->mahasiswa;

        $pengajuan = Pengajuan::create([
            'user_id' => $pemohon->id,
            'layanan_id' => $this->layanan12->id,
            'status' => StatusPengajuan::Draf,
        ]);

        foreach ($this->layanan12->persyaratan()->where('wajib', true)->where('tahap_unggah', 'awal')->get() as $syarat) {
            $this->actingAs($pemohon)->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $pengajuan->id,
            ]), ['berkas' => UploadedFile::fake()->create("{$syarat->kode_slot}.pdf", 100, 'application/pdf')]);
        }

        return $pengajuan;
    }
}
