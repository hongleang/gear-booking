<script setup lang="ts">
import { Form, Head, Link, setLayoutProps } from '@inertiajs/vue3';
import AuthenticatedSessionController from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
import FormField from '@/components/FormField.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { request } from '@/routes/password';
import {computed} from "vue";

defineOptions({ name: 'LoginPage' });

defineProps<{
  status?: string;
}>();

setLayoutProps({
  title: 'Log in',
  description: 'Enter your email and password to continue.'
});

const defaultLogin = computed(() => ({
    email: import.meta.env.VITE_LOGIN_EMAIL ?? '',
    password: import.meta.env.VITE_LOGIN_PASSWORD ?? '',
}));

console.log(defaultLogin.value);

</script>

<template>
  <Head title="Log in" />
  <p v-if="status" class="text-success mb-4 text-sm">{{ status }}</p>
  <Form
    v-slot="{ errors, processing }"
    v-bind="AuthenticatedSessionController.store.form()"
    :reset-on-success="['password']"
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
        :model-value="defaultLogin.email"
        required
        autofocus
        autocomplete="username"
        :aria-describedby="describedBy"
        :aria-invalid="invalid"
      />
    </FormField>
    <FormField
      v-slot="{ id, describedBy, invalid }"
      label="Password"
      :error="errors.password"
    >
      <Input
        :id="id"
        name="password"
        type="password"
        :model-value="defaultLogin.password"
        required
        autocomplete="current-password"
        :aria-describedby="describedBy"
        :aria-invalid="invalid"
      />
    </FormField>
    <div class="flex items-center gap-2">
      <Checkbox id="remember" name="remember" />
      <Label for="remember">Remember me</Label>
    </div>
    <Button type="submit" :disabled="processing">Log in</Button>
    <Link
      :href="request()"
      class="text-muted-foreground hover:text-foreground text-sm underline"
    >
      Forgot your password?
    </Link>
  </Form>
</template>
