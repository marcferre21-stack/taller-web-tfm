// Analisi automatica d'accessibilitat amb axe-core sobre la beta (PAC 3).
// Obre cada vista amb un Chrome sense capcalera a tres amplades, hi injecta axe-core
// i desa el resultat a la carpeta "resultats". Les vistes del panell nomes s'analitzen
// si hi ha ADMIN_EMAIL i ADMIN_PASSWORD a l'entorn. Mai es desa ni s'envia res al servidor.
import { chromium } from 'playwright';
import { createRequire } from 'node:module';
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';

const require = createRequire(import.meta.url);
const axeSource = readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const axeVersion = JSON.parse(readFileSync(require.resolve('axe-core/package.json'), 'utf8')).version;

const BASE = (process.env.BASE_URL || 'https://tallermarcferre.duckdns.org').replace(/\/$/, '');
const EMAIL = process.env.ADMIN_EMAIL;
const PASS = process.env.ADMIN_PASSWORD;
const WIDTHS = [1280, 768, 390];
const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'];

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const results = [];

async function launch() {
  for (const channel of ['chrome', 'msedge', undefined]) {
    try {
      return await chromium.launch(channel ? { channel } : {});
    } catch (e) { /* prova el seguent */ }
  }
  throw new Error('No hi ha cap navegador disponible. Executa: npx playwright install chromium');
}

async function ready(page) {
  await page.waitForLoadState('networkidle').catch(() => {});
  await page.locator('h1').first().waitFor({ timeout: 15000 }).catch(() => {});
  await sleep(500);
}

async function runAxe(page) {
  const loaded = await page.evaluate(() => typeof window.axe !== 'undefined');
  if (!loaded) await page.addScriptTag({ content: axeSource });
  return page.evaluate(
    (tags) => window.axe.run(document, { runOnly: { type: 'tag', values: tags } }),
    TAGS
  );
}

async function check(name, width, page, setup) {
  try {
    await setup();
    const r = await runAxe(page);
    const violations = r.violations.map((v) => ({
      id: v.id, impact: v.impact, help: v.help, url: v.helpUrl,
      nodes: v.nodes.length, example: v.nodes[0]?.target?.join(' ') ?? '',
    }));
    results.push({ vista: name, amplada: width, violacions: violations, aRevisar: r.incomplete.length });
    const n = violations.length;
    console.log(`${n === 0 ? 'OK ' : 'ERR'}  ${String(width).padStart(4)} px  ${name.padEnd(34)} ${n} violacions`);
    for (const v of violations) console.log(`        - ${v.id} (${v.impact}): ${v.nodes} element(s) · ${v.example}`);
  } catch (e) {
    results.push({ vista: name, amplada: width, error: String(e.message).split('\n')[0] });
    console.log(`FALLA ${String(width).padStart(4)} px  ${name.padEnd(34)} ${String(e.message).split('\n')[0]}`);
  }
}

function ymd(d) {
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}
function nextWeekdays(n) {
  const out = [];
  const d = new Date();
  d.setDate(d.getDate() + 13); // antelacio minima de la cita: 12 dies naturals
  while (out.length < n) {
    if (d.getDay() >= 1 && d.getDay() <= 5) out.push(ymd(d));
    d.setDate(d.getDate() + 1);
  }
  return out;
}

async function go(page, path) {
  await page.goto(BASE + path, { waitUntil: 'domcontentloaded' });
  await ready(page);
}

async function fillAppointment(page) {
  await go(page, '/cita-previa');
  await page.locator('#service_id').selectOption({ index: 1 });
  await page.locator('#plate').fill('0000AAA');
  await page.locator('#vehicle_model').fill('Vehicle de prova');
  let ok = false;
  for (const day of nextWeekdays(5)) {
    await page.locator('#date').fill(day);
    try {
      await page.locator('label.slot').first().waitFor({ timeout: 6000 });
      ok = true;
      break;
    } catch (e) { /* aquell dia no te hores */ }
  }
  if (!ok) throw new Error('No s\'han trobat hores lliures per omplir el formulari');
  await page.locator('label.slot').first().click();
  await page.locator('#name').fill('Client Prova');
  await page.locator('#email').fill('prova@example.com');
  await page.locator('#phone').fill('600000000');
  await page.locator('input[type=checkbox]').check();
  await sleep(300);
}

async function fillContact(page, { invalid = false } = {}) {
  await go(page, '/contacte');
  if (invalid) {
    await page.getByRole('button', { name: 'Envia el missatge' }).click();
  } else {
    await page.locator('#c-name').fill('Client Prova');
    await page.locator('#c-email').fill('prova@example.com');
    await page.locator('#c-phone').fill('600000000');
    await page.locator('#c-topic').selectOption('consulta');
    await page.locator('#c-message').fill('Missatge de prova per a l\'analisi automatica.');
    await page.locator('#c-extra').fill('Informacio addicional de prova.');
    await page.locator('input[type=checkbox]').check();
  }
  await sleep(300);
}

async function publicViews(browser, width) {
  const ctx = await browser.newContext({ viewport: { width, height: 900 }, locale: 'ca-ES' });
  const page = await ctx.newPage();
  await check('Inici', width, page, () => go(page, '/'));
  await check('Serveis', width, page, () => go(page, '/serveis'));
  await check('Contacte', width, page, () => go(page, '/contacte'));
  await check('Contacte (amb errors)', width, page, () => fillContact(page, { invalid: true }));
  await check('Contacte (omplert)', width, page, () => fillContact(page));
  await check('Cita previa (buit)', width, page, () => go(page, '/cita-previa'));
  await check('Cita previa (omplert)', width, page, () => fillAppointment(page));
  await check('Politica de privacitat', width, page, () => go(page, '/privacitat'));
  await check('Acces intern', width, page, () => go(page, '/acces'));
  await ctx.close();
}

async function panelViews(browser, width) {
  const ctx = await browser.newContext({ viewport: { width, height: 900 }, locale: 'ca-ES' });
  const page = await ctx.newPage();
  await go(page, '/acces');
  await page.locator('#email').fill(EMAIL);
  await page.locator('#password').fill(PASS);
  await page.getByRole('button', { name: 'Entra' }).click();
  await page.waitForURL(/\/admin/, { timeout: 15000 });
  await ready(page);
  await check('Panel: cites', width, page, () => go(page, '/admin'));
  await check('Panel: clients', width, page, () => go(page, '/admin/clients'));
  await check('Panel: fitxa de client', width, page, async () => {
    await go(page, '/admin/clients');
    await page.getByRole('button', { name: /Obre la fitxa/ }).first().click();
    await sleep(800);
  });
  await check('Panel: formularis de contacte', width, page, () => go(page, '/admin/formularis'));
  await check('Panel: nova cita (client existent)', width, page, async () => {
    await go(page, '/admin/cites/nova');
    await page.locator('#c-client').selectOption({ index: 1 });
    await sleep(300);
  });
  await check('Panel: nova cita (client i vehicle nous)', width, page, async () => {
    await go(page, '/admin/cites/nova');
    await page.getByLabel('Client nou').check();
    await sleep(300);
  });
  await check('Panel: nova cita (amb errors)', width, page, async () => {
    await go(page, '/admin/cites/nova');
    await page.getByLabel('Client nou').check();
    await page.getByRole('button', { name: 'Crea la cita' }).click();
    await sleep(300);
  });
  await check('Panel: nou client', width, page, () => go(page, '/admin/clients/nou'));
  await check('Panel: pressupost amb client nou', width, page, async () => {
    await go(page, '/admin/pressupostos/nou');
    await page.getByLabel('Client nou').check();
    await sleep(300);
  });
  await check('Panel: llistat de pressupostos', width, page, () => go(page, '/admin/pressupostos'));
  await check('Panel: formulari de pressupost', width, page, () => go(page, '/admin/pressupostos/nou'));
  await check('Panel: detall de pressupost', width, page, async () => {
    await go(page, '/admin/pressupostos');
    await page.getByRole('link', { name: /Obre el pressupost/ }).first().click();
    await ready(page);
  });
  await check('Panel: serveis', width, page, () => go(page, '/admin/serveis'));
  await check('Panel: nou servei', width, page, async () => {
    await go(page, '/admin/serveis');
    await page.getByRole('button', { name: 'Nou servei', exact: true }).click();
    await sleep(300);
  });
  await check('Panel: nou servei (amb errors)', width, page, async () => {
    await go(page, '/admin/serveis');
    await page.getByRole('button', { name: 'Nou servei', exact: true }).click();
    await page.getByRole('button', { name: 'Desa', exact: true }).click();
    await sleep(500);
  });
  await check('Panel: edita servei', width, page, async () => {
    await go(page, '/admin/serveis');
    await page.getByRole('button', { name: 'Edita', exact: true }).first().click();
    await sleep(300);
  });
  await check('Panel: comptes', width, page, () => go(page, '/admin/comptes'));
  await check('Panel: nou compte', width, page, async () => {
    await go(page, '/admin/comptes');
    await page.getByRole('button', { name: 'Nou compte', exact: true }).click();
    await sleep(300);
  });
  await check('Panel: nou compte (amb errors)', width, page, async () => {
    await go(page, '/admin/comptes');
    await page.getByRole('button', { name: 'Nou compte', exact: true }).click();
    await page.getByRole('button', { name: 'Desa', exact: true }).click();
    await sleep(500);
  });
  await check('Panel: edita compte', width, page, async () => {
    await go(page, '/admin/comptes');
    await page.getByRole('button', { name: 'Edita', exact: true }).first().click();
    await sleep(300);
  });
  await ctx.close();
}

const browser = await launch();
console.log(`axe-core ${axeVersion} · ${BASE} · etiquetes: ${TAGS.join(', ')}\n`);
for (const w of WIDTHS) await publicViews(browser, w);
if (EMAIL && PASS) {
  for (const w of WIDTHS) {
    try { await panelViews(browser, w); }
    catch (e) { console.log(`FALLA ${w} px  Panell: ${String(e.message).split('\n')[0]}`); }
  }
} else {
  console.log('\n(Sense ADMIN_EMAIL i ADMIN_PASSWORD no s\'analitza el panell.)');
}
await browser.close();

const total = results.reduce((s, r) => s + (r.violacions?.length ?? 0), 0);
const errors = results.filter((r) => r.error).length;
console.log(`\nVistes analitzades: ${results.length - errors} · amb error d'execucio: ${errors} · violacions totals: ${total}`);

mkdirSync('resultats', { recursive: true });
const stamp = new Date().toISOString().slice(0, 16).replace(/[:T]/g, '-');
writeFileSync(`resultats/axe-${stamp}.json`, JSON.stringify({ axe: axeVersion, base: BASE, etiquetes: TAGS, resultats: results }, null, 2));
console.log(`Resultat desat a resultats/axe-${stamp}.json`);
