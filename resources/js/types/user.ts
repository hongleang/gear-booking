export interface UserRecord {
  id: number;
  first_name: string;
  last_name: string;
  email: string;
  mobile_phone: string | null;
  email_verified_at: string | null;
  created_at: string | null;
}

export interface UserFormData {
  first_name: string;
  last_name: string;
  mobile_phone: string;
  email: string;
}

export interface UserFilters {
  search: string;
  sort: string;
  direction: 'asc' | 'desc';
  per_page: number;
}
