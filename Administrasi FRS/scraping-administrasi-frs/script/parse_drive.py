import re
import json

with open('drive_folder_page.html', 'r', encoding='utf-8') as f:
    html = f.read()

print('Searching for filenames ending with .pdf, .docx, .doc, etc.:')
filenames = set(re.findall(r'[\w\s\.\-—–\(\)]+\.(?:pdf|docx?|xlsx?|pptx?|jpe?g|png)', html, re.IGNORECASE))
for fn in sorted(filenames):
    print(' ', fn)

print('\nSearching for Google Drive folder names or items:')
# Search for JSON blocks
matches = re.findall(r'\[\"([a-zA-Z0-9_-]{20,})\",\[\"([^\"]+)\"', html)
print(f'Matches count: {len(matches)}')
for item_id, item_name in matches[:30]:
    print(f'  ID: {item_id} | Name: {item_name}')
