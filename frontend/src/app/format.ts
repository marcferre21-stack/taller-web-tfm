const eurFormat = new Intl.NumberFormat('ca-ES', { style: 'currency', currency: 'EUR' });

/** Import en euros amb format català: 1.234,50 €. */
export function eur(n: number): string {
  return eurFormat.format(n);
}

/** "2026-11-21" → "21/11/2026". */
export function dateCa(iso: string): string {
  const [y, m, d] = iso.split('-');
  return `${d}/${m}/${y}`;
}

const longDateFormat = new Intl.DateTimeFormat('ca-ES', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

/** "2026-11-21" → "dissabte, 21 de novembre de 2026" (sempre en català, sigui quin sigui l'idioma del navegador). */
export function dateLongCa(iso: string): string {
  return longDateFormat.format(new Date(`${iso}T12:00:00`));
}
