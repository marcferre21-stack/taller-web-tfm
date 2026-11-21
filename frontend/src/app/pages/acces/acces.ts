import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { AuthService } from '../../auth.service';
import { ValidationErrors } from '../../models';

@Component({
  selector: 'app-acces',
  imports: [ReactiveFormsModule],
  templateUrl: './acces.html',
  styleUrl: './acces.scss',
})
export class Acces {
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  private readonly fb = inject(FormBuilder);

  protected readonly error = signal<string | null>(null);
  protected readonly submitting = signal(false);

  protected readonly form = this.fb.nonNullable.group({
    email: ['', [Validators.required, Validators.email]],
    password: ['', Validators.required],
  });

  constructor() {
    if (this.auth.isStaff()) this.router.navigate(['/admin']);
  }

  protected fieldError(field: 'email' | 'password'): string | null {
    const c = this.form.controls[field];
    if (!(c.touched || c.dirty) || !c.errors) return null;
    return c.errors['email'] ? 'El correu electrònic no és vàlid.' : 'Aquest camp és obligatori.';
  }

  protected submit(): void {
    this.error.set(null);
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }
    const { email, password } = this.form.getRawValue();
    this.submitting.set(true);
    this.auth.login(email.trim(), password).subscribe({
      next: (d) => {
        this.submitting.set(false);
        if (d.user.role === 'admin' || d.user.role === 'mecanic') {
          this.router.navigate(['/admin']);
        } else {
          this.auth.clear();
          this.error.set('Aquest compte no té accés al panell d\'administració.');
        }
      },
      error: (err: HttpErrorResponse) => {
        this.submitting.set(false);
        if (err.status === 422) {
          this.error.set((err.error as ValidationErrors).errors?.['email']?.[0] ?? 'Dades no vàlides.');
        } else if (err.status === 429) {
          this.error.set('Massa intents seguits. Espera un minut i torna-ho a provar.');
        } else {
          this.error.set('No s\'ha pogut iniciar la sessió. Torna-ho a provar.');
        }
      },
    });
  }
}
