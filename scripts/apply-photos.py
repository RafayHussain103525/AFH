#!/usr/bin/env python
"""
Places the supplied photography into the hand-written pages.

    python scripts/apply-photos.py

Every replacement is explicit: an old <img>, identified by its source file and
an alt-text fragment, becomes a responsive <img> built from the manifest. If a
target is missing or ambiguous the script stops instead of guessing.

Also inserts two generated blocks (idempotent):
  * about.html        — an "inside the hospital" photo gallery
  * achievements.html — the accreditation marks supplied in the pack
"""
from __future__ import annotations

import json
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
PUBLIC = ROOT / "public"
MANIFEST = json.loads((PUBLIC / "assets" / "img" / "manifest.json").read_text("utf8"))

IMG_RE = re.compile(r"<img\b[^>]*>")
ATTR_RE = re.compile(r'(\w[\w-]*)="([^"]*)"')


def attrs(tag: str) -> dict[str, str]:
    return dict(ATTR_RE.findall(tag))


def img(slug: str, *, sizes: str, alt: str | None = None, cls: str = "", priority=False,
        style: str = "", extra: str = "") -> str:
    info = MANIFEST[slug]
    base = next((v for v in info["variants"] if v["w"] >= 900), info["variants"][-1])
    srcset = ", ".join(f"assets/img/{v['src']} {v['w']}w" for v in info["variants"])
    out = ["<img"]
    if cls:
        out.append(f'class="{cls}"')
    out += [
        f'src="assets/img/{base["src"]}"',
        f'srcset="{srcset}"',
        f'sizes="{sizes}"',
        f'width="{base["w"]}"',
        f'height="{base["h"]}"',
        f'alt="{(alt if alt is not None else info["alt"]).replace(chr(34), "&quot;")}"',
        f'data-lqip="{slug}"',
        'decoding="async"',
        'fetchpriority="high"' if priority else 'loading="lazy"',
    ]
    if style:
        out.append(f'style="{style}"')
    if extra:
        out.append(extra)
    return " ".join(out) + ">"


# (file, old src suffix, alt fragment or None, new slug, sizes)
SWAPS = [
    # ---- home ----
    ("index.html", "operating-theatre.webp", "prepared for surgery", "cpr",
     "(max-width: 960px) 100vw, 46vw"),
    ("index.html", "team/mian-hanif.webp", None, "leader-hanif", "(max-width: 720px) 92vw, 30vw"),
    ("index.html", "team/mian-haider.webp", None, "leader-amin", "(max-width: 720px) 92vw, 30vw"),
    ("index.html", "team/dr-dimple.webp", None, "leader-mustafa", "(max-width: 720px) 92vw, 30vw"),
    ("index.html", "community-camp.webp", "community medical camp", "charity-faces",
     "(max-width: 900px) 100vw, 44vw"),
    ("index.html", "hospital-exterior.webp", "at dusk on Raiwind Road", "exterior-crop",
     "(max-width: 1100px) 100vw, 48vw"),
    # ---- about ----
    ("about.html", "hospital-exterior.webp", "at dusk", "consult",
     "(max-width: 960px) 100vw, 46vw"),
    ("about.html", "afh-campus-2.webp", None, "exterior-crop",
     "(max-width: 960px) 100vw, 46vw"),
    ("about.html", "community-camp.webp", "community medical camp", "charity-faces",
     "(max-width: 960px) 100vw, 46vw"),
    # ---- departments ----
    ("departments.html", "operating-theatre.webp", "prepared for surgery", "ot",
     "(max-width: 960px) 100vw, 46vw"),
    ("departments.html", "radiology.webp", "MRI scanner", "ct",
     "(max-width: 960px) 100vw, 46vw"),
    # ---- doctors ----
    ("doctors.html", "hero-doctor.webp", None, "ward-rounds",
     "(max-width: 960px) 100vw, 46vw"),
    ("doctors.html", "nicu.webp", None, "peds",
     "(max-width: 960px) 100vw, 46vw"),
    # ---- contact ----
    ("contact.html", "hospital-exterior.webp", "The hospital entrance", "exterior-crop",
     "(max-width: 960px) 100vw, 46vw"),
    ("contact.html", "hospital-exterior.webp", "building at dusk", "er",
     "(max-width: 1100px) 100vw, 48vw"),
    # ---- appointments ----
    ("appointments.html", "afh-campus.webp", None, "lab-tech",
     "(max-width: 960px) 100vw, 46vw"),
]

HERO_SLIDES = [
    ("er", "The emergency entrance at Ali Fatima Hospital", "Emergency entrance"),
    ("ot", "A surgical team operating in one of the modular theatres", "Operating theatre"),
    ("mri", "The MRI suite at Ali Fatima Hospital", "MRI suite"),
    ("nursing", "Nursing staff caring for a patient at the bedside", "Nursing care"),
    ("charity-faces", "A doctor examining a patient at a free community medical camp", "Community camp"),
]

GALLERY = [
    ("ot", "A surgical team operating in one of the thirteen modular theatres", "tall"),
    ("mri", "The MRI suite", ""),
    ("nursing", "Nursing staff at the bedside", ""),
    ("ct", "CT imaging in the radiology department", ""),
    ("lab-tech", "A technologist operating a centrifuge in the laboratory", "tall"),
    ("ward-rounds", "A consultant-led ward round", ""),
    ("cpr", "Resuscitation training for nursing staff", "tall"),
    ("charity-faces", "A free community medical camp", ""),
    ("er", "The emergency entrance", ""),
    ("recognition", "The hospital receiving a recognition award", ""),
]

CERT_ORDER = [
    "cert-iso", "cert-phc", "cert-pmdc", "cert-cpsp",
    "cert-pnra", "cert-pnc", "cert-phota", "cert-pbta",
]
CERT_NAMES = {
    "cert-iso": "ISO 9001:2015",
    "cert-phc": "Punjab Healthcare Commission",
    "cert-pmdc": "PMDC",
    "cert-cpsp": "CPSP",
    "cert-pnra": "PNRA",
    "cert-pnc": "Pakistan Nursing Council",
    "cert-phota": "PHOTA",
    "cert-pbta": "PBTA — &ldquo;A&rdquo; category",
}


def main() -> None:
    sys.stdout.reconfigure(encoding="utf-8")
    problems: list[str] = []
    changed = 0

    files: dict[str, str] = {}
    for name in {s[0] for s in SWAPS} | {"index.html", "about.html", "achievements.html"}:
        files[name] = (PUBLIC / name).read_text("utf8")

    # ---- home hero first: its slide tags would otherwise make the shared
    # photographs below look ambiguous ----
    html = files["index.html"]
    run = re.compile(r'(?:[ \t]*<img class="slide[^"]*"[^>]*>\n?)+')
    if run.search(html) and 'assets/img/' not in run.search(html).group(0):
        slides = []
        for i, (slug, alt, label) in enumerate(HERO_SLIDES):
            cls = "slide is-active" if i == 0 else "slide"
            slides.append(
                "    " + img(slug, sizes="100vw", alt=alt, cls=cls, priority=(i == 0))
            )
        html = run.sub("    \n".join(slides) + "\n", html, count=1)
        dots = "".join(
            f'      <button type="button" role="tab" class="{"is-active" if i == 0 else ""}" '
            f'aria-selected="{"true" if i == 0 else "false"}" aria-label="{label}"></button>\n'
            for i, (_, _, label) in enumerate(HERO_SLIDES)
        )
        html = re.sub(
            r'(<div class="slide-dots"[^>]*>\n)(?:.*?\n)*?(    </div>)',
            lambda m: m.group(1) + dots + m.group(2),
            html,
            count=1,
        )
        files["index.html"] = html
        changed += 1

    # ---- explicit swaps ----
    for name, src, alt_frag, slug, sizes in SWAPS:
        html = files[name]
        hits = [
            t for t in IMG_RE.findall(html)
            if attrs(t).get("src", "").endswith(src)
            and (alt_frag is None or alt_frag in attrs(t).get("alt", ""))
        ]
        if not hits and f'data-lqip="{slug}"' in html:
            continue  # already applied on an earlier run
        if len(hits) != 1:
            problems.append(f"{name}: {src} / {alt_frag!r} matched {len(hits)} tags")
            continue
        old = hits[0]
        a = attrs(old)
        new = img(
            slug,
            sizes=sizes,
            alt=a.get("alt", ""),
            cls=a.get("class", ""),
            priority="fetchpriority" in a,
            style=a.get("style", ""),
        )
        files[name] = html.replace(old, new, 1)
        changed += 1

    # ---- head-level references to the old hero photograph ----
    hero_big = MANIFEST["er"]["variants"][-2]
    hero_set = ", ".join(f"assets/img/{v['src']} {v['w']}w" for v in MANIFEST["er"]["variants"])
    meta = [
        ('<link rel="preload" as="image" href="assets/hospital-exterior.webp">',
         f'<link rel="preload" as="image" href="assets/img/{hero_big["src"]}" '
         f'imagesrcset="{hero_set}" imagesizes="100vw">'),
        ('<meta property="og:image" content="assets/hero-doctor.webp">',
         '<meta property="og:image" content="assets/img/exterior-1600.webp">'),
    ]
    html = files["index.html"]
    for old, new in meta:
        if old in html:
            html = html.replace(old, new, 1)
            changed += 1
    files["index.html"] = html

    # ---- about: photo gallery ----
    html = files["about.html"]
    if 'id="gallery"' not in html:
        cards = []
        for slug, caption, extra in GALLERY:
            info = MANIFEST[slug]
            cards.append(
                f'        <figure class="photo reveal {extra}" data-full="assets/img/{info["largest"]}" '
                f'data-caption="{caption}">\n'
                f'          {img(slug, sizes="(max-width: 700px) 100vw, (max-width: 1100px) 50vw, 33vw", alt=caption)}\n'
                f'          <figcaption>{caption}</figcaption>\n'
                f'        </figure>'
            )
        block = (
            '<section class="section section--tint" id="gallery">\n'
            '  <div class="wrap">\n'
            '    <div class="section-head reveal">\n'
            '      <span class="eyebrow">Inside the hospital</span>\n'
            '      <h2>The rooms behind the numbers.</h2>\n'
            '      <p>Photographs from the campus on Raiwind Road — theatres, imaging, '
            'the laboratory, wards and the community camps. Select any image to see it full size.</p>\n'
            '    </div>\n'
            '    <div class="photo-grid" id="photo-grid">\n'
            + "\n".join(cards)
            + '\n    </div>\n  </div>\n</section>\n\n'
        )
        anchor = "<footer class=\"footer\""
        if anchor in html:
            html = html.replace(anchor, block + anchor, 1)
        else:
            problems.append("about.html: footer anchor not found for gallery")
        files["about.html"] = html
        changed += 1

    # ---- achievements: accreditation marks ----
    html = files["achievements.html"]
    if 'id="accreditation"' not in html:
        marks = []
        for cert in CERT_ORDER:
            marks.append(
                f'        <figure class="cert-mark reveal">\n'
                f'          <img src="assets/certs/{cert}.webp" alt="{CERT_NAMES[cert]} mark" '
                f'width="180" height="80" loading="lazy" decoding="async">\n'
                f'          <figcaption>{CERT_NAMES[cert]}</figcaption>\n'
                f'        </figure>'
            )
        block = (
            '<section class="section" id="accreditation">\n'
            '  <div class="wrap">\n'
            '    <div class="section-head reveal">\n'
            '      <span class="eyebrow">Marks of accreditation</span>\n'
            '      <h2>The licences themselves.</h2>\n'
            '      <p>Registration marks published by the hospital for the bodies that inspect it.</p>\n'
            '    </div>\n'
            '    <div class="cert-band">\n'
            + "\n".join(marks)
            + '\n    </div>\n  </div>\n</section>\n\n'
        )
        anchor = "<footer class=\"footer\""
        if anchor in html:
            html = html.replace(anchor, block + anchor, 1)
        else:
            problems.append("achievements.html: footer anchor not found for cert band")
        files["achievements.html"] = html
        changed += 1

    # ---- every page needs the placeholder stylesheet ----
    for path in sorted(PUBLIC.glob("*.html")):
        name = path.name
        html = files.get(name) or path.read_text("utf8")
        if "css/lqip.css" not in html:
            html = html.replace(
                '<link rel="stylesheet" href="css/base.css">',
                '<link rel="stylesheet" href="css/lqip.css">\n<link rel="stylesheet" href="css/base.css">',
                1,
            )
            files[name] = html

    for name, html in files.items():
        original = (PUBLIC / name).read_text("utf8")
        if html != original:
            (PUBLIC / name).write_text(html, "utf8")

    print(f"{changed} blocks rewritten")
    for p in problems:
        print("  ! " + p)
    if problems:
        sys.exit(1)


if __name__ == "__main__":
    main()
