/**
 * Fotografies dels serveis. De moment està buit: cada targeta mostra un espai reservat.
 * Per afegir-ne una: copia la imatge a `frontend/public/img/serveis/` i afegeix aquí
 * una entrada amb el `slug` del servei, per exemple:
 *
 *   'pneumatics': { src: '/img/serveis/pneumatics.jpg', alt: 'Canvi de pneumàtics a un cotxe elevat' },
 *
 * L'`alt` ha de descriure la imatge (no repetir el nom del servei).
 */
export interface ServicePhoto {
  src: string;
  alt: string;
}

export const SERVICE_PHOTOS: Record<string, ServicePhoto> = {};
