import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal, viewChild } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AdminNav } from '../../admin-nav';
import { ApiService } from '../../api.service';
import { AuthService } from '../../auth.service';
import { ClientVehiclePicker } from '../../client-vehicle-picker/client-vehicle-picker';
import { eur } from '../../format';
import { Customer, QuoteLine, QuoteLineKind, ValidationErrors } from '../../models';

@Component({
  selector: 'app-admin-pressupost-form',
  imports: [FormsModule, AdminNav, RouterLink, ClientVehiclePicker],
  templateUrl: './admin-pressupost-form.html',
  styleUrl: './admin-pressupost-form.scss',
})
export class AdminPressupostForm {
  private readonly api = inject(ApiService);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute);

  /** Si hi ha id a la ruta, s'està editant un esborrany existent. */
  protected readonly quoteId: number | null = this.route.snapshot.paramMap.get('id')
    ? Number(this.route.snapshot.paramMap.get('id'))
    : null;

  protected readonly customers = signal<Customer[] | null>(null);
  protected readonly saving = signal(false);
  protected readonly errors = signal<string[]>([]);

  /** Client i vehicle: es trien o es creen al selector; aquí només hi ha la selecció inicial. */
  private readonly picker = viewChild(ClientVehiclePicker);
  protected readonly initialCustomerId = signal<number | null>(null);
  protected readonly initialVehicleId = signal<number | null>(null);
  protected validUntil = '';
  protected taxRate = 21;
  protected notes = '';
  protected lines: QuoteLine[] = [this.emptyLine()];

  protected readonly kinds: [QuoteLineKind, string][] = [
    ['labour', "Mà d'obra"],
    ['part', 'Recanvi'],
    ['other', 'Altres'],
  ];
  protected readonly eur = eur;

  constructor() {
    this.api.getCustomers('').subscribe({
      next: (list) => {
        this.customers.set(list);
        const preselected = Number(this.route.snapshot.queryParamMap.get('client'));
        if (!this.quoteId && preselected && list.some((c) => c.id === preselected)) {
          this.initialCustomerId.set(preselected);
        }
      },
      error: (err: HttpErrorResponse) => this.handleError(err, "No s'han pogut carregar els clients."),
    });

    if (this.quoteId) {
      this.api.getQuote(this.quoteId).subscribe({
        next: (q) => {
          if (q.status !== 'draft') {
            this.router.navigate(['/admin/pressupostos', q.id]);
            return;
          }
          this.initialCustomerId.set(q.customer.id);
          this.initialVehicleId.set(q.vehicle.id);
          this.validUntil = q.valid_until;
          this.taxRate = q.tax_rate;
          this.notes = q.notes ?? '';
          this.lines = q.lines.map((l) => ({ kind: l.kind, description: l.description, quantity: l.quantity, unit_price: l.unit_price }));
        },
        error: (err: HttpErrorResponse) => this.handleError(err, "No s'ha pogut carregar el pressupost."),
      });
    }
  }

  private emptyLine(): QuoteLine {
    return { kind: 'labour', description: '', quantity: 1, unit_price: 0 };
  }

  protected addLine(): void {
    this.lines = [...this.lines, this.emptyLine()];
  }

  protected removeLine(i: number): void {
    this.lines = this.lines.filter((_, idx) => idx !== i);
  }

  protected amount(l: QuoteLine): number {
    return Math.round((Number(l.quantity) || 0) * (Number(l.unit_price) || 0) * 100) / 100;
  }

  protected subtotal(): number {
    return Math.round(this.lines.reduce((s, l) => s + this.amount(l), 0) * 100) / 100;
  }

  protected tax(): number {
    return Math.round(this.subtotal() * (Number(this.taxRate) || 0)) / 100;
  }

  protected total(): number {
    return Math.round((this.subtotal() + this.tax()) * 100) / 100;
  }

  protected save(): void {
    this.errors.set([]);
    const who = this.picker()?.getValue();
    if (!who) {
      this.errors.set(['Cal triar o crear el client i el vehicle (revisa els camps marcats).']);
      return;
    }
    const body = {
      ...who,
      valid_until: this.validUntil || null,
      tax_rate: Number(this.taxRate),
      notes: this.notes.trim() || null,
      lines: this.lines.map((l) => ({
        kind: l.kind,
        description: l.description.trim(),
        quantity: Number(l.quantity),
        unit_price: Number(l.unit_price),
      })),
    };
    this.saving.set(true);
    const request = this.quoteId ? this.api.updateQuote(this.quoteId, body) : this.api.createQuote(body);
    request.subscribe({
      next: (q) => this.router.navigate(['/admin/pressupostos', q.id]),
      error: (err: HttpErrorResponse) => {
        this.saving.set(false);
        this.handleError(err, "No s'ha pogut desar el pressupost.");
      },
    });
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
