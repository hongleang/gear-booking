<script setup lang="ts">
import {
  Head,
  router,
  setLayoutProps,
  useForm,
  useHttp
} from '@inertiajs/vue3';
import { AlertCircle, Loader2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import {
  availableEquipment,
  index,
  store
} from '@/actions/App/Http/Controllers/BookingController';
import CustomerCombobox from '@/components/CustomerCombobox.vue';
import FormField from '@/components/FormField.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { inclusiveDays } from '@/lib/bookings';
import { formatCents } from '@/lib/money';
import type { BookingFormData, CustomerOption, EquipmentRecord } from '@/types';

defineOptions({ name: 'BookingsCreatePage' });

setLayoutProps({
  breadcrumbs: [
    { title: 'Dashboard' },
    { title: 'Bookings', href: index() },
    { title: 'New booking' }
  ]
});

const customer = ref<CustomerOption | null>(null);

const form = useForm<BookingFormData>({
  customer_id: null,
  start_date: '',
  end_date: '',
  equipment_ids: []
});

watch(customer, (value) => {
  form.customer_id = value?.id ?? null;
});

const availability = useHttp<
  { start_date: string; end_date: string },
  { data: EquipmentRecord[] }
>({ start_date: '', end_date: '' });

const equipment = ref<EquipmentRecord[]>([]);
const availabilityError = ref<string | null>(null);
const takenMessage = ref<string | null>(null);

const datesChosen = computed(
  () =>
    form.start_date !== '' &&
    form.end_date !== '' &&
    form.end_date >= form.start_date
);

function loadAvailability(): void {
  availabilityError.value = null;

  if (!datesChosen.value) {
    equipment.value = [];

    return;
  }

  availability.start_date = form.start_date;
  availability.end_date = form.end_date;

  void availability
    .get(availableEquipment().url, {
      onSuccess: (response) => {
        equipment.value = response.data;

        // Drop any selected item that is no longer free for these dates.
        const freeIds = new Set(response.data.map((item) => item.id));
        form.equipment_ids = form.equipment_ids.filter((id) => freeIds.has(id));
      },
      onError: (errors) => {
        availabilityError.value =
          Object.values(errors)[0] ?? 'Those dates are not valid.';
      },
      onHttpException: () => {
        availabilityError.value = 'Available equipment could not be loaded.';

        return false;
      },
      onNetworkError: () => {
        availabilityError.value =
          'Could not reach the server. Check your connection.';

        return false;
      }
    })
    .catch(() => {
      // Errors are reported through the callbacks above.
    });
}

watch(
  () => [form.start_date, form.end_date],
  () => {
    takenMessage.value = null;
    loadAvailability();
  }
);

const days = computed(() =>
  datesChosen.value ? inclusiveDays(form.start_date, form.end_date) : 0
);

const selected = computed(() =>
  equipment.value.filter((item) => form.equipment_ids.includes(item.id))
);

const dailyCents = computed(() =>
  selected.value.reduce((sum, item) => sum + item.daily_rate_cents, 0)
);

const totalCents = computed(() => dailyCents.value * days.value);

function toggle(id: number, checked: boolean | 'indeterminate'): void {
  form.equipment_ids =
    checked === true
      ? [...form.equipment_ids, id]
      : form.equipment_ids.filter((existing) => existing !== id);
}

function submit(): void {
  takenMessage.value = null;

  form.post(store().url, {
    onError: (errors) => {
      if (errors.equipment_ids) {
        takenMessage.value = `${errors.equipment_ids} The list below has been refreshed; please review your selection.`;
        loadAvailability();
      }
    }
  });
}

function cancel(): void {
  router.visit(index().url);
}
</script>

<template>
  <Head title="New booking" />
  <PageHeader
    title="New booking"
    description="Choose a customer and dates, then add available equipment."
  />

  <form class="grid gap-6 lg:grid-cols-[1fr_20rem]" @submit.prevent="submit">
    <div class="flex flex-col gap-6">
      <Card>
        <CardHeader>
          <CardTitle>Customer and dates</CardTitle>
        </CardHeader>
        <CardContent class="flex flex-col gap-4">
          <FormField
            v-slot="{ id, describedBy, invalid }"
            label="Customer"
            :error="form.errors.customer_id"
            required
          >
            <CustomerCombobox
              :id="id"
              v-model="customer"
              :described-by="describedBy"
              :invalid="invalid"
            />
          </FormField>
          <div class="grid gap-4 sm:grid-cols-2">
            <FormField
              v-slot="{ id, describedBy, invalid }"
              label="Start date"
              :error="form.errors.start_date"
              required
            >
              <Input
                :id="id"
                v-model="form.start_date"
                type="date"
                required
                :aria-describedby="describedBy"
                :aria-invalid="invalid"
              />
            </FormField>
            <FormField
              v-slot="{ id, describedBy, invalid }"
              label="End date"
              hint="Inclusive: a same-day hire is one day."
              :error="form.errors.end_date"
              required
            >
              <Input
                :id="id"
                v-model="form.end_date"
                type="date"
                :min="form.start_date || undefined"
                required
                :aria-describedby="describedBy"
                :aria-invalid="invalid"
              />
            </FormField>
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>Equipment</CardTitle>
        </CardHeader>
        <CardContent class="flex flex-col gap-3">
          <div
            v-if="takenMessage"
            role="alert"
            class="border-destructive/50 text-destructive flex items-start gap-3 rounded-lg border p-3 text-sm"
          >
            <AlertCircle class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
            <span>
              <strong class="font-medium"
                >Sorry, something was booked while you were choosing.</strong
              >
              {{ takenMessage }}
            </span>
          </div>
          <p
            v-else-if="form.errors.equipment_ids"
            class="text-destructive text-sm"
          >
            {{ form.errors.equipment_ids }}
          </p>

          <p v-if="!datesChosen" class="text-muted-foreground text-sm">
            Pick start and end dates to see what is available.
          </p>
          <div
            v-else-if="availability.processing"
            role="status"
            class="text-muted-foreground flex items-center justify-center gap-2 py-8 text-sm"
          >
            <Loader2
              class="text-primary size-5 animate-spin"
              aria-hidden="true"
            />
            Checking availability…
          </div>
          <div
            v-else-if="availabilityError"
            role="alert"
            class="border-destructive/50 text-destructive flex items-center gap-3 rounded-lg border p-3 text-sm"
          >
            <AlertCircle class="size-4 shrink-0" aria-hidden="true" />
            <span class="flex-1">{{ availabilityError }}</span>
            <Button
              type="button"
              variant="outline"
              size="sm"
              @click="loadAvailability"
            >
              Try again
            </Button>
          </div>
          <p
            v-else-if="equipment.length === 0"
            class="text-muted-foreground py-8 text-center text-sm"
          >
            Nothing is available for these dates.
          </p>
          <ul
            v-else
            class="divide-y rounded-md border"
            aria-label="Available equipment"
          >
            <li
              v-for="item in equipment"
              :key="item.id"
              class="flex items-center gap-3 px-3 py-2"
            >
              <Checkbox
                :id="`equipment-${item.id}`"
                :model-value="form.equipment_ids.includes(item.id)"
                @update:model-value="(checked) => toggle(item.id, checked)"
              />
              <label
                :for="`equipment-${item.id}`"
                class="flex flex-1 cursor-pointer flex-col text-sm"
              >
                <span class="font-medium">{{ item.name }}</span>
                <span class="text-muted-foreground text-xs">
                  {{ item.category?.name }} ·
                  <span class="font-mono">{{ item.serial_number }}</span>
                </span>
              </label>
              <span class="text-sm tabular-nums"
                >{{ formatCents(item.daily_rate_cents) }}/day</span
              >
            </li>
          </ul>
        </CardContent>
      </Card>
    </div>

    <Card class="h-fit lg:sticky lg:top-6">
      <CardHeader>
        <CardTitle>Summary</CardTitle>
      </CardHeader>
      <CardContent class="flex flex-col gap-3 text-sm">
        <dl class="flex flex-col gap-2" aria-live="polite">
          <div class="flex justify-between">
            <dt class="text-muted-foreground">Items</dt>
            <dd class="tabular-nums">{{ selected.length }}</dd>
          </div>
          <div class="flex justify-between">
            <dt class="text-muted-foreground">Daily rate</dt>
            <dd class="tabular-nums">{{ formatCents(dailyCents) }}</dd>
          </div>
          <div class="flex justify-between">
            <dt class="text-muted-foreground">Days</dt>
            <dd class="tabular-nums">{{ days }}</dd>
          </div>
          <div
            class="flex justify-between border-t pt-2 text-base font-semibold"
          >
            <dt>Total</dt>
            <dd class="tabular-nums">{{ formatCents(totalCents) }}</dd>
          </div>
        </dl>
        <Button
          type="submit"
          :disabled="form.processing || selected.length === 0"
        >
          <Loader2
            v-if="form.processing"
            class="animate-spin"
            aria-hidden="true"
          />
          Create booking
        </Button>
        <Button type="button" variant="outline" @click="cancel">Cancel</Button>
      </CardContent>
    </Card>
  </form>
</template>
