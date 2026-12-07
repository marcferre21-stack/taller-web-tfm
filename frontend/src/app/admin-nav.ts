import { Component, input } from '@angular/core';
import { RouterLink } from '@angular/router';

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
    </nav>
  `,
  styles: `
    .subnav { display: flex; flex-wrap: wrap; gap: 1rem; margin: 1rem 0; }
    a { padding: .4rem .2rem; font-weight: 600; }
    a.active { text-decoration: underline; text-underline-offset: 4px; }
  `,
})
export class AdminNav {
  readonly current = input.required<'cites' | 'clients' | 'pressupostos' | 'formularis'>();
}
