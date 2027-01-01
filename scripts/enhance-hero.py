"""AI-upscale the hospital front photo (583x510) for the home hero.

Uses Real-ESRGAN x4plus (RRDB) weights on CPU via PyTorch, then downsamples the
4x result to 1600px wide and applies a light unsharp mask.
"""
import sys
from pathlib import Path

import urllib.request

import cv2
import numpy as np
import torch
import torch.nn as nn
import torch.nn.functional as F

SRC = Path("afh-pictures/afh-pictures/photos-site/afh-front.webp")
WEIGHTS = Path("models/RealESRGAN_x4plus.pth")
OUT = Path("afh-pictures/afh-pictures/photos-site/afh-front-hero.jpg")


class ResidualDenseBlock(nn.Module):
    def __init__(self, nf=64, gc=32):
        super().__init__()
        self.conv1 = nn.Conv2d(nf, gc, 3, 1, 1)
        self.conv2 = nn.Conv2d(nf + gc, gc, 3, 1, 1)
        self.conv3 = nn.Conv2d(nf + 2 * gc, gc, 3, 1, 1)
        self.conv4 = nn.Conv2d(nf + 3 * gc, gc, 3, 1, 1)
        self.conv5 = nn.Conv2d(nf + 4 * gc, nf, 3, 1, 1)
        self.lrelu = nn.LeakyReLU(0.2, True)

    def forward(self, x):
        x1 = self.lrelu(self.conv1(x))
        x2 = self.lrelu(self.conv2(torch.cat((x, x1), 1)))
        x3 = self.lrelu(self.conv3(torch.cat((x, x1, x2), 1)))
        x4 = self.lrelu(self.conv4(torch.cat((x, x1, x2, x3), 1)))
        x5 = self.conv5(torch.cat((x, x1, x2, x3, x4), 1))
        return x5 * 0.2 + x


class RRDB(nn.Module):
    def __init__(self, nf, gc=32):
        super().__init__()
        self.rdb1 = ResidualDenseBlock(nf, gc)
        self.rdb2 = ResidualDenseBlock(nf, gc)
        self.rdb3 = ResidualDenseBlock(nf, gc)

    def forward(self, x):
        out = self.rdb3(self.rdb2(self.rdb1(x)))
        return out * 0.2 + x


class RRDBNet(nn.Module):
    def __init__(self, nf=64, nb=23, gc=32):
        super().__init__()
        self.conv_first = nn.Conv2d(3, nf, 3, 1, 1)
        self.body = nn.Sequential(*[RRDB(nf, gc) for _ in range(nb)])
        self.conv_body = nn.Conv2d(nf, nf, 3, 1, 1)
        self.conv_up1 = nn.Conv2d(nf, nf, 3, 1, 1)
        self.conv_up2 = nn.Conv2d(nf, nf, 3, 1, 1)
        self.conv_hr = nn.Conv2d(nf, nf, 3, 1, 1)
        self.conv_last = nn.Conv2d(nf, 3, 3, 1, 1)
        self.lrelu = nn.LeakyReLU(0.2, True)

    def forward(self, x):
        feat = self.conv_first(x)
        feat = feat + self.conv_body(self.body(feat))
        feat = self.lrelu(self.conv_up1(F.interpolate(feat, scale_factor=2, mode="nearest")))
        feat = self.lrelu(self.conv_up2(F.interpolate(feat, scale_factor=2, mode="nearest")))
        return self.conv_last(self.lrelu(self.conv_hr(feat)))


WEIGHTS_URL = (
    "https://github.com/xinntao/Real-ESRGAN/releases/download/v0.1.0/RealESRGAN_x4plus.pth"
)


def ensure_weights():
    """The 64 MB checkpoint is not kept in the project; fetch it once on demand."""
    if WEIGHTS.exists():
        return
    WEIGHTS.parent.mkdir(parents=True, exist_ok=True)
    print(f"  downloading {WEIGHTS.name} …")
    urllib.request.urlretrieve(WEIGHTS_URL, WEIGHTS)


def load_model():
    ensure_weights()
    model = RRDBNet()
    state = torch.load(WEIGHTS, map_location="cpu")
    state = state.get("params_ema", state.get("params", state))
    missing, unexpected = model.load_state_dict(state, strict=False)
    print(f"  weights: {len(missing)} missing, {len(unexpected)} unexpected")
    if missing:
        raise SystemExit("weight layout does not match")
    model.eval()
    return model


def upscale(model, img, tile=224, pad=12):
    """Run the network over padded tiles and stitch the results."""
    h, w, _ = img.shape
    out = np.zeros((h * 4, w * 4, 3), dtype=np.float32)
    for y in range(0, h, tile):
        for x in range(0, w, tile):
            y0, x0 = max(y - pad, 0), max(x - pad, 0)
            y1, x1 = min(y + tile + pad, h), min(x + tile + pad, w)
            patch = img[y0:y1, x0:x1]
            t = torch.from_numpy(patch.transpose(2, 0, 1)).float().unsqueeze(0) / 255.0
            with torch.no_grad():
                sr = model(t).clamp(0, 1)[0].numpy().transpose(1, 2, 0) * 255.0
            # trim the padding back off, in output coordinates
            ty, tx = (y - y0) * 4, (x - x0) * 4
            th = min(y1 - y, tile) * 4
            tw = min(x1 - x, tile) * 4
            out[y * 4:y * 4 + th, x * 4:x * 4 + tw] = sr[ty:ty + th, tx:tx + tw]
        print(f"  row {y}/{h}")
    return np.clip(out, 0, 255).astype(np.uint8)


def main():
    img = cv2.imread(str(SRC))
    print("source", img.shape[1], "x", img.shape[0])
    model = load_model()
    big = upscale(model, img)
    print("AI output", big.shape[1], "x", big.shape[0])

    target_w = 1600
    target_h = round(big.shape[0] * target_w / big.shape[1])
    small = cv2.resize(big, (target_w, target_h), interpolation=cv2.INTER_AREA)

    # gentle contrast + unsharp so the downsample does not look washed out
    blur = cv2.GaussianBlur(small, (0, 0), 1.2)
    sharp = cv2.addWeighted(small, 1.35, blur, -0.35, 0)
    lab = cv2.cvtColor(sharp, cv2.COLOR_BGR2LAB)
    l, a, b = cv2.split(lab)
    l = cv2.createCLAHE(clipLimit=1.1, tileGridSize=(8, 8)).apply(l)
    final = cv2.cvtColor(cv2.merge([l, a, b]), cv2.COLOR_LAB2BGR)

    cv2.imwrite(str(OUT), final, [cv2.IMWRITE_JPEG_QUALITY, 92])
    print("wrote", OUT, final.shape[1], "x", final.shape[0])
    sys.stdout.flush()


if __name__ == "__main__":
    main()
