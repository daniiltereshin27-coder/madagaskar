// Дополнительные варианты для тяжёлых изображений. Запуск после сборки WebP.
const fs = require('node:fs');
const path = require('node:path');
const sharp = require('sharp');

const pub = path.resolve(__dirname, '../../public');
const covers = {
  // Те же точки, что object-position в app.css. До 480px лишние края не видны.
  'assets/img/hero-poster': { position: 0.38, ratio: 0.88 },
  'assets/img/adv/adv-hero': { position: 0.70, ratio: 1.04 }
};
const images = [
  ...Object.keys(covers),
  'assets/img/kids-playground', 'uploads/demo/event-winter-tale',
  ...['winter', 'family', 'sale'].map(name => 'uploads/banners/banner-' + name),
  ...['screens', 'promo', 'escalator', 'social', 'events', 'totem'].map(name => 'assets/img/adv/adv-' + name),
  'assets/img/rent/rent-atrium', 'assets/img/rent/rent-atrium-2'
];

async function responsive() {
  for (const base of images) {
    const source = [1920, 1280].map(w => path.join(pub, base + '-' + w + '.webp')).find(p => fs.existsSync(p));
    if (!source) continue;
    const dest = path.join(pub, 'assets/responsive', base);
    fs.mkdirSync(path.dirname(dest), { recursive: true });
    const { width, height } = await sharp(source).metadata();
    const cover = covers[base];
    const encode = (img, suffix, quality) => img.avif({ quality, effort: 5 }).toFile(dest + '-' + suffix + '.avif');
    if (cover && width / height > cover.ratio) {
      const crop = Math.ceil(cover.ratio * height);
      const left = Math.round((width - crop) * cover.position);
      await encode(sharp(source).extract({ left, top: 0, width: crop, height }), 'mobile', 50);
    }
    const sizes = cover ? [1280, 1920] : [640, 768, 1080, 1280, 1920];
    for (const w of sizes) {
      if (w > width) continue;
      await encode(sharp(source).resize(w), w, base.startsWith('uploads/banners/') ? 60 : 52);
    }
    console.log(base);
  }
}
module.exports = responsive;
if (require.main === module) responsive().catch(err => { console.error(err); process.exitCode = 1; });
