"""Fix-ups after scripts/migrate-to-laravel.py:
- decode JSON \\uXXXX escapes so titles keep real em dashes
- absolute og:image path
- bind editable Content blocks into the home page
"""
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
VIEWS = ROOT / "laravel" / "resources" / "views"


def fix(text: str) -> str:
    text = re.sub(r"\\u([0-9a-fA-F]{4})", lambda m: chr(int(m.group(1), 16)), text)
    return text.replace('content="assets/', 'content="/assets/')


for f in list((VIEWS / "pages").glob("*.blade.php")) + list((VIEWS / "partials").glob("*.blade.php")):
    old = f.read_text("utf-8")
    new = fix(old)
    if new != old:
        f.write_text(new, "utf-8")
        print("fixed", f.name)

home = VIEWS / "pages" / "index.blade.php"
h = home.read_text("utf-8")
bindings = [
    ('<span class="eyebrow">Madinah Foundation · Teaching hospital of AUMDC</span>',
     "<span class=\"eyebrow\">{{ \\App\\Models\\Content::get('home.hero.eyebrow') }}</span>"),
    ('<h1>World-class care, <span class="accent">without the bill.</span></h1>',
     "<h1>{!! \\App\\Models\\Content::get('home.hero.title') !!}</h1>"),
    ('<p class="hero-lede">A 650-bed tertiary-care hospital on Raiwind Road, Lahore — 13 modular theatres, a 1.5T MRI, 128-slice CT and a promise that no patient is turned away for what they can afford.</p>',
     "<p class=\"hero-lede\">{!! \\App\\Models\\Content::get('home.hero.lede') !!}</p>"),
    ("Neonatal, surgical & medical intensive care on site",
     "{{ \\App\\Models\\Content::get('home.emergency.note') }}"),
]
for a, b in bindings:
    if a in h and b not in h:
        h = h.replace(a, b, 1)
        print("bound:", a[:50])
    elif b in h:
        print("already bound:", a[:50])
    else:
        print("NOT FOUND:", a[:60])
home.write_text(h, "utf-8")
