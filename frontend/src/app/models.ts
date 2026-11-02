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
  role: 'admin' | 'client';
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
}
