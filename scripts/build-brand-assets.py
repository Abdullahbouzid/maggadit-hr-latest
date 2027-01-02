#!/usr/bin/env python3
"""Derive every app icon / splash / admin mark from the approved Maggadit artwork.

Source: mobile/assets/branding/app_icon_source.png (square lockup: diamond mark
above the Maggadit wordmark on the brand charcoal background).

Everything is sampled from the artwork itself, so swapping the source image
regenerates a consistent icon set (Android mipmaps, adaptive layers, native
splash cover, Flutter/PWA icons and the admin panel logo marks).
"""

from pathlib import Path

import numpy as np
from PIL import Image, ImageDraw, ImageFilter

ROOT = Path(__file__).resolve().parents[1]
MOBILE = ROOT / "mobile"
RES = MOBILE / "android/app/src/main/res"
BRAND = MOBILE / "assets/branding"
ADMIN_ASSETS = ROOT / "public/ui/assets"
SRC = BRAND / "app_icon_source.png"
# Splash uses the original full lockup (same artwork as BrandLogoPlate), on the
# midpoint of the in-app auth gradient so native -> Flutter has no colour jump.
LOGO_FULL = BRAND / "logo_full.png"
SPLASH_BG = (46, 36, 56)  # #2E2438 = AppColors.brand900
SPLASH_RADIUS_RATIO = 0.22

CORNER_RATIO = 0.18
BRAND_PURPLE = (138, 107, 174)  # --brand-500


def background_color(src: Image.Image) -> tuple[int, int, int]:
    """Median colour of the four corners — the artwork's own background."""
    rgb = np.asarray(src.convert("RGB"))
    h, w = rgb.shape[:2]
    patch = max(4, min(h, w) // 40)
    corners = np.concatenate([
        rgb[:patch, :patch].reshape(-1, 3),
        rgb[:patch, -patch:].reshape(-1, 3),
        rgb[-patch:, :patch].reshape(-1, 3),
        rgb[-patch:, -patch:].reshape(-1, 3),
    ])
    return tuple(int(c) for c in np.median(corners, axis=0))


def flatten(src: Image.Image, bg: tuple[int, int, int]) -> Image.Image:
    """Full-bleed RGB square: any transparency is composited over the background."""
    base = Image.new("RGB", src.size, bg)
    base.paste(src.convert("RGBA"), (0, 0), src.convert("RGBA"))
    return base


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
    """Diamond mark only (no wordmark) on a transparent square canvas."""
    rgb = np.asarray(src.convert("RGB")).astype(np.float32)
    h, w = rgb.shape[:2]
    bg = np.array(background_color(src), dtype=np.float32)

    diff = np.abs(rgb - bg).sum(axis=2)
    ink = diff > 60
    ink[int(h * 0.62):, :] = False  # drop the wordmark below the mark

    ys, xs = np.where(ink)
    if len(xs) == 0:
        raise SystemExit("Could not locate the mark in the source artwork")

    pad = int(min(w, h) * 0.02)
    crop = src.crop((max(0, xs.min() - pad), max(0, ys.min() - pad),
                     min(w, xs.max() + pad), min(h, ys.max() + pad)))

    arr = np.asarray(crop.convert("RGB")).astype(np.float32)
    alpha = np.clip((np.abs(arr - bg).sum(axis=2) - 30) / 60.0, 0, 1)
    alpha = Image.fromarray((alpha * 255).astype(np.uint8)).filter(ImageFilter.GaussianBlur(0.6))

    out = Image.new("RGBA", crop.size, (0, 0, 0, 0))
    out.paste(crop, (0, 0), alpha)
    out = out.crop(out.getbbox())

    side = max(out.size)
    canvas = Image.new("RGBA", (side, side), (0, 0, 0, 0))
    canvas.paste(out, ((side - out.width) // 2, (side - out.height) // 2), out)
    return canvas


def silhouette(mark: Image.Image, color: tuple[int, int, int], size: int) -> Image.Image:
    """Flat single-colour version of the mark (for light or dark UI surfaces)."""
    alpha = mark.split()[-1].resize((size, size), Image.LANCZOS)
    out = Image.new("RGBA", (size, size), (*color, 0))
    out.putalpha(alpha)
    return out


def write_png(img: Image.Image, path: Path) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    img.save(path, optimize=True)
    print(f"  {path.relative_to(ROOT)}")


def write_launcher_background(path: Path, bg: tuple[int, int, int]) -> None:
    hex_color = "#%02X%02X%02X" % bg
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(
        '<?xml version="1.0" encoding="utf-8"?>\n'
        '<shape xmlns:android="http://schemas.android.com/apk/res/android"\n'
        '    android:shape="rectangle">\n'
        f'    <solid android:color="{hex_color}" />\n'
        '</shape>\n'
    )
    print(f"  {path.relative_to(ROOT)} ({hex_color})")


def write_splash_color(path: Path, bg: tuple[int, int, int]) -> None:
    hex_color = "#%02X%02X%02X" % bg
    path.write_text(
        '<?xml version="1.0" encoding="utf-8"?>\n'
        '<resources>\n'
        f'    <color name="splash_background">{hex_color}</color>\n'
        '</resources>\n'
    )
    print(f"  {path.relative_to(ROOT)} ({hex_color})")


def main() -> None:
    src = Image.open(SRC).convert("RGBA")
    bg = background_color(src)
    master = flatten(src, bg)

    print("Source background: #%02X%02X%02X" % bg)

    print("Flutter / PWA branding")
    write_png(master.resize((1024, 1024), Image.LANCZOS), BRAND / "app_icon.png")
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

    write_launcher_background(RES / "drawable/ic_launcher_background.xml", bg)
    write_splash_color(RES / "values/colors.xml", SPLASH_BG)

    print("Native splash cover (logo_full on the brand plate)")
    splash = Image.open(LOGO_FULL).convert("RGBA")
    for density, size in {
        "mdpi": 240, "hdpi": 360, "xhdpi": 480, "xxhdpi": 720, "xxxhdpi": 960,
    }.items():
        write_png(rounded(splash, size, SPLASH_RADIUS_RATIO), RES / f"drawable-{density}/splash_cover.png")
    write_png(rounded(splash, 1024, SPLASH_RADIUS_RATIO), RES / "drawable-nodpi/splash_cover.png")

    print("iOS launch images")
    ios_launch = MOBILE / "ios/Runner/Assets.xcassets/LaunchImage.imageset"
    for name, size in {
        "LaunchImage.png": 240, "LaunchImage@2x.png": 480, "LaunchImage@3x.png": 720,
    }.items():
        write_png(rounded(splash, size, SPLASH_RADIUS_RATIO), ios_launch / name)

    print("Web / PWA icons")
    web = MOBILE / "web"
    write_png(master.resize((192, 192), Image.LANCZOS), web / "icons/Icon-192.png")
    write_png(master.resize((512, 512), Image.LANCZOS), web / "icons/Icon-512.png")
    write_png(master.resize((192, 192), Image.LANCZOS), web / "icons/Icon-maskable-192.png")
    write_png(master.resize((512, 512), Image.LANCZOS), web / "icons/Icon-maskable-512.png")
    write_png(master.resize((64, 64), Image.LANCZOS), web / "favicon.png")

    print("Admin panel assets")
    write_png(master.resize((512, 512), Image.LANCZOS), ADMIN_ASSETS / "app-icon.png")
    write_png(silhouette(mark, (255, 255, 255), 512), ADMIN_ASSETS / "logo-mark-white.png")
    write_png(silhouette(mark, BRAND_PURPLE, 512), ADMIN_ASSETS / "logo-mark-brand.png")
    write_png(master.resize((1024, 1024), Image.LANCZOS), ADMIN_ASSETS / "logo-full.png")


if __name__ == "__main__":
    main()
