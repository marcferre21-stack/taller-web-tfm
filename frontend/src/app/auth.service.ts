import { isPlatformBrowser } from '@angular/common';
import { HttpClient, HttpInterceptorFn } from '@angular/common/http';
import { Injectable, PLATFORM_ID, computed, inject, signal } from '@angular/core';
import { map, tap } from 'rxjs';
import { API_BASE } from './api.service';
import { AuthUser } from './models';

const KEY = 'taller_auth';

/**
 * Estat d'autenticació. El token es desa a sessionStorage (es perd en tancar la
 * pestanya) i només al navegador: al servidor (SSR) no hi ha sessió.
 */
@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly base = inject(API_BASE);
  private readonly browser = isPlatformBrowser(inject(PLATFORM_ID));

  private readonly state = signal<{ token: string; user: AuthUser } | null>(this.read());

  readonly token = computed(() => this.state()?.token ?? null);
  readonly user = computed(() => this.state()?.user ?? null);
  readonly isAdmin = computed(() => this.state()?.user.role === 'admin');
  /** Personal del taller: administrador o mecànic. */
  readonly isStaff = computed(() => ['admin', 'mecanic'].includes(this.state()?.user.role ?? ''));

  private read() {
    if (!this.browser) return null;
    try {
      const raw = sessionStorage.getItem(KEY);
      return raw ? (JSON.parse(raw) as { token: string; user: AuthUser }) : null;
    } catch {
      return null;
    }
  }

  private write(value: { token: string; user: AuthUser } | null) {
    this.state.set(value);
    if (!this.browser) return;
    try {
      if (value) sessionStorage.setItem(KEY, JSON.stringify(value));
      else sessionStorage.removeItem(KEY);
    } catch {
      /* sense emmagatzematge: la sessió només dura fins que es recarrega */
    }
  }

  login(email: string, password: string) {
    return this.http
      .post<{ data: { token: string; user: AuthUser } }>(`${this.base}/login`, { email, password })
      .pipe(
        map((r) => r.data),
        tap((d) => this.write(d)),
      );
  }

  /** Tanca la sessió: revoca el token al servidor i l'esborra del navegador. */
  logout() {
    if (this.token()) {
      this.http.post(`${this.base}/logout`, {}).subscribe({ error: () => undefined });
    }
    this.write(null);
  }

  /** Esborra la sessió local sense avisar el servidor (per exemple si el token ha caducat). */
  clear() {
    this.write(null);
  }
}

/** Afegeix el token a totes les peticions a l'API quan hi ha sessió. */
export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const token = inject(AuthService).token();
  return next(token ? req.clone({ setHeaders: { Authorization: `Bearer ${token}` } }) : req);
};
