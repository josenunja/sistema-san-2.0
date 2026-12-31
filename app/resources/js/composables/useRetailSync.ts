import { onMounted, onUnmounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';

/** Refresh server-owned props only. Carts, payment drafts and idempotency keys remain local. */
export function useRetailSync(enabled: () => boolean, busy: () => boolean) {
    const connected = ref(false);
    const lastUpdated = ref('');
    let timer: ReturnType<typeof setInterval> | undefined;
    let checking = false;
    let disposed = false;
    let controller: AbortController | undefined;
    async function refresh() {
        if (!enabled() || checking || busy() || document.hidden) return;
        checking = true;
        controller = new AbortController();
        const timeout = setTimeout(() => controller?.abort(), 4000);
        try {
            const response = await fetch('/escritorio/instalacion', {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (!response.ok || !(await response.json()).ready)
                throw new Error('No disponible');
            if (disposed) return;
            connected.value = true;
            router.reload({
                only: ['data', 'warehouses'],
                onSuccess: () => {
                    lastUpdated.value = new Date().toLocaleTimeString('es-PE');
                },
                onFinish: () => {
                    checking = false;
                },
            });
        } catch {
            if (!disposed) connected.value = false;
            checking = false;
        } finally {
            clearTimeout(timeout);
        }
    }
    onMounted(() => {
        void refresh();
        timer = setInterval(() => void refresh(), 3000);
        window.addEventListener('online', refresh);
    });
    onUnmounted(() => {
        disposed = true;
        controller?.abort();
        clearInterval(timer);
        window.removeEventListener('online', refresh);
    });
    return { connected, lastUpdated };
}
