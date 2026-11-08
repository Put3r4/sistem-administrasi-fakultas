import fitz
import docx
import os

pdf_sample = '15_Syarat_dan_Prosedur_Yudisium/01_Surat_Keterangan_Bebas_Perpustakaan_Prodi/SURAT KETERANGAN BEBAS PERPUSTAKAAN PRODI TEKNIK INFORMATIKA.pdf'
doc = fitz.open(pdf_sample)
print(f'=== {pdf_sample} ===')
for page in doc:
    print(page.get_text())

# Also check root pdfs
for fname in ['05. FORM SERAH TERIMA BERKAS SKRIPSI.pdf', '06. FORM PERSETUJUAN YUDISIUM.pdf', '07. DAFTAR PERSYARATAN YUDISIUM.pdf']:
    path = os.path.join('15_Syarat_dan_Prosedur_Yudisium', fname)
    print(f'=== {path} ===')
    pdoc = fitz.open(path)
    for page in pdoc:
        print(page.get_text())
