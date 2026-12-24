<?php

namespace Tests\Feature;

use App\Enums\KategoriNomorSurat;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Models\AuditLog;
use App\Models\Dokumen;
use App\Models\PenghitungNomorSurat;
use App\Models\PeriodeAkademik;
use App\Models\User;
use App\Services\PenomoranService;
use App\Services\PenomoranUlangService;
use Carbon\Carbon;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Tests\TestCase;

class PengaturanNomorAwalSuratTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $wakilDekan;

    protected User $dosen;

    protected User $mahasiswa;

    protected PeriodeAkademik $periodeAktif;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);

        $this->periodeAktif = PeriodeAkademik::factory()->aktif()->create([
            'nama' => 'Ganjil 2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2027-01-31',
        ]);

        $this->superAdmin = $this->buatPenggunaDenganPeran('Super Admin Uji', PeranKode::SuperAdmin);
        $this->adminFakultas = $this->buatPenggunaDenganPeran('Admin Fakultas Uji', PeranKode::AdminFakultas);
        $this->dekan = $this->buatPenggunaDenganPeran('Dekan FRS Uji', PeranKode::Dekan);
        $this->wakilDekan = $this->buatPenggunaDenganPeran('Wakil Dekan Uji', PeranKode::WakilDekan);
        $this->dosen = $this->buatPenggunaDenganPeran('Dosen Uji', PeranKode::Dosen);
        $this->mahasiswa = $this->buatPenggunaDenganPeran('Mahasiswa Uji', PeranKode::Mahasiswa);
    }

    public function test_matriks_otorisasi_gate_penomoran_surat_untuk_semua_peran(): void
    {
        $this->assertTrue(Gate::forUser($this->superAdmin)->allows('lihat-penomoran-surat'));
        $this->assertTrue(Gate::forUser($this->superAdmin)->allows('kelola-penomoran-surat'));

        $this->assertTrue(Gate::forUser($this->adminFakultas)->allows('lihat-penomoran-surat'));
        $this->assertFalse(Gate::forUser($this->adminFakultas)->allows('kelola-penomoran-surat'));

        $this->assertTrue(Gate::forUser($this->dekan)->allows('lihat-penomoran-surat'));
        $this->assertFalse(Gate::forUser($this->dekan)->allows('kelola-penomoran-surat'));

        $this->assertTrue(Gate::forUser($this->wakilDekan)->allows('lihat-penomoran-surat'));
        $this->assertFalse(Gate::forUser($this->wakilDekan)->allows('kelola-penomoran-surat'));

        $this->assertFalse(Gate::forUser($this->dosen)->allows('lihat-penomoran-surat'));
        $this->assertFalse(Gate::forUser($this->dosen)->allows('kelola-penomoran-surat'));

        $this->assertFalse(Gate::forUser($this->mahasiswa)->allows('lihat-penomoran-surat'));
        $this->assertFalse(Gate::forUser($this->mahasiswa)->allows('kelola-penomoran-surat'));
    }

    public function test_akses_http_berdasarkan_peran_dan_tamu(): void
    {
        $payload = [
            'tahun' => 2026,
            'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
            'nomor_terakhir' => 50,
            'alasan' => 'Penyesuaian awal dari buku agenda surat manual TU.',
            'konfirmasi' => 'KONFIRMASI',
        ];

        // Tamu diarahkan ke halaman login
        $this->put(route('dasbor.periode-akademik.penomoran.update'), $payload)
            ->assertRedirect(route('login'));

        // Hanya Super Admin dapat melihat tombol ubah nomor urut terakhir untuk seluruh 4 kategori
        $this->actingAs($this->superAdmin)
            ->get(route('dasbor.super-admin.periode-akademik', ['tab' => 'penomoran', 'tahun' => 2026]))
            ->assertOk()
            ->assertSee('Penomoran Surat')
            ->assertSee('Atur Nomor Terakhir')
            ->assertSee('Layanan Permohonan')
            ->assertSee('Peminjaman (Ruangan &amp; Inventaris Fakultas)', false)
            ->assertSee('Surat Keterangan Lulus (SKL)')
            ->assertSee('Kwitansi Pembayaran');

        // Admin Fakultas, Dekan, dan Wakil Dekan hanya lihat: dapat membuka tab tanpa tombol ubah dan ditolak 403 saat PUT
        foreach ([
            [$this->adminFakultas, 'dasbor.admin-fakultas.periode-akademik'],
            [$this->dekan, 'dasbor.dekan.periode-akademik'],
            [$this->wakilDekan, 'dasbor.wakil-dekan.periode-akademik'],
        ] as [$userHanyaLihat, $rute]) {
            $this->actingAs($userHanyaLihat)
                ->get(route($rute, ['tab' => 'penomoran', 'tahun' => 2026]))
                ->assertOk()
                ->assertSee('Penomoran Surat')
                ->assertSee('Hanya lihat')
                ->assertDontSee('Atur Nomor Terakhir');

            $this->actingAs($userHanyaLihat)
                ->put(route('dasbor.periode-akademik.penomoran.update'), $payload)
                ->assertForbidden();
        }

        // Dosen dan Mahasiswa ditolak 403
        foreach ([$this->dosen, $this->mahasiswa] as $penggunaDilarang) {
            $this->actingAs($penggunaDilarang)
                ->put(route('dasbor.periode-akademik.penomoran.update'), $payload)
                ->assertForbidden();
        }
    }

    public function test_atur_nomor_terakhir_untuk_keempat_kategori_melanjutkan_urutan_surat_berikutnya(): void
    {
        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.periode-akademik.penomoran.update'), [
                'tahun' => 2026,
                'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
                'nomor_terakhir' => 125,
                'alasan' => 'Migrasi dari buku agenda manual layanan permohonan per Desember 2026.',
                'konfirmasi' => 'KONFIRMASI',
            ])
            ->assertRedirect(route('dasbor.super-admin.periode-akademik', [
                'tahun' => 2026,
                'tab' => 'penomoran',
            ]))
            ->assertSessionHas('status');

        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.periode-akademik.penomoran.update'), [
                'tahun' => 2026,
                'kategori_nomor' => KategoriNomorSurat::Peminjaman->value,
                'nomor_terakhir' => 42,
                'alasan' => 'Migrasi dari register manual disposisi peminjaman fasilitas.',
                'konfirmasi' => 'KONFIRMASI',
            ])
            ->assertRedirect(route('dasbor.super-admin.periode-akademik', [
                'tahun' => 2026,
                'tab' => 'penomoran',
            ]));

        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.periode-akademik.penomoran.update'), [
                'tahun' => 2026,
                'kategori_nomor' => KategoriNomorSurat::Skl->value,
                'nomor_terakhir' => 7,
                'alasan' => 'Migrasi nomor urut terakhir SKL yudisium fakultas tahun 2026.',
                'konfirmasi' => 'KONFIRMASI',
            ])
            ->assertRedirect(route('dasbor.super-admin.periode-akademik', [
                'tahun' => 2026,
                'tab' => 'penomoran',
            ]));

        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.periode-akademik.penomoran.update'), [
                'tahun_akademik' => 2026,
                'kategori_nomor' => KategoriNomorSurat::Keuangan->value,
                'nomor_terakhir' => 18,
                'alasan' => 'Migrasi nomor kwitansi praktikum dan skripsi manual.',
                'konfirmasi' => 'KONFIRMASI',
            ])
            ->assertRedirect(route('dasbor.super-admin.periode-akademik', [
                'tahun' => 2026,
                'tab' => 'penomoran',
            ]));

        $this->assertDatabaseHas('penghitung_nomor_surat', [
            'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
            'tahun' => 2026,
            'nomor_terakhir' => 125,
            'nomor_awal' => 126,
        ]);
        $this->assertDatabaseHas('penghitung_nomor_surat', [
            'kategori_nomor' => KategoriNomorSurat::Peminjaman->value,
            'tahun' => 2026,
            'nomor_terakhir' => 42,
            'nomor_awal' => 43,
        ]);
        $this->assertDatabaseHas('penghitung_nomor_surat', [
            'kategori_nomor' => KategoriNomorSurat::Skl->value,
            'tahun' => 2026,
            'nomor_terakhir' => 7,
            'nomor_awal' => 8,
        ]);
        $this->assertDatabaseHas('penghitung_nomor_surat', [
            'kategori_nomor' => KategoriNomorSurat::Keuangan->value,
            'tahun' => 2026,
            'nomor_terakhir' => 18,
            'nomor_awal' => 19,
        ]);

        $penomoran = app(PenomoranService::class);
        $tgl = Carbon::create(2026, 12, 21, 10, 0, 0, 'Asia/Makassar');

        $this->assertSame('0126/UTS/FRS/SPP/XII/2026', $penomoran->alokasiNomor(KodeSurat::SPP, $tgl));
        $this->assertSame('0127/UTS/FRS/PP/XII/2026', $penomoran->alokasiNomor(KodeSurat::PP, $tgl));
        $this->assertSame('0128/UTS/FRS/OB/XII/2026', $penomoran->alokasiNomor(KodeSurat::OB, $tgl));
        $this->assertSame('0043/UTS/FRS/DISP/XII/2026', $penomoran->alokasiNomor(KodeSurat::DISP, $tgl));
        $this->assertSame(
            '0008/UTS/FRS/SKL.Ganjil.2026-2027/XII/2026',
            $penomoran->alokasiNomor(KodeSurat::SKL, $tgl, '{nomor}/UTS/FRS/SKL.Ganjil.2026-2027/{bulan_romawi}/{tahun}')
        );
        $this->assertSame('0019/UTS/FRS/PA/XII/2026', $penomoran->alokasiNomor(KodeSurat::PA, $tgl));
        $this->assertSame('0020/UTS/FRS/SR/XII/2026', $penomoran->alokasiNomor(KodeSurat::SR, $tgl));

        // Audit log mencatat alasan dan nilai lama -> baru
        $logPermohonan = AuditLog::query()
            ->where('aksi', 'set_nomor_awal_surat')
            ->where('objek_id', 'permohonan:2026')
            ->latest('id')
            ->first();

        $this->assertNotNull($logPermohonan);
        $this->assertSame($this->superAdmin->id, $logPermohonan->user_id);
        $this->assertSame(0, $logPermohonan->data['nomor_sebelumnya']);
        $this->assertSame(125, $logPermohonan->data['nomor_baru']);
        $this->assertSame(126, $logPermohonan->data['nomor_berikutnya']);
        $this->assertSame('Migrasi dari buku agenda manual layanan permohonan per Desember 2026.', $logPermohonan->data['alasan']);

        // Tab penomoran menampilkan riwayat penyesuaian dan pratinjau 4 kategori
        $this->actingAs($this->superAdmin)
            ->get(route('dasbor.super-admin.periode-akademik', ['tab' => 'penomoran', 'tahun' => 2026]))
            ->assertOk()
            ->assertSee('Migrasi dari buku agenda manual layanan permohonan per Desember 2026.')
            ->assertSee('0129/UTS/FRS/SPP/')
            ->assertSee('0009/UTS/FRS/SKL.Ganjil.2026-2027/');
    }

    public function test_koreksi_turun_diizinkan_sebelum_ada_dokumen_sistem_yang_terbit(): void
    {
        // Petugas salah ketik 1250 padahal maksudnya 125
        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.periode-akademik.penomoran.update'), [
                'tahun' => 2026,
                'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
                'nomor_terakhir' => 1250,
                'alasan' => 'Input awal nomor surat terakhir dari buku agenda manual.',
                'konfirmasi' => 'KONFIRMASI',
            ])
            ->assertRedirect();

        // Koreksi turun ke 125 sebelum ada surat terbit dari sistem
        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.periode-akademik.penomoran.update'), [
                'tahun' => 2026,
                'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
                'nomor_terakhir' => 125,
                'alasan' => 'Koreksi salah ketik angka 1250 menjadi 125 sebelum surat terbit.',
                'konfirmasi' => 'KONFIRMASI',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('penghitung_nomor_surat', [
            'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
            'tahun' => 2026,
            'nomor_terakhir' => 125,
            'nomor_awal' => 126,
        ]);

        $tgl = Carbon::create(2026, 12, 21, 11, 0, 0, 'Asia/Makassar');
        $this->assertSame('0126/UTS/FRS/SPP/XII/2026', app(PenomoranService::class)->alokasiNomor(KodeSurat::SPP, $tgl));
    }

    public function test_menolak_penurunan_dibawah_dokumen_terbit_termasuk_yang_dibatalkan_dan_izinkan_naik(): void
    {
        PenghitungNomorSurat::updateOrCreate(
            [
                'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
                'tahun' => 2026,
            ],
            [
                'kode_surat' => '',
                'nomor_terakhir' => 131,
                'nomor_awal' => 126,
            ]
        );

        // Dokumen 130 Sah dan Dokumen 131 Dibatalkan
        $this->buatDokumen(KodeSurat::SPP, KategoriNomorSurat::Permohonan, 130, 2026, StatusDokumen::Sah);
        $this->buatDokumen(KodeSurat::OB, KategoriNomorSurat::Permohonan, 131, 2026, StatusDokumen::Dibatalkan);

        // Tidak boleh turun ke 130 karena 131 sudah pernah diterbitkan sistem (meski dibatalkan)
        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.periode-akademik.penomoran.update'), [
                'tahun_akademik' => 2026,
                'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
                'nomor_terakhir' => 130,
                'alasan' => 'Mencoba menurunkan di bawah dokumen yang sudah dibatalkan.',
                'konfirmasi' => 'KONFIRMASI',
            ])
            ->assertSessionHasErrors('nomor_terakhir');

        $this->assertDatabaseHas('penghitung_nomor_surat', [
            'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
            'tahun' => 2026,
            'nomor_terakhir' => 131,
            'nomor_awal' => 126,
        ]);

        // Boleh naik ke 135 (mis. ada 4 surat darurat manual di luar sistem) tanpa mengubah nomor_awal historis
        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.periode-akademik.penomoran.update'), [
                'tahun_akademik' => 2026,
                'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
                'nomor_terakhir' => 135,
                'alasan' => 'Melompati nomor 0132 s.d. 0135 untuk surat darurat manual dekanat.',
                'konfirmasi' => 'KONFIRMASI',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('penghitung_nomor_surat', [
            'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
            'tahun' => 2026,
            'nomor_terakhir' => 135,
            'nomor_awal' => 126,
        ]);
    }

    public function test_validasi_input_pengaturan_penomoran_surat(): void
    {
        // Payload kosong memicu semua aturan wajib
        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.periode-akademik.penomoran.update'), [])
            ->assertSessionHasErrors([
                'tahun',
                'kategori_nomor',
                'nomor_terakhir',
                'alasan',
                'konfirmasi',
            ]);

        // Konfirmasi tidak persis KONFIRMASI, alasan terlalu pendek, nomor negatif, kategori tidak valid
        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.periode-akademik.penomoran.update'), [
                'tahun' => 2026,
                'kategori_nomor' => 'yudisium',
                'nomor_terakhir' => -5,
                'alasan' => 'pendek',
                'konfirmasi' => 'konfirmasi',
            ])
            ->assertSessionHasErrors([
                'kategori_nomor',
                'nomor_terakhir',
                'alasan',
                'konfirmasi',
            ]);

        // Melebihi batas maksimal 99999
        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.periode-akademik.penomoran.update'), [
                'tahun' => 2026,
                'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
                'nomor_terakhir' => 100000,
                'alasan' => 'Pengujian batas maksimal nomor urut terakhir surat.',
                'konfirmasi' => 'KONFIRMASI',
            ])
            ->assertSessionHasErrors('nomor_terakhir');
    }

    public function test_penomoran_ulang_mempertahankan_offset_nomor_awal_dan_kategori_kosong(): void
    {
        $penomoran = app(PenomoranService::class);
        $penomoran->aturNomorTerakhir(
            kategori: KategoriNomorSurat::Permohonan,
            tahunAkademik: 2026,
            nomorTerakhir: 125,
            pelaku: $this->superAdmin,
            alasan: 'Migrasi nomor surat permohonan dari buku agenda manual.'
        );
        $penomoran->aturNomorTerakhir(
            kategori: KategoriNomorSurat::Peminjaman,
            tahunAkademik: 2026,
            nomorTerakhir: 40,
            pelaku: $this->superAdmin,
            alasan: 'Migrasi nomor surat peminjaman dari buku agenda manual.'
        );

        $dok1 = $this->buatDokumen(KodeSurat::SPP, KategoriNomorSurat::Permohonan, 126, 2026, StatusDokumen::Sah, '2026-12-10 08:00:00');
        $dok2 = $this->buatDokumen(KodeSurat::OB, KategoriNomorSurat::Permohonan, 127, 2026, StatusDokumen::Sah, '2026-12-11 08:00:00');

        app(PenomoranUlangService::class)->jalankan(gambarUlangPdf: false, pelaku: $this->superAdmin);

        $this->assertSame('0126/UTS/FRS/SPP/XII/2026', $dok1->fresh()->nomor_surat);
        $this->assertSame(126, $dok1->fresh()->nomor_urut);
        $this->assertSame('0127/UTS/FRS/OB/XII/2026', $dok2->fresh()->nomor_surat);
        $this->assertSame(127, $dok2->fresh()->nomor_urut);

        $this->assertDatabaseHas('penghitung_nomor_surat', [
            'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
            'tahun' => 2026,
            'nomor_terakhir' => 127,
            'nomor_awal' => 126,
        ]);

        // Kategori peminjaman belum punya dokumen terbit namun offset 40 / nomor_awal 41 tetap terjaga
        $this->assertDatabaseHas('penghitung_nomor_surat', [
            'kategori_nomor' => KategoriNomorSurat::Peminjaman->value,
            'tahun' => 2026,
            'nomor_terakhir' => 40,
            'nomor_awal' => 41,
        ]);
    }

    public function test_tautan_pintas_penomoran_surat_tampil_pada_halaman_pengaturan_sistem(): void
    {
        $tahunBerjalan = (int) now('Asia/Makassar')->year;

        app(PenomoranService::class)->aturNomorTerakhir(
            kategori: KategoriNomorSurat::Permohonan,
            tahunAkademik: $tahunBerjalan,
            nomorTerakhir: 75,
            pelaku: $this->superAdmin,
            alasan: 'Menyesuaikan nomor surat permohonan sebelum penerapan sistem.'
        );

        $tautanTujuan = route('dasbor.super-admin.periode-akademik', [
            'tab' => 'penomoran',
            'tahun' => $tahunBerjalan,
        ]);

        $this->actingAs($this->superAdmin)
            ->get(route('dasbor.super-admin.pengaturan-sistem'))
            ->assertOk()
            ->assertSee('Penomoran Surat Dinas')
            ->assertSee('Atur Penomoran Surat')
            ->assertSee($tautanTujuan)
            ->assertSee('Berikutnya: 0076')
            ->assertSee("SKL (Tahun {$tahunBerjalan})");
    }

    public function test_pengaturan_tahun_kalender_berbeda_tidak_memengaruhi_tahun_berjalan(): void
    {
        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.periode-akademik.penomoran.update'), [
                'tahun' => 2027,
                'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
                'nomor_terakhir' => 30,
                'alasan' => 'Menyiapkan nomor awal untuk tahun kalender 2027.',
                'konfirmasi' => 'KONFIRMASI',
            ])
            ->assertRedirect(route('dasbor.super-admin.periode-akademik', [
                'tahun' => 2027,
                'tab' => 'penomoran',
            ]));

        $penomoran = app(PenomoranService::class);
        $this->assertSame(1, $penomoran->nomorUrutBerikutnya(2026, KategoriNomorSurat::Permohonan));
        $this->assertSame(31, $penomoran->nomorUrutBerikutnya(2027, KategoriNomorSurat::Permohonan));
    }

    private function buatPenggunaDenganPeran(string $nama, PeranKode $peran): User
    {
        $user = User::factory()->create(['name' => $nama]);
        $user->tetapkanPeran($peran);

        return $user;
    }

    private function buatDokumen(
        KodeSurat $kode,
        KategoriNomorSurat $kategori,
        int $nomorUrut,
        int $tahunAkademik,
        StatusDokumen $status,
        string $diterbitkanPada = '2026-12-15 10:00:00'
    ): Dokumen {
        $nomorSurat = sprintf('%04d/UTS/FRS/%s/XII/2026', $nomorUrut, $kode->value);

        return Dokumen::create([
            'uuid' => (string) Str::uuid(),
            'pengajuan_id' => null,
            'jenis_dokumen' => 'pengajuan',
            'nomor_surat' => $nomorSurat,
            'kode_surat' => $kode,
            'kategori_nomor' => $kategori,
            'nomor_urut' => $nomorUrut,
            'tahun' => 2026,
            'tahun_akademik' => $tahunAkademik,
            'token_qr' => Str::random(32),
            'hash_sha256' => hash('sha256', $nomorSurat),
            'path_berkas' => 'dokumen/uji/'.$nomorUrut.'.pdf',
            'ukuran_bita' => 128,
            'penandatangan_snapshot' => ['nama' => 'Dekan'],
            'status' => $status,
            'diterbitkan_oleh' => $this->adminFakultas->id,
            'diterbitkan_pada' => $diterbitkanPada,
        ]);
    }
}
