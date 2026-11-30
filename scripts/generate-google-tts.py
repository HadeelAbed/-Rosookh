#!/usr/bin/env python3
"""توليد سرد حكايات السور بصوت Gemini TTS (Google AI Studio).

الاستخدام:
    python scripts/generate-google-tts.py --voice Puck
    python scripts/generate-google-tts.py --voice Puck --surah 1
    python scripts/generate-google-tts.py --list-voices

المفتاح يُقرأ من (بالترتيب):
    1) storage/app/google-tts-key.txt
    2) متغير البيئة GEMINI_API_KEY

الأسماء الناتجة: public/audio/stories/{رقم السورة}-{رقم المشهد}.wav
"""

import argparse
import base64
import json
import os
import re
import sys
import time
import urllib.error
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
DATA_FILE = ROOT / "database" / "data" / "surah-stories.json"
OUTPUT_DIR = ROOT / "public" / "audio" / "stories"
KEY_FILE = ROOT / "storage" / "app" / "google-tts-key.txt"

API_ROOT = "https://generativelanguage.googleapis.com/v1beta/models"
DEFAULT_MODEL = "gemini-3.8-flash-tts"
DEFAULT_VOICE = "Puck"
DEFAULT_STYLE = "اقرأ النص التالي بصوت راوٍ دافئ وهادئ للأطفال، بنبرة مشوّقة وبطيئة قليلاً، دون مبالغة."

# أصوات Gemini TTS الجاهزة (تستخدم في speechConfig.prebuiltVoiceConfig.voiceName)
PREBUILT_VOICES = [
    "Zephyr", "Puck", "Charon", "Kore", "Fenrir", "Leda", "Orus", "Aoede",
    "Callirrhoe", "Autonoe", "Enceladus", "Iapetus", "Umbriel", "Algieba",
    "Despina", "Erinome", "Algenib", "Rasalgethi", "Laomedeia", "Achernar",
    "Alnilam", "Schedar", "Gacrux", "Pulcherrima", "Achird", "Zubenelgenubi",
    "Vindemiatrix", "Sadachbia", "Sadaltager", "Sulafat",
]


def split_scenes(story: str) -> list[str]:
    lines = [re.sub(r"\s+", " ", line).strip() for line in re.split(r"\r?\n", story or "")]
    return [line for line in lines if line]


def read_key() -> str:
    if KEY_FILE.exists():
        key = KEY_FILE.read_text(encoding="utf-8").strip()
        if key:
            return key
    key = os.environ.get("GEMINI_API_KEY", "").strip()
    if not key:
        raise SystemExit(
            "لا يوجد مفتاح.\n"
            f"  1) افتحي https://aistudio.google.com/apikey وأنشئي مفتاحاً جديداً.\n"
            f"  2) احفظي المفتاح في الملف: {KEY_FILE.relative_to(ROOT)}\n"
            "     (سطر واحد فقط، بلا علامات اقتباس ولا مسافات).\n"
            "  أو: export GEMINI_API_KEY ثم أعيدي المحاولة."
        )
    return key


def synthesize(key: str, model: str, voice: str, style: str, text: str) -> bytes:
    payload = {
        "contents": [{"role": "user", "parts": [{"text": f"{style}\n\n{text}"}]}],
        "generationConfig": {
            "responseModalities": ["AUDIO"],
            "speechConfig": {
                "voiceConfig": {"prebuiltVoiceConfig": {"voiceName": voice}},
            },
        },
    }

    request = urllib.request.Request(
        f"{API_ROOT}/{model}:generateContent",
        data=json.dumps(payload, ensure_ascii=False).encode("utf-8"),
        headers={"Content-Type": "application/json", "x-goog-api-key": key},
        method="POST",
    )

    with urllib.request.urlopen(request, timeout=120) as response:
        data = json.loads(response.read().decode("utf-8"))

    for candidate in data.get("candidates", []):
        for part in candidate.get("content", {}).get("parts", []):
            inline = part.get("inlineData") or part.get("inline_data")
            if inline and inline.get("data"):
                raw = base64.b64decode(inline["data"])
                mime = inline.get("mimeType", "")
                if "wav" in mime or raw[:4] == b"RIFF":
                    return raw
                # PCM خام: نضيف رأس WAV (24kHz, mono, 16-bit)
                import io
                import wave

                buffer = io.BytesIO()
                with wave.open(buffer, "wb") as wf:
                    wf.setnchannels(1)
                    wf.setsampwidth(2)
                    wf.setframerate(24000)
                    wf.writeframes(raw)
                return buffer.getvalue()

    reason = json.dumps(data)[:300]
    raise RuntimeError(f"لم يصل صوت من النموذج: {reason}")


def main() -> int:
    parser = argparse.ArgumentParser(description="توليد سرد الحكايات بصوت Gemini TTS")
    parser.add_argument("--voice", default=DEFAULT_VOICE, help="اسم الصوت الجاهز، مثل Puck أو Kore")
    parser.add_argument("--model", default=DEFAULT_MODEL)
    parser.add_argument("--style", default=DEFAULT_STYLE, help="تعليمات النبرة المضافة قبل كل مشهد")
    parser.add_argument("--surah", type=int, default=None, help="رقم سورة محدّدة فقط")
    parser.add_argument("--force", action="store_true", help="إعادة توليد الموجود")
    parser.add_argument("--list-voices", action="store_true")
    parser.add_argument("--dry-run", action="store_true", help="عرض المشاهد دون توليد")
    parser.add_argument(
        "--probe",
        action="store_true",
        help="تجربة سريعة: توليد جملة واحدة إلى storage/app/tts-probe.wav والتحقق من المفتاح والصوت",
    )
    args = parser.parse_args()

    if args.list_voices:
        print("\n".join(PREBUILT_VOICES))

        return 0

    if args.probe:
        key = read_key()
        sample = "كان يا ما كان، في قديم الزمان، حكاية صغيرة تحبّها القلوب."
        try:
            audio = synthesize(key, args.model, args.voice, args.style, sample)
        except urllib.error.HTTPError as exc:
            body = exc.read().decode("utf-8", errors="replace")[:300]
            print(f"[x] HTTP {exc.code}: {body}")
            print("    401/403 = المفتاح غير صحيح أو الـAPI غير مفعّل. 404 = اسم النموذج أو الصوت غير متاح.")

            return 1
        out = ROOT / "storage" / "app" / "tts-probe.wav"
        out.write_bytes(audio)
        print(f"[ok] {out.relative_to(ROOT)} ({len(audio) // 1024} KB) · الصوت: {args.voice} · النموذج: {args.model}")

        return 0

    stories = json.loads(DATA_FILE.read_text(encoding="utf-8"))
    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

    jobs = []
    for number, data in stories.items():
        if args.surah and int(number) != args.surah:
            continue
        for index, text in enumerate(split_scenes(data["story"]), start=1):
            jobs.append((int(number), index, text))

    if args.dry_run:
        for number, index, text in jobs:
            print(f"{number}-{index}: {text[:60]}…")
        print(f"\n{len(jobs)} مشهداً")

        return 0

    key = read_key()
    made = skipped = failed = 0

    for number, index, text in jobs:
        target = OUTPUT_DIR / f"{number}-{index}.wav"
        if target.exists() and target.stat().st_size > 8000 and not args.force:
            skipped += 1
            continue

        for attempt in range(1, 4):
            try:
                audio = synthesize(key, args.model, args.voice, args.style, text)
                target.write_bytes(audio)
                made += 1
                print(f"[ok] {target.name} ({target.stat().st_size // 1024} KB)")
                break
            except urllib.error.HTTPError as exc:
                body = exc.read().decode("utf-8", errors="replace")[:200]
                if attempt == 3:
                    failed += 1
                    print(f"[x] {target.name}: HTTP {exc.code} {body}")
                else:
                    time.sleep(3 * attempt)
            except Exception as exc:  # noqa: BLE001
                if attempt == 3:
                    failed += 1
                    print(f"[x] {target.name}: {exc}")
                else:
                    time.sleep(3 * attempt)
        time.sleep(0.6)

    print(f"\nالإجمالي: {len(jobs)} · جديد: {made} · موجود: {skipped} · فشل: {failed}")

    return 0 if failed == 0 else 1


if __name__ == "__main__":
    raise SystemExit(main())
