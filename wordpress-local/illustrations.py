"""Ilustrasi vektor produk (kotak 400x400). Dipakai build.py untuk membuat gambar pengganti sampai foto asli tersedia.
Setiap fungsi mengembalikan potongan SVG yang digambar di tengah (0,0) lalu dibungkus oleh fungsi svg()."""

GOLD = "#C9962C"; GOLD_L = "#E8CB78"; GOLD_D = "#9A7220"
BG = {
    "Alkitab": ("#f1ebdd", "#dccfb4"), "Buku Rohani": ("#f3e8e5", "#dcc6c1"), "Perhiasan Rohani": ("#efede9", "#d3cfc6"),
    "Merchandise": ("#e7eeea", "#c9d9d0"), "Dekorasi Rumah": ("#eee9f2", "#d3c9df"), "Paket Hadiah": ("#f5eadf", "#e5cdb0"),
}

def shadow(cx=0, cy=120, rx=90, ry=9):
    return f'<ellipse cx="{cx}" cy="{cy}" rx="{rx}" ry="{ry}" fill="#000" opacity=".14"/>'

def cross(x, y, h, w, fill, rx=2):
    """salib dengan pusat di (x, y), tinggi h, tebal w."""
    return (f'<rect x="{x - w/2}" y="{y - h/2}" width="{w}" height="{h}" rx="{rx}" fill="{fill}"/>'
            f'<rect x="{x - h*0.3}" y="{y - h*0.2 - w/2}" width="{h*0.6}" height="{w}" rx="{rx}" fill="{fill}"/>')

def bible(c, d, acc, zipper=False, ribbon="#b03a2e", kids=False):
    z = (f'<path d="M-62 -90H60Q72 -90 72 -78V78Q72 90 60 90H-62" fill="none" stroke="{acc}" stroke-width="3" stroke-dasharray="2 3.5" stroke-linecap="round"/>') if zipper else ""
    face = (f'<circle cx="14" cy="-24" r="30" fill="{acc}" opacity=".95"/>' + cross(14, -24, 40, 9, c)) if kids else (cross(14, -28, 84, 10, acc))
    lines = '' if kids else f'<rect x="-14" y="54" width="68" height="6" rx="3" fill="{acc}" opacity=".75"/><rect x="-2" y="68" width="44" height="5" rx="2.5" fill="{acc}" opacity=".6"/>'
    if kids: lines = f'<rect x="-16" y="30" width="72" height="8" rx="4" fill="{acc}" opacity=".8"/><rect x="-4" y="46" width="48" height="6" rx="3" fill="{acc}" opacity=".6"/>'
    return (shadow(0, 118, 88, 9)
        + f'<rect x="-69" y="-96" width="150" height="200" rx="5" fill="#efe5cb"/><rect x="-66" y="-94" width="150" height="200" rx="5" fill="#f7f0dd"/>'
        + f'<rect x="-75" y="-100" width="150" height="200" rx="6" fill="{c}"/>'
        + f'<rect x="-75" y="-100" width="22" height="200" rx="6" fill="{d}"/><rect x="-52" y="-100" width="2" height="200" fill="#fff" opacity=".14"/>'
        + z + face + lines
        + f'<path d="M44 100v30l-9-8-9 8v-30z" fill="{ribbon}"/>')

def books(cols):
    out = shadow(0, 112, 110, 9)
    y = 40
    for i, (c, band) in enumerate(cols):
        x = -95 + (i % 2) * 14 - 7
        w = 190 - (i % 2) * 14
        out += (f'<rect x="{x}" y="{y}" width="{w}" height="46" rx="4" fill="{c}"/>'
                f'<rect x="{x + w - 16}" y="{y + 4}" width="12" height="38" rx="2" fill="#f4ecd8"/>'
                f'<rect x="{x + 14}" y="{y}" width="4" height="46" fill="{band}"/><rect x="{x + 22}" y="{y}" width="2" height="46" fill="{band}" opacity=".7"/>'
                f'<rect x="{x + 60}" y="{y + 19}" width="{w - 110}" height="6" rx="3" fill="{band}" opacity=".75"/>')
        y -= 50
    top_x = -95 + ((len(cols) - 1) % 2) * 14 - 7
    return out + f'<path d="M{top_x + 40} {y + 50 - 4}v34l-8-7-8 7v-34z" fill="#b03a2e"/>'

def necklace(dove=False):
    chain = f'<path d="M-105 -150Q0 150 105 -150" fill="none" stroke="{GOLD_D}" stroke-width="4" stroke-dasharray="1.5 6.5" stroke-linecap="round"/>'
    chain2 = f'<path d="M-105 -150Q0 150 105 -150" fill="none" stroke="{GOLD_L}" stroke-width="2.2" stroke-dasharray="1.5 6.5" stroke-linecap="round" transform="translate(0 -1)"/>'
    if dove:
        pend = ('<g transform="translate(0 52)"><circle r="56" fill="#e8e6e1"/><circle r="56" fill="none" stroke="#b9b6ad" stroke-width="3"/>'
                '<path d="M-34 10Q-22 -28 22 -22Q42 -18 38 -4Q18 4 6 22Q-6 38 -34 10Z" fill="#fff" stroke="#b9b6ad" stroke-width="2"/>'
                '<path d="M-8 4Q10 -40 40 -46Q26 -20 20 -2Z" fill="#f1efe9" stroke="#b9b6ad" stroke-width="2"/><circle cx="26" cy="-14" r="2.4" fill="#555"/>'
                '<path d="M38 -6l12 3-12 4z" fill="#d49a2a"/></g>')
        ring = '<circle cx="0" cy="-16" r="9" fill="none" stroke="#b9b6ad" stroke-width="5"/>'
    else:
        pend = ('<g transform="translate(0 56)">' + cross(0, 0, 100, 22, "url(#gd)", 4) +
                '<circle cx="0" cy="-8" r="7" fill="#fff" opacity=".9"/><path d="M-9 -40v80" stroke="#fff" stroke-width="2" opacity=".35"/></g>')
        ring = f'<circle cx="0" cy="-8" r="9" fill="none" stroke="{GOLD_D}" stroke-width="5"/>'
    defs = f'<defs><linearGradient id="gd" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{GOLD_L}"/><stop offset="1" stop-color="{GOLD_D}"/></linearGradient></defs>'
    return defs + chain + chain2 + ring + pend

def ring():
    return (f'<defs><linearGradient id="rg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{GOLD_L}"/><stop offset="1" stop-color="{GOLD_D}"/></linearGradient></defs>'
            + shadow(0, 120, 92, 9)
            + '<circle cx="0" cy="22" r="74" fill="none" stroke="url(#rg)" stroke-width="24"/>'
            + '<circle cx="0" cy="22" r="61" fill="none" stroke="#000" stroke-opacity=".12" stroke-width="2"/>'
            + '<rect x="-26" y="-70" width="52" height="46" rx="10" fill="url(#rg)"/>' + cross(0, -47, 30, 8, "#5c4413", 1.5))

def bracelet():
    return (shadow(0, 130, 100, 9)
        + '<circle cx="0" cy="10" r="84" fill="none" stroke="#7a4f33" stroke-width="5"/>'
        + f'<circle cx="0" cy="10" r="84" fill="none" stroke="{GOLD}" stroke-width="17" stroke-dasharray="0.1 26.3" stroke-linecap="round"/>'
        + f'<circle cx="0" cy="10" r="84" fill="none" stroke="#fff" stroke-opacity=".35" stroke-width="5" stroke-dasharray="0.1 26.3" stroke-linecap="round" transform="translate(-3 -3)"/>'
        + '<g transform="translate(0 104)">' + cross(0, 18, 46, 11, GOLD_D, 2) + '</g>')

def tee(c, print_c):
    return (shadow(0, 118, 100, 8)
        + f'<path d="M-82 -88L-40 -106Q0 -76 40 -106L82 -88L118 -44L88 -22L72 -40V100Q0 110 -72 100V-40L-88 -22L-118 -44Z" fill="{c}"/>'
        + '<path d="M-40 -106Q0 -76 40 -106L34 -112Q0 -86 -34 -112Z" fill="#000" opacity=".18"/>'
        + '<path d="M-72 -40V100Q-36 106 0 106V-70Z" fill="#000" opacity=".05"/>'
        + cross(0, -18, 62, 9, print_c) + f'<rect x="-32" y="28" width="64" height="6" rx="3" fill="{print_c}" opacity=".8"/><rect x="-22" y="42" width="44" height="5" rx="2.5" fill="{print_c}" opacity=".6"/>')

def tote():
    return (shadow(0, 130, 96, 8)
        + '<path d="M-40 -34V-74Q-40 -112 0 -112Q40 -112 40 -74V-34" fill="none" stroke="#b9a578" stroke-width="11" stroke-linecap="round"/>'
        + '<rect x="-82" y="-36" width="164" height="168" rx="6" fill="#eadfc4"/><rect x="-82" y="-36" width="164" height="16" fill="#d9ccab"/>'
        + '<path d="M-82 -20H82" stroke="#bfae84" stroke-width="2" stroke-dasharray="4 4"/>'
        + cross(0, 36, 60, 9, "#2E4A8B") + '<rect x="-38" y="84" width="76" height="6" rx="3" fill="#2E4A8B" opacity=".75"/><rect x="-26" y="98" width="52" height="5" rx="2.5" fill="#2E4A8B" opacity=".55"/>')

def mug():
    return (shadow(0, 100, 92, 8)
        + '<path d="M62 -28H86Q112 -28 112 2Q112 32 86 32H62" fill="none" stroke="#d6d1c4" stroke-width="15"/>'
        + '<rect x="-64" y="-62" width="128" height="160" rx="16" fill="#fff"/><rect x="38" y="-62" width="26" height="160" rx="12" fill="#000" opacity=".06"/>'
        + '<ellipse cx="0" cy="-62" rx="64" ry="13" fill="#f2efe8"/><ellipse cx="0" cy="-62" rx="56" ry="9" fill="#5a3b2a"/>'
        + '<path d="M-14 -96q-8 -14 0 -26M10 -96q-8 -14 0 -26" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" opacity=".8"/>'
        + cross(-2, 16, 56, 9, "#2E4A8B") + '<rect x="-34" y="60" width="64" height="6" rx="3" fill="#2E4A8B" opacity=".7"/>')

def tumbler():
    return (shadow(0, 134, 70, 7)
        + '<defs><linearGradient id="tb" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#bfc7cb"/><stop offset=".35" stop-color="#eef2f3"/><stop offset="1" stop-color="#aab3b8"/></linearGradient></defs>'
        + '<path d="M-50 -92H50L42 124Q42 134 32 134H-32Q-42 134 -42 124Z" fill="url(#tb)"/>'
        + '<rect x="-56" y="-118" width="112" height="28" rx="9" fill="#2b2f33"/><rect x="-56" y="-100" width="112" height="6" fill="#000" opacity=".25"/>'
        + f'<rect x="-46" y="16" width="92" height="40" fill="{GOLD}" opacity=".9"/>' + cross(0, 36, 30, 6, "#fff", 1.5))

def stickers():
    return (shadow(0, 128, 100, 8) + '<g transform="rotate(-7)"><rect x="-96" y="-112" width="192" height="236" rx="8" fill="#fff"/><rect x="-96" y="-112" width="192" height="236" rx="8" fill="none" stroke="#e3dfd5" stroke-width="2"/>'
        + f'<circle cx="-46" cy="-62" r="34" fill="{GOLD}"/>' + cross(-46, -62, 40, 8, "#fff", 1.5)
        + '<rect x="2" y="-96" width="80" height="64" rx="12" fill="#2E4A8B"/><rect x="14" y="-76" width="56" height="6" rx="3" fill="#fff"/><rect x="14" y="-62" width="38" height="6" rx="3" fill="#fff" opacity=".7"/>'
        + '<path d="M-46 4l9 22 24 2-18 16 6 23-21-13-21 13 6-23-18-16 24-2z" fill="#d9534f"/>'
        + '<rect x="6" y="2" width="76" height="56" rx="28" fill="#3E7C74"/><path d="M44 16c-12 0-16 10-8 18l8 9 8-9c8-8 4-18-8-18z" fill="#fff"/>'
        + '<rect x="-80" y="70" width="162" height="34" rx="10" fill="#f1e3c0"/><rect x="-62" y="83" width="100" height="7" rx="3.5" fill="#8E6B17"/></g>')

def notebook(c, band):
    return (shadow(0, 118, 80, 8)
        + '<rect x="-64" y="-100" width="144" height="204" rx="6" fill="#efe5cb"/>'
        + f'<rect x="-70" y="-104" width="144" height="204" rx="6" fill="{c}"/><rect x="-70" y="-104" width="14" height="204" rx="6" fill="#000" opacity=".14"/>'
        + f'<rect x="38" y="-104" width="12" height="204" fill="{band}"/>'
        + '<rect x="-36" y="-66" width="62" height="64" rx="6" fill="#fff" opacity=".92"/>' + cross(-5, -34, 40, 8, c, 1.5)
        + '<rect x="-34" y="20" width="58" height="6" rx="3" fill="#fff" opacity=".8"/><rect x="-34" y="34" width="40" height="5" rx="2.5" fill="#fff" opacity=".6"/>'
        + f'<g transform="rotate(24 100 40)"><rect x="92" y="-60" width="14" height="150" rx="5" fill="{GOLD}"/><path d="M92 90h14l-7 22z" fill="#2b2f33"/></g>')

def cards():
    out = shadow(0, 126, 110, 8)
    for ang, col, dx in ((-14, "#f3d9c4", -34), (0, "#d7e5dc", 0), (14, "#dcdff0", 34)):
        out += (f'<g transform="translate({dx} 6) rotate({ang} 0 110)"><rect x="-55" y="-86" width="110" height="170" rx="8" fill="{col}"/>'
                f'<rect x="-55" y="-86" width="110" height="170" rx="8" fill="none" stroke="#fff" stroke-opacity=".7" stroke-width="3"/>'
                + cross(0, -34, 46, 8, "#8E6B17", 1.5) + '<rect x="-34" y="20" width="68" height="5" rx="2.5" fill="#5b5648" opacity=".55"/><rect x="-26" y="34" width="52" height="5" rx="2.5" fill="#5b5648" opacity=".4"/></g>')
    return out

def sign():
    grain = ''.join(f'<path d="M-112 {y}Q-40 {y + dy} 30 {y}T112 {y + 1}" fill="none" stroke="#8a5f38" stroke-opacity=".35" stroke-width="2"/>' for y, dy in ((-46, 4), (-20, -4), (6, 4), (32, -3), (54, 3)))
    return (shadow(0, 108, 130, 8)
        + '<path d="M-88 -66Q0 -132 88 -66" fill="none" stroke="#c9b48a" stroke-width="5" stroke-linecap="round"/>'
        + '<rect x="-124" y="-72" width="248" height="148" rx="7" fill="#b98a5c"/>' + grain
        + '<rect x="-124" y="-72" width="248" height="10" rx="5" fill="#fff" opacity=".12"/>'
        + '<circle cx="-104" cy="-52" r="4" fill="#6b4a2b"/><circle cx="104" cy="-52" r="4" fill="#6b4a2b"/>'
        + '<rect x="-72" y="-34" width="144" height="12" rx="6" fill="#fff" opacity=".92"/><rect x="-92" y="-8" width="184" height="12" rx="6" fill="#fff" opacity=".92"/>'
        + '<rect x="-56" y="18" width="112" height="12" rx="6" fill="#fff" opacity=".92"/><rect x="-30" y="42" width="60" height="9" rx="4.5" fill="#f1d58a"/>')

def woodcross():
    return ('<rect x="-30" y="-110" width="64" height="238" rx="5" fill="#000" opacity=".1"/><rect x="-86" y="-52" width="176" height="54" rx="5" fill="#000" opacity=".1" transform="translate(4 4)"/>'
        + '<rect x="-30" y="-120" width="60" height="240" rx="4" fill="#8f5e34"/><rect x="-84" y="-60" width="168" height="54" rx="4" fill="#9c6a3c"/>'
        + '<rect x="-30" y="-60" width="60" height="54" fill="#8f5e34"/>'
        + ''.join(f'<path d="M{x} -118V118" stroke="#5e3c1f" stroke-opacity=".35" stroke-width="2"/>' for x in (-14, 2, 16))
        + ''.join(f'<path d="M-82 {y}H82" stroke="#5e3c1f" stroke-opacity=".3" stroke-width="2"/>' for y in (-44, -26))
        + '<circle cx="0" cy="-33" r="4" fill="#5e3c1f" opacity=".7"/>')

def calendar():
    rings = ''.join(f'<rect x="{x}" y="-104" width="7" height="22" rx="3" fill="#6b6b66"/>' for x in range(-84, 84, 24))
    cells = ''.join(f'<rect x="{-76 + c * 26}" y="{22 + r * 22}" width="18" height="14" rx="3" fill="#d9d4c8"/>' for r in range(4) for c in range(6))
    return (shadow(0, 118, 118, 8)
        + '<path d="M-100 112L-88 -90H88L100 112Z" fill="#d9d1bd"/>'
        + '<rect x="-96" y="-88" width="192" height="196" rx="6" fill="#fff"/><rect x="-96" y="-88" width="192" height="46" rx="6" fill="#3E7C74"/><rect x="-96" y="-56" width="192" height="14" fill="#3E7C74"/>'
        + '<text x="0" y="-56" text-anchor="middle" font-family="Roboto,Arial,sans-serif" font-size="22" font-weight="700" fill="#fff">2027</text>'
        + '<rect x="-76" y="-26" width="152" height="38" rx="4" fill="#f1e3c0"/>' + cross(0, -7, 24, 5, "#8E6B17", 1) + cells + rings)

def gift(c, lid, ribbon):
    return (shadow(0, 124, 108, 9)
        + f'<rect x="-88" y="-18" width="176" height="136" rx="6" fill="{c}"/><rect x="-88" y="-18" width="176" height="136" rx="6" fill="#000" opacity=".06"/>'
        + f'<rect x="-98" y="-56" width="196" height="46" rx="6" fill="{lid}"/>'
        + f'<rect x="-15" y="-56" width="30" height="174" fill="{ribbon}"/><rect x="-15" y="-56" width="30" height="46" fill="{ribbon}"/>'
        + f'<ellipse cx="-30" cy="-76" rx="34" ry="22" fill="{ribbon}" transform="rotate(-24 -30 -76)"/><ellipse cx="30" cy="-76" rx="34" ry="22" fill="{ribbon}" transform="rotate(24 30 -76)"/>'
        + f'<ellipse cx="-30" cy="-76" rx="18" ry="10" fill="#000" opacity=".12" transform="rotate(-24 -30 -76)"/><ellipse cx="30" cy="-76" rx="18" ry="10" fill="#000" opacity=".12" transform="rotate(24 30 -76)"/>'
        + f'<circle cx="0" cy="-58" r="13" fill="{ribbon}"/><circle cx="-4" cy="-62" r="4" fill="#fff" opacity=".35"/>')

def svg(uid, cat, body, scale=1.0, dy=0):
    a, b = BG[cat]
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400" preserveAspectRatio="xMidYMid slice" role="img" aria-hidden="true">'
            f'<defs><linearGradient id="bg{uid}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{a}"/><stop offset="1" stop-color="{b}"/></linearGradient></defs>'
            f'<rect width="400" height="400" fill="url(#bg{uid})"/><g transform="translate(200 {200 + dy}) scale({scale})">{body}</g></svg>')

NAVY, NAVY_D = "#2E4A8B", "#1B2A49"
BY_SKU = {
    "ALK-001": ("Alkitab", lambda: bible(NAVY, NAVY_D, GOLD)),
    "ALK-002": ("Alkitab", lambda: bible("#7a4a2b", "#52301b", GOLD_L, zipper=True)),
    "ALK-003": ("Alkitab", lambda: bible("#7A1F2B", "#4a1019", GOLD_L, ribbon="#C9962C")),
    "ALK-004": ("Alkitab", lambda: bible("#2f6b57", "#1d4538", "#f1e3c0")),
    "ALK-005": ("Alkitab", lambda: bible("#e2a72e", "#b97f10", "#fff", ribbon="#2E4A8B", kids=True)),
    "ALK-006": ("Alkitab", lambda: bible("#8a9a78", "#63725a", "#fff", ribbon="#C9962C")),
    "BKU-001": ("Buku Rohani", lambda: books([("#C9962C", "#8E6B17"), ("#2E4A8B", "#E8CB78"), ("#7A1F2B", "#E8CB78")])),
    "BKU-002": ("Buku Rohani", lambda: books([("#3E7C74", "#f1e3c0"), ("#7A1F2B", "#E8CB78")])),
    "BKU-003": ("Buku Rohani", lambda: books([("#2E4A8B", "#E8CB78"), ("#C9962C", "#fff"), ("#3E7C74", "#f1e3c0"), ("#7A1F2B", "#E8CB78")])),
    "BKU-004": ("Buku Rohani", lambda: notebook("#e8a33a", "#d9534f")),
    "PRH-001": ("Perhiasan Rohani", lambda: necklace()),
    "PRH-002": ("Perhiasan Rohani", lambda: ring()),
    "PRH-003": ("Perhiasan Rohani", lambda: bracelet()),
    "PRH-004": ("Perhiasan Rohani", lambda: necklace(dove=True)),
    "MRC-001": ("Merchandise", lambda: tee(NAVY, "#fff")),
    "MRC-002": ("Merchandise", lambda: tote()),
    "MRC-003": ("Merchandise", lambda: mug()),
    "MRC-004": ("Merchandise", lambda: tumbler()),
    "MRC-005": ("Merchandise", lambda: stickers()),
    "MRC-006": ("Merchandise", lambda: notebook("#3E7C74", GOLD)),
    "MRC-007": ("Merchandise", lambda: cards()),
    "DKR-001": ("Dekorasi Rumah", lambda: sign()),
    "DKR-002": ("Dekorasi Rumah", lambda: woodcross()),
    "DKR-003": ("Dekorasi Rumah", lambda: calendar()),
    "PKT-001": ("Paket Hadiah", lambda: gift(NAVY, "#3b5aa3", GOLD)),
    "PKT-002": ("Paket Hadiah", lambda: gift("#3E7C74", "#4f9187", "#f1e3c0")),
    "PKT-003": ("Paket Hadiah", lambda: gift("#7A1F2B", "#8f2c39", GOLD_L)),
}
SCALE = {"ALK-003": 0.74, "DKR-001": 0.95}

def all_svgs():
    out = {}
    for i, (sku, (cat, fn)) in enumerate(BY_SKU.items()):
        out[sku] = svg(sku.replace("-", ""), cat, fn(), SCALE.get(sku, 1.0))
    return out
