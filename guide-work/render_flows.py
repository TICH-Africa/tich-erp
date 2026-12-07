"""Render left-to-right approval-flow diagrams for the ERP user guide.

Layout is designed in print points at TARGET_IN wide, so every diagram prints with
the same text size no matter how many steps it has.
"""

from PIL import Image, ImageDraw, ImageFont
import pathlib

OUT = pathlib.Path(r"C:\Users\ADMIN\Documents\tich-erp\guide-work\diagrams")
OUT.mkdir(parents=True, exist_ok=True)
FONT_DIR = r"C:\Windows\Fonts"

TARGET_IN = 6.5          # width the image is placed at in Word
DPI = 72 * 4             # 4x supersample -> ~286 dpi at print size
S = DPI // 72            # design units are points


def font(name, pt):
    return ImageFont.truetype(str(pathlib.Path(FONT_DIR) / name), int(round(pt * S)))


INK = (31, 41, 55)
ACTOR = (103, 110, 118)
BOX_FILL = (245, 248, 252)
BOX_LINE = (148, 168, 190)
ARROW = (90, 108, 132)
START_FILL = (232, 243, 233)
START_LINE = (104, 160, 112)
END_FILL = (236, 240, 249)
END_LINE = (110, 128, 188)

LABEL_PT = 9.5
ACTOR_PT = 7.6
PAD_PT = 8.0
GAP_PT = 15.0
MARGIN_PT = 6.0


def wrap(draw, text, f, max_w):
    words, lines, line = text.split(), [], ""
    for w in words:
        trial = (line + " " + w).strip()
        if draw.textlength(trial, font=f) <= max_w:
            line = trial
        else:
            if line:
                lines.append(line)
            line = w
    if line:
        lines.append(line)
    return lines


def render(path_stem, title, steps):
    """steps: list of dicts with actor, label, tone ('start' | 'end' | 'work')."""
    canvas_w = TARGET_IN * 72 - 2 * MARGIN_PT
    n = len(steps)
    box_w = (canvas_w - (n - 1) * GAP_PT) / n

    f_actor = font("segoeuil.ttf", ACTOR_PT)
    f_label = font("segoeui.ttf", LABEL_PT)
    line_h = LABEL_PT * 1.34
    probe = ImageDraw.Draw(Image.new("RGB", (10, 10)))
    inner = box_w - 2 * PAD_PT
    cells = [wrap(probe, s["label"], f_label, inner * S) for s in steps]
    max_lines = max(len(c) for c in cells)
    box_h = PAD_PT * 2 + ACTOR_PT * 1.55 + max_lines * line_h

    width = int(round((canvas_w + 2 * MARGIN_PT) * S))
    height = int(round((box_h + 2 * MARGIN_PT) * S))
    img = Image.new("RGB", (width, height), "white")
    d = ImageDraw.Draw(img)

    top = MARGIN_PT
    x = MARGIN_PT
    for i, (s, lines) in enumerate(zip(steps, cells)):
        tone = s.get("tone", "work")
        fill, line = (
            (START_FILL, START_LINE)
            if tone == "start"
            else (END_FILL, END_LINE)
            if tone == "end"
            else (BOX_FILL, BOX_LINE)
        )
        x0, y0 = x * S, top * S
        x1, y1 = (x + box_w) * S, (top + box_h) * S
        d.rounded_rectangle([x0, y0, x1, y1], radius=6 * S, fill=fill, outline=line, width=1 * S)
        d.text((x0 + PAD_PT * S, y0 + PAD_PT * S), s["actor"].upper(), font=f_actor, fill=ACTOR)
        ty = y0 + (PAD_PT + ACTOR_PT * 1.55) * S
        for ln in lines:
            d.text((x0 + PAD_PT * S, ty), ln, font=f_label, fill=INK)
            ty += line_h * S
        if i < n - 1:
            ay = int((top + box_h / 2) * S)
            ax0 = int((x + box_w + 3) * S)
            ax1 = int((x + box_w + GAP_PT - 3) * S)
            head = int(4.2 * S)
            d.line([ax0, ay, ax1 - head, ay], fill=ARROW, width=int(1.1 * S))
            d.polygon(
                [(ax1, ay), (ax1 - head * 1.7, ay - head), (ax1 - head * 1.7, ay + head)],
                fill=ARROW,
            )
        x += box_w + GAP_PT

    img.save(OUT / f"{path_stem}.png")
    return OUT / f"{path_stem}.png", (width, height, box_h)
