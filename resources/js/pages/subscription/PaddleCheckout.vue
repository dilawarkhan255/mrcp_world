<script setup lang="ts">
import PaymentMethods from '@/components/PaymentMethods.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { CreditCard, LoaderCircle } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Paddle's overlay checkout for one waiting subscription. Paddle.js is loaded from
 * Paddle's CDN; the card is typed in Paddle's frame, never on our page. When Paddle
 * reports checkout.completed we go to the success route, which asks Paddle's API.
 */
const props = defineProps<{
    checkout: { transactionId: string; clientToken: string; sandbox: boolean; email: string; successUrl: string };
    plan: { qbank: string; duration: string; price: string };
}>();

interface PaddleEvent {
    name?: string;
}
interface PaddleJs {
    Environment: { set: (environment: string) => void };
    Initialize: (options: { token: string; eventCallback: (event: PaddleEvent) => void }) => void;
    Checkout: { open: (options: Record<string, unknown>) => void; close: () => void };
}
declare global {
    interface Window {
        Paddle?: PaddleJs;
        mwPaddleReady?: boolean;
        /** The handler of the checkout page now open (Paddle.js keeps the first callback it is given). */
        mwPaddleEvent?: (event: PaddleEvent) => void;
    }
}

const SCRIPT = 'https://cdn.paddle.com/paddle/v2/paddle.js';
const loading = ref(true);
const failed = ref(false);
const done = ref(false);

function loadScript(): Promise<void> {
    if (window.Paddle) return Promise.resolve();
    return new Promise((resolve, reject) => {
        const tag = document.createElement('script');
        tag.src = SCRIPT;
        tag.async = true;
        tag.onload = () => resolve();
        tag.onerror = () => reject(new Error('Paddle.js could not be loaded'));
        document.head.appendChild(tag);
    });
}

function open() {
    window.Paddle?.Checkout.open({
        transactionId: props.checkout.transactionId,
        customer: { email: props.checkout.email },
        settings: { displayMode: 'overlay', theme: 'light', locale: 'en', allowLogout: false },
    });
}

onMounted(async () => {
    try {
        await loadScript();
        const paddle = window.Paddle;
        if (!paddle) throw new Error('Paddle.js missing');
        window.mwPaddleEvent = (event) => {
            if (event.name === 'checkout.completed' && !done.value) {
                done.value = true;
                // Let Paddle show its confirmation for a moment, then confirm on our side.
                window.setTimeout(() => {
                    window.Paddle?.Checkout.close();
                    router.visit(props.checkout.successUrl);
                }, 1500);
            }
        };
        // Paddle.js is initialised once per page load; later visits only open the checkout.
        if (!window.mwPaddleReady) {
            if (props.checkout.sandbox) paddle.Environment.set('sandbox');
            paddle.Initialize({ token: props.checkout.clientToken, eventCallback: (event) => window.mwPaddleEvent?.(event) });
            window.mwPaddleReady = true;
        }
        open();
    } catch {
        failed.value = true;
    } finally {
        loading.value = false;
    }
});
onBeforeUnmount(() => {
    window.mwPaddleEvent = undefined;
    if (!done.value) window.Paddle?.Checkout.close();
});
</script>

<template>
    <Head title="Checkout" />
    <AppLayout
        :breadcrumbs="[
            { title: 'Subscription', href: '/subscription' },
            { title: 'Checkout', href: '/subscription' },
        ]"
    >
        <div class="mx-auto w-full max-w-xl space-y-6 p-6 md:p-10">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-primary">Checkout</p>
                <h1 class="mt-2 text-2xl font-semibold">{{ plan.qbank }}</h1>
                <p class="mt-1 text-sm text-muted-foreground">{{ plan.duration }} · {{ plan.price }}, VAT included</p>
            </div>
            <p v-if="checkout.sandbox" class="rounded-lg border border-dashed p-3 text-xs text-muted-foreground">
                Test mode (Paddle sandbox): use a Paddle test card. No real money is taken.
            </p>
            <p v-if="failed" role="alert" class="rounded-lg border border-destructive/40 bg-destructive/10 p-3 text-sm">
                The secure checkout could not be loaded. Check your connection or ad blocker, then reload this page. You have not been charged.
            </p>
            <div class="space-y-4 rounded-xl border bg-card p-6">
                <p class="text-sm text-muted-foreground">
                    The secure Paddle checkout opens over this page. Closed it by mistake? Open it again here.
                </p>
                <Button class="h-11 w-full text-base" :disabled="loading || failed || done" @click="open">
                    <LoaderCircle v-if="loading || done" class="size-4 animate-spin" aria-hidden="true" />
                    <CreditCard v-else class="size-4" aria-hidden="true" />{{ done ? 'Confirming your payment…' : 'Open checkout' }}
                </Button>
                <PaymentMethods />
            </div>
            <p class="text-center text-xs text-muted-foreground">
                <Link href="/subscription" class="underline underline-offset-2 hover:text-foreground">Back to plans</Link>
            </p>
        </div>
    </AppLayout>
</template>
