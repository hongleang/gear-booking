<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineProps<{
  status?: string;
}>();
</script>

<template>
  <Head title="Forgot password" />
  <main class="flex min-h-screen items-center justify-center bg-gray-50 p-6">
    <div class="w-full max-w-sm rounded-lg bg-white p-6 shadow">
      <h1 class="mb-2 text-xl font-semibold">Forgot your password?</h1>
      <p class="mb-4 text-sm text-gray-600">
        Enter your email and we will send you a reset link.
      </p>
      <p v-if="status" class="mb-4 text-sm text-green-700">{{ status }}</p>
      <Form
        v-slot="{ errors, processing }"
        v-bind="email.form()"
        class="flex flex-col gap-4"
      >
        <div class="flex flex-col gap-1">
          <label for="email" class="text-sm font-medium">Email</label>
          <input
            id="email"
            name="email"
            type="email"
            required
            autofocus
            autocomplete="username"
            class="rounded border border-gray-300 px-3 py-2"
          />
          <p v-if="errors.email" class="text-sm text-red-600">
            {{ errors.email }}
          </p>
        </div>
        <button
          type="submit"
          :disabled="processing"
          class="rounded bg-gray-900 px-3 py-2 text-white disabled:opacity-50"
        >
          Email reset link
        </button>
        <Link :href="login()" class="text-sm text-gray-600 underline">
          Back to log in
        </Link>
      </Form>
    </div>
  </main>
</template>
