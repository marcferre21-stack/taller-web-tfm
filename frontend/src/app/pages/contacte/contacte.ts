import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { ApiService } from '../../api.service';
import { ContactMessageRequest, ContactTopic, ValidationErrors } from '../../models';
import { SITE } from '../../site.config';

@Component({
  selector: 'app-contacte',
  imports: [ReactiveFormsModule, RouterLink],
  templateUrl: './contacte.html',
  styleUrl: './contacte.scss',
})
export class Contacte {
  private readonly api = inject(ApiService);
  private readonly fb = inject(FormBuilder);

  protected readonly site = SITE;

  protected readonly topics: [ContactTopic, string][] = [
    ['cita', 'Cita prèvia'],
    ['pressupost', 'Pressupost'],
    ['consulta', 'Consulta'],
    ['reclamacio', 'Reclamació'],
    ['altres', 'Altres'],
  ];

  protected readonly submitting = signal(false);
  protected readonly sent = signal(false);
  protected readonly serverError = signal<string | null>(null);
  protected readonly serverFieldErrors = signal<Record<string, string[]>>({});

  protected readonly form = this.fb.nonNullable.group({
    name: ['', [Validators.required, Validators.minLength(2), Validators.maxLength(120)]],
    email: ['', [Validators.required, Validators.email]],
    phone: ['', Validators.pattern(/^[0-9 +]{9,20}$/)],
    topic: ['' as ContactTopic | '', Validators.required],
    message: ['', [Validators.required, Validators.minLength(10), Validators.maxLength(2000)]],
    extra: ['', Validators.maxLength(2000)],
    privacy_accepted: [false, Validators.requiredTrue],
  });

  /** Missatge d'error d'un camp: primer el del servidor i després el de validació local. */
  protected errorFor(field: keyof typeof this.form.controls): string | null {
    const server = this.serverFieldErrors()[field];
    if (server?.length) return server[0];

    const c = this.form.controls[field];
    if (!(c.touched || c.dirty) || !c.errors) return null;

    const messages: Record<string, string> = {
      required: 'Aquest camp és obligatori.',
      email: 'El correu electrònic no és vàlid.',
      pattern: 'El telèfon no és vàlid (9 xifres).',
      minlength: field === 'message' ? 'Explica\'ns una mica més què necessites (mínim 10 caràcters).' : 'Massa curt.',
      maxlength: 'Massa llarg.',
      requiredTrue: 'Cal acceptar la política de privacitat.',
    };
    return messages[Object.keys(c.errors)[0]] ?? 'Valor no vàlid.';
  }

  protected submit(): void {
    this.serverError.set(null);
    this.serverFieldErrors.set({});

    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    const v = this.form.getRawValue();
    const body: ContactMessageRequest = {
      name: v.name.trim(),
      email: v.email.trim(),
      phone: v.phone.trim() || null,
      topic: v.topic as ContactTopic,
      message: v.message.trim(),
      extra: v.extra.trim() || null,
      privacy_accepted: v.privacy_accepted,
    };

    this.submitting.set(true);
    this.api.createContactMessage(body).subscribe({
      next: () => { this.submitting.set(false); this.sent.set(true); },
      error: (err: HttpErrorResponse) => {
        this.submitting.set(false);
        if (err.status === 422) {
          this.serverFieldErrors.set((err.error as ValidationErrors).errors ?? {});
          this.serverError.set('Revisa els camps marcats.');
        } else if (err.status === 429) {
          this.serverError.set('Massa enviaments seguits. Espera un minut i torna-ho a provar.');
        } else {
          this.serverError.set('No hem pogut enviar el missatge. Torna-ho a provar o truca\'ns.');
        }
      },
    });
  }

  protected another(): void {
    this.sent.set(false);
    this.form.reset({ topic: '', privacy_accepted: false });
  }
}
