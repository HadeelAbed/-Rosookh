#!/usr/bin/env python3
"""دفعة يومية من سرد الحكايات بصوت الجدّ الحكواتي (Gemini TTS · Algieba).

الحصة المجانية ١٠ طلبات في اليوم لكل نموذج، فالدفعة تأخذ عشرة مشاهد ثم تتوقف.
كل تشغيل يتخطى ما اكتمل، فيكفي تشغيل السكربت مرة كل يوم حتى تنتهي الحكايات.

الخطوات: توليد wav ← ضغط إلى mp3 خفيف ← رفع الملفات إلى السيرفر.

الاستخدام:
    py -3 scripts/story-audio-daily.py              # ١٠ مشاهد
    py -3 scripts/story-audio-daily.py --limit 4    # دفعة أصغر
    py -3 scripts/story-audio-daily.py --no-upload  # توليد فقط
"""

from __future__ import annotations

import argparse
import glob
import os
import subprocess
import sys
import time
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
AUDIO = ROOT / "public" / "audio" / "stories"
CURLRC = ROOT / "var" / "deploy" / "curlrc"
FTP_HOST = "ftp://ftpupload.net"
FTP_DIR = "/htdocs/public/audio/stories"

FILTER = (
    "silenceremove=start_periods=1:start_threshold=-50dB:start_silence=0.15,"
    "areverse,"
    "silenceremove=start_periods=1:start_threshold=-50dB:start_silence=0.25,"
    "areverse,"
    "loudnorm=I=-16:TP=-1.5:LRA=11"
)

if hasattr(sys.stdout, "reconfigure"):
    sys.stdout.reconfigure(encoding="utf-8", errors="replace")


def ffmpeg_exe() -> str:
    try:
        import imageio_ffmpeg
        return imageio_ffmpeg.get_ffmpeg_exe()
    except Exception:  # noqa: BLE001
        return "ffmpeg"


def generate(limit: int) -> int:
    cmd = [sys.executable, str(ROOT / "scripts" / "generate-google-tts.py"),
           "--limit", str(limit), "--delay", "3"]
    print("== توليد", limit, "مشهداً بصوت Algieba ==", flush=True)
    return subprocess.call(cmd, cwd=str(ROOT))


def compress() -> list[str]:
    ff = ffmpeg_exe()
    done = []

    for wav in sorted(glob.glob(str(AUDIO / "*.wav"))):
        mp3 = wav[:-4] + ".mp3"
        subprocess.run([ff, "-v", "error", "-y", "-i", wav, "-af", FILTER,
                        "-ac", "1", "-ar", "24000", "-b:a", "56k", mp3],
                       capture_output=True)
        if os.path.exists(mp3) and os.path.getsize(mp3) > 4000:
            os.remove(wav)
            done.append(os.path.basename(mp3))
            print("[mp3]", os.path.basename(mp3), os.path.getsize(mp3) // 1024, "KB", flush=True)
        else:
            print("[x] فشل الضغط:", os.path.basename(wav), flush=True)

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
        print("[x] لا يوجد ملف اعتماد FTP:", CURLRC.relative_to(ROOT))

        return 0, len(names)

    ok = failed = 0

    for name in names:
        local = AUDIO / name
        temp = f"zz-{name}.new"
        size = local.stat().st_size

        # الاستضافة لا تستبدل محتوى ملف موجود (تبقى النسخة القديمة)،
        # لذلك نرفع باسم مؤقت ثم نحذف القديم ونعيد التسمية.
        for attempt in range(3):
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


def main() -> int:
    parser = argparse.ArgumentParser(description="دفعة يومية لسرد الحكايات")
    parser.add_argument("--limit", type=int, default=10, help="عدد المشاهد في الدفعة")
    parser.add_argument("--no-upload", action="store_true")
    args = parser.parse_args()

    generate(args.limit)
    made = compress()

    if not made:
        print("\nلم يُنتج شيء جديد (الحصة انتهت أو اكتمل كل شيء).")

        return 0

    if args.no_upload:
        print(f"\n{len(made)} ملفاً جاهزاً بلا رفع.")

        return 0

    ok, failed = upload(made)
    print(f"\nالإجمالي: {len(made)} · رُفع: {ok} · فشل: {failed}")

    return 0 if failed == 0 else 1


if __name__ == "__main__":
    raise SystemExit(main())
