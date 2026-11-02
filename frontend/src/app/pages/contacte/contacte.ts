import { Component } from '@angular/core';
import { SITE } from '../../site.config';

@Component({
  selector: 'app-contacte',
  templateUrl: './contacte.html',
})
export class Contacte {
  protected readonly site = SITE;
}
