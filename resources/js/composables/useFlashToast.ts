import { usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import { toast } from 'vue-sonner';

/**
 * Shows the `flash.success` and `flash.error` messages shared by the server as toasts.
 * Watches the whole flash object, which Inertia replaces on every response.
 */
export function useFlashToast(): void {
  const page = usePage();

  watch(
    () => page.props.flash,
    (flash) => {
      if (flash?.success) {
        toast.success(flash.success);
      }

      if (flash?.error) {
        toast.error(flash.error);
      }
    },
    { immediate: true }
  );
}
