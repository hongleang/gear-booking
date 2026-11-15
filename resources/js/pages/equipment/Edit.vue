<script setup lang="ts">
import { Head, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
  index,
  update
} from '@/actions/App/Http/Controllers/EquipmentController';
import EquipmentForm from '@/components/EquipmentForm.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Card, CardContent } from '@/components/ui/card';
import { centsToDollarInput } from '@/lib/money';
import type {
  EquipmentCategoryOption,
  EquipmentFormData,
  EquipmentRecord,
  ResourceItem
} from '@/types';

defineOptions({ name: 'EquipmentEditPage' });

const props = defineProps<{
  equipment: ResourceItem<EquipmentRecord>;
  categories: ResourceItem<EquipmentCategoryOption[]>;
}>();

const item = props.equipment.data;

setLayoutProps({
  breadcrumbs: [
    { title: 'Dashboard' },
    { title: 'Equipment', href: index() },
    { title: item.name }
  ]
});

const form = useForm<EquipmentFormData>({
  equipment_category_id: item.equipment_category_id,
  name: item.name,
  serial_number: item.serial_number,
  daily_rate: centsToDollarInput(item.daily_rate_cents),
  status: item.status === 'maintenance' ? 'maintenance' : 'available',
  notes: item.notes ?? ''
});

function submit(): void {
  form.put(update(item.id).url);
}

function cancel(): void {
  router.visit(index().url);
}
</script>

<template>
  <Head :title="`Edit ${item.name}`" />
  <PageHeader :title="`Edit ${item.name}`" :description="item.serial_number" />
  <Card>
    <CardContent class="pt-6">
      <EquipmentForm
        v-model:form="form"
        :categories="categories.data"
        :errors="form.errors"
        :processing="form.processing"
        submit-label="Save changes"
        :on-cancel="cancel"
        @submit="submit"
      />
    </CardContent>
  </Card>
</template>
