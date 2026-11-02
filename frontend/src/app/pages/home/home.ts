import { Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { SITE } from '../../site.config';

@Component({
  selector: 'app-home',
  imports: [RouterLink],
  templateUrl: './home.html',
  styleUrl: './home.scss',
})
export class Home {
  protected readonly site = SITE;
}
