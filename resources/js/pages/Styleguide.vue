<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
import FormField from '@/components/FormField.vue';
import PageHeader from '@/components/PageHeader.vue';
import RepeaterList from '@/components/RepeaterList.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import type { DataTableColumn, DataTableSort } from '@/types';

defineOptions({ name: 'StyleguidePage' });

setLayoutProps({
  breadcrumbs: [{ title: 'Dashboard' }, { title: 'Styleguide' }]
});

interface DemoRow {
  id: number;
  name: string;
  role: string;
}

interface DemoItem {
  id: number;
  label: string;
}

const colourTokens = [
  'background',
  'foreground',
  'card',
  'primary',
  'secondary',
  'muted',
  'accent',
  'success',
  'warning',
  'destructive',
  'border',
  'ring'
] as const;

const tokenClasses: Record<(typeof colourTokens)[number], string> = {
  background: 'bg-background',
  foreground: 'bg-foreground',
  card: 'bg-card',
  primary: 'bg-primary',
  secondary: 'bg-secondary',
  muted: 'bg-muted',
  accent: 'bg-accent',
  success: 'bg-success',
  warning: 'bg-warning',
  destructive: 'bg-destructive',
  border: 'bg-border',
  ring: 'bg-ring'
};

const columns: DataTableColumn[] = [
  { key: 'name', header: 'Name', sortable: true },
  { key: 'role', header: 'Role', sortable: true }
];

const rows = ref<DemoRow[]>([
  { id: 1, name: 'Ada Lovelace', role: 'Admin' },
  { id: 2, name: 'Grace Hopper', role: 'Editor' },
  { id: 3, name: 'Alan Turing', role: 'Viewer' }
]);

const sort = ref<DataTableSort | null>({ key: 'name', direction: 'asc' });

const sortedRows = computed(() => {
  const current = sort.value;

  if (!current) {
    return rows.value;
  }

  const key = current.key as keyof DemoRow;
  const direction = current.direction === 'asc' ? 1 : -1;

  return [...rows.value].sort(
    (a, b) => String(a[key]).localeCompare(String(b[key])) * direction
  );
});

function toggleSort(key: string): void {
  sort.value =
    sort.value?.key === key && sort.value.direction === 'asc'
      ? { key, direction: 'desc' }
      : { key, direction: 'asc' };
}

function cellValue(row: DemoRow, column: DataTableColumn): string {
  return String(row[column.key as keyof DemoRow]);
}

const emptyItems = ref<DemoItem[]>([]);
const singleItem = ref<DemoItem[]>([{ id: 1, label: 'Only item' }]);
const manyItems = ref<DemoItem[]>([
  { id: 1, label: 'First' },
  { id: 2, label: 'Second' },
  { id: 3, label: 'Third' }
]);

let nextItemId = 100;

function addItem(list: DemoItem[]): void {
  nextItemId += 1;
  list.push({ id: nextItemId, label: `Item ${nextItemId}` });
}

function removeItem(list: DemoItem[], index: number): void {
  list.splice(index, 1);
}

function moveItem(list: DemoItem[], from: number, to: number): void {
  const [moved] = list.splice(from, 1);
  list.splice(to, 0, moved);
}

function itemKey(item: DemoItem): number {
  return item.id;
}

function rowKey(row: DemoRow): number {
  return row.id;
}

const confirmOpen = ref(false);
const destructiveOpen = ref(false);
</script>

<template>
  <Head title="Styleguide" />
  <PageHeader
    title="Styleguide"
    description="Every shared component in all of its states. Local environment only."
  >
    <template #actions>
      <Button variant="outline" @click="toast.success('Saved successfully')">
        Show toast
      </Button>
    </template>
  </PageHeader>

  <Card>
    <CardHeader>
      <CardTitle>Colour tokens</CardTitle>
      <CardDescription>
        Defined once in resources/css/app.css, light and dark.
      </CardDescription>
    </CardHeader>
    <CardContent class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
      <div
        v-for="token in colourTokens"
        :key="token"
        class="flex flex-col gap-1"
      >
        <div class="h-12 rounded-md border" :class="tokenClasses[token]" />
        <span class="text-muted-foreground text-xs">{{ token }}</span>
      </div>
    </CardContent>
  </Card>

  <Card>
    <CardHeader>
      <CardTitle>Typography and radius</CardTitle>
    </CardHeader>
    <CardContent class="flex flex-col gap-3">
      <p class="text-3xl font-semibold tracking-tight">Heading 1</p>
      <p class="text-xl font-semibold">Heading 2</p>
      <p class="text-base">Body text in Instrument Sans.</p>
      <p class="text-muted-foreground text-sm">Muted helper text.</p>
      <div class="flex gap-3">
        <div class="bg-muted size-12 rounded-sm border" />
        <div class="bg-muted size-12 rounded-md border" />
        <div class="bg-muted size-12 rounded-lg border" />
        <div class="bg-muted size-12 rounded-xl border" />
      </div>
    </CardContent>
  </Card>

  <Card>
    <CardHeader>
      <CardTitle>Buttons and badges</CardTitle>
    </CardHeader>
    <CardContent class="flex flex-col gap-4">
      <div class="flex flex-wrap gap-2">
        <Button>Default</Button>
        <Button variant="secondary">Secondary</Button>
        <Button variant="outline">Outline</Button>
        <Button variant="ghost">Ghost</Button>
        <Button variant="link">Link</Button>
        <Button variant="destructive">Destructive</Button>
        <Button disabled>Disabled</Button>
      </div>
      <div class="flex flex-wrap gap-2">
        <Badge>Default</Badge>
        <Badge variant="secondary">Secondary</Badge>
        <Badge variant="outline">Outline</Badge>
        <Badge variant="destructive">Destructive</Badge>
        <Badge class="bg-success text-success-foreground">Success</Badge>
        <Badge class="bg-warning text-warning-foreground">Warning</Badge>
      </div>
    </CardContent>
  </Card>

  <Card>
    <CardHeader>
      <CardTitle>FormField</CardTitle>
      <CardDescription>
        Default, hint, required, error and disabled states.
      </CardDescription>
    </CardHeader>
    <CardContent class="grid gap-4 md:grid-cols-2">
      <FormField v-slot="{ id }" label="Default">
        <Input :id="id" placeholder="Type here" />
      </FormField>
      <FormField
        v-slot="{ id, describedBy }"
        label="With hint"
        hint="We never share this."
      >
        <Input :id="id" :aria-describedby="describedBy" />
      </FormField>
      <FormField v-slot="{ id }" label="Required" required>
        <Input :id="id" required />
      </FormField>
      <FormField
        v-slot="{ id, describedBy, invalid }"
        label="With error"
        error="This field is required."
      >
        <Input
          :id="id"
          :aria-describedby="describedBy"
          :aria-invalid="invalid"
        />
      </FormField>
      <FormField v-slot="{ id }" label="Disabled">
        <Input :id="id" disabled model-value="Cannot edit" />
      </FormField>
      <FormField v-slot="{ id }" label="Textarea">
        <Textarea :id="id" rows="3" />
      </FormField>
      <FormField v-slot="{ id }" label="Select">
        <Select>
          <SelectTrigger :id="id">
            <SelectValue placeholder="Choose a role" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="admin">Admin</SelectItem>
            <SelectItem value="editor">Editor</SelectItem>
            <SelectItem value="viewer">Viewer</SelectItem>
          </SelectContent>
        </Select>
      </FormField>
      <div class="flex flex-col gap-3">
        <div class="flex items-center gap-2">
          <Checkbox id="demo-checkbox" />
          <Label for="demo-checkbox">Checkbox</Label>
        </div>
        <div class="flex items-center gap-2">
          <Switch id="demo-switch" />
          <Label for="demo-switch">Switch</Label>
        </div>
      </div>
    </CardContent>
  </Card>

  <Card>
    <CardHeader>
      <CardTitle>PageHeader</CardTitle>
    </CardHeader>
    <CardContent class="flex flex-col gap-6">
      <PageHeader title="Title only" />
      <PageHeader
        title="With description and actions"
        description="Supporting text."
      >
        <template #actions>
          <Button variant="outline">Secondary</Button>
          <Button>Primary</Button>
        </template>
      </PageHeader>
    </CardContent>
  </Card>

  <Card>
    <CardHeader>
      <CardTitle>DataTable</CardTitle>
      <CardDescription
        >Sortable data, loader overlay and empty states.</CardDescription
      >
    </CardHeader>
    <CardContent class="flex flex-col gap-6">
      <DataTable
        caption="Sortable rows"
        :columns="columns"
        :rows="sortedRows"
        :row-key="rowKey"
        :sort="sort"
        @sort="toggleSort"
      >
        <template #cell="{ row, column }">
          {{ cellValue(row, column) }}
        </template>
      </DataTable>
      <DataTable
        caption="Loading"
        :columns="columns"
        :rows="sortedRows"
        :row-key="rowKey"
        loading
      >
        <template #cell="{ row, column }">
          {{ cellValue(row, column) }}
        </template>
      </DataTable>
      <DataTable
        caption="Empty"
        :columns="columns"
        :rows="[]"
        :row-key="rowKey"
      >
        <template #empty>No users found.</template>
      </DataTable>
    </CardContent>
  </Card>

  <Card>
    <CardHeader>
      <CardTitle>RepeaterList</CardTitle>
      <CardDescription>Empty, one item and many items.</CardDescription>
    </CardHeader>
    <CardContent class="grid gap-6 lg:grid-cols-3">
      <RepeaterList
        :items="emptyItems"
        :item-key="itemKey"
        add-label="Add first item"
        @add="addItem(emptyItems)"
        @remove="(index) => removeItem(emptyItems, index)"
        @move="(from, to) => moveItem(emptyItems, from, to)"
      >
        <template #item="{ item }">{{ item.label }}</template>
        <template #empty>No items yet.</template>
      </RepeaterList>
      <RepeaterList
        :items="singleItem"
        :item-key="itemKey"
        :min="1"
        @add="addItem(singleItem)"
        @remove="(index) => removeItem(singleItem, index)"
        @move="(from, to) => moveItem(singleItem, from, to)"
      >
        <template #item="{ item }">{{ item.label }} (min 1)</template>
      </RepeaterList>
      <RepeaterList
        :items="manyItems"
        :item-key="itemKey"
        :max="5"
        @add="addItem(manyItems)"
        @remove="(index) => removeItem(manyItems, index)"
        @move="(from, to) => moveItem(manyItems, from, to)"
      >
        <template #item="{ item }">{{ item.label }}</template>
      </RepeaterList>
    </CardContent>
  </Card>

  <Card>
    <CardHeader>
      <CardTitle>ConfirmDialog and toast</CardTitle>
    </CardHeader>
    <CardContent class="flex flex-wrap gap-2">
      <Button variant="outline" @click="confirmOpen = true">
        Open confirm
      </Button>
      <Button variant="destructive" @click="destructiveOpen = true">
        Open destructive confirm
      </Button>
      <Button variant="outline" @click="toast.error('Something went wrong')">
        Error toast
      </Button>
    </CardContent>
  </Card>

  <ConfirmDialog
    v-model:open="confirmOpen"
    title="Save changes?"
    description="Your changes will be applied immediately."
    confirm-label="Save"
    @confirm="
      confirmOpen = false;
      toast.success('Changes saved');
    "
  />
  <ConfirmDialog
    v-model:open="destructiveOpen"
    title="Delete this item?"
    description="This action cannot be undone."
    confirm-label="Delete"
    destructive
    @confirm="
      destructiveOpen = false;
      toast.success('Item deleted');
    "
  />
</template>
