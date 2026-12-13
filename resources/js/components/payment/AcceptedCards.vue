<script setup lang="ts">
import PaymentLogos from '@/components/payment/PaymentLogos.vue';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/** "We accept" with the ways to pay that are on in Stripe; hidden while card payment is off. */
withDefaults(defineProps<{ compact?: boolean }>(), { compact: false });
const card = computed(() => !!usePage<SharedData>().props.payments?.card);
</script>

<template>
    <div v-if="card" class="flex flex-wrap items-center justify-center gap-x-3 gap-y-2 text-sm text-muted-strong" :class="compact ? 'text-xs' : ''">
        <span class="font-medium">We accept</span>
        <PaymentLogos :size="compact ? 'sm' : 'md'" />
        <span>debit or credit cards, Apple Pay and Google Pay · secure payment by Stripe</span>
    </div>
</template>
