"""Compares our lines with those of HarfBuzz and FreeType, pixel by pixel."""
import json
import subprocess
import sys

from PIL import Image, ImageChops, ImageStat

items = json.load(open(sys.argv[1], encoding="utf-8"))
folder = sys.argv[2]
fonts = sys.argv[3]
bad = []
worst = 0.0


def ink(path):
    image = ImageChops.invert(Image.open(path).convert("L"))
    return image.crop(image.getbbox())


for number, item in enumerate(items):
    ours = f"{folder}/{number:03d}-ours.png"
    theirs = f"{folder}/{number:03d}-harfbuzz.png"
    subprocess.run(
        ["hb-view", f"--font-file={fonts}/{item['font']}", "--font-size=100", "--margin=50",
         "--output-format=png", f"--output-file={theirs}", "--", item["text"]], check=True)
    a, b = ink(ours), ink(theirs)
    size = (max(a.width, b.width), max(a.height, b.height))
    if abs(a.width - b.width) > 2 or abs(a.height - b.height) > 2:
        bad.append((item["text"], f"size {a.size} instead of {b.size}"))
        continue
    best = 1.0
    for dx in (-1, 0, 1):
        for dy in (-1, 0, 1):
            left, right = Image.new("L", size), Image.new("L", size)
            left.paste(a, (0, 0))
            right.paste(b, (dx, dy))
            difference = ImageStat.Stat(ImageChops.difference(left, right)).sum[0]
            best = min(best, difference / ImageStat.Stat(right).sum[0])
    worst = max(worst, best)
    # A wrong or missing letter differs far more than soft edges do.
    if best > 0.06:
        bad.append((item["text"], f"{best:.1%} different"))
print(f"{len(items)} texts, largest difference {worst:.2%} of the ink")
for text, reason in bad:
    print("WRONG", text, reason)
sys.exit(1 if bad else 0)
