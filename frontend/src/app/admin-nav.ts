import { Component, inject, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { AuthService } from './auth.service';

/** Menú de seccions del panell d'administració. */
@Component({
  selector: 'app-admin-nav',
  imports: [RouterLink],
  template: `
    <nav class="subnav no-print" aria-label="Seccions d'administració">
      <a routerLink="/admin" [class.active]="current() === 'cites'" [attr.aria-current]="current() === 'cites' ? 'page' : null">Cites</a>
      <a routerLink="/admin/clients" [class.active]="current() === 'clients'" [attr.aria-current]="current() === 'clients' ? 'page' : null">Clients</a>
      <a routerLink="/admin/pressupostos" [class.active]="current() === 'pressupostos'" [attr.aria-current]="current() === 'pressupostos' ? 'page' : null">Pressupostos</a>
      <a routerLink="/admin/formularis" [class.active]="current() === 'formularis'" [attr.aria-current]="current() === 'formularis' ? 'page' : null">Formularis</a>
      @if (auth.isAdmin()) {
        <a routerLink="/admin/serveis" [class.active]="current() === 'serveis'" [attr.aria-current]="current() === 'serveis' ? 'page' : null">Serveis</a>
        <a routerLink="/admin/comptes" [class.active]="current() === 'comptes'" [attr.aria-current]="current() === 'comptes' ? 'page' : null">Comptes</a>
      }
    </nav>
  `,
  styles: `
    .subnav { display: flex; flex-wrap: wrap; gap: 1rem; margin: 1rem 0; }
    a { padding: .4rem .2rem; font-weight: 600; }
    a.active { text-decoration: underline; text-underline-offset: 4px; }
  `,
})
export class AdminNav {
  protected readonly auth = inject(AuthService);
  readonly current = input.required<'cites' | 'clients' | 'pressupostos' | 'formularis' | 'serveis' | 'comptes'>();
}
