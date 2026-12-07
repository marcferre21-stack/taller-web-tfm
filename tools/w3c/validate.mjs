// Validacio W3C de l'HTML (Nu Html Checker) i del CSS (Jigsaw) de les pagines publiques de la beta.
// Els validadors del W3C descarreguen la pagina ells mateixos des d'internet: aqui nomes se'ls
// demana el resultat. Cal Node 18 o superior; no cal instal·lar res.
import { mkdirSync, writeFileSync } from 'node:fs';

const BASE = (process.env.BASE_URL || 'https://tallermarcferre.duckdns.org').replace(/\/$/, '');
const PAGES = [
  ['Inici', '/'],
  ['Serveis', '/serveis'],
  ['Cita previa', '/cita-previa'],
  ['Contacte', '/contacte'],
  ['Privacitat', '/privacitat'],
];
const UA = 'Mozilla/5.0 (validacio TFM taller; contacte: marcferre21 UOC)';
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

// Els validadors limiten les peticions (HTTP 429): s'espera i es torna a provar.
async function get(api) {
  for (let i = 0; i < 5; i++) {
    const res = await fetch(api, { headers: { 'User-Agent': UA } });
    if (res.status !== 429) return res;
    await sleep(15000 * (i + 1));
  }
  throw new Error('HTTP 429 (massa peticions)');
}

async function html(url) {
  const api = `https://validator.w3.org/nu/?doc=${encodeURIComponent(url)}&out=json`;
  const res = await get(api);
  if (!res.ok) throw new Error(`HTTP ${res.status}`);
  const j = await res.json();
  const msgs = j.messages ?? [];
  return {
    errors: msgs.filter((m) => m.type === 'error').map((m) => `l.${m.lastLine ?? '?'}: ${m.message}`),
    warnings: msgs.filter((m) => m.type === 'info' && m.subType === 'warning').map((m) => `l.${m.lastLine ?? '?'}: ${m.message}`),
  };
}

async function css(url) {
  const api = 'https://jigsaw.w3.org/css-validator/validator?profile=css3svg&usermedium=all&warning=1&lang=en&output=soap12&uri=' + encodeURIComponent(url);
  const res = await get(api);
  if (!res.ok) throw new Error(`HTTP ${res.status}`);
  const x = await res.text();
  const count = (tag) => Number((x.match(new RegExp(`<m:${tag}>(\\d+)</m:${tag}>`)) || [])[1] ?? NaN);
  const blocks = (tag) =>
    [...x.matchAll(new RegExp(`<m:${tag}>([\\s\\S]*?)</m:${tag}>`, 'g'))]
      .map((m) => m[1])
      .filter((b) => b.includes('<m:message>'))
      .map((b) => {
        const g = (t) => ((b.match(new RegExp(`<m:${t}>([\\s\\S]*?)</m:${t}>`)) || [])[1] ?? '').replace(/\s+/g, ' ').trim();
        return `l.${g('line')} ${g('context')}: ${g('message')}`;
      });
  return { nErrors: count('errorcount'), nWarnings: count('warningcount'), errors: blocks('error'), warnings: blocks('warning') };
}

console.log(`Validacio W3C · ${BASE}\n`);
const out = [];
const args = process.argv.slice(2);
// --css: nomes valida el CSS; --html: nomes valida l'HTML (si el validador del CSS et limita, repeteix-ho mes tard)
const onlyCss = args.includes('--css');
const onlyHtml = args.includes('--html');
const only = args.filter((x) => !x.startsWith('--')).map((x) => x.toLowerCase());
for (const [name, path] of PAGES.filter(([n]) => only.length === 0 || only.includes(n.toLowerCase()))) {
  const url = BASE + path;
  const row = { pagina: name, url };
  row.html = { errors: [], warnings: [] };
  row.css = { nErrors: 0, nWarnings: 0, errors: [], warnings: [] };
  if (!onlyCss) {
    try { row.html = await html(url); } catch (e) { row.html = { error: e.message }; }
    await sleep(6000);
  }
  if (!onlyHtml) {
    try { row.css = await css(url); } catch (e) { row.css = { error: e.message }; }
    await sleep(6000);
  }
  out.push(row);
  const h = onlyCss ? '(no validat)' : row.html.error ? `error: ${row.html.error}` : `${row.html.errors.length} errors, ${row.html.warnings.length} avisos`;
  const c = onlyHtml ? '(no validat)' : row.css.error ? `error: ${row.css.error}` : `${row.css.nErrors} errors, ${row.css.nWarnings} avisos`;
  console.log(`${name.padEnd(12)} HTML: ${h.padEnd(28)} CSS: ${c}`);
  for (const m of row.html.errors ?? []) console.log(`    HTML error  ${m.slice(0, 200)}`);
  for (const m of row.html.warnings ?? []) console.log(`    HTML avis   ${m.slice(0, 200)}`);
  for (const m of row.css.errors ?? []) console.log(`    CSS error   ${m.slice(0, 200)}`);
  for (const m of (row.css.warnings ?? []).slice(0, 5)) console.log(`    CSS avis    ${m.slice(0, 200)}`);
}
mkdirSync('resultats', { recursive: true });
const stamp = new Date().toISOString().slice(0, 16).replace(/[:T]/g, '-');
writeFileSync(`resultats/w3c-${stamp}${only.length ? '-' + only.join('_') : ''}.json`, JSON.stringify(out, null, 2));
console.log(`\nResultat desat a resultats/w3c-${stamp}.json`);
