<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { bookingStatusLabels } from '@/lib/bookings';
import type { BookingStatus } from '@/types';

defineOptions({ name: 'BookingStatusBadge' });

defineProps<{
  status: BookingStatus;
}>();

const variants: Record<
  BookingStatus,
  'default' | 'secondary' | 'outline' | 'destructive'
> = {
  pending: 'outline',
  confirmed: 'secondary',
  checked_out: 'default',
  returned: 'outline',
  cancelled: 'destructive'
};
</script>

<template>
  <Badge :variant="variants[status]">{{ bookingStatusLabels[status] }}</Badge>
</template>
