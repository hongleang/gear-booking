<script setup lang="ts">
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import {
  create,
  destroy,
  edit,
  index,
  show
} from '@/actions/App/Http/Controllers/UserController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
import PageHeader from '@/components/PageHeader.vue';
import PaginationNav from '@/components/PaginationNav.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDelayedFlag } from '@/composables/useDelayedFlag';
import type {
  DataTableColumn,
  DataTableSort,
  PaginatedResource,
  UserFilters,
  UserRecord
} from '@/types';

defineOptions({ name: 'UsersIndexPage' });

const props = defineProps<{
  users: PaginatedResource<UserRecord>;
  filters: UserFilters;
}>();

setLayoutProps({
  breadcrumbs: [{ title: 'Dashboard' }, { title: 'Users' }]
});

const columns: DataTableColumn[] = [
  { key: 'first_name', header: 'First name', sortable: true },
  { key: 'last_name', header: 'Last name', sortable: true },
  { key: 'email', header: 'Email', sortable: true },
  { key: 'actions', header: 'Actions', class: 'text-right' }
];

const search = ref(props.filters.search);
const loading = ref(false);
const showLoader = useDelayedFlag(loading, 300);
const sort = ref<DataTableSort>({
  key: props.filters.sort,
  direction: props.filters.direction
});

function visit(url: string, data: Record<string, string | number> = {}): void {
  router.get(url, data, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['users', 'filters'],
    onStart: () => {
      loading.value = true;
    },
    onFinish: () => {
      loading.value = false;
    }
  });
}

function reload(overrides: Partial<UserFilters> = {}): void {
  const params: Record<string, string | number> = {
    sort: sort.value.key,
    direction: sort.value.direction,
    per_page: props.filters.per_page,
    ...overrides
  };

  if (search.value) {
    params.search = search.value;
  }

  visit(index().url, params);
}

watchDebounced(search, () => reload(), { debounce: 300 });

function toggleSort(key: string): void {
  sort.value =
    sort.value.key === key && sort.value.direction === 'asc'
      ? { key, direction: 'desc' }
      : { key, direction: 'asc' };

  reload();
}

const userToDelete = ref<UserRecord | null>(null);
const confirmOpen = ref(false);
const deleting = ref(false);

function askToDelete(user: UserRecord): void {
  userToDelete.value = user;
  confirmOpen.value = true;
}

function confirmDelete(): void {
  const user = userToDelete.value;

  if (!user) {
    return;
  }

  router.delete(destroy(user.id).url, {
    preserveScroll: true,
    onStart: () => {
      deleting.value = true;
    },
    onSuccess: () => {
      confirmOpen.value = false;
    },
    onFinish: () => {
      deleting.value = false;
    }
  });
}

function cellText(row: UserRecord, column: DataTableColumn): string {
  return String(row[column.key as keyof UserRecord] ?? '');
}

function rowKey(row: UserRecord): number {
  return row.id;
}
</script>

<template>
  <Head title="Users" />
  <PageHeader title="Users" description="Manage the people who can sign in.">
    <template #actions>
      <Button as-child>
        <Link :href="create()">
          <Plus aria-hidden="true" />
          New user
        </Link>
      </Button>
    </template>
  </PageHeader>

  <div class="max-w-sm">
    <label for="user-search" class="sr-only">Search users</label>
    <Input
      id="user-search"
      v-model="search"
      type="search"
      placeholder="Search by name or email"
    />
  </div>

  <DataTable
    caption="Users"
    :columns="columns"
    :rows="users.data"
    :row-key="rowKey"
    :loading="showLoader"
    :sort="sort"
    @sort="toggleSort"
  >
    <template #cell="{ row, column }">
      <div v-if="column.key === 'actions'" class="flex justify-end gap-1">
        <Button variant="ghost" size="sm" as-child>
          <Link :href="show(row.id)">View</Link>
        </Button>
        <Button variant="ghost" size="sm" as-child>
          <Link :href="edit(row.id)">Edit</Link>
        </Button>
        <Button variant="ghost" size="sm" @click="askToDelete(row)">
          Delete
        </Button>
      </div>
      <template v-else>{{ cellText(row, column) }}</template>
    </template>
    <template #empty>
      {{
        search
          ? 'No users match your search.'
          : 'No users yet. Create the first one.'
      }}
    </template>
  </DataTable>

  <PaginationNav
    :meta="users.meta"
    :links="users.links"
    :disabled="loading"
    @navigate="visit"
  />

  <ConfirmDialog
    v-model:open="confirmOpen"
    title="Delete this user?"
    :description="
      userToDelete
        ? `${userToDelete.first_name} ${userToDelete.last_name} will be permanently deleted. This cannot be undone.`
        : ''
    "
    confirm-label="Delete"
    destructive
    :processing="deleting"
    @confirm="confirmDelete"
  />
</template>
