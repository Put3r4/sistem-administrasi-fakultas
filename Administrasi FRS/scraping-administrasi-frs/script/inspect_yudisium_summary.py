import sys
sys.stdout.reconfigure(encoding='utf-8')

with open("script/extracted_yudisium_all.txt", "r", encoding="utf-8") as f:
    text = f.read()

sections = text.split("==================================================")
for s in sections:
    s = s.strip()
    if s and s.startswith("FILE:"):
        lines = s.split("\n")
        header = lines[0]
        content_preview = "\n".join(lines[1:25])
        print(f"=== {header} ===")
        print(content_preview)
        print("...\n")
