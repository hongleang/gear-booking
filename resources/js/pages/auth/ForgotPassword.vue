<script setup lang="ts">
import { Form, Head, Link, setLayoutProps } from '@inertiajs/vue3';
import FormField from '@/components/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({ name: 'ForgotPasswordPage' });

defineProps<{
  status?: string;
}>();

setLayoutProps({
  title: 'Forgot your password?',
  description: 'Enter your email and we will send you a reset link.'
});
</script>

<template>
  <Head title="Forgot password" />
  <p v-if="status" class="text-success mb-4 text-sm">{{ status }}</p>
  <Form
    v-slot="{ errors, processing }"
    v-bind="email.form()"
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
        autofocus
        autocomplete="username"
        :aria-describedby="describedBy"
        :aria-invalid="invalid"
      />
    </FormField>
    <Button type="submit" :disabled="processing">Email reset link</Button>
    <Link
      :href="login()"
      class="text-muted-foreground hover:text-foreground text-sm underline"
    >
      Back to log in
    </Link>
  </Form>
</template>
