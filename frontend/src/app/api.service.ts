import { HttpClient } from '@angular/common/http';
import { Injectable, InjectionToken, PLATFORM_ID, inject } from '@angular/core';
import { isPlatformServer } from '@angular/common';
import { Observable, catchError, map, of } from 'rxjs';
import {
  AdminAppointment, AdminContactMessage, AdminService, AppointmentCreated, AppointmentRequest, AppointmentStatus,
  Availability, ContactMessageRequest, ContactStatus, Customer, CustomerDetail, NewCustomerRequest, Quote, QuoteInput,
  QuoteStatus, Service, ServiceInput, StaffAppointmentRequest, StaffUser, StaffUserInput,
} from './models';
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

  /** Clients del taller (només personal): cerca per nom, correu, telèfon o matrícula. */
  getCustomers(q: string): Observable<Customer[]> {
    const params: Record<string, string> = {};
    if (q.trim()) params['q'] = q.trim();
    return this.http.get<{ data: Customer[] }>(`${this.base}/admin/customers`, { params }).pipe(map((r) => r.data));
  }

  getCustomer(id: number): Observable<CustomerDetail> {
    return this.http.get<{ data: CustomerDetail }>(`${this.base}/admin/customers/${id}`).pipe(map((r) => r.data));
  }

  /** Dret de supressió (RGPD): només l'administrador; esborra també vehicles i cites. */
  deleteCustomer(id: number): Observable<void> {
    return this.http.delete(`${this.base}/admin/customers/${id}`).pipe(map(() => undefined));
  }

  /** Pressupostos (personal del taller). */
  getQuotes(status = ''): Observable<Quote[]> {
    const params: Record<string, string> = {};
    if (status) params['status'] = status;
    return this.http.get<{ data: Quote[] }>(`${this.base}/admin/quotes`, { params }).pipe(map((r) => r.data));
  }

  getQuote(id: number): Observable<Quote> {
    return this.http.get<{ data: Quote }>(`${this.base}/admin/quotes/${id}`).pipe(map((r) => r.data));
  }

  createQuote(body: QuoteInput): Observable<Quote> {
    return this.http.post<{ data: Quote }>(`${this.base}/admin/quotes`, body).pipe(map((r) => r.data));
  }

  updateQuote(id: number, body: QuoteInput): Observable<Quote> {
    return this.http.put<{ data: Quote }>(`${this.base}/admin/quotes/${id}`, body).pipe(map((r) => r.data));
  }

  setQuoteStatus(id: number, status: QuoteStatus): Observable<Quote> {
    return this.http.patch<{ data: Quote }>(`${this.base}/admin/quotes/${id}`, { status }).pipe(map((r) => r.data));
  }

  deleteQuote(id: number): Observable<void> {
    return this.http.delete(`${this.base}/admin/quotes/${id}`).pipe(map(() => undefined));
  }

  /** Formulari de contacte públic. */
  createContactMessage(body: ContactMessageRequest): Observable<void> {
    return this.http.post(`${this.base}/contact-messages`, body).pipe(map(() => undefined));
  }

  /** Formularis de contacte rebuts (personal del taller), amb el nombre dels que encara són nous. */
  getContactMessages(status = ''): Observable<{ messages: AdminContactMessage[]; newCount: number }> {
    const params: Record<string, string> = {};
    if (status) params['status'] = status;
    return this.http
      .get<{ data: AdminContactMessage[]; new_count: number }>(`${this.base}/admin/contact-messages`, { params })
      .pipe(map((r) => ({ messages: r.data, newCount: r.new_count })));
  }

  setContactMessageStatus(id: number, status: ContactStatus): Observable<AdminContactMessage> {
    return this.http
      .patch<{ data: AdminContactMessage }>(`${this.base}/admin/contact-messages/${id}`, { status })
      .pipe(map((r) => r.data));
  }

  /** Esborrar un formulari (només l'administrador). */
  deleteContactMessage(id: number): Observable<void> {
    return this.http.delete(`${this.base}/admin/contact-messages/${id}`).pipe(map(() => undefined));
  }

  /** Franges d'un dia amb l'antelació del personal (sense els 12 dies de marge del públic). */
  getStaffAvailability(date: string, serviceId: number): Observable<Availability> {
    return this.http.get<Availability>(`${this.base}/admin/availability`, { params: { date, service_id: serviceId } });
  }

  /** El personal crea una cita per a un client existent o nou. */
  createStaffAppointment(body: StaffAppointmentRequest): Observable<AdminAppointment> {
    return this.http.post<{ data: AdminAppointment }>(`${this.base}/admin/appointments`, body).pipe(map((r) => r.data));
  }

  /** Alta d'un client (amb un vehicle opcional). */
  createCustomer(body: NewCustomerRequest): Observable<Customer> {
    return this.http.post<{ data: Customer }>(`${this.base}/admin/customers`, body).pipe(map((r) => r.data));
  }

  /** Catàleg de serveis (només l'administrador): tots els serveis, també els inactius. */
  getAdminServices(): Observable<AdminService[]> {
    return this.http.get<{ data: AdminService[] }>(`${this.base}/admin/services`).pipe(map((r) => r.data));
  }

  createService(body: ServiceInput): Observable<AdminService> {
    return this.http.post<{ data: AdminService }>(`${this.base}/admin/services`, body).pipe(map((r) => r.data));
  }

  updateService(id: number, body: ServiceInput): Observable<AdminService> {
    return this.http.put<{ data: AdminService }>(`${this.base}/admin/services/${id}`, body).pipe(map((r) => r.data));
  }

  /** Només si el servei no té cap cita; si en té, el servidor respon 409 i s'ha de desactivar. */
  deleteService(id: number): Observable<void> {
    return this.http.delete(`${this.base}/admin/services/${id}`).pipe(map(() => undefined));
  }

  /** Comptes del personal (només l'administrador). */
  getStaffUsers(): Observable<StaffUser[]> {
    return this.http.get<{ data: StaffUser[] }>(`${this.base}/admin/users`).pipe(map((r) => r.data));
  }

  createStaffUser(body: StaffUserInput & { password: string }): Observable<StaffUser> {
    return this.http.post<{ data: StaffUser }>(`${this.base}/admin/users`, body).pipe(map((r) => r.data));
  }

  updateStaffUser(id: number, body: StaffUserInput): Observable<StaffUser> {
    return this.http.put<{ data: StaffUser }>(`${this.base}/admin/users/${id}`, body).pipe(map((r) => r.data));
  }

  deleteStaffUser(id: number): Observable<void> {
    return this.http.delete(`${this.base}/admin/users/${id}`).pipe(map(() => undefined));
  }
}
