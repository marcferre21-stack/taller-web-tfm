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
