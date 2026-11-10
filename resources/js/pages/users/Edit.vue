<script setup lang="ts">
import { Head, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
  index,
  show,
  update
} from '@/actions/App/Http/Controllers/UserController';
import PageHeader from '@/components/PageHeader.vue';
import UserForm from '@/components/UserForm.vue';
import { Card, CardContent } from '@/components/ui/card';
import type { ResourceItem, UserFormData, UserRecord } from '@/types';

defineOptions({ name: 'UsersEditPage' });

const props = defineProps<{
  user: ResourceItem<UserRecord>;
}>();

setLayoutProps({
  breadcrumbs: [
    { title: 'Dashboard' },
    { title: 'Users', href: index() },
    { title: `${props.user.data.first_name} ${props.user.data.last_name}` },
    { title: 'Edit' }
  ]
});

const form = useForm<UserFormData>({
  first_name: props.user.data.first_name,
  last_name: props.user.data.last_name,
  mobile_phone: props.user.data.mobile_phone ?? '',
  email: props.user.data.email
});

function submit(): void {
  form.put(update(props.user.data.id).url);
}

function cancel(): void {
  router.visit(show(props.user.data.id).url);
}
</script>

<template>
  <Head title="Edit user" />
  <PageHeader title="Edit user" />
  <Card>
    <CardContent class="pt-6">
      <UserForm
        v-model:form="form"
        :errors="form.errors"
        :processing="form.processing"
        submit-label="Save changes"
        :on-cancel="cancel"
        @submit="submit"
      />
    </CardContent>
  </Card>
</template>
