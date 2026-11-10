<script setup lang="ts" generic="T">
import { ChevronDown, ChevronUp, Plus, Trash2 } from '@lucide/vue';
import { Button } from '@/components/ui/button';

defineOptions({ name: 'RepeaterList' });

const props = withDefaults(
  defineProps<{
    items: T[];
    itemKey: (item: T, index: number) => string | number;
    addLabel?: string;
    min?: number;
    max?: number;
    disabled?: boolean;
  }>(),
  { addLabel: 'Add item', min: 0, max: undefined, disabled: false }
);

const emit = defineEmits<{
  add: [];
  remove: [index: number];
  move: [from: number, to: number];
}>();

defineSlots<{
  item(props: { item: T; index: number }): unknown;
  empty(): unknown;
}>();

const canRemove = () => props.items.length > props.min;
const canAdd = () => props.max === undefined || props.items.length < props.max;
</script>

<template>
  <div class="flex flex-col gap-3">
    <ul v-if="items.length > 0" class="flex flex-col gap-3">
      <li
        v-for="(item, index) in items"
        :key="itemKey(item, index)"
        class="bg-card flex items-start gap-2 rounded-lg border p-3"
      >
        <div class="min-w-0 flex-1">
          <slot name="item" :item="item" :index="index" />
        </div>
        <div class="flex shrink-0 items-center gap-1">
          <Button
            type="button"
            variant="ghost"
            size="icon"
            :disabled="disabled || index === 0"
            :aria-label="`Move item ${index + 1} up`"
            @click="emit('move', index, index - 1)"
          >
            <ChevronUp aria-hidden="true" />
          </Button>
          <Button
            type="button"
            variant="ghost"
            size="icon"
            :disabled="disabled || index === items.length - 1"
            :aria-label="`Move item ${index + 1} down`"
            @click="emit('move', index, index + 1)"
          >
            <ChevronDown aria-hidden="true" />
          </Button>
          <Button
            type="button"
            variant="ghost"
            size="icon"
            :disabled="disabled || !canRemove()"
            :aria-label="`Remove item ${index + 1}`"
            @click="emit('remove', index)"
          >
            <Trash2 aria-hidden="true" />
          </Button>
        </div>
      </li>
    </ul>
    <div
      v-else
      class="text-muted-foreground rounded-lg border border-dashed p-6 text-center text-sm"
    >
      <slot name="empty">Nothing added yet.</slot>
    </div>
    <div>
      <Button
        type="button"
        variant="outline"
        size="sm"
        :disabled="disabled || !canAdd()"
        @click="emit('add')"
      >
        <Plus aria-hidden="true" />
        {{ addLabel }}
      </Button>
    </div>
  </div>
</template>
