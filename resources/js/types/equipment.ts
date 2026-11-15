export type EquipmentStatus = 'available' | 'maintenance' | 'retired';

export interface EquipmentCategoryOption {
  id: number;
  name: string;
}

export interface EquipmentRecord {
  id: number;
  equipment_category_id: number;
  category?: EquipmentCategoryOption;
  name: string;
  serial_number: string;
  daily_rate_cents: number;
  status: EquipmentStatus;
  notes: string | null;
  can: {
    update: boolean;
    retire: boolean;
  };
}

export interface EquipmentFormData {
  equipment_category_id: number | null;
  name: string;
  serial_number: string;
  daily_rate: string;
  status: Exclude<EquipmentStatus, 'retired'>;
  notes: string;
}

export interface EquipmentFilters {
  search: string;
  category_id: number | null;
  status: EquipmentStatus | null;
  sort: string;
  direction: 'asc' | 'desc';
  per_page: number;
}
