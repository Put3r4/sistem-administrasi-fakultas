import re

with open('drive_folder_page.html', 'r', encoding='utf-8') as f:
    html = f.read()

# Look for _DRIVE_ or WIZ or window.
for m in re.finditer(r'window\[[^\]]+\]\s*=\s*', html):
    print(m.group())

# Look for folder
print('\nOccurrences of folder:')
for m in re.finditer(r'application/vnd\.google-apps\.folder', html):
    start = max(0, m.start() - 200)
    end = min(len(html), m.end() + 200)
    print('--- FOLDER MATCH ---')
    print(html[start:end])

# Look for "05. " or "06. " or "07. "
print('\nOccurrences of 05. FORM:')
for m in re.finditer(r'05\. FORM SERAH TERIMA BERKAS SKRIPSI\.pdf', html):
    start = max(0, m.start() - 300)
    end = min(len(html), m.end() + 300)
    print('--- FILE MATCH ---')
    print(html[start:end])
