"""
Mengubah HTML hasil render view Blade dokumen menjadi berkas Word (.docx)
yang rapi dan mudah disunting (tanpa watermark).

Pemakaian (dari akar proyek):
    php dokumen-template/_alat/render-html.php <folder-html>
    python dokumen-template/_alat/bangun-docx.py <folder-html> <folder-docx>

Kebutuhan: python-docx, beautifulsoup4, lxml, Pillow.
"""

import base64
import glob
import io
import os
import re
import sys

from bs4 import BeautifulSoup, Comment, NavigableString, Tag
from docx import Document
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_TAB_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Mm, Pt, RGBColor
from docx.table import _Cell
from PIL import ImageFont

PX = 0.75  # 1 px CSS = 0.75 pt
QR_MM = 46.8  # ukuran QR (mengikuti ukuran yang diatur manual pada berkas 07); pada formulir dibatasi lebar kolom
# Ukuran QR per dokumen agar tetap muat 1 lembar (nama berkas tanpa ekstensi -> mm).
# Nilai sudah diberi cadangan ruang beberapa mm dari batas maksimum hasil uji di Word.
QR_KHUSUS_MM = {
    "05-surat-izin-penelitian-dosen": 29,
    "05-surat-izin-pengabdian-dosen": 29,
    "05-surat-permohonan-data-penelitian": 32,
    "05-surat-izin-kunjungan-industri": 28,
    "05-surat-rekomendasi-prodi": 28,
    "10-formulir-cuti-akademik": 31.8,
    "11-formulir-aktif-kembali": 31.8,
    "12-formulir-pindah-universitas": 32.5,
    "13-surat-keterangan-hasil-uji-turnitin": 34,
    "disposisi-peminjaman-ruangan": 42,
    "disposisi-peminjaman-inventaris": 22,
}
BLOCK_TAGS = {"div", "p", "table", "ol", "ul", "h1", "h2", "h3", "h4", "li"}
SKIP_CLASSES = {"kop-surat", "catatan-kaki", "watermark-pratinjau", "clear"}
INHERITED = {
    "font-size", "font-weight", "font-style", "text-decoration", "color",
    "text-align", "line-height", "font-family", "text-transform",
}
TAG_DEFAULTS = {
    "strong": {"font-weight": "bold"},
    "b": {"font-weight": "bold"},
    "em": {"font-style": "italic"},
    "i": {"font-style": "italic"},
    "u": {"text-decoration": "underline"},
    "h1": {"font-weight": "bold"},
    "th": {"font-weight": "bold", "text-align": "center"},
}
FONT_FILES = {
    "Times New Roman": ("times.ttf", "timesbd.ttf"),
    "Arial": ("arial.ttf", "arialbd.ttf"),
    "Courier New": ("cour.ttf", "courbd.ttf"),
}
_font_cache = {}


# --------------------------------------------------------------------------
# Utilitas CSS
# --------------------------------------------------------------------------
def parse_decls(text):
    result = {}
    for part in text.split(";"):
        if ":" in part:
            key, value = part.split(":", 1)
            result[key.strip().lower()] = value.strip()
    return result


def parse_length(value, font_pt=11.0):
    """Ubah nilai panjang CSS ke pt. Mengembalikan None bila tidak dikenali."""
    if value is None:
        return None
    match = re.fullmatch(r"(-?[\d.]+)\s*(px|pt|mm|cm|em|rem)?", value.strip())
    if not match:
        return None
    number, unit = float(match.group(1)), match.group(2)
    if unit in (None, "px"):
        return number * PX
    if unit == "pt":
        return number
    if unit == "mm":
        return number * 72 / 25.4
    if unit == "cm":
        return number * 72 / 2.54
    return number * font_pt


def parse_color(value):
    if not value:
        return None
    value = value.strip().lower()
    match = re.fullmatch(r"#([0-9a-f]{3}|[0-9a-f]{6})", value)
    if match:
        hexa = match.group(1)
        if len(hexa) == 3:
            hexa = "".join(c * 2 for c in hexa)
        return hexa.upper()
    match = re.fullmatch(r"rgba?\(([^)]*)\)", value)
    if match:
        nums = [float(n) for n in match.group(1).split(",")[:3]]
        return "".join(f"{int(n):02X}" for n in nums)
    return None


def parse_border(value, font_pt=11.0):
    """'1px solid #999' -> (sz_eighth_pt, style, hex) atau None."""
    if not value or value.strip() in ("none", "0"):
        return None
    width, style, color = 0.75, "solid", "000000"
    for token in value.split():
        length = parse_length(token, font_pt)
        if length is not None:
            width = length
        elif token in ("solid", "dashed", "dotted", "double"):
            style = token
        else:
            color = parse_color(token) or color
    return max(2, round(width * 8)), {"solid": "single", "dashed": "dashed", "dotted": "dotted", "double": "double"}[style], color


def parse_box(value, font_pt=11.0):
    """Shorthand margin/padding -> (top, right, bottom, left) dalam pt."""
    if not value:
        return None
    parts = [parse_length(p, font_pt) or 0.0 for p in value.split()]
    if len(parts) == 1:
        parts *= 4
    elif len(parts) == 2:
        parts = [parts[0], parts[1], parts[0], parts[1]]
    elif len(parts) == 3:
        parts = [parts[0], parts[1], parts[2], parts[1]]
    return tuple(parts[:4])


def measure(text, family, bold, size_pt):
    key = (family, bold)
    if key not in _font_cache:
        files = FONT_FILES.get(family, FONT_FILES["Times New Roman"])
        try:
            _font_cache[key] = ImageFont.truetype(os.path.join("C:/Windows/Fonts", files[1 if bold else 0]), 100)
        except OSError:
            _font_cache[key] = None
    font = _font_cache[key]
    if font is None:
        return len(text) * size_pt * 0.5
    return font.getlength(text) * size_pt / 100


# --------------------------------------------------------------------------
# Utilitas XML Word
# --------------------------------------------------------------------------
PPR_AFTER_PBDR = [
    "w:shd", "w:tabs", "w:suppressAutoHyphens", "w:kinsoku", "w:wordWrap", "w:overflowPunct",
    "w:topLinePunct", "w:autoSpaceDE", "w:autoSpaceDN", "w:bidi", "w:adjustRightInd", "w:snapToGrid",
    "w:spacing", "w:ind", "w:contextualSpacing", "w:mirrorIndents", "w:suppressOverlap", "w:jc",
    "w:textDirection", "w:textAlignment", "w:textboxTightWrap", "w:outlineLvl", "w:divId", "w:cnfStyle",
    "w:rPr", "w:sectPr", "w:pPrChange",
]
TCPR_AFTER_BORDERS = ["w:shd", "w:noWrap", "w:tcMar", "w:textDirection", "w:tcFitText", "w:vAlign", "w:hideMark"]
TCPR_AFTER_SHD = ["w:noWrap", "w:tcMar", "w:textDirection", "w:tcFitText", "w:vAlign", "w:hideMark"]
TCPR_AFTER_MAR = ["w:textDirection", "w:tcFitText", "w:vAlign", "w:hideMark"]
TBLPR_AFTER_IND = ["w:tblBorders", "w:shd", "w:tblLayout", "w:tblCellMar", "w:tblLook", "w:tblCaption", "w:tblDescription"]
TBLPR_AFTER_LAYOUT = ["w:tblCellMar", "w:tblLook", "w:tblCaption", "w:tblDescription"]


def border_element(tag, spec, space=1):
    sz, style, color = spec
    el = OxmlElement(tag)
    el.set(qn("w:val"), style)
    el.set(qn("w:sz"), str(sz))
    el.set(qn("w:space"), str(space))
    el.set(qn("w:color"), color)
    return el


def set_paragraph_borders(paragraph, borders):
    if not borders:
        return
    p_pr = paragraph._p.get_or_add_pPr()
    p_bdr = OxmlElement("w:pBdr")
    for side in ("top", "left", "bottom", "right"):
        if side in borders:
            p_bdr.append(border_element(f"w:{side}", borders[side], space=2))
    p_pr.insert_element_before(p_bdr, *PPR_AFTER_PBDR)


def set_cell_props(cell, borders=None, fill=None, margins=None, valign=None):
    tc_pr = cell._tc.get_or_add_tcPr()
    if borders:
        tc_borders = OxmlElement("w:tcBorders")
        for side in ("top", "left", "bottom", "right"):
            if side in borders:
                tc_borders.append(border_element(f"w:{side}", borders[side], space=0))
            else:
                nil = OxmlElement(f"w:{side}")
                nil.set(qn("w:val"), "nil")
                tc_borders.append(nil)
        tc_pr.insert_element_before(tc_borders, *TCPR_AFTER_BORDERS)
    if fill:
        shd = OxmlElement("w:shd")
        shd.set(qn("w:val"), "clear")
        shd.set(qn("w:color"), "auto")
        shd.set(qn("w:fill"), fill)
        tc_pr.insert_element_before(shd, *TCPR_AFTER_SHD)
    if margins:
        tc_mar = OxmlElement("w:tcMar")
        for side, value in zip(("top", "left", "bottom", "right"), (margins[0], margins[3], margins[2], margins[1])):
            el = OxmlElement(f"w:{side}")
            el.set(qn("w:w"), str(int(round(value * 20))))
            el.set(qn("w:type"), "dxa")
            tc_mar.append(el)
        tc_pr.insert_element_before(tc_mar, *TCPR_AFTER_MAR)
    if valign:
        v_align = OxmlElement("w:vAlign")
        v_align.set(qn("w:val"), valign)
        tc_pr.append(v_align)


def set_table_props(table, width_pt, indent_pt=0.0, center=False):
    tbl_pr = table._tbl.tblPr
    tbl_w = tbl_pr.find(qn("w:tblW"))
    if tbl_w is None:
        tbl_w = OxmlElement("w:tblW")
        tbl_pr.append(tbl_w)
    tbl_w.set(qn("w:w"), str(int(width_pt * 20)))
    tbl_w.set(qn("w:type"), "dxa")
    if indent_pt:
        ind = OxmlElement("w:tblInd")
        ind.set(qn("w:w"), str(int(indent_pt * 20)))
        ind.set(qn("w:type"), "dxa")
        tbl_pr.insert_element_before(ind, *TBLPR_AFTER_IND)
    layout = OxmlElement("w:tblLayout")
    layout.set(qn("w:type"), "fixed")
    tbl_pr.insert_element_before(layout, *TBLPR_AFTER_LAYOUT)
    if center:
        table.alignment = WD_TABLE_ALIGNMENT.CENTER


def set_row_props(row, cant_split=True, height_pt=None):
    tr_pr = row._tr.get_or_add_trPr()
    if cant_split:
        tr_pr.append(OxmlElement("w:cantSplit"))
    if height_pt:
        height = OxmlElement("w:trHeight")
        height.set(qn("w:val"), str(int(height_pt * 20)))
        height.set(qn("w:hRule"), "atLeast")
        tr_pr.append(height)


def set_run_font(run, family):
    run.font.name = family
    r_fonts = run._r.get_or_add_rPr().rFonts
    r_fonts.set(qn("w:eastAsia"), family)
    r_fonts.set(qn("w:cs"), family)


# --------------------------------------------------------------------------
# Konverter
# --------------------------------------------------------------------------
class Converter:
    def __init__(self, html_path):
        with open(html_path, encoding="utf-8") as handle:
            self.soup = BeautifulSoup(handle.read(), "lxml")
        self.css = {}
        self.cache = {}
        self.build_css()

        self.doc = Document()
        self.used_cells = {}
        self.pending_before = 0.0
        self.pending_page_break = False
        self.last_par = None
        self.last_was_table = False

        self.margins = (15.0, 22.0, 15.0, 22.0)  # atas, kanan, bawah, kiri (mm)
        self.read_page_margins()
        self.content_width_pt = (210 - self.margins[1] - self.margins[3]) * 72 / 25.4
        self.setup_document()

    # ----- CSS -----------------------------------------------------------
    def build_css(self):
        for style in self.soup.find_all("style"):
            text = re.sub(r"/\*.*?\*/", "", style.get_text(), flags=re.S)
            for selector_text, body in re.findall(r"([^{}]+)\{([^{}]*)\}", text):
                selector_text = selector_text.strip()
                if selector_text.startswith("@"):
                    continue
                decls = parse_decls(body)
                for selector in selector_text.split(","):
                    try:
                        matches = self.soup.select(selector.strip())
                    except Exception:
                        continue
                    for element in matches:
                        self.css.setdefault(id(element), {}).update(decls)

    def read_page_margins(self):
        for style in self.soup.find_all("style"):
            match = re.search(r"@page\s*\{[^}]*margin:\s*([^;]+);", style.get_text())
            if match:
                top, right, bottom, left = parse_box(match.group(1))
                to_mm = 25.4 / 72
                self.margins = (max(top * to_mm, 15.0), right * to_mm, bottom * to_mm, left * to_mm)
                return

    def style(self, element):
        key = id(element)
        if key not in self.cache:
            merged = dict(TAG_DEFAULTS.get(element.name, {}))
            merged.update(self.css.get(key, {}))
            if element.get("style"):
                merged.update(parse_decls(element["style"]))
            self.cache[key] = merged
        return self.cache[key]

    def eff(self, element, prop, default=None):
        node = element
        while isinstance(node, Tag):
            value = self.style(node).get(prop)
            if value is not None:
                return value
            if prop not in INHERITED:
                return default
            node = node.parent
        return default

    def element_margins(self, element):
        """Margin (atas, kanan, bawah, kiri) dalam pt: shorthand + properti terpisah."""
        style = self.style(element)
        size = self.font_size(element)
        values = list(parse_box(style.get("margin"), size) or (0.0, 0.0, 0.0, 0.0))
        for index, side in enumerate(("top", "right", "bottom", "left")):
            parsed = parse_length(style.get(f"margin-{side}"), size)
            if parsed is not None:
                values[index] = parsed
        return tuple(values)

    def font_size(self, element):
        chain = []
        node = element
        while isinstance(node, Tag):
            chain.append(node)
            node = node.parent
        size = 11.0
        for node in reversed(chain):
            value = self.style(node).get("font-size")
            if value:
                parsed = parse_length(value, size)
                if parsed:
                    size = parsed
        return size

    def font_family(self, element):
        value = (self.eff(element, "font-family", "") or "").lower()
        if "monospace" in value:
            return "Courier New"
        first = value.split(",")[0].strip().strip("'\"")
        if first in ("arial", "helvetica", "sans-serif"):
            return "Arial"
        return "Times New Roman"

    # ----- Dokumen -------------------------------------------------------
    def setup_document(self):
        section = self.doc.sections[0]
        section.page_width, section.page_height = Mm(210), Mm(297)
        section.top_margin, section.right_margin = Mm(self.margins[0]), Mm(self.margins[1])
        section.bottom_margin, section.left_margin = Mm(self.margins[2]), Mm(self.margins[3])
        section.header_distance, section.footer_distance = Mm(8), Mm(8)
        section.different_first_page_header_footer = True

        normal = self.doc.styles["Normal"]
        normal.font.name = "Times New Roman"
        normal.font.size = Pt(11)
        normal.element.rPr.rFonts.set(qn("w:eastAsia"), "Times New Roman")
        normal.paragraph_format.space_before = Pt(0)
        normal.paragraph_format.space_after = Pt(0)
        lang = OxmlElement("w:lang")
        lang.set(qn("w:val"), "id-ID")
        normal.element.rPr.append(lang)

        title = self.soup.find("title")
        self.doc.core_properties.title = title.get_text().strip() if title else ""
        self.doc.core_properties.author = "Fakultas Rekayasa Sistem - Universitas Teknologi Sumbawa"

    def image_bytes(self, source):
        if source.startswith("data:"):
            return base64.b64decode(source.split(",", 1)[1])
        path = source.replace("file:///", "")
        if os.path.exists(path):
            with open(path, "rb") as handle:
                return handle.read()
        return None

    def build_header_footer(self):
        section = self.doc.sections[0]
        kop = self.soup.select_one(".kop-surat img")
        if kop is not None:
            data = self.image_bytes(kop.get("src", ""))
            if data:
                for header in (section.first_page_header,):
                    paragraph = header.paragraphs[0]
                    paragraph.paragraph_format.space_after = Pt(8)
                    paragraph.add_run().add_picture(io.BytesIO(data), width=Pt(self.content_width_pt))

        foot = self.soup.select_one(".catatan-kaki")
        if foot is not None:
            spans = [s.get_text(" ", strip=True) for s in foot.find_all("span", recursive=False)]
            left = spans[0] if spans else ""
            right = spans[1] if len(spans) > 1 else ""
            for footer in (section.footer, section.first_page_footer):
                paragraph = footer.paragraphs[0]
                paragraph.paragraph_format.tab_stops.add_tab_stop(Pt(self.content_width_pt), WD_TAB_ALIGNMENT.RIGHT)
                set_paragraph_borders(paragraph, {"top": (4, "single", "C9C5BE")})
                for text, family in ((left, "Arial"), ("\t" + right if right else "", "Courier New")):
                    if text:
                        run = paragraph.add_run(text)
                        run.font.size = Pt(8)
                        run.font.color.rgb = RGBColor(0x66, 0x66, 0x66)
                        set_run_font(run, family)

    def convert(self):
        self.build_header_footer()
        body = self.soup.body
        self.convert_children(body, self.doc, body)
        self.tidy_end()

    def tidy_end(self):
        """Word mewajibkan paragraf setelah tabel terakhir; buat setipis mungkin agar tidak memunculkan halaman kosong."""
        body = self.doc.element.body
        children = [c for c in body if c.tag != qn("w:sectPr")]
        if children and children[-1].tag == qn("w:tbl"):
            paragraph = self.doc.add_paragraph()
            paragraph.paragraph_format.space_before = Pt(0)
            paragraph.paragraph_format.space_after = Pt(0)
            paragraph.paragraph_format.line_spacing = Pt(1)
            paragraph.add_run("").font.size = Pt(1)

    # ----- Konversi blok -------------------------------------------------
    def has_block_child(self, element):
        return any(isinstance(c, Tag) and (c.name in BLOCK_TAGS or "page-break" in c.get("class", [])) for c in element.children)

    def convert_children(self, element, container, style_el):
        buffer = []
        for child in element.children:
            if isinstance(child, Comment):
                continue
            if isinstance(child, Tag) and (child.name in BLOCK_TAGS):
                self.flush_inline(buffer, container, style_el)
                buffer = []
                self.convert_block(child, container)
            elif isinstance(child, Tag) and child.name in ("style", "script", "title", "meta"):
                continue
            else:
                buffer.append(child)
        self.flush_inline(buffer, container, style_el)

    def convert_block(self, element, container):
        classes = set(element.get("class", []))
        if classes & SKIP_CLASSES:
            return
        if "page-break" in classes or self.style(element).get("page-break-before") == "always":
            self.pending_page_break = True
            if "page-break" in classes:
                return
        if element.name == "table":
            self.convert_table(element, container)
        elif element.name in ("ol", "ul"):
            self.convert_list(element, container)
        elif "blok-ttd" in classes:
            self.convert_signature(element, container)
        elif "ruang-ttd-basah" in classes:
            self.convert_wet_signature_space(element, container)
        elif "blok-ttd-container" in classes:
            margin = self.element_margins(element)
            self.pending_before += margin[0]
            self.convert_children(element, container, element)
        elif self.is_box(element):
            self.convert_box(element, container)
        else:
            margin = self.element_margins(element)
            margin_top, margin_bottom = margin[0], margin[2]
            if self.has_block_child(element):
                self.pending_before += margin_top
                self.convert_children(element, container, element)
                if self.last_par is not None and not self.last_was_table:
                    self.last_par.paragraph_format.space_after = Pt(
                        (self.last_par.paragraph_format.space_after or Pt(0)).pt + margin_bottom
                    )
                else:
                    self.pending_before += margin_bottom
            else:
                self.flush_inline(list(element.children), container, element, own_block=True)

    def is_box(self, element):
        style = self.style(element)
        if element.name not in ("div", "p"):
            return False
        has_fill = parse_color(style.get("background-color") or style.get("background")) is not None
        full = style.get("border") and parse_border(style["border"])
        left = style.get("border-left") and parse_border(style["border-left"])
        return bool(has_fill or full or left)

    def convert_box(self, element, container):
        style = self.style(element)
        size = self.font_size(element)
        borders = {}
        if style.get("border"):
            spec = parse_border(style["border"], size)
            if spec:
                borders = {side: spec for side in ("top", "right", "bottom", "left")}
        for side in ("top", "right", "bottom", "left"):
            if style.get(f"border-{side}"):
                spec = parse_border(style[f"border-{side}"], size)
                if spec:
                    borders[side] = spec
        fill = parse_color(style.get("background-color") or style.get("background"))
        padding = parse_box(style.get("padding"), size) or (0, 0, 0, 0)
        width = parse_length(style.get("width"), size)
        height = parse_length(style.get("height"), size)
        margin = self.element_margins(element)
        cell_margins = (max(padding[0], 2), padding[1] or 6, max(padding[2], 2), padding[3] or 6)

        self.prepare_table_slot(margin[0])
        table = self.add_table(container, 1, 1)
        width_pt = width if width else self.container_width(container)
        set_table_props(table, width_pt - cell_margins[3], indent_pt=cell_margins[3])
        table.columns[0].width = Pt(width_pt - cell_margins[3])
        cell = table.cell(0, 0)
        cell.width = Pt(width_pt - cell_margins[3])
        set_cell_props(cell, borders=borders, fill=fill, margins=cell_margins)
        set_row_props(table.rows[0], height_pt=height)
        self.convert_children(element, cell, element)
        self.finish_table(margin[2])

    def convert_list(self, element, container):
        style = self.style(element)
        size = self.font_size(element)
        margin = self.element_margins(element)
        left = margin[3]
        self.pending_before += margin[0]
        hanging = 16.0
        for index, item in enumerate(element.find_all("li", recursive=False), start=1):
            marker = f"{index}." if element.name == "ol" else "•"
            paragraph = self.new_paragraph(container)
            pf = paragraph.paragraph_format
            pf.left_indent = Pt(left + hanging)
            pf.first_line_indent = Pt(-hanging)
            pf.tab_stops.add_tab_stop(Pt(left + hanging))
            pf.space_after = Pt(parse_length(self.style(item).get("margin-bottom"), size) or 0)
            self.apply_common(paragraph, item)
            tokens = self.tokens(list(item.children))
            self.add_runs(paragraph, [(marker + "\t", item, None)] + tokens)
            self.last_par, self.last_was_table = paragraph, False
        self.pending_before += margin[2]

    def convert_signature(self, element, container):
        sig_width = max((parse_length(self.style(element).get("width"), 11) or 0), 85 * 72 / 25.4)
        total = self.container_width(container)
        self.prepare_table_slot(0)
        table = self.add_table(container, 1, 2)
        set_table_props(table, total)
        widths = [total - sig_width, sig_width]
        for index, width in enumerate(widths):
            table.columns[index].width = Pt(width)
            cell = table.cell(0, index)
            cell.width = Pt(width)
            set_cell_props(cell, margins=(0, 0, 0, 0), valign="top")
        set_row_props(table.rows[0])
        self.convert_children(element, table.cell(0, 1), element)
        self.finish_table(0)

    def convert_wet_signature_space(self, element, container):
        """Sisipkan paragraf kosong agar ruang tanda tangan basah sejajar dengan blok QR."""
        size = self.font_size(element)
        height_pt = parse_length(self.style(element).get("height"), size) or (31.8 * 72 / 25.4)
        margin = self.element_margins(element)
        line_pt = max(size * 1.25, 12.8)
        blank_lines = max(1, round(height_pt / line_pt))
        self.pending_before += margin[0]
        for index in range(blank_lines):
            paragraph = self.new_paragraph(container)
            self.apply_common(paragraph, element)
            run = paragraph.add_run("")
            run.font.size = Pt(round(size * 2) / 2)
            set_run_font(run, self.font_family(element))
            if index == blank_lines - 1:
                paragraph.paragraph_format.space_after = Pt(margin[2])
            self.last_par, self.last_was_table = paragraph, False

    # ----- Paragraf & inline --------------------------------------------
    def new_paragraph(self, container):
        if isinstance(container, _Cell):
            tc = container._tc
            key = id(tc)
            if key not in self.used_cells and len(container.paragraphs) == 1 and not container.paragraphs[0].text:
                paragraph = container.paragraphs[0]
            else:
                paragraph = container.add_paragraph()
            self.used_cells[key] = tc  # simpan referensi agar id() tidak terpakai ulang
        else:
            paragraph = container.add_paragraph()
        pf = paragraph.paragraph_format
        pf.space_before = Pt(self.pending_before)
        pf.space_after = Pt(0)
        self.pending_before = 0.0
        if self.pending_page_break:
            pf.page_break_before = True
            self.pending_page_break = False
        return paragraph

    def apply_common(self, paragraph, element):
        """Perataan & jarak baris dari gaya elemen (diwariskan)."""
        align = self.eff(element, "text-align")
        if element.name in ("td", "th") and align is None:
            align = "left"
        paragraph.alignment = {
            "center": WD_ALIGN_PARAGRAPH.CENTER, "right": WD_ALIGN_PARAGRAPH.RIGHT,
            "justify": WD_ALIGN_PARAGRAPH.JUSTIFY, "left": WD_ALIGN_PARAGRAPH.LEFT,
        }.get(align or "left", WD_ALIGN_PARAGRAPH.LEFT)
        line_height = self.eff(element, "line-height")
        try:
            multiple = float(line_height) if line_height else 1.0
        except ValueError:
            multiple = 1.0
        paragraph.paragraph_format.line_spacing = max(1.0, round(multiple / 1.15, 2))

    def flush_inline(self, nodes, container, style_el, own_block=False):
        tokens = self.tokens(nodes)
        if not tokens:
            return
        paragraph = self.new_paragraph(container)
        pf = paragraph.paragraph_format
        style = self.style(style_el)
        size = self.font_size(style_el)
        if own_block:
            margin = parse_box(style.get("margin"), size) or (0, 0, 0, 0)
            top = parse_length(style.get("margin-top"), size)
            bottom = parse_length(style.get("margin-bottom"), size)
            top = margin[0] if top is None else top
            bottom = margin[2] if bottom is None else bottom
            pf.space_before = Pt(pf.space_before.pt + top)
            pf.space_after = Pt(bottom)
            left = parse_length(style.get("margin-left"), size)
            left = margin[3] if left is None else left
            pad_left = parse_length(style.get("padding-left"), size) or 0
            if left + pad_left:
                pf.left_indent = Pt(left + pad_left)
            borders = {}
            for side in ("top", "bottom"):
                spec = parse_border(style.get(f"border-{side}"), size) if style.get(f"border-{side}") else None
                if spec:
                    borders[side] = spec
            set_paragraph_borders(paragraph, borders)
        self.apply_common(paragraph, style_el)
        self.add_runs(paragraph, tokens)
        self.last_par, self.last_was_table = paragraph, False

    def tokens(self, nodes):
        """Daftar token (teks, elemen-sumber, None) | ('\n') | (None, img, 'img') dengan spasi HTML dinormalisasi."""
        raw = []

        def walk(node):
            if isinstance(node, Comment):
                return
            if isinstance(node, NavigableString):
                raw.append(("text", str(node), node.parent))
            elif isinstance(node, Tag):
                if node.name == "br":
                    raw.append(("br", None, node))
                elif node.name == "img":
                    raw.append(("img", None, node))
                elif node.name in ("style", "script"):
                    return
                else:
                    for child in node.children:
                        walk(child)

        for node in nodes:
            walk(node)

        tokens, at_start = [], True
        for kind, value, source in raw:
            if kind == "text":
                text = re.sub(r"[ \t\r\n]+", " ", value)
                if at_start:
                    text = text.lstrip(" ")
                elif tokens and tokens[-1][2] is None and tokens[-1][0].endswith(" "):
                    text = text.lstrip(" ")
                if text:
                    tokens.append((text, source, None))
                    at_start = False
            elif kind == "br":
                tokens.append(("\n", source, "br"))
                at_start = True
            else:
                if self.is_skipped_img(source):
                    continue
                tokens.append(("", source, "img"))
                at_start = False
        while tokens and tokens[-1][2] is None and not tokens[-1][0].strip(" "):
            tokens.pop()
        if tokens and tokens[-1][2] is None:
            tokens[-1] = (tokens[-1][0].rstrip(" "), tokens[-1][1], None)
        while tokens and tokens[-1][2] == "br":
            tokens.pop()
        return tokens

    def is_skipped_img(self, img):
        return bool(img.find_parent(class_="kop-surat"))

    def add_runs(self, paragraph, tokens):
        for text, source, kind in tokens:
            if kind == "br":
                paragraph.add_run().add_break()
                continue
            if kind == "img":
                data = self.image_bytes(source.get("src", ""))
                if data:
                    width = parse_length(self.style(source).get("width"), 11) or parse_length(
                        (self.style(source.parent).get("width")), 11
                    ) or 54.0
                    if "qr" in (source.get("alt") or "").lower():
                        width_mm = self.qr_mm
                        form_table = source.find_parent("table", class_="tabel-ttd")
                        if form_table is not None:
                            # kolom formulir lebih sempit: QR tidak boleh melebihi lebar kolom
                            first_row = form_table.find("tr")
                            columns = len(first_row.find_all(["td", "th"], recursive=False))
                            width_mm = min(self.qr_mm, self.content_width_pt * 25.4 / 72 / columns - 4)
                        width = width_mm * 72 / 25.4
                    paragraph.add_run().add_picture(io.BytesIO(data), width=Pt(width))
                continue
            run = paragraph.add_run(text.upper() if self.eff(source, "text-transform") == "uppercase" else text)
            run.font.size = Pt(round(self.font_size(source) * 2) / 2)
            family = self.font_family(source)
            set_run_font(run, family)
            weight = self.eff(source, "font-weight", "normal")
            run.bold = weight in ("bold", "bolder") or (weight.isdigit() and int(weight) >= 600)
            run.italic = self.eff(source, "font-style") == "italic"
            run.underline = "underline" in (self.eff(source, "text-decoration") or "")
            color = parse_color(self.eff(source, "color"))
            if color and color != "191919":
                run.font.color.rgb = RGBColor.from_string(color)

    # ----- Tabel -----------------------------------------------------------
    def container_width(self, container):
        if isinstance(container, _Cell):
            return (container.width or Pt(self.content_width_pt)) / 12700.0
        return self.content_width_pt

    def add_table(self, container, rows, cols):
        if isinstance(container, _Cell):
            return container.add_table(rows, cols)
        return container.add_table(rows, cols)

    def prepare_table_slot(self, margin_top):
        """Tabel yang berurutan akan menyatu di Word; sisipkan paragraf pemisah kecil."""
        margin_top += self.pending_before
        self.pending_before = 0.0
        if self.last_was_table and margin_top:
            spacer = self.doc.add_paragraph()
            spacer.paragraph_format.space_before = Pt(0)
            spacer.paragraph_format.space_after = Pt(0)
            spacer.paragraph_format.line_spacing = Pt(max(margin_top, 1))
            spacer.add_run("").font.size = Pt(1)
            if self.pending_page_break:
                spacer.paragraph_format.page_break_before = True
                self.pending_page_break = False
            margin_top = 0.0
        elif self.last_was_table:
            spacer = self.doc.add_paragraph()
            spacer.paragraph_format.space_after = Pt(0)
            spacer.paragraph_format.space_before = Pt(0)
            run = spacer.add_run("")
            run.font.size = Pt(1)
            spacer.paragraph_format.line_spacing = Pt(1)
            if self.pending_page_break:
                spacer.paragraph_format.page_break_before = True
                self.pending_page_break = False
        elif self.pending_page_break:
            spacer = self.doc.add_paragraph()
            spacer.paragraph_format.page_break_before = True
            spacer.paragraph_format.line_spacing = Pt(1)
            self.pending_page_break = False
        if margin_top and self.last_par is not None and not self.last_was_table:
            self.last_par.paragraph_format.space_after = Pt((self.last_par.paragraph_format.space_after or Pt(0)).pt + margin_top)

    def finish_table(self, margin_bottom):
        self.last_was_table = True
        self.last_par = None
        self.pending_before += margin_bottom

    def convert_table(self, element, container):
        style = self.style(element)
        size = self.font_size(element)
        margin = self.element_margins(element)
        left_margin = margin[3]

        rows = []
        for tr in element.find_all("tr"):
            if tr.find_parent("table") is element:
                rows.append([c for c in tr.find_all(["td", "th"], recursive=False)])
        if not rows:
            return
        n_cols = max(sum(int(c.get("colspan", 1)) for c in row) for row in rows)

        available = self.container_width(container)
        width_style = style.get("width")
        if width_style and width_style.endswith("%"):
            table_width = available * float(width_style[:-1]) / 100
        elif width_style and parse_length(width_style) is not None:
            table_width = min(parse_length(width_style), available)
        else:
            table_width = available
        table_width -= left_margin
        col_widths = self.compute_col_widths(rows, n_cols, table_width)

        first_cell = rows[0][0]
        first_style = self.style(first_cell)
        first_padding = parse_length(first_style.get("padding-left"), self.font_size(first_cell))
        if first_padding is None and first_style.get("padding"):
            first_padding = (parse_box(first_style["padding"], self.font_size(first_cell)) or (0, 0, 0, 0))[3]
        self.prepare_table_slot(margin[0])
        table = self.add_table(container, len(rows), n_cols)
        set_table_props(table, sum(col_widths), indent_pt=left_margin + (first_padding or 0))
        for index, width in enumerate(col_widths):
            table.columns[index].width = Pt(width)

        avoid_split = "page-break-inside" in self.style(element) or "tabel-ttd" in element.get("class", [])
        for r_index, row in enumerate(rows):
            col = 0
            set_row_props(table.rows[r_index], cant_split=True)
            for cell_el in row:
                span = int(cell_el.get("colspan", 1))
                cell = table.cell(r_index, col)
                if span > 1:
                    cell = cell.merge(table.cell(r_index, col + span - 1))
                cell.width = Pt(sum(col_widths[col : col + span]))
                cstyle = self.style(cell_el)
                csize = self.font_size(cell_el)
                padding = parse_box(cstyle.get("padding"), csize) or (0, 0, 0, 0)
                for side, idx in (("top", 0), ("right", 1), ("bottom", 2), ("left", 3)):
                    value = parse_length(cstyle.get(f"padding-{side}"), csize)
                    if value is not None:
                        padding = tuple(value if i == idx else p for i, p in enumerate(padding))
                borders = {}
                if cstyle.get("border"):
                    spec = parse_border(cstyle["border"], csize)
                    if spec:
                        borders = {side: spec for side in ("top", "right", "bottom", "left")}
                for side in ("top", "right", "bottom", "left"):
                    if cstyle.get(f"border-{side}"):
                        spec = parse_border(cstyle[f"border-{side}"], csize)
                        if spec:
                            borders[side] = spec
                fill = parse_color(cstyle.get("background-color") or cstyle.get("background"))
                valign = {"top": "top", "middle": "center", "bottom": "bottom"}.get(cstyle.get("vertical-align", ""), "center" if cell_el.name == "th" else "top")
                set_cell_props(cell, borders=borders or None, fill=fill, margins=padding, valign=valign)
                self.convert_children(cell_el, cell, cell_el)
                col += span
        self.finish_table(margin[2])

    def compute_col_widths(self, rows, n_cols, table_width):
        specs = [None] * n_cols
        for row in rows:
            col = 0
            for cell in row:
                span = int(cell.get("colspan", 1))
                width = self.style(cell).get("width")
                if span == 1 and width and specs[col] is None:
                    if width.endswith("%"):
                        specs[col] = table_width * float(width[:-1]) / 100
                    else:
                        specs[col] = parse_length(width)
                col += span

        # kolom label: lebarkan sesuai teks terpanjang agar tidak terbelah baris
        for row in rows:
            col = 0
            for cell in row:
                span = int(cell.get("colspan", 1))
                if span == 1 and col == 0 and "label" in cell.get("class", []) or (
                    span == 1 and col == 0 and len(row) >= 3 and specs[0] is not None and cell.get_text(strip=True) and row[1].get_text(strip=True) == ":"
                ):
                    size = self.font_size(cell)
                    family = self.font_family(cell)
                    needed = measure(cell.get_text(" ", strip=True), family, False, size) + 8
                    specs[0] = max(specs[0] or 0, needed)
                col += span

        known = sum(w for w in specs if w)
        unknown = [i for i, w in enumerate(specs) if not w]
        if unknown:
            share = max((table_width - known) / len(unknown), 30)
            for i in unknown:
                specs[i] = share
        # lebar minimum: kata terpanjang pada kolom harus muat tanpa terpotong
        minimums = [0.0] * n_cols
        for row in rows:
            col = 0
            for cell in row:
                span = int(cell.get("colspan", 1))
                if span == 1:
                    size = self.font_size(cell)
                    bold = self.eff(cell, "font-weight", "normal") in ("bold", "bolder")
                    cell_text = cell.get_text(" ", strip=True)
                    if self.eff(cell, "text-transform") == "uppercase":
                        cell_text = cell_text.upper()
                    words = cell_text.split()
                    longest = max((measure(w, self.font_family(cell), bold, size) for w in words), default=0)
                    cstyle = self.style(cell)
                    pad = parse_box(cstyle.get("padding"), size) or (0, 0, 0, 0)
                    horizontal = (pad[1] + pad[3]) if cstyle.get("padding") else 0
                    minimums[col] = max(minimums[col], min(longest + horizontal + 8, table_width / 2))
                col += span
        deficit = sum(max(m - w, 0) for m, w in zip(minimums, specs))
        if deficit:
            specs = [max(w, m) for w, m in zip(specs, minimums)]
            surplus_cols = [i for i, (m, w) in enumerate(zip(minimums, specs)) if w > m + 1]
            overflow = sum(specs) - table_width
            if overflow > 0 and surplus_cols:
                room = sum(specs[i] - minimums[i] for i in surplus_cols)
                for i in surplus_cols:
                    specs[i] -= overflow * (specs[i] - minimums[i]) / room
        total = sum(specs)
        if total > table_width + 0.5:
            fixed_scale = table_width / total
            specs = [w * fixed_scale for w in specs]
        elif not unknown and total < table_width * 0.995 and any(
            (c.find_parent("table") and "%" in (self.style(c).get("width") or "")) for r in rows for c in r
        ):
            specs = [w * table_width / total for w in specs]
        return specs


def main():
    html_dir, out_dir = sys.argv[1], sys.argv[2]
    os.makedirs(out_dir, exist_ok=True)
    for path in sorted(glob.glob(os.path.join(html_dir, "*.html"))):
        name = os.path.splitext(os.path.basename(path))[0]
        converter = Converter(path)
        converter.qr_mm = float(os.environ.get("QR_COBA_MM") or QR_KHUSUS_MM.get(name, QR_MM))
        converter.convert()
        target = os.path.join(out_dir, name + ".docx")
        try:
            converter.doc.save(target)
            print("OK ", target)
        except PermissionError:
            print("DILEWATI (berkas sedang terbuka di Word, tutup lalu jalankan ulang):", target)


if __name__ == "__main__":
    main()
