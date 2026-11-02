import { Routes } from '@angular/router';
import { adminGuard } from './admin.guard';

export const routes: Routes = [
  {
    path: '',
    title: 'Taller mecànic de cotxes i motos',
    loadComponent: () => import('./pages/home/home').then((m) => m.Home),
  },
  {
    path: 'serveis',
    title: 'Serveis · Taller mecànic',
    loadComponent: () => import('./pages/serveis/serveis').then((m) => m.Serveis),
  },
  {
    path: 'cita-previa',
    title: 'Cita prèvia · Taller mecànic',
    loadComponent: () => import('./pages/cita-previa/cita-previa').then((m) => m.CitaPrevia),
  },
  {
    path: 'contacte',
    title: 'Contacte · Taller mecànic',
    loadComponent: () => import('./pages/contacte/contacte').then((m) => m.Contacte),
  },
  {
    path: 'acces',
    title: 'Accés intern · Taller mecànic',
    loadComponent: () => import('./pages/acces/acces').then((m) => m.Acces),
  },
  {
    path: 'admin',
    title: 'Cites · Administració',
    canActivate: [adminGuard],
    loadComponent: () => import('./pages/admin-cites/admin-cites').then((m) => m.AdminCites),
  },
  {
    path: '**',
    title: 'Pàgina no trobada · Taller mecànic',
    loadComponent: () => import('./pages/not-found/not-found').then((m) => m.NotFound),
  },
];
