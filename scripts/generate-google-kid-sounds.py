#!/usr/bin/env python3
"""توليد أَصوات الترحيب والتحفيز لأطفال رُسوخ بصوت Gemini TTS (Google AI Studio).

كل عبارة لها نسختان: مؤنثة (صوت Aoede) ومذكّرة (صوت Puck)، والواجهة تختار
حسب جنس الطفل في ملفه الشخصي.

الاستخدام:
    python scripts/generate-google-kid-sounds.py --gender girl
    python scripts/generate-google-kid-sounds.py --gender boy
    python scripts/generate-google-kid-sounds.py --gender both --force
    python scripts/generate-google-kid-sounds.py --only welcome --gender boy

المفتاح يُقرأ من storage/app/google-tts-key.txt أو GEMINI_API_KEY.
الناتج: public/audio/kids/{الاسم}-girl.wav و{الاسم}-boy.wav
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

GIRL_VOICE = "Aoede"
BOY_VOICE = "Puck"

STYLE_GIRL = "اقرأي العبارة بصوت معلّمة دافئة ومشجّعة لطفلة صغيرة، بنبرة لطيفة ومتحمسة وبطيئة قليلاً."
STYLE_BOY = "اقرأ العبارة بصوت معلّم دافئ ومشجّع لطفل صغير، بنبرة لطيفة ومتحمسة وبطيئة قليلاً."

PHRASES_GIRL = {
    "welcome": "أهلاً وسهلاً يا بطلة! أنا سعيدة أنك هنا، هيا نبدأ رحلتنا في حفظ القرآن.",
    "success-1": "أحسنتِ! ما شاء الله عليكِ.",
    "success-2": "رائعة جداً! أنتِ تتقدمين بسرعة.",
    "success-3": "ممتازة! أنجزتِ المهمة، وأنا فخورة بكِ.",
    "encourage-1": "أكملي، أنتِ تستطيعين!",
    "encourage-2": "استمري يا بطلة، خطوة بخطوة.",
    "plan-complete": "ما شاء الله! أكملتِ خطتك كاملة، وشجرتك كبرت! أنتِ بطلة حقيقية.",
}

PHRASES_BOY = {
    "welcome": "أهلاً وسهلاً يا بطل! أنا سعيد أنك هنا، هيا نبدأ رحلتنا في حفظ القرآن.",
    "success-1": "أحسنتَ! ما شاء الله عليك.",
    "success-2": "رائع جداً! أنت تتقدم بسرعة.",
    "success-3": "ممتاز! أنجزتَ المهمة، وأنا فخور بك.",
    "encourage-1": "أكمل، أنت تستطيع!",
    "encourage-2": "استمر يا بطل، خطوة بخطوة.",
    "plan-complete": "ما شاء الله! أكملتَ خطتك كاملة، وشجرتك كبرت! أنت بطل حقيقي.",
}

GENDERS = {
    "girl": (PHRASES_GIRL, GIRL_VOICE, STYLE_GIRL),
    "boy": (PHRASES_BOY, BOY_VOICE, STYLE_BOY),
}


def option(name: str, default: str) -> str:
    if name in sys.argv:
        index = sys.argv.index(name)
        if index + 1 < len(sys.argv):
            return sys.argv[index + 1]

    return default


def main() -> int:
    gender = option("--gender", "girl")
    model = option("--model", tts.DEFAULT_MODEL)
    force = "--force" in sys.argv
    only = sys.argv[sys.argv.index("--only") + 1] if "--only" in sys.argv else None

    wanted = ["girl", "boy"] if gender == "both" else [gender]

    if any(item not in GENDERS for item in wanted):
        print("الجنس يجب أن يكون girl أو boy أو both")
        return 2

    key = tts.read_key()
    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

    made = skipped = failed = 0

    for item in wanted:
        phrases, default_voice, style = GENDERS[item]
        voice = option("--voice", default_voice)

        for name, text in phrases.items():
            if only and name != only:
                continue

            target = OUTPUT_DIR / f"{name}-{item}.wav"

            if target.exists() and target.stat().st_size > 8000 and not force:
                skipped += 1
                print(f"[skip] {target.name}")
                continue

            try:
                audio = tts.synthesize_with_retry(key, model, voice, style, text, label=target.name)
            except Exception as error:  # noqa: BLE001
                failed += 1
                print(f"[x] {target.name}: {error}")
                continue

            target.write_bytes(audio)
            made += 1
            print(f"[ok] {target.name} ({len(audio) // 1024} KB) · {voice}", flush=True)

    print(f"\nالإجمالي: جديد {made} · موجود {skipped} · فشل {failed} · النموذج: {model}")

    return 0 if failed == 0 else 1


if __name__ == "__main__":
    raise SystemExit(main())
