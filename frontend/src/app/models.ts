export type VehicleType = 'cotxe' | 'moto';

export interface Service {
  id: number;
  slug: string;
  name: string;
  description: string;
  vehicle_types: VehicleType[];
  duration_minutes: number;
}

export interface Slot {
  time: string;       // "09:00"
  available: boolean;
}

export interface Availability {
  date: string;       // "2026-11-10"
  slots: Slot[];
}

export interface AppointmentRequest {
  service_id: number;
  vehicle_type: VehicleType;
  plate: string;
  vehicle_model: string | null;
  date: string;
  time: string;
  name: string;
  email: string;
  phone: string;
  notes: string | null;
  privacy_accepted: boolean;
}

export interface AppointmentCreated {
  id: number;
  reference: string;
  date: string;
  time: string;
  status: string;
}

/** Errors de validació de Laravel (HTTP 422). */
export interface ValidationErrors {
  message: string;
  errors: Record<string, string[]>;
}

export type AppointmentStatus = 'pending' | 'confirmed' | 'cancelled' | 'done';

export interface AuthUser {
  id: number;
  name: string;
  email: string;
  role: 'admin' | 'mecanic';
}

export interface AdminAppointment {
  id: number;
  reference: string;
  date: string;
  time: string;
  status: AppointmentStatus;
  service: { id: number; name: string | null };
  vehicle_type: VehicleType;
  plate: string;
  vehicle_model: string | null;
  name: string;
  email: string;
  phone: string;
  notes: string | null;
  customer_id: number;
  vehicle_id: number;
  /** Usuari del personal que va gestionar la cita per última vegada. */
  managed_by: string | null;
}

export interface CustomerVehicle {
  id: number;
  type: VehicleType;
  plate: string;
  model: string | null;
}

export interface Customer {
  id: number;
  name: string;
  email: string;
  phone: string;
  appointments_count: number;
  vehicles: CustomerVehicle[];
}

export interface CustomerAppointment {
  id: number;
  reference: string;
  date: string;
  time: string;
  status: AppointmentStatus;
  service: string | null;
  plate: string | null;
}

export interface CustomerDetail extends Customer {
  appointments: CustomerAppointment[];
}

export type QuoteStatus = 'draft' | 'sent' | 'accepted' | 'rejected';
export type QuoteLineKind = 'labour' | 'part' | 'other';

export interface QuoteLine {
  id?: number;
  kind: QuoteLineKind;
  description: string;
  quantity: number;
  unit_price: number;
  amount?: number;
}

export interface Quote {
  id: number;
  reference: string;
  status: QuoteStatus;
  issued_on: string;
  valid_until: string;
  tax_rate: number;
  notes: string | null;
  appointment_id: number | null;
  customer: { id: number; name: string; email: string; phone: string };
  vehicle: { id: number; type: VehicleType; plate: string; model: string | null };
  created_by: string | null;
  lines: QuoteLine[];
  subtotal: number;
  tax: number;
  total: number;
}

export interface QuoteInput extends ClientVehicleSelection {
  valid_until: string | null;
  tax_rate: number;
  notes: string | null;
  lines: QuoteLine[];
}

/** Dades d'un client nou (es crea en el mateix moment que la cita o el pressupost). */
export interface NewCustomer {
  name: string;
  email: string;
  phone: string;
}

/** Dades d'un vehicle nou. */
export interface NewVehicle {
  type: VehicleType;
  plate: string;
  model: string | null;
}

/**
 * Client i vehicle d'una cita o pressupost: cadascun és un d'existent (customer_id / vehicle_id)
 * o un de nou (new_customer / new_vehicle); mai les dues coses alhora.
 */
export interface ClientVehicleSelection {
  customer_id?: number;
  new_customer?: NewCustomer;
  vehicle_id?: number;
  new_vehicle?: NewVehicle;
}

/** Cita creada pel personal del taller. */
export interface StaffAppointmentRequest extends ClientVehicleSelection {
  service_id: number;
  date: string;
  time: string;
  status: 'pending' | 'confirmed';
  notes: string | null;
  notify_customer: boolean;
}

/** Alta d'un client des del panell (amb un primer vehicle opcional). */
export interface NewCustomerRequest extends NewCustomer {
  vehicle?: NewVehicle;
}

export type ContactTopic = 'cita' | 'pressupost' | 'consulta' | 'reclamacio' | 'altres';
export type ContactStatus = 'new' | 'read' | 'done';

/** Formulari de contacte públic. */
export interface ContactMessageRequest {
  name: string;
  email: string;
  phone: string | null;
  topic: ContactTopic;
  message: string;
  extra: string | null;
  privacy_accepted: boolean;
}

/** Formulari de contacte tal com el veu el personal al panell. */
export interface AdminContactMessage {
  id: number;
  name: string;
  email: string;
  phone: string | null;
  topic: ContactTopic;
  topic_label: string;
  message: string;
  extra: string | null;
  status: ContactStatus;
  received_at: string;
  handled_by: string | null;
}

/** Servei del catàleg tal com el veu l'administrador (també els inactius). */
export interface AdminService extends Service {
  active: boolean;
  appointments_count: number;
}

/** Dades d'un servei que s'envien en crear-lo o editar-lo. */
export interface ServiceInput {
  name: string;
  description: string;
  duration_minutes: number;
  vehicle_types: VehicleType[];
  active: boolean;
}

export type StaffRole = 'admin' | 'mecanic';

/** Compte del personal tal com el veu l'administrador (mai inclou la contrasenya). */
export interface StaffUser {
  id: number;
  name: string;
  email: string;
  role: StaffRole;
  created_at: string | null;
  /** És el compte amb què s'ha iniciat la sessió. */
  is_current: boolean;
}

/** Dades d'un compte; en editar, la contrasenya només s'envia si es vol canviar. */
export interface StaffUserInput {
  name: string;
  email: string;
  role: StaffRole;
  password?: string;
}
