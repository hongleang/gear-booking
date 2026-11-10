<script setup lang="ts">
import { Form, Head, setLayoutProps } from '@inertiajs/vue3';
import FormField from '@/components/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { store } from '@/routes/password';

defineOptions({ name: 'ResetPasswordPage' });

const props = defineProps<{
  email: string;
  token: string;
}>();

setLayoutProps({ title: 'Reset password' });
</script>

<template>
  <Head title="Reset password" />
  <Form
    v-slot="{ errors, processing }"
    v-bind="store.form()"
    :transform="(data) => ({ ...data, token: props.token })"
    :reset-on-success="['password', 'password_confirmation']"
    class="flex flex-col gap-4"
  >
    <FormField
      v-slot="{ id, describedBy, invalid }"
      label="Email"
      :error="errors.email"
    >
      <Input
        :id="id"
        name="email"
        type="email"
        required
        autocomplete="username"
        :default-value="props.email"
        :aria-describedby="describedBy"
        :aria-invalid="invalid"
      />
    </FormField>
    <FormField
      v-slot="{ id, describedBy, invalid }"
      label="New password"
      :error="errors.password"
    >
      <Input
        :id="id"
        name="password"
        type="password"
        required
        autofocus
        autocomplete="new-password"
        :aria-describedby="describedBy"
        :aria-invalid="invalid"
      />
    </FormField>
    <FormField
      v-slot="{ id }"
      label="Confirm password"
      :error="errors.password_confirmation"
    >
      <Input
        :id="id"
        name="password_confirmation"
        type="password"
        required
        autocomplete="new-password"
      />
    </FormField>
    <Button type="submit" :disabled="processing">Reset password</Button>
  </Form>
</template>
