<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { logout } from '@/routes';
import type { Auth } from '@/types/auth';

defineOptions({ name: 'DashboardPage' });

const page = usePage<{ auth: Auth }>();
</script>

<template>
  <Head title="Dashboard" />
  <main class="mx-auto max-w-3xl p-6">
    <h1 class="mb-2 text-2xl font-semibold">Dashboard</h1>
    <p class="mb-4 text-gray-600">
      Signed in as {{ page.props.auth.user?.first_name }}
      {{ page.props.auth.user?.last_name }}.
    </p>
    <Form v-bind="logout.form()">
      <button type="submit" class="rounded bg-gray-900 px-3 py-2 text-white">
        Log out
      </button>
    </Form>
  </main>
</template>
