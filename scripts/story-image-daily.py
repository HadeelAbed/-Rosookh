#!/usr/bin/env python3
"""دفعة يومية من صور مشاهد الحكايات (Gemini Image).

الحصة المجانية محدودة في اليوم، فالسكربت يأخذ عشرة صور ثم يتوقف،
ويكمل من حيث توقف في اليوم التالي.

الخطوات: توليد jpg ← تصغير إلى ٩٠٠ بكسل وضغط ← رفع للموقع.

الاستخدام:
    py -3 scripts/story-image-daily.py              # ١٠ صور
    py -3 scripts/story-image-daily.py --covers     # أغلفة السور الناقصة
    py -3 scripts/story-image-daily.py --no-upload  # توليد وضغط فقط
"""

from __future__ import annotations

import argparse
import os
import subprocess
import sys
import time
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
IMAGES = ROOT / "public" / "images" / "surah-stories"
CURLRC = ROOT / "var" / "deploy" / "curlrc"
FTP_HOST = "ftp://ftpupload.net"
FTP_DIR = "/htdocs/public/images/surah-stories"

if hasattr(sys.stdout, "reconfigure"):
    sys.stdout.reconfigure(encoding="utf-8", errors="replace")


def generate(limit: int, covers: bool) -> int:
    cmd = [sys.executable, str(ROOT / "scripts" / "generate-story-images.py")]
    if covers:
        cmd += ["--covers"]
    cmd += ["--limit", str(limit)]
    print("== توليد", limit, "صورة ==", flush=True)

    return subprocess.call(cmd, cwd=str(ROOT))


def compress(names: list[str]) -> list[str]:
    """تصغير الصورة إلى ٩٠٠ بكسل وضغطها، مثل بقية صور الموقع."""
    try:
        from PIL import Image
    except ImportError:
        print("[!] مكتبة الصور غير مثبتة — نرفع كما هي")
        return names

    done = []
    for name in names:
        path = IMAGES / name
        try:
            image = Image.open(path).convert("RGB")
            width = 900
            height = round(image.height * width / image.width)
            image = image.resize((width, height), Image.LANCZOS)
            image.save(path, "JPEG", quality=72, optimize=True, progressive=True)
            done.append(name)
            print("[jpg]", name, path.stat().st_size // 1024, "KB", flush=True)
        except Exception as exc:  # noqa: BLE001
            print("[x] ضغط فاشل:", name, exc, flush=True)

    return done


def remote_size(name: str) -> int:
    """حجم الملف على السيرفر، أو -1 إن لم يوجد."""
    head = subprocess.run(
        ["curl", "-sS", "--connect-timeout", "25", "-K", str(CURLRC),
         "-I", f"{FTP_HOST}{FTP_DIR}/{name}"], capture_output=True, text=True)

    for line in head.stdout.splitlines():
        if line.lower().startswith("content-length:"):
            try:
                return int(line.split(":", 1)[1].strip())
            except ValueError:
                return -1

    return -1


def upload(names: list[str]) -> tuple[int, int]:
    if not CURLRC.exists():
        print("[x] لا يوجد ملف اعتماد FTP")
        return 0, len(names)

    ok = failed = 0
    for name in names:
        local = IMAGES / name
        temp = f"zz-{name}.new"
        size = local.stat().st_size

        # الاستضافة لا تستبدل ملفاً موجوداً، فنرفع باسم مؤقت ثم نحذف ونعيد التسمية
        for _ in range(3):
            # تنظيف مؤقت قديم: *DELE لا يوقف curl إذا لم يوجد الملف
            subprocess.run(
                ["curl", "-sS", "--connect-timeout", "25", "-K", str(CURLRC),
                 "-Q", f"*DELE {FTP_DIR}/{temp}",
                 f"{FTP_HOST}/", "-o", os.devnull], capture_output=True)

            up = subprocess.run(
                ["curl", "-sS", "--connect-timeout", "25", "-K", str(CURLRC),
                 "-T", str(local), f"{FTP_HOST}{FTP_DIR}/{temp}"], capture_output=True)
            if up.returncode != 0:
                time.sleep(3)
                continue

            # لا نمسح الملف الحي إلا بعد التأكد من وصول المؤقت كاملاً
            got = remote_size(temp)
            if got != size:
                print("[x] حجم غير مطابق:", name, got, "≠", size, flush=True)
                time.sleep(3)
                continue

            move = subprocess.run(
                ["curl", "-sS", "--connect-timeout", "25", "-K", str(CURLRC),
                 "-Q", f"*DELE {FTP_DIR}/{name}",
                 "-Q", f"RNFR {FTP_DIR}/{temp}",
                 "-Q", f"RNTO {FTP_DIR}/{name}",
                 f"{FTP_HOST}/", "-o", os.devnull], capture_output=True)
            if move.returncode == 0:
                ok += 1
                print("[up]", name, flush=True)
                break
            time.sleep(3)
        else:
            failed += 1
            print("[x] رفع فاشل:", name, flush=True)

    return ok, failed


def new_files(before: set[str]) -> list[str]:
    return sorted(n for n in os.listdir(IMAGES)
                  if n.endswith(".jpg") and n not in before and (IMAGES / n).stat().st_size > 4000)


def main() -> int:
    parser = argparse.ArgumentParser(description="دفعة يومية لصور المشاهد")
    parser.add_argument("--limit", type=int, default=10)
    parser.add_argument("--covers", action="store_true")
    parser.add_argument("--no-upload", action="store_true")
    args = parser.parse_args()

    IMAGES.mkdir(parents=True, exist_ok=True)
    before = set(os.listdir(IMAGES))

    generate(args.limit, args.covers)
    made = compress(new_files(before))

    if not made:
        print("\nلم تُنتج صورة جديدة (الحصة انتهت أو اكتمل كل شيء).")
        return 0

    if args.no_upload:
        print(f"\n{len(made)} صورة جاهزة بلا رفع.")
        return 0

    ok, failed = upload(made)
    print(f"\nالإجمالي: {len(made)} · رُفع: {ok} · فشل: {failed}")

    return 0 if failed == 0 else 1


if __name__ == "__main__":
    raise SystemExit(main())
