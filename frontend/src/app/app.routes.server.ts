import { RenderMode, ServerRoute } from '@angular/ssr';

/**
 * Renderitzat al servidor per a la part pública (SEO). Les pàgines que depenen
 * de l'API en temps real es renderitzen a cada petició; les estàtiques es
 * generen en compilar.
 */
export const serverRoutes: ServerRoute[] = [
  { path: '', renderMode: RenderMode.Prerender },
  { path: 'contacte', renderMode: RenderMode.Prerender },
  { path: 'privacitat', renderMode: RenderMode.Prerender },
  { path: 'serveis', renderMode: RenderMode.Server },
  { path: 'cita-previa', renderMode: RenderMode.Client },
  { path: 'acces', renderMode: RenderMode.Client },
  { path: 'admin', renderMode: RenderMode.Client },
  { path: 'admin/**', renderMode: RenderMode.Client },
  { path: '**', renderMode: RenderMode.Server },
];
