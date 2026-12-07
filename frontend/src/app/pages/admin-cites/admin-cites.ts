import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AdminNav } from '../../admin-nav';
import { ApiService } from '../../api.service';
import { AuthService } from '../../auth.service';
import { AdminAppointment, AppointmentStatus } from '../../models';

@Component({
  selector: 'app-admin-cites',
  imports: [FormsModule, AdminNav, RouterLink],
  templateUrl: './admin-cites.html',
  styleUrl: './admin-cites.scss',
})
export class AdminCites {
  private readonly api = inject(ApiService);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  protected readonly user = this.auth.user;
  protected readonly appointments = signal<AdminAppointment[] | null>(null);
  protected readonly message = signal<string | null>(null);
  protected readonly error = signal<string | null>(null);

  protected date = '';
  protected status = '';

  protected readonly statusLabels: Record<AppointmentStatus, string> = {
    pending: 'Pendent',
    confirmed: 'Confirmada',
    cancelled: 'Cancel·lada',
    done: 'Feta',
  };
  protected readonly statusOptions = Object.entries(this.statusLabels) as [AppointmentStatus, string][];

  constructor() {
    this.load();
  }

  protected load(): void {
    this.error.set(null);
    this.api.getAdminAppointments({ date: this.date, status: this.status }).subscribe({
      next: (list) => this.appointments.set(list),
      error: (err: HttpErrorResponse) => this.handleError(err, "No s'han pogut carregar les cites."),
    });
  }

  protected clearFilters(): void {
    this.date = '';
    this.status = '';
    this.load();
  }

  protected change(a: AdminAppointment, status: AppointmentStatus): void {
    this.message.set(null);
    this.error.set(null);
    this.api.updateAppointmentStatus(a.id, status).subscribe({
      next: (updated) => {
        this.appointments.update((list) => (list ?? []).map((x) => (x.id === updated.id ? updated : x)));
        this.message.set(`La cita ${updated.reference} ara és «${this.statusLabels[updated.status]}».`);
      },
      error: (err: HttpErrorResponse) => this.handleError(err, "No s'ha pogut canviar l'estat."),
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
    if (err.status === 401 || err.status === 403) {
      this.auth.clear();
      this.router.navigate(['/acces']);
    } else {
      this.error.set(fallback);
    }
  }
}
