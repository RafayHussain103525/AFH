"""One-off migration: turn the approved static HTML into Laravel Blade views and
seed the media library from the generated image variants.

    python scripts/migrate-to-laravel.py

Outputs
  laravel/resources/views/layouts/app.blade.php
  laravel/resources/views/partials/{header,footer}.blade.php
  laravel/resources/views/pages/*.blade.php
  laravel/storage/app/media/<slug>/<variant>.webp        (seed images)
  laravel/database/seeders/media-seed.json               (rows for MediaSeeder)
"""
from __future__ import annotations

import html
import json
import re
import shutil
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
PUB = ROOT / "public"
LAR = ROOT / "laravel"
VIEWS = LAR / "resources" / "views"
MEDIA_DIR = LAR / "storage" / "app" / "media"
SEED_JSON = LAR / "database" / "seeders" / "media-seed.json"

PAGES = [
    ("index", "index.html", "Home"),
    ("about", "about.html", "About Us"),
    ("departments", "departments.html", "Departments"),
    ("doctors", "doctors.html", "Our Team"),
    ("research", "research.html", "Research"),
    ("achievements", "achievements.html", "Achievements & Awards"),
    ("news", "news.html", "News & Events"),
    ("blog", "blog.html", "Blog"),
    ("contact", "contact.html", "Contact"),
    ("appointments", "appointments.html", "Appointments"),
]

ATTR_RE = re.compile(r'([\w:-]+)(?:="([^"]*)")?')


def attrs_of(html_frag: str) -> dict[str, str]:
    return {m.group(1): (m.group(2) if m.group(2) is not None else "") for m in ATTR_RE.finditer(html_frag)}


def esc(v: str) -> str:
    return html.escape(v, quote=True)


def slot_for(ar: float) -> str:
    if ar >= 1.9:
        return "wide"
    if ar >= 1.25:
        return "landscape"
    if ar >= 0.9:
        return "square"
    return "portrait"


# ------------------------------------------------------------------ media seed
def seed_media() -> dict:
    manifest = json.loads((PUB / "assets" / "img" / "manifest.json").read_text("utf-8"))
    rows = []
    for slug, m in manifest.items():
        dest = MEDIA_DIR / slug
        dest.mkdir(parents=True, exist_ok=True)
        variants = []
        for v in m["variants"]:
            src = PUB / "assets" / "img" / v["src"]
            if not src.exists():
                print("  missing variant", src)
                continue
            shutil.copyfile(src, dest / f"{v['w']}.webp")
            variants.append({"w": v["w"], "file": f"{v['w']}.webp", "bytes": src.stat().st_size})
        rows.append({
            "slug": slug, "title": m.get("caption") or slug.replace("-", " ").title(),
            "alt": m.get("alt") or "", "caption": m.get("caption") or "",
            "slot": slot_for(float(m.get("ar") or (m["width"] / m["height"]))),
            "width": m["width"], "height": m["height"], "lqip": m.get("lqip"),
            "variants": variants, "source": "seed",
        })
        print(f"  media {slug}: {len(variants)} variants")

    for cert in sorted((PUB / "assets" / "certs").glob("*.webp")):
        slug = cert.stem
        dest = MEDIA_DIR / slug
        dest.mkdir(parents=True, exist_ok=True)
        shutil.copyfile(cert, dest / "orig.webp")
        rows.append({
            "slug": slug, "title": slug.replace("cert-", "").upper() + " mark",
            "alt": slug.replace("cert-", "").upper() + " mark", "caption": "",
            "slot": "mark", "width": 180, "height": 80, "lqip": None,
            "variants": [{"w": 0, "file": "orig.webp", "bytes": cert.stat().st_size}], "source": "seed",
        })
        print(f"  media {slug}: mark")

    return {"rows": rows}


# ------------------------------------------------------------------ html -> blade
def convert_imgs(text: str, manifest: dict) -> str:
    def repl(m: re.Match) -> str:
        attrs = attrs_of(m.group(1))
        slug = attrs.get("data-lqip")
        if not slug:
            src = attrs.get("src", "")
            cm = re.match(r"assets/certs/([\w-]+)\.webp$", src)
            if cm:
                slug = cm.group(1)
        if not slug:
            return m.group(0)
        keep = {k: v for k, v in attrs.items()
                if k not in ("src", "srcset", "data-lqip", "width", "height")}
        parts = [f'slug="{slug}"']
        for k, v in keep.items():
            parts.append(f'{k}="{esc(v)}"')
        return "<x-media " + " ".join(parts) + " />"

    return re.sub(r"<img\b([^>]*?)/?>", repl, text)


def rewrite_assets(text: str) -> str:
    text = re.sub(r'((?:src|href|content)=")assets/', r"\1/assets/", text)
    text = re.sub(r'(srcset=")assets/', r"\1/assets/", text)
    return text


def head_extras(head: str) -> str:
    """Everything page-specific from <head>: og tags, canonical, json-ld."""
    # drop the common lines that the layout already prints
    lines = []
    for line in head.splitlines():
        s = line.strip()
        if not s:
            continue
        if s.startswith(("<meta charset", '<meta name="viewport"', '<meta name="description"',
                         '<meta name="theme-color"', '<link rel="icon"', '<link rel="stylesheet"',
                         "<title>", "</title>")):
            continue
        lines.append(line)
    return "\n".join(lines).strip()


def extract_page(html_text: str) -> dict:
    head = re.search(r"<head>(.*?)</head>", html_text, re.S).group(1)
    title = re.search(r"<title>(.*?)</title>", head, re.S).group(1).strip()
    dm = re.search(r'<meta name="description" content="([^"]*)"', head)
    desc = dm.group(1) if dm else ""
    body_attrs = re.search(r"<body([^>]*)>", html_text).group(1).strip()
    main = re.search(r"<main\b[^>]*>.*?</main>", html_text, re.S)
    body = main.group(0) if main else ""
    # trailing inline scripts / styles after </footer>
    tail = ""
    fm = html_text.find("</footer>")
    if fm >= 0:
        after = html_text[fm + len("</footer>"):]
        after = re.sub(r"</body>.*$", "", after, flags=re.S)
        after = re.sub(r'<script src="[^"]*"></script>', "", after)
        tail = after.strip()
    return {"head": head, "title": title, "desc": desc, "body_attrs": body_attrs, "main": body, "tail": tail}


def main():
    if not (LAR / "artisan").exists():
        raise SystemExit("laravel/ is not scaffolded yet")

    manifest = json.loads((PUB / "assets" / "img" / "manifest.json").read_text("utf-8"))
    seed = seed_media()
    SEED_JSON.write_text(json.dumps(seed, indent=1), "utf-8")

    index = extract_page((PUB / "index.html").read_text("utf-8"))

    # ---------------- header / footer partials ----------------
    # header = topbar .. </header> in index
    h_end = index["main"]  # not used; header lives before <main>
    idx_full = (PUB / "index.html").read_text("utf-8")
    header_html = idx_full[idx_full.find('<div class="topbar">'): idx_full.find("</header>") + len("</header>")]
    footer_html = idx_full[idx_full.find('<footer class="footer">'): idx_full.find("</footer>") + len("</footer>")]

    # Blade-driven nav state for the current page
    header_html = re.sub(r'href="(\w+)\.html"(?: aria-current="page")?>(.*?)</a>',
                         lambda m: 'href="' + m.group(1) + '.html"@if(($current ?? "") === "' + m.group(1) + '") aria-current="page"@endif>' + m.group(2) + "</a>",
                         header_html)
    header_html = rewrite_assets(header_html)
    footer_html = rewrite_assets(footer_html)

    (VIEWS / "partials").mkdir(parents=True, exist_ok=True)
    (VIEWS / "pages").mkdir(parents=True, exist_ok=True)
    (VIEWS / "partials" / "header.blade.php").write_text(header_html, "utf-8")
    (VIEWS / "partials" / "footer.blade.php").write_text(footer_html, "utf-8")

    layout = f"""<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title')</title>
<meta name="description" content="@yield('description')">
<meta name="theme-color" content="#850e12">
<link rel="icon" href="/assets/favicon.png" type="image/png">
<link rel="stylesheet" href="/css/lqip.css">
<link rel="stylesheet" href="/css/base.css">
<link rel="stylesheet" href="/css/home.css">
<link rel="stylesheet" href="/css/pages.css">
<link rel="stylesheet" href="/css/chat.css">
<link rel="stylesheet" href="/css/fit.css">
<link rel="stylesheet" href="/css/responsive.css">
@yield('head')
</head>
<body@yield('body_attrs')>
<a class="skip-link" href="#main">Skip to content</a>
@include('partials.header', ['current' => $current ?? ''])
@yield('content')
@include('partials.footer')
<script src="/js/site-data.js"></script>
<script src="/js/site.js"></script>
@yield('scripts')
</body>
</html>
"""
    (VIEWS / "layouts").mkdir(parents=True, exist_ok=True)
    (VIEWS / "layouts" / "app.blade.php").write_text(layout, "utf-8")

    # ---------------- pages ----------------
    for name, filename, nav_label in PAGES:
        page = extract_page((PUB / filename).read_text("utf-8"))
        content = convert_imgs(page["main"], manifest)
        content = rewrite_assets(content)
        tail = rewrite_assets(page["tail"])
        head = head_extras(page["head"])
        blade = (
            "@extends('layouts.app')\n\n"
            "@section('title', " + json.dumps(page["title"]) + ")\n"
            "@section('description', " + json.dumps(page["desc"]) + ")\n"
            + ("@section('head')\n" + head + "\n@endsection\n" if head else "")
            + "@section('body_attrs', " + json.dumps(page["body_attrs"]) + ")\n\n"
            + "@section('content')\n" + content + "\n@endsection\n"
            + ("\n@section('scripts')\n@verbatim\n" + tail + "\n@endverbatim\n@endsection\n" if tail else "")
        )
        (VIEWS / "pages" / f"{name}.blade.php").write_text(blade, "utf-8")
        print(f"  view pages/{name}.blade.php ({len(blade) // 1024} KB)")

    # 404 page
    p404 = extract_page((PUB / "404.html").read_text("utf-8"))
    content = rewrite_assets(convert_imgs(p404["main"], manifest))
    (VIEWS / "pages" / "404.blade.php").write_text(
        "@extends('layouts.app')\n\n@section('title', " + json.dumps(p404["title"]) + ")\n"
        "@section('description', \"Page not found\")\n\n@section('content')\n" + content + "\n@endsection\n", "utf-8")
    print("  view pages/404.blade.php")


if __name__ == "__main__":
    main()
