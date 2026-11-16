<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { AlertCircle, ImagePlus, Loader2, X } from '@lucide/vue';
import { onBeforeUnmount, ref } from 'vue';
import FormField from '@/components/FormField.vue';
import { Button } from '@/components/ui/button';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { inspectionConditionLabels } from '@/lib/bookings';
import type {
  BookingItemRecord,
  InspectionCondition,
  InspectionFormRow
} from '@/types';

defineOptions({ name: 'InspectionForm' });

const props = defineProps<{
  items: BookingItemRecord[];
  submitUrl: string;
  submitLabel: string;
  /** Shown above the form, for example "Hand-over inspection". */
  intro: string;
}>();

const emit = defineEmits<{
  cancel: [];
}>();

const MAX_PHOTOS = 6;
const MAX_BYTES = 5 * 1024 * 1024;
const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const conditions: InspectionCondition[] = [
  'good',
  'minor_damage',
  'major_damage'
];

const form = useForm<{ inspections: InspectionFormRow[] }>({
  inspections: props.items.map((item) => ({
    booking_item_id: item.id,
    condition: 'good',
    notes: '',
    photos: []
  }))
});

/** Object URLs for previews, parallel to each row's photos. */
const previews = ref<string[][]>(props.items.map(() => []));
/** Client-side problems with picked files, per row, before they reach the server. */
const pickErrors = ref<string[]>(props.items.map(() => ''));

function addPhotos(index: number, event: Event): void {
  const input = event.target as HTMLInputElement;
  const files = Array.from(input.files ?? []);
  const row = form.inspections[index];
  const problems: string[] = [];

  for (const file of files) {
    if (row.photos.length >= MAX_PHOTOS) {
      problems.push(`Only ${MAX_PHOTOS} photos per item.`);
      break;
    }

    if (!ACCEPTED_TYPES.includes(file.type)) {
      problems.push(`${file.name} is not a JPG, PNG or WebP image.`);
      continue;
    }

    if (file.size > MAX_BYTES) {
      problems.push(`${file.name} is larger than 5 MB.`);
      continue;
    }

    row.photos.push(file);
    previews.value[index].push(URL.createObjectURL(file));
  }

  pickErrors.value[index] = problems.join(' ');
  input.value = '';
}

function removePhoto(index: number, photoIndex: number): void {
  form.inspections[index].photos.splice(photoIndex, 1);
  const [url] = previews.value[index].splice(photoIndex, 1);
  URL.revokeObjectURL(url);
}

function rowError(index: number, field: string): string {
  const errors = form.errors as Record<string, string | undefined>;

  return errors[`inspections.${index}.${field}`] ?? '';
}

function photoErrors(index: number): string[] {
  const errors = form.errors as Record<string, string | undefined>;
  const prefix = `inspections.${index}.photos.`;

  return Object.entries(errors)
    .filter(([key, value]) => key.startsWith(prefix) && value)
    .map(([, value]) => value as string);
}

function formError(): string {
  const errors = form.errors as Record<string, string | undefined>;

  return errors.status ?? errors.inspections ?? '';
}

function submit(): void {
  form.post(props.submitUrl, {
    forceFormData: true,
    preserveScroll: true
  });
}

onBeforeUnmount(() => {
  previews.value.flat().forEach((url) => URL.revokeObjectURL(url));
});
</script>

<template>
  <form class="flex flex-col gap-6" @submit.prevent="submit">
    <p class="text-muted-foreground text-sm">{{ intro }}</p>

    <div
      v-if="formError()"
      role="alert"
      class="border-destructive/50 text-destructive flex items-center gap-3 rounded-lg border p-3 text-sm"
    >
      <AlertCircle class="size-4 shrink-0" aria-hidden="true" />
      {{ formError() }}
    </div>

    <fieldset
      v-for="(item, index) in items"
      :key="item.id"
      class="flex flex-col gap-4 rounded-lg border p-4"
    >
      <legend class="px-1 text-sm font-medium">
        {{ item.equipment?.name }}
        <span class="text-muted-foreground font-mono text-xs">{{
          item.equipment?.serial_number
        }}</span>
      </legend>

      <div class="grid gap-4 sm:grid-cols-[14rem_1fr]">
        <FormField
          v-slot="{ id, describedBy, invalid }"
          label="Condition"
          :error="rowError(index, 'condition')"
          required
        >
          <Select v-model="form.inspections[index].condition">
            <SelectTrigger
              :id="id"
              class="w-full"
              :aria-describedby="describedBy"
              :aria-invalid="invalid"
            >
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem
                v-for="condition in conditions"
                :key="condition"
                :value="condition"
              >
                {{ inspectionConditionLabels[condition] }}
              </SelectItem>
            </SelectContent>
          </Select>
        </FormField>
        <FormField
          v-slot="{ id, describedBy, invalid }"
          label="Notes"
          :error="rowError(index, 'notes')"
        >
          <Textarea
            :id="id"
            v-model="form.inspections[index].notes"
            rows="2"
            :aria-describedby="describedBy"
            :aria-invalid="invalid"
          />
        </FormField>
      </div>

      <p
        v-if="form.inspections[index].condition === 'major_damage'"
        class="text-sm"
      >
        Items returned with major damage are sent to maintenance and can no
        longer be booked until they are repaired.
      </p>

      <div class="flex flex-col gap-2">
        <span class="text-sm font-medium">
          Photos
          <span class="text-muted-foreground font-normal"
            >({{ form.inspections[index].photos.length }} of {{ MAX_PHOTOS }},
            at least 1; JPG, PNG or WebP up to 5 MB)</span
          >
        </span>
        <ul class="flex flex-wrap gap-2" aria-label="Selected photos">
          <li
            v-for="(url, photoIndex) in previews[index]"
            :key="url"
            class="relative"
          >
            <img
              :src="url"
              :alt="`Photo ${photoIndex + 1} of ${item.equipment?.name ?? 'item'}`"
              class="size-20 rounded-md border object-cover"
            />
            <button
              type="button"
              class="bg-background focus-visible:ring-ring absolute -top-2 -right-2 rounded-full border p-0.5 shadow-sm focus-visible:ring-2 focus-visible:outline-none"
              :aria-label="`Remove photo ${photoIndex + 1}`"
              @click="removePhoto(index, photoIndex)"
            >
              <X class="size-3" aria-hidden="true" />
            </button>
          </li>
          <li v-if="form.inspections[index].photos.length < MAX_PHOTOS">
            <label
              class="text-muted-foreground hover:bg-accent focus-within:ring-ring flex size-20 cursor-pointer flex-col items-center justify-center gap-1 rounded-md border border-dashed text-xs focus-within:ring-2"
            >
              <ImagePlus class="size-5" aria-hidden="true" />
              Add photo
              <input
                type="file"
                class="sr-only"
                accept="image/jpeg,image/png,image/webp"
                multiple
                @change="addPhotos(index, $event)"
              />
            </label>
          </li>
        </ul>
        <p v-if="pickErrors[index]" class="text-destructive text-sm">
          {{ pickErrors[index] }}
        </p>
        <p v-if="rowError(index, 'photos')" class="text-destructive text-sm">
          {{ rowError(index, 'photos') }}
        </p>
        <p
          v-for="(message, messageIndex) in photoErrors(index)"
          :key="messageIndex"
          class="text-destructive text-sm"
        >
          {{ message }}
        </p>
      </div>
    </fieldset>

    <div class="flex items-center gap-2">
      <Button type="submit" :disabled="form.processing">
        <Loader2
          v-if="form.processing"
          class="animate-spin"
          aria-hidden="true"
        />
        {{ submitLabel }}
      </Button>
      <Button type="button" variant="outline" @click="emit('cancel')">
        Cancel
      </Button>
    </div>
  </form>
</template>
