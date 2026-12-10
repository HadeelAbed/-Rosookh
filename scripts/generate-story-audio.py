#!/usr/bin/env python3
"""توليد سرد صوتي لحكايات السور (mp3 في public/audio/stories).

كل مشهد يُولَّد كملف صوتي واحد، لكن بنبرتين:
  - صوت الجدّ (ar-SA-HamedNeural): السرد + حوار الجدّ/الكبار
  - صوت الحفيد (ar-SA-ZariyahNeural): حوار الأطفال/النساء

يستخدم SSML لتغيير الصوت داخل المشهد (edge-tts يدعم <voice>).

الاستخدام:
    python scripts/generate-story-audio.py            # الناقص فقط
    python scripts/generate-story-audio.py --force    # إعادة توليد الكل
    python scripts/generate-story-audio.py --surah 78 # سورة واحدة
"""

import argparse
import asyncio
import json
import re
import sys

import edge_tts
from pathlib import Path

if hasattr(sys.stdout, "reconfigure"):
    sys.stdout.reconfigure(encoding="utf-8", errors="replace")
    sys.stderr.reconfigure(encoding="utf-8", errors="replace")

ROOT = Path(__file__).resolve().parent.parent
DATA_FILE = ROOT / "database" / "data" / "surah-stories.json"
OUTPUT_DIR = ROOT / "public" / "audio" / "stories"

GRANDPA_VOICE = "ar-SA-HamedNeural"
GRANDSON_VOICE = "ar-SA-ZariyahNeural"

# نبرة الطفل: نرفع تردد صوت الحفيد لأن الخدمة لا تقدّم صوت طفل جاهزاً
CHILD_PITCH = "+45Hz"
CHILD_RATE = "+4%"
GRANDPA_RATE = "-6%"

GRANDPA_KEYWORDS = ["جد", "جدّ", "أب", "أبي", "عم", "عمّ", "إمام", "أستاذ", "معلّم", "معلم",
                    "نبي", "رب", "الله", "رسول", "قاض", "حاكم", "ملك"]


def split_scenes(story: str) -> list[str]:
    lines = [re.sub(r"\s+", " ", line).strip() for line in re.split(r"\r?\n", story or "")]
    return [line for line in lines if line]


def voice_for_speaker(name: str) -> str:
    name = (name or "").strip()
    for kw in GRANDPA_KEYWORDS:
        if kw in name:
            return GRANDPA_VOICE
    return GRANDSON_VOICE


def escape_ssml(text: str) -> str:
    return (text.replace("&", "&amp;")
                .replace("<", "&lt;")
                .replace(">", "&gt;"))


QUOTE_RE = re.compile(r'[«"]([^»"]+)[»"]')


def is_grandfather_context(ctx: str) -> bool:
    for kw in GRANDPA_KEYWORDS:
        if kw in ctx:
            return True
    return False


def scene_parts(text: str) -> list[tuple[str, str]]:
    """المشهد بصوتين: الجدّ يسرد، والطفل يقرأ حواره.

    السرد (ما بين الاقتباسات) بصوت الجدّ. كل اقتباس «...» حوار: إن سبقه
    ذكر جدّ/أب/معلّم/نبي → صوت الجدّ، وإلا → صوت الطفل، مع رفع النبرة
    حتى تسمع نبرة طفل.
    """
    parts: list[tuple[str, str]] = []
    cursor = 0
    for m in QUOTE_RE.finditer(text):
        narration = text[cursor:m.start()].strip()
        if narration:
            parts.append((GRANDPA_VOICE, narration))
        ctx_start = max(0, m.start() - 60)
        ctx = text[ctx_start:m.start()]
        voice = GRANDPA_VOICE if is_grandfather_context(ctx) else GRANDSON_VOICE
        dialogue = m.group(1).strip()
        if dialogue:
            parts.append((voice, dialogue))
        cursor = m.end()

    tail = text[cursor:].strip()
    if tail:
        parts.append((GRANDPA_VOICE, tail))

    # مقاطع بلا حروف (نقطة أو شرطة فقط) تُفشل الخدمة، فنحذفها
    parts = [
        (voice, t)
        for voice, t in parts
        if len(re.findall(r"[\u0621-\u064A]", t)) >= 2
    ]

    return parts or [(GRANDPA_VOICE, text.strip())]


def _speak(text: str, voice: str):
    """نسخة Communicate بضبط نبرة مناسب لكل صوت."""
    import edge_tts as _et

    if voice == GRANDSON_VOICE:
        return _et.Communicate(text, voice, pitch=CHILD_PITCH, rate=CHILD_RATE)

    return _et.Communicate(text, voice, rate=GRANDPA_RATE)


async def synth(text: str, path: Path) -> None:
    parts = scene_parts(text)

    if len(parts) == 1:
        await _speak(parts[0][1], parts[0][0]).save(str(path))

        return

    # نولّد كل مقطع على حدة ثم نلصقها: كلها MP3 بمعدل واحد من نفس الخدمة
    audio = bytearray()
    for index, (voice, segment) in enumerate(parts):
        temp = path.with_name(f"{path.stem}.part{index}.mp3")
        last_error = None

        for attempt in range(4):
            try:
                await _speak(segment, voice).save(str(temp))

                if temp.exists() and temp.stat().st_size > 0:
                    break

                raise RuntimeError("مقطع صوتي فارغ")
            except Exception as exc:  # noqa: BLE001
                last_error = exc
                temp.unlink(missing_ok=True)
                await asyncio.sleep(1.5 + attempt)
        else:
            temp.unlink(missing_ok=True)
            raise RuntimeError(f"المقطع {index + 1}: {last_error}")

        audio.extend(temp.read_bytes())
        temp.unlink(missing_ok=True)

    path.write_bytes(bytes(audio))


async def main() -> int:
    parser = argparse.ArgumentParser(description="توليد سرد حكايات السور (نبرتان)")
    parser.add_argument("--force", action="store_true", help="إعادة توليد الملفات الموجودة")
    parser.add_argument("--surah", type=int, default=None, help="رقم سورة محدّدة فقط")
    args = parser.parse_args()

    stories = json.loads(DATA_FILE.read_text(encoding="utf-8"))
    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

    total = made = skipped = failed = 0
    for number, data in stories.items():
        if args.surah and int(number) != args.surah:
            continue

        scenes = split_scenes(data.get("story", ""))
        for index, text in enumerate(scenes, start=1):
            total += 1
            target = OUTPUT_DIR / f"{number}-{index}.mp3"

            if target.exists() and not args.force:
                skipped += 1
                continue

            for attempt in range(3):
                try:
                    await synth(text, target)
                    made += 1
                    print(f"[ok] سورة {number} مشهد {index} → {target.name} ({target.stat().st_size // 1024} ك.ب)")
                    break
                except Exception as exc:
                    if attempt == 2:
                        failed += 1
                        print(f"[x] سورة {number} مشهد {index}: {exc}", file=sys.stderr)
                    else:
                        await asyncio.sleep(1.5)

    print(f"\nالإجمالي: {total} · جديد: {made} · موجود مسبقاً: {skipped} · فشل: {failed}")
    return 0 if failed == 0 else 1


if __name__ == "__main__":
    raise SystemExit(asyncio.run(main()))
