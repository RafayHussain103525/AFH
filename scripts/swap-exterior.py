"""One-off markup patch: swap the washed exterior crop for the clean wide
hospital photo, and remove photos that appeared twice on the same page."""
import json
import re
from pathlib import Path

PUB = Path("public")
M = json.loads((PUB / "assets/img/manifest.json").read_text("utf8"))


def srcset(slug):
    return ", ".join(
        f"assets/img/{v['src']} {v['w']}w" for v in M[slug]["variants"]
    )


def img_tag(slug, sizes, extra=""):
    m = M[slug]
    largest = m["variants"][-1]
    return (
        f'<img src="assets/img/{largest["src"]}" srcset="{srcset(slug)}" '
        f'sizes="{sizes}" width="{m["width"]}" height="{m["height"]}" '
        f'alt="{m["alt"]}" data-lqip="{slug}" decoding="async"{extra}>'
    )


def swap_tag(html, old_tag, new_tag):
    assert old_tag in html, "tag not found: " + old_tag[:60]
    return html.replace(old_tag, new_tag, 1)


changed = []

# ---- A. exterior-crop -> exterior-wide (index, about, contact) ----
for name in ["index.html", "about.html", "contact.html"]:
    p = PUB / name
    html = p.read_text("utf8")
    count = 0
    for m in list(re.finditer(r'<img[^>]*data-lqip="exterior-crop"[^>]*>', html)):
        tag = m.group(0)
        sizes = re.search(r'sizes="([^"]+)"', tag).group(1)
        loading = ' loading="lazy"' if 'loading="lazy"' in tag else ""
        html = html.replace(tag, img_tag("exterior-wide", sizes, loading), 1)
        count += 1
    if count:
        p.write_text(html, "utf8")
        changed.append(f"{name}: {count} exterior photo(s)")

# ---- B. index hero slide 5: charity photo repeated in the charity section ----
p = PUB / "index.html"
html = p.read_text("utf8")
hero_tag = re.search(r'<img class="slide"[^>]*data-lqip="charity-faces"[^>]*>', html)
if hero_tag:
    m = M["consult"]
    new = (
        f'<img class="slide" src="assets/img/{m["largest"]}" srcset="{srcset("consult")}" '
        f'sizes="100vw" width="{m["width"]}" height="{m["height"]}" alt="{m["alt"]}" '
        f'data-lqip="consult" decoding="async" loading="lazy">'
    )
    html = html.replace(hero_tag.group(0), new, 1)
    html = html.replace('aria-label="Community camp"', 'aria-label="Clinical review"', 1)
    p.write_text(html, "utf8")
    changed.append("index.html: hero slide 5 -> clinical review")

# ---- C. about gallery: drop the duplicate community-camp photo ----
p = PUB / "about.html"
html = p.read_text("utf8")
fig = re.search(r'\n *<figure class="photo reveal [^"]*" data-full="assets/img/charity-faces[^>]*>.*?</figure>', html, re.S)
if fig:
    html = html.replace(fig.group(0), "", 1)
    p.write_text(html, "utf8")
    changed.append("about.html: removed duplicate gallery photo")

# ---- D. news card: same photo as the page hero above it ----
p = PUB / "news.html"
html = p.read_text("utf8")
card = re.search(r'<div class="n-img"><img[^>]*data-lqip="charity-faces"[^>]*></div>', html)
if card:
    inner = img_tag("cpr", "(max-width: 620px) 100vw, (max-width: 1000px) 50vw, 32vw", ' loading="lazy"')
    html = html.replace(card.group(0), f'<div class="n-img">{inner}</div>', 1)
    p.write_text(html, "utf8")
    changed.append("news.html: awareness card -> resuscitation training")

print("\n".join(changed) or "nothing changed")
