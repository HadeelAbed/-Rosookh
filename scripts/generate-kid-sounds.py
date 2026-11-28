#!/usr/bin/env python3
"""توليد الأصوات التحفيزية لأطفال رُسوخ (ملفات mp3 في public/audio/kids).

الاستخدام:
    python scripts/generate-kid-sounds.py

عدّل PHRASES لإضافة عبارة جديدة أو تغيير نصها، ثم شغّل السكربت من جديد.
يحتاج اتصالاً بالإنترنت وقت التوليد فقط؛ الملفات الناتجة تُحفظ داخل المشروع
ولا يحتاج تشغيلها أي اتصال.
"""

import sys
import time
import urllib.parse
import urllib.request
from pathlib import Path

OUTPUT_DIR = Path(__file__).resolve().parent.parent / "public" / "audio" / "kids"

# مفتاح الملف (يُستخدم في الواجهة) → النص المنطوق
PHRASES = {
    "welcome": "أهلاً وسهلاً يا بطل! أنا سعيد أنك هنا، هيا نبدأ رحلتنا في حفظ القرآن.",
    "success-1": "أحسنت! ما شاء الله عليك.",
    "success-2": "رائع جداً! أنت تتقدم بسرعة.",
    "success-3": "ممتاز! أنجزت المهمة، وأنا فخور بك.",
    "encourage-1": "أكمل، أنت تستطيع!",
    "encourage-2": "استمر يا بطل، خطوة بخطوة.",
    "plan-complete": "ما شاء الله! أكملت خطتك كاملة، وشجرتك كبرت! أنت بطل حقيقي.",
}

ENDPOINT = "https://translate.google.com/translate_tts"


def synthesize(text: str) -> bytes:
    query = urllib.parse.urlencode({
        "ie": "UTF-8",
        "client": "tw-ob",
        "tl": "ar",
        "ttsspeed": "0.85",
        "q": text,
    })
    request = urllib.request.Request(
        f"{ENDPOINT}?{query}",
        headers={
            "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36",
            "Referer": "https://translate.google.com/",
        },
    )

    with urllib.request.urlopen(request, timeout=30) as response:
        return response.read()


def synthesize_with_retry(text: str, attempts: int = 3) -> bytes:
    for attempt in range(1, attempts + 1):
        try:
            return synthesize(text)
        except Exception as error:  # الشبكة قد تنقطع أو تحدّ الطلبات
            if attempt == attempts:
                raise
            print(f"  محاولة {attempt} فشلت ({error}), إعادة المحاولة…")
            time.sleep(3)

    raise RuntimeError("unreachable")


def main() -> None:
    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)
    force = "--force" in sys.argv

    for name, text in PHRASES.items():
        target = OUTPUT_DIR / f"{name}.mp3"

        if target.exists() and target.stat().st_size > 1000 and not force:
            print(f"{target.name}: موجود مسبقاً — تم تجاوزه")
            continue

        audio = synthesize_with_retry(text)

        if len(audio) < 1000:
            raise RuntimeError(f"ملف قصير جداً لـ {name}: {len(audio)} bytes")

        target.write_bytes(audio)
        print(f"{target.name}: {len(audio)} bytes")
        time.sleep(2)


if __name__ == "__main__":
    main()
