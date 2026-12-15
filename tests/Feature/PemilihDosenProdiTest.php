<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Enums\TipeKolom;
use App\Models\KolomLayanan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use App\Services\PengajuanService;
use App\Services\YudisiumService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PemilihDosenProdiTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemilih_dosen_hanya_menampilkan_dosen_prodi_pengaju_dan_menyertakan_katalog_lintas_prodi(): void
    {
        [$prodiIf, $dosenIf, $dosenMesin] = $this->siapkanDuaProdi();

        $html = (string) $this->blade(
            '<x-pemilih-dosen name="pembimbing_1_id" :prodi-id="$prodiId" />',
            ['prodiId' => $prodiIf->id]
        );

        $opsi = $this->opsiSelect($html);

        $this->assertStringContainsString('value="'.$dosenIf->id.'"', $opsi);
        $this->assertStringContainsString('Dosen Informatika', $opsi);
        $this->assertStringNotContainsString('value="'.$dosenMesin->id.'"', $opsi);
        $this->assertStringContainsString('Lintas prodi', $html);
        $this->assertStringContainsString('Dosen Mesin', $html);
        $this->assertTrue($this->katalogMemuatProdi($html, $prodiIf->id));
    }

    public function test_pemilih_dosen_tanpa_prodi_menampilkan_semua_dosen_tanpa_tombol_lintas(): void
    {
        [, $dosenIf, $dosenMesin] = $this->siapkanDuaProdi();

        $html = (string) $this->blade('<x-pemilih-dosen name="pembimbing_1_id" />');
        $opsi = $this->opsiSelect($html);

        $this->assertStringContainsString('value="'.$dosenIf->id.'"', $opsi);
        $this->assertStringContainsString('value="'.$dosenMesin->id.'"', $opsi);
        $this->assertStringNotContainsString('Lintas prodi', $html);
    }

    public function test_nilai_tersimpan_dari_prodi_lain_membuka_lintas_prodi(): void
    {
        [, , $dosenMesin] = $this->siapkanDuaProdi();
        $prodiIf = Prodi::query()->where('kode', 'IF')->firstOrFail();

        $html = (string) $this->blade(
            '<x-pemilih-dosen name="pembimbing_1_id" :prodi-id="$prodiId" :selected="$selected" />',
            ['prodiId' => $prodiIf->id, 'selected' => $dosenMesin->id]
        );

        $opsi = $this->opsiSelect($html);

        $this->assertStringContainsString('value="'.$dosenMesin->id.'"', $opsi);
        $this->assertStringContainsString('Prodi saya', $html);
    }

    public function test_formulir_pengajuan_mahasiswa_informatika_menyaring_dosen_menurut_prodi(): void
    {
        [$prodiIf, $dosenIf, $dosenMesin, $mahasiswa] = $this->siapkanDuaProdi();

        $layanan = Layanan::factory()->create([
            'butuh_periode' => false,
            'is_active' => true,
            'kelompok' => 'surat',
        ]);
        KolomLayanan::factory()->create([
            'layanan_id' => $layanan->id,
            'nama_kolom' => 'pembimbing_1_id',
            'label' => 'Dosen Pembimbing 1',
            'tipe_kolom' => TipeKolom::PilihDosen,
            'wajib' => true,
            'aturan_validasi' => json_encode(['required']),
        ]);

        $halaman = $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', ['layanan' => $layanan->slug]));

        $halaman->assertOk();
        $opsi = $this->opsiSelect($halaman->getContent(), 'pembimbing_1_id');
        $this->assertStringContainsString('value="'.$dosenIf->id.'"', $opsi);
        $this->assertStringNotContainsString('value="'.$dosenMesin->id.'"', $opsi);
        $halaman->assertSee('Lintas prodi');
        $halaman->assertSee('Dosen Mesin');
        $this->assertSame($prodiIf->id, $mahasiswa->profilMahasiswa->prodi_id);
    }

    public function test_registrasi_menyiapkan_katalog_dosen_berikut_prodi_dan_tombol_lintas(): void
    {
        [$prodiIf, $dosenIf] = $this->siapkanDuaProdi();

        $halaman = $this->get(route('register'));

        $halaman->assertOk();
        $halaman->assertSee('Lintas prodi');
        $halaman->assertSee('Pilih program studi dahulu');
        $halaman->assertSee('prodi-pengaju-berubah', false);
        $this->assertTrue($this->katalogMemuatProdi($halaman->getContent(), $prodiIf->id));
        $halaman->assertSee((string) $dosenIf->id, false);

        $opsi = $this->opsiSelect($halaman->getContent(), 'mhs_dosen_pa');
        $this->assertStringNotContainsString('value="'.$dosenIf->id.'"', $opsi);
    }

    public function test_pengajuan_menerima_dosen_lintas_prodi_dan_menolak_bukan_dosen(): void
    {
        Notification::fake();

        [$prodiIf, , $dosenMesin, $mahasiswa] = $this->siapkanDuaProdi();

        $layanan = Layanan::factory()->create([
            'butuh_periode' => false,
            'is_active' => true,
        ]);
        KolomLayanan::factory()->create([
            'layanan_id' => $layanan->id,
            'nama_kolom' => 'pembimbing_1_id',
            'label' => 'Dosen Pembimbing 1',
            'tipe_kolom' => TipeKolom::PilihDosen,
            'wajib' => true,
        ]);

        $pengajuan = Pengajuan::create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Draf,
        ]);

        $hasil = app(PengajuanService::class)->ajukan($pengajuan, [
            'pembimbing_1_id' => $dosenMesin->id,
        ]);

        $this->assertSame((string) $dosenMesin->id, (string) $hasil->snapshot_data['data_form']['pembimbing_1_id']);
        $this->assertNotSame($prodiIf->id, $dosenMesin->profilDosen->prodi_id);

        $pengajuanDitolak = Pengajuan::create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Draf,
        ]);

        try {
            app(PengajuanService::class)->ajukan($pengajuanDitolak, [
                'pembimbing_1_id' => $mahasiswa->id,
            ]);
            $this->fail('Pemohon bukan dosen seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('pembimbing_1_id', $e->errors());
        }
    }

    public function test_yudisium_menyimpan_nama_dari_id_dosen_dan_tetap_menerima_teks_lama(): void
    {
        $prodi = Prodi::factory()->create(['kode' => 'IF', 'nama' => 'Informatika']);
        $dosen = User::factory()->dosen()->create(['nama' => 'Budi Santoso']);
        ProfilDosen::factory()->create([
            'user_id' => $dosen->id,
            'prodi_id' => $prodi->id,
            'gelar' => 'M.Kom.',
        ]);

        $layanan = Layanan::factory()->create();
        $mahasiswa = User::factory()->mahasiswa()->create();
        $pengajuan = Pengajuan::create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Diajukan,
        ]);

        $pendaftaran = app(YudisiumService::class)->daftarkanYudisium($pengajuan, [
            'dosen_pa_id' => $dosen->id,
            'pembimbing_nama' => $dosen->id,
            'penguji_1_nama' => 'Penguji Tamu, M.Sc.',
            'penguji_2_nama' => null,
        ], $mahasiswa);

        $this->assertSame('Budi Santoso, M.Kom.', $pendaftaran->pembimbing_nama);
        $this->assertSame('Penguji Tamu, M.Sc.', $pendaftaran->penguji_1_nama);
        $this->assertNull($pendaftaran->penguji_2_nama);
    }

    /**
     * @return array{0: Prodi, 1: User, 2: User, 3: User}
     */
    private function siapkanDuaProdi(): array
    {
        $prodiIf = Prodi::factory()->create(['kode' => 'IF', 'nama' => 'Informatika']);
        $prodiMesin = Prodi::factory()->create(['kode' => 'TM', 'nama' => 'Teknik Mesin']);

        $dosenIf = User::factory()->dosen()->create(['nama' => 'Dosen Informatika']);
        ProfilDosen::factory()->create([
            'user_id' => $dosenIf->id,
            'prodi_id' => $prodiIf->id,
            'nidn' => '1111111111',
        ]);

        $dosenMesin = User::factory()->dosen()->create(['nama' => 'Dosen Mesin']);
        ProfilDosen::factory()->create([
            'user_id' => $dosenMesin->id,
            'prodi_id' => $prodiMesin->id,
            'nidn' => '2222222222',
        ]);

        $mahasiswa = User::factory()->mahasiswa()->create(['nama' => 'Mahasiswa Informatika']);
        ProfilMahasiswa::factory()->create([
            'user_id' => $mahasiswa->id,
            'prodi_id' => $prodiIf->id,
        ]);

        return [$prodiIf, $dosenIf, $dosenMesin, $mahasiswa];
    }

    private function katalogMemuatProdi(string $html, int $prodiId): bool
    {
        $id = (string) $prodiId;

        return str_contains($html, '"prodi_id":"'.$id.'"')
            || str_contains($html, '\u0022prodi_id\u0022:\u0022'.$id.'\u0022');
    }

    private function opsiSelect(string $html, ?string $name = null): string
    {
        $pola = $name === null
            ? '/<select\b[^>]*>.*?<\/select>/s'
            : '/<select\b[^>]*name="'.preg_quote($name, '/').'"[^>]*>.*?<\/select>/s';

        preg_match($pola, $html, $cocok);

        return $cocok[0] ?? '';
    }
}
