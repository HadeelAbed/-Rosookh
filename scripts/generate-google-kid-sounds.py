#!/usr/bin/env python3
"""توليد أَصوات الترحيب والتحفيز لأطفال رُسوخ بصوت Gemini TTS (Google AI Studio).

يستبدل نسخة Edge القديمة (scripts/generate-kid-sounds.py) بالنبرة المعتمدة:
صوت Aoede الأنثوي الدافئ هو صوت المعلّمة/المرافقة في واجهة الطفل.

الاستخدام:
    python scripts/generate-google-kid-sounds.py
    python scripts/generate-google-kid-sounds.py --voice Puck
    python scripts/generate-google-kid-sounds.py --only welcome
    python scripts/generate-google-kid-sounds.py --force

المفتاح يُقرأ من storage/app/google-tts-key.txt أو GEMINI_API_KEY.
الناتج: public/audio/kids/{الاسم}.wav — والمكوّن kid-sounds يفضّل wav على mp3.
"""

import importlib.util
import sys
from pathlib import Path

# اسم الملف يحتوي شرطات، فنحمّله من مساره بدل الاستيراد العادي
tts = importlib.util.module_from_spec(
    importlib.util.spec_from_file_location(
        "generate_google_tts", Path(__file__).resolve().parent / "generate-google-tts.py"
    )
)
tts.__spec__.loader.exec_module(tts)

OUTPUT_DIR = tts.ROOT / "public" / "audio" / "kids"

# صوت المعلّمة: أنثوي دافئ، مناسب لترحيب وتحفيز البنات
DEFAULT_VOICE = "Aoede"
STYLE = "اقرأي العبارة التالية بصوت معلّمة دافئة ومشجّعة لطفلة صغيرة، بنبرة حماسية ولطيفة وبطيئة قليلاً."

PHRASES = {
    "welcome": "أهلاً وسهلاً يا بطلة! أنا سعيدة أنك هنا، هيا نبدأ رحلتنا في حفظ القرآن.",
    "success-1": "أحسنتِ! ما شاء الله عليكِ.",
    "success-2": "رائعة جداً! أنتِ تتقدمين بسرعة.",
    "success-3": "ممتازة! أنجزتِ المهمة، وأنا فخورة بكِ.",
    "encourage-1": "أكملي، أنتِ تستطيعين!",
    "encourage-2": "استمري يا بطلة، خطوة بخطوة.",
    "plan-complete": "ما شاء الله! أكملتِ خطتك كاملة، وشجرتك كبرت! أنتِ بطلة حقيقية.",
}


def main() -> int:
    voice = DEFAULT_VOICE
    model = tts.DEFAULT_MODEL
    force = "--force" in sys.argv
    only = None

    for flag in ("--voice", "--only", "--model"):
        if flag in sys.argv:
            index = sys.argv.index(flag)
            if index + 1 < len(sys.argv):
                value = sys.argv[index + 1]
                if flag == "--voice":
                    voice = value
                elif flag == "--model":
                    model = value
                else:
                    only = value

    key = tts.read_key()
    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

    made = skipped = failed = 0

    for name, text in PHRASES.items():
        if only and name != only:
            continue

        target = OUTPUT_DIR / f"{name}.wav"

        if target.exists() and target.stat().st_size > 8000 and not force:
            skipped += 1
            print(f"[skip] {target.name}")
            continue

        try:
            audio = tts.synthesize_with_retry(
                key, model, voice, STYLE, text, label=target.name
            )
        except Exception as error:  # noqa: BLE001
            failed += 1
            print(f"[x] {name}: {error}")
            continue

        target.write_bytes(audio)
        made += 1
        print(f"[ok] {target.name} ({len(audio) // 1024} KB)")

    print(f"\nالإجمالي: جديد {made} · موجود {skipped} · فشل {failed} · الصوت: {voice} · النموذج: {model}")

    return 0 if failed == 0 else 1


if __name__ == "__main__":
    raise SystemExit(main())
