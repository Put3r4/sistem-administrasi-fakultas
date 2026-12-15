<?php

namespace Tests\Feature;

use App\Enums\StatusAkun;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use Database\Seeders\AkunSuperAdminSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TombolDanVerifikasiAkunTahap1Test extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected Prodi $prodiInformatika;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(AkunSuperAdminSeeder::class);

        $this->superAdmin = User::where('email', 'superadmin@frs.test')->firstOrFail();
        $this->prodiInformatika = Prodi::where('kode', 'IF')->firstOrFail();
    }

    public function test_komponen_tombol_merender_type_tunggal_dan_varian_sukses(): void
    {
        $htmlSubmitType = Blade::render('<x-tombol type="submit" varian="bahaya" ukuran="sm">Kirim</x-tombol>');
        $this->assertStringContainsString('type="submit"', $htmlSubmitType);
        $this->assertStringNotContainsString('type="button"', $htmlSubmitType);
        $this->assertSame(1, substr_count($htmlSubmitType, 'type='));

        $htmlSubmitTipe = Blade::render('<x-tombol tipe="submit" varian="utama">Kirim</x-tombol>');
        $this->assertStringContainsString('type="submit"', $htmlSubmitTipe);
        $this->assertSame(1, substr_count($htmlSubmitTipe, 'type='));

        $htmlDefault = Blade::render('<x-tombol varian="sekunder">Batal</x-tombol>');
        $this->assertStringContainsString('type="button"', $htmlDefault);
        $this->assertSame(1, substr_count($htmlDefault, 'type='));

        $htmlSukses = Blade::render('<x-tombol type="submit" varian="sukses">Aktifkan</x-tombol>');
        $this->assertStringContainsString('type="submit"', $htmlSukses);
        $this->assertStringContainsString('bg-[#1E6B37]', $htmlSukses);
    }

    public function test_dasbor_super_admin_merender_tombol_submit_verifikasi_akun_dengan_validasi_min_lima(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->get('/dasbor/super-admin');
        $response->assertStatus(200);

        $content = $response->getContent();

        $this->assertMatchesRegularExpression(
            '/<button\s+type="submit"[^>]*:disabled="alasanTolakAkun\.trim\(\)\.length\s*<\s*5"[^>]*>\s*Konfirmasi Tolak Akun\s*<\/button>/s',
            $content
        );
        $this->assertMatchesRegularExpression(
            '/<button\s+type="submit"[^>]*>\s*Aktifkan Akun Sekarang\s*<\/button>/s',
            $content
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<button\b[^>]*\btype="[^"]+"[^>]*\btype="[^"]+"[^>]*>/',
            $content
        );
        $this->assertStringContainsString('minlength="5"', $content);
        $this->assertStringContainsString('maxlength="500"', $content);
    }

    public function test_penolakan_akun_memerlukan_alasan_minimal_lima_karakter(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create([
            'status_akun' => StatusAkun::Menunggu->value,
        ]);

        $this->actingAs($this->superAdmin);

        $resPendek = $this->from('/dasbor/super-admin')
            ->post("/dasbor/super-admin/verifikasi-akun/{$mahasiswa->id}/tolak", [
                'alasan_penolakan' => 'abc',
            ]);
        $resPendek->assertRedirect('/dasbor/super-admin');
        $resPendek->assertSessionHasErrors('alasan_penolakan');

        $resSpasi = $this->from('/dasbor/super-admin')
            ->post("/dasbor/super-admin/verifikasi-akun/{$mahasiswa->id}/tolak", [
                'alasan_penolakan' => '     ',
            ]);
        $resSpasi->assertRedirect('/dasbor/super-admin');
        $resSpasi->assertSessionHasErrors('alasan_penolakan');

        $mahasiswa->refresh();
        $this->assertSame(StatusAkun::Menunggu->value, $mahasiswa->status_akun);

        $resValid = $this->post("/dasbor/super-admin/verifikasi-akun/{$mahasiswa->id}/tolak", [
            'alasan_penolakan' => 'Foto KTM buram dan NIM tidak terbaca.',
        ]);
        $resValid->assertRedirect('/dasbor/super-admin/verifikasi-akun');

        $mahasiswa->refresh();
        $this->assertSame(StatusAkun::Ditolak->value, $mahasiswa->status_akun);
        $this->assertSame('Foto KTM buram dan NIM tidak terbaca.', $mahasiswa->alasan_penolakan);
    }

    public function test_riwayat_alasan_penolakan_tetap_tampil_saat_pengajuan_ulang_dan_penolakan_berulang(): void
    {
        Notification::fake();

        $mahasiswa = User::factory()->mahasiswa()->create([
            'nama' => 'Budi Santoso',
            'status_akun' => StatusAkun::Menunggu->value,
        ]);
        ProfilMahasiswa::create([
            'user_id' => $mahasiswa->id,
            'nim' => '2410550088',
            'prodi_id' => $this->prodiInformatika->id,
            'angkatan' => '2024',
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2005-03-10',
            'alamat' => 'Jl. Pendidikan No. 1',
            'no_wa' => '081234567890',
        ]);

        $alasanPertama = 'Penolakan ke-1: Foto KTM buram dan terpotong.';
        $alasanKedua = 'Penolakan ke-2: Nomor NIM belum sesuai dengan berkas KTM.';

        // 1. Super Admin menolak pertama kali
        $this->actingAs($this->superAdmin)
            ->post("/dasbor/super-admin/verifikasi-akun/{$mahasiswa->id}/tolak", [
                'alasan_penolakan' => $alasanPertama,
            ])
            ->assertRedirect('/dasbor/super-admin/verifikasi-akun');

        // 2. Mahasiswa mengajukan perbaikan -> status kembali menunggu, tetapi riwayat penolakan #1 tetap terlihat
        $mahasiswa->refresh();
        $this->actingAs($mahasiswa)
            ->post('/status-akun/perbaiki', [
                'nama' => 'Budi Santoso',
                'no_wa' => '081234567891',
                'alamat' => 'Jl. Pendidikan No. 2',
            ])
            ->assertRedirect('/status-akun');

        $mahasiswa->refresh();
        $this->assertSame(StatusAkun::Menunggu->value, $mahasiswa->status_akun);
        $this->assertNull($mahasiswa->alasan_penolakan);

        $resMenunggu = $this->actingAs($mahasiswa)->get('/status-akun');
        $resMenunggu->assertStatus(200);
        $resMenunggu->assertSee('Riwayat Catatan Penolakan Sebelumnya');
        $resMenunggu->assertSee($alasanPertama);

        // 3. Verifikator melihat riwayat penolakan #1 pada halaman detail verifikasi
        $resDetailVerifikator = $this->actingAs($this->superAdmin)
            ->get("/dasbor/super-admin/verifikasi-akun/{$mahasiswa->id}");
        $resDetailVerifikator->assertStatus(200);
        $resDetailVerifikator->assertSee('Riwayat Penolakan Sebelumnya');
        $resDetailVerifikator->assertSee($alasanPertama);

        // 4. Super Admin menolak kedua kali -> status ditolak, kedua alasan terlihat di /status-akun
        $this->actingAs($this->superAdmin)
            ->post("/dasbor/super-admin/verifikasi-akun/{$mahasiswa->id}/tolak", [
                'alasan_penolakan' => $alasanKedua,
            ])
            ->assertRedirect('/dasbor/super-admin/verifikasi-akun');

        $mahasiswa->refresh();
        $resDitolakLagi = $this->actingAs($mahasiswa)->get('/status-akun');
        $resDitolakLagi->assertStatus(200);
        $resDitolakLagi->assertSee('Catatan yang Harus Diperbaiki:');
        $resDitolakLagi->assertSee($alasanKedua);
        $resDitolakLagi->assertSee('Riwayat Penolakan Sebelumnya');
        $resDitolakLagi->assertSee($alasanPertama);
    }
}
