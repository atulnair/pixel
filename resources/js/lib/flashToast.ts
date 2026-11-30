import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import type { FlashToast } from '@/types/ui';

type PageFlash = {
    success?: string | null;
    toast?: FlashToast;
};

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash as PageFlash | undefined;
        const data = flash?.toast;

        if (data?.message) {
            toast[data.type](data.message);
        }

        if (flash?.success) {
            toast.success(flash.success);
        }
    });

    // Session flash shared via Inertia props (e.g. with('success', ...))
    router.on('success', (event) => {
        const flash = (event.detail.page.props as { flash?: PageFlash }).flash;

        if (flash?.success) {
            toast.success(flash.success);
        }
    });
}
