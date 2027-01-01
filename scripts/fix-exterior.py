"""Neutralise the baked-in red wash on the AFH exterior photograph.

The supplied photo has a red gradient over roughly the right half. The sky in
the clean left part is a reliable reference: for each image column we compare
the average sky colour with the reference columns and undo the difference.
"""
from PIL import Image
import numpy as np

SRC = "afh-pictures/afh-pictures/photos-site/afh-exterior.jpg"
OUT = "review/exterior-fixed.jpg"

im = Image.open(SRC).convert("RGB")
a = np.asarray(im).astype(np.float32)
h, w, _ = a.shape
print("source", w, "x", h)

# sky band: top 12% of the frame (cloud + blue), avoids the parapet
band = a[: int(h * 0.12)]

# reference = the clean columns just left of where the wash starts
ref_cols = band[:, int(w * 0.18): int(w * 0.30)].reshape(-1, 3)
ref = ref_cols.mean(axis=0) + 1e-6

gains = np.ones((w, 3), dtype=np.float32)
for x in range(w):
    m = band[:, x].mean(axis=0) + 1e-6
    gains[x] = ref / m

# smoke out noise in the per-column estimate
k = 61
pad = np.pad(gains, ((k // 2, k // 2), (0, 0)), mode="edge")
kernel = np.ones(k, dtype=np.float32) / k
gains = np.stack([np.convolve(pad[:, c], kernel, mode="valid") for c in range(3)], axis=1)

# do not push columns brighter than 1.0 gain: the wash only darkens/tints
gains = np.clip(gains, 0.55, 1.0)

out = np.clip(a * gains[None, :, :], 0, 255).astype(np.uint8)
Image.fromarray(out).save(OUT, quality=90)
print("wrote", OUT)
print("gain at left/middle/right:", gains[int(w * .1)], gains[int(w * .5)], gains[int(w * .95)])
