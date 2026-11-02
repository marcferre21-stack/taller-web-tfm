import { Component } from '@angular/core';
import { RouterLink } from '@angular/router';

@Component({
  selector: 'app-not-found',
  imports: [RouterLink],
  template: `
    <div class="container">
      <h1>Pàgina no trobada</h1>
      <p>La pàgina que busques no existeix o s'ha mogut.</p>
      <p><a routerLink="/" class="btn">Torna a l'inici</a></p>
    </div>
  `,
})
export class NotFound {}
