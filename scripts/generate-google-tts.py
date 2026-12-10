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
# سجل الملفات المولّدة آلياً، حتى لا تُحسب "تسجيلاً بشرياً" في ورقة التسجيل
MANIFEST = ROOT / "storage" / "app" / "generated-narration.json"

# سجل المشاهد التي أُنتجت بصوت الجدّ الحكواتي (Gemini)، حتى نعرف المكتمل من غيره
VOICE_MANIFEST = ROOT / "storage" / "app" / "gemini-voice.json"

API_ROOT = "https://generativelanguage.googleapis.com/v1beta/models"
DEFAULT_MODEL = "gemini-3.8-flash-tts"
# صوت جدّ: ثقيل هادئ، مناسب لحكايات الأطفال (Algieba = Smooth/heavy, مسن)
DEFAULT_VOICE = "Algieba"
# نبرة جدّ: دافئ، عاطفي، غير جامد (تُرسل عبر speechMetadata.style حتى لا تُقرأ)
DEFAULT_STYLE = "an elderly grandfather telling a bedtime story to children, warm and tender, with gentle emotion, slow and soothing, deep calm voice"

# أصوات Gemini TTS الجاهزة (تستخدم في speechConfig.prebuiltVoiceConfig.voiceName)
PREBUILT_VOICES = [
    "Zephyr", "Puck", "Charon", "Kore", "Fenrir", "Leda", "Orus", "Aoede",
    "Callirrhoe", "Autonoe", "Enceladus", "Iapetus", "Umbriel", "Algieba",
    "Despina", "Erinome", "Algenib", "Rasalgethi", "Laomedeia", "Achernar",
    "Alnilam", "Schedar", "Gacrux", "Pulcherrima", "Achird", "Zubenelgenubi",
    "Vindemiatrix", "Sadachbia", "Sadaltager", "Sulafat",
]


def gemini_keys() -> set[str]:
    """المشاهد التي لها صوت الجدّ الحكواتي بالفعل."""
    try:
        return set(json.loads(VOICE_MANIFEST.read_text(encoding="utf-8")))
    except Exception:  # noqa: BLE001
        return set()


def mark_voice(key: str) -> None:
    keys = gemini_keys()
    keys.add(key)
    VOICE_MANIFEST.write_text(json.dumps(sorted(keys), ensure_ascii=False), encoding="utf-8")


def mark_generated(key: str) -> None:
    try:
        known = set(json.loads(MANIFEST.read_text(encoding="utf-8")))
    except Exception:  # noqa: BLE001
        known = set()

    known.add(key)
    MANIFEST.write_text(
        json.dumps(sorted(known)), encoding="utf-8"
    )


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
    # النص يبقى verbatim؛ النبرة تُرسل عبر speechMetadata.style (لا تُقرأ بصوت عالٍ)
    part = {"text": text}
    if style.strip():
        part["speechMetadata"] = {"style": style}

    payload = {
        "contents": [{"role": "user", "parts": [part]}],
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


def synthesize_with_retry(
    key: str,
    model: str,
    voice: str,
    style: str,
    text: str,
    attempts: int = 6,
    label: str = "",
) -> bytes:
    """توليد مع إعادة محاولة؛ 429 = ازدحام مؤقت فننتظر أطول في كل مرة."""
    last_error: Exception | None = None

    for attempt in range(1, attempts + 1):
        try:
            return synthesize(key, model, voice, style, text)
        except urllib.error.HTTPError as exc:
            body = exc.read().decode("utf-8", errors="replace")[:200]
            last_error = RuntimeError(f"HTTP {exc.code} {body}")

            if exc.code == 429 and attempt < attempts:
                wait = min(15 * attempt, 90)
                print(f"[...] {label} ازدحام مؤقت (429) — انتظار {wait}ث", flush=True)
                time.sleep(wait)
                continue

            if attempt == attempts:
                raise last_error

            time.sleep(6 * attempt)
        except Exception as exc:  # noqa: BLE001
            last_error = exc

            if attempt == attempts:
                raise

            time.sleep(6 * attempt)

    raise last_error or RuntimeError("فشل غير معروف")


def main() -> int:
    parser = argparse.ArgumentParser(description="توليد سرد الحكايات بصوت Gemini TTS")
    parser.add_argument("--voice", default=DEFAULT_VOICE, help="اسم الصوت الجاهز، مثل Puck أو Kore")
    parser.add_argument("--model", default=DEFAULT_MODEL)
    parser.add_argument("--style", default=DEFAULT_STYLE, help="تعليمات نبرة تُضاف قبل النص (اتركها فارغة: تُقرأ بصوت عالٍ)")
    parser.add_argument("--surah", type=int, default=None, help="رقم سورة محدّدة فقط")
    parser.add_argument(
        "--no-performance",
        action="store_true",
        help="تجاهل الإخراج الصوتي لكل مشهد (performance في surah-stories.json)",
    )
    parser.add_argument("--force", action="store_true", help="إعادة توليد الملفات المولّدة آلياً")
    parser.add_argument("--limit", type=int, default=0, help="أقصى عدد مشاهد في هذه الدفعة (0 = بلا حد)")
    parser.add_argument(
        "--force-mp3",
        action="store_true",
        help="إعادة توليد مشاهد لها mp3 جاهز (افتراضياً تُتخطّى لأنها مكتملة)",
    )
    parser.add_argument("--delay", type=float, default=2.0, help="مهلة بين الطلبات بالثواني")
    parser.add_argument("--force-human", action="store_true", help="إعادة توليد تسجيلات ولي الأمر too (خطر)")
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
        # إخراج صوتي لكل مشهد: تعليمات نبرة إضافية من performance (اختلافية)
        performance = {} if args.no_performance else (data.get("performance") or {})
        for index, text in enumerate(split_scenes(data["story"]), start=1):
            extra = (performance.get(str(index)) or "").strip()
            scene_style = f"{args.style}, {extra}" if (args.style and extra) else (extra or args.style)
            jobs.append((int(number), index, text, scene_style))

    if args.dry_run:
        for number, index, text, scene_style in jobs:
            print(f"{number}-{index}: {text[:60]}…")
            if scene_style != args.style:
                print(f"    نبرة: {scene_style}")
        print(f"\n{len(jobs)} مشهداً")

        return 0

    key = read_key()
    try:
        generated = set(json.loads(MANIFEST.read_text(encoding="utf-8")))
    except Exception:  # noqa: BLE001
        generated = set()

    voice_keys = gemini_keys()

    made = skipped = failed = 0

    for number, index, text, scene_style in jobs:
        scene_key = f"{number}-{index}"
        target = OUTPUT_DIR / f"{number}-{index}.wav"

        # حماية تسجيلات ولي الأمر: لا تُكتب فوقها ما لم يُطلب صراحة
        is_human = target.exists() and scene_key not in generated
        if is_human and not args.force_human:
            print(f"[skip-human] {target.name} (تسجيل بشري — غير ملموس)", flush=True)
            skipped += 1
            continue

        # مكتمل = له mp3 جاهز وهو من صوت الجدّ (mp3 القديم من صوت آخر يُعاد توليده)
        finished = OUTPUT_DIR / f"{number}-{index}.mp3"
        if (scene_key in voice_keys and finished.exists()
                and finished.stat().st_size > 8000 and not args.force_mp3):
            skipped += 1
            continue

        if target.exists() and target.stat().st_size > 8000 and not args.force and not args.force_human:
            skipped += 1
            continue

        try:
            audio = synthesize_with_retry(
                key, args.model, args.voice, scene_style, text, label=target.name
            )
            target.write_bytes(audio)
            mark_generated(f"{number}-{index}")
            mark_voice(f"{number}-{index}")
            made += 1
            print(f"[ok] {target.name} ({target.stat().st_size // 1024} KB)", flush=True)
        except Exception as exc:  # noqa: BLE001
            failed += 1
            print(f"[x] {target.name}: {exc}", flush=True)

            # الحصة اليومية انتهت: التوقف خير من إهدار الوقت في إعادة المحاولة
            if "429" in str(exc):
                print("[stop] الحصة المجانية انتهت — نكمل في الدفعة القادمة", flush=True)

                break

        # مهلة صغيرة بين الطلبات لتقليل الازدحام
        time.sleep(args.delay)

        if args.limit and made >= args.limit:
            print(f"[stop] وصلنا حد الدفعة ({args.limit})", flush=True)

            break

    print(f"\nالإجمالي: {len(jobs)} · جديد: {made} · موجود: {skipped} · فشل: {failed}")

    return 0 if failed == 0 else 1


if __name__ == "__main__":
    raise SystemExit(main())
