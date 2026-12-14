#!/usr/bin/env python3
"""Bundle the project source for download (no secrets, no build caches).

Writes public/downloads/maggadit-hr-source-<date>.zip and refreshes
public/downloads/maggadit-hr-source-latest.zip.
"""

import datetime
import os
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
OUT_DIR = ROOT / "public/downloads"

EXCLUDED_DIRS = {
    ".git", ".runtime", ".idea", "vendor", "node_modules",
    "mobile/build", "mobile/.dart_tool", "mobile/android/.gradle",
    "mobile/android/app/build", "mobile/.idea",
    "storage/logs", "storage/framework/cache", "storage/framework/sessions",
    "storage/framework/views", "bootstrap/cache",
}
EXCLUDED_FILES = {
    ".env", ".phpunit.result.cache", "mobile/android/local.properties",
    "mobile/android/key.properties", "public/hot",
}
EXCLUDED_PREFIXES = ("public/downloads/",)


def skip(rel: str) -> bool:
    if rel in EXCLUDED_FILES:
        return True
    if rel.startswith(EXCLUDED_PREFIXES):
        return True
    parts = rel.split("/")
    for i in range(1, len(parts) + 1):
        if "/".join(parts[:i]) in EXCLUDED_DIRS:
            return True
    return rel.endswith((".pyc", ".log", ".apk"))


def build(target: Path) -> None:
    count = 0
    with zipfile.ZipFile(target, "w", zipfile.ZIP_DEFLATED, compresslevel=6) as zf:
        for dirpath, dirnames, filenames in os.walk(ROOT):
            rel_dir = os.path.relpath(dirpath, ROOT).replace(os.sep, "/")
            if rel_dir == ".":
                rel_dir = ""
            dirnames[:] = [
                d for d in sorted(dirnames)
                if not skip(f"{rel_dir}/{d}".lstrip("/"))
            ]
            for name in sorted(filenames):
                rel = f"{rel_dir}/{name}".lstrip("/")
                if skip(rel):
                    continue
                zf.write(ROOT / rel, f"maggadit-hr/{rel}")
                count += 1
    size = target.stat().st_size / 1024 / 1024
    print(f"{target.name}: {count} files, {size:.1f} MB")


def main() -> None:
    OUT_DIR.mkdir(parents=True, exist_ok=True)
    stamp = datetime.date.today().strftime("%Y%m%d")
    build(OUT_DIR / f"maggadit-hr-source-{stamp}.zip")
    build(OUT_DIR / "maggadit-hr-source-latest.zip")


if __name__ == "__main__":
    main()
