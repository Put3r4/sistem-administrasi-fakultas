import sys
sys.stdout.reconfigure(encoding='utf-8')

with open("script/extracted_yudisium_all.txt", "r", encoding="utf-8") as f:
    text = f.read()

sections = text.split("==================================================")
for s in sections:
    s = s.strip()
    if s.startswith("FILE:"):
        lines = s.split("\n")
        fname = lines[0]
        body = "\n".join(lines[1:]).strip()
        print(f"**************************************************")
        print(f"{fname}")
        print(f"Length: {len(body)} chars")
        print(f"Content:\n{body}\n")
