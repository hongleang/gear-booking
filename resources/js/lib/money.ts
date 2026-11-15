const audFormatter = new Intl.NumberFormat('en-AU', {
  style: 'currency',
  currency: 'AUD'
});

/**
 * Format an amount stored as integer cents as Australian dollars, for example 12345 → "$123.45".
 */
export function formatCents(cents: number): string {
  return audFormatter.format(cents / 100);
}

/**
 * Convert integer cents to a plain dollar string for a form input, for example 12345 → "123.45".
 */
export function centsToDollarInput(cents: number): string {
  return (cents / 100).toFixed(2);
}
