<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Models\JabatanDosen;
use App\Models\Layanan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Services\BerkasService;
use App\Services\PenerbitanService;
use App\Services\PengajuanService;
use App\Services\YudisiumService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use ZipArchive;

class RevisiKelompokEYudisiumDanSklTest extends TestCase
{
    use RefreshDatabase;

    private Prodi $prodi;

    private User $mahasiswa;

    private User $dosenPa;

    private User $kaprodi;

    private User $pembimbing;

    private User $penguji1;

    private User $penguji2;

    private User $adminFakultas;

    private Layanan $layananYudisium;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed([
            PeranSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->prodi = Prodi::factory()->create([
            'kode' => 'IF',
            'nama' => 'Informatika',
        ]);

        $this->mahasiswa = User::factory()->create([
            'name' => 'Mahasiswa Uji Kelompok E',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2210010099',
            'prodi_id' => $this->prodi->id,
            'angkatan' => '2022',
        ]);

        $this->dosenPa = $this->buatDosen('Dr. Dosen PA');
        $this->kaprodi = $this->buatDosen('Dr. Kaprodi Informatika');
        $this->pembimbing = $this->buatDosen('Dr. Pembimbing Utama');
        $this->penguji1 = $this->buatDosen('Dr. Penguji Satu');
        $this->penguji2 = $this->buatDosen('Dr. Penguji Dua');

        JabatanDosen::create([
            'dosen_id' => $this->kaprodi->id,
            'prodi_id' => $this->prodi->id,
            'jenis' => JenisJabatan::Kaprodi->value,
            'mulai' => now()->subMonths(6)->toDateString(),
        ]);

        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $this->mahasiswa->id,
        ]);

        $this->adminFakultas = User::factory()->create([
            'name' => 'Admin FRS',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $dekan = User::factory()->create([
            'name' => 'Muhamad Hidayat, Ph.D',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $dekan->id,
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
            'nama_gelar' => 'Muhamad Hidayat, Ph.D',
            'nidn' => '0803097102',
            'nip_nidn' => '0803097102',
        ]);

        $this->layananYudisium = Layanan::query()->where('kode', '15_16')->firstOrFail();
    }

    public function test_e1_tampilan_ipk_sks_dan_validasi_minimal_144_sks_di_pa_kaprodi_dan_admin(): void
    {
        $pengajuan = $this->buatPengajuanMenungguPa('A');

        // PA mengirim SKS < 144 ditolak di server
        $this->actingAs($this->dosenPa)
            ->post(route('dasbor.dosen.tugas.yudisium.putus-pa', $pengajuan->id), array_merge(
                ['keputusan' => 'setujui'],
                $this->checklistPa(3.65, 143)
            ))
            ->assertSessionHasErrors('sks_riil');

        // PA mengirim SKS >= 144 lolos
        $this->actingAs($this->dosenPa)
            ->post(route('dasbor.dosen.tugas.yudisium.putus-pa', $pengajuan->id), array_merge(
                ['keputusan' => 'setujui'],
                $this->checklistPa(3.65, 146)
            ))
            ->assertRedirect()
            ->assertSessionDoesntHaveErrors();

        // Daftar & detail verifikasi Kaprodi menampilkan IPK Riil & SKS Riil
        $this->actingAs($this->kaprodi)
            ->get(route('dasbor.dosen.tugas.yudisium'))
            ->assertOk()
            ->assertSee('IPK 3.65')
            ->assertSee('146 SKS');

        $this->actingAs($this->kaprodi)
            ->get(route('dasbor.dosen.tugas.yudisium.verifikasi', $pengajuan->id))
            ->assertOk()
            ->assertSee('IPK Riil (Transkrip)')
            ->assertSee('3.65')
            ->assertSee('146 SKS');

        // Kaprodi mengoreksi SKS < 144 ditolak
        $this->actingAs($this->kaprodi)
            ->post(route('dasbor.dosen.tugas.yudisium.putus-kaprodi', $pengajuan->id), [
                'keputusan' => 'setujui',
                'konfirmasi_kaprodi' => '1',
                'sks_riil' => 140,
                'catatan' => 'Hasil cek transkrip.',
            ])
            ->assertSessionHasErrors('sks_riil');

        // Kaprodi menyetujui dengan catatan valid
        $this->actingAs($this->kaprodi)
            ->post(route('dasbor.dosen.tugas.yudisium.putus-kaprodi', $pengajuan->id), [
                'keputusan' => 'setujui',
                'konfirmasi_kaprodi' => '1',
                'catatan' => 'IPK dan SKS 146 sudah sesuai transkrip resmi.',
            ])
            ->assertRedirect()
            ->assertSessionDoesntHaveErrors();

        // Halaman mahasiswa menampilkan IPK & SKS Riil hasil verifikasi PA/Kaprodi
        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.yudisium'))
            ->assertOk()
            ->assertSee('IPK Riil (Transkrip)')
            ->assertSee('3.65 (sudah termasuk TA)')
            ->assertSee('146 SKS (syarat minimal 144 SKS)');

        // Admin Fakultas gagal jika total_sks < 144
        $pengajuan->update([
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'TKT-YUD-E1001',
        ]);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.yudisium-kelulusan', $pengajuan->id), [
                'ipk' => '3.65',
                'total_sks' => 143,
                'tanggal_lulus' => '2026-12-20',
                'aksi' => 'simpan',
            ])
            ->assertSessionHasErrors('total_sks');
    }

    public function test_e2_verifikasi_kaprodi_wajib_catatan_keterangan_pemeriksaan_untuk_semua_keputusan(): void
    {
        $pengajuan = $this->buatPengajuanMenungguKaprodi('A-');

        // HTTP: setujui tanpa catatan ditolak
        $this->actingAs($this->kaprodi)
            ->post(route('dasbor.dosen.tugas.yudisium.putus-kaprodi', $pengajuan->id), [
                'keputusan' => 'setujui',
                'konfirmasi_kaprodi' => '1',
                'catatan' => '',
            ])
            ->assertSessionHasErrors('catatan');

        // HTTP: catatan terlalu pendek (< 3 karakter) ditolak
        $this->actingAs($this->kaprodi)
            ->post(route('dasbor.dosen.tugas.yudisium.putus-kaprodi', $pengajuan->id), [
                'keputusan' => 'setujui',
                'konfirmasi_kaprodi' => '1',
                'catatan' => 'Ok',
            ])
            ->assertSessionHasErrors('catatan');

        // Service: putusKaprodi(true, null) ditolak di server
        try {
            app(YudisiumService::class)->putusKaprodi($pengajuan->fresh(), $this->kaprodi, true, null);
            $this->fail('Persetujuan Kaprodi tanpa keterangan hasil pemeriksaan harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('catatan', $e->errors());
        }

        // HTTP: setujui dengan keterangan hasil pemeriksaan berhasil & tampil di semua pihak
        $keterangan = 'Transkrip nilai, IPK 3.72, dan SKS 148 telah diperiksa dan dinyatakan sesuai.';
        $this->actingAs($this->kaprodi)
            ->post(route('dasbor.dosen.tugas.yudisium.putus-kaprodi', $pengajuan->id), [
                'keputusan' => 'setujui',
                'konfirmasi_kaprodi' => '1',
                'catatan' => $keterangan,
            ])
            ->assertRedirect()
            ->assertSessionDoesntHaveErrors();

        $pendaftaran = $pengajuan->fresh('yudisium')->yudisium;
        $this->assertSame(TahapYudisium::SiapDiajukan, $pendaftaran->tahap);
        $this->assertSame($keterangan, $pendaftaran->catatan_kaprodi);

        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.yudisium'))
            ->assertOk()
            ->assertSee($keterangan);

        $pengajuan->update([
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'TKT-YUD-E2001',
        ]);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->assertOk()
            ->assertSee('Keterangan Hasil Pemeriksaan Kaprodi')
            ->assertSee($keterangan);
    }

    public function test_e3_praisi_otomatis_yudisium_dari_relasi_sprint_turnitin_dan_izin_penelitian(): void
    {
        // Kasus 1: Judul dari Cek Turnitin (13) yang LOLOS + Pembimbing dari Relasi Akademik SPRINT
        $layananTurnitin = Layanan::query()->where('kode', '13')->firstOrFail();
        $layananPenelitian = Layanan::query()->where('kode', '06')->firstOrFail();

        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->pembimbing->id,
            'jenis' => JenisRelasi::Pembimbing1,
            'diajukan_oleh' => $this->mahasiswa->id,
        ]);

        Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananPenelitian->id,
            'status' => StatusPengajuan::Selesai,
            'nomor_tiket' => 'TKT-06-E301',
            'snapshot_data' => [
                'data_form' => [
                    'judul_penelitian' => 'Judul Penelitian Awal dari Layanan 06',
                    'pembimbing_1_id' => $this->penguji1->id,
                ],
            ],
        ]);

        Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananTurnitin->id,
            'status' => StatusPengajuan::Diterbitkan,
            'nomor_tiket' => 'TKT-13-E301',
            'snapshot_data' => [
                'data_form' => [
                    'judul_skripsi' => 'Optimasi Jaringan Syaraf Tiruan dari Riwayat Turnitin',
                    'pembimbing_1_id' => $this->penguji2->id,
                ],
                'hasil_turnitin' => [
                    'status_kelolosan' => 'LOLOS',
                    'persentase' => 14,
                ],
            ],
        ]);

        $respons1 = $this->actingAs($this->mahasiswa)->get(route('dasbor.mahasiswa.yudisium'));
        $respons1->assertOk();
        $respons1->assertSee('Data terisi otomatis dari SPRINT');
        $respons1->assertSee('Optimasi Jaringan Syaraf Tiruan dari Riwayat Turnitin');
        $respons1->assertViewHas('nilaiIsian', function (array $nilai): bool {
            return $nilai['judul_skripsi'] === 'Optimasi Jaringan Syaraf Tiruan dari Riwayat Turnitin'
                && $nilai['pembimbing_nama'] === (string) $this->pembimbing->id;
        });

        // Kasus 2: Mahasiswa lain tanpa Relasi Pembimbing & tanpa Turnitin → praisi dari Izin Penelitian TA (06)
        $mhs2 = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $mhs2->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $mhs2->id,
            'nim' => '2210010098',
            'prodi_id' => $this->prodi->id,
        ]);

        Pengajuan::create([
            'user_id' => $mhs2->id,
            'layanan_id' => $layananPenelitian->id,
            'status' => StatusPengajuan::Diterbitkan,
            'nomor_tiket' => 'TKT-06-E302',
            'snapshot_data' => [
                'data_form' => [
                    'judul_penelitian' => 'Sistem Kendali Irigasi Otomatis Berbasis IoT',
                    'pembimbing_1_id' => $this->pembimbing->id,
                ],
            ],
        ]);

        $respons2 = $this->actingAs($mhs2)->get(route('dasbor.mahasiswa.yudisium'));
        $respons2->assertOk();
        $respons2->assertSee('Data terisi otomatis dari SPRINT');
        $respons2->assertViewHas('nilaiIsian', function (array $nilai): bool {
            return $nilai['judul_skripsi'] === 'Sistem Kendali Irigasi Otomatis Berbasis IoT'
                && $nilai['pembimbing_nama'] === (string) $this->pembimbing->id;
        });
    }

    public function test_e4_dropdown_nilai_ta_rasio_resmi_minimal_b_predikat_otomatis_dan_kompatibilitas_data_lama(): void
    {
        // 1. Verifikasi seluruh 9 baris tabel rasio resmi UTS
        $this->assertSame('A', PendaftaranYudisium::konversiNilaiTaDariAngka100(92.0)['huruf']);
        $this->assertSame('Sangat Istimewa', PendaftaranYudisium::konversiNilaiTaDariAngka100(85.0)['kategori']);
        $this->assertSame('A-', PendaftaranYudisium::konversiNilaiTaDariAngka100(84.99)['huruf']);
        $this->assertSame('Istimewa', PendaftaranYudisium::konversiNilaiTaDariAngka100(80.0)['kategori']);
        $this->assertSame('B+', PendaftaranYudisium::konversiNilaiTaDariAngka100(79.99)['huruf']);
        $this->assertSame('Sangat Baik', PendaftaranYudisium::konversiNilaiTaDariAngka100(75.0)['kategori']);
        $this->assertSame('B', PendaftaranYudisium::konversiNilaiTaDariAngka100(70.0)['huruf']);
        $this->assertSame('Baik', PendaftaranYudisium::konversiNilaiTaDariAngka100(74.99)['kategori']);
        $this->assertTrue(PendaftaranYudisium::konversiNilaiTaDariAngka100(70.0)['memenuhi_batas']);

        // Kategori di ambang batas bawah tetap terkonversi tetapi tidak memenuhi batas minimum B
        $this->assertSame('B-', PendaftaranYudisium::konversiNilaiTaDariAngka100(69.99)['huruf']);
        $this->assertSame('Hampir Baik', PendaftaranYudisium::konversiNilaiTaDariAngka100(65.0)['kategori']);
        $this->assertFalse(PendaftaranYudisium::konversiNilaiTaDariAngka100(69.99)['memenuhi_batas']);
        $this->assertSame('C+', PendaftaranYudisium::konversiNilaiTaDariAngka100(60.0)['huruf']);
        $this->assertSame('C', PendaftaranYudisium::konversiNilaiTaDariAngka100(50.0)['huruf']);
        $this->assertSame('D', PendaftaranYudisium::konversiNilaiTaDariAngka100(40.0)['huruf']);
        $this->assertSame('E', PendaftaranYudisium::konversiNilaiTaDariAngka100(39.99)['huruf']);

        // 2. Dropdown mahasiswa hanya menampilkan A, A-, B+, B dengan rasio resmi (tanpa B-..E)
        $halaman = $this->actingAs($this->mahasiswa)->get(route('dasbor.mahasiswa.yudisium'));
        $halaman->assertOk();
        $halaman->assertSee('A (85 - 100 | 4,00 — Sangat Istimewa)');
        $halaman->assertSee('A- (80 - 84,99 | 3,75 — Istimewa)');
        $halaman->assertSee('B+ (75 - 79,99 | 3,50 — Sangat Baik)');
        $halaman->assertSee('B (70 - 74,99 | 3,00 — Baik)');
        $halaman->assertDontSee('value="B-"', false);
        $halaman->assertDontSee('value="C+"', false);
        $halaman->assertDontSee('value="C"', false);
        $halaman->assertDontSee('value="D"', false);
        $halaman->assertDontSee('value="E"', false);

        // 3. Pengiriman nilai di bawah B atau angka mentah ditolak server
        $draf = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananYudisium->id,
            'status' => StatusPengajuan::Draf,
            'snapshot_data' => ['data_form' => []],
        ]);
        $syaratTranskrip = app(YudisiumService::class)->persyaratanTranskripPa($this->layananYudisium);
        app(BerkasService::class)->simpanBerkasPengajuan(
            UploadedFile::fake()->create('transkrip.pdf', 120, 'application/pdf'),
            $syaratTranskrip,
            $draf,
            $this->mahasiswa
        );

        foreach (['B-', 'C+', 'C', 'D', 'E', '3.75', '4.00'] as $nilaiDitolak) {
            $this->actingAs($this->mahasiswa)
                ->post(route('dasbor.mahasiswa.yudisium.kirim'), [
                    'judul_skripsi' => 'Rancang Bangun Sistem Otomasi Pengolahan Data Akademik',
                    'judul_skripsi_en' => 'Design of Automated Academic Data Processing System',
                    'nilai_ta' => $nilaiDitolak,
                    'ukuran_toga' => 'L',
                    'pembimbing_nama' => $this->pembimbing->id,
                    'penguji_1_nama' => $this->penguji1->id,
                    'penguji_2_nama' => $this->penguji2->id,
                ])
                ->assertSessionHasErrors('nilai_ta');
        }

        // 4. Pengiriman nilai mutu 'A-' berhasil dan menyimpan predikat_ta otomatis ('Istimewa')
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.yudisium.kirim'), [
                'judul_skripsi' => 'Rancang Bangun Sistem Otomasi Pengolahan Data Akademik',
                'judul_skripsi_en' => 'Design of Automated Academic Data Processing System',
                'nilai_ta' => 'A-',
                'ukuran_toga' => 'L',
                'pembimbing_nama' => $this->pembimbing->id,
                'penguji_1_nama' => $this->penguji1->id,
                'penguji_2_nama' => $this->penguji2->id,
            ])
            ->assertRedirect()
            ->assertSessionDoesntHaveErrors();

        $py = $draf->fresh('yudisium')->yudisium;
        $this->assertSame('A-', $py->nilai_ta);
        $this->assertSame('Istimewa', $py->predikat_ta);

        // 5. Kompatibilitas data lama: pengajuan lama yang sudah disetujui PA/Kaprodi dengan nilai angka '3.75' tetap terbaca & bisa diajukan ke Fakultas
        $this->assertSame('A- (80 - 84,99 | 3,75 — Istimewa)', PendaftaranYudisium::labelNilaiTa('3.75'));
        $this->assertSame('3.7', PendaftaranYudisium::labelNilaiTa('3.7'));

        $pengajuanLama = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananYudisium->id,
            'status' => StatusPengajuan::Draf,
            'snapshot_data' => [
                'data_form' => [
                    'dosen_pa_id' => $this->dosenPa->id,
                    'judul_skripsi' => 'Judul Skripsi Lama Produksi Sebelum Migrasi',
                    'judul_skripsi_en' => 'Legacy Production Thesis Title Before Migration',
                    'pembimbing_nama' => $this->pembimbing->id,
                    'penguji_1_nama' => $this->penguji1->id,
                    'penguji_2_nama' => $this->penguji2->id,
                    'nilai_ta' => '3.75',
                    'ukuran_toga' => 'XL',
                    'no_hp' => '081234567890',
                ],
            ],
        ]);
        PendaftaranYudisium::create([
            'pengajuan_id' => $pengajuanLama->id,
            'dosen_pa_id' => $this->dosenPa->id,
            'kaprodi_id' => $this->kaprodi->id,
            'tahap' => TahapYudisium::SiapDiajukan,
            'status_pa' => 'Disetujui',
            'status_kaprodi' => 'Disetujui',
            'judul_skripsi_id' => 'Judul Skripsi Lama Produksi Sebelum Migrasi',
            'judul_skripsi_en' => 'Legacy Production Thesis Title Before Migration',
            'nilai_ta' => '3.75',
            'ukuran_toga' => 'XL',
            'ipk_riil' => 3.60,
            'sks_riil' => 146,
        ]);

        try {
            app(PengajuanService::class)->ajukan($pengajuanLama->fresh(['yudisium', 'layanan']));
            $this->fail('Seharusnya berhenti di kelengkapan berkas, bukan nilai_ta.');
        } catch (ValidationException $e) {
            $this->assertArrayNotHasKey('nilai_ta', $e->errors());
        }
    }

    public function test_e5_hapus_rumus_kurangi_enam_sks_ipk_riil_langsung_jadi_default_skl(): void
    {
        // IPK Riil transkrip sudah termasuk TA — tidak ada pengurangan/penambahan 6 SKS lagi
        $this->assertSame(3.20, PendaftaranYudisium::hitungEstimasiIpkKumulatif(3.20, 'A', 148));
        $this->assertSame(2.45, PendaftaranYudisium::hitungEstimasiIpkKumulatif(2.45, 'A-', 144));
        $this->assertSame(3.50, PendaftaranYudisium::hitungEstimasiIpkKumulatif(3.50, 'B', 150));
        $this->assertNull(PendaftaranYudisium::hitungEstimasiIpkKumulatif(null, 'A', 144));

        $pengajuan = $this->buatPengajuanMenungguKaprodi('A');
        app(YudisiumService::class)->putusKaprodi(
            $pengajuan->fresh(['yudisium', 'user.profilMahasiswa', 'layanan.persyaratan']),
            $this->kaprodi,
            'setujui',
            'Data transkrip dan nilai TA sudah sesuai.'
        );

        $pengajuan->yudisium()->update(['ipk_riil' => 3.20, 'sks_riil' => 148]);
        $pengajuan->update([
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'TKT-YUD-E5001',
        ]);

        $respons = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));

        $respons->assertOk();
        $respons->assertSee('value="3.20"', false);
        $respons->assertSee('pratinjau?ipk=3.20', false);
        $respons->assertSee('Sudah termasuk nilai Tugas Akhir');
        $respons->assertSee('Minimal 144 SKS (sudah termasuk TA)');
        $respons->assertSee('A (85 - 100 | 4,00 — Sangat Istimewa)');
        $respons->assertDontSee('Belum termasuk nilai TA');
        $respons->assertDontSee('Bobot 6 SKS');
    }

    public function test_e6_ekspor_excel_master_yudisium_memakai_header_tanggal_surat_yang_benar(): void
    {
        $pengajuan = $this->buatPengajuanMenungguKaprodi('A');
        app(YudisiumService::class)->putusKaprodi(
            $pengajuan->fresh(['yudisium', 'user.profilMahasiswa', 'layanan.persyaratan']),
            $this->kaprodi,
            'setujui',
            'Transkrip lengkap dan sah.'
        );

        $pengajuan->update([
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'TKT-YUD-E6001',
        ]);

        app(YudisiumService::class)->simpanDanTerbitkanSkl(
            $pengajuan->fresh(['yudisium', 'layanan.persyaratan']),
            $this->adminFakultas,
            3.72,
            148,
            '2026-12-18',
            app(PenerbitanService::class)
        );

        $respons = $this->actingAs($this->adminFakultas)->get(route('yudisium.ekspor-master'));
        $respons->assertOk();

        $tempFile = tempnam(sys_get_temp_dir(), 'test_e6_xlsx_');
        file_put_contents($tempFile, $respons->getContent());

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tempFile));
        $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tempFile);

        $this->assertStringContainsString('<t>TANGGAL SURAT</t>', $sheetXml);
        $this->assertStringNotContainsString('<t>TANGAL SURAT</t>', $sheetXml);
        $this->assertStringContainsString('<t>18 Desember 2026</t>', $sheetXml);
    }

    private function buatDosen(string $nama): User
    {
        $dosen = User::factory()->create([
            'name' => $nama,
            'status_akun' => StatusAkun::Aktif,
        ]);
        $dosen->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::factory()->create([
            'user_id' => $dosen->id,
            'prodi_id' => $this->prodi->id,
        ]);

        return $dosen;
    }

    /**
     * @return array<string, mixed>
     */
    private function checklistPa(float $ipk = 3.72, int $sks = 148): array
    {
        return [
            'syarat_tidak_ada_de' => true,
            'syarat_keuangan_lunas' => true,
            'kurikulum_universitas' => true,
            'kurikulum_fakultas' => true,
            'kurikulum_prodi' => true,
            'kurikulum_peminatan' => true,
            'kurikulum_pilihan' => true,
            'kurikulum_pkl_ppl_magang' => true,
            'ipk_riil' => number_format($ipk, 2, '.', ''),
            'sks_riil' => $sks,
        ];
    }

    private function buatPengajuanMenungguPa(string $nilaiTa): Pengajuan
    {
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananYudisium->id,
            'status' => StatusPengajuan::Draf,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2210010099',
                    'prodi' => $this->prodi->nama,
                ],
                'data_form' => [
                    'dosen_pa_id' => $this->dosenPa->id,
                    'judul_skripsi' => 'Perancangan Sistem Informasi Administrasi Akademik',
                    'judul_skripsi_en' => 'Design of Academic Administration Information System',
                    'nilai_ta' => $nilaiTa,
                    'ukuran_toga' => 'L',
                    'pembimbing_nama' => $this->pembimbing->id,
                    'penguji_1_nama' => $this->penguji1->id,
                    'penguji_2_nama' => $this->penguji2->id,
                ],
            ],
        ]);

        $syaratTranskrip = app(YudisiumService::class)->persyaratanTranskripPa($this->layananYudisium);
        app(BerkasService::class)->simpanBerkasPengajuan(
            UploadedFile::fake()->create('transkrip.pdf', 120, 'application/pdf'),
            $syaratTranskrip,
            $pengajuan,
            $this->mahasiswa
        );

        app(YudisiumService::class)->daftarkanYudisium($pengajuan, $pengajuan->snapshot_data['data_form'], $this->mahasiswa);
        app(YudisiumService::class)->kirimKePa($pengajuan->fresh(['yudisium', 'layanan', 'berkas']), $this->mahasiswa);

        return $pengajuan->fresh(['yudisium', 'layanan', 'berkas']);
    }

    private function buatPengajuanMenungguKaprodi(string $nilaiTa): Pengajuan
    {
        $pengajuan = $this->buatPengajuanMenungguPa($nilaiTa);
        app(YudisiumService::class)->putusPa(
            $pengajuan->fresh(['yudisium', 'user.profilMahasiswa']),
            $this->dosenPa,
            $this->checklistPa(3.72, 148),
            true,
            'Transkrip diperiksa Dosen PA.'
        );

        return $pengajuan->fresh(['yudisium', 'layanan', 'berkas']);
    }
}
