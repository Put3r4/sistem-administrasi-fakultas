import urllib.request
import os
import docx
import sys
sys.stdout.reconfigure(encoding='utf-8')

dest_folder = "17_Syarat_dan_Prosedur_Remidial"
doc_id = "1PyJEGPSJjz0o2iDULUaytVHzOiNBSVgt"

headers = {'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'}

# 1. Download DOCX
docx_url = f"https://drive.google.com/uc?export=download&id={doc_id}"
docx_path = os.path.join(dest_folder, "Form-Pendaftaran-Remidial.docx")
req = urllib.request.Request(docx_url, headers=headers)
with urllib.request.urlopen(req) as res:
    data = res.read()
    with open(docx_path, "wb") as f:
        f.write(data)
    print(f"Downloaded DOCX: {docx_path} ({len(data):,} bytes)")

# 2. Download PDF
pdf_url = f"https://docs.google.com/document/d/{doc_id}/export?format=pdf"
pdf_path = os.path.join(dest_folder, "Form-Pendaftaran-Remidial.pdf")
req2 = urllib.request.Request(pdf_url, headers=headers)
with urllib.request.urlopen(req2) as res:
    data2 = res.read()
    with open(pdf_path, "wb") as f:
        f.write(data2)
    print(f"Downloaded PDF: {pdf_path} ({len(data2):,} bytes)")

# 3. Read and print entire content of Form-Pendaftaran-Remidial.docx
doc = docx.Document(docx_path)
print("\n=== PARAGRAPHS IN DOCX ===")
for i, p in enumerate(doc.paragraphs):
    if p.text.strip():
        print(f"P{i:02d}: {p.text.strip()}")

print("\n=== TABLES IN DOCX ===")
for ti, table in enumerate(doc.tables):
    print(f"\n--- Table {ti+1} ({len(table.rows)} rows x {len(table.columns)} cols) ---")
    for ri, row in enumerate(table.rows):
        row_vals = [c.text.strip().replace('\n', ' ') for c in row.cells]
        # remove duplicate cells from merged columns
        unique_vals = []
        for v in row_vals:
            if not unique_vals or v != unique_vals[-1]:
                unique_vals.append(v)
        print(f"  R{ri:02d}: {unique_vals}")
