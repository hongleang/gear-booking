<script setup lang="ts">
import FormField from '@/components/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import type { EquipmentCategoryOption, EquipmentFormData } from '@/types';
import { computed } from 'vue';

defineOptions({ name: 'EquipmentForm' });

const form = defineModel<EquipmentFormData>('form', { required: true });

defineProps<{
  categories: EquipmentCategoryOption[];
  errors: Partial<Record<keyof EquipmentFormData, string>>;
  processing: boolean;
  submitLabel: string;
  onCancel: () => void;
}>();

const emit = defineEmits<{
  submit: [];
}>();

const categoryValue = computed<string>({
  get: () =>
    form.value.equipment_category_id === null
      ? ''
      : String(form.value.equipment_category_id),
  set: (value) => {
    form.value.equipment_category_id = value === '' ? null : Number(value);
  }
});
</script>

<template>
  <form class="flex max-w-xl flex-col gap-4" @submit.prevent="emit('submit')">
    <FormField
      v-slot="{ id, describedBy, invalid }"
      label="Name"
      :error="errors.name"
      required
    >
      <Input
        :id="id"
        v-model="form.name"
        required
        :aria-describedby="describedBy"
        :aria-invalid="invalid"
      />
    </FormField>
    <div class="grid gap-4 sm:grid-cols-2">
      <FormField
        v-slot="{ id, describedBy, invalid }"
        label="Category"
        :error="errors.equipment_category_id"
        required
      >
        <Select v-model="categoryValue">
          <SelectTrigger
            :id="id"
            class="w-full"
            :aria-describedby="describedBy"
            :aria-invalid="invalid"
          >
            <SelectValue placeholder="Choose a category" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem
              v-for="category in categories"
              :key="category.id"
              :value="String(category.id)"
            >
              {{ category.name }}
            </SelectItem>
          </SelectContent>
        </Select>
      </FormField>
      <FormField
        v-slot="{ id, describedBy, invalid }"
        label="Serial number"
        :error="errors.serial_number"
        required
      >
        <Input
          :id="id"
          v-model="form.serial_number"
          required
          autocomplete="off"
          :aria-describedby="describedBy"
          :aria-invalid="invalid"
        />
      </FormField>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
      <FormField
        v-slot="{ id, describedBy, invalid }"
        label="Daily rate (AUD)"
        hint="In dollars, for example 45.50."
        :error="errors.daily_rate"
        required
      >
        <Input
          :id="id"
          v-model="form.daily_rate"
          type="number"
          inputmode="decimal"
          min="0"
          step="0.01"
          required
          :aria-describedby="describedBy"
          :aria-invalid="invalid"
        />
      </FormField>
      <FormField
        v-slot="{ id, describedBy, invalid }"
        label="Status"
        :error="errors.status"
        required
      >
        <Select v-model="form.status">
          <SelectTrigger
            :id="id"
            class="w-full"
            :aria-describedby="describedBy"
            :aria-invalid="invalid"
          >
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="available">Available</SelectItem>
            <SelectItem value="maintenance">Maintenance</SelectItem>
          </SelectContent>
        </Select>
      </FormField>
    </div>
    <FormField
      v-slot="{ id, describedBy, invalid }"
      label="Notes"
      :error="errors.notes"
    >
      <Textarea
        :id="id"
        v-model="form.notes"
        rows="3"
        :aria-describedby="describedBy"
        :aria-invalid="invalid"
      />
    </FormField>
    <div class="flex items-center gap-2">
      <Button type="submit" :disabled="processing">
        {{ submitLabel }}
      </Button>
      <Button type="button" variant="outline" @click="onCancel()">
        Cancel
      </Button>
    </div>
  </form>
</template>
