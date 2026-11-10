<script setup lang="ts">
import { PackageOpen } from '@lucide/vue';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle
} from '@/components/ui/card';
import { Toaster } from '@/components/ui/sonner';
import { useAppearance } from '@/composables/useAppearance';
import { useFlashToast } from '@/composables/useFlashToast';

defineOptions({ name: 'AuthLayout' });

useAppearance();
useFlashToast();

withDefaults(
  defineProps<{
    title?: string;
    description?: string;
  }>(),
  { title: '', description: '' }
);
</script>

<template>
  <div
    class="bg-background flex min-h-screen flex-col items-center justify-center gap-6 p-6"
  >
    <div class="flex items-center gap-2 font-semibold">
      <div
        class="bg-primary text-primary-foreground flex size-8 items-center justify-center rounded-lg"
      >
        <PackageOpen class="size-4" aria-hidden="true" />
      </div>
      Gear Booking
    </div>
    <Card class="w-full max-w-sm">
      <CardHeader v-if="title">
        <CardTitle class="text-xl">{{ title }}</CardTitle>
        <CardDescription v-if="description">{{ description }}</CardDescription>
      </CardHeader>
      <CardContent>
        <slot />
      </CardContent>
    </Card>
    <Toaster position="bottom-right" rich-colors expand :visible-toasts="4" />
  </div>
</template>
