import { HttpClient } from '@angular/common/http';
import { Injectable, InjectionToken, PLATFORM_ID, inject } from '@angular/core';
import { isPlatformServer } from '@angular/common';
import { Observable, catchError, map, of } from 'rxjs';
import { AdminAppointment, AppointmentCreated, AppointmentRequest, AppointmentStatus, Availability, Service } from './models';
import { SERVICES_FALLBACK } from './services-fallback';

/**
 * URL base de l'API. Al navegador és relativa ('/api', gestionada pel
 * servidor inversa o pel proxy de desenvolupament). Al servidor (SSR) cal una
 * URL absoluta, que es llegeix de la variable d'entorn API_URL.
 */
export const API_BASE = new InjectionToken<string>('API_BASE', {
  providedIn: 'root',
  factory: () => {
    if (isPlatformServer(inject(PLATFORM_ID))) {
      return process.env['API_URL'] ?? 'http://localhost:8000/api';
    }
    return '/api';
  },
});

@Injectable({ providedIn: 'root' })
export class ApiService {
  private readonly http = inject(HttpClient);
  private readonly base = inject(API_BASE);

  /** Llista els serveis; si l'API no respon, mostra el catàleg per defecte. */
  getServices(): Observable<Service[]> {
    return this.http.get<{ data: Service[] }>(`${this.base}/services`).pipe(
      map((r) => r.data),
      catchError(() => of(SERVICES_FALLBACK)),
    );
  }

  getAvailability(date: string, serviceId: number): Observable<Availability> {
    return this.http.get<Availability>(`${this.base}/availability`, {
      params: { date, service_id: serviceId },
    });
  }

  createAppointment(body: AppointmentRequest): Observable<AppointmentCreated> {
    return this.http
      .post<{ data: AppointmentCreated }>(`${this.base}/appointments`, body)
      .pipe(map((r) => r.data));
  }

  /** Panell d'administració: llista de cites amb filtres opcionals. */
  getAdminAppointments(filters: { date?: string; status?: string }): Observable<AdminAppointment[]> {
    const params: Record<string, string> = {};
    if (filters.date) params['date'] = filters.date;
    if (filters.status) params['status'] = filters.status;
    return this.http
      .get<{ data: AdminAppointment[] }>(`${this.base}/admin/appointments`, { params })
      .pipe(map((r) => r.data));
  }

  updateAppointmentStatus(id: number, status: AppointmentStatus): Observable<AdminAppointment> {
    return this.http
      .patch<{ data: AdminAppointment }>(`${this.base}/admin/appointments/${id}`, { status })
      .pipe(map((r) => r.data));
  }
}
