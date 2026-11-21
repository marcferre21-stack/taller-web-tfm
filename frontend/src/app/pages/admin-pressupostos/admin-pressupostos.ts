import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AdminNav } from '../../admin-nav';
import { ApiService } from '../../api.service';
import { AuthService } from '../../auth.service';
import { dateCa, eur } from '../../format';
import { Quote, QuoteStatus } from '../../models';

export const QUOTE_STATUS_LABELS: Record<QuoteStatus, string> = {
  draft: 'Esborrany',
  sent: 'Enviat',
  accepted: 'Acceptat',
  rejected: 'Rebutjat',
};

@Component({
  selector: 'app-admin-pressupostos',
  imports: [FormsModule, AdminNav, RouterLink],
  templateUrl: './admin-pressupostos.html',
  styleUrl: './admin-pressupostos.scss',
})
export class AdminPressupostos {
  private readonly api = inject(ApiService);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  protected readonly user = this.auth.user;
  protected readonly quotes = signal<Quote[] | null>(null);
  protected readonly error = signal<string | null>(null);

  protected status = '';
  protected readonly statusLabels = QUOTE_STATUS_LABELS;
  protected readonly statusOptions = Object.entries(QUOTE_STATUS_LABELS) as [QuoteStatus, string][];
  protected readonly eur = eur;
  protected readonly dateCa = dateCa;

  constructor() {
    this.load();
  }

  protected load(): void {
    this.error.set(null);
    this.api.getQuotes(this.status).subscribe({
      next: (list) => this.quotes.set(list),
      error: (err: HttpErrorResponse) => {
        if (err.status === 401 || err.status === 403) {
          this.auth.clear();
          this.router.navigate(['/acces']);
        } else {
          this.error.set("No s'han pogut carregar els pressupostos.");
        }
      },
    });
  }

  protected clear(): void {
    this.status = '';
    this.load();
  }

  protected logout(): void {
    this.auth.logout();
    this.router.navigate(['/acces']);
  }
}
