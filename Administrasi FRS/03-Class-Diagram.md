# 03. Class Diagram: Sistem Administrasi Fakultas Rekayasa Sistem UTS

Versi 0.1 (Demo) · 8 November 2026 · Laravel 13

Class Diagram ini menjadi acuan struktur kode. Pembagiannya mengikuti ERD (02-ERD.md) dan alur bisnis (01-Alur-Bisnis.md):

| Diagram | Isi | Dipakai modul |
|:--|:--|:--|
| C1 Model akun dan organisasi | User, peran, profil, jabatan, relasi akademik | M2 |
| C2 Model pengajuan dan dokumen | Pengajuan, persyaratan, berkas, riwayat, persetujuan, dokumen terbit | M3 |
| C3 Model layanan khusus | Turnitin, remedial, yudisium, prestasi, ruangan, inventaris, peminjaman | M5, M6, M7 |
| C4 Service, Handler, dan Policy | Logika bisnis, strategi per layanan, otorisasi | M2, M3, M4 sampai M7 |
| C5 Enum, Notifikasi, dan Tugas Terjadwal | Nilai tetap, notifikasi lonceng, tugas harian | M2, M3, M7 |

Konvensi: nama kelas dalam Bahasa Indonesia, mengikuti nama tabel pada ERD. Model memakai Eloquent. Hanya atribut dan method penting yang ditampilkan.

Struktur folder yang disarankan:

```text
app/
  Enums/            peran, status, jenis berkas, jabatan
  Models/           semua model Eloquent
  Services/         PengajuanService, PenerbitanService, QrService, PenomoranService, PeriodeService, BerkasService, VerifikasiService
  Layanan/          LayananHandler (interface) dan implementasi per kelompok layanan
  Policies/         PengajuanPolicy, DokumenTerbitPolicy, BerkasPolicy, UserPolicy, PeriodePolicy
  Notifications/    notifikasi lonceng
  Console/Commands/ tugas harian
  Http/Requests/    Form Request per layanan
```

---

## C1. Model Akun dan Organisasi

```mermaid
classDiagram
  class User {
    +int id
    +string nama
    +string email
    +string status_akun
    +date berlaku_hingga
    +perans() Collection
    +jabatanAktif() Collection
    +punyaPeran(string kode) bool
    +punyaJabatan(JenisJabatan jenis) bool
    +aksesAktif() Collection
    +apakahAktif() bool
  }
  class Peran {
    +int id
    +string kode
    +string nama
  }
  class Prodi {
    +int id
    +string kode
    +string nama
  }
  class ProfilMahasiswa {
    +string nim
    +string angkatan
    +string tempat_lahir
    +date tanggal_lahir
    +string no_wa
    +semesterBerjalan(PeriodeAkademik p) int
  }
  class ProfilDosen {
    +string nidn
    +string gelar
    +string no_wa
  }
  class ProfilPejabat {
    +string nip_nidn
    +string jabatan_struktural
  }
  class JabatanDosen {
    +int id
    +JenisJabatan jenis
    +string nama_lab
    +date mulai
    +date berakhir
    +apakahAktif() bool
  }
  class RelasiAkademik {
    +int id
    +JenisRelasi jenis
    +date mulai
    +date berakhir
  }
  class BerkasProfil {
    +int id
    +string jenis
  }
  class AuditLog {
    +string aksi
    +string objek_tipe
    +json data
    +catat(User u, string aksi, Model objek) void
  }
  User "1" --> "0..1" ProfilMahasiswa : memiliki
  User "1" --> "0..1" ProfilDosen : memiliki
  User "1" --> "0..1" ProfilPejabat : memiliki
  User "*" --> "*" Peran : memegang
  User "1" --> "*" JabatanDosen : menjabat
  User "1" --> "*" RelasiAkademik : sebagai mahasiswa atau dosen
  User "1" --> "*" BerkasProfil : mengunggah
  User "1" --> "*" AuditLog : melakukan
  Prodi "1" --> "*" ProfilMahasiswa : menaungi
  Prodi "1" --> "*" ProfilDosen : homebase
  Prodi "1" --> "*" JabatanDosen : lingkup
```

Catatan: `aksesAktif()` mengembalikan gabungan peran dasar dan jabatan aktif, dan inilah yang dipakai Policy. Pengalih Peran hanya menyimpan pilihan tampilan di sesi (bukan hak akses).

---

## C2. Model Pengajuan dan Dokumen

```mermaid
classDiagram
  class Pengajuan {
    +uuid id
    +string nomor_tiket
    +StatusPengajuan status
    +array data
    +array snapshot_pemohon
    +datetime diajukan_pada
    +date kedaluwarsa_pada
    +layanan() JenisLayanan
    +pemohon() User
    +persyaratan() Collection
    +berkas() Collection
    +riwayat() Collection
    +persetujuan() Collection
    +dokumen() Collection
    +ubahStatus(StatusPengajuan baru, User oleh, string alasan) void
    +semuaPersyaratanSesuai() bool
    +semuaPersetujuanSelesai() bool
  }
  class JenisLayanan {
    +int id
    +string kode
    +string nama
    +ModeTtd mode_ttd
    +bool butuh_periode
    +string format_nomor
    +string template_view
    +handler() LayananHandler
    +sedangDibuka(PeriodeAkademik p) bool
  }
  class PeriodeAkademik {
    +int id
    +string tahun_akademik
    +string semester
    +date mulai
    +date selesai
    +bool aktif
    +aktifSekarang() PeriodeAkademik
  }
  class JadwalLayanan {
    +datetime buka_pada
    +datetime tutup_pada
    +apakahTerbuka(datetime waktu) bool
  }
  class PengajuanAnggota {
    +string nama
    +string nim
    +string peran
  }
  class PengajuanPersyaratan {
    +int id
    +string kode
    +string nama
    +bool wajib
    +StatusPersyaratan status
    +string alasan_terbaru
    +tandaiSesuai(User oleh) void
    +tolak(User oleh, string alasan) void
  }
  class Berkas {
    +int id
    +JenisBerkas jenis
    +int versi
    +bool aktif
    +string path_privat
    +string hash_sha256
    +bool sensitif
    +versiTerbaru() Berkas
  }
  class RiwayatStatus {
    +string dari
    +string ke
    +string jabatan_konteks
    +string alasan
    +datetime created_at
  }
  class PersetujuanJabatan {
    +int id
    +JenisJabatan jabatan
    +StatusPersetujuan status
    +string alasan
    +datetime diputuskan_pada
    +setujui(User pejabat) void
    +tolak(User pejabat, string alasan) void
  }
  class DokumenTerbit {
    +int id
    +string nomor
    +string path_pdf
    +string hash_sha256
    +string token_verifikasi
    +bool atas_nama
    +StatusDokumen status
    +string alasan_batal
    +date kedaluwarsa_pada
    +batalkan(User oleh, string alasan) void
    +urlVerifikasi() string
  }
  class VerifikasiLog {
    +datetime waktu
    +string ip_hash
    +string hasil_cocok_hash
  }
  class Pembayaran {
    +int id
    +string jenis
    +decimal nominal_diharapkan
    +decimal nominal_dibayar
    +StatusPersyaratan status
    +nominalSesuai() bool
  }
  class Penomoran {
    +int tahun
    +int urut_terakhir
  }
  Pengajuan "*" --> "1" JenisLayanan : jenis
  Pengajuan "*" --> "1" PeriodeAkademik : periode
  JenisLayanan "1" --> "*" JadwalLayanan : dijadwalkan
  PeriodeAkademik "1" --> "*" JadwalLayanan : mengatur
  JenisLayanan "1" --> "*" Penomoran : bernomor
  Pengajuan "1" --> "*" PengajuanAnggota : beranggota
  Pengajuan "1" --> "*" PengajuanPersyaratan : memiliki
  PengajuanPersyaratan "1" --> "*" Berkas : dibuktikan oleh
  Pengajuan "1" --> "*" Berkas : dilampiri
  Pengajuan "1" --> "*" RiwayatStatus : tercatat
  Pengajuan "1" --> "*" PersetujuanJabatan : membutuhkan
  Pengajuan "1" --> "*" DokumenTerbit : menghasilkan
  Pengajuan "1" --> "*" Pembayaran : dibayar
  DokumenTerbit "1" --> "*" VerifikasiLog : diverifikasi
```

---

## C3. Model Layanan Khusus

```mermaid
classDiagram
  class Pengajuan {
    +uuid id
  }
  class TurnitinCek {
    +string judul_skripsi
    +decimal skor_input
    +KategoriTurnitin kategori
    +bool skor_cocok
    +tentukanKategori() KategoriTurnitin
  }
  class RemedialItem {
    +string nama_mata_kuliah
    +string nilai_lama
    +int sks
  }
  class YudisiumData {
    +string judul_indonesia
    +string judul_inggris
    +string nilai_ta
    +string ukuran_toga
    +string pesan_kesan
  }
  class Prestasi {
    +string nama_kompetisi
    +date tanggal_kompetisi
    +string tingkat
    +string jenis
    +string capaian
  }
  class Ruangan {
    +int id
    +string nama
    +bool aktif
    +bentrok(datetime mulai, datetime selesai) bool
  }
  class BookingRuangan {
    +datetime mulai
    +datetime selesai
    +string keperluan
    +hitungSelesai(datetime mulai) datetime
  }
  class Inventaris {
    +int id
    +string kode
    +string nama
    +int total
    +int tersedia
    +kurangiStok(int jumlah) void
    +tambahStok(int jumlah) void
  }
  class Peminjaman {
    +int id
    +StatusPeminjaman status
    +date tanggal_pinjam
    +date tenggat
    +bool flag_terlambat
    +catatSerahTerima(User admin) void
    +konfirmasiPengembalian(User admin) void
    +lewatTenggat() bool
  }
  class PeminjamanItem {
    +int jumlah
    +int jumlah_kembali_layak
    +KondisiKembali kondisi_kembali
    +string keterangan
  }
  Pengajuan "1" --> "0..1" TurnitinCek : memiliki
  Pengajuan "1" --> "*" RemedialItem : memuat
  Pengajuan "1" --> "0..1" YudisiumData : memiliki
  Pengajuan "1" --> "0..1" Prestasi : memiliki
  Pengajuan "1" --> "0..1" BookingRuangan : memesan
  Ruangan "1" --> "*" BookingRuangan : dipesan
  Pengajuan "1" --> "0..1" Peminjaman : memiliki
  Peminjaman "1" --> "*" PeminjamanItem : berisi
  Inventaris "1" --> "*" PeminjamanItem : dipinjam
```

---

## C4. Service, Handler per Layanan, dan Policy

Pola yang dipilih: satu mesin pengajuan generik (`PengajuanService`) dan satu antarmuka `LayananHandler` yang diimplementasikan per kelompok layanan. Jadi 20 butir layanan tidak membutuhkan 20 alur kode terpisah. Handler hanya menyediakan aturan validasi, daftar persyaratan, template, dan aturan khusus.

```mermaid
classDiagram
  class PengajuanService {
    +buatDraf(User pemohon, JenisLayanan layanan) Pengajuan
    +ajukan(Pengajuan p) void
    +periksaPersyaratan(PengajuanPersyaratan r, User admin) void
    +tolakPersyaratan(PengajuanPersyaratan r, User admin, string alasan) void
    +unggahUlang(PengajuanPersyaratan r, UploadedFile f, User pemohon) Berkas
    +putuskanJabatan(PersetujuanJabatan j, User pejabat, bool setuju, string alasan) void
    +selesaikanJikaLengkap(Pengajuan p) void
  }
  class PenerbitanService {
    +terbitkan(Pengajuan p, User penerbit) DokumenTerbit
    +batalkan(DokumenTerbit d, User oleh, string alasan) void
  }
  class PenomoranService {
    +ambilNomor(JenisLayanan layanan) string
  }
  class QrService {
    +buatQr(string url) string
    +buatToken() string
  }
  class VerifikasiService {
    +cari(string token) DokumenTerbit
    +cocokkanBerkas(DokumenTerbit d, UploadedFile f) bool
    +catat(DokumenTerbit d, string ip, string hasil) void
  }
  class PeriodeService {
    +layananDibuka(JenisLayanan layanan) bool
    +rentangBuka(JenisLayanan layanan) string
    +hitungSemester(ProfilMahasiswa m, PeriodeAkademik p) int
  }
  class BerkasService {
    +simpan(UploadedFile f, Pengajuan p, JenisBerkas jenis, User oleh) Berkas
    +versiBaru(Berkas lama, UploadedFile f, User oleh) Berkas
    +buka(Berkas b, User peminta) Response
  }
  class LayananHandler {
    <<interface>>
    +aturan() array
    +persyaratan(Pengajuan p) array
    +jabatanPenyetuju(Pengajuan p) array
    +templateView() string
    +dataDokumen(Pengajuan p) array
    +setelahDisetujui(Pengajuan p) void
  }
  class SuratHandler
  class StatusAkademikHandler
  class TurnitinHandler
  class YudisiumHandler
  class RemedialHandler
  class PrestasiHandler
  class PeminjamanHandler
  class PengajuanPolicy {
    +lihat(User u, Pengajuan p) bool
    +ajukan(User u, JenisLayanan l) bool
    +verifikasi(User u, Pengajuan p) bool
    +putuskanJabatan(User u, PersetujuanJabatan j) bool
    +terbitkan(User u, Pengajuan p) bool
  }
  class DokumenTerbitPolicy {
    +lihat(User u, DokumenTerbit d) bool
    +batalkan(User u, DokumenTerbit d) bool
  }
  class BerkasPolicy {
    +unduh(User u, Berkas b) bool
  }
  class UserPolicy {
    +verifikasiAkun(User u, User target) bool
    +kelolaJabatan(User u) bool
  }
  class PeriodePolicy {
    +kelola(User u) bool
    +ubah(User u, PeriodeAkademik p) bool
  }
  PengajuanService ..> LayananHandler : memakai
  PengajuanService ..> PeriodeService : memakai
  PengajuanService ..> BerkasService : memakai
  PenerbitanService ..> PenomoranService : memakai
  PenerbitanService ..> QrService : memakai
  PenerbitanService ..> LayananHandler : memakai
  VerifikasiService ..> DokumenTerbit : membaca
  LayananHandler <|.. SuratHandler
  LayananHandler <|.. StatusAkademikHandler
  LayananHandler <|.. TurnitinHandler
  LayananHandler <|.. YudisiumHandler
  LayananHandler <|.. RemedialHandler
  LayananHandler <|.. PrestasiHandler
  LayananHandler <|.. PeminjamanHandler
```

Pemetaan handler ke 20 butir layanan:

| Handler | Layanan |
|:--|:--|
| SuratHandler | 05 Surat Permohonan, 06 Penelitian TA, 07 Observasi, 08 Magang, 09 Aktif Kuliah |
| StatusAkademikHandler | 10 Cuti, 11 Aktif Kembali, 12 Pindah Universitas |
| TurnitinHandler | 13 Turnitin |
| YudisiumHandler | 15 dan 16 Yudisium |
| RemedialHandler | 17 dan 18 Remedial |
| PrestasiHandler | 19 Prestasi Mahasiswa |
| PeminjamanHandler | 14 Peminjaman Ruangan, peminjaman gedung dan inventaris |
| Konten statis (tanpa handler) | 01 Visi Misi, 02 Struktur Organisasi, 03 Kalender Akademik, 20 Kontak |

Aturan otorisasi inti pada Policy:

- Keputusan akses selalu memakai `User::aksesAktif()` (gabungan peran dan jabatan aktif), bukan pilihan Pengalih Peran.
- Mahasiswa hanya melihat pengajuan miliknya. Dosen melihat pengajuannya sendiri dan tugas jabatan yang menunjuk dirinya (misalnya Kaprodi untuk mahasiswa prodinya, Dosen PA untuk mahasiswa bimbingannya).
- Admin Fakultas dan Super Admin melihat semua. Dekan dan Wakil Dekan melihat semua dan dapat menyetujui bila mode Pejabat Langsung.
- `DokumenTerbitPolicy::batalkan` hanya untuk Super Admin dan Dekan. Wakil Dekan tidak, karena memerlukan otorisasi Dekan.
- `BerkasPolicy::unduh` memeriksa kepemilikan atau peran pemeriksa, dan berkas sensitif (KTP, KK) hanya terbuka bagi Admin yang menangani dan pemilik berkas.

---

## C5. Enum, Notifikasi, dan Tugas Terjadwal

```mermaid
classDiagram
  class StatusPengajuan {
    <<enumeration>>
    Draf
    Diajukan
    DalamVerifikasi
    PerluRevisi
    Disetujui
    Diterbitkan
    Selesai
    Ditolak
    Dibatalkan
  }
  class StatusPersyaratan {
    <<enumeration>>
    Menunggu
    Sesuai
    Ditolak
  }
  class StatusPersetujuan {
    <<enumeration>>
    Menunggu
    Disetujui
    Ditolak
  }
  class StatusDokumen {
    <<enumeration>>
    Sah
    Dibatalkan
  }
  class StatusPeminjaman {
    <<enumeration>>
    Diajukan
    Disetujui
    Dipinjam
    Terlambat
    MenungguKonfirmasi
    Selesai
    SelesaiCatatan
    Ditolak
  }
  class JenisJabatan {
    <<enumeration>>
    Kaprodi
    Sekprodi
    KepalaLab
    DosenPA
    Pembimbing1
    Pembimbing2
    Dekan
    WakilDekan
  }
  class JenisRelasi {
    <<enumeration>>
    PA
    Pembimbing1
    Pembimbing2
  }
  class ModeTtd {
    <<enumeration>>
    AtasNama
    PejabatLangsung
  }
  class JenisBerkas {
    <<enumeration>>
    KTM
    KRS
    KTP
    KK
    Ijazah
    Kwitansi
    BuktiTransfer
    Naskah
    LaporanTurnitin
    Lainnya
  }
  class KategoriTurnitin {
    <<enumeration>>
    TidakTerindikasi
    RevisiMinor
    RevisiMayor
    RevisiTotal
  }
  class KondisiKembali {
    <<enumeration>>
    Lengkap
    Rusak
    KomponenHilang
    Hilang
  }
  class NotifikasiBase {
    <<abstract>>
    +via() array
    +toDatabase(User penerima) array
  }
  class PengajuanDiajukan
  class PerluRevisi
  class PersetujuanDiminta
  class DokumenDiterbitkan
  class AkunPerluVerifikasi
  class PeminjamanTerlambat
  class TandaiPeminjamanTerlambat {
    <<command>>
    +handle() void
  }
  class TandaiArsipKedaluwarsa {
    <<command>>
    +handle() void
  }
  class TutupLayananOtomatis {
    <<command>>
    +handle() void
  }
  NotifikasiBase <|-- PengajuanDiajukan
  NotifikasiBase <|-- PerluRevisi
  NotifikasiBase <|-- PersetujuanDiminta
  NotifikasiBase <|-- DokumenDiterbitkan
  NotifikasiBase <|-- AkunPerluVerifikasi
  NotifikasiBase <|-- PeminjamanTerlambat
  TandaiPeminjamanTerlambat ..> PeminjamanTerlambat : mengirim
```

Pemicu notifikasi (semua lewat tabel `notifications`, tampil di ikon lonceng, tanpa email atau WhatsApp):

| Notifikasi | Penerima | Pemicu |
|:--|:--|:--|
| AkunPerluVerifikasi | Super Admin | Pendaftaran baru |
| PengajuanDiajukan | Admin Fakultas | Pengajuan diajukan atau diajukan ulang |
| PerluRevisi | Pemohon | Ada persyaratan ditolak, dengan alasan terbaru |
| PersetujuanDiminta | Pejabat atau Dosen berjabatan | Persetujuan jabatan dibuat |
| DokumenDiterbitkan | Pemohon, Dekan, Wakil Dekan | Dokumen terbit |
| PeminjamanTerlambat | Pemohon dan Admin | Tugas harian menemukan peminjaman lewat tenggat |

Tugas terjadwal (scheduler Laravel, harian, zona waktu WITA):

- `TandaiPeminjamanTerlambat`: menandai peminjaman yang lewat tenggat tanpa pengembalian tercatat.
- `TandaiArsipKedaluwarsa`: menandai pengajuan dan dokumen yang melewati 3 tahun untuk ditinjau Super Admin.
- `TutupLayananOtomatis`: menyinkronkan status buka atau tutup layanan dengan jadwal pada Periode Akademik.

---

## Catatan Implementasi yang Perlu Dijaga

- Seluruh perubahan status lewat `Pengajuan::ubahStatus()` agar riwayat, audit log, dan notifikasi selalu tercatat.
- Penomoran dan stok inventaris memakai transaksi basis data dengan penguncian baris.
- Penentuan layanan dibuka atau tutup selalu lewat `PeriodeService`, tidak diperiksa langsung di controller.
- Controller tipis: validasi lewat Form Request per layanan, otorisasi lewat Policy, logika lewat Service dan Handler.
- Paket pihak ketiga (QR, PDF, Excel) dibungkus di Service agar mudah diganti, dan kompatibilitasnya dengan Laravel 13 dicek saat instalasi.
