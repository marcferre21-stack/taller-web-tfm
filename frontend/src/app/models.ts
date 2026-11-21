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

export interface QuoteInput {
  customer_id: number;
  vehicle_id: number;
  valid_until: string | null;
  tax_rate: number;
  notes: string | null;
  lines: QuoteLine[];
}
