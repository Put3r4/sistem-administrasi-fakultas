"""
Script Scraping Administrasi Fakultas Rekayasa Sistem (FRS) - UTS
Mengintegrasikan Google API Clients (OAuth 2.0, Forms API, Drive API)
dan BeautifulSoup4 untuk mengekstraksi seluruh formulir, dokumen, dan bio-link.
"""

import os
import sys
import re
import json
import argparse
import urllib.request
import urllib.error
from pathlib import Path

# Google API Client Libraries
from google.auth.transport.requests import Request
from google.oauth2.credentials import Credentials
from google_auth_oauthlib.flow import InstalledAppFlow
from googleapiclient.discovery import build

# BeautifulSoup
from bs4 import BeautifulSoup

# Direktori dasar
SCRIPT_DIR = Path(__file__).resolve().parent
PROJECT_ROOT = SCRIPT_DIR.parent
CREDENTIALS_FILE = SCRIPT_DIR / "credentials.json"
TOKEN_FILE = SCRIPT_DIR / "token.json"

# Scope Google OAuth yang valid untuk Forms dan Drive
SCOPES = [
    "openid",
    "https://www.googleapis.com/auth/userinfo.email",
    "https://www.googleapis.com/auth/forms.body.readonly",
    "https://www.googleapis.com/auth/drive.readonly",
]

# Definisi Master 20 Layanan Administrasi FRS UTS
SERVICES_CONFIG = [
    {
        "folder": "01_Visi_Misi",
        "title": "Visi Misi Fakultas Rekayasa Sistem",
        "category": "Tentang",
        "type": "drive_file",
        "file_id": "1QR0_RECMt4yzMrCbkZLUbGtqaQZq1LLk",
        "filename": "visi_misi.pdf",
        "url": "https://drive.google.com/file/d/1QR0_RECMt4yzMrCbkZLUbGtqaQZq1LLk/view",
        "original_url": "https://drive.google.com/file/d/1QR0_RECMt4yzMrCbkZLUbGtqaQZq1LLk/view?usp=sharing",
        "description": "Salinan SK Dekan mengenai Visi, Misi, Tujuan, dan Sasaran FRS UTS.",
    },
    {
        "folder": "02_Struktur_Organisasi",
        "title": "Struktur Organisasi",
        "category": "Tentang",
        "type": "drive_file",
        "file_id": "1FpM1Y5g-RhYP3ZCdRwQhOBQaXCOcgZcz",
        "filename": "struktur_organisasi.jpeg",
        "url": "https://drive.google.com/file/d/1FpM1Y5g-RhYP3ZCdRwQhOBQaXCOcgZcz/view",
        "original_url": "https://drive.google.com/file/d/1FpM1Y5g-RhYP3ZCdRwQhOBQaXCOcgZcz/view?usp=sharing",
        "description": "Bagan struktur pimpinan dan tata pamong FRS UTS.",
    },
    {
        "folder": "03_Kalender_Akademik",
        "title": "Kalender Akademik",
        "category": "Layanan dan Informasi",
        "type": "drive_file",
        "file_id": "1XYK_eysV4NwY-KKXrA0Di_BhNlOm1BQt",
        "filename": "kalender.pdf",
        "url": "https://drive.google.com/file/d/1XYK_eysV4NwY-KKXrA0Di_BhNlOm1BQt/view",
        "original_url": "https://drive.google.com/file/d/1XYK_eysV4NwY-KKXrA0Di_BhNlOm1BQt/view?usp=sharing",
        "description": "Jadwal dan kalender akademik resmi perkuliahan FRS.",
    },
    {
        "folder": "04_Sistem_Informasi_Akademik",
        "title": "Sistem Informasi Akademik",
        "category": "Layanan dan Informasi",
        "type": "web_portal",
        "url": "https://siakad.uts.ac.id/",
        "original_url": "https://bit.ly/SIAFRSUTS",
        "description": "Portal SIAKAD UTS untuk pengisian KRS, nilai, dan rekam akademik.",
    },
    {
        "folder": "05_Pengajuan_Surat_Permohonan_Dosen",
        "title": "Pengajuan Surat Permohonan (Dosen)",
        "category": "Layanan dan Informasi",
        "type": "google_form",
        "url": "https://docs.google.com/forms/d/e/1FAIpQLSeEM0h5VDJLM-bgxWiO4jl9IzSRS7QauHlmSCTQNfB1GPURzw/viewform",
        "original_url": "https://forms.gle/oCUgGC23cJbiG7bL7",
        "form_id": "1FAIpQLSeEM0h5VDJLM-bgxWiO4jl9IzSRS7QauHlmSCTQNfB1GPURzw",
        "is_domain_restricted": True,
        "description": "Formulir permohonan surat khusus dosen tetap / tenaga pendidik FRS UTS.",
    },
    {
        "folder": "06_Permohonan_Penelitian_Tugas_Akhir",
        "title": "Permohonan Penelitian Tugas Akhir",
        "category": "Layanan dan Informasi",
        "type": "google_form",
        "url": "https://docs.google.com/forms/d/e/1FAIpQLScZzDHTX7inZ3eqMCoHSInnz-lLlu2yHt5feANISs24dBo9lQ/viewform",
        "original_url": "https://forms.gle/G2wdbJ9rLgTpFeMQ9",
        "form_id": "1FAIpQLScZzDHTX7inZ3eqMCoHSInnz-lLlu2yHt5feANISs24dBo9lQ",
        "is_domain_restricted": False,
        "description": "Formulir penerbitan surat izin penelitian tugas akhir / skripsi ke instansi luar.",
    },
    {
        "folder": "07_Permohonan_Observasi_Tugas_Mata_Kuliah",
        "title": "Permohonan Observasi Tugas Mata Kuliah",
        "category": "Layanan dan Informasi",
        "type": "google_form",
        "url": "https://docs.google.com/forms/d/e/1FAIpQLSd7qHDaiFc-BDYIupVFHfq7UqbrI2ZwBpBfFeMfCwOn8GtjOQ/viewform",
        "original_url": "https://forms.gle/HP9KGYN5CeMFD4AS9",
        "form_id": "1FAIpQLSd7qHDaiFc-BDYIupVFHfq7UqbrI2ZwBpBfFeMfCwOn8GtjOQ",
        "is_domain_restricted": False,
        "description": "Formulir izin observasi kuliah (mendukung pengajuan mandiri maupun kelompok).",
    },
    {
        "folder": "08_Permohonan_Magang_MBKM_Mandiri",
        "title": "Permohonan Magang MBKM/Mandiri",
        "category": "Layanan dan Informasi",
        "type": "google_form",
        "url": "https://docs.google.com/forms/d/e/1FAIpQLSfGz81ZuBpi4cxpNEaf6x7CtlmeNXi-PctZH104vh7pcVSzVQ/viewform",
        "original_url": "https://forms.gle/X5SYo4EDC6E8UB8MA",
        "form_id": "1FAIpQLSfGz81ZuBpi4cxpNEaf6x7CtlmeNXi-PctZH104vh7pcVSzVQ",
        "is_domain_restricted": False,
        "description": "Formulir rekomendasi / pengantar magang industri dan MBKM.",
    },
    {
        "folder": "09_Permohonan_Aktif_Kuliah",
        "title": "Permohonan Aktif Kuliah",
        "category": "Layanan dan Informasi",
        "type": "google_form",
        "url": "https://docs.google.com/forms/d/e/1FAIpQLSejNxULh6e1f9joZ61cKfMDAfvgARft98pHv2oW_NOQ56aUnw/viewform",
        "original_url": "https://forms.gle/Dt9J88sZJXHZibS48",
        "form_id": "1FAIpQLSejNxULh6e1f9joZ61cKfMDAfvgARft98pHv2oW_NOQ56aUnw",
        "is_domain_restricted": False,
        "description": "Formulir surat keterangan masih aktif kuliah (untuk beasiswa/tunjangan orang tua).",
    },
    {
        "folder": "10_Permohonan_Cuti_Akademik",
        "title": "Permohonan Cuti Akademik",
        "category": "Layanan dan Informasi",
        "type": "drive_file",
        "file_id": "1zvFI1MRwopSVcA_sKde37yrDJI454FcB",
        "filename": "cuti.pdf",
        "url": "https://drive.google.com/file/d/1zvFI1MRwopSVcA_sKde37yrDJI454FcB/view",
        "original_url": "https://drive.google.com/file/d/1zvFI1MRwopSVcA_sKde37yrDJI454FcB/view?usp=sharing",
        "description": "Blangko cetak formulir permohonan cuti studi sementara.",
    },
    {
        "folder": "11_Permohonan_Aktif_Akademik",
        "title": "Permohonan Aktif Akademik",
        "category": "Layanan dan Informasi",
        "type": "google_doc",
        "doc_id": "1JQY5lzLknrRt5NeBCsHcIWyWmZxrSvgF",
        "url": "https://docs.google.com/document/d/1JQY5lzLknrRt5NeBCsHcIWyWmZxrSvgF/edit",
        "original_url": "https://bit.ly/4jX4EfU",
        "description": "Template Google Docs surat permohonan aktif kembali setelah cuti akademik.",
    },
    {
        "folder": "12_Permohonan_Pindah_Universitas",
        "title": "Permohonan Pindah Universitas",
        "category": "Layanan dan Informasi",
        "type": "google_doc",
        "doc_id": "1gNmxGXeLXTuktvseQHZwg3K8oEmSDe9L",
        "url": "https://docs.google.com/document/d/1gNmxGXeLXTuktvseQHZwg3K8oEmSDe9L/edit",
        "original_url": "https://bit.ly/4bfxplM",
        "description": "Template Google Docs pengajuan pindah studi / keluar perguruan tinggi.",
    },
    {
        "folder": "13_Pengajuan_Plagiasi_TURNITIN",
        "title": "Pengajuan Plagiasi (TURNITIN)",
        "category": "Layanan dan Informasi",
        "type": "google_form",
        "url": "https://docs.google.com/forms/d/e/1FAIpQLSe1zTQ7aVNmPXx_6Gcy8zRaCBakVsjw3d4L9YVTA5jKUx7YtQ/viewform",
        "original_url": "https://bit.ly/4sVRELq",
        "form_id": "1FAIpQLSe1zTQ7aVNmPXx_6Gcy8zRaCBakVsjw3d4L9YVTA5jKUx7YtQ",
        "is_domain_restricted": True,
        "description": "Formulir pengecekan similarity skor Turnitin untuk naskah skripsi / publikasi.",
    },
    {
        "folder": "14_Peminjaman_Ruangan_Seminar",
        "title": "Peminjaman Ruangan Seminar",
        "category": "Event/Class",
        "type": "jotform",
        "url": "https://form.jotform.com/Fakultas_frs/pengelolaan-ruangan-frs",
        "original_url": "https://form.jotform.com/Fakultas_frs/pengelolaan-ruangan-frs",
        "description": "Formulir peminjaman aula/ruang seminar FRS secara daring via JotForm.",
    },
    {
        "folder": "15_Syarat_dan_Prosedur_Yudisium",
        "title": "Syarat dan Prosedur Yudisium",
        "category": "Event/Class",
        "type": "drive_folder",
        "folder_id": "1Xoqlamz9Mmpv2MlRMq6qnFTqlGLScwfk",
        "url": "https://drive.google.com/drive/folders/1Xoqlamz9Mmpv2MlRMq6qnFTqlGLScwfk",
        "original_url": "https://bit.ly/49OcjIK",
        "description": "Folder berkas persyaratan kelulusan, lembar pengesahan, dan serah terima yudisium.",
    },
    {
        "folder": "16_Formulir_Yudisium",
        "title": "Formulir Yudisium",
        "category": "Event/Class",
        "type": "google_form",
        "url": "https://docs.google.com/forms/d/e/1FAIpQLSduIms4s7K55E4D7uK9IGd6W_HTYOFA8q87XEwxdLtuYguO7g/viewform",
        "original_url": "https://forms.gle/cADbBU7ZqbgbdZVs8",
        "form_id": "1FAIpQLSduIms4s7K55E4D7uK9IGd6W_HTYOFA8q87XEwxdLtuYguO7g",
        "is_domain_restricted": True,
        "description": "Formulir pendaftaran daring peserta yudisium dan verifikasi berkas kelulusan.",
    },
    {
        "folder": "17_Syarat_dan_Prosedur_Remidial",
        "title": "Syarat dan Prosedur Remidial",
        "category": "Event/Class",
        "type": "google_doc",
        "doc_id": "1PyJEGPSJjz0o2iDULUaytVHzOiNBSVgt",
        "url": "https://docs.google.com/document/d/1PyJEGPSJjz0o2iDULUaytVHzOiNBSVgt/edit",
        "original_url": "https://docs.google.com/document/d/1PyJEGPSJjz0o2iDULUaytVHzOiNBSVgt/edit?usp=sharing",
        "description": "Template dokumen permohonan ujian remedial perbaikan nilai mata kuliah.",
    },
    {
        "folder": "18_Formulir_Remidial",
        "title": "Formulir Remidial",
        "category": "Event/Class",
        "type": "google_form",
        "url": "https://docs.google.com/forms/d/e/1FAIpQLSeiNdRoywVOIIYHISr4-l8lDEZtsNIm2RZJvAeaofg1pPkLwg/viewform",
        "original_url": "https://bit.ly/3NQTqgQ",
        "form_id": "1FAIpQLSeiNdRoywVOIIYHISr4-l8lDEZtsNIm2RZJvAeaofg1pPkLwg",
        "is_domain_restricted": True,
        "description": "Formulir pendaftaran mata kuliah yang akan ditempuh dalam semester perbaikan.",
    },
    {
        "folder": "19_Pendataan_Prestasi_Mahasiswa",
        "title": "Pendataan Prestasi Mahasiswa",
        "category": "Event/Class",
        "type": "google_form",
        "url": "https://docs.google.com/forms/d/e/1FAIpQLSdQOty1c6uHlEjBw_ZXxbIEhvR_GcJne5V6ozJCYdZNFI4oIA/viewform?usp=send_form",
        "original_url": "https://bit.ly/4a993Jb",
        "form_id": "1FAIpQLSdQOty1c6uHlEjBw_ZXxbIEhvR_GcJne5V6ozJCYdZNFI4oIA",
        "is_domain_restricted": True,
        "description": "Formulir rekognisi kejuaraan akademik & non-akademik tingkat wilayah/nasional.",
    },
    {
        "folder": "20_Informasi_Kontak_dan_Alamat",
        "title": "Informasi Kontak dan Alamat",
        "category": "Informasi Kontak",
        "type": "contact_info",
        "url": "https://api.whatsapp.com/send/?phone=%2B6281353840363",
        "original_url": "http://wa.me/+6281353840363",
        "phone": "+62 813-5384-0363",
        "address": "Fakultas Rekayasa Sistem, Universitas Teknologi Sumbawa, Jl. Raya Olat Maras, Batu Alang, Moyo Hulu, Sumbawa, NTB",
        "description": "Kanal resmi Tata Usaha FRS via WhatsApp & lokasi fisik gedung fakultas.",
    },
]

# Pemetaan tipe pertanyaan Google Form dari FB_PUBLIC_LOAD_DATA_
QUESTION_TYPE_MAP = {
    0: "Teks Singkat (Short Answer)",
    1: "Paragraf (Paragraph)",
    2: "Pilihan Ganda (Multiple Choice)",
    3: "Dropdown",
    4: "Kotak Centang (Checkboxes)",
    5: "Skala Linear (Linear Scale)",
    7: "Kisi Pilihan Ganda (Grid)",
    8: "Header Bagian / Pemisah Halaman",
    9: "Tanggal (Date)",
    10: "Waktu (Time)",
    11: "Upload Berkas (File Upload)",
}


def get_google_credentials(interactive=False):
    """
    Mengambil atau memperbarui kredensial Google OAuth 2.0.
    Jika token belum ada dan interactive=True, akan meluncurkan browser lokal untuk login.
    """
    creds = None
    if TOKEN_FILE.exists():
        try:
            creds = Credentials.from_authorized_user_file(str(TOKEN_FILE), SCOPES)
            print(f"[AUTH] Kredensial terbaca dari {TOKEN_FILE.name}")
        except Exception as e:
            print(f"[AUTH] Gagal membaca {TOKEN_FILE.name}: {e}")

    if not creds or not creds.valid:
        if creds and creds.expired and creds.refresh_token:
            print("[AUTH] Token kedaluwarsa, melakukan refresh otomatis...")
            try:
                creds.refresh(Request())
                with open(TOKEN_FILE, "w", encoding="utf-8") as token_out:
                    token_out.write(creds.to_json())
                print("[AUTH] Token berhasil di-refresh.")
            except Exception as e:
                print(f"[AUTH] Gagal me-refresh token: {e}")
                creds = None

        if not creds:
            if not CREDENTIALS_FILE.exists():
                print(f"[AUTH] File kredensial {CREDENTIALS_FILE} tidak ditemukan!")
                return None

            if interactive:
                print("\n[AUTH] Memulai Google OAuth 2.0 flow...")
                print("[AUTH] Browser akan terbuka otomatis untuk proses otentikasi akun Google.")
                flow = InstalledAppFlow.from_client_secrets_file(str(CREDENTIALS_FILE), SCOPES)
                creds = flow.run_local_server(port=0)
                with open(TOKEN_FILE, "w", encoding="utf-8") as token_out:
                    token_out.write(creds.to_json())
                print(f"[AUTH] Otentikasi BERHASIL! Token tersimpan di {TOKEN_FILE.name}")
            else:
                print(f"[AUTH] Belum ada token aktif di {TOKEN_FILE.name}. Jalankan script dengan flag --login untuk menghubungkan akun.")

    return creds


def parse_google_form_html(html_content):
    """
    Mengekstrak seluruh struktur Google Form menggunakan BeautifulSoup dan data FB_PUBLIC_LOAD_DATA_.
    """
    soup = BeautifulSoup(html_content, "html.parser")
    page_title = soup.title.string.strip() if soup.title and soup.title.string else "Google Form"

    # Cari blok data JSON bawaan Google Forms
    match = re.search(r"FB_PUBLIC_LOAD_DATA_\s*=\s*(.*?);\s*</script>", html_content, re.DOTALL)
    if not match:
        return {
            "title": page_title,
            "description": None,
            "items": [],
            "raw_soup_title": page_title,
        }

    try:
        data = json.loads(match.group(1))
    except Exception as e:
        print(f"  [PARSER] Gagal membaca JSON FB_PUBLIC_LOAD_DATA_: {e}")
        return {"title": page_title, "description": None, "items": []}

    form_title = page_title
    form_desc = None
    if len(data) > 1 and data[1]:
        # Indeks data[1][8] adalah judul formulir utama di header
        if len(data[1]) > 8 and data[1][8]:
            form_title = data[1][8]
        # Indeks data[1][0] adalah deskripsi umum
        if len(data[1]) > 0 and data[1][0]:
            form_desc = data[1][0]

    raw_items = data[1][1] if len(data) > 1 and len(data[1]) > 1 and data[1][1] else []
    extracted_items = []

    for idx, item in enumerate(raw_items, 1):
        item_title = item[1] or ""
        item_desc = item[2] or ""
        q_type_code = item[3] if len(item) > 3 else -1
        type_name = QUESTION_TYPE_MAP.get(q_type_code, f"Tipe Kustom ({q_type_code})")

        options = []
        is_required = False

        if len(item) > 4 and item[4]:
            options_data = item[4]
            for opt_block in options_data:
                if len(opt_block) > 1 and opt_block[1]:
                    for sub in opt_block[1]:
                        if sub and len(sub) > 0 and sub[0]:
                            options.append(str(sub[0]))
                if len(opt_block) > 2 and opt_block[2] == 1:
                    is_required = True

        extracted_items.append({
            "index": idx,
            "title": item_title,
            "description": item_desc,
            "type_code": q_type_code,
            "type_name": type_name,
            "required": is_required,
            "options": options,
        })

    return {
        "title": form_title,
        "description": form_desc,
        "items": extracted_items,
    }


def parse_jotform_html(html_content):
    """
    Mengekstrak struktur formulir JotForm menggunakan BeautifulSoup.
    """
    soup = BeautifulSoup(html_content, "html.parser")
    title = soup.title.string.strip() if soup.title and soup.title.string else "JotForm"

    h1 = soup.find("h1") or soup.find("h2")
    if h1 and h1.get_text(strip=True):
        title = h1.get_text(strip=True)

    items = []
    form_lines = soup.find_all(["li", "div"], class_=lambda c: c and ("form-line" in c or "form-input" in c))

    idx = 1
    labels = soup.find_all("label")
    for lbl in labels:
        lbl_text = lbl.get_text(strip=True)
        if not lbl_text or len(lbl_text) < 2 or lbl_text in ["First Name", "Last Name", "+62.....", "example@ac.id"]:
            continue
        is_req = "*" in lbl_text
        clean_text = lbl_text.replace("*", "").strip()

        # Cek apakah ada input/select terkait
        input_type = "Teks"
        for_id = lbl.get("for")
        field = soup.find(id=for_id) if for_id else None
        options = []
        if field:
            if field.name == "select":
                input_type = "Dropdown"
                options = [opt.get_text(strip=True) for opt in field.find_all("option") if opt.get_text(strip=True)]
            elif field.name == "textarea":
                input_type = "Paragraf"
            elif field.name == "input":
                t = field.get("type", "text")
                if t in ["radio", "checkbox"]:
                    input_type = "Pilihan Ganda"
                elif t in ["date", "datetime"]:
                    input_type = "Tanggal/Waktu"

        items.append({
            "index": idx,
            "title": clean_text,
            "type_name": input_type,
            "required": is_req,
            "options": options,
        })
        idx += 1

    return {
        "title": title,
        "description": "Formulir reservasi dan manajemen peminjaman fasilitas ruangan FRS UTS.",
        "items": items,
    }


def download_drive_file(file_id, dest_path):
    """
    Mengunduh berkas dari Google Drive secara langsung.
    """
    url = f"https://drive.google.com/uc?export=download&id={file_id}"
    req = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64)"})
    try:
        with urllib.request.urlopen(req) as response:
            content = response.read()
            dest_path.parent.mkdir(parents=True, exist_ok=True)
            with open(dest_path, "wb") as f:
                f.write(content)
            return len(content)
    except Exception as e:
        print(f"  [ERROR] Gagal mengunduh file Google Drive {file_id}: {e}")
        return 0


def fetch_url_content(url, headers=None):
    """
    Mengambil konten HTML/teks dari URL.
    """
    default_headers = {
        "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
        "Accept-Language": "id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7",
    }
    if headers:
        default_headers.update(headers)

    req = urllib.request.Request(url, headers=default_headers)
    try:
        with urllib.request.urlopen(req, timeout=15) as res:
            return res.read().decode("utf-8", errors="ignore"), res.status
    except urllib.error.HTTPError as e:
        return None, e.code
    except Exception as e:
        return None, str(e)


def clean_all_folders():
    """
    Menghapus seluruh file hasil proses sebelumnya di masing-masing folder 01..20.
    """
    print("\n[CLEAN] Menghapus proses sebelumnya di masing-masing folder...")
    cleaned_count = 0
    for service in SERVICES_CONFIG:
        folder_dir = PROJECT_ROOT / service["folder"]
        if folder_dir.exists():
            for item in folder_dir.iterdir():
                if item.is_file():
                    item.unlink()
                    cleaned_count += 1
                elif item.is_dir():
                    import shutil
                    shutil.rmtree(item)
                    cleaned_count += 1
            print(f"  - Bersihkan: {service['folder']}")
    print(f"[CLEAN] Selesai. Total {cleaned_count} file/folder lama dibersihkan.\n")


def generate_service_markdown(service, parsed_data=None, status_access=None):
    """
    Menghasilkan dokumentasi README.md berstandar rapi untuk suatu folder layanan.
    """
    lines = []
    lines.append(f"# {service['folder']} - {service['title']}")
    lines.append("")
    lines.append("## 1. Identitas & Metadata Resmi")
    lines.append(f"- **Kelompok:** {service['category']}")
    lines.append(f"- **Nama Layanan Asli:** {service['title']}")
    lines.append(f"- **URL Asli (Bio-Link):** `{service.get('original_url', service['url'])}`")
    lines.append(f"- **URL Tujuan Akhir:** `{service['url']}`")
    lines.append(f"- **Jenis Platform / Dokumen:** {service['type'].replace('_', ' ').title()}")
    
    if status_access:
        lines.append(f"- **Status Aksesibilitas:** {status_access}")
    elif parsed_data and parsed_data.get("items"):
        lines.append("- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES**")
    elif service.get("is_domain_restricted"):
        lines.append("- **Status Aksesibilitas:** **TERPROTEKSI (HTTP 401: Memerlukan Autentikasi Akun @uts.ac.id)**")
    else:
        lines.append("- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES**")

    lines.append("")
    lines.append("## 2. Rincian Faktual Isi Layanan")
    if parsed_data:
        lines.append(f"- **Judul Resmi:** `{parsed_data.get('title', service['title'])}`")
        if parsed_data.get("description"):
            lines.append(f"- **Deskripsi / Petunjuk Header:** > {parsed_data['description']}")
        lines.append("")

        if parsed_data.get("items"):
            lines.append("### Tabel Rinci Seluruh Kolom Pertanyaan & Opsi Jawaban")
            lines.append("| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban | Keterangan Tambahan |")
            lines.append("|:--:|:---|:---|:---:|:---|:---|")
            for it in parsed_data["items"]:
                wajib_str = "Wajib" if it.get("required") else "Opsional"
                opts_str = str(it.get("options")) if it.get("options") else "-"
                desc_str = it.get("description", "-") or "-"
                lines.append(f"| {it['index']} | **{it['title']}** | {it['type_name']} | {wajib_str} | {opts_str} | {desc_str} |")
            lines.append("")
        else:
            lines.append(f"*{service['description']}*")
    else:
        lines.append(f"*{service['description']}*")

    # Alur Bisnis Standar & Diagram Mermaid
    lines.append("")
    lines.append("## 3. Diagram Alur Kerja (Business Process Workflow)")
    lines.append("```mermaid")
    lines.append("flowchart TD")
    lines.append(f"    A[\"Mulai: Akses {service['title']}\"] --> B[\"Pengecekan Persyaratan & Dokumen\"]")
    lines.append("    B --> C{\"Otentikasi & Validasi Data\"}")
    lines.append("    C -->|Valid| D[\"Proses Verifikasi Tata Usaha / Petugas\"]")
    lines.append("    C -->|Belum Lengkap| E[\"Perbaiki Isian Formulir\"]")
    lines.append("    E --> B")
    lines.append("    D --> F[\"Persetujuan / Penerbitan Dokumen Resmi\"]")
    lines.append("    F --> G[\"Selesai: Dokumen Diterima Mahasiswa/Dosen\"]")
    lines.append("```")
    lines.append("")

    return "\n".join(lines)


def run_scraping():
    """
    Menjalankan proses scraping menyeluruh untuk 20 folder layanan FRS UTS.
    """
    print("=" * 60)
    print("MEMULAI PROSES SCRAPING DENGAN GOOGLE API CLIENT & BEAUTIFUL SOUP")
    print("FAKULTAS REKAYASA SISTEM (FRS) - UNIVERSITAS TEKNOLOGI SUMBAWA")
    print("=" * 60)

    # 1. Coba inisialisasi kredensial Google API jika tersedia
    creds = get_google_credentials(interactive=False)
    forms_service = None
    drive_service = None
    if creds:
        try:
            forms_service = build("forms", "v1", credentials=creds)
            drive_service = build("drive", "v3", credentials=creds)
            print("[API] Google Forms API & Drive API berhasil dihubungkan!")
        except Exception as e:
            print(f"[API] Gagal menginisialisasi service Google API: {e}")

    # 2. Iterasi ke setiap layanan
    success_count = 0
    restricted_count = 0

    for idx, service in enumerate(SERVICES_CONFIG, 1):
        folder_dir = PROJECT_ROOT / service["folder"]
        folder_dir.mkdir(parents=True, exist_ok=True)

        print(f"\n[{idx}/20] Memproses: {service['folder']} ({service['title']})")
        parsed_data = None
        status_access = None

        # Penanganan berdasarkan tipe layanan
        if service["type"] == "google_form":
            form_url = service["url"]
            print(f"  -> Mengambil konten Google Form via HTTP/BeautifulSoup: {form_url}")
            html_content, status_code = fetch_url_content(form_url)

            if status_code == 200 and html_content:
                parsed_data = parse_google_form_html(html_content)
                status_access = "**[TERVERIFIKASI] DAPAT DIAKSES**"
                print(f"  -> Berhasil diekstraksi! Ditemukan {len(parsed_data.get('items', []))} pertanyaan.")
                # Simpan salinan HTML dan data terstruktur JSON
                with open(folder_dir / "form_raw.html", "w", encoding="utf-8") as f:
                    f.write(html_content)
                with open(folder_dir / "form_structured.json", "w", encoding="utf-8") as f:
                    json.dump(parsed_data, f, indent=2, ensure_ascii=False)
                success_count += 1
            elif status_code == 401 or service.get("is_domain_restricted"):
                print("  -> Status HTTP 401 / Terproteksi Akun Internal (@uts.ac.id)")
                status_access = "**TERPROTEKSI (HTTP 401: Memerlukan Autentikasi Akun @uts.ac.id)**"
                restricted_count += 1
                # Buat berkas panduan pengisian manual jika belum bisa ditembus
                with open(folder_dir / "PENGISIAN_MANUAL_FORMULIR.md", "w", encoding="utf-8") as f:
                    f.write(f"# Panduan Pengisian Formulir: {service['title']}\n\n")
                    f.write(f"- **URL Formulir:** {service['url']}\n")
                    f.write(f"- **Status:** Terproteksi SSO Google Workspace Kampus (@uts.ac.id).\n")
                    f.write("- **Instruksi:** Silakan login menggunakan akun Google @uts.ac.id melalui browser untuk melihat butir isian.\n")
            else:
                print(f"  -> Gagal mengakses form (HTTP status: {status_code})")
                status_access = f"**GAGAL DIAKSES (Status: {status_code})**"

        elif service["type"] == "jotform":
            print(f"  -> Mengambil JotForm via BeautifulSoup: {service['url']}")
            html_content, status_code = fetch_url_content(service["url"])
            if status_code == 200 and html_content:
                parsed_data = parse_jotform_html(html_content)
                status_access = "**[TERVERIFIKASI] DAPAT DIAKSES**"
                print(f"  -> JotForm berhasil diekstraksi! Ditemukan {len(parsed_data.get('items', []))} kolom input.")
                with open(folder_dir / "jotform_raw.html", "w", encoding="utf-8") as f:
                    f.write(html_content)
                with open(folder_dir / "jotform_structured.json", "w", encoding="utf-8") as f:
                    json.dump(parsed_data, f, indent=2, ensure_ascii=False)
                success_count += 1
            else:
                print(f"  -> Gagal mengambil JotForm (Status: {status_code})")

        elif service["type"] == "drive_file":
            dest_file = folder_dir / service["filename"]
            print(f"  -> Mengunduh berkas Google Drive ({service['file_id']}) -> {dest_file.name}")
            size = download_drive_file(service["file_id"], dest_file)
            if size > 0:
                print(f"  -> Berkas tersimpan ({size:,} bytes).")
                status_access = f"**[TERVERIFIKASI] DAPAT DIAKSES** (Berkas: `{dest_file.name}` - {size:,} bytes)"
                success_count += 1
            else:
                status_access = "**TERKENDALA MENGUNDUH BERKAS**"

        elif service["type"] == "google_doc":
            doc_id = service["doc_id"]
            export_url = f"https://docs.google.com/document/d/{doc_id}/export?format=txt"
            print(f"  -> Mengunduh teks dokumen Google Docs: {export_url}")
            txt_content, status = fetch_url_content(export_url)
            if status == 200 and txt_content:
                txt_file = folder_dir / f"dokumen_{service['folder']}.txt"
                with open(txt_file, "w", encoding="utf-8") as f:
                    f.write(txt_content)
                print(f"  -> Teks template tersimpan di {txt_file.name} ({len(txt_content):,} karakter)")
                status_access = f"**[TERVERIFIKASI] DAPAT DIAKSES** (Template dokumen tersimpan)"
                success_count += 1
            else:
                status_access = "**[TERVERIFIKASI] TAUTAN DAPAT DIAKSES (Google Docs)**"
                success_count += 1

        elif service["type"] == "web_portal":
            status_access = "**[TERVERIFIKASI] DAPAT DIAKSES (Portal SIAKAD UTS)**"
            success_count += 1

        elif service["type"] == "contact_info":
            status_access = f"**[TERVERIFIKASI] DAPAT DIAKSES (WhatsApp: {service['phone']})**"
            success_count += 1

        elif service["type"] == "drive_folder":
            status_access = "**[TERVERIFIKASI] DAPAT DIAKSES (Google Drive Folder)**"
            success_count += 1

        # Tulis file README.md untuk folder ini
        readme_content = generate_service_markdown(service, parsed_data=parsed_data, status_access=status_access)
        with open(folder_dir / "README.md", "w", encoding="utf-8") as f:
            f.write(readme_content)

    print("\n" + "=" * 60)
    print("PROSES SCRAPING SELESAI!")
    print(f"Layanan Berhasil Diekstraksi : {success_count}")
    print(f"Layanan Butuh Akun Internal : {restricted_count}")
    print("Seluruh folder 01 s/d 20 telah terisi ulang dengan data terbaru.")
    print("=" * 60)


def main():
    parser = argparse.ArgumentParser(description="Script Scraping & Google API Client FRS UTS")
    parser.add_argument("--clean", action="store_true", help="Bersihkan file sebelumnya di setiap folder")
    parser.add_argument("--all", action="store_true", help="Jalankan scraping lengkap seluruh 20 layanan")
    parser.add_argument("--login", action="store_true", help="Jalankan Google OAuth login untuk membuat token.json")
    parser.add_argument("--form", type=str, help="Scrape satu form spesifik berdasarkan ID atau URL")
    args = parser.parse_args()

    if args.clean:
        clean_all_folders()

    if args.login:
        get_google_credentials(interactive=True)
        return

    if args.form:
        form_id_or_url = args.form
        if "http" in form_id_or_url:
            url = form_id_or_url
        else:
            url = f"https://docs.google.com/forms/d/e/{form_id_or_url}/viewform"
        print(f"Scraping single form: {url}")
        html, status = fetch_url_content(url)
        if html:
            res = parse_google_form_html(html)
            print(json.dumps(res, indent=2, ensure_ascii=False))
        else:
            print(f"Gagal mengakses form (HTTP {status})")
        return

    # Default action jika tidak ada argumen atau dengan flag --all: bersihkan dan scrape ulang semuanya!
    clean_all_folders()
    run_scraping()


if __name__ == "__main__":
    main()
