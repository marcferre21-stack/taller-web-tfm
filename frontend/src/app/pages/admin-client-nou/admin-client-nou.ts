import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AdminNav } from '../../admin-nav';
import { ApiService } from '../../api.service';
import { AuthService } from '../../auth.service';
import { Customer, NewCustomerRequest, ValidationErrors, VehicleType } from '../../models';

const PLATE = /^[A-Za-z0-9][A-Za-z0-9 -]{2,11}$/;
const PHONE = /^[0-9 +]{9,20}$/;
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/** Alta d'un client nou des del panell, amb un primer vehicle si es vol. */
@Component({
  selector: 'app-admin-client-nou',
  imports: [FormsModule, AdminNav, RouterLink],
  templateUrl: './admin-client-nou.html',
  styleUrl: './admin-client-nou.scss',
})
export class AdminClientNou {
  private readonly api = inject(ApiService);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  protected readonly saving = signal(false);
  protected readonly errors = signal<string[]>([]);
  protected readonly created = signal<Customer | null>(null);

  protected name = '';
  protected email = '';
  protected phone = '';
  protected withVehicle = true;
  protected vehicle: { type: VehicleType; plate: string; model: string } = { type: 'cotxe', plate: '', model: '' };

  protected save(): void {
    const problems: string[] = [];
    if (this.name.trim().length < 2) problems.push('Indica el nom del client.');
    if (!EMAIL.test(this.email.trim())) problems.push('El correu electrònic no és vàlid.');
    if (!PHONE.test(this.phone.trim())) problems.push('El telèfon no és vàlid (9 xifres).');
    if (this.withVehicle && !PLATE.test(this.vehicle.plate.trim())) problems.push('La matrícula no té un format vàlid.');
    this.errors.set(problems);
    if (problems.length) return;

    const body: NewCustomerRequest = { name: this.name.trim(), email: this.email.trim(), phone: this.phone.trim() };
    if (this.withVehicle) {
      body.vehicle = { type: this.vehicle.type, plate: this.vehicle.plate.trim(), model: this.vehicle.model.trim() || null };
    }

    this.saving.set(true);
    this.api.createCustomer(body).subscribe({
      next: (c) => { this.saving.set(false); this.created.set(c); },
      error: (err: HttpErrorResponse) => {
        this.saving.set(false);
        if (err.status === 401 || err.status === 403) {
          this.auth.clear();
          this.router.navigate(['/acces']);
        } else if (err.status === 422) {
          const v = err.error as ValidationErrors;
          const list = Object.values(v.errors ?? {}).flat();
          this.errors.set(list.length ? list : [v.message]);
        } else {
          this.errors.set(["No s'ha pogut desar el client."]);
        }
      },
    });
  }

  protected another(): void {
    this.created.set(null);
    this.errors.set([]);
    this.name = this.email = this.phone = '';
    this.withVehicle = true;
    this.vehicle = { type: 'cotxe', plate: '', model: '' };
  }
}
