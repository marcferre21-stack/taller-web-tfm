import { DatePipe } from '@angular/common';
import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { AdminNav } from '../../admin-nav';
import { ApiService } from '../../api.service';
import { AuthService } from '../../auth.service';
import { AdminContactMessage, ContactStatus } from '../../models';

/** Formularis de contacte enviats des del web públic. */
@Component({
  selector: 'app-admin-formularis',
  imports: [FormsModule, AdminNav, DatePipe],
  templateUrl: './admin-formularis.html',
  styleUrl: './admin-formularis.scss',
})
export class AdminFormularis {
  private readonly api = inject(ApiService);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  protected readonly user = this.auth.user;
  protected readonly isAdmin = this.auth.isAdmin;
  protected readonly messages = signal<AdminContactMessage[] | null>(null);
  protected readonly newCount = signal(0);
  protected readonly confirmingDelete = signal<number | null>(null);
  protected readonly info = signal<string | null>(null);
  protected readonly error = signal<string | null>(null);

  protected status = '';

  protected readonly statusLabels: Record<ContactStatus, string> = {
    new: 'Nou',
    read: 'Llegit',
    done: 'Gestionat',
  };
  protected readonly statusOptions = Object.entries(this.statusLabels) as [ContactStatus, string][];

  constructor() {
    this.load();
  }

  protected load(): void {
    this.error.set(null);
    this.api.getContactMessages(this.status).subscribe({
      next: (r) => { this.messages.set(r.messages); this.newCount.set(r.newCount); },
      error: (err: HttpErrorResponse) => this.handleError(err, "No s'han pogut carregar els formularis."),
    });
  }

  protected change(m: AdminContactMessage, status: ContactStatus): void {
    this.info.set(null);
    this.error.set(null);
    this.api.setContactMessageStatus(m.id, status).subscribe({
      next: (updated) => {
        // Actualitza la llista a l'instant: si hi ha un filtre i ja no hi encaixa, el formulari en surt.
        this.messages.update((list) =>
          (list ?? []).flatMap((x) => (x.id !== updated.id ? [x] : this.status && this.status !== updated.status ? [] : [updated])),
        );
        this.newCount.update((n) => n + (updated.status === 'new' ? 1 : 0) - (m.status === 'new' ? 1 : 0));
        this.info.set(`El formulari de ${m.name} ara és «${this.statusLabels[updated.status]}».`);
      },
      error: (err: HttpErrorResponse) => this.handleError(err, "No s'ha pogut canviar l'estat."),
    });
  }

  protected remove(m: AdminContactMessage): void {
    this.api.deleteContactMessage(m.id).subscribe({
      next: () => {
        this.confirmingDelete.set(null);
        this.info.set(`S'ha esborrat el formulari de ${m.name}.`);
        this.load();
      },
      error: (err: HttpErrorResponse) => this.handleError(err, "No s'ha pogut esborrar el formulari."),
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
