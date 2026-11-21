import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AdminNav } from '../../admin-nav';
import { ApiService } from '../../api.service';
import { AuthService } from '../../auth.service';
import { AppointmentStatus, Customer, CustomerDetail } from '../../models';

@Component({
  selector: 'app-admin-clients',
  imports: [FormsModule, AdminNav, RouterLink],
  templateUrl: './admin-clients.html',
  styleUrl: './admin-clients.scss',
})
export class AdminClients {
  private readonly api = inject(ApiService);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  protected readonly user = this.auth.user;
  protected readonly isAdmin = this.auth.isAdmin;
  protected readonly customers = signal<Customer[] | null>(null);
  protected readonly selected = signal<CustomerDetail | null>(null);
  protected readonly confirmingDelete = signal(false);
  protected readonly message = signal<string | null>(null);
  protected readonly error = signal<string | null>(null);

  protected q = '';

  protected readonly statusLabels: Record<AppointmentStatus, string> = {
    pending: 'Pendent',
    confirmed: 'Confirmada',
    cancelled: 'Cancel·lada',
    done: 'Feta',
  };

  constructor() {
    this.load();
  }

  protected load(): void {
    this.error.set(null);
    this.api.getCustomers(this.q).subscribe({
      next: (list) => this.customers.set(list),
      error: (err: HttpErrorResponse) => this.handleError(err, "No s'han pogut carregar els clients."),
    });
  }

  protected clear(): void {
    this.q = '';
    this.load();
  }

  protected open(c: Customer): void {
    this.message.set(null);
    this.confirmingDelete.set(false);
    this.api.getCustomer(c.id).subscribe({
      next: (d) => this.selected.set(d),
      error: (err: HttpErrorResponse) => this.handleError(err, "No s'ha pogut carregar la fitxa."),
    });
  }

  protected close(): void {
    this.selected.set(null);
    this.confirmingDelete.set(false);
  }

  protected remove(): void {
    const c = this.selected();
    if (!c) return;
    this.api.deleteCustomer(c.id).subscribe({
      next: () => {
        this.message.set(`S'han esborrat les dades de ${c.name} (vehicles i cites inclosos).`);
        this.close();
        this.load();
      },
      error: (err: HttpErrorResponse) => this.handleError(err, "No s'ha pogut esborrar el client."),
    });
  }

  protected formatDate(iso: string): string {
    const [y, m, d] = iso.split('-');
    return `${d}/${m}/${y}`;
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
