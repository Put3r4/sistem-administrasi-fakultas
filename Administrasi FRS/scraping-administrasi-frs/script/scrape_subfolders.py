import urllib.request
import re
import json

headers = {
    'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
    'Accept-Language': 'id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7'
}

subfolders = [
    {
        'name': '01. SURAT KETERANGAN BEBAS PERPUSTAKAAN PRODI',
        'id': '1DO7ZOmyzNCHB3781-MeV979dgNFzQPpJ'
    },
    {
        'name': '02. BUKTI PENYERAHAN BUKU PRODI',
        'id': '1GRjfwJb7vckV1Dc1oDryooZVUzepB16i'
    },
    {
        'name': '03. BEBAS LABORATORIUM PRODI',
        'id': '1cPvHg7BipykfSkfHXZY2xQl2jgZbNzB6'
    }
]

def parse_items_from_html(html):
    items = []
    for m in re.finditer(r'\[\[null,\"([a-zA-Z0-9_-]{20,})\"],null,null,null,\"([^\"]+)\"', html):
        item_id = m.group(1)
        mime = m.group(2)
        sub = html[m.start():m.start()+1500]
        name_m = re.search(r'\[\[\[\"([^\"]+)\",null,1]]]', sub)
        if name_m:
            name = name_m.group(1)
            items.append({'id': item_id, 'mime': mime, 'name': name})
    return items

results = {}

for sf in subfolders:
    url = f"https://drive.google.com/drive/folders/{sf['id']}"
    print(f"\nFetching subfolder: {sf['name']} ({sf['id']})...")
    req = urllib.request.Request(url, headers=headers)
    try:
        with urllib.request.urlopen(req, timeout=15) as res:
            html = res.read().decode('utf-8', errors='ignore')
            items = parse_items_from_html(html)
            results[sf['name']] = {
                'id': sf['id'],
                'url': url,
                'items': items
            }
            print(f"  Found {len(items)} items:")
            for it in items:
                print(f"    - [{it['mime']}] {it['name']} (ID: {it['id']})")
    except Exception as e:
        print(f"  Error fetching {sf['name']}: {e}")

with open('subfolders_scraped.json', 'w', encoding='utf-8') as f:
    json.dump(results, f, indent=2, ensure_ascii=False)

print("\nSaved results to subfolders_scraped.json")
