<script setup lang="ts">
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { CreditCard, Lock } from 'lucide-vue-next';
import { computed } from 'vue';

/**
 * What a student can pay with. Stripe Checkout: cards, plus Apple Pay and Google
 * Pay on devices that support them when switched on in the Stripe dashboard.
 * Paddle: cards, PayPal, Apple Pay and Google Pay, sold by Paddle as reseller.
 * PayFast: Visa and Mastercard, charged in PKR.
 */
const provider = computed(() => usePage<SharedData>().props.payments?.provider ?? 'stripe');
const methods = computed(() =>
    provider.value === 'payfast'
        ? ['Visa', 'Mastercard']
        : provider.value === 'paddle'
          ? ['Visa', 'Mastercard', 'American Express', 'PayPal', 'Apple Pay', 'Google Pay']
          : ['Visa', 'Mastercard', 'American Express', 'Apple Pay', 'Google Pay'],
);
</script>
<template>
    <div class="space-y-2">
        <ul class="flex flex-wrap gap-1.5" aria-label="Ways to pay">
            <li
                v-for="method in methods"
                :key="method"
                class="inline-flex items-center gap-1 rounded-md border bg-background px-2 py-0.5 text-[11px] font-semibold text-foreground"
            >
                <CreditCard v-if="method === 'Visa'" class="size-3 text-primary" aria-hidden="true" />{{ method }}
            </li>
        </ul>
        <p v-if="provider === 'payfast'" class="flex items-center gap-1 text-[11px] text-muted-foreground">
            <Lock class="size-3 shrink-0" aria-hidden="true" />Secure card payment processed by PayFast (licensed by the State Bank of Pakistan). You
            are charged in Pakistani rupees; your bank converts the amount. Your card details are sent to PayFast and never stored by us.
        </p>
        <p v-else-if="provider === 'paddle'" class="flex items-center gap-1 text-[11px] text-muted-foreground">
            <Lock class="size-3 shrink-0" aria-hidden="true" />Secure checkout by Paddle.com, our online reseller and Merchant of Record, who handles
            the payment and VAT. We never see your card details.
        </p>
        <p v-else class="flex items-center gap-1 text-[11px] text-muted-foreground">
            <Lock class="size-3" aria-hidden="true" />Secure payment by Stripe. Cards from every country, Pakistan included. We never see your card
            details.
        </p>
    </div>
</template>
