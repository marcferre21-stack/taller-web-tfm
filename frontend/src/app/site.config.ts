/**
 * Dades del negoci. Són valors fictícies mentre no es tinguin les dades reals
 * del taller; només s'han de canviar aquí perquè es reflecteixin a tota la web.
 */
export const SITE = {
  name: 'Taller Mecànic',
  tagline: 'Cotxes i motos: pneumàtics, revisions i reparació',
  phone: '000 000 000',
  email: 'info@taller.example',
  address: 'Carrer del Taller, 1, 00000 Població',
  hours: [
    { days: 'Dilluns a divendres', time: '8:30 – 13:00 i 15:00 – 18:30' },
    { days: 'Dissabte i diumenge', time: 'Tancat' },
  ],
} as const;

/**
 * Regles de reserva que el calendari públic ha de reflectir. El backend les valida igualment
 * (backend/config/taller.php): si es canvien, cal canviar-les als dos llocs.
 * 12 dies naturals d'antelació: els 12 dies següents a avui queden bloquejats i
 * la primera data reservable és la del dia 13.
 */
export const BOOKING = {
  blockedDaysAhead: 12,
  minDaysAhead: 13,
  maxDaysAhead: 60,
} as const;
