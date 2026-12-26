import { DatePipe } from '@angular/common';
import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { AdminNav } from '../../admin-nav';
import { ApiService } from '../../api.service';
import { AuthService } from '../../auth.service';
import { StaffRole, StaffUser, ValidationErrors } from '../../models';

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const MIN_PASSWORD = 12;

/** Comptes del personal: l'administrador els crea, edita i esborra (també el compte del tribunal). */
@Component({
  selector: 'app-admin-comptes',
  imports: [FormsModule, AdminNav, DatePipe],
  templateUrl: './admin-comptes.html',
  styleUrl: './admin-comptes.scss',
})
export class AdminComptes {
  private readonly api = inject(ApiService);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  protected readonly user = this.auth.user;
  protected readonly users = signal<StaffUser[] | null>(null);
  /** Compte que s'està editant, 'new' si se'n crea un de nou, o null si el formulari és tancat. */
  protected readonly editing = signal<StaffUser | 'new' | null>(null);
  protected readonly saving = signal(false);
  protected readonly errors = signal<string[]>([]);
  protected readonly info = signal<string | null>(null);
  protected readonly error = signal<string | null>(null);
  protected readonly confirmingDelete = signal<number | null>(null);

  protected readonly roleLabels: Record<StaffRole, string> = { admin: 'Administrador', mecanic: 'Mecànic' };
  protected readonly roleOptions = Object.entries(this.roleLabels) as [StaffRole, string][];
  protected readonly minPassword = MIN_PASSWORD;

  // Camps del formulari.
  protected name = '';
  protected email = '';
  protected role: StaffRole = 'mecanic';
  protected password = '';

  constructor() {
    this.load();
  }

  protected load(): void {
    this.error.set(null);
    this.api.getStaffUsers().subscribe({
      next: (list) => this.users.set(list),
      error: (err: HttpErrorResponse) => this.handleError(err, "No s'han pogut carregar els comptes."),
    });
  }

  protected openNew(): void {
    this.name = this.email = this.password = '';
    this.role = 'mecanic';
    this.begin('new');
  }

  protected openEdit(u: StaffUser): void {
    this.name = u.name;
    this.email = u.email;
    this.role = u.role;
    this.password = '';
    this.begin(u);
  }

  private begin(target: StaffUser | 'new'): void {
    this.info.set(null);
    this.error.set(null);
    this.errors.set([]);
    this.confirmingDelete.set(null);
    this.editing.set(target);
    // El títol del formulari rep el focus perquè qui fa servir teclat o lector de pantalla hi arribi.
    setTimeout(() => {
      if (typeof document !== 'undefined') document.getElementById('comptes-form-titol')?.focus();
    });
  }

  protected closeForm(): void {
    this.editing.set(null);
    this.password = '';
    this.errors.set([]);
  }

  protected save(): void {
    const target = this.editing();
    if (!target) return;
    const creating = target === 'new';
    const problems: string[] = [];
    if (this.name.trim().length < 2) problems.push('Indica el nom.');
    if (!EMAIL.test(this.email.trim())) problems.push('El correu electrònic no és vàlid.');
    if (creating && !this.password) problems.push('Indica una contrasenya.');
    if (this.password && this.password.length < MIN_PASSWORD) {
      problems.push(`La contrasenya ha de tenir almenys ${MIN_PASSWORD} caràcters.`);
    }
    this.errors.set(problems);
    if (problems.length) return;

    const body = { name: this.name.trim(), email: this.email.trim(), role: this.role };
    this.saving.set(true);
    const request = creating
      ? this.api.createStaffUser({ ...body, password: this.password })
      : this.api.updateStaffUser(target.id, this.password ? { ...body, password: this.password } : body);
    request.subscribe({
      next: (u) => {
        this.saving.set(false);
        this.editing.set(null);
        this.password = '';
        this.info.set(
          creating
            ? `S'ha creat el compte de ${u.name} (${this.roleLabels[u.role].toLowerCase()}).`
            : `S'han desat els canvis del compte de ${u.name}.`,
        );
        this.load();
      },
      error: (err: HttpErrorResponse) => {
        this.saving.set(false);
        if (err.status === 422) {
          const v = err.error as ValidationErrors;
          const list = Object.values(v.errors ?? {}).flat();
          this.errors.set(list.length ? list : [v.message]);
        } else {
          this.handleError(err, "No s'ha pogut desar el compte.");
        }
      },
    });
  }

  protected remove(u: StaffUser): void {
    this.api.deleteStaffUser(u.id).subscribe({
      next: () => {
        this.confirmingDelete.set(null);
        this.info.set(`S'ha esborrat el compte de ${u.name}.`);
        this.load();
      },
      error: (err: HttpErrorResponse) => {
        this.confirmingDelete.set(null);
        this.handleError(err, "No s'ha pogut esborrar el compte.");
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
    } else if (err.status === 422) {
      this.error.set((err.error as { message?: string })?.message ?? fallback);
    } else {
      this.error.set(fallback);
    }
  }
}
