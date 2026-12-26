import { Routes } from '@angular/router';
import { adminGuard, adminOnlyGuard } from './admin.guard';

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
    path: 'privacitat',
    title: 'Política de privacitat · Taller mecànic',
    loadComponent: () => import('./pages/privacitat/privacitat').then((m) => m.Privacitat),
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
    path: 'admin/cites/nova',
    title: 'Nova cita · Administració',
    canActivate: [adminGuard],
    loadComponent: () => import('./pages/admin-cita-nova/admin-cita-nova').then((m) => m.AdminCitaNova),
  },
  {
    path: 'admin/clients/nou',
    title: 'Nou client · Administració',
    canActivate: [adminGuard],
    loadComponent: () => import('./pages/admin-client-nou/admin-client-nou').then((m) => m.AdminClientNou),
  },
  {
    path: 'admin/formularis',
    title: 'Formularis · Administració',
    canActivate: [adminGuard],
    loadComponent: () => import('./pages/admin-formularis/admin-formularis').then((m) => m.AdminFormularis),
  },
  {
    path: 'admin/serveis',
    title: 'Serveis · Administració',
    canActivate: [adminOnlyGuard],
    loadComponent: () => import('./pages/admin-serveis/admin-serveis').then((m) => m.AdminServeis),
  },
  {
    path: 'admin/comptes',
    title: 'Comptes · Administració',
    canActivate: [adminOnlyGuard],
    loadComponent: () => import('./pages/admin-comptes/admin-comptes').then((m) => m.AdminComptes),
  },
  {
    path: 'admin/clients',
    title: 'Clients · Administració',
    canActivate: [adminGuard],
    loadComponent: () => import('./pages/admin-clients/admin-clients').then((m) => m.AdminClients),
  },
  {
    path: 'admin/pressupostos',
    title: 'Pressupostos · Administració',
    canActivate: [adminGuard],
    loadComponent: () => import('./pages/admin-pressupostos/admin-pressupostos').then((m) => m.AdminPressupostos),
  },
  {
    path: 'admin/pressupostos/nou',
    title: 'Nou pressupost · Administració',
    canActivate: [adminGuard],
    loadComponent: () => import('./pages/admin-pressupost-form/admin-pressupost-form').then((m) => m.AdminPressupostForm),
  },
  {
    path: 'admin/pressupostos/:id/edita',
    title: 'Edita el pressupost · Administració',
    canActivate: [adminGuard],
    loadComponent: () => import('./pages/admin-pressupost-form/admin-pressupost-form').then((m) => m.AdminPressupostForm),
  },
  {
    path: 'admin/pressupostos/:id',
    title: 'Pressupost · Administració',
    canActivate: [adminGuard],
    loadComponent: () => import('./pages/admin-pressupost/admin-pressupost').then((m) => m.AdminPressupost),
  },
  {
    path: '**',
    title: 'Pàgina no trobada · Taller mecànic',
    loadComponent: () => import('./pages/not-found/not-found').then((m) => m.NotFound),
  },
];
