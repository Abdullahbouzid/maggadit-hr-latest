#!/usr/bin/env python3
"""Derive every app icon / splash asset from the approved Maggadit icon artwork.

Source: mobile/assets/branding/app_icon_source.png (1254x1254, rounded square
with black corners). Outputs Android mipmaps, adaptive-icon layers, the native
splash cover and the Flutter/PWA branding images.
"""

from pathlib import Path

import numpy as np
from PIL import Image, ImageDraw, ImageFilter

ROOT = Path(__file__).resolve().parents[1]
MOBILE = ROOT / "mobile"
RES = MOBILE / "android/app/src/main/res"
BRAND = MOBILE / "assets/branding"
SRC = BRAND / "app_icon_source.png"

TOP_LEFT = (166, 55, 234)
BOTTOM_RIGHT = (42, 2, 105)
DEEP = (30, 8, 62)
CORNER_RATIO = 0.18


def gradient(size: int) -> Image.Image:
    y, x = np.mgrid[0:size, 0:size].astype(np.float32)
    t = (x / size * 0.55 + y / size * 0.45)[..., None]
    top = np.array(TOP_LEFT, dtype=np.float32)
    bottom = np.array(BOTTOM_RIGHT, dtype=np.float32)
    data = top + (bottom - top) * t
    return Image.fromarray(data.astype(np.uint8), "RGB")


def square_master(src: Image.Image) -> Image.Image:
    """Fill the black corners with a matching gradient so the icon is full-bleed."""
    rgb = np.asarray(src.convert("RGB")).astype(np.float32)
    alpha = np.clip((rgb.sum(axis=2) - 45) / 45.0, 0, 1)[..., None]
    bg = np.asarray(gradient(src.width).resize(src.size)).astype(np.float32)
    merged = rgb * alpha + bg * (1 - alpha)
    return Image.fromarray(merged.astype(np.uint8), "RGB")


def rounded(img: Image.Image, size: int, radius_ratio: float = CORNER_RATIO) -> Image.Image:
    img = img.resize((size, size), Image.LANCZOS)
    mask = Image.new("L", (size * 4, size * 4), 0)
    ImageDraw.Draw(mask).rounded_rectangle(
        (0, 0, size * 4 - 1, size * 4 - 1), radius=int(size * 4 * radius_ratio), fill=255
    )
    mask = mask.resize((size, size), Image.LANCZOS)
    out = Image.new("RGBA", (size, size), (0, 0, 0, 0))
    out.paste(img, (0, 0), mask)
    return out


def circular(img: Image.Image, size: int) -> Image.Image:
    img = img.resize((size, size), Image.LANCZOS)
    mask = Image.new("L", (size * 4, size * 4), 0)
    ImageDraw.Draw(mask).ellipse((0, 0, size * 4 - 1, size * 4 - 1), fill=255)
    mask = mask.resize((size, size), Image.LANCZOS)
    out = Image.new("RGBA", (size, size), (0, 0, 0, 0))
    out.paste(img, (0, 0), mask)
    return out


def mark_layer(src: Image.Image) -> Image.Image:
    """White diamond mark + accent blocks on a transparent canvas."""
    crop = src.crop((200, 60, 1060, 760))
    rgb = np.asarray(crop.convert("RGB")).astype(np.float32)
    lum = rgb.sum(axis=2)
    alpha = np.clip((lum - 60) / 70.0, 0, 1)
    alpha = Image.fromarray((alpha * 255).astype(np.uint8)).filter(ImageFilter.GaussianBlur(0.6))
    out = Image.new("RGBA", crop.size, (0, 0, 0, 0))
    out.paste(crop, (0, 0), alpha)
    bbox = out.getbbox()
    out = out.crop(bbox)
    side = max(out.size)
    canvas = Image.new("RGBA", (side, side), (0, 0, 0, 0))
    canvas.paste(out, ((side - out.width) // 2, (side - out.height) // 2), out)
    return canvas


def write_png(img: Image.Image, path: Path) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    img.save(path, optimize=True)
    print(f"  {path.relative_to(ROOT)}")


def main() -> None:
    src = Image.open(SRC).convert("RGB")
    master = square_master(src)
    master_1024 = master.resize((1024, 1024), Image.LANCZOS)

    print("Flutter / PWA branding")
    write_png(master_1024, BRAND / "app_icon.png")
    write_png(rounded(master, 1024), BRAND / "app_cover.png")

    print("Android legacy + round launcher icons")
    for density, size in {
        "mdpi": 48, "hdpi": 72, "xhdpi": 96, "xxhdpi": 144, "xxxhdpi": 192,
    }.items():
        write_png(master.resize((size, size), Image.LANCZOS), RES / f"mipmap-{density}/ic_launcher.png")
        write_png(circular(master, size), RES / f"mipmap-{density}/ic_launcher_round.png")

    print("Android adaptive icon foreground (mark only, safe-zone padded)")
    mark = mark_layer(src)
    for density, size in {
        "mdpi": 108, "hdpi": 162, "xhdpi": 216, "xxhdpi": 324, "xxxhdpi": 432,
    }.items():
        canvas = Image.new("RGBA", (size, size), (0, 0, 0, 0))
        inner = int(size * 0.56)
        scaled = mark.resize((inner, inner), Image.LANCZOS)
        canvas.paste(scaled, ((size - inner) // 2, (size - inner) // 2), scaled)
        write_png(canvas, RES / f"drawable-{density}/ic_launcher_foreground.png")

    print("Native splash cover")
    write_png(rounded(master, 1024), RES / "drawable-nodpi/splash_cover.png")

    print("Web / PWA icons")
    web = MOBILE / "web"
    write_png(master.resize((192, 192), Image.LANCZOS), web / "icons/Icon-192.png")
    write_png(master.resize((512, 512), Image.LANCZOS), web / "icons/Icon-512.png")
    write_png(master.resize((192, 192), Image.LANCZOS), web / "icons/Icon-maskable-192.png")
    write_png(master.resize((512, 512), Image.LANCZOS), web / "icons/Icon-maskable-512.png")
    write_png(master.resize((64, 64), Image.LANCZOS), web / "favicon.png")

    print("Admin panel asset")
    write_png(master.resize((512, 512), Image.LANCZOS), ROOT / "public/ui/assets/app-icon.png")


if __name__ == "__main__":
    main()
