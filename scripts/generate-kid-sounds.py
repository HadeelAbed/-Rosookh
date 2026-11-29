#!/usr/bin/env python3
"""توليد الأصوات التحفيزية لأطفال رُسوخ (ملفات mp3 في public/audio/kids).

الاستخدام:
    pip install edge-tts        # مرة واحدة فقط
    python scripts/generate-kid-sounds.py

يعتمد على أصوات Edge العصبية (Neural) العربية الفصحى بسرعتها الطبيعية؛
استخدم --rate لو أردت أسرع (+) أو أهدأ (-) من ذلك.

خيارات:
    --force            إعادة توليد الملفات الموجودة
    --rate +15%        تعديل السرعة (الافتراضي +0% = سرعة طبيعية)
    --voice ar-SA-ZariyahNeural
    --list-voices      عرض كل الأصوات العربية المتاحة

عدّل PHRASES لإضافة عبارة جديدة أو تغيير نصها، ثم شغّل السكربت من جديد.
يحتاج اتصالاً بالإنترنت وقت التوليد فقط؛ الملفات الناتجة تُحفظ داخل المشروع
ولا يحتاج تشغيلها أي اتصال.
"""

import asyncio
import os
import sys
import time
from pathlib import Path

import edge_tts

OUTPUT_DIR = Path(__file__).resolve().parent.parent / "public" / "audio" / "kids"

# الصوت الافتراضي: صوت نسائي سعودي واضح يقرأ الفصحى، مناسب لتشجيع الأطفال
DEFAULT_VOICE = "ar-SA-ZariyahNeural"
DEFAULT_RATE = "+0%"

# مفتاح الملف (يُستخدم في الواجهة) → النص المنطوق
PHRASES = {
    "welcome": "أهلاً وسهلاً يا بطلة! أنا سعيدة أنك هنا، هيا نبدأ رحلتنا في حفظ القرآن.",
    "success-1": "أحسنتِ! ما شاء الله عليكِ.",
    "success-2": "رائعة جداً! أنتِ تتقدمين بسرعة.",
    "success-3": "ممتازة! أنجزتِ المهمة، وأنا فخورة بكِ.",
    "encourage-1": "أكملي، أنتِ تستطيعين!",
    "encourage-2": "استمري يا بطلة، خطوة بخطوة.",
    "plan-complete": "ما شاء الله! أكملتِ خطتك كاملة، وشجرتك كبرت! أنتِ بطلة حقيقية.",
}


def option(name: str, default: str) -> str:
    """قراءة قيمة خيار مثل --rate +20% ."""
    if name in sys.argv:
        index = sys.argv.index(name)
        if index + 1 < len(sys.argv):
            return sys.argv[index + 1]
    return default


def mp3_duration(data: bytes) -> float:
    """حساب مدة ملف mp3 من ترويسات الإطارات (بدون مكتبات خارجية)."""

    bitrates_v1 = [0, 32, 40, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320]
    bitrates_v2 = [0, 8, 16, 24, 32, 40, 48, 56, 64, 80, 96, 112, 128, 144, 160]
    sample_rates = {
        3: [44100, 48000, 32000],  # MPEG 1
        2: [22050, 24000, 16000],  # MPEG 2
        0: [11025, 12000, 8000],   # MPEG 2.5
    }

    index = 0
    seconds = 0.0
    length = len(data)

    while index + 4 <= length:
        if data[index] != 0xFF or (data[index + 1] & 0xE0) != 0xE0:
            index += 1
            continue

        header = int.from_bytes(data[index:index + 4], "big")
        version = (header >> 19) & 0x3
        layer = (header >> 17) & 0x3
        bitrate_index = (header >> 12) & 0xF
        rate_index = (header >> 10) & 0x3
        padding = (header >> 9) & 0x1

        if version == 1 or layer != 1 or bitrate_index in (0, 15) or rate_index == 3:
            index += 1
            continue

        table = bitrates_v1 if version == 3 else bitrates_v2
        bitrate = table[bitrate_index] * 1000
        sample_rate = sample_rates[version][rate_index]
        samples = 1152 if version == 3 else 576
        frame_length = (samples // 8) * bitrate // sample_rate + padding

        if frame_length <= 4:
            index += 1
            continue

        seconds += samples / sample_rate
        index += frame_length

    return seconds


async def synthesize(text: str, voice: str, rate: str) -> tuple[bytes, float]:
    """يولّد المقطع ويعيد (البايتات، المدة بالثواني)."""
    communicate = edge_tts.Communicate(text, voice, rate=rate)

    audio = bytearray()

    async for chunk in communicate.stream():
        if chunk["type"] == "audio":
            audio.extend(chunk["data"])

    data = bytes(audio)

    return data, mp3_duration(data)


async def synthesize_with_retry(text: str, voice: str, rate: str, attempts: int = 3) -> tuple[bytes, float]:
    last_error: Exception | None = None

    for attempt in range(1, attempts + 1):
        try:
            return await synthesize(text, voice, rate)
        except Exception as error:  # الشبكة قد تنقطع أو تحدّ الطلبات
            last_error = error
            if attempt == attempts:
                break
            print(f"  محاولة {attempt} فشلت ({type(error).__name__}), إعادة المحاولة…")
            time.sleep(3)

    raise RuntimeError(f"فشل التوليد: {last_error}")


async def list_voices() -> None:
    voices = await edge_tts.list_voices()
    for voice in sorted((v for v in voices if v["Locale"].startswith("ar-")), key=lambda v: v["ShortName"]):
        print(f'{voice["ShortName"]:28} {voice["Gender"]:7} {voice["Locale"]}')


async def main() -> None:
    if "--list-voices" in sys.argv:
        await list_voices()
        return

    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

    force = "--force" in sys.argv
    voice = option("--voice", DEFAULT_VOICE)
    rate = option("--rate", DEFAULT_RATE)

    print(f"الصوت: {voice}   السرعة: {rate}")

    for name, text in PHRASES.items():
        target = OUTPUT_DIR / f"{name}.mp3"

        if target.exists() and target.stat().st_size > 1000 and not force:
            print(f"{target.name}: موجود مسبقاً — تم تجاوزه")
            continue

        audio, duration = await synthesize_with_retry(text, voice, rate)

        if len(audio) < 1000:
            raise RuntimeError(f"ملف قصير جداً لـ {name}: {len(audio)} bytes")

        target.write_bytes(audio)
        print(f"{target.name}: {len(audio)} bytes — {duration:.1f} ثانية")
        time.sleep(1)


if __name__ == "__main__":
    # منع تكرار توليد الملفات دون تغيير
    if os.environ.get("CI"):
        print("تم التشغيل في CI — لن يتم توليد أي ملف.", file=sys.stderr)
        sys.exit(0)

    asyncio.run(main())
