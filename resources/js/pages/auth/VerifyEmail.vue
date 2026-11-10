<script setup lang="ts">
import { Form, Head, setLayoutProps } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineOptions({ name: 'VerifyEmailPage' });

defineProps<{
  status?: string;
}>();

setLayoutProps({
  title: 'Verify your email',
  description:
    'Click the link we emailed you to verify your address. If you did not receive it, we can send another.'
});
</script>

<template>
  <Head title="Verify email" />
  <p
    v-if="status === 'verification-link-sent'"
    class="text-success mb-4 text-sm"
  >
    A new verification link has been sent to your email address.
  </p>
  <div class="flex flex-col gap-3">
    <Form v-slot="{ processing }" v-bind="send.form()">
      <Button type="submit" class="w-full" :disabled="processing">
        Resend verification email
      </Button>
    </Form>
    <Form v-bind="logout.form()">
      <Button type="submit" variant="link" class="px-0">Log out</Button>
    </Form>
  </div>
</template>
