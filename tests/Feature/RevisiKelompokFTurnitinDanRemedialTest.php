<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\JenisJabatan;
use App\Enums\KategoriNomorSurat;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Models\Berkas;
use App\Models\BerkasProfil;
use App\Models\Dokumen;
use App\Models\JabatanDosen;
use App\Models\JadwalLayanan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PenghitungNomorSurat;
use App\Models\PeriodeAkademik;
use App\Models\PersyaratanLayanan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\PengaturanService;
use App\Services\RemedialService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class RevisiKelompokFTurnitinDanRemedialTest extends TestCase
{
    use RefreshDatabase;

    private Prodi $prodiIf;

    private Prodi $prodiTe;

    private User $mahasiswa;

    private User $kaprodiIf;

    private User $kaprodiTe;

    private User $adminFakultas;

    private User $dekan;

    private User $wakilDekan;

    private User $superAdmin;

    private User $pembimbing;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed([
            PeranSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->prodiIf = Prodi::factory()->create(['kode' => 'IF', 'nama' => 'Informatika']);
        $this->prodiTe = Prodi::factory()->create(['kode' => 'TE', 'nama' => 'Teknik Elektro']);

        $this->mahasiswa = User::factory()->create([
            'name' => 'Rizky Pratama',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2210010055',
            'prodi_id' => $this->prodiIf->id,
            'angkatan' => '2022',
            'no_wa' => '081234567855',
        ]);

        $this->kaprodiIf = $this->buatDosen('Dr. Kaprodi Informatika', $this->prodiIf, '0811111101');
        JabatanDosen::create([
            'dosen_id' => $this->kaprodiIf->id,
            'prodi_id' => $this->prodiIf->id,
            'jenis' => JenisJabatan::Kaprodi->value,
            'mulai' => now()->subMonths(6)->toDateString(),
        ]);

        $this->kaprodiTe = $this->buatDosen('Dr. Kaprodi Elektro', $this->prodiTe, '0822222202');
        JabatanDosen::create([
            'dosen_id' => $this->kaprodiTe->id,
            'prodi_id' => $this->prodiTe->id,
            'jenis' => JenisJabatan::Kaprodi->value,
            'mulai' => now()->subMonths(6)->toDateString(),
        ]);

        $this->pembimbing = $this->buatDosen('Ir. Pembimbing TA', $this->prodiIf, '0833333303');

        $this->adminFakultas = User::factory()->create(['name' => 'Admin FRS', 'status_akun' => StatusAkun::Aktif]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->dekan = User::factory()->create(['name' => 'Muhamad Hidayat, Ph.D', 'status_akun' => StatusAkun::Aktif]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
            'nama_gelar' => 'Muhamad Hidayat, Ph.D',
            'nidn' => '0803097102',
            'nip_nidn' => '0803097102',
        ]);

        $this->wakilDekan = User::factory()->create(['name' => 'Dr. Wakil Dekan FRS', 'status_akun' => StatusAkun::Aktif]);
        $this->wakilDekan->tetapkanPeran(PeranKode::WakilDekan);
        ProfilPejabat::create([
            'user_id' => $this->wakilDekan->id,
            'jabatan_struktural' => 'Wakil Dekan Fakultas Rekayasa Sistem',
            'nama_gelar' => 'Dr. Wakil Dekan FRS',
            'nidn' => '0804097203',
            'nip_nidn' => '0804097203',
        ]);

        $this->superAdmin = User::factory()->create(['name' => 'Super Admin FRS', 'status_akun' => StatusAkun::Aktif]);
        $this->superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        $periode = PeriodeAkademik::where('is_active', true)->first() ?? PeriodeAkademik::factory()->create([
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);

        foreach (['13', '17_18'] as $kode) {
            $layanan = Layanan::where('kode', $kode)->firstOrFail();
            JadwalLayanan::updateOrCreate(
                ['periode_id' => $periode->id, 'layanan_id' => $layanan->id],
                ['tanggal_buka' => now()->subDay(), 'tanggal_tutup' => now()->addMonths(3), 'is_active' => true]
            );
        }

        app(PengaturanService::class)->clearCache();
    }

    protected function tearDown(): void
    {
        app(PengaturanService::class)->clearCache();

        parent::tearDown();
    }

    public function test_f1_naskah_turnitin_hanya_menerima_word_dan_menolak_pdf(): void
    {
        $layananTurnitin = Layanan::where('kode', '13')->firstOrFail();
        $slotNaskah = PersyaratanLayanan::where('layanan_id', $layananTurnitin->id)
            ->where('kode_slot', 'turnitin_naskah')
            ->firstOrFail();

        $this->assertSame('DOC, DOCX', $slotNaskah->format_diizinkan);

        $draf = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananTurnitin->id,
            'status' => StatusPengajuan::Draf,
        ]);

        // Unggah PDF harus ditolak server
        $pdfNaskah = UploadedFile::fake()->create('naskah_skripsi.pdf', 300, 'application/pdf');
        $respPdf = $this->actingAs($this->mahasiswa)->post(
            route('berkas.unggah', ['persyaratan' => $slotNaskah->id, 'pengajuan' => $draf->id]),
            ['berkas' => $pdfNaskah]
        );
        $respPdf->assertSessionHasErrors('berkas');
        $this->assertStringContainsString(
            'Microsoft Word (.doc atau .docx)',
            (string) session('errors')->first('berkas')
        );

        // Unggah DOCX sah berhasil
        $docxNaskah = $this->buatFileDocxSah('naskah_skripsi_bab1_4.docx');
        $respDocx = $this->actingAs($this->mahasiswa)->post(
            route('berkas.unggah', ['persyaratan' => $slotNaskah->id, 'pengajuan' => $draf->id]),
            ['berkas' => $docxNaskah]
        );
        $respDocx->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('berkas', [
            'pengajuan_id' => $draf->id,
            'persyaratan_id' => $slotNaskah->id,
            'aktif' => true,
        ]);
    }

    public function test_f2_turnitin_ambang_dinamis_otomatis_tanpa_override_admin_dan_pdf_dinamis(): void
    {
        $layananTurnitin = Layanan::where('kode', '13')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananTurnitin->id,
            'status' => StatusPengajuan::Disetujui,
            'nomor_tiket' => 'FRS-2026-TRN-F201',
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2210010055',
                    'prodi' => $this->prodiIf->nama,
                ],
                'data_form' => [
                    'judul_skripsi' => 'Deteksi Plagiasi Naskah Akademik Otomatis',
                    'pembimbing_1_id' => $this->pembimbing->id,
                ],
            ],
        ]);

        // 1. Admin mencoba override status_kelolosan = LOLOS meski persentase 30% (> 25%) → tetap TIDAK LOLOS otomatis
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id), [
                'persentase_similaritas' => 30,
                'status_kelolosan' => 'LOLOS',
                'pernyataan' => 'LOLOS',
                'tanggal_pemeriksaan' => '2026-12-20',
                'laporan_turnitin' => UploadedFile::fake()->create('laporan_30.pdf', 200, 'application/pdf'),
            ])
            ->assertSessionDoesntHaveErrors();

        $hasil1 = $pengajuan->fresh()->snapshot_data['hasil_turnitin'];
        $this->assertSame(30, $hasil1['persentase_similaritas']);
        $this->assertSame(25, $hasil1['ambang_batas']);
        $this->assertSame('TIDAK LOLOS', $hasil1['status_kelolosan']);
        $this->assertSame('Revisi Minor', $hasil1['kategori']);

        // 2. Ubah ambang batas dinamis menjadi 20% via PengaturanService -> 21% wajib TIDAK LOLOS dan kategori Revisi Minor (bukan Tidak Terindikasi Plagiat)
        app(PengaturanService::class)->set('turnitin_ambang_batas_lolos', '20', $this->superAdmin->id);

        $pengajuan2 = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananTurnitin->id,
            'status' => StatusPengajuan::Disetujui,
            'nomor_tiket' => 'FRS-2026-TRN-F202',
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2210010055',
                    'prodi' => $this->prodiIf->nama,
                ],
                'data_form' => [
                    'judul_skripsi' => 'Analisis Ambang Dinamis Cek Kemiripan Turnitin',
                    'pembimbing_1_id' => $this->pembimbing->id,
                ],
            ],
        ]);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan2->id), [
                'persentase_similaritas' => 21,
                'tanggal_pemeriksaan' => '2026-12-21',
                'laporan_turnitin' => UploadedFile::fake()->create('laporan_21.pdf', 200, 'application/pdf'),
            ])
            ->assertSessionDoesntHaveErrors();

        $hasil2 = $pengajuan2->fresh()->snapshot_data['hasil_turnitin'];
        $this->assertSame(20, $hasil2['ambang_batas']);
        $this->assertSame('TIDAK LOLOS', $hasil2['status_kelolosan']);
        $this->assertSame('Revisi Minor', $hasil2['kategori']);

        // Verifikasi view PDF lampiran klasifikasi memakai ambang dinamis 20% (bukan 25% hardcoded)
        $htmlPdf = view('pdf.layanan-13-turnitin', [
            'nomor_surat' => '0001/UTS/FRS/SKT/XII/2026',
            'nama_mahasiswa' => $this->mahasiswa->name,
            'nim' => '2210010055',
            'prodi' => $this->prodiIf->nama,
            'semester' => '6',
            'angkatan' => '2022',
            'judul_skripsi' => 'Analisis Ambang Dinamis',
            'pembimbing_1_nama' => $this->pembimbing->name,
            'hasil_turnitin' => $hasil2,
            'data_form' => [],
        ])->render();

        $this->assertStringContainsString('0% - 20%', $htmlPdf);
        $this->assertStringContainsString('21% - 49%', $htmlPdf);
        $this->assertStringNotContainsString('0% - 25%', $htmlPdf);
    }

    public function test_f3_remedial_wajib_kode_mk_pratinjau_otomatis_ktm_profil_dan_rekening_mandiri_salin(): void
    {
        $layananRemedial = Layanan::where('kode', '17_18')->firstOrFail();

        // Pasang berkas KTM pada profil akun mahasiswa agar ditarik otomatis
        Storage::disk('local')->put('berkas_profil/ktm-rizky.jpg', 'dummy-ktm-image');
        $berkasKtmProfil = Berkas::create([
            'jenis' => JenisBerkas::Ktm->value,
            'versi' => 1,
            'aktif' => true,
            'path_privat' => 'berkas_profil/ktm-rizky.jpg',
            'nama_asli' => 'ktm-rizky.jpg',
            'mime' => 'image/jpeg',
            'ukuran' => 1024,
            'hash_sha256' => hash('sha256', 'dummy-ktm-image'),
            'sensitif' => true,
            'diunggah_oleh' => $this->mahasiswa->id,
        ]);
        BerkasProfil::create([
            'user_id' => $this->mahasiswa->id,
            'jenis' => JenisBerkas::Ktm->value,
            'berkas_id' => $berkasKtmProfil->id,
        ]);

        // 1. Halaman form menampilkan rekening Bank Mandiri 161-00-0766375-5 + tombol salin, KTM otomatis, formulir otomatis, dan pratinjau
        $halamanForm = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $layananRemedial->slug));

        $halamanForm->assertOk();
        $halamanForm->assertSee('161-00-0766375-5');
        $halamanForm->assertSee('Salin');
        $halamanForm->assertSee('Otomatis dari Sistem');
        $halamanForm->assertSee('Diambil Otomatis dari Profil');
        $halamanForm->assertSee('Pratinjau Formulir Remedial');
        $halamanForm->assertSee('Bukti KRS Mata Kuliah Remedial');
        $halamanForm->assertSee('KHS SIAKAD');

        // 2. Pratinjau PDF live menghasilkan PDF sah tanpa menyimpan pengajuan
        $respPratinjau = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.pratinjau', $layananRemedial->slug),
            [
                'semester_aktif' => '6',
                'rincian_mk' => [
                    ['kode' => 'IF201', 'nama' => 'Struktur Data', 'nilai_lama' => 'C', 'sks' => '3'],
                    ['kode' => 'IF204', 'nama' => 'Basis Data', 'nilai_lama' => 'D', 'sks' => '3'],
                ],
            ]
        );
        $respPratinjau->assertRedirect();
        $respPdfPratinjau = $this->actingAs($this->mahasiswa)->get($respPratinjau->headers->get('Location'));
        $respPdfPratinjau->assertOk();
        $respPdfPratinjau->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $respPdfPratinjau->getContent());

        // 3. Kode MK kosong wajib ditolak server
        $draf = $this->buatDrafRemedialDenganBerkasWajib($layananRemedial);
        $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $layananRemedial->slug, 'pengajuan' => $draf->id]),
            [
                'semester_aktif' => '6',
                'rincian_mk' => [
                    ['kode' => '', 'nama' => 'Struktur Data', 'nilai_lama' => 'C', 'sks' => '3'],
                ],
            ]
        )->assertSessionHasErrors('mata_kuliah');

        // 4. Kirim lengkap TANPA unggah manual formulir remedial maupun KTM → keduanya terisi otomatis!
        $respKirim = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $layananRemedial->slug, 'pengajuan' => $draf->id]),
            [
                'semester_aktif' => '6',
                'rincian_mk' => [
                    ['kode' => 'IF201', 'nama' => 'Struktur Data', 'nilai_lama' => 'C', 'sks' => '3'],
                    ['kode' => 'IF204', 'nama' => 'Basis Data', 'nilai_lama' => 'D', 'sks' => '3'],
                ],
            ]
        );
        $respKirim->assertRedirect(route('dasbor.mahasiswa.pengajuan.show', $draf->id));
        $respKirim->assertSessionDoesntHaveErrors();

        $pengajuan = $draf->fresh(['dokumenFormulirRemedial', 'berkasAktif.persyaratan']);
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan->status);
        $this->assertSame(6, $pengajuan->snapshot_data['data_form']['total_sks']);
        $this->assertSame(450000, $pengajuan->snapshot_data['data_form']['nominal_bayar']);
        $this->assertStringContainsString('161-00-0766375-5', (string) $pengajuan->snapshot_data['data_form']['rekening_tujuan']);

        // Formulir Pendaftaran Remedial terbit otomatis dengan QR Mahasiswa tanpa memakan nomor Permohonan
        $dokFormulir = $pengajuan->dokumenFormulirRemedial;
        $this->assertInstanceOf(Dokumen::class, $dokFormulir);
        $this->assertSame(KodeSurat::FRM, $dokFormulir->kode_surat);
        $this->assertSame(Dokumen::JENIS_FORMULIR_REMEDIAL, $dokFormulir->jenis_dokumen);
        $this->assertNull($dokFormulir->kategoriNomorEfektif());
        Storage::disk('local')->assertExists($dokFormulir->path_berkas);
        $this->assertSame(
            0,
            (int) PenghitungNomorSurat::query()->where('kategori_nomor', KategoriNomorSurat::Permohonan->value)->max('nomor_terakhir')
        );

        // Slot remedial_formulir dan remedial_ktm terisi otomatis
        $berkasFormulirSlot = $pengajuan->berkasAktif->first(fn ($b) => $b->persyaratan?->kode_slot === RemedialService::SLOT_FORMULIR);
        $berkasKtmSlot = $pengajuan->berkasAktif->first(fn ($b) => $b->persyaratan?->kode_slot === RemedialService::SLOT_KTM);
        $this->assertNotNull($berkasFormulirSlot);
        $this->assertNotNull($berkasKtmSlot);
        $this->assertSame('berkas_profil/ktm-rizky.jpg', $berkasKtmSlot->path_privat);

        // QR Mahasiswa terverifikasi sah di laman publik
        $tokenMhs = $pengajuan->snapshot_data['pengesahan_remedial']['token_qr_mahasiswa'] ?? null;
        $this->assertNotEmpty($tokenMhs);
        $this->get(route('verifikasi', $tokenMhs))
            ->assertOk()
            ->assertSee('TTD MAHASISWA FORMULIR REMEDIAL SAH');

        // Pastikan PDF Remedial tidak memuat TTD Dosen Pengampu sama sekali
        $htmlFormulir = view('pdf.formulir-remedial', app(RemedialService::class)->bangunDataViewFormulir(
            $this->mahasiswa,
            $pengajuan->snapshot_data['data_form']
        ))->render();
        $this->assertStringNotContainsString('Dosen Pengampu', $htmlFormulir);
        $this->assertStringContainsString('IF201', $htmlFormulir);
        $this->assertStringContainsString('Struktur Data', $htmlFormulir);
    }

    public function test_f4_ttd_kaprodi_atas_nama_admin_dan_hak_cabut_khusus_kaprodi(): void
    {
        $layananRemedial = Layanan::where('kode', '17_18')->firstOrFail();
        $draf = $this->buatDrafRemedialDenganBerkasWajib($layananRemedial);

        $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $layananRemedial->slug, 'pengajuan' => $draf->id]),
            [
                'semester_aktif' => '6',
                'rincian_mk' => [
                    ['kode' => 'IF301', 'nama' => 'Jaringan Komputer', 'nilai_lama' => 'B-', 'sks' => '3'],
                ],
            ]
        )->assertSessionDoesntHaveErrors();

        $pengajuan = $draf->fresh();

        // 1. Kaprodi prodi LAIN (TE) ditolak mengesahkan remedial mahasiswa IF (403)
        $this->actingAs($this->kaprodiTe)
            ->post(route('dasbor.dosen.tugas.remedial.sahkan', $pengajuan->id))
            ->assertForbidden();

        // 2. Admin Fakultas / Dekan / Wakil Dekan dapat mengesahkan a.n. Ketua Program Studi
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.remedial-sahkan', $pengajuan->id), [
                'catatan' => 'Disahkan a.n. Kaprodi karena Kaprodi sedang dinas luar.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status_remedial');

        $pengajuan->refresh()->load('dokumenFormulirRemedial');
        $pengesahanAn = $pengajuan->snapshot_data['pengesahan_remedial'] ?? [];
        $this->assertSame('disahkan', $pengesahanAn['status'] ?? null);
        $this->assertSame('atas_nama', $pengesahanAn['ttd_kaprodi_mode'] ?? null);
        $this->assertSame('a.n. Ketua Program Studi Informatika', $pengesahanAn['ttd_kaprodi_keterangan_an'] ?? null);

        $tokenKaprodiAn = $pengesahanAn['token_qr_kaprodi'] ?? null;
        $this->assertNotEmpty($tokenKaprodiAn);

        // QR a.n. Kaprodi terverifikasi sah di laman publik
        $this->get(route('verifikasi', $tokenKaprodiAn))
            ->assertOk()
            ->assertSee('PENGESAHAN KAPRODI REMEDIAL SAH')
            ->assertSee('a.n. Ketua Program Studi Informatika');

        // 3. Admin Fakultas, Wakil Dekan, maupun Kaprodi Prodi Lain TIDAK BOLEH mencabut pengesahan Kaprodi (403)
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.remedial-cabut', $pengajuan->id), [
                'alasan_pencabutan' => 'Percobaan cabut oleh admin.',
            ])
            ->assertForbidden();

        $this->actingAs($this->wakilDekan)
            ->post(route('dasbor.admin-fakultas.antrean.remedial-cabut', $pengajuan->id), [
                'alasan_pencabutan' => 'Percobaan cabut oleh wakil dekan.',
            ])
            ->assertForbidden();

        $this->actingAs($this->kaprodiTe)
            ->post(route('dasbor.dosen.tugas.remedial.cabut', $pengajuan->id), [
                'alasan_pencabutan' => 'Percobaan cabut oleh kaprodi prodi lain.',
            ])
            ->assertForbidden();

        // 4. Kaprodi prodi mahasiswa (IF) BERHAK mencabut pengesahan a.n. tersebut
        $this->actingAs($this->kaprodiIf)
            ->post(route('dasbor.dosen.tugas.remedial.cabut', $pengajuan->id), [
                'alasan_pencabutan' => 'Presensi kuliah mahasiswa kurang dari batas minimal.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $pengajuan->refresh();
        $this->assertSame('dicabut', $pengajuan->snapshot_data['pengesahan_remedial']['status'] ?? null);
        $this->assertSame(
            'Presensi kuliah mahasiswa kurang dari batas minimal.',
            $pengajuan->snapshot_data['pengesahan_remedial']['alasan_pencabutan'] ?? null
        );
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'cabut_ttd_kaprodi_remedial',
            'objek_id' => (string) $pengajuan->id,
        ]);

        // Slot persyaratan formulir ditandai Ditolak sampai disahkan ulang
        $syaratFormulir = $layananRemedial->persyaratan()->where('kode_slot', RemedialService::SLOT_FORMULIR)->firstOrFail();
        $this->assertDatabaseHas('status_persyaratan_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratFormulir->id,
            'status' => StatusPersyaratan::Ditolak->value,
        ]);

        // QR lama langsung terdeteksi DICABUT / DIBATALKAN di verifikasi publik
        $this->get(route('verifikasi', $tokenKaprodiAn))
            ->assertOk()
            ->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');

        // 5. Kaprodi prodi mahasiswa kemudian mengesahkan langsung → terbit QR baru sah, QR lama tetap dicabut
        $this->actingAs($this->kaprodiIf)
            ->post(route('dasbor.dosen.tugas.remedial.sahkan', $pengajuan->id), [
                'catatan' => 'Sudah dikonfirmasi dosen pengampu, disetujui Kaprodi.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $pengajuan->refresh();
        $pengesahanBaru = $pengajuan->snapshot_data['pengesahan_remedial'] ?? [];
        $this->assertSame('disahkan', $pengesahanBaru['status'] ?? null);
        $this->assertSame('langsung', $pengesahanBaru['ttd_kaprodi_mode'] ?? null);
        $this->assertNull($pengesahanBaru['ttd_kaprodi_keterangan_an'] ?? null);

        $tokenKaprodiBaru = $pengesahanBaru['token_qr_kaprodi'] ?? null;
        $this->assertNotEmpty($tokenKaprodiBaru);
        $this->assertNotSame($tokenKaprodiAn, $tokenKaprodiBaru);

        $this->get(route('verifikasi', $tokenKaprodiBaru))
            ->assertOk()
            ->assertSee('PENGESAHAN KAPRODI REMEDIAL SAH');
        $this->get(route('verifikasi', $tokenKaprodiAn))
            ->assertOk()
            ->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');
    }

    private function buatDosen(string $nama, Prodi $prodi, string $nidn): User
    {
        $dosen = User::factory()->create([
            'name' => $nama,
            'status_akun' => StatusAkun::Aktif,
        ]);
        $dosen->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::factory()->create([
            'user_id' => $dosen->id,
            'prodi_id' => $prodi->id,
            'nidn' => $nidn,
        ]);

        return $dosen;
    }

    private function buatFileDocxSah(string $namaFile): UploadedFile
    {
        $temp = tempnam(sys_get_temp_dir(), 'docx_test_');
        $zip = new ZipArchive;
        $zip->open($temp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Naskah Skripsi Uji Turnitin</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();
        $isi = (string) file_get_contents($temp);
        @unlink($temp);

        return UploadedFile::fake()->createWithContent($namaFile, $isi);
    }

    private function buatDrafRemedialDenganBerkasWajib(Layanan $layananRemedial): Pengajuan
    {
        $draf = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananRemedial->id,
            'status' => StatusPengajuan::Draf,
            'snapshot_data' => ['data_form' => []],
        ]);

        foreach ([RemedialService::SLOT_KRS, RemedialService::SLOT_KHS, RemedialService::SLOT_BUKTI_BAYAR] as $slotKode) {
            $syarat = $layananRemedial->persyaratan()->where('kode_slot', $slotKode)->firstOrFail();
            Berkas::create([
                'pengajuan_id' => $draf->id,
                'persyaratan_id' => $syarat->id,
                'jenis' => JenisBerkas::Persyaratan->value,
                'path_privat' => "berkas/{$slotKode}.pdf",
                'nama_asli' => "{$slotKode}.pdf",
                'mime' => 'application/pdf',
                'ukuran' => 1024,
                'hash_sha256' => hash('sha256', $slotKode),
                'diunggah_oleh' => $this->mahasiswa->id,
                'aktif' => true,
            ]);
        }

        return $draf;
    }
}
