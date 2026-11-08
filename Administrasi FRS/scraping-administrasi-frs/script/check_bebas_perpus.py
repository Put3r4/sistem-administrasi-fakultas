import sys
sys.stdout.reconfigure(encoding='utf-8')
import os
import fitz

sub_dir = "15_Syarat_dan_Prosedur_Yudisium/01_Surat_Keterangan_Bebas_Perpustakaan_Prodi"
for f in sorted(os.listdir(sub_dir)):
    p = os.path.join(sub_dir, f)
    doc = fitz.open(p)
    txt = doc[0].get_text()
    print(f"=== {f} ===")
    print(txt.strip())
    print()
