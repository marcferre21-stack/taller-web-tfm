import { HttpErrorResponse } from '@angular/common/http';
import { Component, DestroyRef, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { AbstractControl, FormBuilder, ReactiveFormsModule, ValidationErrors as NgValidationErrors, ValidatorFn, Validators } from '@angular/forms';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { ApiService } from '../../api.service';
import { dateCa, dateLongCa } from '../../format';
import { AppointmentCreated, AppointmentRequest, Service, Slot, ValidationErrors } from '../../models';
import { BOOKING } from '../../site.config';

/** Format AAAA-MM-DD en hora local (toISOString usaria UTC i podria canviar el dia). */
function toIsoDate(d: Date): string {
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

/** Dia d'avui + n dies, en format AAAA-MM-DD (hora local). */
function inDays(n: number): string {
  const d = new Date();
  d.setDate(d.getDate() + n);
  return toIsoDate(d);
}

/** La data ha d'estar dins l'interval reservable i ser dia laborable (dilluns a divendres). */
function bookableDate(min: string, max: string): ValidatorFn {
  return (control: AbstractControl): NgValidationErrors | null => {
    const value = control.value as string;
    if (!value) return null;                       // el "required" ja ho cobreix
    if (value < min) return { tooSoon: true };
    if (value > max) return { tooLate: true };
    const weekday = new Date(`${value}T12:00:00`).getDay();
    return weekday === 0 || weekday === 6 ? { closedDay: true } : null;
  };
}

@Component({
  selector: 'app-cita-previa',
  imports: [ReactiveFormsModule, RouterLink],
  templateUrl: './cita-previa.html',
  styleUrl: './cita-previa.scss',
})
export class CitaPrevia {
  private readonly api = inject(ApiService);
  private readonly fb = inject(FormBuilder);
  private readonly route = inject(ActivatedRoute);
  private readonly destroyRef = inject(DestroyRef);

  protected readonly services = signal<Service[]>([]);
  protected readonly slots = signal<Slot[] | null>(null);       // null = encara no consultat
  protected readonly loadingSlots = signal(false);
  protected readonly submitting = signal(false);
  protected readonly created = signal<AppointmentCreated | null>(null);
  protected readonly serverError = signal<string | null>(null);
  protected readonly serverFieldErrors = signal<Record<string, string[]>>({});

  protected readonly availableSlots = computed(() => (this.slots() ?? []).filter((s) => s.available));

  // Dates reservables: els 12 dies naturals següents a avui queden deshabilitats al calendari.
  // El backend ho torna a validar.
  protected readonly minDate = inDays(BOOKING.minDaysAhead);
  protected readonly maxDate = inDays(BOOKING.maxDaysAhead);
  protected readonly blockedDays = BOOKING.blockedDaysAhead;
  protected readonly minDateLabel = dateCa(this.minDate);
  /** La data triada escrita en català sota el camp (el selector natiu usa l'idioma del navegador). */
  protected readonly chosenDate = signal('');

  protected readonly form = this.fb.nonNullable.group({
    service_id: [0, [Validators.required, Validators.min(1)]],
    vehicle_type: ['cotxe' as 'cotxe' | 'moto', Validators.required],
    plate: ['', [Validators.required, Validators.pattern(/^[A-Za-z0-9][A-Za-z0-9 -]{2,11}$/)]],
    vehicle_model: [''],
    date: ['', [Validators.required, bookableDate(this.minDate, this.maxDate)]],
    time: ['', Validators.required],
    name: ['', [Validators.required, Validators.minLength(2), Validators.maxLength(120)]],
    email: ['', [Validators.required, Validators.email]],
    phone: ['', [Validators.required, Validators.pattern(/^[0-9 +]{9,20}$/)]],
    notes: ['', Validators.maxLength(1000)],
    privacy_accepted: [false, Validators.requiredTrue],
  });

  constructor() {
    this.api.getServices().pipe(takeUntilDestroyed(this.destroyRef)).subscribe((list) => {
      this.services.set(list);
      const preselected = Number(this.route.snapshot.queryParamMap.get('servei'));
      if (preselected && list.some((s) => s.id === preselected)) {
        this.form.controls.service_id.setValue(preselected);
      }
    });

    // Quan canvia el servei o la data, es tornen a consultar les franges.
    this.form.controls.service_id.valueChanges.pipe(takeUntilDestroyed(this.destroyRef)).subscribe(() => this.loadSlots());
    this.form.controls.date.valueChanges.pipe(takeUntilDestroyed(this.destroyRef)).subscribe((value) => {
      this.chosenDate.set(value ? dateLongCa(value) : '');
      this.loadSlots();
    });
  }

  protected loadSlots(): void {
    const { date, service_id } = this.form.getRawValue();
    this.form.controls.time.setValue('');
    this.slots.set(null);

    if (!date || !service_id) return;

    this.loadingSlots.set(true);
    this.api.getAvailability(date, Number(service_id)).subscribe({
      next: (res) => { this.slots.set(res.slots); this.loadingSlots.set(false); },
      error: () => {
        this.slots.set([]);
        this.loadingSlots.set(false);
        this.serverError.set('No hem pogut consultar la disponibilitat. Torna-ho a provar d\'aquí un moment.');
      },
    });
  }

  protected selectTime(time: string): void {
    this.form.controls.time.setValue(time);
    this.form.controls.time.markAsTouched();
  }

  /** Missatge d'error d'un camp: primer el del servidor i després el de validació local. */
  protected errorFor(field: keyof typeof this.form.controls): string | null {
    const server = this.serverFieldErrors()[field];
    if (server?.length) return server[0];

    const c = this.form.controls[field];
    if (!(c.touched || c.dirty) || !c.errors) return null;

    const messages: Record<string, string> = {
      required: 'Aquest camp és obligatori.',
      min: 'Tria una opció.',
      email: 'El correu electrònic no és vàlid.',
      pattern: field === 'plate' ? 'La matrícula no té un format vàlid.' : 'El format no és vàlid.',
      minlength: 'Massa curt.',
      maxlength: 'Massa llarg.',
      requiredTrue: 'Cal acceptar la política de privacitat.',
      tooSoon: `Les cites es demanen amb ${this.blockedDays} dies naturals d'antelació. La primera data disponible és el ${this.minDateLabel}.`,
      tooLate: 'Només es poden demanar cites fins a 60 dies vista.',
      closedDay: 'El taller tanca dissabtes i diumenges. Tria un dia de dilluns a divendres.',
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
    const body: AppointmentRequest = {
      service_id: Number(v.service_id),
      vehicle_type: v.vehicle_type,
      plate: v.plate.trim(),
      vehicle_model: v.vehicle_model.trim() || null,
      date: v.date,
      time: v.time,
      name: v.name.trim(),
      email: v.email.trim(),
      phone: v.phone.trim(),
      notes: v.notes.trim() || null,
      privacy_accepted: v.privacy_accepted,
    };

    this.submitting.set(true);
    this.api.createAppointment(body).subscribe({
      next: (res) => { this.created.set(res); this.submitting.set(false); },
      error: (err: HttpErrorResponse) => {
        this.submitting.set(false);
        if (err.status === 422) {
          const e = err.error as ValidationErrors;
          this.serverFieldErrors.set(e.errors ?? {});
          this.serverError.set('Revisa els camps marcats.');
          if (e.errors?.['time']) this.loadSlots(); // la franja pot haver-se ocupat mentrestant
        } else if (err.status === 429) {
          this.serverError.set('Massa intents seguits. Espera un minut i torna-ho a provar.');
        } else {
          this.serverError.set('No hem pogut desar la cita. Torna-ho a provar o truca\'ns.');
        }
      },
    });
  }

  protected newAppointment(): void {
    this.created.set(null);
    this.form.reset({ vehicle_type: 'cotxe', service_id: 0, privacy_accepted: false });
    this.slots.set(null);
  }
}
