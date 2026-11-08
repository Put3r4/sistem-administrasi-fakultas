import re

with open('drive_folder_page.html', 'r', encoding='utf-8') as f:
    html = f.read()

# Pattern for files: [null, "file_id"], null, null, null, "mime_type", ... "filename"
# Or from _DRIVE_dsp / AF_initDataCallback
# Let's search for all file/folder names and their IDs
items = []

# In Google Drive, items often look like:
# [null,"<ID>"],null,null,null,"<MIME>", ... [[["<NAME>",null,1]]]
pattern = r'\[\[null,\"([a-zA-Z0-9_-]{20,})\"],null,null,null,\"([^\"]+)\".*?\[\[\[\"([^\"]+)\",null,1]]]'
for m in re.finditer(r'\[\[null,\"([a-zA-Z0-9_-]{20,})\"],null,null,null,\"([^\"]+)\"', html):
    item_id = m.group(1)
    mime = m.group(2)
    # search forward for name
    sub = html[m.start():m.start()+1500]
    name_m = re.search(r'\[\[\[\"([^\"]+)\",null,1]]]', sub)
    if name_m:
        name = name_m.group(1)
        items.append((item_id, mime, name))

print(f"Total items in root folder: {len(items)}")
for it_id, mime, name in items:
    print(f"  Type: {mime} | ID: {it_id} | Name: {name}")
