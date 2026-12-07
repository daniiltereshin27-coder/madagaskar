// Демо-картинки для наполнения сайта до переноса контента: вырезаются из макетов (mockups/)
// и сохраняются как загрузки админки в public/uploads/demo/ (в репозиторий не входят).
// Запуск: node scripts/build/demo-images.mjs
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import sharp from 'sharp';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const OUT = path.join(ROOT, 'public/uploads/demo');
fs.mkdirSync(OUT, { recursive: true });

// Координаты в пикселях отображения макета; s — множитель к натуральному размеру
const S1 = 1744 / 1652;   // макеты 1744×2336
const S2 = 2688 / 2575;   // макеты 2688×1520
const S3 = 1520 / 1456;   // макет 1520×2688

const crops = [];
const add = (file, s, name, [x1, x2], [y1, y2], inset = 12) =>
  crops.push({ file, s, name, x1: x1 + inset, x2: x2 - inset, y1: y1 + inset, y2: y2 - inset });

// Акции (макет 12)
const promoCols = [[32, 548], [572, 1080], [1102, 1620]];
const promoRows = [[392, 722], [1018, 1340], [1610, 1932]];
['promo-bags', 'promo-ring', 'promo-cosmetics', 'promo-sushi', 'promo-boots', 'promo-books', 'promo-toys', 'promo-coffee', 'promo-textile']
  .forEach((n, i) => add('12-promotions.png', S1, n, promoCols[i % 3], promoRows[Math.floor(i / 3)]));
add('13-promotion.png', S1, 'promo-jewelry', [26, 1628], [542, 1146], 16);

// Мероприятия (макет 14, 15)
const evCols = [[28, 545], [570, 1082], [1107, 1625]];
const evRows = [[778, 1200], [1438, 1862]];
['event-snow-queen', 'event-kids-show', 'event-master-class', 'event-birthday', 'event-concert', 'event-easter']
  .forEach((n, i) => add('14-events.png', S1, n, evCols[i % 3], evRows[Math.floor(i / 3)]));
add('14-events.png', S1, 'lottery-gift', [40, 450], [430, 720], 4);
add('15-event.png', S1, 'event-winter-tale', [40, 1614], [452, 1302], 16);
[[40, 424], [440, 818], [835, 1212], [1230, 1612]].forEach((x, i) => add('15-event.png', S1, `event-gallery-${i + 1}`, x, [1722, 2040]));

// Афиши кино (макет 06)
[[90, 564], [588, 1038], [1062, 1515], [1540, 1992], [2016, 2484]]
  .forEach((x, i) => add('06-home-cinema.png', S2, `movie-${i + 1}`, x, [322, 1118], 16));

// Арендатор (макет 11): фото магазина и похожие
add('11-tenant-card.png', S1, 'tenant-acoola', [26, 1060], [532, 1240], 16);
['tenant-crockid', 'tenant-gibbon', 'tenant-chudo-detki', 'tenant-top-top']
  .forEach((n, i) => add('11-tenant-card.png', S1, n, [[30, 408], [436, 812], [842, 1218], [1248, 1622]][i], [1760, 2048]));

// Галерея «Арендаторам» (макет 16)
[[20, 378], [395, 729], [746, 1083], [1100, 1438]].forEach((x, i) => add('16-tenant-page.png', S3, `mall-${i + 1}`, x, [1734, 2038]));

const WIDTHS = [640, 1280, 1920];
for (const c of crops) {
  const src = path.join(ROOT, 'mockups', c.file);
  if (!fs.existsSync(src)) {
    console.warn('нет макета', c.file);
    continue;
  }
  const region = {
    left: Math.round(c.x1 * c.s), top: Math.round(c.y1 * c.s),
    width: Math.round((c.x2 - c.x1) * c.s), height: Math.round((c.y2 - c.y1) * c.s),
  };
  for (const w of WIDTHS) {
    await sharp(src).extract(region).resize({ width: Math.min(w, region.width) }).webp({ quality: 80 })
      .toFile(path.join(OUT, `${c.name}-${w}.webp`));
  }
}

// Бабочка для блока подписки в футере — из постера первого экрана
const poster = path.join(ROOT, 'src/img/hero-poster.png');
if (fs.existsSync(poster)) {
  const outImg = path.join(ROOT, 'public/assets/img');
  for (const w of [640, 1280]) {
    await sharp(poster).extract({ left: 700, top: 0, width: 1040, height: 930 }).resize({ width: Math.min(w, 1040) })
      .webp({ quality: 80 }).toFile(path.join(outImg, `butterfly-${w}.webp`));
  }
}
console.log(`Готово: ${crops.length} демо-картинок → public/uploads/demo/`);
