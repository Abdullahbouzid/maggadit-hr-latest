#!/usr/bin/env python3
"""Bundle the project for download (no secrets, no build caches).

Default: source-only archive (composer install required).
With --full: also bundles PHP vendor/ so the project runs without composer.

Writes public/downloads/maggadit-attendance-<kind>-<date>.zip and refreshes
public/downloads/maggadit-attendance-<kind>-latest.zip.
"""

import argparse
import datetime
import os
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
OUT_DIR = ROOT / "public/downloads"

EXCLUDED_DIRS = {
    ".git", ".runtime", ".idea", "node_modules",
    "mobile/build", "mobile/.dart_tool", "mobile/android/.gradle",
    "mobile/android/app/build", "mobile/.idea",
    "storage/logs", "storage/framework/cache", "storage/framework/sessions",
    "storage/framework/views", "bootstrap/cache",
}
EXCLUDED_FILES = {
    ".env", ".phpunit.result.cache", "mobile/android/local.properties",
    "mobile/android/key.properties", "mobile/android/app/google-services.json",
    "mobile/ios/Runner/GoogleService-Info.plist", "public/hot",
    "storage/app/private/fcm-service-account.json",
}
EXCLUDED_PREFIXES = ("public/downloads/",)


FULL_ONLY_EXCLUDED_DIRS = {"vendor"}


def skip(rel: str, include_vendor: bool = False) -> bool:
    if rel in EXCLUDED_FILES:
        return True
    if rel.startswith(EXCLUDED_PREFIXES):
        return True
    parts = rel.split("/")
    excluded = EXCLUDED_DIRS if include_vendor else EXCLUDED_DIRS | FULL_ONLY_EXCLUDED_DIRS
    for i in range(1, len(parts) + 1):
        if "/".join(parts[:i]) in excluded:
            return True
    return rel.endswith((".pyc", ".log", ".apk"))


def build(target: Path, include_vendor: bool = False) -> None:
    count = 0
    with zipfile.ZipFile(target, "w", zipfile.ZIP_DEFLATED, compresslevel=6) as zf:
        for dirpath, dirnames, filenames in os.walk(ROOT):
            rel_dir = os.path.relpath(dirpath, ROOT).replace(os.sep, "/")
            if rel_dir == ".":
                rel_dir = ""
            dirnames[:] = [
                d for d in sorted(dirnames)
                if not skip(f"{rel_dir}/{d}".lstrip("/"), include_vendor)
            ]
            for name in sorted(filenames):
                rel = f"{rel_dir}/{name}".lstrip("/")
                if skip(rel, include_vendor):
                    continue
                zf.write(ROOT / rel, f"maggadit-attendance/{rel}")
                count += 1
    size = target.stat().st_size / 1024 / 1024
    print(f"{target.name}: {count} files, {size:.1f} MB")


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--full", action="store_true", help="include PHP vendor/")
    args = parser.parse_args()

    OUT_DIR.mkdir(parents=True, exist_ok=True)
    stamp = datetime.date.today().strftime("%Y%m%d")
    kind = "full" if args.full else "source"
    build(OUT_DIR / f"maggadit-attendance-{kind}-{stamp}.zip", args.full)
    build(OUT_DIR / f"maggadit-attendance-{kind}-latest.zip", args.full)


if __name__ == "__main__":
    main()
