<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronsUpDown, LogOut, Settings } from '@lucide/vue';
import { computed } from 'vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger
} from '@/components/ui/dropdown-menu';
import { edit as profileEdit } from '@/actions/App/Http/Controllers/ProfileController';
import { logout } from '@/routes';

defineOptions({ name: 'UserMenu' });

const page = usePage();

const user = computed(() => page.props.auth.user);

const fullName = computed(() =>
  [user.value?.first_name, user.value?.last_name].filter(Boolean).join(' ')
);

const initials = computed(() =>
  `${user.value?.first_name?.charAt(0) ?? ''}${user.value?.last_name?.charAt(0) ?? ''}`.toUpperCase()
);
</script>

<template>
  <DropdownMenu v-if="user">
    <DropdownMenuTrigger
      class="hover:bg-accent focus-visible:ring-ring flex items-center gap-2 rounded-md p-1 pr-2 text-sm outline-none focus-visible:ring-2"
      aria-label="Open user menu"
    >
      <Avatar class="size-8">
        <AvatarFallback>{{ initials }}</AvatarFallback>
      </Avatar>
      <span class="hidden max-w-40 truncate font-medium sm:inline">
        {{ fullName }}
      </span>
      <ChevronsUpDown class="text-muted-foreground size-4" aria-hidden="true" />
    </DropdownMenuTrigger>
    <DropdownMenuContent align="end" class="w-56">
      <DropdownMenuLabel class="flex flex-col">
        <span class="truncate font-medium">{{ fullName }}</span>
        <span class="text-muted-foreground truncate text-xs font-normal">
          {{ user.email }}
        </span>
      </DropdownMenuLabel>
      <DropdownMenuSeparator />
      <DropdownMenuItem as-child>
        <Link :href="profileEdit()" class="w-full cursor-pointer">
          <Settings class="size-4" aria-hidden="true" />
          Settings
        </Link>
      </DropdownMenuItem>
      <DropdownMenuItem as-child>
        <Link :href="logout()" as="button" class="w-full cursor-pointer">
          <LogOut class="size-4" aria-hidden="true" />
          Log out
        </Link>
      </DropdownMenuItem>
    </DropdownMenuContent>
  </DropdownMenu>
</template>
