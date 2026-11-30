import math, random, sys, functools
from PIL import Image, ImageDraw, ImageFont, ImageFilter

W, H, FPS = 1920, 1080, 30
DUR = 59.0
FD = "/usr/share/fonts/opentype/inter/"

BG = (10, 20, 16)
GREEN = (0, 122, 61)
NAVY = (0, 51, 102)
DKGREEN = (0, 78, 40)
LIME = (140, 200, 60)
GOLD = (246, 183, 20)
WHITE = (255, 255, 255)
RED = (232, 50, 45)
SIG_GREEN = (40, 230, 110)
GREY = (150, 160, 155)
import os as _os
TH = _os.environ.get("THEME", "dark")
if TH == "light":
    FG, ACC, BGC = NAVY, GREEN, (246, 248, 245)
    TRACK = (205, 215, 210)
    POLE = (120, 130, 125)
else:
    FG, ACC, BGC = WHITE, GOLD, (0, 34, 40)
    TRACK = (40, 80, 80)
    POLE = (210, 215, 212)


@functools.lru_cache(None)
def font(size, kind="black_it"):
    import os
    fd = os.path.join(os.path.dirname(os.path.abspath(__file__)), "assets", "fonts") + "/"
    f, k = {"black_it": ("BC-BlackItalic.ttf", 1.2), "black": ("BC-Black.ttf", 1.2),
            "bold": ("B-SemiBold.ttf", 1.05), "semi": ("B-SemiBold.ttf", 1.05), "bold_it": ("B-BoldItalic.ttf", 1.08)}[kind]
    return ImageFont.truetype(fd + f, int(size * k))


@functools.lru_cache(None)
def sprite(text, size, color=WHITE, kind="black_it"):
    f = font(size, kind)
    l, t, r, b = f.getbbox(text)
    im = Image.new("RGBA", (r - l + 20, b - t + 20), (0, 0, 0, 0))
    ImageDraw.Draw(im).text((10 - l, 10 - t), text, font=f, fill=color + (255,))
    return im


def clamp(x, a=0.0, b=1.0):
    return max(a, min(b, x))


def prog(t, a, b):
    return clamp((t - a) / (b - a))


def eo(x):  # ease out cubic
    return 1 - (1 - x) ** 3


def eio(x):
    return 4 * x ** 3 if x < .5 else 1 - (-2 * x + 2) ** 3 / 2


def back(x, s=1.7):
    x -= 1
    return x * x * ((s + 1) * x + s) + 1


def place(base, sp, cx, cy, scale=1.0, alpha=1.0, anchor="c"):
    if alpha <= 0.01 or scale <= 0.01:
        return
    if abs(scale - 1) > 0.005:
        sp = sp.resize((max(1, int(sp.width * scale)), max(1, int(sp.height * scale))), Image.BILINEAR)
    if alpha < 0.999:
        a = sp.getchannel("A").point(lambda v: int(v * alpha))
        sp = sp.copy()
        sp.putalpha(a)
    x = int(cx - sp.width / 2) if anchor == "c" else int(cx)
    y = int(cy - sp.height / 2)
    base.alpha_composite(sp, (x, y)) if 0 <= x and 0 <= y and x + sp.width <= W and y + sp.height <= H else base.paste(sp, (x, y), sp)


def tc(color):
    return FG if color == WHITE else ACC if color == GOLD else color


def text(base, s, size, cx, cy, color=WHITE, kind="black_it", scale=1, alpha=1, raw=False):
    place(base, sprite(s, size, color if raw else tc(color), kind), cx, cy, scale, alpha)


@functools.lru_cache(None)
def shadow_sprite(s, size, kind):
    sp = sprite(s, size, (0, 0, 0), kind)
    pad = Image.new("RGBA", (sp.width + 40, sp.height + 40), (0, 0, 0, 0))
    pad.alpha_composite(sp, (20, 20))
    a = pad.getchannel("A").filter(ImageFilter.GaussianBlur(8)).point(lambda v: int(v * 0.85))
    pad.putalpha(a)
    return pad


# ---------- precomputed backgrounds ----------
def make_bg():
    if TH == "light":
        edge, mid, stripe = (226, 236, 230), (255, 255, 255), GREEN + (10,)
    else:
        edge, mid, stripe = (0, 26, 52), (0, 92, 56), WHITE + (9,)
    im = Image.new("RGB", (W, H), edge)
    v = Image.new("L", (W, H), 0)
    d = ImageDraw.Draw(v)
    for i in range(50):
        r = 1500 - i * 28
        d.ellipse((W * 0.42 - r, H * 0.45 - r * 0.75, W * 0.42 + r, H * 0.45 + r * 0.75), fill=min(255, int(i * 5.2)))
    v = v.filter(ImageFilter.GaussianBlur(80))
    im = Image.composite(Image.new("RGB", (W, H), mid), im, v).convert("RGBA")
    lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    dl = ImageDraw.Draw(lay)
    for k in range(-20, 40):  # faint diagonal speed stripes
        x = k * 90
        dl.polygon([(x, H), (x + 34, H), (x + 34 + 620, 0), (x + 620, 0)], fill=stripe)
    im.alpha_composite(lay)
    return im


BGIMG = make_bg()
import os
AD = os.path.join(os.path.dirname(os.path.abspath(__file__)), "assets") + "/"
def _load(f, w):
    im = Image.open(AD + f).convert("RGBA")
    im = im.crop(im.getbbox())
    return im.resize((w, int(im.height * w / im.width)), Image.LANCZOS)
LOGO_A = _load("logo_agris.png", 150)
LOGO_M = _load("logo_move.png", 980)
ABI = _load("abi_front.png", 330)
ABI_S = _load("abi_front.png", 240)


def badge(base, alpha=1.0):
    lay = Image.new("RGBA", (210, 96), (0, 0, 0, 0))
    ImageDraw.Draw(lay).rounded_rectangle((0, 0, 209, 95), radius=26, fill=(255, 255, 255, 235))
    lay.alpha_composite(LOGO_A, (30, (96 - LOGO_A.height) // 2 + 6))
    place(base, lay, W - 150, 80, alpha=alpha)
random.seed(7)
LINES = [(random.uniform(0, H), random.uniform(80, 500), random.uniform(1.5, 5), random.uniform(0.6, 1.6),
          random.choice([GREEN, NAVY, GOLD] if TH == 'light' else [WHITE, GOLD, LIME])) for _ in range(70)]


def speed_lines(base, t, strength=1.0, speed=1.0):
    if strength <= 0:
        return
    lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    d = ImageDraw.Draw(lay)
    for i, (y, ln, th, sp, c) in enumerate(LINES):
        x = W + 600 - ((t * 2600 * sp * speed + i * 397) % (W + 1200))
        d.line((x, y, x + ln, y), fill=c + (int(150 * strength),), width=int(th))
    base.alpha_composite(lay)


def checker(base, t, sq=90, wave=1.0, mix=0.0, alpha=1.0, y0=0, rows=None, scroll=0):
    """mix 0 = black/white race flag, 1 = green/white caro (bao duong)"""
    lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    d = ImageDraw.Draw(lay)
    c1 = tuple(int(a + (b - a) * mix) for a, b in zip((20, 20, 20), DKGREEN))
    c2 = tuple(int(a + (b - a) * mix) for a, b in zip((235, 235, 235), (240, 248, 236)))
    cols = W // sq + 3
    rows = rows or H // sq + 3
    for cidx in range(-1, cols):
        x = cidx * sq - (scroll % (2 * sq))
        off = math.sin(t * 4 + cidx * 0.5) * 18 * wave
        sh = 1 - 0.18 * wave * (0.5 + 0.5 * math.sin(t * 4 + cidx * 0.5 + 1))
        for r in range(-1, rows):
            y = y0 + r * sq + off
            col = c1 if (cidx + r) % 2 == 0 else c2
            col = tuple(int(v * sh) for v in col)
            d.rectangle((x, y, x + sq, y + sq + 1), fill=col + (int(255 * alpha),))
            if mix > 0.01 and (cidx + r) % 2 == 1:  # caro thin lines like a woven bag
                lc = DKGREEN + (int(110 * mix * alpha),)
                d.line((x, y + sq / 2, x + sq, y + sq / 2), fill=lc, width=3)
                d.line((x + sq / 2, y, x + sq / 2, y + sq), fill=lc, width=3)
    base.alpha_composite(lay)


# ---------- icons ----------
def tire_icon(size, rot=0, ring=(30, 30, 30), rim=(200, 205, 200)):
    im = Image.new("RGBA", (size, size), (0, 0, 0, 0))
    d = ImageDraw.Draw(im)
    d.ellipse((0, 0, size - 1, size - 1), fill=ring + (255,))
    d.ellipse((size * .08, size * .08, size * .92, size * .92), outline=(70, 70, 70, 255), width=max(2, size // 60))
    d.ellipse((size * .26, size * .26, size * .74, size * .74), fill=rim + (255,))
    c = size / 2
    for k in range(5):
        a = rot + k * 2 * math.pi / 5
        d.line((c, c, c + math.cos(a) * size * .22, c + math.sin(a) * size * .22), fill=(90, 95, 92, 255), width=max(3, size // 22))
    d.ellipse((c - size * .07, c - size * .07, c + size * .07, c + size * .07), fill=GOLD + (255,))
    return im


def wrench_icon(size, ang=-40):
    im = Image.new("RGBA", (size, size), (0, 0, 0, 0))
    d = ImageDraw.Draw(im)
    w = size * .16
    d.rounded_rectangle((size / 2 - w / 2, size * .3, size / 2 + w / 2, size * .95), radius=w / 2, fill=FG + (255,))
    d.ellipse((size * .27, size * .05, size * .73, size * .5), fill=FG + (255,))
    d.rectangle((size / 2 - w * .55, 0, size / 2 + w * .55, size * .22), fill=(0, 0, 0, 0))
    return im.rotate(ang, resample=Image.BICUBIC)


def watch_icon(size, frac):
    im = Image.new("RGBA", (size, size), (0, 0, 0, 0))
    d = ImageDraw.Draw(im)
    c = size / 2
    r = size * .4
    d.rectangle((c - size * .06, size * .02, c + size * .06, size * .12), fill=FG + (255,))
    d.ellipse((c - r, c + size * .05 - r, c + r, c + size * .05 + r), outline=FG + (255,), width=max(4, size // 18))
    cy = c + size * .05
    if frac > 0:
        d.pieslice((c - r * .82, cy - r * .82, c + r * .82, cy + r * .82), -90, -90 + 360 * frac, fill=GOLD + (200,))
    a = -math.pi / 2 + frac * 2 * math.pi
    d.line((c, cy, c + math.cos(a) * r * .75, cy + math.sin(a) * r * .75), fill=FG + (255,), width=max(4, size // 22))
    d.ellipse((c - 8, cy - 8, c + 8, cy + 8), fill=FG + (255,))
    return im


def car(base, x, y, s=1.0, wheel_rot=0):
    """generic open-wheel race car, side view, no branding. x,y = car center"""
    lay = Image.new("RGBA", (int(900 * s), int(300 * s)), (0, 0, 0, 0))
    d = ImageDraw.Draw(lay)
    S = lambda pts: [(px * s, py * s) for px, py in pts]
    body = [(40, 200), (120, 160), (330, 150), (420, 110), (520, 108), (560, 150), (820, 165), (870, 190), (860, 215), (60, 225)]
    d.polygon(S(body), fill=GREEN + (255,))
    d.polygon(S([(120, 175), (840, 185), (850, 200), (110, 205)]), fill=DKGREEN + (255,))
    d.polygon(S([(430, 112), (510, 110), (530, 140), (440, 145)]), fill=(15, 25, 20, 255))  # cockpit
    d.ellipse(S([(455, 88), (500, 133)]), fill=GOLD + (255,))  # helmet
    d.rectangle(S([(10, 120), (120, 140)]), fill=GOLD + (255,))  # rear wing
    d.rectangle(S([(60, 140), (78, 190)]), fill=(20, 30, 25, 255))
    d.polygon(S([(800, 205), (890, 205), (895, 222), (790, 222)]), fill=GOLD + (255,))  # front wing
    base.alpha_composite(lay, (int(x - lay.width / 2), int(y - lay.height / 2)))
    for wx in (175, 700):
        tw = tire_icon(int(170 * s), wheel_rot)
        base.alpha_composite(tw, (int(x - lay.width / 2 + wx * s - tw.width / 2), int(y - lay.height / 2 + 200 * s - tw.height / 2)))


def person(d, x, y, s, col):
    d.ellipse((x - 22 * s, y - 110 * s, x + 22 * s, y - 66 * s), fill=col + (255,))
    d.rounded_rectangle((x - 30 * s, y - 60 * s, x + 30 * s, y + 20 * s), radius=18 * s, fill=col + (255,))
    d.rounded_rectangle((x - 26 * s, y + 10 * s, x - 4 * s, y + 70 * s), radius=8 * s, fill=col + (255,))
    d.rounded_rectangle((x + 4 * s, y + 10 * s, x + 26 * s, y + 70 * s), radius=8 * s, fill=col + (255,))


# ---------- illustrations (placeholders for real AgriS photos) ----------
IW, IH = 2112, 1188


def grad(w, h, top, bot):
    im = Image.new("RGB", (w, h))
    d = ImageDraw.Draw(im)
    for yy in range(h):
        k = yy / h
        d.line((0, yy, w, yy), fill=tuple(int(a + (b - a) * k) for a, b in zip(top, bot)))
    return im


def cane(d, x, base_y, h, w, col, rnd):
    segs = int(h / 70)
    for k in range(segs):
        y1 = base_y - k * h / segs
        y2 = y1 - h / segs + 6
        d.rounded_rectangle((x - w / 2, y2, x + w / 2, y1), radius=w / 3, fill=col)
        d.line((x - w / 2 - 2, y1, x + w / 2 + 2, y1), fill=tuple(max(0, c - 40) for c in col), width=3)
    top = base_y - h
    lc = tuple(min(255, c + 30) for c in col)
    for k in range(6):
        a = rnd.uniform(-2.6, -0.5)
        L = rnd.uniform(120, 260)
        ex, ey = x + math.cos(a) * L, top + 40 + math.sin(a) * L * 0.6 + rnd.uniform(0, 60)
        d.polygon([(x, top + 30), (ex, ey), (x + (ex - x) * 0.5, top + 30 + (ey - top) * 0.3 + 18)], fill=lc)


def ill_field():
    im = grad(IW, IH, (255, 196, 110), (255, 236, 190))
    d = ImageDraw.Draw(im)
    d.ellipse((1500, 160, 1760, 420), fill=(255, 245, 210))
    d.polygon([(0, 640), (500, 560), (1100, 620), (1700, 540), (IW, 600), (IW, IH), (0, IH)], fill=(170, 190, 120))
    rnd = random.Random(3)
    for layer, (col, by, hh, n) in enumerate([((110, 160, 70), 900, 420, 40), ((60, 130, 60), 1050, 560, 34), ((30, 100, 50), 1220, 700, 26)]):
        for i in range(n):
            x = i * IW / n + rnd.uniform(-20, 20)
            cane(d, x, by + rnd.uniform(-20, 30), hh * rnd.uniform(.85, 1.1), 18 + layer * 6, col, rnd)
    # harvester-truck silhouette (no smoke)
    d.rounded_rectangle((300, 820, 760, 990), radius=20, fill=GOLD)
    d.rectangle((760, 870, 920, 990), fill=(230, 160, 10))
    d.rectangle((790, 885, 890, 935), fill=(60, 80, 90))
    for wx in (400, 650, 850):
        d.ellipse((wx - 60, 950, wx + 60, 1070), fill=(30, 30, 30))
        d.ellipse((wx - 25, 985, wx + 25, 1035), fill=(180, 180, 180))
    return im


def ill_factory():
    im = grad(IW, IH, (20, 40, 60), (60, 100, 120))
    d = ImageDraw.Draw(im)
    for i in range(60):
        r = random.Random(i)
        d.ellipse((r.uniform(0, IW), r.uniform(0, 400), 0, 0), fill=WHITE) if False else None
    d.rectangle((0, 900, IW, IH), fill=(40, 50, 55))
    # sawtooth hall
    x0 = 200
    for k in range(6):
        d.polygon([(x0 + k * 200, 520), (x0 + k * 200 + 200, 420), (x0 + k * 200 + 200, 520)], fill=(200, 210, 205))
    d.rectangle((x0, 520, x0 + 1200, 900), fill=(225, 230, 225))
    for k in range(8):
        d.rectangle((x0 + 60 + k * 140, 600, x0 + 140 + k * 140, 700), fill=(255, 210, 90))
    d.rectangle((x0 + 500, 760, x0 + 700, 900), fill=(60, 70, 75))
    # tanks
    for k, (tx, th) in enumerate([(1500, 420), (1720, 360)]):
        d.rectangle((tx, 900 - th, tx + 170, 900), fill=(190, 200, 200))
        d.ellipse((tx, 900 - th - 40, tx + 170, 900 - th + 40), fill=(220, 228, 228))
        d.rectangle((tx, 900 - th + 120, tx + 170, 900 - th + 140), fill=GREEN)
    # conveyor with cane pieces
    d.polygon([(0, 1020), (900, 760), (930, 790), (30, 1050)], fill=(80, 90, 95))
    for k in range(14):
        px = 60 + k * 62
        py = 1010 - k * 18
        d.rounded_rectangle((px, py - 30, px + 46, py - 8), radius=8, fill=(110, 160, 60))
    d.text((x0 + 40, 540), "", fill=WHITE)
    return im


def ill_market():
    im = grad(IW, IH, (250, 240, 222), (240, 226, 200))
    d = ImageDraw.Draw(im)
    # shop front + striped awning
    d.rectangle((150, 180, 1500, 1000), fill=(255, 250, 240))
    for k in range(14):
        x = 150 + k * 96.4
        d.polygon([(x, 180), (x + 96.4, 180), (x + 96.4, 330), (x, 330)], fill=GREEN if k % 2 == 0 else WHITE)
        d.pieslice((x, 280, x + 96.4, 380), 0, 180, fill=GREEN if k % 2 == 0 else WHITE)
    d.rectangle((150, 150, 1500, 190), fill=NAVY)
    # shelves with sugar bags (caro pattern)
    for r in range(3):
        sy = 470 + r * 175
        d.rectangle((230, sy + 130, 1420, sy + 150), fill=(170, 130, 90))
        for b in range(9):
            bx = 260 + b * 128
            d.rounded_rectangle((bx, sy, bx + 100, sy + 130), radius=12, fill=WHITE, outline=(200, 200, 200), width=2)
            for i in range(3):
                for j in range(2):
                    if (i + j) % 2 == 0:
                        d.rectangle((bx + 18 + j * 32, sy + 40 + i * 22, bx + 50 + j * 32, sy + 62 + i * 22), fill=GREEN)
            d.rectangle((bx + 10, sy + 12, bx + 90, sy + 30), fill=NAVY)
    d.rectangle((0, 1000, IW, IH), fill=(200, 175, 140))
    # sales rep + shop owner shaking hands
    lay = Image.new("RGBA", (IW, IH), (0, 0, 0, 0))
    dl = ImageDraw.Draw(lay)
    person(dl, 1640, 900, 2.6, GREEN)
    person(dl, 1960, 900, 2.6, NAVY)
    SKIN = (240, 200, 160, 255)
    hx, hy = 1800, 875  # clasped hands sit lower than the shoulders
    for sx, ex, col in ((1690, 1752, GREEN), (1910, 1848, NAVY)):
        dl.line((sx, 775, ex, 845), fill=col + (255,), width=44)          # sleeve
        dl.ellipse((sx - 22, 753, sx + 22, 797), fill=col + (255,))
        dl.line((ex, 845, hx, hy), fill=SKIN, width=36)                     # forearm
        dl.ellipse((ex - 20, 825, ex + 20, 865), fill=col + (255,))
    dl.ellipse((hx - 34, hy - 26, hx + 34, hy + 26), fill=SKIN)
    dl.rounded_rectangle((1540, 800, 1600, 880), radius=8, fill=(40, 45, 50, 255))  # tablet
    dl.rectangle((1548, 810, 1592, 870), fill=(140, 210, 170, 255))
    im = im.convert("RGBA")
    im.alpha_composite(lay)
    return im.convert("RGB")


def ill_office():
    im = grad(IW, IH, (225, 235, 230), (245, 248, 246))
    d = ImageDraw.Draw(im)
    d.rectangle((0, 880, IW, IH), fill=(200, 175, 140))
    # big monitor with chart
    d.rounded_rectangle((560, 220, 1560, 800), radius=24, fill=(30, 40, 45))
    d.rectangle((600, 260, 1520, 760), fill=(245, 250, 247))
    pts = [(640, 700), (780, 640), (920, 660), (1060, 560), (1200, 520), (1340, 420), (1480, 330)]
    for k, (px, py) in enumerate(pts):
        d.rectangle((px - 30, py + 20, px + 30, 740), fill=(190, 225, 200))
    d.line(pts, fill=GREEN, width=12, joint="curve")
    for px, py in pts:
        d.ellipse((px - 14, py - 14, px + 14, py + 14), fill=GOLD)
    d.rectangle((1020, 800, 1100, 880), fill=(30, 40, 45))
    d.rectangle((900, 870, 1220, 890), fill=(30, 40, 45))
    # laptop + people silhouettes
    d.polygon([(200, 880), (520, 880), (560, 900), (160, 900)], fill=(60, 70, 75))
    d.rectangle((230, 700, 490, 880), fill=(60, 70, 75))
    d.rectangle((245, 715, 475, 865), fill=(140, 210, 170))
    lay = Image.new("RGBA", (IW, IH), (0, 0, 0, 0))
    dl = ImageDraw.Draw(lay)
    person(dl, 1750, 860, 2.2, DKGREEN)
    person(dl, 1950, 880, 2.0, (40, 60, 55))
    im = im.convert("RGBA")
    im.alpha_composite(lay)
    return im.convert("RGB")


ILLS = [i.convert("RGBA") for i in (ill_field(), ill_factory(), ill_market(), ill_office())]
THUMBS = [i.resize((W // 2, H // 2), Image.LANCZOS) for i in ILLS]
CAPS = ["Vùng nguyên liệu vào mùa thu hoạch", "Nhà máy chạy hết công suất vụ ép",
        "Sales tăng tốc trên thị trường", "Kiến tạo và kết nối nền tảng"]
TAGS = ["AgriC", "ProC", "ComC", "HO"]


def _bottom_grad():
    g = Image.new("L", (1, 340))
    for y in range(340):
        g.putpixel((0, y), int(150 * (y / 339) ** 1.6))
    g = g.resize((W, 340))
    lay = Image.new("RGBA", (W, 340), (0, 0, 0, 255))
    lay.putalpha(g)
    return lay


BOTTOM_GRAD = _bottom_grad()


def caption_bar(base, tag, cap, a):
    if a <= 0:
        return
    base.alpha_composite(BOTTOM_GRAD, (0, H - 340)) if a >= 1 else place(base, BOTTOM_GRAD, W / 2, H - 170, alpha=a)
    x = 90 - 260 * (1 - eo(a))
    tg = sprite(tag, 38, NAVY, "black_it")
    lay = Image.new("RGBA", (tg.width + 50, 64), (0, 0, 0, 0))
    ImageDraw.Draw(lay).rounded_rectangle((0, 0, tg.width + 49, 63), radius=32, fill=GOLD + (255,))
    lay.alpha_composite(tg, (25, (64 - tg.height) // 2))
    place(base, lay, x, 900, alpha=a, anchor="l")
    sh = shadow_sprite(cap, 66, "black_it")
    place(base, sh, x - 20 + 3, 985 + 4, alpha=a, anchor="l")
    place(base, sprite(cap, 66, WHITE, "black_it"), x, 985, alpha=a, anchor="l")


def light_row(base, n_on, all_off=False, glow=1.0):
    lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    d = ImageDraw.Draw(lay)
    d.rounded_rectangle((W / 2 - 560, H / 2 - 130, W / 2 + 560, H / 2 + 130), radius=40, fill=(25, 28, 27, 255))
    for k in range(5):
        cx = W / 2 - 440 + k * 220
        on = (k < n_on) and not all_off
        d.ellipse((cx - 80, H / 2 - 80, cx + 80, H / 2 + 80), fill=(RED if on else (60, 25, 25)) + (255,))
    if not all_off and n_on:
        g = lay.filter(ImageFilter.GaussianBlur(30))
        base.alpha_composite(g)
    base.alpha_composite(lay)


def shake(t, t0, amp=18, dur=0.35):
    k = prog(t, t0, t0 + dur)
    if k <= 0 or k >= 1:
        return 0, 0
    a = amp * (1 - k)
    return math.sin(t * 90) * a, math.cos(t * 77) * a



def finish_scene(t):
    img = BGIMG.copy()
    fx = 1180
    # finish line band (vertical checker)
    lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    d = ImageDraw.Draw(lay)
    sq = 36
    for r in range(12, 25):
        for c in range(2):
            d.rectangle((fx - sq + c * sq, r * sq, fx + c * sq, r * sq + sq),
                        fill=(WHITE if (r + c) % 2 else (25, 25, 25)) + (255,))
    d.rectangle((0, 852, W, 860), fill=FG + (60,))
    img.alpha_composite(lay)
    s = 1.25
    k = prog(t, 16.0, 17.2)
    end_cx = fx - 445 * s
    cx = -600 + (end_cx + 600) * (1 - (1 - k) ** 2)
    speed_lines(img, t, 0.5 * (1 - k), 0.4)
    car(img, cx, 650, s, (1 - k) * 8)
    frozen = t >= 17.2
    if frozen:
        lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
        d = ImageDraw.Draw(lay)
        d.line((fx, 432, fx, 900), fill=RED + (255,), width=6)
        # mm bracket
        d.line((fx - 10, 470, fx + 10, 470), fill=RED + (255,), width=4)
        img.alpha_composite(lay)
        text(img, "1 mm", 40, fx + 80, 470, RED, "black")
        if t < 17.35:
            img.alpha_composite(Image.new("RGBA", (W, H), WHITE + (int(220 * (1 - prog(t, 17.2, 17.35))),)))
    # race clock
    val = 59.0 + 3.0 * k if not frozen else 62.001
    clock = f"1:0{val - 60:05.3f}" if val >= 60 else f"0:{val:06.3f}"
    text(img, clock, 64, 300, 80, GOLD if frozen else WHITE, "black")
    # ABI cheering
    bob = math.sin(t * 6) * 14
    place(img, ABI_S, 1680, 640 + bob, alpha=eo(prog(t, 17.3, 17.7)))
    roll_line(img, t, "Chiến thắng đôi khi chỉ là", "MILIMET", 190, 17.4)
    roll_line(img, t, "và quyết định bởi từng", "MILI GIÂY", 320, 18.0)
    if t > 19.6:
        img.alpha_composite(Image.new("RGBA", (W, H), BGC + (int(255 * prog(t, 19.6, 19.85)),)))
    return img



ROLL_CH = "ABCDEGHIKLMNOPQRSTUVXY0123456789"


def roll_line(img, t, prefix, word, y, t0):
    """prefix fades in, then each letter of `word` spins like a slot reel and locks in, then an underline sweeps"""
    if t < t0:
        return
    pf = font(64, "bold_it")
    wf = font(120, "black_it")
    pw = pf.getlength(prefix + " ")
    ww = wf.getlength(word)
    x0 = W / 2 - (pw + ww) / 2
    text(img, prefix, 64, x0 + pf.getlength(prefix) / 2, y + 14, WHITE, "bold_it", alpha=eo(prog(t, t0, t0 + 0.3)))
    xw = x0 + pw
    cx = xw
    for i, ch in enumerate(word):
        cw = wf.getlength(ch)
        if ch != " ":
            ts = t0 + 0.15 + i * 0.07          # start spinning
            te = ts + 0.45                      # lock in
            if t >= ts:
                if t < te:
                    c = ROLL_CH[(int(t * 30) * 7 + i * 13) % len(ROLL_CH)]
                    jit = math.sin(t * 60 + i) * 14
                    text(img, c, 120, cx + cw / 2, y + jit, GOLD, "black_it", alpha=0.75)
                else:
                    bounce = (1 - eo(prog(t, te, te + 0.18))) * -18
                    text(img, ch, 120, cx + cw / 2, y + bounce, GOLD, "black_it")
        cx += cw
    ul = 0
    if ul > 0:
        lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
        ImageDraw.Draw(lay).rectangle((xw, y + 66, xw + ww * ul, y + 78), fill=tc(GOLD) + (255,))
        img.alpha_composite(lay)


def _wipe_poly(img, x_lead, x_tail):
    lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    d = ImageDraw.Draw(lay)
    sk = 260
    d.polygon([(x_tail, H), (x_lead, H), (x_lead + sk, 0), (x_tail + sk, 0)], fill=GREEN + (255,))
    d.polygon([(x_lead - 70, H), (x_lead, H), (x_lead + sk, 0), (x_lead + sk - 70, 0)], fill=GOLD + (255,))
    img.alpha_composite(lay)


def wipe_in(img, p):
    if p <= 0:
        return
    _wipe_poly(img, -400 + (W + 700) * eio(p), -2000)


def wipe_out(img, p):
    if p >= 1:
        return
    _wipe_poly(img, W + 400, -400 + (W + 700) * eio(p))


def _wheel_ring(R=230):
    c = R + 20
    ring = Image.new("RGBA", (2 * R + 40, 2 * R + 40), (0, 0, 0, 0))
    rd = ImageDraw.Draw(ring)
    rd.pieslice((c - R, c - R, c + R, c + R), 90, 270, fill=(25, 25, 25, 255))
    rd.pieslice((c - R * .55, c - R * .55, c + R * .55, c + R * .55), 90, 270, fill=GREEN + (255,))
    rd.pieslice((c - R, c - R, c + R, c + R), 270, 90, fill=(25, 25, 25, 255))
    rd.pieslice((c - R * .55, c - R * .55, c + R * .55, c + R * .55), 270, 90, fill=NAVY + (255,))
    rd.ellipse((c - 60, c - 60, c + 60, c + 60), fill=WHITE + (255,))
    return ring


WHEEL_RING = _wheel_ring()


def transition(u):
    """1.7s: merged wheel becomes the front wheel of a race car, which revs and tears off to the right,
    dragging the whole frame into the closing section."""
    p3 = eio(prog(u, 1.0, 1.7))                      # pan / exit progress
    # background: stripes scroll left as the camera whips to follow the car
    img = BGIMG.copy()
    if p3 > 0:
        lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
        dl = ImageDraw.Draw(lay)
        off = -(W * 1.6 * p3) % 180
        for k in range(-20, 40):
            x = k * 180 + off
            dl.polygon([(x, H), (x + 46, H), (x + 46 + 620, 0), (x + 620, 0)],
                       fill=WHITE + (int(22 * (1 - abs(2 * p3 - 1))),))
        img.alpha_composite(lay)
    speed_lines(img, 100 + u, clamp(0.3 + 0.7 * prog(u, 0.4, 1.0)), 1.0 + 2.0 * p3)
    # "Cung mot doi" lines fade out
    ta = 1 - prog(u, 0.0, 0.25)
    text(img, "Mỗi người một vị trí", 90, W / 2, 860, WHITE, "bold_it", alpha=ta)
    text(img, "Cùng một đội", 120, W / 2, 980, GOLD, alpha=ta)
    # zoom out: car scale 2.7 (wheel = merged ring) -> 1.25
    z = eio(prog(u, 0.3, 0.95))
    s = 2.7 - 1.45 * z
    wx, wy = W / 2 + 330 * z, 560 + 140 * z           # front-wheel position on screen
    cx, cy = wx - 250 * s, wy - 50 * s                  # car centre from front wheel
    slide = eo(prog(u, 0.0, 0.35))                      # body slides in from the left under the wheel
    cx -= (1 - slide) * 1600
    # exit: car tears off to the right
    ex = (W + 1400) * eio(prog(u, 1.0, 1.55))
    rot = 3 * u + 40 * prog(u, 0.3, 1.7) ** 2
    dxs, dys = shake(u, 0.55, 8, 0.45)
    if prog(u, 1.0, 1.55) > 0:
        for g in range(4, 0, -1):                       # ghost trail = motion blur
            lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
            car(lay, cx + ex - g * 70 * p3 * 3, cy, s, rot)
            a_ = lay.getchannel("A").point(lambda v, g=g: int(v * 0.18 * (5 - g) / 4))
            lay.putalpha(a_)
            img.alpha_composite(lay)
    car(img, cx + ex + dxs, cy + dys, s, rot)
    # merged ring crossfades into the car's own tyre during the first beat
    ra = 1 - prog(u, 0.1, 0.35)
    if ra > 0:
        place(img, WHEEL_RING, W / 2, 560, alpha=ra)
    if 1.0 < u < 1.25:
        img.alpha_composite(Image.new("RGBA", (W, H), WHITE + (int(70 * (1 - prog(u, 1.0, 1.25))),)))
    return img


# ---------- main frame ----------
def frame(t):
    img = transition(t - 100.0) if t >= 100.0 else _frame(t)
    if 3.0 <= t < 56.0 or t >= 100.0:
        badge(img)
    return img


def _frame(t):
    img = BGIMG.copy()

    # S1 0-3: start lights
    if t < 3.0:
        n = int(clamp((t - 0.2) / 0.42 + 1, 0, 5)) if t >= 0.2 else 0
        off = t >= 2.45
        if t < 2.85:
            light_row(img, n, off)
        if t >= 2.45:
            speed_lines(img, t, strength=prog(t, 2.45, 2.7), speed=1.6)
            if t > 2.85:
                fl = 1 - prog(t, 2.85, 3.0)
                img.alpha_composite(Image.new("RGBA", (W, H), WHITE + (int(200 * fl),)))
        return img

    # S2 3-6: "Trong đua xe F1..."
    if t < 6.0:
        speed_lines(img, t, 1.0)
        a = eo(prog(t, 3.1, 3.6))
        text(img, "Trong đua xe F1", 120, W / 2 - 200 * (1 - a), H / 2 - 40, alpha=a)
        return img

    # S3 6-9: car stops, crew rushes in, PITSTOP
    if t < 9.0:
        k = eo(prog(t, 6.0, 6.9))
        cx = -800 + (W / 2 + 800) * k
        rot = (1 - k) * 25 + 0.0
        speed_lines(img, t, 1 - k)
        lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
        d = ImageDraw.Draw(lay)
        d.rectangle((0, 852, W, 860), fill=FG + (60,))
        img.alpha_composite(lay)
        car(img, cx, 650, 1.4, rot)
        cr = eo(prog(t, 6.8, 7.5))
        lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
        d = ImageDraw.Draw(lay)
        c0 = W / 2
        for j, (sx, tx) in enumerate([(-200, c0 - 780), (-300, c0 - 560), (-250, c0 - 260),
                                       (W + 200, c0 + 200), (W + 300, c0 + 560), (W + 250, c0 + 780)]):
            px = sx + (tx - sx) * cr
            person(d, px, 790, 0.95, GOLD if j % 2 == 0 else (WHITE if TH != "light" else NAVY))
        img.alpha_composite(lay)
        a = back(prog(t, 7.0, 7.45)) if t > 7.0 else 0
        text(img, "PITSTOP", 230, W / 2, 230, GOLD, scale=max(0.01, a))
        a2 = eo(prog(t, 7.5, 7.9))
        text(img, "= điểm dừng kỹ thuật", 70, W / 2, 400, WHITE, "bold_it", alpha=a2)
        return img

    # S4 9-12: three icons pop
    if t < 12.0:
        items = [("Thay lốp", lambda s: tire_icon(s, t * 3)), ("Cân chỉnh", lambda s: wrench_icon(s, -40 + math.sin(t * 6) * 10)),
                 ("Tối ưu", lambda s: watch_icon(s, (t * 0.7) % 1))]
        for j, (lab, fn) in enumerate(items):
            t0 = 9.0 + j * 1.0
            if t < t0:
                continue
            sc = back(prog(t, t0, t0 + 0.35))
            cx = W / 2 + (j - 1) * 560
            ic = fn(300)
            place(img, ic, cx, H / 2 - 60, sc)
            text(img, lab, 84, cx, H / 2 + 200, WHITE, alpha=eo(prog(t, t0 + 0.1, t0 + 0.4)))
        return img

    # S5 12-16: stopwatch -> "2 GIAY" pops to centre -> team line
    if t < 16.0:
        sw = prog(t, 12.2, 13.3)
        wa = 1 - prog(t, 13.3, 13.55)
        if wa > 0:
            place(img, watch_icon(420, sw), W / 2, H / 2 - 60, scale=1 - 0.3 * (1 - wa), alpha=wa)
            text(img, f"{2.0 * eio(sw):05.2f}s", 130, W / 2, H / 2 + 250, GOLD, "black", alpha=wa)
            text(img, "Chỉ trong", 70, W / 2, 150, WHITE, "bold_it", alpha=eo(prog(t, 12.2, 12.6)) * wa)
        if t > 13.35:
            # beat 1: "2 GIAY" pops in centre, then punches through the camera
            k = prog(t, 13.35, 13.7)
            out = eio(prog(t, 14.15, 14.4))
            ra = clamp(k * 2) * (1 - out)
            if ra > 0.02:
                lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
                d = ImageDraw.Draw(lay)
                for j in range(18):
                    an = j * math.pi / 9 + t * 0.6
                    d.polygon([(W / 2, H / 2), (W / 2 + math.cos(an) * 1400, H / 2 + math.sin(an) * 1400),
                               (W / 2 + math.cos(an + 0.12) * 1400, H / 2 + math.sin(an + 0.12) * 1400)],
                              fill=GOLD + (int(40 * ra),))
                img.alpha_composite(lay)
            if out < 1:
                dx, dy = shake(t, 13.7, 20, 0.35)
                text(img, "2 GIÂY", 400, W / 2 + dx, H / 2 + dy, GOLD,
                     scale=max(0.01, back(k, 2.2) * (1 + 1.8 * out)), alpha=1 - out)
            # beat 2: "CA DOI" slams down from the camera, then is pushed out left
            if t > 14.3:
                k2 = prog(t, 14.3, 14.5)
                push = eio(prog(t, 14.85, 15.05))
                d1, e1 = shake(t, 14.5, 26, 0.3)
                x = W / 2 - (W * 1.1) * push + d1
                text(img, "NHỜ", 76, x - 470, H / 2 - 240, WHITE, "bold_it", alpha=eo(prog(t, 14.4, 14.6)) * (1 - push))
                text(img, "CẢ ĐỘI", 420, x, H / 2 + 10 + e1, GOLD, scale=max(0.01, 2.6 - 1.6 * eo(k2)),
                     alpha=clamp(k2 * 2.5) * (1 - push * 0.5))
                if 0 < push < 1:
                    speed_lines(img, t, 0.8, 2.5)
            # beat 3: "PHOI HOP" whips in from the right, "HOAN HAO" rises from below
            if t > 14.85:
                k3 = eo(prog(t, 14.85, 15.05))
                x3 = W + 900 - (W + 900 - W / 2) * k3
                text(img, "CÙNG", 76, x3 - 540, H / 2 - 370, WHITE, "bold_it", alpha=eo(prog(t, 15.0, 15.15)))
                d3, e3 = shake(t, 15.05, 16, 0.25)
                text(img, "PHỐI HỢP", 320, x3 + d3, H / 2 - 160 + e3, WHITE)
            if t > 15.05:
                k4 = eo(prog(t, 15.05, 15.25))
                text(img, "HOÀN HẢO", 320, W / 2, H / 2 + 190 + 260 * (1 - k4), GOLD, alpha=k4)
                ul = eio(prog(t, 15.22, 15.5))
                if ul > 0:
                    lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
                    hw = sprite("HOÀN HẢO", 320, GOLD, "black_it").width / 2
                    ImageDraw.Draw(lay).rectangle((W / 2 - hw, H / 2 + 380, W / 2 - hw + 2 * hw * ul, H / 2 + 396),
                                                  fill=WHITE + (255,))
                    img.alpha_composite(lay)
        wipe_in(img, prog(t, 15.62, 16.0))
        return img

    # NEW 16-20: finish line, photo finish
    if t < 20.0:
        img = finish_scene(t)
        wipe_out(img, prog(t, 16.0, 16.38))
        return img
    G = t  # global time

    # 20-23: race flag -> caro bag pattern (old S6, shift 5)
    if G < 23.0:
        t = G - 5.0
        mix = eio(prog(t, 15.4, 16.6))
        checker(img, t, sq=120, wave=1.0 - 0.7 * mix, mix=mix)
        lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
        d = ImageDraw.Draw(lay)
        a = eo(prog(t, 16.2, 16.7))
        d.rectangle((0, H / 2 - 150, W, H / 2 + 150), fill=BGC + (int(225 * a),))
        img.alpha_composite(lay)
        text(img, "Ở AgriS, chúng ta cũng có", 80, W / 2, H / 2 - 60, WHITE, "bold_it", alpha=a)
        text(img, "một “đường đua”", 110, W / 2, H / 2 + 60, GOLD, alpha=eo(prog(t, 16.5, 17.0)))
        return img

    # 23-30: VAO VU slides through + factory start calendar
    if G < 30.0:
        t = G
        up = eio(prog(t, 24.5, 25.1))
        # title: continuous horizontal translation, then lifts to the top
        k = prog(t, 23.0, 23.55)
        drift = (t - 23.55) * 40 if t > 23.55 else 0
        tx = W + 900 - (W + 900 - W / 2) * eo(k) - drift * (1 - up)
        tx = tx + (W / 2 - tx) * up
        if t < 23.6:
            speed_lines(img, t, 1 - prog(t, 23.3, 23.6), 2.2)
        ty = H / 2 - 40 - (H / 2 - 40 - 130) * up
        text(img, "VÀO VỤ", 330, tx, ty, GOLD, scale=1 - 0.62 * up)
        k2 = prog(t, 23.25, 23.8)
        sx = -700 + (W / 2 + 700) * eo(k2) + drift * 0.6 * (1 - up)
        sy = H / 2 + 190 - (H / 2 + 190 - 245) * up
        text(img, "2026 – 2027", 70 if up < 1 else 70, sx + (W / 2 - sx) * up, sy, WHITE, "bold_it", scale=1 - 0.3 * up, alpha=1 - up)
        if up > 0:
            text(img, "Các nhà máy trong hệ thống lần lượt vào vụ", 54, W / 2, 245, WHITE, "bold_it", alpha=eo(prog(t, 24.9, 25.3)))
            # timeline track
            X0, X1, TY = 190, 1730, 640
            ta = eo(prog(t, 24.8, 25.3))
            lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
            d = ImageDraw.Draw(lay)
            d.rounded_rectangle((X0 - 30, TY - 10, X0 + (X1 - X0 + 60) * ta - 30, TY + 10), radius=10, fill=TRACK + (255,))
            img.alpha_composite(lay)
            # lịch vào vụ cập nhật 30/11 – đặt cách đều trên trục để các nhà máy trùng ngày không đè nhau
            stops = [(nm, "", 20 * i / 6, dt) for i, (nm, dt) in enumerate([
                ("TTCA", "24/11"), ("AGL", "28/11"), ("TTCS", "29/11"), ("KSK", "29/11"),
                ("NHS", "29/11"), ("PRS", "30/11"), ("ATN", "08/12")])]
            run = prog(t, 25.3, 29.0)
            day_now = 20 * eio(run)
            # progress fill
            lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
            d = ImageDraw.Draw(lay)
            px = X0 + (X1 - X0) * day_now / 20
            if t > 25.3:
                d.rounded_rectangle((X0 - 30, TY - 10, px, TY + 10), radius=10, fill=GREEN + (255,))
            img.alpha_composite(lay)
            for j, (nm, sub, day, date) in enumerate(stops):
                x = X0 + (X1 - X0) * day / 20
                reached = t > 25.3 and day_now >= day - 0.01
                lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
                d = ImageDraw.Draw(lay)
                r = 22
                d.ellipse((x - r, TY - r, x + r, TY + r), fill=(GOLD if reached else TRACK) + (255,),
                          outline=FG + (255,), width=5)
                img.alpha_composite(lay)
                if reached:
                    # time the stop was reached
                    tr = 25.3 + 3.7 * (0 if day == 0 else _inv_eio(day / 20))
                    pa = back(prog(t, tr, tr + 0.35))
                    above = j % 2 == 0
                    ly = TY - 150 if above else TY + 150
                    lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
                    ImageDraw.Draw(lay).line((x, TY - 26 if above else TY + 26, x, ly + (45 if above else -45)),
                                             fill=FG + (int(160 * clamp(pa)),), width=3)
                    img.alpha_composite(lay)
                    text(img, nm, 68, x, ly - 22, WHITE, "black", scale=max(0.01, pa))
                    lbl = date if not sub else f"{sub}  {date}"
                    text(img, lbl, 40, x, ly + 34 if above else ly + 34, GOLD, "bold", scale=max(0.01, pa))
            # little car riding the timeline
            if t > 25.1:
                cs = 0.32
                car(img, px - 445 * cs, TY - 47 - 6, cs, t * 20)
        if t > 29.65:
            img.alpha_composite(Image.new("RGBA", (W, H), BGC + (int(255 * prog(t, 29.65, 30.0)),)))
        return img

    t = G - 9.0  # remaining scenes keep their original timing, shifted by +9s

    # 30-42: four illustration cards
    if t < 33.0:
        i = int((t - 21.0) // 3)
        lt = t - 21.0 - i * 3
        src = ILLS[i]
        ox = int((IW - W) * (lt / 3.0)) if i % 2 == 0 else int((IW - W) * (1 - lt / 3.0))
        oy = int((IH - H) * 0.5)
        img.alpha_composite(src.crop((ox, oy, ox + W, oy + H)))
        if lt < 0.25:
            speed_lines(img, t, 1 - lt / 0.25, 2.0)
            img.alpha_composite(Image.new("RGBA", (W, H), BGC + (int(255 * (1 - lt / 0.25)),)))
        caption_bar(img, TAGS[i], CAPS[i], prog(lt, 0.15, 0.6))
        return img

    # 42-44: 2x2 grid
    if t < 35.0:
        k = eo(prog(t, 33.0, 33.6))
        pos = [(0, 0), (W // 2, 0), (0, H // 2), (W // 2, H // 2)]
        for j in range(4):
            x, y = pos[j]
            if j == 3 and k < 1:
                big = ILLS[3].resize((int(W / 2 * (2 - k)), int(H / 2 * (2 - k))), Image.BILINEAR)
                img.paste(big, (int(x * k), int(y * k)))
            elif k > (j + 1) * 0.2:
                img.paste(THUMBS[j], (x, y))
        lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
        d = ImageDraw.Draw(lay)
        d.line((W / 2, 0, W / 2, H), fill=BGC + (255,), width=10)
        d.line((0, H / 2, W, H / 2), fill=BGC + (255,), width=10)
        a = eo(prog(t, 33.6, 34.0))
        d.rectangle((0, H / 2 - 110, W, H / 2 + 110), fill=BGC + (int(235 * a),))
        img.alpha_composite(lay)
        text(img, "Giai đoạn cao điểm nhất năm", 100, W / 2, H / 2, GOLD, alpha=a)
        return img

    # 44-50: FRONTLINE / BACKLINE -> one wheel
    if t < 41.0:
        k = eo(prog(t, 35.0, 35.5))
        lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
        d = ImageDraw.Draw(lay)
        mrg = eio(prog(t, 38.0, 39.4))
        lx = -W / 2 * (1 - k) - (W / 4) * mrg
        rx = W / 2 + W / 2 * (1 - k) + (W / 4) * mrg
        if mrg < 1:
            al = int(255 * (1 - mrg))
            d.rectangle((lx, 0, lx + W / 2, H), fill=GREEN + (al,))
            d.rectangle((rx, 0, rx + W / 2, H), fill=NAVY + (al,))
        img.alpha_composite(lay)
        if mrg < 0.6:
            fa = 1 - mrg / 0.6
            text(img, "FRONTLINE", 140, lx + W / 4, 330, WHITE, alpha=fa, raw=True)
            text(img, "BACKLINE", 140, rx + W / 4, 330, WHITE, alpha=fa, raw=True)
        R = 230
        gap = 420 * (1 - eio(prog(t, 36.0, 39.4)))
        c = R + 20
        ring = Image.new("RGBA", (2 * R + 40, 2 * R + 40), (0, 0, 0, 0))
        rd = ImageDraw.Draw(ring)
        rd.pieslice((c - R, c - R, c + R, c + R), 90, 270, fill=(25, 25, 25, 255))
        rd.pieslice((c - R * .55, c - R * .55, c + R * .55, c + R * .55), 90, 270, fill=GREEN + (255,))
        left = ring.crop((0, 0, c, 2 * R + 40))
        ring2 = Image.new("RGBA", (2 * R + 40, 2 * R + 40), (0, 0, 0, 0))
        rd2 = ImageDraw.Draw(ring2)
        rd2.pieslice((c - R, c - R, c + R, c + R), 270, 90, fill=(25, 25, 25, 255))
        rd2.pieslice((c - R * .55, c - R * .55, c + R * .55, c + R * .55), 270, 90, fill=NAVY + (255,))
        right = ring2.crop((c, 0, 2 * R + 40, 2 * R + 40))
        cy = 720 if mrg < 1 else 720 - 160 * eo(prog(t, 39.4, 39.9))
        ra = eo(prog(t, 35.6, 36.1))
        if ra > 0:
            place(img, left, W / 2 - gap - left.width / 2, cy, alpha=ra)
            place(img, right, W / 2 + gap + right.width / 2, cy, alpha=ra)
        if t > 39.4:
            dx, dy = shake(t, 39.4, 14, 0.3)
            hub = Image.new("RGBA", (120, 120), (0, 0, 0, 0))
            ImageDraw.Draw(hub).ellipse((0, 0, 119, 119), fill=(WHITE if TH != "light" else GOLD) + (255,))
            place(img, hub, W / 2 + dx, cy + dy, back(prog(t, 39.4, 39.7)))
            a = eo(prog(t, 39.6, 40.0))
            text(img, "Mỗi người một vị trí", 90, W / 2, 860, WHITE, "bold_it", alpha=a)
            text(img, "Cùng một đội", 120, W / 2, 980, GOLD, alpha=eo(prog(t, 39.9, 40.3)))
        return img

    # 50-53: start flag waves, then is swung down
    if t < 44.0:
        g = G
        ramp = 0.55 + 0.45 * prog(g, 50.3, 52.0)
        th = math.radians(-12 + 27 * ramp * math.sin(2 * math.pi * 1.5 * (g - 50.0)))
        swing = 0.0
        bx, by, L = 470, 930, 560
        u = (math.sin(th), -math.cos(th))
        n = (math.cos(th), math.sin(th))
        T = (bx + u[0] * L, by + u[1] * L)
        rise = eo(prog(g, 50.0, 50.5))
        off_y = 500 * (1 - rise)
        lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
        d = ImageDraw.Draw(lay)
        d.line((bx, by + off_y, T[0], T[1] + off_y), fill=POLE + (255,), width=14)
        FWd, FH, NS = 420, 260, 24
        amp = 40
        for s_ in range(NS):
            x1, x2 = FWd * s_ / NS, FWd * (s_ + 1) / NS
            w1 = amp * math.sin(g * 9 - x1 / 55) * (x1 / FWd)
            w2 = amp * math.sin(g * 9 - x2 / 55) * (x2 / FWd)
            pts = [(T[0] + n[0] * x1 + u[0] * w1, T[1] + n[1] * x1 + u[1] * w1 + off_y),
                   (T[0] + n[0] * x2 + u[0] * w2, T[1] + n[1] * x2 + u[1] * w2 + off_y),
                   (T[0] + n[0] * x2 - u[0] * (FH - w2), T[1] + n[1] * x2 - u[1] * (FH - w2) + off_y),
                   (T[0] + n[0] * x1 - u[0] * (FH - w1), T[1] + n[1] * x1 - u[1] * (FH - w1) + off_y)]
            shade = 0.82 + 0.18 * math.cos(g * 9 - x1 / 55)
            d.polygon(pts, fill=tuple(int(c * shade) for c in SIG_GREEN) + (255,))
        img.alpha_composite(lay)
        text(img, "HÃY CHUẨN BỊ", 100, 1380, 360, WHITE, alpha=eo(prog(g, 50.3, 50.7)))
        text(img, "SẴN SÀNG", 100, 1380, 480, WHITE, alpha=eo(prog(g, 50.7, 51.1)))
        if g > 51.85:
            dx, dy = shake(g, 52.05, 18, 0.3)
            text(img, "VÀO VỤ!", 220, 1380 + dx, 690 + dy, GOLD, scale=max(0.01, back(prog(g, 51.85, 52.15))))
        if g > 52.85:
            img.alpha_composite(Image.new("RGBA", (W, H), WHITE + (int(255 * prog(g, 52.85, 53.0)),)))
        return img

    # 53-56: MOVE ACTION
    if t < 47.0:
        speed_lines(img, t, 1.0, 1.8)
        k = prog(t, 44.0, 44.2)
        sc = 2.2 - 1.2 * eo(k)
        dx, dy = shake(t, 44.2, 26, 0.45)
        text(img, "MOVE", 300, W / 2 + dx, H / 2 - 140 + dy, WHITE, scale=sc, alpha=clamp(k * 3))
        k2 = prog(t, 44.25, 44.45)
        text(img, "ACTION", 300, W / 2 - dx, H / 2 + 140 - dy, GOLD, scale=2.2 - 1.2 * eo(k2), alpha=clamp(k2 * 3))
        if t < 44.12:
            img.alpha_composite(Image.new("RGBA", (W, H), WHITE + (int(230 * (1 - prog(t, 44.0, 44.12))),)))
        return img

    # 56-59: end card (white, brand)
    img = Image.new("RGBA", (W, H), WHITE + (255,))
    lay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    ImageDraw.Draw(lay).rectangle((0, H - 22, W, H), fill=GREEN + (255,))
    img.alpha_composite(lay)
    a = eo(prog(t, 47.15, 47.6))
    place(img, LOGO_M, W / 2 - 120, 310, scale=0.9 + 0.1 * a, alpha=a)
    text(img, "VÀO VỤ 2026 – 2027", 84, W / 2 - 120, 560, NAVY, "black", alpha=eo(prog(t, 47.5, 47.9)))
    text(img, "MOVE ACTION", 170, W / 2 - 120, 710, GREEN, alpha=eo(prog(t, 47.7, 48.1)))
    fly = eo(prog(t, 47.6, 48.3))
    place(img, ABI, W + 300 - (W + 300 - 1660) * fly, 560 + math.sin(t * 5) * 18)
    if t < 47.25:
        img = _frame(55.999).copy()
        cut = int(W * (1 - eio(prog(t, 47.0, 47.25))))
        img.alpha_composite(Image.new("RGBA", (W - cut, H), WHITE + (255,)), (cut, 0))
    if t > 49.3:
        img.alpha_composite(Image.new("RGBA", (W, H), BGC + (int(255 * prog(t, 49.3, 50.0)),)))
    return img


def _inv_eio(y):
    lo, hi = 0.0, 1.0
    for _ in range(30):
        m = (lo + hi) / 2
        if eio(m) < y:
            lo = m
        else:
            hi = m
    return (lo + hi) / 2


if __name__ == "__main__":
    mode = sys.argv[1]
    if mode == "stills":
        for s in sys.argv[2:]:
            frame(float(s)).convert("RGB").save(f"still_{s}.jpg", quality=88)
    else:  # raw frames to stdout: start end
        a, b = float(sys.argv[2]), float(sys.argv[3])
        out = sys.stdout.buffer
        from timemap import t_of_v
        n0, n1 = round(a * FPS), round(b * FPS)
        for n in range(n0, n1):
            out.write(frame(t_of_v(n / FPS)).convert("RGB").tobytes())
