<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineProps<{
  status?: string;
}>();
</script>

<template>
  <Head title="Verify email" />
  <main class="flex min-h-screen items-center justify-center bg-gray-50 p-6">
    <div class="w-full max-w-sm rounded-lg bg-white p-6 shadow">
      <h1 class="mb-2 text-xl font-semibold">Verify your email</h1>
      <p class="mb-4 text-sm text-gray-600">
        Click the link we emailed you to verify your address. If you did not
        receive it, we can send another.
      </p>
      <p
        v-if="status === 'verification-link-sent'"
        class="mb-4 text-sm text-green-700"
      >
        A new verification link has been sent to your email address.
      </p>
      <div class="flex flex-col gap-3">
        <Form v-slot="{ processing }" v-bind="send.form()">
          <button
            type="submit"
            :disabled="processing"
            class="w-full rounded bg-gray-900 px-3 py-2 text-white disabled:opacity-50"
          >
            Resend verification email
          </button>
        </Form>
        <Form v-bind="logout.form()">
          <button type="submit" class="text-sm text-gray-600 underline">
            Log out
          </button>
        </Form>
      </div>
    </div>
  </main>
</template>
