// Сборка статики: шрифты, SVG-спрайт иконок, картинки WebP (640/1280/1920), видео MP4 + WebM + постер.
// Запуск из корня проекта: npm run build:assets   (нужны devDependencies из package.json)
// Исходники (src/, seed/) скачиваются scripts/download-assets.sh и в репозиторий не входят.
import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { createRequire } from 'node:module';
import { fileURLToPath } from 'node:url';
import sharp from 'sharp';

const require = createRequire(import.meta.url);
const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const PUB = path.join(ROOT, 'public');
const only = process.argv[2]; // fonts | icons | images | video | responsive — собрать только часть

const mkdir = (d) => fs.mkdirSync(d, { recursive: true });
const log = (...a) => console.log('•', ...a);

// ---------- Шрифты: Manrope 700/800, Inter 400/500/600; кириллица + латиница ----------
function fonts() {
  const out = path.join(PUB, 'assets/fonts');
  mkdir(out);
  const sets = { manrope: [700, 800], inter: [400, 500, 600] };
  for (const [family, weights] of Object.entries(sets)) {
    const dir = path.join(ROOT, 'node_modules/@fontsource', family, 'files');
    const variable = path.join(ROOT, 'node_modules/@fontsource-variable', family);
    fs.copyFileSync(path.join(variable, 'LICENSE'), path.join(out, family + '-LICENSE.txt'));
    for (const subset of ['cyrillic', 'latin']) {
      const prefix = family + '-' + subset;
      fs.copyFileSync(path.join(variable, 'files', prefix + '-wght-normal.woff2'), path.join(out, prefix + '-variable.woff2'));
    }
    // Статические начертания используются в админке.
    for (const w of weights) {
      for (const subset of ['cyrillic', 'latin']) {
        const name = `${family}-${subset}-${w}-normal.woff2`;
        fs.copyFileSync(path.join(dir, name), path.join(out, `${family}-${subset}-${w}.woff2`));
      }
    }
  }
  log('шрифты →', path.relative(ROOT, out));
}

// ---------- SVG-спрайт: иконки Lucide + знаки соцсетей ----------
const LUCIDE = [
  'search', 'clock', 'map', 'map-pin', 'map-pinned', 'phone', 'mail', 'menu', 'x', 'check',
  'arrow-right', 'arrow-left', 'arrow-up-right', 'chevron-down', 'chevron-left', 'chevron-right',
  'shopping-bag', 'utensils', 'gamepad-2', 'clapperboard', 'baby', 'percent', 'square-parking',
  'calendar', 'calendar-days', 'sliders-horizontal', 'wifi', 'banknote', 'gift', 'luggage',
  'users', 'shield-check', 'store', 'link', 'user', 'send', 'navigation', 'play', 'pause',
  'car', 'sparkles', 'star', 'ticket', 'building-2', 'layers', 'trees', 'image', 'upload',
  'receipt', 'film', 'heart', 'info', 'external-link', 'message-circle', 'party-popper',
  'tent', 'toy-brick', 'shirt', 'ferris-wheel', 'scan-search', 'house',
  'coins', 'key-round', 'headset', 'file-text', 'download', 'megaphone', 'monitor', 'tv',
];

// Знаки соцсетей (в Lucide брендов нет). Рисуются заливкой currentColor.
// max — белый знак из официального логотипа мессенджера MAX, фон-градиент задан в CSS (.social--max).
const BRANDS = {
  vk: '<path fill="currentColor" stroke="none" d="M12.9 17.5c-5.7 0-9-3.9-9.1-10.4h2.9c.1 4.8 2.2 6.8 3.8 7.2V7.1h2.7v4.1c1.6-.2 3.3-2 3.9-4.1h2.7c-.4 2.5-2.3 4.3-3.6 5.1 1.3.6 3.4 2.2 4.2 5.3h-3c-.6-2-2.2-3.5-4.2-3.7v3.7h-.3z"/>',
  telegram: '<path fill="currentColor" stroke="none" d="M20.7 4.2 2.9 11.1c-1.2.5-1.2 1.2-.2 1.5l4.6 1.4 1.8 5.4c.2.6.1.8.7.8.5 0 .7-.2 1-.5l2.2-2.1 4.6 3.4c.8.5 1.4.2 1.6-.8l3-14.2c.3-1.2-.5-1.8-1.5-1.4zM8.4 13.8l9.9-6.2c.5-.3.9-.1.5.2l-8.2 7.4-.3 3.4-1.9-4.8z"/>',
  dzen: '<path fill="currentColor" stroke="none" d="M12 2c-.1 5.2-1 7.6-2.9 8.4C7.8 11 5.9 11.9 2 12c3.9.1 5.8 1 7.1 1.6 1.9.8 2.8 3.2 2.9 8.4.1-5.2 1-7.6 2.9-8.4 1.3-.6 3.2-1.5 7.1-1.6-3.9-.1-5.8-1-7.1-1.6C13 9.6 12.1 7.2 12 2z"/>',
  max: '<path fill="currentColor" stroke="none" fill-rule="evenodd" transform="scale(.024)" d="M508.211 878.328c-75.007 0-109.864-10.95-170.453-54.75-38.325 49.275-159.686 87.783-164.979 21.9 0-49.456-10.95-91.248-23.36-136.873-14.782-56.21-31.572-118.807-31.572-209.508 0-216.626 177.754-379.597 388.357-379.597 210.785 0 375.947 171.001 375.947 381.604.707 207.346-166.595 376.118-373.94 377.224m3.103-571.585c-102.564-5.292-182.499 65.7-200.201 177.024-14.6 92.162 11.315 204.398 33.397 210.238 10.585 2.555 37.23-18.98 53.837-35.587a189.8 189.8 0 0 0 92.71 33.032c106.273 5.112 197.08-75.794 204.215-181.95 4.154-106.382-77.67-196.486-183.958-202.574Z"/>',
};

function icons() {
  const dir = path.join(ROOT, 'node_modules/lucide-static/icons');
  const symbols = [];
  for (const name of LUCIDE) {
    const file = path.join(dir, `${name}.svg`);
    if (!fs.existsSync(file)) {
      console.warn('  нет иконки Lucide:', name);
      continue;
    }
    const svg = fs.readFileSync(file, 'utf8');
    const inner = svg.replace(/^[\s\S]*?<svg[^>]*>/, '').replace(/<\/svg>\s*$/, '').replace(/<!--[\s\S]*?-->/g, '').trim();
    symbols.push(`<symbol id="${name}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">${inner}</symbol>`);
  }
  for (const [name, inner] of Object.entries(BRANDS)) {
    symbols.push(`<symbol id="${name}" viewBox="0 0 24 24">${inner}</symbol>`);
  }
  // Фирменная бабочка и надпись логотипа (векторизованы из файла клиента: scripts/build/logo.mjs)
  const brandDir = path.join(PUB, 'assets/brand');
  const inner = (svg) => svg.replace(/^[\s\S]*?<svg[^>]*>/, '').replace(/<\/svg>\s*$/, '').replace(/<title>.*?<\/title>/, '').trim();
  const bf = fs.readFileSync(path.join(brandDir, 'butterfly.svg'), 'utf8');
  symbols.push(`<symbol id="butterfly" viewBox="${bf.match(/viewBox="([^"]+)"/)[1]}">${inner(bf)}</symbol>`);
  const brand = JSON.parse(fs.readFileSync(path.join(brandDir, 'brand.json'), 'utf8'));
  const [word, tagline] = inner(fs.readFileSync(path.join(brandDir, 'wordmark.svg'), 'utf8')).match(/<path[^>]*\/>/g);
  const vb = `0 0 ${brand.box[0]} ${brand.box[1]}`;
  symbols.push(`<symbol id="brand-word" viewBox="${vb}" stroke="none">${word}</symbol>`);
  symbols.push(`<symbol id="brand-tagline" viewBox="${vb}" stroke="none">${tagline}</symbol>`);
  const sprite = `<svg xmlns="http://www.w3.org/2000/svg" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">\n${symbols.join('\n')}\n</svg>\n`;
  mkdir(path.join(PUB, 'assets/icons'));
  fs.writeFileSync(path.join(PUB, 'assets/icons/sprite.svg'), sprite);
  log(`спрайт: ${symbols.length} иконок`);
}

// ---------- Картинки: WebP q80, ширины 640/1280/1920 (без увеличения) ----------
const WIDTHS = [640, 1280, 1920];

async function toWebp(src, outBase) {
  const meta = await sharp(src).metadata();
  for (const [i, w] of WIDTHS.entries()) {
    // ширины больше исходника не нужны: берём только первую из них (в полном размере исходника)
    if (i > 0 && WIDTHS[i - 1] >= meta.width) {
      fs.rmSync(`${outBase}-${w}.webp`, { force: true });
      continue;
    }
    const width = Math.min(w, meta.width);
    await sharp(src).resize({ width, withoutEnlargement: true }).webp({ quality: 80 }).toFile(`${outBase}-${w}.webp`);
  }
}

async function images() {
  const jobs = [
    // [исходник, папка назначения]
    ...['hero-poster', 'kids-playground', 'kids-trampoline', 'kids-stores', 'kids-mother-room', 'video-greeting']
      .map((n) => [`src/img/${n}.png`, 'public/assets/img']),
    ...HERO_REAL.map((n) => [`src/img/hero-poster-${n}.png`, 'public/assets/img']),
    // «Арендаторам»: фото ТРЦ с текущего сайта (фасад, атриумы, галерея)
    ...['rent-facade', 'rent-atrium', 'rent-atrium-2', ...[1, 2, 3, 4, 5, 6, 7, 8].map((i) => `rent-photo-${i}`)]
      .map((n) => [`src/img/${n}.jpg`, 'public/assets/img/rent']),
    // «Реклама»: первый экран и рекламные форматы (демо, заменяются через админку)
    ...['adv-hero', 'adv-screens', 'adv-promo', 'adv-escalator', 'adv-totem', 'adv-social', 'adv-events']
      .map((n) => [`src/img/adv/${n}.png`, 'public/assets/img/adv']),
    // демо-баннеры — как будто загружены через админку
    ...['banner-winter', 'banner-sale', 'banner-family'].map((n) => [`seed/banners/${n}.png`, 'public/uploads/banners']),
  ];
  for (const [src, outDir] of jobs) {
    const abs = path.join(ROOT, src);
    if (!fs.existsSync(abs)) {
      console.warn('  нет исходника (запустите scripts/download-assets.sh):', src);
      continue;
    }
    mkdir(path.join(ROOT, outDir));
    await toWebp(abs, path.join(ROOT, outDir, path.basename(src).replace(/\.(png|jpe?g)$/, '')));
    log('webp:', src);
  }
  // Картинка для соцсетей по умолчанию (OG 1200×630)
  const hero = path.join(ROOT, 'src/img/hero-poster.png');
  if (fs.existsSync(hero)) {
    await sharp(hero).resize(1200, 630, { fit: 'cover' }).jpeg({ quality: 82, mozjpeg: true })
      .toFile(path.join(PUB, 'assets/img/og-default.jpg'));
    log('og-default.jpg');
  }
}

// ---------- Видео первого экрана: H.264 (MP4) + VP9 (WebM), без звука, ≤ 4 МБ ----------
// hero-butterfly — основной ролик; остальные — варианты для временного сравнения (?hero=…), постер — кадр ролика
// Первый экран: фон — настоящий атриум ТРЦ, к каждому три бабочки (обычная, фиолетовая, под логотип)
const HERO_REAL = ['dome-1', 'dome-2', 'sign-1', 'sign-2'].flatMap((bg) => [bg, bg + '-violet', bg + '-logo']);
const VIDEOS = [
  ['src/video/hero-butterfly.mp4', 'hero-butterfly', null],
  ['src/video/hero-violet.mp4', 'hero-violet', 0],
  ['src/video/hero-logo.mp4', 'hero-logo', 0],
  ['src/video/orig/site.mp4', 'hero-source', 9.5],
  // постеры собираются из src/img (images)
  ...HERO_REAL.map((n) => [`src/video/hero-${n}.mp4`, 'hero-' + n, null]),
];
async function video() {
  const ffmpeg = require('ffmpeg-static');
  const out = path.join(PUB, 'assets/video');
  mkdir(out);
  const scale = 'scale=1920:-2:flags=lanczos,setsar=1,format=yuv420p';
  const run = (args) => execFileSync(ffmpeg, ['-y', '-hide_banner', '-loglevel', 'error', ...args], { stdio: 'inherit' });
  for (const [rel, name, posterAt] of VIDEOS) {
    const src = path.join(ROOT, rel);
    if (!fs.existsSync(src)) {
      console.warn('  нет исходника видео:', rel);
      continue;
    }
    run(['-i', src, '-an', '-map_metadata', '-1', '-map_metadata:s:v', '-1', '-vf', scale, '-c:v', 'libx264', '-profile:v', 'high', '-preset', 'slow', '-crf', '26',
      '-movflags', '+faststart', path.join(out, name + '.mp4')]);
    run(['-i', src, '-an', '-map_metadata', '-1', '-map_metadata:s:v', '-1', '-vf', scale, '-c:v', 'libvpx-vp9', '-b:v', '0', '-crf', '38', '-row-mt', '1',
      '-deadline', 'good', '-cpu-used', '2', path.join(out, name + '.webm')]);
    for (const ext of ['mp4', 'webm']) {
      log(`видео ${name}.${ext}: ${(fs.statSync(path.join(out, name + '.' + ext)).size / 1048576).toFixed(2)} МБ`);
    }
    if (posterAt !== null) {
      const tmp = path.join(ROOT, 'storage', name + '-poster.png');
      run(['-ss', String(posterAt), '-i', src, '-frames:v', '1', '-vf', 'format=rgb24', tmp]);
      await toWebp(tmp, path.join(PUB, 'assets/img', name.replace('hero-', 'hero-poster-')));
      fs.rmSync(tmp);
      log('постер:', name);
    }
  }
}

const tasks = { fonts, icons, images, video, responsive: require('./responsive.cjs') };
for (const [name, fn] of Object.entries(tasks)) {
  if (!only || only === name) await fn();
}
console.log('Готово.');
