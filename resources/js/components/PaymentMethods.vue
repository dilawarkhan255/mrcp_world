<script setup lang="ts">
import AcceptedCards from '@/components/payment/AcceptedCards.vue';
import { Lock } from 'lucide-vue-next';

/**
 * What a student can pay with on Stripe Checkout: the ways that are on in the owner's
 * Stripe dashboard (components/payment/PaymentLogos.vue).
 */
</script>
<template>
    <div class="space-y-2">
        <AcceptedCards compact class="!justify-start" />
        <p class="flex items-start gap-1 text-[11px] leading-relaxed text-muted-foreground">
            <Lock class="mt-0.5 size-3 shrink-0" aria-hidden="true" />We never see your card details. A card from Pakistan or another country works
            when your bank allows online international payments.
        </p>
    </div>
</template>
