<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { edit } from '@/actions/App/Http/Controllers/ProfileController';
import SettingsController from '@/actions/App/Http/Controllers/SettingsController';
import { cn } from '@/lib/utils';

defineOptions({ name: 'SettingsNav' });

defineProps<{
  current: 'profile' | 'preferences';
}>();

const items = [
  { key: 'profile', title: 'Profile', href: edit() },
  { key: 'preferences', title: 'Preferences', href: SettingsController() }
] as const;
</script>

<template>
  <nav aria-label="Settings" class="flex gap-1 border-b">
    <Link
      v-for="item in items"
      :key="item.key"
      :href="item.href"
      :aria-current="current === item.key ? 'page' : undefined"
      :class="
        cn(
          'focus-visible:ring-ring -mb-px border-b-2 px-3 py-2 text-sm font-medium outline-none focus-visible:ring-2',
          current === item.key
            ? 'border-primary text-foreground'
            : 'text-muted-foreground hover:text-foreground border-transparent'
        )
      "
    >
      {{ item.title }}
    </Link>
  </nav>
</template>
