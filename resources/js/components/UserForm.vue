<script setup lang="ts">
import FormField from '@/components/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { UserFormData } from '@/types';

defineOptions({ name: 'UserForm' });

const form = defineModel<UserFormData>('form', { required: true });

defineProps<{
  errors: Partial<Record<keyof UserFormData, string>>;
  processing: boolean;
  submitLabel: string;
  onCancel: () => void;
}>();

const emit = defineEmits<{
  submit: [];
}>();
</script>

<template>
  <form class="flex max-w-xl flex-col gap-4" @submit.prevent="emit('submit')">
    <div class="grid gap-4 sm:grid-cols-2">
      <FormField
        v-slot="{ id, describedBy, invalid }"
        label="First name"
        :error="errors.first_name"
        required
      >
        <Input
          :id="id"
          v-model="form.first_name"
          autocomplete="given-name"
          required
          :aria-describedby="describedBy"
          :aria-invalid="invalid"
        />
      </FormField>
      <FormField
        v-slot="{ id, describedBy, invalid }"
        label="Last name"
        :error="errors.last_name"
        required
      >
        <Input
          :id="id"
          v-model="form.last_name"
          autocomplete="family-name"
          required
          :aria-describedby="describedBy"
          :aria-invalid="invalid"
        />
      </FormField>
    </div>
    <FormField
      v-slot="{ id, describedBy, invalid }"
      label="Email"
      :error="errors.email"
      required
    >
      <Input
        :id="id"
        v-model="form.email"
        type="email"
        autocomplete="email"
        required
        :aria-describedby="describedBy"
        :aria-invalid="invalid"
      />
    </FormField>
    <FormField
      v-slot="{ id, describedBy, invalid }"
      label="Mobile phone"
      :error="errors.mobile_phone"
    >
      <Input
        :id="id"
        v-model="form.mobile_phone"
        type="tel"
        autocomplete="tel"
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
