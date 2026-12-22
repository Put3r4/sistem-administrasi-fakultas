<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Models\Berkas;
use App\Models\JabatanDosen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\PersetujuanDosenPaYudisium;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\YudisiumService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ValidasiIpkSemuaLayananTest extends TestCase
{
    use RefreshDatabase;

    protected Prodi $prodi;

    protected User $mahasiswa;

    protected User $admin;

    protected Layanan $layanan10;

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

        $this->prodi = Prodi::where('kode', 'IF')->firstOrFail();

        $this->mahasiswa = User::factory()->mahasiswa()->create(['name' => 'Rina Kartika']);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '2201010501',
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

    public function test_tampilan_formulir_pindah_universitas_memakai_input_desimal_titik_dan_panduan(): void
    {
        $response = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan12->slug));

        $response->assertOk();
        $response->assertSee('IPK Kumulatif Terakhir');
        $response->assertSee('placeholder="Contoh: 3.75"', false);
        $response->assertSee('inputmode="decimal"', false);
        $response->assertSee('maxlength="4"', false);
        $response->assertSee('blokirNonDesimalTitik($event)', false);
        $response->assertSee('Gunakan titik (.) sebagai pemisah desimal');
    }

    public function test_validasi_ipk_pindah_universitas_menolak_format_dan_rentang_tidak_valid(): void
    {
        $formatSalah = ['3,75', 'abc', '-0.1', '03.5', '00', '00.00', '3.123', '3.', '.5', '3..5', '3e0', '+3.5', ['3.5']];
        foreach ($formatSalah as $ipkTidakValid) {
            $pengajuan = $this->buatDrafDenganBerkas($this->layanan12);

            $resp = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
                'layanan' => $this->layanan12->slug,
                'pengajuan' => $pengajuan->id,
            ]), $this->isianValidPindah(['ipk' => $ipkTidakValid]));

            $resp->assertSessionHasErrors(['ipk']);
            $pesan = session('errors')->first('ipk');
            $this->assertStringContainsString('pemisah titik (.)', $pesan);
        }

        foreach (['4.01', '5', '8.0', '99.99'] as $ipkDiLuarRentang) {
            $pengajuan = $this->buatDrafDenganBerkas($this->layanan12);

            $resp = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
                'layanan' => $this->layanan12->slug,
                'pengajuan' => $pengajuan->id,
            ]), $this->isianValidPindah(['ipk' => $ipkDiLuarRentang]));

            $resp->assertSessionHasErrors(['ipk']);
            $pesan = session('errors')->first('ipk');
            $this->assertStringContainsString('0.00 sampai 4.00', $pesan);
        }
    }

    public function test_validasi_ipk_pindah_universitas_menerima_nilai_nol_sampai_empat(): void
    {
        foreach (['0', '0.0', '0.00', '3', '3.5', '3.75', '4', '4.0', '4.00'] as $indeks => $ipkSah) {
            $pemohon = User::factory()->mahasiswa()->create(['name' => 'Mhs Pindah '.$indeks]);
            ProfilMahasiswa::factory()->create([
                'user_id' => $pemohon->id,
                'prodi_id' => $this->prodi->id,
                'nim' => '22010202'.str_pad((string) $indeks, 2, '0', STR_PAD_LEFT),
                'angkatan' => '2022',
            ]);
            $pengajuan = $this->buatDrafDenganBerkas($this->layanan12, $pemohon);

            $resp = $this->actingAs($pemohon)->post(route('dasbor.mahasiswa.ajukan.kirim', [
                'layanan' => $this->layanan12->slug,
                'pengajuan' => $pengajuan->id,
            ]), $this->isianValidPindah(['ipk' => $ipkSah]));

            $resp->assertSessionHasNoErrors();
        }
    }

    public function test_validasi_ipk_cuti_akademik_menolak_nol_di_depan_dan_lebih_dari_empat(): void
    {
        foreach (['03.5', '00', '04.00', '8.0'] as $ipkTidakValid) {
            $pengajuan = $this->buatDrafDenganBerkas($this->layanan10);

            $resp = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
                'layanan' => $this->layanan10->slug,
                'pengajuan' => $pengajuan->id,
            ]), $this->isianValidCuti(['ipk' => $ipkTidakValid]));

            $resp->assertSessionHasErrors(['ipk']);
        }
    }

    public function test_simpan_draf_dan_pratinjau_memvalidasi_ipk_bila_terisi_dan_mengizinkan_kosong(): void
    {
        foreach ([$this->layanan10, $this->layanan12] as $layanan) {
            // 1. Draf dengan IPK kosong diperbolehkan
            $respKosong = $this->actingAs($this->mahasiswa)->post(
                route('dasbor.mahasiswa.ajukan.draf', ['layanan' => $layanan->slug]),
                ['ipk' => '']
            );
            $respKosong->assertSessionHasNoErrors();

            // 2. Draf baru dengan IPK tidak valid ditolak dan tidak membuat baris baru
            $jumlahSebelum = Pengajuan::where('layanan_id', $layanan->id)->count();
            foreach (['8.0', '3,75', '03.5', '3.123'] as $ipkTidakValid) {
                $respTolak = $this->actingAs($this->mahasiswa)->post(
                    route('dasbor.mahasiswa.ajukan.draf', ['layanan' => $layanan->slug]),
                    ['ipk' => $ipkTidakValid]
                );
                $respTolak->assertSessionHasErrors(['ipk']);
            }
            $this->assertSame($jumlahSebelum, Pengajuan::where('layanan_id', $layanan->id)->count());

            // 3. Perbarui draf dengan IPK valid lalu coba timpa dengan IPK tidak valid
            $draf = Pengajuan::where('layanan_id', $layanan->id)->latest('created_at')->firstOrFail();
            $this->actingAs($this->mahasiswa)->post(
                route('dasbor.mahasiswa.ajukan.draf', ['layanan' => $layanan->slug, 'pengajuan' => $draf->id]),
                ['ipk' => '3.75']
            )->assertSessionHasNoErrors();
            $this->assertSame('3.75', $draf->fresh()->snapshot_data['data_form']['ipk']);

            $this->actingAs($this->mahasiswa)->post(
                route('dasbor.mahasiswa.ajukan.draf', ['layanan' => $layanan->slug, 'pengajuan' => $draf->id]),
                ['ipk' => '8.0']
            )->assertSessionHasErrors(['ipk']);
            $this->assertSame('3.75', $draf->fresh()->snapshot_data['data_form']['ipk']);

            // 4. Pratinjau PDF menolak IPK tidak valid (422 text/plain)
            $respPratinjauGagal = $this->actingAs($this->mahasiswa)->post(
                route('dasbor.mahasiswa.ajukan.pratinjau', ['layanan' => $layanan->slug]),
                ['ipk' => '8.0']
            );
            $respPratinjauGagal->assertStatus(422);
            $this->assertStringContainsString('0.00 sampai 4.00', (string) $respPratinjauGagal->getContent());

            $respPratinjauKoma = $this->actingAs($this->mahasiswa)->post(
                route('dasbor.mahasiswa.ajukan.pratinjau', ['layanan' => $layanan->slug]),
                ['ipk' => '3,75']
            );
            $respPratinjauKoma->assertStatus(422);
            $this->assertStringContainsString('pemisah titik (.)', (string) $respPratinjauKoma->getContent());

            // 5. Pratinjau PDF dengan IPK kosong dan IPK valid berhasil (303 redirect ke token PDF)
            $this->actingAs($this->mahasiswa)->post(
                route('dasbor.mahasiswa.ajukan.pratinjau', ['layanan' => $layanan->slug]),
                ['ipk' => '']
            )->assertStatus(303);

            $this->actingAs($this->mahasiswa)->post(
                route('dasbor.mahasiswa.ajukan.pratinjau', ['layanan' => $layanan->slug]),
                ['ipk' => '3.50']
            )->assertStatus(303);
        }
    }

    public function test_koreksi_isian_admin_fakultas_menampilkan_pesan_galat_ipk_bahasa_indonesia(): void
    {
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan12->id,
            'nomor_tiket' => 'FRS-2026-PND-001',
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2201010501',
                    'prodi' => 'Teknik Informatika',
                    'semester' => 'V (Lima)',
                ],
                'data_form' => $this->isianValidPindah(['ipk' => '3.40']),
            ],
        ]);

        $tampil = $this->actingAs($this->admin)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan));
        $tampil->assertOk();
        $tampil->assertSee('id="isian_ipk"', false);
        $tampil->assertSee('inputmode="decimal"', false);
        $tampil->assertSee('Gunakan titik (.) sebagai pemisah desimal');

        foreach (['3,75', '03.5', '3.123'] as $formatSalah) {
            $resp = $this->actingAs($this->admin)->post(
                route('dasbor.admin-fakultas.antrean.edit-isian', $pengajuan),
                $this->isianValidPindah(['ipk' => $formatSalah])
            );
            $resp->assertSessionHasErrors(['ipk']);
            $this->assertStringContainsString('pemisah titik (.)', session('errors')->first('ipk'));
        }

        $respLebih = $this->actingAs($this->admin)->post(
            route('dasbor.admin-fakultas.antrean.edit-isian', $pengajuan),
            $this->isianValidPindah(['ipk' => '4.01'])
        );
        $respLebih->assertSessionHasErrors(['ipk']);
        $this->assertStringContainsString('0.00 sampai 4.00', session('errors')->first('ipk'));
        $this->assertSame('3.40', $pengajuan->fresh()->snapshot_data['data_form']['ipk']);

        $this->actingAs($this->admin)->post(
            route('dasbor.admin-fakultas.antrean.edit-isian', $pengajuan),
            $this->isianValidPindah(['ipk' => '3.85'])
        )->assertSessionHasNoErrors();

        $this->assertSame('3.85', $pengajuan->fresh()->snapshot_data['data_form']['ipk']);
    }

    public function test_verifikasi_yudisium_dosen_pa_memvalidasi_ipk_riil_titik_dua_sampai_empat(): void
    {
        $layananYudisium = Layanan::where('kode', '15_16')->firstOrFail();
        $pa = User::factory()->dosen()->create();
        $kaprodi = User::factory()->dosen()->create();
        JabatanDosen::create([
            'dosen_id' => $kaprodi->id,
            'prodi_id' => $this->mahasiswa->profilMahasiswa->prodi_id,
            'jenis' => JenisJabatan::Kaprodi->value,
            'mulai' => now()->subMonth()->toDateString(),
        ]);

        $pengajuan = Pengajuan::factory()->draf()->create([
            'layanan_id' => $layananYudisium->id,
            'user_id' => $this->mahasiswa->id,
        ]);

        $yudisiumService = app(YudisiumService::class);
        $pendaftaran = $yudisiumService->daftarkanYudisium($pengajuan, [
            'dosen_pa_id' => $pa->id,
            'judul_skripsi' => 'Sistem Validasi Akademik',
        ], $this->mahasiswa);
        $pendaftaran->update(['tahap' => TahapYudisium::VerifikasiPa->value]);

        foreach ($layananYudisium->persyaratan()->where('is_active', true)->get() as $syarat) {
            Berkas::factory()->create([
                'pengajuan_id' => $pengajuan->id,
                'persyaratan_id' => $syarat->id,
                'aktif' => true,
                'diunggah_oleh' => $this->mahasiswa->id,
            ]);
        }

        // Render view langsung karena rute GET tunjukkan() memiliki bug pra-ada relasi Pengajuan::pemohon.
        $this->actingAs($pa);
        View::share('errors', new ViewErrorBag);
        $pengajuan->load(['layanan.persyaratan', 'yudisium', 'berkasAktif.persyaratan', 'berkas.persyaratan']);
        $bagianKonten = view('dasbor.dosen.tugas.yudisium-verifikasi', [
            'pengajuan' => $pengajuan,
            'persyaratan' => $layananYudisium->persyaratan()->where('is_active', true)->orderBy('urutan')->get(),
            'penilaian' => collect(),
            'adalahKaprodi' => false,
        ])->render();
        $this->assertStringContainsString('name="ipk_riil"', $bagianKonten);
        $this->assertStringContainsString('type="text"', $bagianKonten);
        $this->assertStringContainsString('inputmode="decimal"', $bagianKonten);
        $this->assertStringNotContainsString('name="ipk_riil" type="number"', $bagianKonten);
        $this->assertStringContainsString('Gunakan titik (.) sebagai pemisah desimal', $bagianKonten);
        $this->assertStringContainsString('name="keputusan"', $bagianKonten);
        $this->assertStringContainsString('type="hidden"', $bagianKonten);

        $payloadDasar = [
            'keputusan' => 'setujui',
            'syarat_sks_lengkap' => '1',
            'syarat_bebas_tunggakan' => '1',
            'syarat_nilai_lengkap' => '1',
            'syarat_naskah_skripsi' => '1',
            'syarat_rekomendasi_kelulusan' => '1',
            'syarat_tidak_ada_de' => '1',
            'syarat_keuangan_lunas' => '1',
            'kurikulum_universitas' => '1',
            'kurikulum_fakultas' => '1',
            'kurikulum_prodi' => '1',
            'kurikulum_peminatan' => '1',
            'kurikulum_pilihan' => '1',
            'kurikulum_pkl_ppl_magang' => '1',
            'sks_riil' => 148,
        ];

        foreach (['3,75', '03.5', '3.123', '3e0', '+3.5', '-2.5', 'abc'] as $formatSalah) {
            $resp = $this->actingAs($pa)->post(
                route('dasbor.dosen.tugas.yudisium.putus-pa', $pengajuan),
                array_merge($payloadDasar, ['ipk_riil' => $formatSalah])
            );
            $resp->assertSessionHasErrors(['ipk_riil']);
            $this->assertStringContainsString('pemisah titik (.)', session('errors')->first('ipk_riil'));
        }

        foreach (['0', '0.00', '1.99', '4.01', '8.0'] as $diLuarRentang) {
            $resp = $this->actingAs($pa)->post(
                route('dasbor.dosen.tugas.yudisium.putus-pa', $pengajuan),
                array_merge($payloadDasar, ['ipk_riil' => $diLuarRentang])
            );
            $resp->assertSessionHasErrors(['ipk_riil']);
            $this->assertStringContainsString('2.00 sampai 4.00', session('errors')->first('ipk_riil'));
        }

        // Batas service langsung juga menolak ipk_riil di luar format/rentang
        try {
            $yudisiumService->putusPa($pengajuan->fresh(), $pa, array_merge($payloadDasar, ['ipk_riil' => '1.95']), true);
            $this->fail('YudisiumService::putusPa harus menolak ipk_riil < 2.00.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('ipk_riil', $e->errors());
        }

        // Menolak tanpa keputusan menampilkan pesan Indonesia (bukan validation.required)
        $respTanpaKeputusan = $this->actingAs($pa)->from(route('dasbor.dosen.tugas.yudisium.verifikasi', $pengajuan))->post(
            route('dasbor.dosen.tugas.yudisium.putus-pa', $pengajuan),
            ['catatan' => 'Perlu perbaikan']
        );
        $respTanpaKeputusan->assertSessionHasErrors(['keputusan']);
        $this->assertStringContainsString('Pilih keputusan', session('errors')->first('keputusan'));
        $this->assertStringNotContainsString('validation.required', session('errors')->first('keputusan'));

        // Menolak tanpa catatan menampilkan pesan Indonesia
        $respTanpaCatatan = $this->actingAs($pa)->from(route('dasbor.dosen.tugas.yudisium.verifikasi', $pengajuan))->post(
            route('dasbor.dosen.tugas.yudisium.putus-pa', $pengajuan),
            ['keputusan' => 'tolak']
        );
        $respTanpaCatatan->assertSessionHasErrors(['catatan']);
        $this->assertStringContainsString('Catatan wajib diisi', session('errors')->first('catatan'));
        $this->assertStringNotContainsString('validation.required', session('errors')->first('catatan'));

        // Menolak tanpa mengisi ipk_riil tidak memicu galat ipk_riil (nullable)
        $this->actingAs($pa)->post(
            route('dasbor.dosen.tugas.yudisium.putus-pa', $pengajuan),
            ['keputusan' => 'tolak', 'catatan' => 'Perlu perbaikan transkrip nilai.']
        )->assertSessionDoesntHaveErrors(['ipk_riil']);

        // Setujui dengan ipk_riil pada batas bawah 2.00 berhasil disimpan
        $pendaftaran->fresh()->update(['tahap' => TahapYudisium::VerifikasiPa->value]);
        $this->actingAs($pa)->post(
            route('dasbor.dosen.tugas.yudisium.putus-pa', $pengajuan),
            array_merge($payloadDasar, ['ipk_riil' => '2.00'])
        )->assertRedirect()->assertSessionHasNoErrors();

        $persetujuan = PersetujuanDosenPaYudisium::where('pengajuan_id', $pengajuan->id)->firstOrFail();
        $this->assertSame('2.00', (string) $persetujuan->ipk_riil);
        $this->assertSame(TahapYudisium::MenungguKaprodi, $pendaftaran->fresh()->tahap);

        // Setujui ulang: kembalikan ke VerifikasiPa dan regenerasi form (hapus dokumen cetak lama)
        $pendaftaran->fresh()->update([
            'tahap' => TahapYudisium::VerifikasiPa->value,
            'dokumen_persetujuan_id' => null,
        ]);
        $this->actingAs($pa)->post(
            route('dasbor.dosen.tugas.yudisium.putus-pa', $pengajuan),
            array_merge($payloadDasar, ['ipk_riil' => '4.00'])
        )->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('4.00', (string) $persetujuan->fresh()->ipk_riil);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function isianValidPindah(array $override = []): array
    {
        return array_merge([
            'sks_lulus' => 84,
            'ipk' => '3.50',
            'universitas_tujuan' => 'Universitas Mataram',
            'prodi_tujuan' => 'Teknik Informatika',
            'semester_pindah' => 'Ganjil',
            'tahun_akademik_pindah' => '2026/2027',
            'alasan_pindah' => 'Mengikuti domisili pekerjaan orang tua di luar daerah.',
        ], $override);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function isianValidCuti(array $override = []): array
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

    private function buatDrafDenganBerkas(Layanan $layanan, ?User $pemohon = null): Pengajuan
    {
        $pemohon ??= $this->mahasiswa;

        $pengajuan = Pengajuan::create([
            'user_id' => $pemohon->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Draf,
        ]);

        foreach ($layanan->persyaratan()->where('wajib', true)->get() as $syarat) {
            $this->actingAs($pemohon)->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $pengajuan->id,
            ]), ['berkas' => UploadedFile::fake()->create("{$syarat->kode_slot}.pdf", 100, 'application/pdf')]);
        }

        return $pengajuan;
    }
}
