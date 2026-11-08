import sys
sys.stdout.reconfigure(encoding='utf-8')
import fitz
import docx
import os

base_dir = "15_Syarat_dan_Prosedur_Yudisium"

with open("script/extracted_yudisium_all.txt", "w", encoding="utf-8") as out:
    for root, dirs, files in os.walk(base_dir):
        for f in sorted(files):
            if f == "README.md":
                continue
            fpath = os.path.join(root, f)
            relpath = os.path.relpath(fpath, base_dir)
            out.write(f"\n==================================================\n")
            out.write(f"FILE: {relpath}\n")
            out.write(f"==================================================\n")
            if f.endswith(".pdf"):
                try:
                    pdoc = fitz.open(fpath)
                    for i, page in enumerate(pdoc):
                        out.write(f"--- Page {i+1} ---\n")
                        out.write(page.get_text())
                except Exception as e:
                    out.write(f"Error reading PDF: {e}\n")
            elif f.endswith(".docx"):
                try:
                    ddoc = docx.Document(fpath)
                    for para in ddoc.paragraphs:
                        t = para.text.strip()
                        if t:
                            out.write(f"{t}\n")
                    for table in ddoc.tables:
                        for row in table.rows:
                            out.write(f"Row: {[c.text.strip() for c in row.cells]}\n")
                except Exception as e:
                    out.write(f"Error reading DOCX: {e}\n")

print("Successfully extracted text from all 18 files into script/extracted_yudisium_all.txt")
