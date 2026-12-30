"""Turns the raw renders into web files.  python tools/pack_images.py RENDER_FOLDER"""
import glob, os, sys
from PIL import Image

root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
BACK = [('#FFE3CF', '#FFC9B8'), ('#D9ECFF', '#B9DBFA'), ('#D8F5EA', '#B4E6D6'), ('#FFF0C9', '#FFDDA0'), ('#FFE1EA', '#FBC6D6')]
rgb = lambda h: tuple(int(h[i:i + 2], 16) for i in (1, 3, 5))

for n, path in enumerate(sorted(glob.glob(sys.argv[1] + '/*.png'))):
    name, im = os.path.basename(path)[:-4], Image.open(path).convert('RGBA')
    if name.startswith(('person-', 'logo-')):
        size = 360
        a, b = map(rgb, BACK[n % 5] if name.startswith('person') else ('#FFFFFF', '#EAF1FA'))
        bg = Image.new('RGBA', (2, 2)); bg.putdata([(*a, 255), tuple((x + y) // 2 for x, y in zip(a, b)) + (255,)] * 1 + [tuple((x + y) // 2 for x, y in zip(a, b)) + (255,), (*b, 255)])
        bg = bg.resize((size, size), Image.BICUBIC)
        bg.alpha_composite(im.resize((size, size), Image.LANCZOS))
        bg.convert('RGB').save(f'{root}/storage/uploads/sample/{name}.png', optimize=True)
    else:
        im = im.crop(im.getbbox()); side = int(max(im.size) * 1.06)
        sq = Image.new('RGBA', (side, side)); sq.paste(im, ((side - im.width) // 2, (side - im.height) // 2))
        sq.resize((224, 224), Image.LANCZOS).save(f'{root}/public/assets/icons3d/{name}.webp', quality=88, method=6)
