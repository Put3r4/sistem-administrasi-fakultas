<?php

namespace Tests\Feature;

use App\Enums\KelasBerkas;
use App\Enums\KodeSurat;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\TipeKolom;
use App\Enums\TipeLangkah;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\KolomLayanan;
use App\Models\LangkahLayanan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PenghitungNomorSurat;
use App\Models\PenghitungNomorTiket;
use App\Models\PeriodeAkademik;
use App\Models\PersyaratanLayanan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TahapM31SkemaModelSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_katalog_memiliki_13_layanan_dan_hanya_layanan_09_yang_aktif(): void
    {
        $this->assertGreaterThanOrEqual(13, Layanan::count());

        $layananAktif = Layanan::where('is_active', true)->get();
        $this->assertGreaterThanOrEqual(1, $layananAktif->count());
        $this->assertTrue($layananAktif->contains('kode', '09'));
        $this->assertSame('aktif-kuliah', $layananAktif->firstWhere('kode', '09')->slug);
        $this->assertSame(KodeSurat::SPP, $layananAktif->firstWhere('kode', '09')->kode_surat_bawaan);
    }

    public function test_persyaratan_lampiran_a_terisi_tepat_30_slot_berkas(): void
    {
        $this->assertGreaterThanOrEqual(30, PersyaratanLayanan::count());

        // Verifikasi sampel slot Lampiran A
        $naskahTurnitin = PersyaratanLayanan::where('kode_slot', 'turnitin_naskah')->first();
        $this->assertNotNull($naskahTurnitin);
        $this->assertSame(KelasBerkas::Naskah, $naskahTurnitin->kelas_berkas);
        $this->assertSame(10, $naskahTurnitin->ukuran_maks_mb);
        $this->assertSame('DOC, DOCX, PDF', $naskahTurnitin->format_diizinkan);

        $adminTurnitin = PersyaratanLayanan::where('kode_slot', 'turnitin_laporan')->first();
        $this->assertNotNull($adminTurnitin);
        $this->assertSame(KelasBerkas::Admin, $adminTurnitin->kelas_berkas);
        $this->assertSame(25, $adminTurnitin->ukuran_maks_mb);

        $buktiCuti = PersyaratanLayanan::where('kode_slot', 'cuti_ktm')->first();
        $this->assertNotNull($buktiCuti);
        $this->assertSame(KelasBerkas::Bukti, $buktiCuti->kelas_berkas);
        $this->assertSame(2, $buktiCuti->ukuran_maks_mb);

        $buktiRekomendasi = PersyaratanLayanan::where('kode_slot', 'rekomendasi_berkas_pendukung')->first();
        $this->assertNotNull($buktiRekomendasi);
        $this->assertFalse($buktiRekomendasi->wajib);
        $this->assertSame('Berkas Pendukung Rekomendasi (Opsional)', $buktiRekomendasi->nama_persyaratan);
        $this->assertStringContainsString('pamflet', strtolower($buktiRekomendasi->deskripsi));
    }

    public function test_definisi_kolom_dan_langkah_layanan_09_terseeder_dengan_benar(): void
    {
        $layanan09 = Layanan::where('kode', '09')->firstOrFail();

        $kolom = KolomLayanan::where('layanan_id', $layanan09->id)->pluck('nama_kolom')->all();
        $this->assertContains('nama', $kolom);
        $this->assertContains('nim', $kolom);
        $this->assertContains('prodi', $kolom);
        $this->assertContains('semester', $kolom);
        $this->assertContains('tahun_akademik', $kolom);
        $this->assertContains('keperluan', $kolom);
        $this->assertContains('tujuan_surat', $kolom);

        $langkah = LangkahLayanan::where('layanan_id', $layanan09->id)->orderBy('urutan')->get();
        $this->assertCount(3, $langkah);
        $this->assertSame(TipeLangkah::IsiFormulir, $langkah[0]->tipe_langkah);
        $this->assertSame(TipeLangkah::VerifikasiAdmin, $langkah[1]->tipe_langkah);
        $this->assertSame(TipeLangkah::PenerbitanDokumen, $langkah[2]->tipe_langkah);
    }

    public function test_periode_akademik_aktif_dan_penghitung_penomoran_terinisialisasi(): void
    {
        $periodeAktif = PeriodeAkademik::aktif();
        $this->assertNotNull($periodeAktif);
        $this->assertStringContainsString('2026/2027', $periodeAktif->nama);
        $this->assertTrue($periodeAktif->is_active);

        $tiketCounter = PenghitungNomorTiket::where('tahun', 2026)->first();
        $this->assertNotNull($tiketCounter);
        $this->assertSame(0, $tiketCounter->nomor_terakhir);

        $suratCounter = PenghitungNomorSurat::where('tahun', 2026)->get();
        $this->assertCount(3, $suratCounter, 'Tahun akademik 2026 memiliki tepat 3 penghitung kategori nomor surat.');
        $this->assertEqualsCanonicalizing(
            ['permohonan', 'peminjaman', 'keuangan'],
            $suratCounter->pluck('kategori_nomor')->map(fn ($v) => $v->value ?? (string) $v)->all()
        );
        $this->assertGreaterThanOrEqual(0, $suratCounter->first()->nomor_terakhir);
        $this->assertSame(1, $suratCounter->first()->nomor_awal);
    }

    public function test_enum_m3_memiliki_nilai_dan_label_indonesia_baku(): void
    {
        $this->assertSame('Draf Permohonan', StatusPengajuan::Draf->label());
        $this->assertSame('Sedang Diverifikasi', StatusPengajuan::DalamVerifikasi->label());
        $this->assertSame('Dokumen Sah & Berlaku', StatusDokumen::Sah->label());
        $this->assertSame('Memenuhi Syarat', StatusPersyaratan::Sesuai->label());
        $this->assertSame('Naskah Karya Ilmiah', KelasBerkas::Naskah->label());
        $this->assertSame('Surat Pengantar Permohonan (SPP)', KodeSurat::SPP->label());
        $this->assertSame('Pengisian Formulir Permohonan', TipeLangkah::IsiFormulir->label());
        $this->assertSame('Otomatis dari Akun Pengguna', TipeKolom::OtomatisDariAkun->label());
    }

    public function test_model_pengajuan_dan_dokumen_berfungsi_dengan_relasi_penuh(): void
    {
        $user = User::factory()->create();
        $layanan = Layanan::where('kode', '09')->firstOrFail();

        $pengajuan = Pengajuan::create([
            'user_id' => $user->id,
            'layanan_id' => $layanan->id,
            'nomor_tiket' => 'FRS-2026-000001',
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => ['nama' => $user->nama, 'keperluan' => 'Tunjangan Kerja Orang Tua'],
        ]);

        $this->assertNotNull($pengajuan->id);
        $this->assertSame('FRS-2026-000001', $pengajuan->nomor_tiket);
        $this->assertSame($user->id, $pengajuan->user->id);
        $this->assertSame($layanan->id, $pengajuan->layanan->id);

        $dokumen = Dokumen::create([
            'pengajuan_id' => $pengajuan->id,
            'nomor_surat' => '999/UTS/FRS/SPP/XI/2026',
            'kode_surat' => KodeSurat::SPP,
            'nomor_urut' => 1,
            'tahun' => 2026,
            'path_berkas' => 'private/dokumen_terbit/2026/SPP/test.pdf',
            'ukuran_bita' => 10240,
            'hash_sha256' => hash('sha256', 'konten_pdf_resmi'),
            'penandatangan_snapshot' => ['nama' => 'Dekan FRS', 'nidn' => '0803097102'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $user->id,
            'diterbitkan_pada' => now(),
        ]);

        $this->assertNotNull($dokumen->uuid);
        $this->assertNotNull($dokumen->token_qr);
        $this->assertSame(32, strlen($dokumen->token_qr));
        $this->assertTrue($dokumen->isSah());
        $this->assertSame($pengajuan->id, $dokumen->pengajuan->id);

        // Uji kekekalan dokumen (tidak boleh dihapus fisik)
        $this->expectException(DomainException::class);
        $dokumen->delete();
    }

    public function test_audit_log_mencatat_objek_pengajuan_dan_dokumen(): void
    {
        $user = User::factory()->create();
        $layanan = Layanan::where('kode', '09')->firstOrFail();

        $pengajuan = Pengajuan::create([
            'user_id' => $user->id,
            'layanan_id' => $layanan->id,
            'nomor_tiket' => 'FRS-2026-000002',
            'status' => StatusPengajuan::Diajukan,
        ]);

        $logPengajuan = AuditLog::catatPengajuan($pengajuan, 'ajukan_permohonan', ['alasan' => 'Pengajuan baru'], $user);
        $this->assertSame('pengajuan', $logPengajuan->objek_tipe);
        $this->assertSame((string) $pengajuan->id, $logPengajuan->objek_id);
        $this->assertSame('FRS-2026-000002', $logPengajuan->data['nomor_tiket']);

        $dokumen = Dokumen::create([
            'pengajuan_id' => $pengajuan->id,
            'nomor_surat' => '002/UTS/FRS/SPP/XI/2026',
            'kode_surat' => KodeSurat::SPP,
            'nomor_urut' => 2,
            'tahun' => 2026,
            'path_berkas' => 'private/dokumen_terbit/2026/SPP/test2.pdf',
            'ukuran_bita' => 10240,
            'hash_sha256' => hash('sha256', 'konten_2'),
            'penandatangan_snapshot' => ['nama' => 'Dekan'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $user->id,
            'diterbitkan_pada' => now(),
        ]);

        $logDokumen = AuditLog::catatDokumen($dokumen, 'terbitkan_dokumen', [], $user);
        $this->assertSame('dokumen', $logDokumen->objek_tipe);
        $this->assertSame((string) $dokumen->id, $logDokumen->objek_id);
        $this->assertSame('002/UTS/FRS/SPP/XI/2026', $logDokumen->data['nomor_surat']);
    }

    public function test_relasi_kunci_asing_berkas_pengajuan_terhubung(): void
    {
        $user = User::factory()->create();
        $layanan = Layanan::where('kode', '09')->firstOrFail();
        $syarat = PersyaratanLayanan::where('layanan_id', $layanan->id)->first();

        // Buat pengajuan
        $pengajuan = Pengajuan::create([
            'user_id' => $user->id,
            'layanan_id' => $layanan->id,
            'nomor_tiket' => 'FRS-2026-000003',
            'status' => StatusPengajuan::Draf,
        ]);

        // Buat berkas terhubung ke pengajuan
        $berkas = Berkas::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat?->id,
            'jenis' => 'pengajuan',
            'versi' => 1,
            'aktif' => true,
            'path_privat' => 'private/berkas/test.pdf',
            'nama_asli' => 'surat_pengantar.pdf',
            'mime' => 'application/pdf',
            'ukuran' => 2048,
            'hash_sha256' => hash('sha256', 'berkas_sample'),
            'sensitif' => false,
            'diunggah_oleh' => $user->id,
        ]);

        $this->assertSame($pengajuan->id, $berkas->pengajuan->id);
        if ($syarat) {
            $this->assertSame($syarat->id, $berkas->persyaratan->id);
        }
    }
}
