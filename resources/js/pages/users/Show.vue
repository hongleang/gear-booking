<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { computed } from 'vue';
import { edit, index } from '@/actions/App/Http/Controllers/UserController';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import type { ResourceItem, UserRecord } from '@/types';

defineOptions({ name: 'UsersShowPage' });

const props = defineProps<{
  user: ResourceItem<UserRecord>;
}>();

const fullName = computed(
  () => `${props.user.data.first_name} ${props.user.data.last_name}`
);

setLayoutProps({
  breadcrumbs: [
    { title: 'Dashboard' },
    { title: 'Users', href: index() },
    { title: fullName.value }
  ]
});

const details = computed(() => [
  { label: 'Email', value: props.user.data.email },
  { label: 'Mobile phone', value: props.user.data.mobile_phone ?? '—' },
  {
    label: 'Created',
    value: props.user.data.created_at
      ? new Date(props.user.data.created_at).toLocaleDateString()
      : '—'
  }
]);
</script>

<template>
  <Head :title="fullName" />
  <PageHeader :title="fullName">
    <template #actions>
      <Badge
        v-if="user.data.email_verified_at"
        class="bg-success text-success-foreground"
      >
        Verified
      </Badge>
      <Badge v-else class="bg-warning text-warning-foreground"
        >Unverified</Badge
      >
      <Button as-child>
        <Link :href="edit(user.data.id)">Edit</Link>
      </Button>
    </template>
  </PageHeader>
  <Card>
    <CardContent class="pt-6">
      <dl class="grid max-w-xl gap-4 sm:grid-cols-[10rem_1fr]">
        <template v-for="item in details" :key="item.label">
          <dt class="text-muted-foreground text-sm">{{ item.label }}</dt>
          <dd class="text-sm font-medium">{{ item.value }}</dd>
        </template>
      </dl>
    </CardContent>
  </Card>
</template>
