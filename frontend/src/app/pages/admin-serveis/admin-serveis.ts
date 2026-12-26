import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { AdminNav } from '../../admin-nav';
import { ApiService } from '../../api.service';
import { AuthService } from '../../auth.service';
import { AdminService, ServiceInput, ValidationErrors, VehicleType } from '../../models';

/** Catàleg de serveis: l'administrador n'afegeix, edita, desactiva i esborra (si no tenen cites). */
@Component({
  selector: 'app-admin-serveis',
  imports: [FormsModule, AdminNav],
  templateUrl: './admin-serveis.html',
  styleUrl: './admin-serveis.scss',
})
export class AdminServeis {
  private readonly api = inject(ApiService);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  protected readonly user = this.auth.user;
  protected readonly services = signal<AdminService[] | null>(null);
  /** Servei que s'està editant, 'new' si se'n crea un de nou, o null si el formulari és tancat. */
  protected readonly editing = signal<AdminService | 'new' | null>(null);
  protected readonly saving = signal(false);
  protected readonly errors = signal<string[]>([]);
  protected readonly info = signal<string | null>(null);
  protected readonly error = signal<string | null>(null);
  protected readonly confirmingDelete = signal<number | null>(null);

  // Camps del formulari.
  protected name = '';
  protected description = '';
  protected duration: number | null = 60;
  protected cotxe = true;
  protected moto = true;
  protected active = true;

  constructor() {
    this.load();
  }

  protected load(): void {
    this.error.set(null);
    this.api.getAdminServices().subscribe({
      next: (list) => this.services.set(list),
      error: (err: HttpErrorResponse) => this.handleError(err, "No s'han pogut carregar els serveis."),
    });
  }

  protected typesLabel(s: AdminService): string {
    const hasCar = s.vehicle_types.includes('cotxe');
    const hasBike = s.vehicle_types.includes('moto');
    return hasCar && hasBike ? 'Cotxes i motos' : hasBike ? 'Només motos' : 'Només cotxes';
  }

  protected openNew(): void {
    this.name = this.description = '';
    this.duration = 60;
    this.cotxe = this.moto = this.active = true;
    this.begin('new');
  }

  protected openEdit(s: AdminService): void {
    this.name = s.name;
    this.description = s.description;
    this.duration = s.duration_minutes;
    this.cotxe = s.vehicle_types.includes('cotxe');
    this.moto = s.vehicle_types.includes('moto');
    this.active = s.active;
    this.begin(s);
  }

  private begin(target: AdminService | 'new'): void {
    this.info.set(null);
    this.error.set(null);
    this.errors.set([]);
    this.confirmingDelete.set(null);
    this.editing.set(target);
    // El títol del formulari rep el focus perquè qui fa servir teclat o lector de pantalla hi arribi.
    setTimeout(() => {
      if (typeof document !== 'undefined') document.getElementById('serveis-form-titol')?.focus();
    });
  }

  protected closeForm(): void {
    this.editing.set(null);
    this.errors.set([]);
  }

  private input(): ServiceInput | null {
    const problems: string[] = [];
    const types: VehicleType[] = [...(this.cotxe ? (['cotxe'] as const) : []), ...(this.moto ? (['moto'] as const) : [])];
    const minutes = Number(this.duration);
    if (this.name.trim().length < 2) problems.push('Indica el nom del servei.');
    if (this.description.trim().length < 10) problems.push('La descripció ha de tenir almenys 10 caràcters.');
    if (!Number.isInteger(minutes) || minutes < 15 || minutes > 480) problems.push("La durada ha d'estar entre 15 i 480 minuts.");
    if (types.length === 0) problems.push('Tria almenys un tipus de vehicle.');
    this.errors.set(problems);
    if (problems.length) return null;
    return {
      name: this.name.trim(),
      description: this.description.trim(),
      duration_minutes: minutes,
      vehicle_types: types,
      active: this.active,
    };
  }

  protected save(): void {
    const target = this.editing();
    const body = this.input();
    if (!target || !body) return;
    this.saving.set(true);
    const request = target === 'new' ? this.api.createService(body) : this.api.updateService(target.id, body);
    request.subscribe({
      next: (s) => {
        this.saving.set(false);
        this.editing.set(null);
        this.info.set(target === 'new' ? `S'ha creat el servei «${s.name}».` : `S'han desat els canvis de «${s.name}».`);
        this.load();
      },
      error: (err: HttpErrorResponse) => {
        this.saving.set(false);
        if (err.status === 422) {
          const v = err.error as ValidationErrors;
          const list = Object.values(v.errors ?? {}).flat();
          this.errors.set(list.length ? list : [v.message]);
        } else {
          this.handleError(err, "No s'ha pogut desar el servei.");
        }
      },
    });
  }

  /** Activa o desactiva un servei sense obrir el formulari. */
  protected toggle(s: AdminService): void {
    this.info.set(null);
    this.error.set(null);
    const body: ServiceInput = {
      name: s.name,
      description: s.description,
      duration_minutes: s.duration_minutes,
      vehicle_types: s.vehicle_types,
      active: !s.active,
    };
    this.api.updateService(s.id, body).subscribe({
      next: (u) => {
        this.info.set(u.active ? `«${u.name}» torna a sortir al web.` : `«${u.name}» ja no surt al web ni es pot reservar.`);
        this.load();
      },
      error: (err: HttpErrorResponse) => this.handleError(err, "No s'ha pogut canviar l'estat del servei."),
    });
  }

  protected remove(s: AdminService): void {
    this.api.deleteService(s.id).subscribe({
      next: () => {
        this.confirmingDelete.set(null);
        this.info.set(`S'ha esborrat el servei «${s.name}».`);
        this.load();
      },
      error: (err: HttpErrorResponse) => {
        this.confirmingDelete.set(null);
        if (err.status === 409) {
          this.error.set((err.error as { message?: string })?.message ?? 'Aquest servei té cites i no es pot esborrar.');
        } else {
          this.handleError(err, "No s'ha pogut esborrar el servei.");
        }
      },
    });
  }

  protected logout(): void {
    this.auth.logout();
    this.router.navigate(['/acces']);
  }

  private handleError(err: HttpErrorResponse, fallback: string): void {
    if (err.status === 401) {
      this.auth.clear();
      this.router.navigate(['/acces']);
    } else if (err.status === 403) {
      this.error.set('No tens permís per fer aquesta acció.');
    } else {
      this.error.set(fallback);
    }
  }
}
