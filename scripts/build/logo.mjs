/**
 * Векторный логотип из растра клиента: node scripts/build/logo.mjs
 * Исходник: src/brand/logo-client.webp (прозрачный фон).
 * Результат в public/assets/brand/:
 *   logo.svg            — полный логотип (бабочка, «мадагаскар», «центр внимания города»)
 *   logo-white.svg      — то же с белым текстом для тёмного фона
 *   butterfly.svg       — бабочка отдельно
 *   wordmark.svg        — надпись без бабочки, заливка currentColor (для спрайта)
 *   brand.json          — размеры и фирменный красный
 * и public/favicon.svg — бабочка. Спрайт иконок берёт бабочку и надпись отсюда (assets.mjs icons).
 * Бабочка — четыре сегмента ленты, у каждого линейный градиент, подобранный по пикселям исходника.
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import sharp from 'sharp';
import potrace from 'potrace';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const SRC = path.join(ROOT, 'src/brand/logo-client.webp');
const OUT = path.join(ROOT, 'public/assets/brand');

const { data, info } = await sharp(SRC).ensureAlpha().raw().toBuffer({ resolveWithObject: true });
const W = info.width, H = info.height;
const A = (x, y) => data[(y * W + x) * 4 + 3];
const solid = (x, y) => A(x, y) >= 128;

// Границы: пустой столбец между бабочкой и надписью, пустая строка между надписью и слоганом
const colEmpty = (x) => { for (let y = 0; y < H; y++) if (solid(x, y)) return false; return true; };
const rowEmpty = (y, x0, x1) => { for (let x = x0; x <= x1; x++) if (solid(x, y)) return false; return true; };
let left = 0; while (colEmpty(left)) left++;
let right = W - 1; while (colEmpty(right)) right--;
let split = left; while (!colEmpty(split)) split++; // конец бабочки
let textX = split; while (colEmpty(textX)) textX++;
let top = 0; while (rowEmpty(top, 0, W - 1)) top++;
let bottom = H - 1; while (rowEmpty(bottom, 0, W - 1)) bottom--;
// слоган — нижняя строка текста под буквами без выносных элементов
const midX0 = textX + Math.round((right - textX) * 0.35), midX1 = textX + Math.round((right - textX) * 0.85);
let y = bottom; while (rowEmpty(y, midX0, midX1)) y--; while (!rowEmpty(y, midX0, midX1)) y--;
const taglineY = y;
// левый край слогана: первый столбец справа от выносного «д», где есть пиксели ниже taglineY и нет выше
const taglineX0 = (() => { for (let x = textX + Math.round((right - textX) * 0.25); x <= right; x++) for (let yy = taglineY + 1; yy <= bottom; yy++) if (solid(x, yy)) return x; return textX; })();

const PAD = 2;
const box = { x: left - PAD, y: top - PAD, w: right - left + 1 + PAD * 2, h: bottom - top + 1 + PAD * 2 };
const bfly = { x: left - PAD, y: top - PAD, w: split - left + PAD * 2, h: box.h };

const r1 = (d) => d.replace(/-?\d+\.\d+/g, (n) => String(Math.round(parseFloat(n) * 10) / 10));

/** Контур пикселей, для которых pred(x, y) истинно, в координатах области reg. */
function trace(pred, reg, turdSize = 4) {
  const buf = Buffer.alloc(reg.w * reg.h, 255);
  for (let yy = 0; yy < reg.h; yy++) for (let xx = 0; xx < reg.w; xx++) {
    const X = reg.x + xx, Y = reg.y + yy;
    if (X >= 0 && Y >= 0 && X < W && Y < H && pred(X, Y)) buf[yy * reg.w + xx] = 0;
  }
  return sharp(buf, { raw: { width: reg.w, height: reg.h, channels: 1 } }).png().toBuffer().then((png) => new Promise((res, rej) => {
    const p = new potrace.Potrace({ turdSize, alphaMax: 1, optCurve: true, optTolerance: 0.2, threshold: 128, blackOnWhite: true });
    p.loadImage(png, (err) => {
      if (err) return rej(err);
      const m = p.getPathTag().match(/ d="([^"]*)"/);
      res(m ? r1(m[1].trim()) : '');
    });
  }));
}

const px = (x, y) => { const i = (y * W + x) * 4; return [data[i], data[i + 1], data[i + 2]]; };

// ---------- бабочка: 4 сегмента, у каждого свой линейный градиент ----------
// Сегменты по цвету: A — левая петля (пурпурный → фиолетовый), B — диагональ «зелёный → жёлтый»,
// C — диагональ «жёлтый → оранжевый → красный», D — правая петля (бирюзовый → синий).
const hue = ([r, g, b]) => {
  const mx = Math.max(r, g, b), mn = Math.min(r, g, b), d = mx - mn;
  if (!d) return 0;
  let h = mx === r ? ((g - b) / d) % 6 : mx === g ? (b - r) / d + 2 : (r - g) / d + 4;
  return (h * 60 + 360) % 360;
};
const midX = (left + split) / 2;
const segOf = (x, yy) => {
  const h = hue(px(x, yy));
  if (h >= 175 && h < 262) return 3;
  if (h >= 262 && h < 352) return 0;
  if (h >= 352 || h < 47) return 2;
  if (h < 60 && x < midX) return 2; // жёлтый внизу слева — начало сегмента C
  return 1;
};
let label = new Int8Array(W * H).fill(-1);
const X0 = Math.max(0, bfly.x), X1 = split, Y0 = Math.max(0, bfly.y), Y1 = Math.min(H, bfly.y + bfly.h);
for (let yy = Y0; yy < Y1; yy++) for (let xx = X0; xx < X1; xx++) if (solid(xx, yy)) label[yy * W + xx] = segOf(xx, yy);
for (let pass = 0; pass < 2; pass++) { // сглаживание «по большинству» 5×5 — убирает шум на стыках
  const next = label.slice();
  for (let yy = Y0; yy < Y1; yy++) for (let xx = X0; xx < X1; xx++) {
    if (label[yy * W + xx] < 0) continue;
    const cnt = [0, 0, 0, 0];
    for (let dy = -2; dy <= 2; dy++) for (let dx = -2; dx <= 2; dx++) { const l = label[(yy + dy) * W + xx + dx]; if (l >= 0) cnt[l]++; }
    next[yy * W + xx] = cnt.indexOf(Math.max(...cnt));
  }
  label = next;
}
/** Градиент сегмента: направление, при котором цвет лучше всего описывается положением вдоль него. */
function fitGradient(k) {
  const P = [];
  for (let yy = Y0; yy < Y1; yy++) for (let xx = X0; xx < X1; xx++) if (label[yy * W + xx] === k && A(xx, yy) >= 250) P.push([xx - bfly.x, yy - bfly.y, px(xx, yy)]);
  const BINS = 32;
  let best = null;
  for (let deg = 0; deg < 360; deg += 3) {
    const c = Math.cos(deg * Math.PI / 180), s = Math.sin(deg * Math.PI / 180);
    let t0 = Infinity, t1 = -Infinity; for (const p of P) { const t = p[0] * c + p[1] * s; t0 = Math.min(t0, t); t1 = Math.max(t1, t); }
    const bins = Array.from({ length: BINS }, () => [0, 0, 0, 0]);
    const bi = (t) => Math.min(BINS - 1, Math.floor((t - t0) / (t1 - t0) * BINS));
    for (const p of P) { const b = bins[bi(p[0] * c + p[1] * s)]; b[0] += p[2][0]; b[1] += p[2][1]; b[2] += p[2][2]; b[3]++; }
    const mean = bins.map((b) => (b[3] ? [b[0] / b[3], b[1] / b[3], b[2] / b[3]] : null));
    let err = 0; for (const p of P) err += dist(p[2], mean[bi(p[0] * c + p[1] * s)]);
    if (!best || err < best.err) best = { err, deg, c, s, t0, t1, mean, bins };
  }
  // точки-«якоря» градиента — средние цвета по полосам (пустые полосы пропускаем)
  const stops = [];
  best.mean.forEach((m, i) => { if (m && best.bins[i][3] > 30) stops.push([(i + 0.5) / BINS, m]); });
  const { c, s, t0, t1 } = best;
  return { stops, x1: t0 * c, y1: t0 * s, x2: t1 * c, y2: t1 * s, deg: best.deg, n: P.length };
}
const dist = (a, b) => (a[0] - b[0]) ** 2 + (a[1] - b[1]) ** 2 + (a[2] - b[2]) ** 2;
const hex = (c) => '#' + c.map((v) => Math.round(v).toString(16).padStart(2, '0')).join('').toUpperCase();
// какой сегмент сверху в перекрестье: рисуем его последним
const segs = [];
for (let k = 0; k < 4; k++) {
  const g = fitGradient(k);
  const d = await trace((x, yy) => label[yy * W + x] === k, bfly, 8);
  const id = `mg${'abcd'[k]}`;
  const r = (v) => Math.round(v * 10) / 10;
  const stops = g.stops.map(([o, m]) => `<stop offset="${Math.round(o * 1000) / 1000}" stop-color="${hex(m)}"/>`).join('');
  segs.push({ k, n: g.n, deg: g.deg, grad: `<linearGradient id="${id}" gradientUnits="userSpaceOnUse" x1="${r(g.x1)}" y1="${r(g.y1)}" x2="${r(g.x2)}" y2="${r(g.y2)}">${stops}</linearGradient>`,
    path: `<path fill-rule="evenodd" fill="url(#${id})" stroke="url(#${id})" d="${d}"/>` });
}
const butterflyInner = `<defs>${segs.map((s) => s.grad).join('')}</defs><g stroke-width="1.2" stroke-linejoin="round">${segs.map((s) => s.path).join('')}</g>`;
console.log(segs.map((s) => ({ k: s.k, n: s.n, deg: s.deg })));

// ---------- надпись и слоган ----------
let red = [0, 0, 0, 0];
for (let yy = top; yy <= bottom; yy++) for (let xx = textX; xx <= right; xx++) if (A(xx, yy) >= 250) { const c = px(xx, yy); red[0] += c[0]; red[1] += c[1]; red[2] += c[2]; red[3]++; }
const RED = hex([red[0] / red[3], red[1] / red[3], red[2] / red[3]]);
const isTagline = (x, yy) => yy > taglineY && x >= taglineX0 - 4;
const textReg = { x: textX - PAD, y: box.y, w: right - textX + 1 + PAD * 2, h: box.h };
const wordD = await trace((x, yy) => x >= textX && solid(x, yy) && !isTagline(x, yy), box, 6);
const tagD = await trace((x, yy) => x >= textX && solid(x, yy) && isTagline(x, yy), box, 4);

// контуры текста в координатах box, бабочки — в координатах bfly (у них общий x/y начала)
const vb = `0 0 ${box.w} ${box.h}`;
const svg = (viewBox, inner) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="${viewBox}">${inner}</svg>\n`;
fs.mkdirSync(OUT, { recursive: true });
const full = (textFill) => `<title>ТРЦ «Мадагаскар» — центр внимания города</title>${butterflyInner}<path fill-rule="evenodd" fill="${textFill}" d="${wordD}"/><path fill-rule="evenodd" fill="${textFill}" d="${tagD}"/>`;
fs.writeFileSync(path.join(OUT, 'logo.svg'), svg(vb, full(RED)));
fs.writeFileSync(path.join(OUT, 'logo-white.svg'), svg(vb, full('#FFFFFF')));
fs.writeFileSync(path.join(OUT, 'butterfly.svg'), svg(`0 0 ${bfly.w} ${bfly.h}`, butterflyInner));
const tx = textReg.x - box.x;
fs.writeFileSync(path.join(OUT, 'wordmark.svg'), svg(`${tx} 0 ${textReg.w} ${box.h}`, `<path fill-rule="evenodd" fill="currentColor" d="${wordD}"/><path fill-rule="evenodd" fill="currentColor" d="${tagD}"/>`));
// иконка сайта: бабочка по центру квадрата
const side = bfly.w + 24;
fs.writeFileSync(path.join(ROOT, 'public/favicon.svg'), svg(`-12 ${-(side - bfly.h) / 2} ${side} ${side}`, butterflyInner));
fs.writeFileSync(path.join(OUT, 'brand.json'), JSON.stringify({ red: RED, box: [box.w, box.h], butterfly: [bfly.w, bfly.h], text: [tx, textReg.w], tagline: taglineY - box.y }, null, 2) + '\n');
console.log({ box, bfly, split, textX, taglineY, taglineX0, RED });
for (const f of fs.readdirSync(OUT)) console.log(f, fs.statSync(path.join(OUT, f)).size);
