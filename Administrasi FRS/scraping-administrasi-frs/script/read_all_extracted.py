import sys
sys.stdout.reconfigure(encoding='utf-8')

with open('script/extracted_yudisium_all.txt', 'r', encoding='utf-8') as f:
    text = f.read()

parts = text.split("FILE: ")
for p in parts[1:]:
    lines = p.split("\n==================================================\n")
    fname = lines[0].strip()
    content = lines[1].strip() if len(lines) > 1 else ""
    print("=" * 60)
    print(f"FILE: {fname}")
    print("=" * 60)
    print(content)
    print("\n")
