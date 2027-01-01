#!/usr/bin/env python
"""
Responsive image pipeline for the Ali Fatima Hospital site.

    python scripts/build-images.py

Reads the supplied photography from afh-pictures/afh-pictures/ and writes:

    public/assets/img/<slug>-<width>.webp    responsive variants (aspect ratio preserved)
    public/assets/img/manifest.json          dimensions + variant lists for the markup
    public/assets/certs/<slug>.webp          certification marks, copied as supplied
    public/css/lqip.css                      per-photo blur-up placeholders

Nothing is upscaled. Crops are declarative (see the `crop` key) and happen
before the ladder, so every variant keeps the aspect ratio it was designed for.
"""
from __future__ import annotations

import base64
import io
import json
import shutil
import sys
from pathlib import Path

from PIL import Image, ImageOps

ROOT = Path(__file__).resolve().parent.parent
SRC = ROOT / "afh-pictures" / "afh-pictures"
OUT = ROOT / "public" / "assets" / "img"
CERTS_DIR = ROOT / "public" / "assets" / "certs"
CSS = ROOT / "public" / "css" / "lqip.css"

LADDER_LANDSCAPE = [480, 768, 1152, 1600, 2048]
LADDER_PORTRAIT = [360, 540, 720, 960]
LADDER_SQUARE = [400, 640, 900, 1200]
QUALITY = 84


def ladder_for(w: int, h: int) -> list[int]:
    if h > w * 1.15:
        base = LADDER_PORTRAIT
    elif abs(w / h - 1) < 0.12:
        base = LADDER_SQUARE
    else:
        base = LADDER_LANDSCAPE
    widths = [x for x in base if x < w * 0.94]
    widths.append(min(w, max(base)))
    seen: set[int] = set()
    return [x for x in widths if not (x in seen or seen.add(x))]


# slug: (source, alt, caption, crop or None)
# crop is (x0, y0, x1, y1) as fractions of the source image.
PHOTOS: dict[str, tuple] = {
    "hospital-hero": (
        # AI-upscaled (Real-ESRGAN x4, luminance only) for the full-bleed hero,
        # where the supplied 583px file was too small to scale
        "photos-site/afh-front-hero-crop.jpg",
        "Ali Fatima Hospital, Raiwind Road, Lahore — the front elevation and lawn",
        "Ali Fatima Hospital, Raiwind Road",
        None,
    ),
    "hospital": (
        # clean front elevation of the hospital block across the lawn
        "photos-site/afh-front.webp",
        "Ali Fatima Hospital on Raiwind Road, Lahore, seen across the front lawn",
        "Ali Fatima Hospital, Raiwind Road",
        None,
    ),
    "recognition": (
        "photos-site/afh-recognition.jpg",
        "Ali Fatima Hospital receiving a recognition award",
        "A recognition award for the hospital",
        None,
    ),
    "charity-faces": (
        "photos-site/charity-faces.jpg",
        "A doctor examining a patient at a free community medical camp",
        "A free community medical camp",
        None,
    ),
    "consult": (
        "photos-originals/consult.jpg",
        "Clinicians reviewing a patient's imaging together",
        "A multidisciplinary review",
        None,
    ),
    "cpr": (
        "photos-site/cpr-training.jpg",
        "Nursing staff practising resuscitation skills on a training manikin",
        "Resuscitation training",
        None,
    ),
    "ct": (
        "photos-site/ct.jpg",
        "A CT scanner in the radiology department",
        "CT imaging",
        None,
    ),
    "er": (
        "photos-originals/er.jpg",
        "The emergency entrance at Ali Fatima Hospital",
        "The emergency entrance",
        None,
    ),
    "lab-tech": (
        "photos-site/lab-tech.jpg",
        "A laboratory technologist operating a centrifuge",
        "In the laboratory",
        None,
    ),
    "mri": (
        "photos-originals/mri.jpg",
        "The MRI suite at Ali Fatima Hospital",
        "The MRI suite",
        None,
    ),
    "ot": (
        "photos-originals/ot.jpg",
        "A surgical team operating in one of the modular theatres",
        "A modular operating theatre",
        None,
    ),
    "peds": (
        "photos-originals/peds.webp",
        "A doctor examining a young patient",
        "Paediatric care",
        None,
    ),
    "ward-rounds": (
        "photos-site/ward-rounds.jpg",
        "A consultant-led ward round",
        "A consultant-led ward round",
        None,
    ),
    "leader-hanif": (
        "photos-site/leader-hanif.jpg",
        "Mian Muhammad Hanif (SI), Patron in Chief of Ali Fatima Hospital",
        "Mian Muhammad Hanif (SI)",
        None,
    ),
    "leader-mustafa": (
        "photos-site/leader-mustafa.jpg",
        "Dr Dimple Mustafa, Medical Superintendent of Ali Fatima Hospital",
        "Dr Dimple Mustafa",
        None,
    ),
    "leader-amin": (
        "photos-site/leader-amin.jpg",
        "Muhammad Haider Amin, Chairman of Ali Fatima Hospital",
        "Muhammad Haider Amin",
        None,
    ),
}

CERT_LABELS = {
    "cert-iso": "ISO 9001:2015",
    "cert-phc": "Punjab Healthcare Commission",
    "cert-pmdc": "Pakistan Medical &amp; Dental Council",
    "cert-cpsp": "College of Physicians &amp; Surgeons Pakistan",
    "cert-pnra": "Pakistan Nuclear Regulatory Authority",
    "cert-pnc": "Pakistan Nursing Council",
    "cert-phota": "Punjab Human Organ Transplant Authority",
    "cert-pbta": "Punjab Blood Transfusion Authority",
}


def lqip(im: Image.Image) -> str:
    tiny = im.copy()
    tiny.thumbnail((28, 28), Image.LANCZOS)
    buf = io.BytesIO()
    tiny.save(buf, "WEBP", quality=45, method=5)
    return "data:image/webp;base64," + base64.b64encode(buf.getvalue()).decode()


def main() -> None:
    sys.stdout.reconfigure(encoding="utf-8")
    OUT.mkdir(parents=True, exist_ok=True)
    CERTS_DIR.mkdir(parents=True, exist_ok=True)

    manifest: dict[str, dict] = {}
    rules: list[str] = []
    total_bytes = 0

    for slug, (rel, alt, caption, crop) in PHOTOS.items():
        path = SRC / rel
        if not path.exists():
            print(f"  ! missing {rel}")
            continue
        im = ImageOps.exif_transpose(Image.open(path)).convert("RGB")
        if crop:
            w0, h0 = im.size
            box = (
                int(crop[0] * w0),
                int(crop[1] * h0),
                int(crop[2] * w0),
                int(crop[3] * h0),
            )
            im = im.crop(box)
        w, h = im.size
        variants = []
        for width in ladder_for(w, h):
            height = round(h * width / w)
            dest = OUT / f"{slug}-{width}.webp"
            im.resize((width, height), Image.LANCZOS).save(
                dest, "WEBP", quality=QUALITY, method=6
            )
            size = dest.stat().st_size
            total_bytes += size
            variants.append({"w": width, "h": height, "src": dest.name, "bytes": size})
            print(f"  {slug:14s} {width:5d}x{height:<5d} {size // 1024:4d} KB")
        manifest[slug] = {
            "alt": alt,
            "caption": caption,
            "width": w,
            "height": h,
            "ar": round(w / h, 4),
            "lqip": lqip(im),
            "variants": variants,
            "src": variants[0]["src"],
            "largest": variants[-1]["src"],
        }
        rules.append(f'img[data-lqip="{slug}"]{{background-image:url("{manifest[slug]["lqip"]}")}}')

    for name, label in CERT_LABELS.items():
        src = SRC / "certificates" / f"{name}.webp"
        if src.exists():
            shutil.copyfile(src, CERTS_DIR / f"{name}.webp")

    (OUT / "manifest.json").write_text(json.dumps(manifest, indent=1), "utf8")
    CSS.write_text(
        "/* generated by scripts/build-images.py — blur-up placeholders */\n"
        + "\n".join(rules)
        + "\n",
        "utf8",
    )
    print(
        f"\n{len(manifest)} photos, "
        f"{sum(len(m['variants']) for m in manifest.values())} variants, "
        f"{total_bytes / 1024 / 1024:.1f} MB total"
    )


if __name__ == "__main__":
    main()
