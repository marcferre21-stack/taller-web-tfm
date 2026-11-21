import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AdminNav } from '../../admin-nav';
import { ApiService } from '../../api.service';
import { AuthService } from '../../auth.service';
import { dateCa, eur } from '../../format';
import { Quote, QuoteStatus } from '../../models';
import { SITE } from '../../site.config';
import { QUOTE_STATUS_LABELS } from '../admin-pressupostos/admin-pressupostos';

@Component({
  selector: 'app-admin-pressupost',
  imports: [AdminNav, RouterLink],
  templateUrl: './admin-pressupost.html',
  styleUrl: './admin-pressupost.scss',
})
export class AdminPressupost {
  private readonly api = inject(ApiService);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  private readonly id = Number(inject(ActivatedRoute).snapshot.paramMap.get('id'));

  protected readonly quote = signal<Quote | null>(null);
  protected readonly message = signal<string | null>(null);
  protected readonly error = signal<string | null>(null);
  protected readonly confirmingDelete = signal(false);

  protected readonly site = SITE;
  protected readonly statusLabels = QUOTE_STATUS_LABELS;
  protected readonly kindLabels = { labour: "Mà d'obra", part: 'Recanvi', other: 'Altres' } as const;
  protected readonly eur = eur;
  protected readonly dateCa = dateCa;

  /** Canvis d'estat permesos des de cada estat (mateixes regles que l'API). */
  protected readonly transitions: Record<QuoteStatus, [QuoteStatus, string][]> = {
    draft: [['sent', 'Marca com a enviat']],
    sent: [['accepted', 'Marca com a acceptat'], ['rejected', 'Marca com a rebutjat'], ['draft', 'Torna a esborrany']],
    accepted: [],
    rejected: [['draft', 'Torna a esborrany']],
  };

  constructor() {
    this.api.getQuote(this.id).subscribe({
      next: (q) => this.quote.set(q),
      error: (err: HttpErrorResponse) => this.handleError(err, "No s'ha pogut carregar el pressupost."),
    });
  }

  protected setStatus(status: QuoteStatus): void {
    this.message.set(null);
    this.error.set(null);
    this.api.setQuoteStatus(this.id, status).subscribe({
      next: (q) => {
        this.quote.set(q);
        this.message.set(`El pressupost ara és «${this.statusLabels[q.status]}».`);
      },
      error: (err: HttpErrorResponse) => this.handleError(err, "No s'ha pogut canviar l'estat."),
    });
  }

  protected remove(): void {
    this.api.deleteQuote(this.id).subscribe({
      next: () => this.router.navigate(['/admin/pressupostos']),
      error: (err: HttpErrorResponse) => this.handleError(err, "No s'ha pogut esborrar el pressupost."),
    });
  }

  protected print(): void {
    window.print();
  }

  private handleError(err: HttpErrorResponse, fallback: string): void {
    if (err.status === 401 || err.status === 403) {
      this.auth.clear();
      this.router.navigate(['/acces']);
    } else if (err.status === 422) {
      this.error.set(Object.values((err.error?.errors ?? {}) as Record<string, string[]>).flat()[0] ?? fallback);
    } else {
      this.error.set(fallback);
    }
  }
}
