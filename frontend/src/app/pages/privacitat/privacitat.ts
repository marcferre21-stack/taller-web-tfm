import { Component } from '@angular/core';
import { SITE } from '../../site.config';

@Component({
  selector: 'app-privacitat',
  templateUrl: './privacitat.html',
  styleUrl: './privacitat.scss',
})
export class Privacitat {
  protected readonly site = SITE;
}
