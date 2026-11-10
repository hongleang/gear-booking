<script setup lang="ts">
import { Head, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
  update,
  updatePassword
} from '@/actions/App/Http/Controllers/ProfileController';
import FormField from '@/components/FormField.vue';
import PageHeader from '@/components/PageHeader.vue';
import SettingsNav from '@/components/SettingsNav.vue';
import { Button } from '@/components/ui/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { ResourceItem, UserFormData, UserRecord } from '@/types';

defineOptions({ name: 'SettingsProfilePage' });

const props = defineProps<{
  profile: ResourceItem<UserRecord>;
}>();

setLayoutProps({
  breadcrumbs: [{ title: 'Settings' }, { title: 'Profile' }]
});

const profileForm = useForm<UserFormData>({
  first_name: props.profile.data.first_name,
  last_name: props.profile.data.last_name,
  mobile_phone: props.profile.data.mobile_phone ?? '',
  email: props.profile.data.email
});

const passwordForm = useForm({
  current_password: '',
  password: '',
  password_confirmation: ''
});

function saveProfile(): void {
  profileForm.patch(update().url, { preserveScroll: true });
}

function savePassword(): void {
  passwordForm.put(updatePassword().url, {
    preserveScroll: true,
    onSuccess: () => passwordForm.reset(),
    onError: () => passwordForm.reset('password', 'password_confirmation')
  });
}
</script>

<template>
  <Head title="Profile" />
  <PageHeader title="Settings" description="Manage your account." />
  <SettingsNav current="profile" />

  <Card>
    <CardHeader>
      <CardTitle>Profile</CardTitle>
      <CardDescription>
        Changing your email address requires you to verify it again.
      </CardDescription>
    </CardHeader>
    <CardContent>
      <form class="flex max-w-xl flex-col gap-4" @submit.prevent="saveProfile">
        <div class="grid gap-4 sm:grid-cols-2">
          <FormField
            v-slot="{ id, describedBy, invalid }"
            label="First name"
            :error="profileForm.errors.first_name"
            required
          >
            <Input
              :id="id"
              v-model="profileForm.first_name"
              autocomplete="given-name"
              required
              :aria-describedby="describedBy"
              :aria-invalid="invalid"
            />
          </FormField>
          <FormField
            v-slot="{ id, describedBy, invalid }"
            label="Last name"
            :error="profileForm.errors.last_name"
            required
          >
            <Input
              :id="id"
              v-model="profileForm.last_name"
              autocomplete="family-name"
              required
              :aria-describedby="describedBy"
              :aria-invalid="invalid"
            />
          </FormField>
        </div>
        <FormField
          v-slot="{ id, describedBy, invalid }"
          label="Email"
          :error="profileForm.errors.email"
          required
        >
          <Input
            :id="id"
            v-model="profileForm.email"
            type="email"
            autocomplete="email"
            required
            :aria-describedby="describedBy"
            :aria-invalid="invalid"
          />
        </FormField>
        <FormField
          v-slot="{ id, describedBy, invalid }"
          label="Mobile phone"
          :error="profileForm.errors.mobile_phone"
        >
          <Input
            :id="id"
            v-model="profileForm.mobile_phone"
            type="tel"
            autocomplete="tel"
            :aria-describedby="describedBy"
            :aria-invalid="invalid"
          />
        </FormField>
        <div>
          <Button type="submit" :disabled="profileForm.processing">
            Save profile
          </Button>
        </div>
      </form>
    </CardContent>
  </Card>

  <Card>
    <CardHeader>
      <CardTitle>Password</CardTitle>
      <CardDescription>Use a long, unique password.</CardDescription>
    </CardHeader>
    <CardContent>
      <form class="flex max-w-xl flex-col gap-4" @submit.prevent="savePassword">
        <FormField
          v-slot="{ id, describedBy, invalid }"
          label="Current password"
          :error="passwordForm.errors.current_password"
          required
        >
          <Input
            :id="id"
            v-model="passwordForm.current_password"
            type="password"
            autocomplete="current-password"
            required
            :aria-describedby="describedBy"
            :aria-invalid="invalid"
          />
        </FormField>
        <FormField
          v-slot="{ id, describedBy, invalid }"
          label="New password"
          :error="passwordForm.errors.password"
          required
        >
          <Input
            :id="id"
            v-model="passwordForm.password"
            type="password"
            autocomplete="new-password"
            required
            :aria-describedby="describedBy"
            :aria-invalid="invalid"
          />
        </FormField>
        <FormField v-slot="{ id }" label="Confirm new password" required>
          <Input
            :id="id"
            v-model="passwordForm.password_confirmation"
            type="password"
            autocomplete="new-password"
            required
          />
        </FormField>
        <div>
          <Button type="submit" :disabled="passwordForm.processing">
            Update password
          </Button>
        </div>
      </form>
    </CardContent>
  </Card>
</template>
