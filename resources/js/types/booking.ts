export type BookingStatus =
  'pending' | 'confirmed' | 'active' | 'completed' | 'cancelled';

export interface CustomerOption {
  id: number;
  name: string;
  email: string;
  phone: string | null;
}

export interface BookingItemRecord {
  id: number;
  equipment_id: number;
  daily_rate_cents: number;
  equipment?: {
    id: number;
    name: string;
    serial_number: string;
  };
}

export interface BookingRecord {
  id: number;
  status: BookingStatus;
  start_date: string;
  end_date: string;
  days: number;
  deposit_cents: number;
  notes: string | null;
  customer?: CustomerOption;
  item_count?: number;
  total_cents?: number;
  items?: BookingItemRecord[];
}

export interface BookingFilters {
  status: BookingStatus | null;
  from: string | null;
  to: string | null;
  per_page: number;
}

export interface BookingFormData {
  customer_id: number | null;
  start_date: string;
  end_date: string;
  equipment_ids: number[];
}

export interface CalendarBooking {
  id: number;
  status: BookingStatus;
  start_date: string;
  end_date: string;
  customer: string;
}

export interface CalendarRow {
  id: number;
  name: string;
  serial_number: string;
  status: 'available' | 'maintenance' | 'retired';
  category: string;
  bookings: CalendarBooking[];
}
