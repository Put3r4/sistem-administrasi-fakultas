import os
import urllib.request
import json

base_dir = "15_Syarat_dan_Prosedur_Yudisium"

root_files = [
    {
        "name": "05. FORM SERAH TERIMA BERKAS SKRIPSI.pdf",
        "id": "1uZGwk3i3IbLF8-B0PCIyVDAsQCEBM_7X",
        "subpath": "05. FORM SERAH TERIMA BERKAS SKRIPSI.pdf"
    },
    {
        "name": "06. FORM PERSETUJUAN YUDISIUM.pdf",
        "id": "1IW8vloD8t-r74DmaJEyuw-lEiZ4_jM3h",
        "subpath": "06. FORM PERSETUJUAN YUDISIUM.pdf"
    },
    {
        "name": "07. DAFTAR PERSYARATAN YUDISIUM.pdf",
        "id": "1nvUcNk9VcIXOoVxoSex3DFuLaVBMUVz5",
        "subpath": "07. DAFTAR PERSYARATAN YUDISIUM.pdf"
    }
]

with open("subfolders_scraped.json", "r", encoding="utf-8") as f:
    subfolders_data = json.load(f)

download_list = []
for rf in root_files:
    download_list.append((rf["id"], os.path.join(base_dir, rf["subpath"])))

folder_mapping = {
    "01. SURAT KETERANGAN BEBAS PERPUSTAKAAN PRODI": "01_Surat_Keterangan_Bebas_Perpustakaan_Prodi",
    "02. BUKTI PENYERAHAN BUKU PRODI": "02_Bukti_Penyerahan_Buku_Prodi",
    "03. BEBAS LABORATORIUM PRODI": "03_Bebas_Laboratorium_Prodi"
}

for sf_name, sf_info in subfolders_data.items():
    subfolder_dir = folder_mapping.get(sf_name, sf_name)
    for it in sf_info["items"]:
        dest = os.path.join(base_dir, subfolder_dir, it["name"])
        download_list.append((it["id"], dest))

print(f"Total files to download: {len(download_list)}")

headers = {
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
}

for file_id, dest_path in download_list:
    os.makedirs(os.path.dirname(dest_path), exist_ok=True)
    url = f"https://drive.google.com/uc?export=download&id={file_id}"
    req = urllib.request.Request(url, headers=headers)
    try:
        with urllib.request.urlopen(req, timeout=20) as resp:
            content = resp.read()
            # If it's a confirmation page (Google Drive virus scan warning for large files or docs)
            if b"Google Drive - Virus scan warning" in content or b"download_warning" in content:
                print(f"  [WARN] Confirmation required for {os.path.basename(dest_path)}")
            with open(dest_path, "wb") as f_out:
                f_out.write(content)
            print(f"  [OK] Downloaded: {os.path.basename(dest_path)} ({len(content):,} bytes)")
    except Exception as e:
        print(f"  [ERROR] Failed {os.path.basename(dest_path)}: {e}")

print("Download process completed.")
