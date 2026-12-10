#!/usr/bin/env python3
"""توليد صور مشاهد حكايات السور عبر Gemini Image.

لكل مشهد صورة تطابق حدثه، بشخصيتين ثابتتين (سالم وجدّه) وأسلوب رسم موحّد.
الأسماء الناتجة: public/images/surah-stories/{رقم السورة}-{رقم المشهد}.jpg

الاستخدام:
    python scripts/generate-story-images.py --only 105-5 105-6
    python scripts/generate-story-images.py --surah 108
    python scripts/generate-story-images.py            # كل ما في الخريطة
"""

import argparse
import base64
import json
import os
import sys
import time
import urllib.error
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
OUTPUT_DIR = ROOT / "public" / "images" / "surah-stories"
KEY_FILE = ROOT / "storage" / "app" / "google-tts-key.txt"

API_ROOT = "https://generativelanguage.googleapis.com/v1beta/models"
DEFAULT_MODEL = "gemini-3.1-flash-image"

if hasattr(sys.stdout, "reconfigure"):
    sys.stdout.reconfigure(encoding="utf-8", errors="replace")

# أسلوب موحّد + الشخصيتان، يُضاف لكل وصف
STYLE = (
    "Flat vector children's-book illustration, soft rounded shapes, gentle gradients, "
    "clean simple background, no text, no lettering, 16:9."
)
SALEM = (
    "Salem, a 7-year-old Arab boy with short dark hair, big brown eyes, "
    "a cream thobe and a small teal vest"
)
GRANDPA = (
    "his elderly grandfather with a short white beard, a white ghutra headdress and a brown robe"
)

PROMPTS = {
    # سورة العصر
    "103-1": f"{SALEM} sits on a simple stone balcony at golden hour; {GRANDPA} gently beckons him to come and look at the sky. Warm orange sunset light, soft hills behind.",
    "103-2": f"{SALEM} stands beside {GRANDPA} on a stone balcony, both watching the sun sink behind distant hills as the last orange glow fades and the first stars appear. Long soft shadows, calm evening.",
    "103-3": "Close-up of an elderly grandfather's warm weathered hands holding a small wooden hourglass with glowing golden sand running through it, soft warm light spilling from the glass, blurred cozy balcony at dusk.",
    "103-4": f"{SALEM} sits cross-legged beside {GRANDPA}; the grandfather points gently at an open old book on a low wooden table, soft golden light rising from its blank pages. Warm lantern-lit evening room.",
    "103-5": "Four glowing oil lanterns lining a winding stone path through soft green grass at night under a starry sky, one lantern slightly taller and brighter, warm golden light pools on the stones.",
    "103-6": f"{SALEM} walks to school at sunrise beside a friend, holding a small book under his arm, smiling, palm trees and low houses along a sandy path, hopeful golden morning light.",

    # سورة الفيل
    "105-1": f"{SALEM} sits beside {GRANDPA} in the shade of a palm tree in a stone courtyard beside the Kaaba, other pilgrims walking in the background, the boy looking up curiously.",
    "105-2": f"{SALEM} and {GRANDPA} sit close together in courtyard shade; the grandfather leans in with a warm smile and one raised hand as if sharing a secret story, the Kaaba softly blurred behind.",
    "105-3": "An imposing pale-stone church with tall arches and a single tower in a desert town in ancient Yemen, banners fluttering, low mud-brick houses, dry hills behind, slightly cold and grand.",
    "105-4": "A great ancient army with tall banners and spears marches across a wide desert valley, led by an enormous grey elephant carrying a wooden howdah, dust rising, dramatic sky, seen from a distance.",
    "105-5": "A huge gentle grey elephant kneels firmly on desert sand and refuses to move, trunk lowered; soldiers with ropes tug at it in vain, dust around them, a distant town wall behind.",
    "105-6": "A dignified elderly Arab man with a long white beard and brown cloak stands calmly before the Kaaba at night, one hand raised in a confident gesture, stars above, warm torchlight on the gold band.",
    "105-7": "A dark dramatic sky full of small swift birds, each carrying a clay pebble in beak or claws, diving over a desert army whose banners fall, dust everywhere, no wounds or blood, awe-inspiring.",
    "105-8": f"{SALEM} and {GRANDPA} sit together under palm shade, both smiling warmly, the Kaaba and calm courtyard behind them, peaceful golden afternoon light.",

    # سورة الكوثر
    "108-1": f"{SALEM} sits on a grassy bank beside a small clear stream with {GRANDPA}, both looking at the water, palm trees and soft reeds around, gentle afternoon light.",
    "108-2": "A wide luminous river flowing through a lush heavenly garden, water whiter than milk and sparkling, glowing blossoms, soft golden light, sense of wonder and peace, no people.",
    "108-3": f"A quiet sad evening: {GRANDPA} gently rests a hand on the shoulder of {SALEM}, who looks down thoughtfully, dim violet sky, a single fallen white blossom on the ground.",
    "108-4": "Soft radiant light descending from a calm sky onto a still river and green banks, gentle beams touching the water, serene and hopeful, no figures, no divine depiction.",
    "108-5": f"{SALEM} and {GRANDPA} stand side by side in prayer on a simple mat, hands raised, warm light around them, calm room with an arched window.",
    "108-6": f"{SALEM} kindly offers bread to a younger child sitting on a doorstep, {GRANDPA} watching with a proud smile nearby, warm neighborhood alley, soft light.",
    "108-7": f"{SALEM} sits by the small river at sunset smiling softly, {GRANDPA} beside him, golden reflections on the water, peaceful closing mood.",

    # سورة الفاتحة
    "1-1": f"{SALEM} stands in prayer beside {GRANDPA} in a small neighbourhood mosque, both facing the same direction, soft warm light from a side window, calm rows of prayer rugs behind them.",
    "1-2": f"After prayer {SALEM} and {GRANDPA} sit together on the mosque carpet, the grandfather smiling warmly with an open hand as he explains, the boy listening with bright eyes.",
    "1-3": f"{SALEM} and {GRANDPA} walk home on a warm sand-coloured street of low houses and palm trees; the boy points at a long winding path ahead where a family and an old traveller walk together, gentle golden light.",
    "1-4": f"{SALEM} stands on a prayer mat at home with both hands raised in supplication, eyes closed and calm; {GRANDPA} beside him with hands raised too, warm evening light through an arched window.",

    # سورة قريش
    "106-1": f"{SALEM} and {GRANDPA} stand at the edge of Makkah watching a caravan of camels loaded with bundles and baskets getting ready to leave, low stone houses behind, warm morning light.",
    "106-2": "A wide desert caravan of camels and traders carrying goods winds between soft dunes, tiny figures on the camels, warm hazy sunlight, calm and safe mood, seen from a small rise.",
    "106-3": f"{SALEM} and {GRANDPA} sit on a low stone wall with the Kaaba softly visible in the background; the old man explains gently with one raised hand, distant camels on the horizon.",
    "106-4": f"{SALEM} looks toward the Kaaba with a thoughtful smile while {GRANDPA} rests a hand on his shoulder, warm afternoon light, calm courtyard, palm shadows.",

    # سورة الماعون
    "107-1": "A busy market pavement: a small orphan boy with a patched shirt and a torn shoe sits alone beside a crate, holding out an empty hand; a man in a dark cloak walks past with a cold turned-away face, no contact between them, muted colours.",
    "107-2": f"{SALEM} stands a few steps away holding {GRANDPA}'s hand, looking sad and up at him; the little orphan boy sits nearby on the pavement, market stalls softly blurred behind.",
    "107-3": f"{GRANDPA} sits with {SALEM} on a low wooden bench, an open mushaf on his lap, one finger raised as he explains seriously but kindly, the boy listening closely, calm shade.",
    "107-4": f"{GRANDPA} holds a simple clay water jug in one hand and gestures toward a neighbour's closed door, {SALEM} watching and thinking, warm simple alley, soft light.",
    "107-5": f"{SALEM} smiles as he hands a plate of food to the little orphan boy sitting on a doorstep; {GRANDPA} watches proudly from a few steps away, warm evening alley, pink sky.",

    # سورة النصر
    "110-1": f"{SALEM} and {GRANDPA} sit side by side on a small rocky hill overlooking Makkah at golden hour, houses and the Kaaba small below them, wide calm sky.",
    "110-2": "Crowds of people in simple light clothes walking into Makkah in groups through a wide valley, some raising their hands in joy, warm light, seen from above, peaceful not crowded-chaotic.",
    "110-3": f"{GRANDPA} raises his hands in humble praise with a soft smile; {SALEM} looks up at him brightly, the city small behind them at dusk, warm lantern glow.",
    "110-4": f"{SALEM} and {GRANDPA} stand on the hill with hands raised in supplication at sunset, warm silhouettes, first stars in a violet sky, peaceful closing mood.",

    # سورة الإخلاص
    "112-1": f"{SALEM} walks beside {GRANDPA} on a path between tall palm trees, looking up at him with a big curious question; the grandfather stops and turns to him kindly, dappled light.",
    "112-2": f"{GRANDPA} sits in palm shade with {SALEM} close beside him, an open mushaf on his lap and a finger on the page, gentle explaining gesture, warm afternoon.",
    "112-3": "A vast calm night sky over soft rolling dunes with one single bright steady star far above, no other stars, quiet sense of oneness and peace, no figures, no text, gentle gradients.",
    "112-4": f"{SALEM} walks home counting on his fingers as he repeats, smiling; {GRANDPA} walks beside him with a proud warm smile, low houses and palm trees, golden hour.",

    # سورة الفلق
    "113-1": "A dim children's bedroom at night: a small boy's bed with a blanket pulled up over the head, only a tuft of dark hair showing, moonlight through the window, a soft gentle shadow on the curtain, cozy not frightening.",
    "113-2": f"{GRANDPA} sits on the edge of the bed with a hand on {SALEM}'s shoulder; the boy peeks out from the blanket, warm bedside lamp light, calm and safe.",
    "113-3": "A soft dawn breaking over dark gentle hills: the first pale light splitting the night sky, a few birds waking, calm hopeful mood, no people, no text.",
    "113-4": f"Bright morning: {SALEM} opens the bedroom window with a happy relieved smile, sunlight pouring in; {GRANDPA} stands behind him smiling warmly, curtain gently moving.",

    # سورة الناس
    "114-1": f"{SALEM} walks with {GRANDPA} on a quiet street, one hand resting on his chest with a thoughtful worried look, the grandfather glancing at him kindly, soft afternoon light.",
    "114-2": f"{SALEM} and {GRANDPA} sit together on a simple bench under a tree, the old man calm and reassuring with an open hand, the boy listening and relaxing, warm light.",
    "114-3": "A soft grey whisper-like swirling shape dissolving into tiny sparkles as warm golden light appears beside it, abstract and gentle, dark blue background, no faces, no scary features, hopeful.",
    "114-4": f"A peaceful night bedroom: {SALEM} lies in bed with his hands together and eyes closed, calm smile; {GRANDPA} stands at the door smiling warmly, warm lamp glow and stars in the window.",
}


def read_key() -> str:
    if KEY_FILE.exists():
        key = KEY_FILE.read_text(encoding="utf-8").strip()
        if key:
            return key
    key = os.environ.get("GEMINI_API_KEY", "").strip()
    if not key:
        raise SystemExit("لا يوجد مفتاح: ضعيه في storage/app/google-tts-key.txt")
    return key


def generate(key: str, model: str, prompt: str) -> bytes:
    payload = {
        "contents": [{"role": "user", "parts": [{"text": f"{prompt} {STYLE}"}]}],
        "generationConfig": {"responseModalities": ["IMAGE"]},
    }
    request = urllib.request.Request(
        f"{API_ROOT}/{model}:generateContent",
        data=json.dumps(payload, ensure_ascii=False).encode("utf-8"),
        headers={"Content-Type": "application/json", "x-goog-api-key": key},
        method="POST",
    )
    with urllib.request.urlopen(request, timeout=180) as response:
        data = json.loads(response.read().decode("utf-8"))

    for candidate in data.get("candidates", []):
        for part in candidate.get("content", {}).get("parts", []):
            inline = part.get("inlineData") or part.get("inline_data")
            if inline and inline.get("data"):
                return base64.b64decode(inline["data"])

    raise RuntimeError("لم يصل أي صورة: " + json.dumps(data)[:200])


def generate_with_retry(key: str, model: str, prompt: str, label: str, attempts: int = 4) -> bytes:
    last: Exception | None = None
    for attempt in range(1, attempts + 1):
        try:
            return generate(key, model, prompt)
        except urllib.error.HTTPError as exc:
            body = exc.read().decode("utf-8", errors="replace")[:200]
            last = RuntimeError(f"HTTP {exc.code} {body}")
            if exc.code == 429 and attempt < attempts:
                wait = 20 * attempt
                print(f"[...] {label} ازدحام ({exc.code}) — انتظار {wait}ث", flush=True)
                time.sleep(wait)
                continue
            if exc.code in (400, 403, 404):
                raise last
            time.sleep(10 * attempt)
        except Exception as exc:  # noqa: BLE001
            last = exc
            time.sleep(10 * attempt)
    raise last or RuntimeError("فشل غير معروف")


DATA_FILE = ROOT / "database" / "data" / "surah-stories.json"


def scene_text(surah: str, index: int) -> str:
    """نص مشهد من ملف الحكايات (لبناء prompt تلقائي)."""
    try:
        stories = json.loads(DATA_FILE.read_text(encoding="utf-8"))
        data = stories.get(surah) or {}
        lines = [ln.strip() for ln in (data.get("story") or "").splitlines() if ln.strip()]
        if 1 <= index <= len(lines):
            return lines[index - 1]
    except Exception:
        pass
    return ""


def build_prompt(key_name: str) -> str:
    """prompt تلقائي للمشاهد غير المعرّفة في PROMPTS."""
    surah, idx = key_name.split("-")
    text = scene_text(surah, int(idx))
    base = (
        f"A warm children's picture-book illustration for a story about Surah number {surah}. "
        f"Scene: {text} "
        f"Characters: Salem, a 7-year-old Arab boy with short dark hair, big brown eyes, a cream thobe and a small teal vest; "
        f"and his elderly grandfather with a short white beard, a white ghutra headdress and a brown robe. "
        f"Soft rounded shapes, gentle gradients, clean simple background, no text, no lettering, 16:9, kid-friendly, calm and hopeful."
    )
    return base


def main() -> int:
    parser = argparse.ArgumentParser(description="توليد صور مشاهد الحكايات")
    parser.add_argument("--model", default=DEFAULT_MODEL)
    parser.add_argument("--surah", type=int, default=None)
    parser.add_argument("--only", nargs="*", default=None, help="مفاتيح محددة مثل 105-5 108-2")
    parser.add_argument("--force", action="store_true", help="إعادة توليد الموجود")
    parser.add_argument("--limit", type=int, default=0, help="أقصى عدد صور في هذه الدفعة (0 = بلا حد)")
    parser.add_argument("--covers", action="store_true", help="أغلفة السور الناقصة فقط")
    args = parser.parse_args()

    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)
    key = read_key()

    # كل المشاهد من ملف الحكايات + المعرّفة في PROMPTS
    all_keys = set(PROMPTS)
    try:
        stories = json.loads(DATA_FILE.read_text(encoding="utf-8"))
        for num, data in stories.items():
            n = len([ln for ln in (data.get("story") or "").splitlines() if ln.strip()])
            for i in range(1, n + 1):
                all_keys.add(f"{num}-{i}")
    except Exception:
        pass
    keys = sorted(all_keys, key=lambda k: (int(k.split("-")[0]), int(k.split("-")[1])))
    if args.surah:
        keys = [k for k in keys if k.split("-")[0] == str(args.surah)]
    if args.only:
        keys = [k for k in keys if k in set(args.only)]

    # أغلفة السور: اسم الملف رقم السورة فقط، ومصدرها وصف الحكاية
    covers = {}
    if args.covers:
        try:
            stories = json.loads(DATA_FILE.read_text(encoding="utf-8"))
        except Exception:  # noqa: BLE001
            stories = {}
        for num, data in stories.items():
            if (OUTPUT_DIR / f"{num}.jpg").exists():
                continue
            tagline = (data.get("tagline") or "").strip()
            covers[num] = (
                f"Children's picture-book cover for a gentle story about Surah {num}. {tagline} "
                f"{SALEM} and {GRANDPA} together, warm and welcoming, calm hopeful mood, "
                f"space at the top for a title, no text, no lettering."
            )
        keys = sorted(covers, key=int)

    made = skipped = failed = 0
    for key_name in keys:
        target = OUTPUT_DIR / f"{key_name}.jpg"
        if target.exists() and not args.force:
            skipped += 1
            continue

        try:
            if key_name in covers:
                prompt = covers[key_name]
            else:
                prompt = PROMPTS.get(key_name) or build_prompt(key_name)
            raw = generate_with_retry(key, args.model, prompt, target.name)
            target.write_bytes(raw)
            made += 1
            print(f"[ok] {target.name} ({len(raw) // 1024} KB)", flush=True)
        except Exception as exc:  # noqa: BLE001
            failed += 1
            print(f"[x] {target.name}: {exc}", flush=True)

            # الحصة اليومية انتهت: نكمل في الدفعة القادمة
            if "429" in str(exc):
                print("[stop] الحصة المجانية انتهت — نكمل غداً", flush=True)

                break

        time.sleep(3)

        if args.limit and made >= args.limit:
            print(f"[stop] وصلنا حد الدفعة ({args.limit})", flush=True)

            break

    print(f"\nالإجمالي: {len(keys)} · جديد: {made} · موجود: {skipped} · فشل: {failed}")
    return 0 if failed == 0 else 1


if __name__ == "__main__":
    raise SystemExit(main())
