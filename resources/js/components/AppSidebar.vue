<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { LayoutDashboard, PackageOpen } from '@lucide/vue';
import {
  Sidebar,
  SidebarContent,
  SidebarGroup,
  SidebarHeader,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  SidebarRail,
  useSidebar
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

defineOptions({ name: 'AppSidebar' });

const { state } = useSidebar();

const mainNavItems: NavItem[] = [
  { title: 'Dashboard', href: dashboard(), icon: LayoutDashboard }
];
</script>

<template>
  <Sidebar collapsible="icon" variant="sidebar">
    <SidebarHeader>
      <SidebarMenu>
        <SidebarMenuItem>
          <SidebarMenuButton size="lg" as-child>
            <Link :href="dashboard()">
              <div
                class="bg-primary text-primary-foreground flex size-8 items-center justify-center rounded-lg"
              >
                <PackageOpen class="size-4" aria-hidden="true" />
              </div>
              <span
                :class="{ hidden: state === 'collapsed' }"
                class="truncate font-semibold"
                >Gear Booking</span
              >
            </Link>
          </SidebarMenuButton>
        </SidebarMenuItem>
      </SidebarMenu>
    </SidebarHeader>
    <SidebarContent>
      <SidebarGroup>
        <SidebarMenu>
          <SidebarMenuItem v-for="item in mainNavItems" :key="item.title">
            <SidebarMenuButton as-child :tooltip="item.title">
              <Link :href="item.href">
                <component :is="item.icon" aria-hidden="true" />
                <span>{{ item.title }}</span>
              </Link>
            </SidebarMenuButton>
          </SidebarMenuItem>
        </SidebarMenu>
      </SidebarGroup>
    </SidebarContent>
    <SidebarRail />
  </Sidebar>
</template>
