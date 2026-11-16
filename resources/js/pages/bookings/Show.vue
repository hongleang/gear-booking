<script setup lang="ts">
import { Head, router, setLayoutProps } from '@inertiajs/vue3';
import { AlertCircle, PackageCheck, PackageOpen } from '@lucide/vue';
import { computed, ref } from 'vue';
import {
  checkOut,
  index,
  returnMethod,
  updateStatus
} from '@/actions/App/Http/Controllers/BookingController';
import BookingStatusBadge from '@/components/BookingStatusBadge.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import InspectionForm from '@/components/InspectionForm.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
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
import {
  bookingTransitionLabels,
  formatDate,
  formatDateTime,
  inspectionConditionLabels
} from '@/lib/bookings';
import { formatCents } from '@/lib/money';
import type {
  BookingItemRecord,
  BookingRecord,
  BookingStatus,
  InspectionCondition,
  InspectionRecord,
  InspectionType,
  ResourceItem
} from '@/types';

defineOptions({ name: 'BookingsShowPage' });

const props = defineProps<{
  booking: ResourceItem<BookingRecord>;
  allowedTransitions: BookingStatus[];
  can: { checkOut: boolean; return: boolean };
  checkOutOpensOn: string | null;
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

const inspecting = ref<InspectionType | null>(null);

const conditionVariants: Record<
  InspectionCondition,
  'default' | 'secondary' | 'destructive'
> = {
  good: 'secondary',
  minor_damage: 'default',
  major_damage: 'destructive'
};

function inspectionFor(
  item: BookingItemRecord,
  type: InspectionType
): InspectionRecord | undefined {
  return item.inspections?.find((inspection) => inspection.type === type);
}

const hasInspections = computed(() =>
  (booking.value.items ?? []).some((item) => item.inspections?.length)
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
          v-if="can.checkOut && inspecting === null"
          @click="inspecting = 'checkout'"
        >
          <PackageOpen aria-hidden="true" />
          Check out
        </Button>
        <Button
          v-if="can.return && inspecting === null"
          @click="inspecting = 'return'"
        >
          <PackageCheck aria-hidden="true" />
          Return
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

  <p
    v-if="checkOutOpensOn"
    class="text-muted-foreground rounded-lg border border-dashed p-3 text-sm"
  >
    Check-out opens on {{ formatDate(checkOutOpensOn) }}, the booking's start
    date.
  </p>

  <Card v-if="inspecting">
    <CardHeader>
      <CardTitle>{{
        inspecting === 'checkout' ? 'Check out' : 'Return'
      }}</CardTitle>
    </CardHeader>
    <CardContent>
      <InspectionForm
        :items="booking.items ?? []"
        :submit-url="
          inspecting === 'checkout'
            ? checkOut(booking.id).url
            : returnMethod(booking.id).url
        "
        :submit-label="
          inspecting === 'checkout' ? 'Confirm check-out' : 'Confirm return'
        "
        :intro="
          inspecting === 'checkout'
            ? 'Record the condition of every item as it leaves, with at least one photo each.'
            : 'Record the condition of every item as it comes back, with at least one photo each.'
        "
        @cancel="inspecting = null"
      />
    </CardContent>
  </Card>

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
          <div v-if="booking.checked_out_at" class="flex justify-between">
            <dt class="text-muted-foreground">Checked out</dt>
            <dd class="text-right">
              {{ formatDateTime(booking.checked_out_at) }}
            </dd>
          </div>
          <div v-if="booking.returned_at" class="flex justify-between">
            <dt class="text-muted-foreground">Returned</dt>
            <dd class="text-right">
              {{ formatDateTime(booking.returned_at) }}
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

  <Card v-if="hasInspections">
    <CardHeader>
      <CardTitle>Inspections</CardTitle>
    </CardHeader>
    <CardContent class="flex flex-col gap-4">
      <section
        v-for="item in booking.items"
        :key="item.id"
        class="flex flex-col gap-3 rounded-lg border p-4"
        :aria-label="`Inspections for ${item.equipment?.name ?? 'item'}`"
      >
        <h3 class="text-sm font-medium">
          {{ item.equipment?.name }}
          <span class="text-muted-foreground font-mono text-xs">{{
            item.equipment?.serial_number
          }}</span>
        </h3>
        <div class="grid gap-4 sm:grid-cols-2">
          <div
            v-for="type in ['checkout', 'return'] as const"
            :key="type"
            class="flex flex-col gap-2 text-sm"
          >
            <span class="text-muted-foreground text-xs uppercase">{{
              type === 'checkout' ? 'Check-out' : 'Return'
            }}</span>
            <template v-if="inspectionFor(item, type)">
              <div class="flex flex-wrap items-center gap-2">
                <Badge
                  :variant="
                    conditionVariants[inspectionFor(item, type)!.condition]
                  "
                >
                  {{
                    inspectionConditionLabels[
                      inspectionFor(item, type)!.condition
                    ]
                  }}
                </Badge>
                <span class="text-muted-foreground text-xs">
                  {{ inspectionFor(item, type)!.performer?.first_name }}
                  {{ inspectionFor(item, type)!.performer?.last_name }} ·
                  {{ formatDateTime(inspectionFor(item, type)!.performed_at) }}
                </span>
              </div>
              <p v-if="inspectionFor(item, type)!.notes">
                {{ inspectionFor(item, type)!.notes }}
              </p>
              <ul class="flex flex-wrap gap-2" aria-label="Photos">
                <li
                  v-for="(photo, photoIndex) in inspectionFor(item, type)!
                    .photos"
                  :key="photo.id"
                >
                  <a
                    :href="photo.url"
                    target="_blank"
                    rel="noopener"
                    class="focus-visible:ring-ring block rounded-md focus-visible:ring-2 focus-visible:outline-none"
                  >
                    <img
                      :src="photo.url"
                      :alt="`${type === 'checkout' ? 'Check-out' : 'Return'} photo ${photoIndex + 1} of ${item.equipment?.name ?? 'item'}`"
                      loading="lazy"
                      class="size-16 rounded-md border object-cover"
                    />
                  </a>
                </li>
              </ul>
            </template>
            <p v-else class="text-muted-foreground">Not recorded.</p>
          </div>
        </div>
      </section>
    </CardContent>
  </Card>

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
