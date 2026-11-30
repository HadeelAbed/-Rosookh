#!/usr/bin/env python3
"""يقصّ جملة تعليمات النبرة التي قرأها Gemini TTS في بداية ملفات الصوت.

الخلفية: الإصدار السابق كان يرسل تعليمات النبرة داخل النص، فقرأها النموذج
بصوت عالٍ قبل الحكاية. السكربت ينسخ البداية صوتياً، يتعرّف على مقاطع
التعليمات، ويقطع كل ما قبل بداية الحكاية (بلا إعادة ترميز).

الاستخدام:
    python scripts/trim-tts-instruction.py --check
    python scripts/trim-tts-instruction.py --apply
    python scripts/trim-tts-instruction.py --check --dir storage/app/audio-old
"""

import argparse
import wave
from pathlib import Path

import numpy as np
from faster_whisper import WhisperModel

ROOT = Path(__file__).resolve().parent.parent

# كلمات تظهر في جملة التعليمات (مع أخطاء النسخ الشائعة)
MARKERS = (
    "اقرا", "اقرى", "اقرأ", "اقراي", "اقرئي", "بصوت", "بساطرا", "بساطراء",
    "بنبر", "نبرة", "نبرت", "مبالغ", "دافئ", "دافئا", "هادئ", "هدع", "مشوق",
    "مشاوق", "للاطفال", "للأطفال", "مشجّع", "مشجع", "العبارة",
)


def is_instruction(text: str) -> bool:
    return any(marker in text for marker in MARKERS)


def read_wave(path: Path) -> tuple[np.ndarray, int, int, int]:
    """(عيّنات 16kHz أحادية, المعدل الأصلي, القنوات, عرض العيّنة)"""
    with wave.open(str(path)) as handle:
        rate = handle.getframerate()
        channels = handle.getnchannels()
        width = handle.getsampwidth()
        raw = handle.readframes(handle.getnframes())

    samples = np.frombuffer(raw, dtype=np.int16).astype(np.float32) / 32768.0

    if channels > 1:
        samples = samples.reshape(-1, channels).mean(axis=1)

    if rate != 16000:
        count = int(len(samples) * 16000 / rate)
        samples = np.interp(
            np.linspace(0, len(samples) - 1, count), np.arange(len(samples)), samples
        ).astype(np.float32)

    return samples, rate, channels, width


def cut_at_seconds(path: Path, seconds: float) -> None:
    """يقصّ الملف عند زمن معيّن على مستوى الإطارات الأصلية."""
    with wave.open(str(path)) as source:
        params = source.getparams()
        rate = params.framerate
        frame_bytes = params.sampwidth * params.nchannels
        frames = source.readframes(source.getnframes())

    offset = int(seconds * rate) * frame_bytes

    with wave.open(str(path), "wb") as target:
        target.setnchannels(params.nchannels)
        target.setsampwidth(params.sampwidth)
        target.setframerate(rate)
        target.writeframes(frames[offset:])


def process(path: Path, model: WhisperModel, apply: bool) -> str:
    samples, rate, _, _ = read_wave(path)
    duration = len(samples) / 16000
    segments = list(model.transcribe(samples, language="ar")[0])

    if not segments:
        return f"{path.name}: لا كلام — تخطٍ"

    cut_until = 0.0

    for segment in segments:
        if not is_instruction(segment.text):
            break

        cut_until = segment.end

    if cut_until == 0:
        return f"{path.name}: سليم ({duration:.1f}ث، بلا تعليمات)"

    start = max(0.0, cut_until - 0.05)
    remaining = duration - start

    if remaining < 3:
        return f"{path.name}: الباقي قصير جداً ({remaining:.1f}ث) — تخطٍ"

    if not apply:
        return f"{path.name}: {duration:.1f}ث -> يقص عند {start:.1f}ث -> {remaining:.1f}ث"

    cut_at_seconds(path, start)

    return f"{path.name}: {duration:.1f}ث -> {remaining:.1f}ث"


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--apply", action="store_true", help="كتابة التغييرات")
    parser.add_argument("--check", action="store_true", help="تقرير فقط (الافتراضي)")
    parser.add_argument("--dir", default=None, help="مجلد بديل")
    args = parser.parse_args()

    if args.dir:
        targets = sorted(Path(args.dir).glob("*.wav"))
    else:
        targets = sorted((ROOT / "public/audio/stories").glob("*.wav")) + sorted(
            (ROOT / "public/audio/kids").glob("*.wav")
        )

    model = WhisperModel("base", device="cpu", compute_type="int8")

    for path in targets:
        print(process(path, model, args.apply), flush=True)

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
