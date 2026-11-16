import type { BookingStatus, InspectionCondition } from '@/types';

export const bookingStatusLabels: Record<BookingStatus, string> = {
  pending: 'Pending',
  confirmed: 'Confirmed',
  checked_out: 'Checked out',
  returned: 'Returned',
  cancelled: 'Cancelled'
};

/**
 * Button labels for moving a booking into each status.
 */
export const bookingTransitionLabels: Record<BookingStatus, string> = {
  pending: 'Mark pending',
  confirmed: 'Confirm',
  checked_out: 'Check out',
  returned: 'Return',
  cancelled: 'Cancel booking'
};

const MS_PER_DAY = 24 * 60 * 60 * 1000;

function toUtcDay(date: string): number {
  const [year, month, day] = date.split('-').map(Number);

  return Date.UTC(year, month - 1, day);
}

/**
 * Hire days counting both the start and end date, matching BookingPricing on the server.
 * Returns 0 when either date is missing or the range is backwards.
 */
export function inclusiveDays(start: string, end: string): number {
  if (!start || !end) {
    return 0;
  }

  const days = Math.round((toUtcDay(end) - toUtcDay(start)) / MS_PER_DAY) + 1;

  return days > 0 ? days : 0;
}

/**
 * Format a Y-m-d date for display, for example "2026-11-15" → "15 Nov 2026".
 */
export function formatDate(date: string): string {
  return new Intl.DateTimeFormat('en-AU', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC'
  }).format(new Date(toUtcDay(date)));
}

export const inspectionConditionLabels: Record<InspectionCondition, string> = {
  good: 'Good',
  minor_damage: 'Minor damage',
  major_damage: 'Major damage'
};

/**
 * Format an ISO timestamp for display, for example "15 Nov 2026, 2:30 pm".
 */
export function formatDateTime(timestamp: string): string {
  return new Intl.DateTimeFormat('en-AU', {
    dateStyle: 'medium',
    timeStyle: 'short'
  }).format(new Date(timestamp));
}
