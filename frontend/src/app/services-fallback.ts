import { Service } from './models';

/**
 * Catàleg de serveis de reserva. Només s'usa si l'API no respon (per exemple
 * durant la compilació o en una avaria), perquè la web pública continuï
 * mostrant els serveis. La font de veritat és la base de dades.
 */
export const SERVICES_FALLBACK: Service[] = [
  { id: 1, slug: 'pneumatics', name: 'Pneumàtics', description: 'Canvi, equilibrat i alineació de pneumàtics per a cotxes i motos.', vehicle_types: ['cotxe', 'moto'], duration_minutes: 60 },
  { id: 2, slug: 'revisio-manteniment', name: 'Revisió i manteniment', description: 'Canvi d\'oli i filtres, frens, líquids i revisió general segons el quilometratge.', vehicle_types: ['cotxe', 'moto'], duration_minutes: 90 },
  { id: 3, slug: 'revisio-pre-itv', name: 'Revisió prèvia a la ITV', description: 'Comprovació dels punts que s\'inspeccionen a la ITV abans de passar-la.', vehicle_types: ['cotxe', 'moto'], duration_minutes: 45 },
  { id: 4, slug: 'reparacio', name: 'Reparació mecànica', description: 'Diagnosi i reparació d\'avaries. Sempre amb pressupost previ.', vehicle_types: ['cotxe', 'moto'], duration_minutes: 120 },
];
