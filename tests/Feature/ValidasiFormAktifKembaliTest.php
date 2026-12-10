<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\CutiMahasiswa;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\PersyaratanLayanan;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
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

class ValidasiFormAktifKembaliTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $admin;

    protected Layanan $layanan11;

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
            'alamat' => 'Jl. Olat Maras No. 17, Sumbawa',
            'no_wa' => '081234567890',
        ]);

        $this->admin = User::factory()->adminFakultas()->create();
        $dekan = User::factory()->dekan()->create(['name' => 'Muhamad Hidayat, Ph.D']);
        ProfilPejabat::create([
            'user_id' => $dekan->id,
            'nip_nidn' => '0803097102',
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
        ]);

        $this->layanan11 = Layanan::where('kode', '11')->firstOrFail();
        $this->layanan11->update(['is_active' => true]);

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

        $this->catatCutiBerlangsung($this->mahasiswa);
    }

    private function catatCutiBerlangsung(User $mahasiswa): void
    {
        CutiMahasiswa::query()->create([
            'user_id' => $mahasiswa->id,
            'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
            'status' => CutiMahasiswa::STATUS_BERLANGSUNG,
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'durasi_semester' => 1,
            'alasan' => 'Cuti uji aktif kembali',
            'dimulai_pada' => now()->subMonth(),
        ]);
    }

    public function test_tampilan_formulir_aktif_kembali_memakai_input_angka_empat_digit_tahun(): void
    {
        $response = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan11->slug));

        $response->assertOk();
        $response->assertSee('Tahun Akademik Aktif');
        $response->assertSee('inputmode="numeric"', false);
        $response->assertSee('maxlength="4"', false);
        $response->assertSee('Masukkan 4 digit angka tahun mulai');
    }

    public function test_nomor_surat_cuti_hanya_tampil_dan_wajib_untuk_cuti_resmi(): void
    {
        $kolomNomor = $this->layanan11->kolom()->where('nama_kolom', 'nomor_surat_cuti')->firstOrFail();
        $this->assertTrue($kolomNomor->wajib);
        $this->assertSame('kategori_pemohon', $kolomNomor->kondisi_kolom);
        $this->assertSame('Cuti Resmi', $kolomNomor->kondisi_nilai);
        $this->assertTrue($kolomNomor->apakahAktif(['kategori_pemohon' => 'Cuti Resmi']));
        $this->assertFalse($kolomNomor->apakahAktif(['kategori_pemohon' => 'Dicutikan Kampus / Non-Aktif']));

        $halaman = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan11->slug));
        $halaman->assertOk();
        $halaman->assertSee('Nomor Surat Persetujuan Cuti Lalu');
        $halaman->assertSee("kolomAktif('nomor_surat_cuti')", false);

        $pengajuanWajib = $this->buatDrafDenganBerkas();
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan11->slug,
            'pengajuan' => $pengajuanWajib->id,
        ]), $this->isianValid([
            'kategori_pemohon' => 'Cuti Resmi',
            'nomor_surat_cuti' => '',
        ]))->assertSessionHasErrors(['nomor_surat_cuti']);

        $pengajuanDicutikan = $this->buatDrafDenganBerkas();
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan11->slug,
            'pengajuan' => $pengajuanDicutikan->id,
        ]), $this->isianValid([
            'kategori_pemohon' => 'Dicutikan Kampus / Non-Aktif',
            'nomor_surat_cuti' => '',
        ]))->assertSessionHasNoErrors();

        $dataForm = $pengajuanDicutikan->fresh()->snapshot_data['data_form'] ?? [];
        $this->assertSame('Dicutikan Kampus / Non-Aktif', $dataForm['kategori_pemohon'] ?? null);
        $this->assertArrayNotHasKey('nomor_surat_cuti', $dataForm);
    }

    public function test_validasi_tahun_akademik_aktif_menolak_non_angka_dan_menormalisasi_empat_digit(): void
    {
        foreach (['Ganjil 2027', '2027/2029', '-2027', '202a'] as $tahunTidakValid) {
            $pengajuan = $this->buatDrafDenganBerkas();

            $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
                'layanan' => $this->layanan11->slug,
                'pengajuan' => $pengajuan->id,
            ]), $this->isianValid(['tahun_akademik_aktif' => $tahunTidakValid]))->assertSessionHasErrors(['tahun_akademik_aktif']);
        }

        $pengajuanEmpatDigit = $this->buatDrafDenganBerkas();
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan11->slug,
            'pengajuan' => $pengajuanEmpatDigit->id,
        ]), $this->isianValid(['tahun_akademik_aktif' => '2027']))->assertSessionHasNoErrors();

        $this->assertSame('2027/2028', $pengajuanEmpatDigit->fresh()->snapshot_data['data_form']['tahun_akademik_aktif']);

        $mahasiswaLain = User::factory()->mahasiswa()->create(['name' => 'Siti Aminah']);
        ProfilMahasiswa::factory()->create([
            'user_id' => $mahasiswaLain->id,
            'prodi_id' => Prodi::where('kode', 'IF')->firstOrFail()->id,
            'nim' => '2201010002',
            'angkatan' => '2022',
        ]);
        $this->catatCutiBerlangsung($mahasiswaLain);
        $pengajuanRentang = $this->buatDrafDenganBerkas($mahasiswaLain);
        $this->actingAs($mahasiswaLain)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan11->slug,
            'pengajuan' => $pengajuanRentang->id,
        ]), $this->isianValid(['tahun_akademik_aktif' => '2027/2028']))->assertSessionHasNoErrors();

        $this->assertSame('2027/2028', $pengajuanRentang->fresh()->snapshot_data['data_form']['tahun_akademik_aktif']);
    }

    public function test_pratinjau_dan_output_aktif_kembali_muat_satu_halaman(): void
    {
        $isian = $this->isianValid(['tahun_akademik_aktif' => '2027']);

        $pengalihan = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.pratinjau', $this->layanan11->slug), $isian + ['jenis_pratinjau' => 'utama']);
        $pengalihan->assertStatus(303);

        $respPratinjauPemohon = $this->actingAs($this->mahasiswa)->get((string) $pengalihan->headers->get('Location'));
        $respPratinjauPemohon->assertOk();
        $pdfPratinjauPemohon = $respPratinjauPemohon->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfPratinjauPemohon);
        preg_match_all('/\/Type\s*\/Page(?!s)/', $pdfPratinjauPemohon, $halamanPemohon);
        $this->assertCount(1, $halamanPemohon[0]);

        $pengajuan = $this->buatDrafDenganBerkas();
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan11->slug,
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
    }

    public function test_template_formulir_ttd_orang_tua_dinamis_mengikuti_isian_dan_kosongkan_qr_dekan(): void
    {
        $syarat = PersyaratanLayanan::query()
            ->where('layanan_id', $this->layanan11->id)
            ->where('kode_slot', 'aktif_formulir_ttd')
            ->firstOrFail();

        $templateService = app(TemplatePersyaratanService::class);
        $pathDocx = $templateService->pathUntuk($syarat, $this->mahasiswa);
        $pathPdf = $templateService->pathPratinjauUntuk($syarat, $this->mahasiswa);
        $this->assertNotNull($pathDocx);
        $this->assertNotNull($pathPdf);
        $this->assertStringEndsWith(
            'formulir-unduh'.DIRECTORY_SEPARATOR.'aktif-kembali'.DIRECTORY_SEPARATOR.'formulir-aktif-kembali.docx',
            $pathDocx
        );

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($pathDocx) === true, 'Berkas fallback DOCX gagal dibuka.');
        $documentXml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        $this->assertStringNotContainsString('w:drawing', $documentXml);
        $this->assertStringNotContainsString('Ditandatangani secara elektronik', $documentXml);

        $respBuat = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan11->slug));
        $respBuat->assertOk();
        $respBuat->assertSee('data-template-dinamis="lihat"', false);
        $respBuat->assertSee('data-template-dinamis="unduh"', false);
        $respBuat->assertSee(route('layanan.template-lihat', $syarat), false);
        $respBuat->assertSee(route('layanan.template-unduh', $syarat), false);
        $respBuat->assertSee(route('layanan.template-lihat.dinamis', $syarat), false);
        $respBuat->assertSee(route('layanan.template-unduh.dinamis', $syarat), false);

        // 1. Pratinjau (Lihat) dinamis via POST -> 303 -> GET dengan isian pertama
        $isianAwal = [
            'kategori_pemohon' => 'Cuti Resmi',
            'nomor_surat_cuti' => '0111/UTS/FRS/FCA/IX/2026',
            'semester_aktif' => 'Ganjil',
            'tahun_akademik_aktif' => '2027',
            'alasan_pengaktifan' => 'Kembali aktif setelah menyelesaikan pelatihan industri.',
        ];
        $redirectLihat = $this->actingAs($this->mahasiswa)
            ->post(route('layanan.template-lihat.dinamis', $syarat), $isianAwal);
        $redirectLihat->assertStatus(303);
        $urlTampil = (string) $redirectLihat->headers->get('Location');

        $respLihatAwal = $this->actingAs($this->mahasiswa)->get($urlTampil);
        $respLihatAwal->assertOk();
        $this->assertSame('application/pdf', $respLihatAwal->headers->get('Content-Type'));
        $this->assertStringStartsWith('inline;', (string) $respLihatAwal->headers->get('Content-Disposition'));
        $this->assertStringNotContainsString('no-store', (string) $respLihatAwal->headers->get('Cache-Control'));

        $pdfAwal = $respLihatAwal->getContent();
        $this->assertIsString($pdfAwal);
        $this->assertStringStartsWith('%PDF-', $pdfAwal);
        $this->assertSame(1, $this->hitungHalamanPdf($pdfAwal));
        $this->assertSame(1, $this->hitungGambarPdf($pdfAwal), 'Hanya kop surat yang boleh ada; QR Dekan harus kosong.');

        $teksAwal = $this->teksPdf($pdfAwal);
        $this->assertStringContainsString('Ahmad Dahlan Saputra', $teksAwal);
        $this->assertStringContainsString('2201010001', $teksAwal);
        $this->assertStringContainsString('Jl. Olat Maras No. 17, Sumbawa', $teksAwal);
        $this->assertStringContainsString('Cuti Resmi', $teksAwal);
        $this->assertStringContainsString('0111/UTS/FRS/FCA/IX/2026', $teksAwal);
        $this->assertStringContainsString('Ganjil', $teksAwal);
        $this->assertStringContainsString('2027/2028', $teksAwal);
        $this->assertStringContainsString('Kembali aktif setelah menyelesaikan pelatihan industri.', $teksAwal);
        $this->assertStringContainsString('Muhamad Hidayat, Ph.D', $teksAwal);
        $this->assertStringContainsString('Orang Tua / Wali Mahasiswa', $teksAwal);
        $this->assertStringNotContainsString('Ditandatangani secara elektronik', $teksAwal);
        $this->assertStringNotContainsString('Waktu penandatanganan', $teksAwal);
        $this->assertStringNotContainsString('DRAF BELUM DITANDATANGANI', $teksAwal);

        // 2. Ubah isian di layar -> Unduh dinamis harus langsung mengikuti perubahan tanpa QR
        //    Nomor surat cuti tidak ikut ditampilkan untuk Dicutikan Kampus / Non-Aktif
        $isianBaru = [
            'kategori_pemohon' => 'Dicutikan Kampus / Non-Aktif',
            'semester_aktif' => 'Genap',
            'tahun_akademik_aktif' => '2028',
            'alasan_pengaktifan' => 'Administrasi registrasi ulang sudah diselesaikan seluruhnya.',
        ];
        $respUnduhBaru = $this->actingAs($this->mahasiswa)
            ->post(route('layanan.template-unduh.dinamis', $syarat), $isianBaru);
        $respUnduhBaru->assertOk();
        $this->assertSame('application/pdf', $respUnduhBaru->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', (string) $respUnduhBaru->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Formulir_Aktif_Kuliah_Kembali_2201010001.pdf', (string) $respUnduhBaru->headers->get('Content-Disposition'));

        $pdfBaru = $respUnduhBaru->getContent();
        $this->assertIsString($pdfBaru);
        $this->assertSame(1, $this->hitungHalamanPdf($pdfBaru));
        $this->assertSame(1, $this->hitungGambarPdf($pdfBaru));

        $teksBaru = $this->teksPdf($pdfBaru);
        $this->assertStringContainsString('Dicutikan Kampus / Non-Aktif', $teksBaru);
        $this->assertStringNotContainsString('Surat Persetujuan Cuti Lalu', $teksBaru);
        $this->assertStringNotContainsString('0222/UTS/FRS/FCA/II/2027', $teksBaru);
        $this->assertStringContainsString('Genap', $teksBaru);
        $this->assertStringContainsString('2028/2029', $teksBaru);
        $this->assertStringContainsString('Administrasi registrasi ulang sudah diselesaikan seluruhnya.', $teksBaru);
        $this->assertStringNotContainsString('0111/UTS/FRS/FCA/IX/2026', $teksBaru);
        $this->assertStringNotContainsString('pelatihan industri', $teksBaru);
        $this->assertStringNotContainsString('Ditandatangani secara elektronik', $teksBaru);

        // Tidak boleh membuat pengajuan/dokumen baru selama pratinjau/unduh formulir
        $this->assertSame(0, Pengajuan::count());
        $this->assertSame(0, Dokumen::count());

        // 3. Isolasi keamanan: pengguna lain tidak boleh membuka token pratinjau milik mahasiswa ini
        $mahasiswaLain = User::factory()->mahasiswa()->create(['name' => 'Siti Aminah']);
        $this->actingAs($mahasiswaLain)->get($urlTampil)->assertNotFound();

        // Slot non-dinamis menolak rute POST dinamis
        $syaratTurnitin = PersyaratanLayanan::where('kode_slot', 'turnitin_persetujuan')->firstOrFail();
        $this->actingAs($this->mahasiswa)
            ->post(route('layanan.template-lihat.dinamis', $syaratTurnitin))
            ->assertNotFound();
    }

    public function test_template_dinamis_get_memakai_draf_sendiri_dan_qr_hanya_muncul_setelah_terbit_sah(): void
    {
        $syarat = PersyaratanLayanan::query()
            ->where('layanan_id', $this->layanan11->id)
            ->where('kode_slot', 'aktif_formulir_ttd')
            ->firstOrFail();

        // Pengajuan cuti sebelumnya yang sudah terbit -> nomor otomatis terisi bila input kosong
        $layanan10 = Layanan::where('kode', '10')->firstOrFail();
        $cutiLama = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan10->id,
            'status' => StatusPengajuan::Diterbitkan,
            'snapshot_data' => [
                'pemohon' => ['nama' => $this->mahasiswa->name, 'nim' => '2201010001'],
                'data_form' => ['durasi_semester' => '1 Semester'],
            ],
        ]);
        Dokumen::factory()->create([
            'pengajuan_id' => $cutiLama->id,
            'nomor_surat' => '0099/UTS/FRS/FCA/VIII/2026',
            'status' => 'Sah',
        ]);

        $draf = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan11->id,
            'status' => StatusPengajuan::Draf,
            'snapshot_data' => [
                'pemohon' => ['nama' => $this->mahasiswa->name, 'nim' => '2201010001'],
                'data_form' => [
                    'kategori_pemohon' => 'Cuti Resmi',
                    'semester_aktif' => 'Genap',
                    'tahun_akademik_aktif' => '2026/2027',
                    'alasan_pengaktifan' => 'Isian rahasia dari draf tersimpan mahasiswa.',
                ],
            ],
        ]);

        // GET langsung dengan ?pengajuan={id} memuat draf milik sendiri + nomor cuti lama otomatis
        $respGet = $this->actingAs($this->mahasiswa)
            ->get(route('layanan.template-lihat', ['persyaratan' => $syarat, 'pengajuan' => $draf->id]));
        $respGet->assertOk();
        $teksGet = $this->teksPdf((string) $respGet->getContent());
        $this->assertStringContainsString('0099/UTS/FRS/FCA/VIII/2026', $teksGet);
        $this->assertStringContainsString('Isian rahasia dari draf tersimpan mahasiswa.', $teksGet);
        $this->assertStringNotContainsString('Ditandatangani secara elektronik', $teksGet);
        $this->assertSame(1, $this->hitungGambarPdf((string) $respGet->getContent()));

        // Mengosongkan alasan di layar mengganti alasan lama pada draf (tidak menampilkan teks default palsu)
        $respKosong = $this->actingAs($this->mahasiswa)
            ->post(route('layanan.template-unduh.dinamis', $syarat), [
                'pengajuan' => $draf->id,
                'alasan_pengaktifan' => '',
            ]);
        $respKosong->assertOk();
        $teksKosong = $this->teksPdf((string) $respKosong->getContent());
        $this->assertStringNotContainsString('Isian rahasia dari draf tersimpan mahasiswa.', $teksKosong);
        $this->assertStringNotContainsString('Telah menyelesaikan masa cuti', $teksKosong);

        // Mahasiswa lain tidak dapat mengakses data draf milik mahasiswa ini
        $mahasiswaLain = User::factory()->mahasiswa()->create(['name' => 'Budi Santoso']);
        $respLain = $this->actingAs($mahasiswaLain)
            ->get(route('layanan.template-lihat', ['persyaratan' => $syarat, 'pengajuan' => $draf->id]));
        $respLain->assertOk();
        $teksLain = $this->teksPdf((string) $respLain->getContent());
        $this->assertStringContainsString('Budi Santoso', $teksLain);
        $this->assertStringNotContainsString('Isian rahasia dari draf tersimpan mahasiswa.', $teksLain);

        // Tamu tidak terautentikasi diarahkan ke login
        auth()->logout();
        $this->get(route('layanan.template-lihat', $syarat))->assertRedirectContains('/login');
        $this->post(route('layanan.template-unduh.dinamis', $syarat))->assertRedirectContains('/login');

        // Setelah diverifikasi/disetujui & diterbitkan resmi, QR Code dan TTD elektronik Dekan muncul
        $draf->update(['status' => StatusPengajuan::Disetujui]);
        $dokumenTerbit = app(PenerbitanService::class)->terbitkan($draf->fresh(), $this->admin);
        $pdfResmi = Storage::disk('local')->get($dokumenTerbit->path_berkas);
        $this->assertIsString($pdfResmi);
        $this->assertSame(1, $this->hitungHalamanPdf($pdfResmi));
        $this->assertGreaterThanOrEqual(2, $this->hitungGambarPdf($pdfResmi), 'Dokumen resmi terbit wajib memuat kop surat dan QR Dekan.');
        $teksResmi = $this->teksPdf($pdfResmi);
        $this->assertStringContainsString('Ditandatangani secara elektronik oleh Dekan Fakultas Rekayasa Sistem.', $teksResmi);
        $this->assertStringContainsString('Waktu penandatanganan:', $teksResmi);
    }

    private function hitungHalamanPdf(string $pdf): int
    {
        preg_match_all('/\/Type\s*\/Page(?!s)/', $pdf, $halaman);

        return count($halaman[0]);
    }

    private function hitungGambarPdf(string $pdf): int
    {
        preg_match_all('/\/Subtype\s*\/Image\b/', $pdf, $gambar);

        return count($gambar[0]);
    }

    private function teksPdf(string $berkas): string
    {
        $potongan = [];
        if (! preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $berkas, $aliran)) {
            return $berkas;
        }

        foreach ($aliran[1] as $isi) {
            $terbaca = @gzuncompress($isi);
            $sumber = $terbaca === false ? $isi : $terbaca;
            if (preg_match_all('/\((?:\\\\.|[^\\\\()])*\)/', $sumber, $literal)) {
                foreach ($literal[0] as $token) {
                    $potongan[] = stripcslashes(substr($token, 1, -1));
                }
            }
        }

        return preg_replace('/\s+/', ' ', implode(' ', $potongan)) ?? '';
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function isianValid(array $override = []): array
    {
        return array_merge([
            'kategori_pemohon' => 'Cuti Resmi',
            'nomor_surat_cuti' => '0123/UTS/FRS/FCA/XI/2026',
            'semester_aktif' => 'Ganjil',
            'tahun_akademik_aktif' => '2027',
            'alasan_pengaktifan' => 'Telah menyelesaikan masa cuti dan siap mengikuti seluruh kegiatan perkuliahan semester aktif.',
        ], $override);
    }

    private function buatDrafDenganBerkas(?User $pemohon = null): Pengajuan
    {
        $pemohon ??= $this->mahasiswa;

        $pengajuan = Pengajuan::create([
            'user_id' => $pemohon->id,
            'layanan_id' => $this->layanan11->id,
            'status' => StatusPengajuan::Draf,
        ]);

        foreach ($this->layanan11->persyaratan()->where('wajib', true)->get() as $syarat) {
            $this->actingAs($pemohon)->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $pengajuan->id,
            ]), ['berkas' => UploadedFile::fake()->create("{$syarat->kode_slot}.pdf", 100, 'application/pdf')]);
        }

        return $pengajuan;
    }
}
