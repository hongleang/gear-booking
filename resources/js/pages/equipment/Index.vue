<script setup lang="ts">
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { AlertCircle, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import {
  create,
  edit,
  index,
  retire
} from '@/actions/App/Http/Controllers/EquipmentController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
import PageHeader from '@/components/PageHeader.vue';
import PaginationNav from '@/components/PaginationNav.vue';
import { Badge } from '@/components/ui/badge';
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
import { formatCents } from '@/lib/money';
import type {
  DataTableColumn,
  DataTableSort,
  EquipmentCategoryOption,
  EquipmentFilters,
  EquipmentRecord,
  EquipmentStatus,
  PaginatedResource,
  ResourceItem
} from '@/types';

defineOptions({ name: 'EquipmentIndexPage' });

const props = defineProps<{
  equipment: PaginatedResource<EquipmentRecord>;
  filters: EquipmentFilters;
  categories: ResourceItem<EquipmentCategoryOption[]>;
  statuses: EquipmentStatus[];
  can: { create: boolean };
}>();

setLayoutProps({
  breadcrumbs: [{ title: 'Dashboard' }, { title: 'Equipment' }]
});

const ALL = 'all';

const columns: DataTableColumn[] = [
  { key: 'name', header: 'Name', sortable: true },
  { key: 'serial_number', header: 'Serial', sortable: true },
  { key: 'category', header: 'Category' },
  { key: 'daily_rate_cents', header: 'Daily rate', sortable: true },
  { key: 'status', header: 'Status', sortable: true },
  { key: 'actions', header: 'Actions', class: 'text-right' }
];

const statusLabels: Record<EquipmentStatus, string> = {
  available: 'Available',
  maintenance: 'Maintenance',
  retired: 'Retired'
};

const statusVariants: Record<
  EquipmentStatus,
  'default' | 'secondary' | 'outline'
> = {
  available: 'default',
  maintenance: 'secondary',
  retired: 'outline'
};

const search = ref(props.filters.search);
const category = ref(
  props.filters.category_id === null ? ALL : String(props.filters.category_id)
);
const status = ref<string>(props.filters.status ?? ALL);
const sort = ref<DataTableSort>({
  key: props.filters.sort,
  direction: props.filters.direction
});

const loading = ref(false);
const showLoader = useDelayedFlag(loading, 300);
const loadError = ref<string | null>(null);

const hasFilters = computed(
  () => search.value !== '' || category.value !== ALL || status.value !== ALL
);

function visit(url: string, data: Record<string, string | number> = {}): void {
  router.get(url, data, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['equipment', 'filters'],
    onStart: () => {
      loading.value = true;
      loadError.value = null;
    },
    onError: () => {
      loadError.value =
        'Some filters were not valid. Reset them and try again.';
    },
    onHttpException: () => {
      loadError.value = 'The equipment list could not be loaded.';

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
    sort: sort.value.key,
    direction: sort.value.direction,
    per_page: props.filters.per_page
  };

  if (search.value) {
    params.search = search.value;
  }

  if (category.value !== ALL) {
    params.category_id = category.value;
  }

  if (status.value !== ALL) {
    params.status = status.value;
  }

  visit(index().url, params);
}

watchDebounced(search, () => reload(), { debounce: 300 });

function onFilterChange(): void {
  reload();
}

function resetFilters(): void {
  search.value = '';
  category.value = ALL;
  status.value = ALL;
  reload();
}

function toggleSort(key: string): void {
  sort.value =
    sort.value.key === key && sort.value.direction === 'asc'
      ? { key, direction: 'desc' }
      : { key, direction: 'asc' };

  reload();
}

const itemToRetire = ref<EquipmentRecord | null>(null);
const confirmOpen = ref(false);
const retiring = ref(false);

function askToRetire(item: EquipmentRecord): void {
  itemToRetire.value = item;
  confirmOpen.value = true;
}

function confirmRetire(): void {
  const item = itemToRetire.value;

  if (!item) {
    return;
  }

  router.patch(
    retire(item.id).url,
    {},
    {
      preserveScroll: true,
      onStart: () => {
        retiring.value = true;
      },
      onSuccess: () => {
        confirmOpen.value = false;
      },
      onFinish: () => {
        retiring.value = false;
      }
    }
  );
}

function rowKey(row: EquipmentRecord): number {
  return row.id;
}
</script>

<template>
  <Head title="Equipment" />
  <PageHeader title="Equipment" description="The gear available for hire.">
    <template v-if="can.create" #actions>
      <Button as-child>
        <Link :href="create()">
          <Plus aria-hidden="true" />
          New equipment
        </Link>
      </Button>
    </template>
  </PageHeader>

  <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
    <div class="sm:max-w-sm sm:flex-1">
      <label for="equipment-search" class="sr-only">Search equipment</label>
      <Input
        id="equipment-search"
        v-model="search"
        type="search"
        placeholder="Search by name or serial"
      />
    </div>
    <div class="sm:w-48">
      <label for="equipment-category" class="sr-only">Category</label>
      <Select v-model="category" @update:model-value="onFilterChange">
        <SelectTrigger id="equipment-category" class="w-full">
          <SelectValue placeholder="All categories" />
        </SelectTrigger>
        <SelectContent>
          <SelectItem :value="ALL">All categories</SelectItem>
          <SelectItem
            v-for="option in categories.data"
            :key="option.id"
            :value="String(option.id)"
          >
            {{ option.name }}
          </SelectItem>
        </SelectContent>
      </Select>
    </div>
    <div class="sm:w-44">
      <label for="equipment-status" class="sr-only">Status</label>
      <Select v-model="status" @update:model-value="onFilterChange">
        <SelectTrigger id="equipment-status" class="w-full">
          <SelectValue placeholder="In service" />
        </SelectTrigger>
        <SelectContent>
          <SelectItem :value="ALL">In service</SelectItem>
          <SelectItem v-for="value in statuses" :key="value" :value="value">
            {{ statusLabels[value] }}
          </SelectItem>
        </SelectContent>
      </Select>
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
    caption="Equipment"
    :columns="columns"
    :rows="equipment.data"
    :row-key="rowKey"
    :loading="showLoader"
    :sort="sort"
    @sort="toggleSort"
  >
    <template #cell="{ row, column }">
      <div v-if="column.key === 'actions'" class="flex justify-end gap-1">
        <Button v-if="row.can.update" variant="ghost" size="sm" as-child>
          <Link :href="edit(row.id)">Edit</Link>
        </Button>
        <Button
          v-if="row.can.retire"
          variant="ghost"
          size="sm"
          @click="askToRetire(row)"
        >
          Retire
        </Button>
      </div>
      <Badge
        v-else-if="column.key === 'status'"
        :variant="statusVariants[row.status]"
      >
        {{ statusLabels[row.status] }}
      </Badge>
      <template v-else-if="column.key === 'category'">
        {{ row.category?.name ?? '' }}
      </template>
      <template v-else-if="column.key === 'daily_rate_cents'">
        {{ formatCents(row.daily_rate_cents) }}
      </template>
      <span
        v-else-if="column.key === 'serial_number'"
        class="font-mono text-xs"
      >
        {{ row.serial_number }}
      </span>
      <template v-else>{{ row.name }}</template>
    </template>
    <template #empty>
      {{
        hasFilters
          ? 'No equipment matches these filters.'
          : 'No equipment yet. Add the first item.'
      }}
    </template>
  </DataTable>

  <PaginationNav
    :meta="equipment.meta"
    :links="equipment.links"
    :disabled="loading"
    @navigate="visit"
  />

  <ConfirmDialog
    v-model:open="confirmOpen"
    title="Retire this equipment?"
    :description="
      itemToRetire
        ? `${itemToRetire.name} (${itemToRetire.serial_number}) will be taken out of service and can no longer be edited.`
        : ''
    "
    confirm-label="Retire"
    destructive
    :processing="retiring"
    @confirm="confirmRetire"
  />
</template>
