<script setup lang="ts">
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import { AlertCircle, CalendarDays, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import {
  calendar,
  create,
  index,
  show
} from '@/actions/App/Http/Controllers/BookingController';
import BookingStatusBadge from '@/components/BookingStatusBadge.vue';
import DataTable from '@/components/DataTable.vue';
import PageHeader from '@/components/PageHeader.vue';
import PaginationNav from '@/components/PaginationNav.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue
} from '@/components/ui/select';
import { useDelayedFlag } from '@/composables/useDelayedFlag';
import { bookingStatusLabels, formatDate } from '@/lib/bookings';
import { formatCents } from '@/lib/money';
import type {
  BookingFilters,
  BookingRecord,
  BookingStatus,
  DataTableColumn,
  PaginatedResource
} from '@/types';

defineOptions({ name: 'BookingsIndexPage' });

const props = defineProps<{
  bookings: PaginatedResource<BookingRecord>;
  filters: BookingFilters;
  statuses: BookingStatus[];
  can: { create: boolean };
}>();

setLayoutProps({
  breadcrumbs: [{ title: 'Dashboard' }, { title: 'Bookings' }]
});

const ALL = 'all';

const columns: DataTableColumn[] = [
  { key: 'id', header: 'Booking' },
  { key: 'customer', header: 'Customer' },
  { key: 'dates', header: 'Dates' },
  { key: 'items', header: 'Items', class: 'text-right' },
  { key: 'total', header: 'Total', class: 'text-right' },
  { key: 'status', header: 'Status' },
  { key: 'actions', header: 'Actions', class: 'text-right' }
];

const status = ref<string>(props.filters.status ?? ALL);
const from = ref(props.filters.from ?? '');
const to = ref(props.filters.to ?? '');

const loading = ref(false);
const showLoader = useDelayedFlag(loading, 300);
const loadError = ref<string | null>(null);

const hasFilters = computed(
  () => status.value !== ALL || from.value !== '' || to.value !== ''
);

function visit(url: string, data: Record<string, string | number> = {}): void {
  router.get(url, data, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['bookings', 'filters'],
    onStart: () => {
      loading.value = true;
      loadError.value = null;
    },
    onError: (errors) => {
      loadError.value =
        Object.values(errors)[0] ?? 'Some filters were not valid.';
    },
    onHttpException: () => {
      loadError.value = 'The bookings could not be loaded.';

      return false;
    },
    onNetworkError: () => {
      loadError.value = 'Could not reach the server. Check your connection.';

      return false;
    },
    onFinish: () => {
      loading.value = false;
    }
  });
}

function reload(): void {
  const params: Record<string, string | number> = {
    per_page: props.filters.per_page
  };

  if (status.value !== ALL) {
    params.status = status.value;
  }

  if (from.value) {
    params.from = from.value;
  }

  if (to.value) {
    params.to = to.value;
  }

  visit(index().url, params);
}

function resetFilters(): void {
  status.value = ALL;
  from.value = '';
  to.value = '';
  reload();
}

function rowKey(row: BookingRecord): number {
  return row.id;
}
</script>

<template>
  <Head title="Bookings" />
  <PageHeader title="Bookings" description="Hire bookings, newest first.">
    <template #actions>
      <div class="flex gap-2">
        <Button variant="outline" as-child>
          <Link :href="calendar()">
            <CalendarDays aria-hidden="true" />
            Availability
          </Link>
        </Button>
        <Button v-if="can.create" as-child>
          <Link :href="create()">
            <Plus aria-hidden="true" />
            New booking
          </Link>
        </Button>
      </div>
    </template>
  </PageHeader>

  <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
    <div class="sm:w-44">
      <label for="booking-status" class="text-sm font-medium">Status</label>
      <Select v-model="status" @update:model-value="reload">
        <SelectTrigger id="booking-status" class="mt-1 w-full">
          <SelectValue placeholder="All statuses" />
        </SelectTrigger>
        <SelectContent>
          <SelectItem :value="ALL">All statuses</SelectItem>
          <SelectItem v-for="value in statuses" :key="value" :value="value">
            {{ bookingStatusLabels[value] }}
          </SelectItem>
        </SelectContent>
      </Select>
    </div>
    <div>
      <label for="booking-from" class="text-sm font-medium">From</label>
      <Input
        id="booking-from"
        v-model="from"
        type="date"
        class="mt-1"
        @change="reload"
      />
    </div>
    <div>
      <label for="booking-to" class="text-sm font-medium">To</label>
      <Input
        id="booking-to"
        v-model="to"
        type="date"
        :min="from || undefined"
        class="mt-1"
        @change="reload"
      />
    </div>
    <Button v-if="hasFilters" variant="ghost" @click="resetFilters">
      Reset
    </Button>
  </div>

  <div
    v-if="loadError"
    role="alert"
    class="border-destructive/50 text-destructive flex items-center gap-3 rounded-lg border p-4 text-sm"
  >
    <AlertCircle class="size-4 shrink-0" aria-hidden="true" />
    <span class="flex-1">{{ loadError }}</span>
    <Button
      variant="outline"
      size="sm"
      @click="hasFilters ? resetFilters() : reload()"
    >
      {{ hasFilters ? 'Reset filters' : 'Try again' }}
    </Button>
  </div>

  <DataTable
    caption="Bookings"
    :columns="columns"
    :rows="bookings.data"
    :row-key="rowKey"
    :loading="showLoader"
  >
    <template #cell="{ row, column }">
      <div v-if="column.key === 'actions'" class="flex justify-end">
        <Button variant="ghost" size="sm" as-child>
          <Link :href="show(row.id)">View</Link>
        </Button>
      </div>
      <BookingStatusBadge
        v-else-if="column.key === 'status'"
        :status="row.status"
      />
      <template v-else-if="column.key === 'id'">#{{ row.id }}</template>
      <template v-else-if="column.key === 'customer'">{{
        row.customer?.name
      }}</template>
      <template v-else-if="column.key === 'dates'">
        {{ formatDate(row.start_date) }} – {{ formatDate(row.end_date) }}
        <span class="text-muted-foreground text-xs">({{ row.days }}d)</span>
      </template>
      <span v-else-if="column.key === 'items'" class="tabular-nums">{{
        row.item_count
      }}</span>
      <span v-else-if="column.key === 'total'" class="tabular-nums">{{
        formatCents(row.total_cents ?? 0)
      }}</span>
    </template>
    <template #empty>
      {{
        hasFilters
          ? 'No bookings match these filters.'
          : 'No bookings yet. Create the first one.'
      }}
    </template>
  </DataTable>

  <PaginationNav
    :meta="bookings.meta"
    :links="bookings.links"
    :disabled="loading"
    @navigate="visit"
  />
</template>
