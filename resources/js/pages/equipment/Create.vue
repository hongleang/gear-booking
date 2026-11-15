<script setup lang="ts">
import { Head, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
  index,
  store
} from '@/actions/App/Http/Controllers/EquipmentController';
import EquipmentForm from '@/components/EquipmentForm.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Card, CardContent } from '@/components/ui/card';
import type {
  EquipmentCategoryOption,
  EquipmentFormData,
  ResourceItem
} from '@/types';

defineOptions({ name: 'EquipmentCreatePage' });

defineProps<{
  categories: ResourceItem<EquipmentCategoryOption[]>;
}>();

setLayoutProps({
  breadcrumbs: [
    { title: 'Dashboard' },
    { title: 'Equipment', href: index() },
    { title: 'New equipment' }
  ]
});

const form = useForm<EquipmentFormData>({
  equipment_category_id: null,
  name: '',
  serial_number: '',
  daily_rate: '',
  status: 'available',
  notes: ''
});

function submit(): void {
  form.post(store().url);
}

function cancel(): void {
  router.visit(index().url);
}
</script>

<template>
  <Head title="New equipment" />
  <PageHeader
    title="New equipment"
    description="Add an item to the hire fleet."
  />
  <Card>
    <CardContent class="pt-6">
      <EquipmentForm
        v-model:form="form"
        :categories="categories.data"
        :errors="form.errors"
        :processing="form.processing"
        submit-label="Create equipment"
        :on-cancel="cancel"
        @submit="submit"
      />
    </CardContent>
  </Card>
</template>
