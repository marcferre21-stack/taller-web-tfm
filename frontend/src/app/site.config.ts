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
