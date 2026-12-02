#!/usr/bin/env python3
"""توليد سرد صوتي لحكايات السور (ملفات mp3 في public/audio/stories).

كل سطر من القصة يُعتبر "مشهداً" ويُولَّد له ملف صوتي منفصل، فيقدر المشغّل
يشغّل المشاهد بالترتيب ويُبرز المشهد الحالي.

الاستخدام:
    python scripts/generate-story-audio.py            # يولّد الناقص فقط
    python scripts/generate-story-audio.py --force    # يعيد توليد الكل
    python scripts/generate-story-audio.py --surah 1  # سورة واحدة

الأسماء الناتجة: public/audio/stories/{رقم السورة}-{رقم المشهد}.mp3
يحتاج اتصالاً بالإنترنت وقت التوليد فقط.
"""

import argparse
import asyncio
import json
import re
import sys
from pathlib import Path

import edge_tts

# على ويندوز قد يفشل طباعة العربية/الرموز في الطرفية الافتراضية
if hasattr(sys.stdout, "reconfigure"):
    sys.stdout.reconfigure(encoding="utf-8", errors="replace")
    sys.stderr.reconfigure(encoding="utf-8", errors="replace")

ROOT = Path(__file__).resolve().parent.parent
DATA_FILE = ROOT / "database" / "data" / "surah-stories.json"
OUTPUT_DIR = ROOT / "public" / "audio" / "stories"

DEFAULT_VOICE = "ar-SA-HamedNeural"
DEFAULT_RATE = "+0%"


def rate_for(direction: str, default: str) -> str:
    """إيقاع المشهد من إخراجه الصوتي (performance) لأنه بديل بلا نبرة."""
    text = (direction or "").lower()
    if "slow" in text or "hushed" in text or "pause" in text:
        return "-10%"
    if "excited" in text or "cheerful" in text or "bright" in text:
        return "+8%"
    return default


def split_scenes(story: str) -> list[str]:
    lines = [re.sub(r"\s+", " ", line).strip() for line in re.split(r"\r?\n", story or "")]
    return [line for line in lines if line]


async def synth(text: str, path: Path, voice: str, rate: str) -> None:
    communicate = edge_tts.Communicate(text, voice, rate=rate)
    await communicate.save(str(path))


async def main() -> int:
    parser = argparse.ArgumentParser(description="توليد سرد حكايات السور")
    parser.add_argument("--force", action="store_true", help="إعادة توليد الملفات الموجودة")
    parser.add_argument("--surah", type=int, default=None, help="رقم سورة محدّدة فقط")
    parser.add_argument("--voice", default=DEFAULT_VOICE)
    parser.add_argument("--rate", default=DEFAULT_RATE)
    parser.add_argument(
        "--no-performance",
        action="store_true",
        help="تجاهل إخراج المشهد الصوتي (performance) واستخدام --rate فقط",
    )
    args = parser.parse_args()

    stories = json.loads(DATA_FILE.read_text(encoding="utf-8"))
    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

    total = made = skipped = 0
    for number, data in stories.items():
        if args.surah and int(number) != args.surah:
            continue

        scenes = split_scenes(data.get("story", ""))
        performance = {} if args.no_performance else (data.get("performance") or {})
        for index, text in enumerate(scenes, start=1):
            total += 1
            target = OUTPUT_DIR / f"{number}-{index}.mp3"

            if target.exists() and not args.force:
                skipped += 1
                continue

            for attempt in range(3):
                try:
                    scene_rate = rate_for(performance.get(str(index), ""), args.rate)
                    await synth(text, target, args.voice, scene_rate)
                    made += 1
                    print(f"[ok] سورة {number} مشهد {index} → {target.name} ({target.stat().st_size // 1024} ك.ب)")
                    break
                except Exception as exc:  # noqa: BLE001 - نطبع السبب ونعيد المحاولة
                    if attempt == 2:
                        print(f"[x] سورة {number} مشهد {index}: {exc}", file=sys.stderr)
                    else:
                        await asyncio.sleep(1.5)

    print(f"\nالإجمالي: {total} · جديد: {made} · موجود مسبقاً: {skipped}")
    return 0


if __name__ == "__main__":
    raise SystemExit(asyncio.run(main()))
