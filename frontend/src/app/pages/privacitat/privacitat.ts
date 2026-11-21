import { Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { SITE } from '../../site.config';

@Component({
  selector: 'app-privacitat',
  imports: [RouterLink],
  templateUrl: './privacitat.html',
  styleUrl: './privacitat.scss',
})
export class Privacitat {
  protected readonly site = SITE;
}
