<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\PenerbitanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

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
