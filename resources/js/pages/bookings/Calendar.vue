<script setup lang="ts">
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import { AlertCircle, Loader2 } from '@lucide/vue';
import { ref } from 'vue';
import { index, show } from '@/actions/App/Http/Controllers/BookingController';
import PageHeader from '@/components/PageHeader.vue';
import PaginationNav from '@/components/PaginationNav.vue';
import { Button } from '@/components/ui/button';
import { useDelayedFlag } from '@/composables/useDelayedFlag';
import { bookingStatusLabels, formatDate } from '@/lib/bookings';
import type { CalendarBooking, CalendarRow, PaginatedResource } from '@/types';

defineOptions({ name: 'BookingsCalendarPage' });

defineProps<{
  equipment: PaginatedResource<CalendarRow>;
  days: string[];
}>();

setLayoutProps({
  breadcrumbs: [
    { title: 'Dashboard' },
    { title: 'Bookings', href: index() },
    { title: 'Availability' }
  ]
});

const loading = ref(false);
const showLoader = useDelayedFlag(loading, 300);
const loadError = ref<string | null>(null);

function visit(url: string): void {
  router.get(
    url,
    {},
    {
      preserveScroll: true,
      only: ['equipment', 'days'],
      onStart: () => {
        loading.value = true;
        loadError.value = null;
      },
      onHttpException: () => {
        loadError.value = 'The calendar could not be loaded.';

        return false;
      },
      onNetworkError: () => {
        loadError.value = 'Could not reach the server. Check your connection.';

        return false;
      },
      onFinish: () => {
        loading.value = false;
      }
    }
  );
}

function currentUrl(): string {
  return window.location.href;
}

function bookingOn(row: CalendarRow, day: string): CalendarBooking | undefined {
  return row.bookings.find(
    (booking) => booking.start_date <= day && booking.end_date >= day
  );
}

function dayLabel(day: string): { weekday: string; date: string } {
  const date = new Date(`${day}T00:00:00Z`);

  return {
    weekday: new Intl.DateTimeFormat('en-AU', {
      weekday: 'narrow',
      timeZone: 'UTC'
    }).format(date),
    date: String(date.getUTCDate())
  };
}

function isWeekend(day: string): boolean {
  const weekday = new Date(`${day}T00:00:00Z`).getUTCDay();

  return weekday === 0 || weekday === 6;
}

function cellTitle(booking: CalendarBooking): string {
  return `#${booking.id} · ${booking.customer} · ${bookingStatusLabels[booking.status]} · ${formatDate(booking.start_date)} – ${formatDate(booking.end_date)}`;
}
</script>

<template>
  <Head title="Availability" />
  <PageHeader
    title="Availability"
    :description="
      days.length
        ? `Booked days for the next ${days.length} days, from ${formatDate(days[0])} to ${formatDate(days[days.length - 1])}.`
        : ''
    "
  />

  <div class="text-muted-foreground flex flex-wrap items-center gap-4 text-xs">
    <span class="flex items-center gap-1.5">
      <span class="bg-primary size-3 rounded-sm" aria-hidden="true" />Booked
    </span>
    <span class="flex items-center gap-1.5">
      <span
        class="bg-muted-foreground/30 size-3 rounded-sm"
        aria-hidden="true"
      />In maintenance
    </span>
    <span class="flex items-center gap-1.5">
      <span
        class="bg-background size-3 rounded-sm border"
        aria-hidden="true"
      />Free
    </span>
  </div>

  <div
    v-if="loadError"
    role="alert"
    class="border-destructive/50 text-destructive flex items-center gap-3 rounded-lg border p-4 text-sm"
  >
    <AlertCircle class="size-4 shrink-0" aria-hidden="true" />
    <span class="flex-1">{{ loadError }}</span>
    <Button variant="outline" size="sm" @click="visit(currentUrl())">
      Try again
    </Button>
  </div>

  <div class="bg-card relative rounded-lg border" :aria-busy="showLoader">
    <p
      v-if="equipment.data.length === 0"
      class="text-muted-foreground p-8 text-center text-sm"
    >
      No equipment in service yet.
    </p>
    <div v-else class="overflow-x-auto">
      <table class="w-full border-separate border-spacing-0 text-xs">
        <caption class="sr-only">
          Equipment bookings by day
        </caption>
        <thead>
          <tr>
            <th
              scope="col"
              class="bg-card sticky left-0 z-10 min-w-48 border-b px-3 py-2 text-left font-medium"
            >
              Equipment
            </th>
            <th
              v-for="day in days"
              :key="day"
              scope="col"
              class="min-w-7 border-b px-0 py-2 text-center font-normal"
              :class="isWeekend(day) ? 'text-muted-foreground' : ''"
            >
              <span class="block">{{ dayLabel(day).weekday }}</span>
              <span class="block font-medium">{{ dayLabel(day).date }}</span>
            </th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in equipment.data" :key="row.id">
            <th
              scope="row"
              class="bg-card sticky left-0 z-10 border-b px-3 py-2 text-left font-normal"
            >
              <span class="block font-medium">{{ row.name }}</span>
              <span class="text-muted-foreground block"
                >{{ row.category }} ·
                <span class="font-mono">{{ row.serial_number }}</span></span
              >
            </th>
            <td v-for="day in days" :key="day" class="border-b p-0.5">
              <span
                v-if="row.status === 'maintenance'"
                class="bg-muted-foreground/30 block h-6 rounded-sm"
                title="In maintenance"
              >
                <span class="sr-only"
                  >{{ formatDate(day) }}: in maintenance</span
                >
              </span>
              <Link
                v-else-if="bookingOn(row, day)"
                :href="show(bookingOn(row, day)!.id)"
                class="bg-primary focus-visible:ring-ring block h-6 rounded-sm focus-visible:ring-2 focus-visible:outline-none"
                :title="cellTitle(bookingOn(row, day)!)"
              >
                <span class="sr-only"
                  >{{ formatDate(day) }}: booked,
                  {{ cellTitle(bookingOn(row, day)!) }}</span
                >
              </Link>
              <span v-else class="block h-6 rounded-sm border border-dashed">
                <span class="sr-only">{{ formatDate(day) }}: free</span>
              </span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div
      v-if="showLoader"
      role="status"
      class="bg-background/60 absolute inset-0 flex items-center justify-center rounded-lg"
    >
      <Loader2 class="text-primary size-6 animate-spin" aria-hidden="true" />
      <span class="sr-only">Loading</span>
    </div>
  </div>

  <PaginationNav
    :meta="equipment.meta"
    :links="equipment.links"
    :disabled="loading"
    @navigate="visit"
  />
</template>
