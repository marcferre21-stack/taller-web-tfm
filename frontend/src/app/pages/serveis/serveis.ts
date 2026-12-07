import { Component, inject } from '@angular/core';
import { AsyncPipe } from '@angular/common';
import { RouterLink } from '@angular/router';
import { ApiService } from '../../api.service';
import { SERVICE_PHOTOS, ServicePhoto } from '../../service-photos';

@Component({
  selector: 'app-serveis',
  imports: [AsyncPipe, RouterLink],
  templateUrl: './serveis.html',
  styleUrl: './serveis.scss',
})
export class Serveis {
  protected readonly services$ = inject(ApiService).getServices();

  protected photoFor(slug: string): ServicePhoto | null {
    return SERVICE_PHOTOS[slug] ?? null;
  }
}
