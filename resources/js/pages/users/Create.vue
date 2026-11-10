<script setup lang="ts">
import { Head, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import { index, store } from '@/actions/App/Http/Controllers/UserController';
import PageHeader from '@/components/PageHeader.vue';
import UserForm from '@/components/UserForm.vue';
import { Card, CardContent } from '@/components/ui/card';
import type { UserFormData } from '@/types';

defineOptions({ name: 'UsersCreatePage' });

setLayoutProps({
  breadcrumbs: [
    { title: 'Dashboard' },
    { title: 'Users', href: index() },
    { title: 'New user' }
  ]
});

const form = useForm<UserFormData>({
  first_name: '',
  last_name: '',
  mobile_phone: '',
  email: ''
});

function submit(): void {
  form.post(store().url);
}

function cancel(): void {
  router.visit(index().url);
}
</script>

<template>
  <Head title="New user" />
  <PageHeader
    title="New user"
    description="We will email them a link to set their password."
  />
  <Card>
    <CardContent class="pt-6">
      <UserForm
        v-model:form="form"
        :errors="form.errors"
        :processing="form.processing"
        submit-label="Create user"
        :on-cancel="cancel"
        @submit="submit"
      />
    </CardContent>
  </Card>
</template>
