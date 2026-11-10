import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { Component } from 'vue';

export interface BreadcrumbItem {
  title: string;
  href?: InertiaLinkProps['href'];
}

export interface NavItem {
  title: string;
  href: InertiaLinkProps['href'];
  icon: Component;
}
