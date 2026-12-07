import { HttpErrorResponse } from '@angular/common/http';
import { Component, computed, inject, signal, viewChild } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AdminNav } from '../../admin-nav';
import { ApiService } from '../../api.service';
import { AuthService } from '../../auth.service';
import { ClientVehiclePicker } from '../../client-vehicle-picker/client-vehicle-picker';
import { dateCa } from '../../format';
import { AdminAppointment, Customer, Service, Slot, ValidationErrors } from '../../models';
import { BOOKING } from '../../site.config';

/** Data local en format AAAA-MM-DD (toISOString usaria UTC i podria canviar el dia). */
function isoDate(offsetDays: number): string {
  const d = new Date();
  d.setDate(d.getDate() + offsetDays);
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

/** El personal crea una cita (per telèfon o en persona) per a un client existent o nou. */
@Component({
  selector: 'app-admin-cita-nova',
  imports: [FormsModule, AdminNav, RouterLink, ClientVehiclePicker],
  templateUrl: './admin-cita-nova.html',
  styleUrl: './admin-cita-nova.scss',
})
export class AdminCitaNova {
  private readonly api = inject(ApiService);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute);

  private readonly picker = viewChild(ClientVehiclePicker);

  protected readonly customers = signal<Customer[] | null>(null);
  protected readonly services = signal<Service[]>([]);
  protected readonly slots = signal<Slot[] | null>(null);
  protected readonly loadingSlots = signal(false);
  protected readonly saving = signal(false);
  protected readonly errors = signal<string[]>([]);
  protected readonly created = signal<AdminAppointment | null>(null);
  protected readonly initialCustomerId = signal<number | null>(null);

  protected readonly availableSlots = computed(() => (this.slots() ?? []).filter((s) => s.available));
  protected readonly minDate = isoDate(0);
  protected readonly maxDate = isoDate(BOOKING.maxDaysAhead);
  protected readonly dateCa = dateCa;

  protected serviceId = 0;
  protected date = '';
  protected time = '';
  protected status: 'pending' | 'confirmed' = 'confirmed';
  protected notes = '';
  protected notify = true;

  constructor() {
    this.api.getServices().subscribe((list) => this.services.set(list));
    this.api.getCustomers('').subscribe({
      next: (list) => {
        this.customers.set(list);
        const preselected = Number(this.route.snapshot.queryParamMap.get('client'));
        if (preselected && list.some((c) => c.id === preselected)) this.initialCustomerId.set(preselected);
      },
      error: (err: HttpErrorResponse) => this.handleError(err, "No s'han pogut carregar els clients."),
    });
  }

  /** Quan canvia el servei o la data es tornen a consultar les franges lliures. */
  protected loadSlots(): void {
    this.time = '';
    this.slots.set(null);
    if (!this.date || !this.serviceId) return;

    this.loadingSlots.set(true);
    this.api.getStaffAvailability(this.date, Number(this.serviceId)).subscribe({
      next: (res) => { this.slots.set(res.slots); this.loadingSlots.set(false); },
      error: (err: HttpErrorResponse) => {
        this.slots.set([]);
        this.loadingSlots.set(false);
        this.handleError(err, "No s'ha pogut consultar la disponibilitat.");
      },
    });
  }

  protected save(): void {
    this.errors.set([]);

    const who = this.picker()?.getValue();
    const missing: string[] = [];
    if (!who) missing.push('Cal triar o crear el client i el vehicle (revisa els camps marcats).');
    if (!this.serviceId) missing.push('Cal triar un servei.');
    if (!this.date) missing.push('Cal triar una data.');
    else if (!this.time) missing.push('Cal triar una hora.');
    if (missing.length || !who) {
      this.errors.set(missing);
      return;
    }

    this.saving.set(true);
    this.api
      .createStaffAppointment({
        ...who,
        service_id: Number(this.serviceId),
        date: this.date,
        time: this.time,
        status: this.status,
        notes: this.notes.trim() || null,
        notify_customer: this.notify,
      })
      .subscribe({
        next: (a) => { this.saving.set(false); this.created.set(a); },
        error: (err: HttpErrorResponse) => {
          this.saving.set(false);
          if (err.status === 422 && (err.error as ValidationErrors).errors?.['time']) this.loadSlots();
          this.handleError(err, "No s'ha pogut desar la cita.");
        },
      });
  }

  /** Torna a començar amb el formulari buit. */
  protected another(): void {
    this.created.set(null);
    this.serviceId = 0;
    this.date = '';
    this.time = '';
    this.status = 'confirmed';
    this.notes = '';
    this.notify = true;
    this.slots.set(null);
    this.errors.set([]);
    this.initialCustomerId.set(null);
  }

  private handleError(err: HttpErrorResponse, fallback: string): void {
    if (err.status === 401 || err.status === 403) {
      this.auth.clear();
      this.router.navigate(['/acces']);
    } else if (err.status === 422) {
      const v = err.error as ValidationErrors;
      const list = Object.values(v.errors ?? {}).flat();
      this.errors.set(list.length ? list : [v.message ?? fallback]);
    } else {
      this.errors.set([fallback]);
    }
  }
}
