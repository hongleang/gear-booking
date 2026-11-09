<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import AuthenticatedSessionController from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
import { request } from '@/routes/password';

defineOptions({ name: 'LoginPage' });

defineProps<{
  status?: string;
}>();
</script>

<template>
  <Head title="Log in" />
  <main class="flex min-h-screen items-center justify-center bg-gray-50 p-6">
    <div class="w-full max-w-sm rounded-lg bg-white p-6 shadow">
      <h1 class="mb-4 text-xl font-semibold">Log in</h1>
      <p v-if="status" class="mb-4 text-sm text-green-700">{{ status }}</p>
      <Form
        v-slot="{ errors, processing }"
        v-bind="AuthenticatedSessionController.store.form()"
        :reset-on-success="['password']"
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
        <div class="flex flex-col gap-1">
          <label for="password" class="text-sm font-medium">Password</label>
          <input
            id="password"
            name="password"
            type="password"
            required
            autocomplete="current-password"
            class="rounded border border-gray-300 px-3 py-2"
          />
          <p v-if="errors.password" class="text-sm text-red-600">
            {{ errors.password }}
          </p>
        </div>
        <label class="flex items-center gap-2 text-sm">
          <input type="checkbox" name="remember" />
          Remember me
        </label>
        <button
          type="submit"
          :disabled="processing"
          class="rounded bg-gray-900 px-3 py-2 text-white disabled:opacity-50"
        >
          Log in
        </button>
        <Link :href="request()" class="text-sm text-gray-600 underline">
          Forgot your password?
        </Link>
      </Form>
    </div>
  </main>
</template>
