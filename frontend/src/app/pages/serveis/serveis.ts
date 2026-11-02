import { Component, inject } from '@angular/core';
import { AsyncPipe } from '@angular/common';
import { RouterLink } from '@angular/router';
import { ApiService } from '../../api.service';

@Component({
  selector: 'app-serveis',
  imports: [AsyncPipe, RouterLink],
  templateUrl: './serveis.html',
})
export class Serveis {
  protected readonly services$ = inject(ApiService).getServices();
}
