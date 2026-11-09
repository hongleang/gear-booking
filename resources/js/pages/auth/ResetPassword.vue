<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { store } from '@/routes/password';

const props = defineProps<{
  email: string;
  token: string;
}>();
</script>

<template>
  <Head title="Reset password" />
  <main class="flex min-h-screen items-center justify-center bg-gray-50 p-6">
    <div class="w-full max-w-sm rounded-lg bg-white p-6 shadow">
      <h1 class="mb-4 text-xl font-semibold">Reset password</h1>
      <Form
        v-slot="{ errors, processing }"
        v-bind="store.form()"
        :transform="(data) => ({ ...data, token: props.token })"
        :reset-on-success="['password', 'password_confirmation']"
        class="flex flex-col gap-4"
      >
        <div class="flex flex-col gap-1">
          <label for="email" class="text-sm font-medium">Email</label>
          <input
            id="email"
            name="email"
            type="email"
            required
            autocomplete="username"
            :value="props.email"
            class="rounded border border-gray-300 px-3 py-2"
          />
          <p v-if="errors.email" class="text-sm text-red-600">
            {{ errors.email }}
          </p>
        </div>
        <div class="flex flex-col gap-1">
          <label for="password" class="text-sm font-medium">New password</label>
          <input
            id="password"
            name="password"
            type="password"
            required
            autofocus
            autocomplete="new-password"
            class="rounded border border-gray-300 px-3 py-2"
          />
          <p v-if="errors.password" class="text-sm text-red-600">
            {{ errors.password }}
          </p>
        </div>
        <div class="flex flex-col gap-1">
          <label for="password_confirmation" class="text-sm font-medium">
            Confirm password
          </label>
          <input
            id="password_confirmation"
            name="password_confirmation"
            type="password"
            required
            autocomplete="new-password"
            class="rounded border border-gray-300 px-3 py-2"
          />
        </div>
        <button
          type="submit"
          :disabled="processing"
          class="rounded bg-gray-900 px-3 py-2 text-white disabled:opacity-50"
        >
          Reset password
        </button>
      </Form>
    </div>
  </main>
</template>
