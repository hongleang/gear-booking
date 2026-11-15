<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { Check, ChevronsUpDown, Loader2 } from '@lucide/vue';
import {
  ComboboxAnchor,
  ComboboxContent,
  ComboboxEmpty,
  ComboboxInput,
  ComboboxItem,
  ComboboxItemIndicator,
  ComboboxPortal,
  ComboboxRoot,
  ComboboxTrigger,
  ComboboxViewport
} from 'reka-ui';
import { ref } from 'vue';
import { search as searchCustomers } from '@/actions/App/Http/Controllers/CustomerController';
import type { CustomerOption } from '@/types';

defineOptions({ name: 'CustomerCombobox' });

const props = defineProps<{
  id?: string;
  invalid?: boolean;
  describedBy?: string;
}>();

const customer = defineModel<CustomerOption | null>({ required: true });

const searchTerm = ref('');
const results = ref<CustomerOption[]>([]);
const loadError = ref(false);

const http = useHttp<{ search: string }, { data: CustomerOption[] }>({
  search: ''
});

function load(): void {
  http.search = searchTerm.value.trim();
  loadError.value = false;

  void http
    .get(searchCustomers().url, {
      onSuccess: (response) => {
        results.value = response.data;
      },
      onHttpException: () => {
        loadError.value = true;

        return false;
      },
      onNetworkError: () => {
        loadError.value = true;

        return false;
      }
    })
    .catch(() => {
      loadError.value = true;
    });
}

watchDebounced(searchTerm, load, { debounce: 300 });

function onOpen(open: boolean): void {
  if (open && results.value.length === 0 && !http.processing) {
    load();
  }
}

function display(value: CustomerOption | null): string {
  return value ? value.name : '';
}
</script>

<template>
  <ComboboxRoot
    v-model="customer"
    by="id"
    ignore-filter
    :reset-search-term-on-blur="false"
    @update:open="onOpen"
  >
    <ComboboxAnchor
      class="border-input focus-within:border-ring focus-within:ring-ring/50 aria-invalid:border-destructive flex h-9 w-full items-center rounded-md border bg-transparent px-3 shadow-xs focus-within:ring-[3px]"
      :aria-invalid="props.invalid"
    >
      <ComboboxInput
        :id="props.id"
        v-model="searchTerm"
        :display-value="display"
        placeholder="Search customers by name or email"
        class="placeholder:text-muted-foreground h-full flex-1 bg-transparent text-sm outline-none"
        :aria-describedby="props.describedBy"
        :aria-invalid="props.invalid"
      />
      <Loader2
        v-if="http.processing"
        class="text-muted-foreground size-4 animate-spin"
        aria-hidden="true"
      />
      <ComboboxTrigger aria-label="Show customers">
        <ChevronsUpDown
          class="text-muted-foreground size-4"
          aria-hidden="true"
        />
      </ComboboxTrigger>
    </ComboboxAnchor>
    <ComboboxPortal>
      <ComboboxContent
        position="popper"
        :side-offset="4"
        class="bg-popover text-popover-foreground z-50 max-h-72 w-(--reka-combobox-trigger-width) overflow-hidden rounded-md border shadow-md"
      >
        <ComboboxViewport class="p-1">
          <div
            v-if="http.processing && results.length === 0"
            role="status"
            class="text-muted-foreground flex items-center gap-2 px-2 py-3 text-sm"
          >
            <Loader2 class="size-4 animate-spin" aria-hidden="true" />
            Searching…
          </div>
          <p
            v-else-if="loadError"
            role="alert"
            class="text-destructive px-2 py-3 text-sm"
          >
            Customers could not be loaded.
            <button type="button" class="underline" @click="load">
              Try again
            </button>
          </p>
          <ComboboxEmpty v-else class="text-muted-foreground px-2 py-3 text-sm">
            {{
              searchTerm.trim()
                ? `No customers match “${searchTerm.trim()}”.`
                : 'No customers yet.'
            }}
          </ComboboxEmpty>
          <ComboboxItem
            v-for="option in results"
            :key="option.id"
            :value="option"
            class="data-highlighted:bg-accent data-highlighted:text-accent-foreground relative flex cursor-default items-center justify-between gap-2 rounded-sm px-2 py-1.5 text-sm outline-none select-none"
          >
            <span class="flex flex-col">
              <span>{{ option.name }}</span>
              <span class="text-muted-foreground text-xs">{{
                option.email
              }}</span>
            </span>
            <ComboboxItemIndicator>
              <Check class="size-4" aria-hidden="true" />
            </ComboboxItemIndicator>
          </ComboboxItem>
        </ComboboxViewport>
      </ComboboxContent>
    </ComboboxPortal>
  </ComboboxRoot>
</template>
