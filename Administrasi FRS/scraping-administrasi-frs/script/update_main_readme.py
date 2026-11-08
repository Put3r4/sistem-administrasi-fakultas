with open('README.md', 'r', encoding='utf-8') as f:
    text = f.read()

# Update Status Audit
old_audit = "> **Status Audit:** 20 Layanan / Tombol Terdokumentasi Lengkap"
new_audit = "> **Status Audit:** 20 Layanan / Tombol Terdokumentasi Lengkap (100% Lengkap: 15 Layanan Publik + 5 Layanan SSO Kampus Terverifikasi via Scraping Manual)"
assert old_audit in text, "old_audit not found"
text = text.replace(old_audit, new_audit)

# Table replacements
replacements = [
    ('| **05** | [`05_Pengajuan_Surat_Permohonan_Dosen`](./05_Pengajuan_Surat_Permohonan_Dosen/README.md) | Pengajuan Surat Permohonan (Dosen) | Layanan dan Informasi | Google Form (Internal) | **TIDAK DAPAT DIAKSES** (HTTP 401: Butuh Akun `@uts.ac.id`) |',
     '| **05** | [`05_Pengajuan_Surat_Permohonan_Dosen`](./05_Pengajuan_Surat_Permohonan_Dosen/README.md) | Pengajuan Surat Permohonan (Dosen) | Layanan dan Informasi | Google Form (Internal SSO) | [TERVERIFIKASI] Dapat Diakses (Scraping Manual) |'),
    ('| **13** | [`13_Pengajuan_Plagiasi_TURNITIN`](./13_Pengajuan_Plagiasi_TURNITIN/README.md) | Pengajuan Plagiasi (TURNITIN) | Layanan dan Informasi | Google Form (Internal) | **TIDAK DAPAT DIAKSES** (HTTP 401: Butuh Akun `@uts.ac.id`) |',
     '| **13** | [`13_Pengajuan_Plagiasi_TURNITIN`](./13_Pengajuan_Plagiasi_TURNITIN/README.md) | Pengajuan Plagiasi (TURNITIN) | Layanan dan Informasi | Google Form (Internal SSO) | [TERVERIFIKASI] Dapat Diakses (Scraping Manual) |'),
    ('| **16** | [`16_Formulir_Yudisium`](./16_Formulir_Yudisium/README.md) | Formulir Yudisium | Event/Class | Google Form (Internal) | **TIDAK DAPAT DIAKSES** (HTTP 401: Butuh Akun `@uts.ac.id`) |',
     '| **16** | [`16_Formulir_Yudisium`](./16_Formulir_Yudisium/README.md) | Formulir Yudisium | Event/Class | Google Form (Internal SSO) | [TERVERIFIKASI] Dapat Diakses (Scraping Manual) |'),
    ('| **18** | [`18_Formulir_Remidial`](./18_Formulir_Remidial/README.md) | Formulir Remidial | Event/Class | Google Form (Internal) | **TIDAK DAPAT DIAKSES** (HTTP 401: Butuh Akun `@uts.ac.id`) |',
     '| **18** | [`18_Formulir_Remidial`](./18_Formulir_Remidial/README.md) | Formulir Remidial | Event/Class | Google Form (Internal SSO) | [TERVERIFIKASI] Dapat Diakses (Scraping Manual) |'),
    ('| **19** | [`19_Pendataan_Prestasi_Mahasiswa`](./19_Pendataan_Prestasi_Mahasiswa/README.md) | Pendataan Prestasi Mahasiswa | Event/Class | Google Form (Internal) | **TIDAK DAPAT DIAKSES** (HTTP 401: Butuh Akun `@uts.ac.id`) |',
     '| **19** | [`19_Pendataan_Prestasi_Mahasiswa`](./19_Pendataan_Prestasi_Mahasiswa/README.md) | Pendataan Prestasi Mahasiswa | Event/Class | Google Form (Internal SSO) | [TERVERIFIKASI] Dapat Diakses (Scraping Manual) |')
]

for old_r, new_r in replacements:
    assert old_r in text, f"Row not found: {old_r}"
    text = text.replace(old_r, new_r)

with open('README.md', 'w', encoding='utf-8') as f:
    f.write(text)

print("Updated root README.md successfully!")
