"""Insert the HR-requested additions into the TICH ERP user guide (Word).

Run:  python build_guide.py
Reads the guide in Downloads, refuses to run twice, writes back to the same file.
"""

from docx import Document
from docx.shared import Inches, Pt
import pathlib
import sys

import guide_content_a as A
import guide_content_b as B
import guide_content_c as C

GUIDE = pathlib.Path(r"C:\Users\ADMIN\Downloads\TICH_ERP_Comprehensive_User_Guide.docx")
DIAGRAMS = pathlib.Path(r"C:\Users\ADMIN\Documents\tich-erp\guide-work\diagrams")
TEXT_WIDTH = 6.6

# anchor heading text -> blocks, in document order
PLAN = [
    ("Platform map (how users land after sign-in)", A.FRONT),
    ("Institution-wide roles", B.MATRIX),
    ("Institution-wide roles", B.DUTIES),
    ("Institution-wide roles", B.DATA),
    ("Notifications and email", C.WORKFLOWS),
    ("Notifications and email", C.DAILY),
    ("Master role directory (catalog)", C.AUTOMATION),
    (None, C.TIMELINE),  # append at the end
]

GUARD = "Definitions and acronyms"


def find_anchor(doc, text):
    for p in doc.paragraphs:
        if p.text.strip() == text and p.style.name.startswith("Heading"):
            return p
    raise SystemExit(f"anchor heading not found: {text!r}")


def new_para(doc, text, style):
    p = doc.add_paragraph()
    p.style = doc.styles[style]
    if text:
        p.add_run(text)
    return p


def write_table(doc, header, rows, widths, size):
    tbl = doc.add_table(rows=1, cols=len(header))
    tbl.style = doc.styles["Plain Table 1"]
    tbl.autofit = False
    for i, cell in enumerate(tbl.rows[0].cells):
        run = cell.paragraphs[0].add_run(header[i])
        run.bold = True
        run.font.size = Pt(size)
    for row in rows:
        cells = tbl.add_row().cells
        for i, value in enumerate(row):
            run = cells[i].paragraphs[0].add_run(value)
            run.font.size = Pt(size)
    for i, w in enumerate(widths):
        tbl.columns[i].width = Inches(w)
    for row in tbl.rows:
        for i, cell in enumerate(row.cells):
            cell.width = Inches(widths[i])
    return tbl


def emit(doc, blocks, anchor):
    """Build blocks at the end of the body, then move them before the anchor."""
    made = []
    for kind, *args in blocks:
        if kind == "h1":
            made.append(new_para(doc, args[0], "Heading 1")._p)
        elif kind == "h2":
            made.append(new_para(doc, args[0], "Heading 2")._p)
        elif kind == "h3":
            made.append(new_para(doc, args[0], "Heading 3")._p)
        elif kind == "p":
            made.append(new_para(doc, args[0], "Normal")._p)
        elif kind == "b":
            for item in args[0]:
                made.append(new_para(doc, item, "List Bullet")._p)
        elif kind == "table":
            header, rows, widths, size = args
            assert len(header) == len(widths), header
            for r in rows:
                assert len(r) == len(header), r[:2]
            made.append(write_table(doc, header, rows, widths, size)._tbl)
        elif kind == "pic":
            p = new_para(doc, "", "Normal")
            p.add_run().add_picture(str(DIAGRAMS / f"{args[0]}.png"), width=Inches(TEXT_WIDTH))
            made.append(p._p)
        else:
            raise SystemExit(f"unknown block {kind!r}")
    if anchor is None:
        return
    for el in made:
        anchor._p.addprevious(el)


def set_cell(cell, text):
    p = cell.paragraphs[0]
    if p.runs:
        p.runs[0].text = text
        for extra in p.runs[1:]:
            extra.text = ""
    else:
        p.add_run(text)


def fix_stale_roles(doc):
    """Retired role names in the existing tables must not contradict the new matrix."""
    aid_table = None
    for t in doc.tables:
        head = [c.text.strip() for c in t.rows[0].cells]
        if head[:2] == ["Role", "Home lane"]:
            aid_table = t
            for row in t.rows[1:]:
                role = row.cells[0].text.strip()
                if role.startswith("Financial Aid Officer"):
                    set_cell(row.cells[1], "Finance and Administration (aid screens)")
                elif role == "Administration Financial Aid Officer":
                    set_cell(row.cells[0], "Administration Manager (aid work)")
        elif head[:2] == ["Department/module", "Role"]:
            for row in t.rows[1:]:
                if row.cells[1].text.strip() == "Administration Financial Aid Officer":
                    set_cell(row.cells[0], "Administration")
                    set_cell(row.cells[1], "Administration Manager")
                    set_cell(row.cells[2], "administration plus administration financial aid")
    if aid_table is None:
        raise SystemExit("financial aid table not found")
    note = new_para(
        doc,
        "The Financial Aid Officer and Financial Aid Manager roles exist in the system's role "
        "catalogue, but the aid screens themselves are reached from Finance and Administration. A "
        "person doing aid work is therefore given one of those department roles as well, and any "
        "release of money is signed by Finance like any other payment.",
        "Normal",
    )
    aid_table._tbl.addnext(note._p)


def main():
    target = pathlib.Path(sys.argv[1]) if len(sys.argv) > 1 else GUIDE
    doc = Document(str(target))
    if any(p.text.strip() == GUARD for p in doc.paragraphs):
        raise SystemExit("Additions already present - refusing to run twice.")
    for anchor_text, blocks in PLAN:
        anchor = find_anchor(doc, anchor_text) if anchor_text else None
        emit(doc, blocks, anchor)
    fix_stale_roles(doc)
    doc.save(str(target))
    print(f"saved {target}  paragraphs={len(doc.paragraphs)} tables={len(doc.tables)}")


if __name__ == "__main__":
    main()
