<script setup lang="ts">
import { whatsappHelpLink } from '@/lib/whatsapp';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { ChevronDown, CreditCard, Lock, MessageCircle, RefreshCw, ShieldCheck, Smartphone } from 'lucide-vue-next';
import { computed } from 'vue';

/**
 * "Your payment is safe" on the checkout page: how Stripe keeps the card safe, what happens after
 * "Continue to secure payment", what to do when a card does not work, a short FAQ and WhatsApp help.
 * Every line is true of the Stripe Checkout flow (App\Services\StripeCheckout); no bank names or fees.
 */
const page = usePage<SharedData>();
const whatsapp = computed(() => whatsappHelpLink(page.props.links?.whatsapp_chat ?? null));

const steps = [
    { title: 'Stripe opens', body: "You go to Stripe's secure payment page (checkout.stripe.com)." },
    { title: 'Pay your way', body: 'Card, Apple Pay or Google Pay. Your bank may ask for a code or a tap in its app.' },
    { title: 'Start revising', body: 'You come back here and your Qbank opens as soon as the payment is confirmed.' },
];
const faq = [
    {
        q: 'Is it safe to pay by card here?',
        a: 'Yes. The payment happens on Stripe, a global payment company certified to the highest card security level (PCI DSS Level 1). Your card number goes to Stripe only; MRCP World never sees or stores it.',
    },
    {
        q: 'What if the payment does not go through?',
        a: 'Then you are not charged. You can try again, use another card or Google Pay / Apple Pay, or message us on WhatsApp and we will help.',
    },
    {
        q: 'Will I pay more than the price shown?',
        a: 'We charge the price shown, in pounds (GBP), once. Nothing renews on its own. If your card is in another currency, your bank converts it and may add its own fee.',
    },
    {
        q: 'Can I get a refund?',
        a: 'Yes, under our refund policy. Read it before you pay.',
    },
];
</script>

<template>
    <section class="rounded-2xl border bg-card p-5 shadow-sm sm:p-6" aria-labelledby="payment-trust-title">
        <div class="flex flex-wrap items-center gap-3">
            <span class="flex size-10 items-center justify-center rounded-xl bg-green-50 text-green-700 dark:bg-green-950 dark:text-green-300">
                <ShieldCheck class="size-5" aria-hidden="true" />
            </span>
            <div>
                <h2 id="payment-trust-title" class="mw-card-title">Your payment is safe</h2>
                <p class="text-sm text-muted-foreground">Payments are handled by Stripe. We never see your card details.</p>
            </div>
            <a href="/secure-payment" target="_blank" class="ml-auto text-sm font-semibold text-primary hover:underline">See how payment works →</a>
        </div>

        <div class="mt-5 grid gap-4 lg:grid-cols-3">
            <!-- 1. How it is kept safe -->
            <div class="rounded-xl border p-4">
                <p class="flex items-center gap-2 text-sm font-semibold"><Lock class="size-4 text-primary" aria-hidden="true" />Secure by Stripe</p>
                <ul class="mt-3 space-y-2 text-sm text-muted-foreground">
                    <li>Your card number goes to Stripe only, never to MRCP World.</li>
                    <li>Stripe is certified to the highest card security level (PCI DSS Level 1).</li>
                    <li>Your bank may confirm the payment with a code or its app (3D Secure).</li>
                </ul>
            </div>

            <!-- 2. What happens next -->
            <div class="rounded-xl border p-4">
                <p class="flex items-center gap-2 text-sm font-semibold">
                    <CreditCard class="size-4 text-primary" aria-hidden="true" />What happens next
                </p>
                <ol class="mt-3 space-y-2.5">
                    <li v-for="(step, index) in steps" :key="step.title" class="flex gap-2.5 text-sm">
                        <span
                            class="flex size-5 shrink-0 items-center justify-center rounded-full bg-primary text-[11px] font-bold text-primary-foreground"
                            aria-hidden="true"
                            >{{ index + 1 }}</span
                        >
                        <span
                            ><span class="font-medium">{{ step.title }}.</span> <span class="text-muted-foreground">{{ step.body }}</span></span
                        >
                    </li>
                </ol>
            </div>

            <!-- 3. When a card does not work -->
            <div class="rounded-xl border p-4">
                <p class="flex items-center gap-2 text-sm font-semibold">
                    <RefreshCw class="size-4 text-primary" aria-hidden="true" />Card not working?
                </p>
                <ul class="mt-3 space-y-2 text-sm text-muted-foreground">
                    <li class="flex gap-2">
                        <Smartphone class="mt-0.5 size-4 shrink-0" aria-hidden="true" />Many banks, for example in Pakistan, keep online and
                        international payments off. Turn them on in your bank app, then try again.
                    </li>
                    <li>If a payment fails, you are not charged.</li>
                    <li>Try another card, Google Pay or Apple Pay.</li>
                </ul>
                <a
                    v-if="whatsapp"
                    :href="whatsapp"
                    target="_blank"
                    rel="noopener"
                    class="mt-4 inline-flex min-h-[40px] w-full items-center justify-center gap-2 rounded-lg bg-[#25d366] px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1ebe5a]"
                    ><MessageCircle class="size-4" aria-hidden="true" />Payment help on WhatsApp</a
                >
                <a v-else href="/contact" class="mt-4 inline-flex text-sm font-semibold text-primary hover:underline">Contact us for payment help</a>
            </div>
        </div>

        <div class="mt-5 divide-y rounded-xl border">
            <details v-for="item in faq" :key="item.q" class="group px-4">
                <summary
                    class="flex min-h-[44px] cursor-pointer list-none items-center justify-between gap-3 text-sm font-medium [&::-webkit-details-marker]:hidden"
                >
                    {{ item.q }}
                    <ChevronDown class="size-4 shrink-0 text-muted-foreground transition-transform group-open:rotate-180" aria-hidden="true" />
                </summary>
                <p class="pb-4 text-sm text-muted-foreground">
                    {{ item.a }}
                    <a
                        v-if="item.q.startsWith('Can I get a refund')"
                        href="/refund-policy"
                        target="_blank"
                        class="font-medium text-primary hover:underline"
                        >Refund policy</a
                    >
                </p>
            </details>
        </div>
    </section>
</template>
