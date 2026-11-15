<script setup lang="ts">
import { Head, router, setLayoutProps } from '@inertiajs/vue3';
import { AlertCircle } from '@lucide/vue';
import { computed, ref } from 'vue';
import {
  index,
  updateStatus
} from '@/actions/App/Http/Controllers/BookingController';
import BookingStatusBadge from '@/components/BookingStatusBadge.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow
} from '@/components/ui/table';
import { bookingTransitionLabels, formatDate } from '@/lib/bookings';
import { formatCents } from '@/lib/money';
import type { BookingRecord, BookingStatus, ResourceItem } from '@/types';

defineOptions({ name: 'BookingsShowPage' });

const props = defineProps<{
  booking: ResourceItem<BookingRecord>;
  allowedTransitions: BookingStatus[];
}>();

const booking = computed(() => props.booking.data);

setLayoutProps({
  breadcrumbs: [
    { title: 'Dashboard' },
    { title: 'Bookings', href: index() },
    { title: `Booking #${props.booking.data.id}` }
  ]
});

const forwardTransitions = computed(() =>
  props.allowedTransitions.filter((status) => status !== 'cancelled')
);
const canCancel = computed(() =>
  props.allowedTransitions.includes('cancelled')
);

const pendingStatus = ref<BookingStatus | null>(null);
const statusError = ref<string | null>(null);
const confirmCancelOpen = ref(false);

function moveTo(status: BookingStatus): void {
  router.patch(
    updateStatus(booking.value.id).url,
    { status },
    {
      preserveScroll: true,
      onStart: () => {
        pendingStatus.value = status;
        statusError.value = null;
      },
      onError: (errors) => {
        statusError.value =
          errors.status ?? 'The booking status could not be changed.';
        confirmCancelOpen.value = false;
      },
      onSuccess: () => {
        confirmCancelOpen.value = false;
      },
      onFinish: () => {
        pendingStatus.value = null;
      }
    }
  );
}
</script>

<template>
  <Head :title="`Booking #${booking.id}`" />
  <PageHeader
    :title="`Booking #${booking.id}`"
    :description="booking.customer?.name"
  >
    <template #actions>
      <div class="flex flex-wrap items-center gap-2">
        <Button
          v-for="status in forwardTransitions"
          :key="status"
          :disabled="pendingStatus !== null"
          @click="moveTo(status)"
        >
          {{ bookingTransitionLabels[status] }}
        </Button>
        <Button
          v-if="canCancel"
          variant="outline"
          :disabled="pendingStatus !== null"
          @click="confirmCancelOpen = true"
        >
          {{ bookingTransitionLabels.cancelled }}
        </Button>
      </div>
    </template>
  </PageHeader>

  <div
    v-if="statusError"
    role="alert"
    class="border-destructive/50 text-destructive flex items-center gap-3 rounded-lg border p-4 text-sm"
  >
    <AlertCircle class="size-4 shrink-0" aria-hidden="true" />
    {{ statusError }}
  </div>

  <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
    <Card>
      <CardHeader>
        <CardTitle>Equipment</CardTitle>
      </CardHeader>
      <CardContent>
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>Item</TableHead>
              <TableHead>Serial</TableHead>
              <TableHead class="text-right">Daily rate</TableHead>
              <TableHead class="text-right">Subtotal</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            <TableRow v-for="item in booking.items" :key="item.id">
              <TableCell>{{ item.equipment?.name }}</TableCell>
              <TableCell class="font-mono text-xs">{{
                item.equipment?.serial_number
              }}</TableCell>
              <TableCell class="text-right tabular-nums">{{
                formatCents(item.daily_rate_cents)
              }}</TableCell>
              <TableCell class="text-right tabular-nums">{{
                formatCents(item.daily_rate_cents * booking.days)
              }}</TableCell>
            </TableRow>
            <TableRow v-if="!booking.items?.length">
              <TableCell colspan="4" class="text-muted-foreground text-center">
                No equipment on this booking.
              </TableCell>
            </TableRow>
          </TableBody>
        </Table>
      </CardContent>
    </Card>

    <Card class="h-fit">
      <CardHeader>
        <CardTitle>Details</CardTitle>
      </CardHeader>
      <CardContent>
        <dl class="flex flex-col gap-3 text-sm">
          <div class="flex items-center justify-between">
            <dt class="text-muted-foreground">Status</dt>
            <dd><BookingStatusBadge :status="booking.status" /></dd>
          </div>
          <div class="flex justify-between gap-4">
            <dt class="text-muted-foreground">Customer</dt>
            <dd class="text-right">
              {{ booking.customer?.name }}
              <span class="text-muted-foreground block text-xs">{{
                booking.customer?.email
              }}</span>
            </dd>
          </div>
          <div class="flex justify-between">
            <dt class="text-muted-foreground">Dates</dt>
            <dd class="text-right">
              {{ formatDate(booking.start_date) }} –
              {{ formatDate(booking.end_date) }}
            </dd>
          </div>
          <div class="flex justify-between">
            <dt class="text-muted-foreground">Days</dt>
            <dd class="tabular-nums">{{ booking.days }}</dd>
          </div>
          <div
            class="flex justify-between border-t pt-3 text-base font-semibold"
          >
            <dt>Total</dt>
            <dd class="tabular-nums">
              {{ formatCents(booking.total_cents ?? 0) }}
            </dd>
          </div>
        </dl>
      </CardContent>
    </Card>
  </div>

  <ConfirmDialog
    v-model:open="confirmCancelOpen"
    title="Cancel this booking?"
    description="The equipment will be released for these dates. Cancelled bookings cannot be reopened."
    confirm-label="Cancel booking"
    destructive
    :processing="pendingStatus === 'cancelled'"
    @confirm="moveTo('cancelled')"
  />
</template>
