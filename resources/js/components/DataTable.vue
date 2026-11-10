<script setup lang="ts" generic="T">
import { ArrowDown, ArrowUp, ArrowUpDown } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow
} from '@/components/ui/table';
import type { DataTableColumn, DataTableSort } from '@/types';

defineOptions({ name: 'DataTable' });

const props = withDefaults(
  defineProps<{
    columns: DataTableColumn[];
    rows: T[];
    rowKey: (row: T) => string | number;
    loading?: boolean;
    sort?: DataTableSort | null;
    skeletonRows?: number;
    caption?: string;
  }>(),
  { loading: false, sort: null, skeletonRows: 5, caption: '' }
);

const emit = defineEmits<{
  sort: [key: string];
}>();

defineSlots<{
  cell(props: { row: T; column: DataTableColumn }): unknown;
  empty(): unknown;
}>();

function ariaSort(
  column: DataTableColumn
): 'ascending' | 'descending' | 'none' | undefined {
  if (!column.sortable) {
    return undefined;
  }

  if (props.sort?.key !== column.key) {
    return 'none';
  }

  return props.sort.direction === 'asc' ? 'ascending' : 'descending';
}
</script>

<template>
  <div class="bg-card rounded-lg border">
    <Table>
      <caption v-if="caption" class="sr-only">
        {{
          caption
        }}
      </caption>
      <TableHeader>
        <TableRow>
          <TableHead
            v-for="column in columns"
            :key="column.key"
            :class="column.class"
            :aria-sort="ariaSort(column)"
          >
            <Button
              v-if="column.sortable"
              type="button"
              variant="ghost"
              size="sm"
              class="-ml-3"
              @click="emit('sort', column.key)"
            >
              {{ column.header }}
              <ArrowUp
                v-if="sort?.key === column.key && sort.direction === 'asc'"
                aria-hidden="true"
              />
              <ArrowDown
                v-else-if="sort?.key === column.key"
                aria-hidden="true"
              />
              <ArrowUpDown v-else class="opacity-50" aria-hidden="true" />
            </Button>
            <template v-else>{{ column.header }}</template>
          </TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <template v-if="loading">
          <TableRow v-for="n in skeletonRows" :key="`skeleton-${n}`">
            <TableCell v-for="column in columns" :key="column.key">
              <Skeleton class="h-4 w-full max-w-40" />
            </TableCell>
          </TableRow>
        </template>
        <TableRow v-else-if="rows.length === 0">
          <TableCell
            :colspan="columns.length"
            class="text-muted-foreground h-24 text-center"
          >
            <slot name="empty">No results.</slot>
          </TableCell>
        </TableRow>
        <template v-else>
          <TableRow v-for="row in rows" :key="rowKey(row)">
            <TableCell
              v-for="column in columns"
              :key="column.key"
              :class="column.class"
            >
              <slot name="cell" :row="row" :column="column" />
            </TableCell>
          </TableRow>
        </template>
      </TableBody>
    </Table>
  </div>
</template>
