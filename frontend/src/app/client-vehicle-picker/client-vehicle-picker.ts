import { Component, computed, effect, input, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ClientVehicleSelection, Customer, VehicleType } from '../models';

const PLATE = /^[A-Za-z0-9][A-Za-z0-9 -]{2,11}$/;
const PHONE = /^[0-9 +]{9,20}$/;
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/**
 * Tria el client i el vehicle d'una cita o d'un pressupost: entre els existents o creant-ne
 * de nous (en triar «nou» s'obren els camps). El component pare crida `getValue()` en desar:
 * retorna la selecció, o `null` (i mostra els errors) si falta alguna dada.
 */
@Component({
  selector: 'app-client-vehicle-picker',
  imports: [FormsModule],
  templateUrl: './client-vehicle-picker.html',
  styleUrl: './client-vehicle-picker.scss',
})
export class ClientVehiclePicker {
  /** Clients existents (amb els seus vehicles). */
  readonly customers = input.required<Customer[]>();
  /** Prefix dels identificadors, perquè siguin únics si n'hi ha més d'un a la pàgina. */
  readonly idPrefix = input('cv');
  /** Selecció inicial (p. ex. en editar un pressupost o venir d'una fitxa de client). */
  readonly initialCustomerId = input<number | null>(null);
  readonly initialVehicleId = input<number | null>(null);

  protected readonly customerMode = signal<'existing' | 'new'>('existing');
  protected readonly vehicleModeChoice = signal<'existing' | 'new'>('existing');
  protected readonly customerId = signal<number | null>(null);
  protected readonly vehicleId = signal<number | null>(null);
  protected readonly submitted = signal(false);

  protected nc = { name: '', email: '', phone: '' };
  protected nv: { type: VehicleType; plate: string; model: string } = { type: 'cotxe', plate: '', model: '' };

  protected readonly vehicles = computed(() => this.customers().find((c) => c.id === this.customerId())?.vehicles ?? []);

  /** Un client nou, o un client existent sense vehicles, només pot tenir un vehicle nou. */
  protected readonly vehicleMode = computed<'existing' | 'new'>(() =>
    this.customerMode() === 'new' || this.vehicles().length === 0 ? 'new' : this.vehicleModeChoice(),
  );

  private applied = false;

  constructor() {
    // Aplica la selecció inicial un sol cop, quan ja hi ha la llista de clients.
    effect(() => {
      const id = this.initialCustomerId();
      const customer = id ? this.customers().find((c) => c.id === id) : undefined;
      if (this.applied || !customer) return;
      this.applied = true;
      this.customerId.set(customer.id);
      const wanted = this.initialVehicleId();
      this.vehicleId.set(customer.vehicles.find((v) => v.id === wanted)?.id ?? customer.vehicles[0]?.id ?? null);
    });
  }

  protected setCustomerMode(mode: 'existing' | 'new'): void {
    this.customerMode.set(mode);
    this.submitted.set(false);
  }

  protected setVehicleMode(mode: 'existing' | 'new'): void {
    this.vehicleModeChoice.set(mode);
    this.submitted.set(false);
  }

  protected onCustomerChange(id: number | null): void {
    this.customerId.set(id);
    this.vehicleId.set(this.customers().find((c) => c.id === id)?.vehicles[0]?.id ?? null);
    this.vehicleModeChoice.set('existing');
  }

  /** Missatge d'error d'un camp (només després d'intentar desar). */
  protected err(field: 'customer' | 'name' | 'email' | 'phone' | 'vehicle' | 'plate'): string | null {
    if (!this.submitted()) return null;
    switch (field) {
      case 'customer': return this.customerId() ? null : 'Tria un client.';
      case 'name': return this.nc.name.trim().length >= 2 ? null : 'Indica el nom del client.';
      case 'email': return EMAIL.test(this.nc.email.trim()) ? null : 'El correu electrònic no és vàlid.';
      case 'phone': return PHONE.test(this.nc.phone.trim()) ? null : 'El telèfon no és vàlid (9 xifres).';
      case 'vehicle': return this.vehicleId() ? null : 'Tria un vehicle.';
      case 'plate': return PLATE.test(this.nv.plate.trim()) ? null : 'La matrícula no té un format vàlid.';
    }
  }

  /** Valida i retorna la selecció, o `null` si hi ha errors (que queden visibles). */
  getValue(): ClientVehicleSelection | null {
    this.submitted.set(true);
    const selection: ClientVehicleSelection = {};
    let valid = true;

    if (this.customerMode() === 'new') {
      valid = !this.err('name') && !this.err('email') && !this.err('phone');
      selection.new_customer = { name: this.nc.name.trim(), email: this.nc.email.trim(), phone: this.nc.phone.trim() };
    } else {
      valid = !this.err('customer');
      if (this.customerId()) selection.customer_id = this.customerId()!;
    }

    if (this.vehicleMode() === 'new') {
      valid = valid && !this.err('plate');
      selection.new_vehicle = { type: this.nv.type, plate: this.nv.plate.trim(), model: this.nv.model.trim() || null };
    } else {
      valid = valid && !this.err('vehicle');
      if (this.vehicleId()) selection.vehicle_id = this.vehicleId()!;
    }

    return valid ? selection : null;
  }
}
