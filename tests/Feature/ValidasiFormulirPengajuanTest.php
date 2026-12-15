<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\TipeKolom;
use App\Models\KolomLayanan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ValidasiFormulirPengajuanTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected Layanan $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(LayananKatalogSeeder::class);

        $this->mahasiswa = User::factory()->create([
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '220101001',
        ]);

        $this->layanan = Layanan::where('kode', '09')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    protected function buatKolom(array $atribut): KolomLayanan
    {
        return KolomLayanan::create($atribut + [
            'layanan_id' => $this->layanan->id,
            'aturan_validasi' => json_encode(['nullable']),
            'nilai_pilihan' => null,
            'urutan' => 50,
            'wajib' => false,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function kirim(array $data)
    {
        return $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan->slug]),
            $data,
        );
    }

    public function test_isian_wajib_yang_kosong_menghasilkan_galat_pada_kolom_bersangkutan(): void
    {
        $respons = $this->kirim(['keperluan' => '']);

        $respons->assertSessionHasErrors(['keperluan' => 'Keperluan Surat wajib diisi.']);
        $this->assertSame(0, Pengajuan::whereNotNull('nomor_tiket')->count());
    }

    public function test_isian_yang_melebihi_batas_karakter_ditolak_dengan_pesan_per_kolom(): void
    {
        $respons = $this->kirim(['keperluan' => str_repeat('a', 256)]);

        $respons->assertSessionHasErrors(['keperluan' => 'Keperluan Surat maksimal 255 karakter.']);
    }

    public function test_isian_di_bawah_batas_minimal_karakter_ditolak(): void
    {
        $this->buatKolom([
            'nama_kolom' => 'alasan_khusus',
            'label' => 'Alasan Khusus',
            'tipe_kolom' => TipeKolom::AreaTeks,
            'aturan_validasi' => json_encode(['required', 'string', 'min:10', 'max:300']),
            'wajib' => true,
        ]);

        $respons = $this->kirim(['keperluan' => 'Beasiswa', 'alasan_khusus' => 'singkat']);

        $respons->assertSessionHasErrors(['alasan_khusus' => 'Alasan Khusus minimal 10 karakter.']);
        $respons->assertSessionDoesntHaveErrors(['keperluan']);
    }

    /**
     * @return array<string, array{0: mixed, 1: string}>
     */
    public static function nilaiAngkaTidakSah(): array
    {
        return [
            'bukan angka' => ['abc', 'Jumlah SKS harus berupa angka.'],
            'bukan bilangan bulat' => ['3.5', 'Jumlah SKS harus berupa bilangan bulat.'],
            'di bawah minimal' => ['0', 'Jumlah SKS minimal 1.'],
            'di atas maksimal' => ['25', 'Jumlah SKS maksimal 24.'],
        ];
    }

    #[DataProvider('nilaiAngkaTidakSah')]
    public function test_kolom_angka_divalidasi_tipe_dan_rentangnya(mixed $nilai, string $pesan): void
    {
        $this->buatKolom([
            'nama_kolom' => 'jumlah_sks',
            'label' => 'Jumlah SKS',
            'tipe_kolom' => TipeKolom::Angka,
            'aturan_validasi' => json_encode(['required', 'integer', 'min:1', 'max:24']),
            'wajib' => true,
        ]);

        $respons = $this->kirim(['keperluan' => 'Beasiswa', 'jumlah_sks' => $nilai]);

        $respons->assertSessionHasErrors(['jumlah_sks' => $pesan]);
    }

    public function test_kolom_pilihan_menolak_nilai_di_luar_opsi_dan_kolom_tanggal_menolak_format_salah(): void
    {
        $this->buatKolom([
            'nama_kolom' => 'semester_mulai',
            'label' => 'Semester Mulai',
            'tipe_kolom' => TipeKolom::Pilihan,
            'aturan_validasi' => json_encode(['required', 'in:Ganjil,Genap']),
            'nilai_pilihan' => ['Ganjil', 'Genap'],
            'wajib' => true,
        ]);
        $this->buatKolom([
            'nama_kolom' => 'tanggal_acara',
            'label' => 'Tanggal Acara',
            'tipe_kolom' => TipeKolom::Tanggal,
            'aturan_validasi' => json_encode(['required', 'date']),
            'wajib' => true,
        ]);

        $respons = $this->kirim([
            'keperluan' => 'Beasiswa',
            'semester_mulai' => 'Musim Hujan',
            'tanggal_acara' => 'kemarin sore',
        ]);

        $respons->assertSessionHasErrors([
            'semester_mulai' => 'Pilihan pada Semester Mulai tidak valid.',
            'tanggal_acara' => 'Tanggal Acara harus berupa tanggal yang valid.',
        ]);
    }

    public function test_kolom_bersyarat_hanya_divalidasi_saat_kondisinya_terpenuhi(): void
    {
        $this->buatKolom([
            'nama_kolom' => 'jenis_surat',
            'label' => 'Jenis Surat',
            'tipe_kolom' => TipeKolom::Pilihan,
            'aturan_validasi' => json_encode(['required']),
            'nilai_pilihan' => ['Biasa', 'Khusus'],
            'wajib' => true,
        ]);
        $this->buatKolom([
            'nama_kolom' => 'nomor_khusus',
            'label' => 'Nomor Khusus',
            'tipe_kolom' => TipeKolom::Teks,
            'aturan_validasi' => json_encode(['required', 'string', 'max:5']),
            'wajib' => true,
            'kondisi_kolom' => 'jenis_surat',
            'kondisi_nilai' => 'Khusus',
            'kondisi_operator' => '=',
        ]);

        $this->kirim(['keperluan' => 'Beasiswa', 'jenis_surat' => 'Biasa'])
            ->assertSessionDoesntHaveErrors(['nomor_khusus']);

        $this->kirim(['keperluan' => 'Beasiswa', 'jenis_surat' => 'Khusus'])
            ->assertSessionHasErrors(['nomor_khusus' => 'Nomor Khusus wajib diisi.']);

        $this->kirim(['keperluan' => 'Beasiswa', 'jenis_surat' => 'Khusus', 'nomor_khusus' => 'terlalu-panjang'])
            ->assertSessionHasErrors(['nomor_khusus' => 'Nomor Khusus maksimal 5 karakter.']);
    }

    public function test_rentang_tanggal_wajib_menerima_isian_mulai_dan_selesai_serta_menolak_urutan_terbalik(): void
    {
        $this->buatKolom([
            'nama_kolom' => 'masa_kegiatan',
            'label' => 'Masa Kegiatan',
            'tipe_kolom' => TipeKolom::RentangTanggal,
            'wajib' => true,
        ]);

        $this->kirim(['keperluan' => 'Beasiswa'])
            ->assertSessionHasErrors(['masa_kegiatan' => "Tanggal mulai dan selesai untuk 'Masa Kegiatan' wajib diisi."]);

        $this->kirim([
            'keperluan' => 'Beasiswa',
            'masa_kegiatan_mulai' => '2026-12-10',
            'masa_kegiatan_selesai' => '2026-12-01',
        ])->assertSessionHasErrors(['masa_kegiatan' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.']);

        $this->kirim([
            'keperluan' => 'Beasiswa',
            'masa_kegiatan_mulai' => '2026-12-01',
            'masa_kegiatan_selesai' => '2026-12-10',
        ])->assertSessionDoesntHaveErrors(['masa_kegiatan']);
    }

    public function test_halaman_formulir_memakai_validasi_per_kolom_tanpa_kotak_ringkasan_galat(): void
    {
        $halaman = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan->slug));

        $halaman->assertOk();
        $halaman->assertSee('novalidate', false);
        $halaman->assertSee('formPengajuan', false);
        $halaman->assertSee('galat(', false);
        $halaman->assertDontSee('Terdapat beberapa data yang perlu diperiksa');
    }

    public function test_galat_server_dikirim_ke_kolom_bersangkutan_setelah_pengajuan_gagal(): void
    {
        $this->kirim(['keperluan' => ''])->assertRedirect();

        $halaman = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan->slug));

        $halaman->assertOk();
        $halaman->assertSee('Keperluan Surat wajib diisi.', false);
        $halaman->assertDontSee('Terdapat beberapa data yang perlu diperiksa');
    }

    public function test_galat_yang_tidak_terkait_kolom_tampil_sebagai_peringatan_umum(): void
    {
        $this->kirim(['keperluan' => '', 'jenis_pengajuan' => 'Kelompok'])->assertRedirect();

        $halaman = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan->slug));

        $halaman->assertOk();
        $halaman->assertSee('Permohonan belum dapat diajukan:');
        $halaman->assertSee('Daftar anggota kelompok wajib diisi untuk pengajuan kelompok.');
        $halaman->assertDontSee('<li>Keperluan Surat wajib diisi.</li>', false);
        $halaman->assertSee('Keperluan Surat wajib diisi.', false);
    }

    public function test_ringkasan_aturan_menoleransi_opsi_pilihan_berupa_string_json(): void
    {
        $kolom = new KolomLayanan([
            'nama_kolom' => 'ukuran_toga',
            'label' => 'Ukuran Toga',
            'tipe_kolom' => TipeKolom::Pilihan,
            'aturan_validasi' => json_encode(['required', 'in:S,M,L']),
        ]);
        $kolom->setRawAttributes($kolom->getAttributes() + ['nilai_pilihan' => json_encode(['S', 'M', 'L', 'XL'])]);

        $this->assertSame(['S', 'M', 'L', 'XL'], $kolom->opsiPilihan());
        $this->assertSame(['S', 'M', 'L', 'XL'], $kolom->ringkasanAturan()['pilihan']);
        $this->assertNull($kolom->pesanGalatAturan('XL'));
        $this->assertSame('Pilihan pada Ukuran Toga tidak valid.', $kolom->pesanGalatAturan('XXL'));
    }

    public function test_aturan_tidak_berlaku_untuk_kolom_pilih_dosen_yang_dikirim_sebagai_id_numerik(): void
    {
        $kolom = new KolomLayanan([
            'nama_kolom' => 'pembimbing_1_id',
            'label' => 'Dosen Pembimbing 1',
            'tipe_kolom' => TipeKolom::PilihDosen,
            'aturan_validasi' => json_encode(['required', 'exists:users,id']),
        ]);

        $this->assertNull($kolom->pesanGalatAturan(12));
        $this->assertNull($kolom->pesanGalatAturan('12'));
    }

    public function test_konfigurasi_klien_memuat_aturan_dan_kondisi_kolom(): void
    {
        $kolom = $this->buatKolom([
            'nama_kolom' => 'nomor_khusus',
            'label' => 'Nomor Khusus',
            'tipe_kolom' => TipeKolom::Teks,
            'aturan_validasi' => json_encode(['required', 'string', 'min:2', 'max:5']),
            'wajib' => true,
            'kondisi_kolom' => 'jenis_surat',
            'kondisi_nilai' => 'Khusus',
            'kondisi_operator' => '=',
        ]);

        $konfigurasi = $kolom->konfigurasiKlien();

        $this->assertSame('teks', $konfigurasi['tipe']);
        $this->assertTrue($konfigurasi['wajib']);
        $this->assertSame(2, $konfigurasi['min']);
        $this->assertSame(5, $konfigurasi['max']);
        $this->assertSame(['kolom' => 'jenis_surat', 'nilai' => 'Khusus', 'operator' => '='], $konfigurasi['kondisi']);
    }
}
