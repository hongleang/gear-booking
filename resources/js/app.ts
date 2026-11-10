import { createInertiaApp, router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
  title: (title) => (title ? `${title} - ${appName}` : appName),
  layout: (name) => (name.startsWith('auth/') ? AuthLayout : AppLayout),
  withApp: (app) => {
    app.directive('focus', {
      mounted: (el: HTMLElement, shouldFocus) => {
        if (shouldFocus.value !== false) {
          el.focus();
        }
      }
    });
  },
  progress: {
    color: '#4B5563'
  }
});

router.on('networkError', () => {
  toast.error('Network error. Check your connection and try again.');
});
