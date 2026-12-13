<script setup lang="ts">
/**
 * The cards we can say for sure that Stripe Checkout takes: Visa and Mastercard, debit or credit.
 * Add another brand only once the owner has checked it is switched on in the Stripe dashboard.
 */
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

withDefaults(defineProps<{ compact?: boolean }>(), { compact: false });
/** Hidden while card payment is off (manual payments only). */
const card = computed(() => !!usePage<SharedData>().props.payments?.card);
</script>

<template>
    <div v-if="card" class="flex flex-wrap items-center justify-center gap-x-3 gap-y-2 text-sm text-muted-strong" :class="compact ? 'text-xs' : ''">
        <span class="font-medium">We accept</span>
        <span class="mw-keep-white inline-flex items-center gap-1.5" aria-label="Visa and Mastercard">
            <!-- Visa -->
            <svg
                viewBox="0 0 48 30"
                :class="compact ? 'h-6' : 'h-7'"
                class="w-auto rounded-[5px] border border-slate-200 bg-white"
                role="img"
                aria-label="Visa"
            >
                <text
                    x="24"
                    y="20"
                    text-anchor="middle"
                    font-family="Arial, Helvetica, sans-serif"
                    font-size="13"
                    font-weight="900"
                    font-style="italic"
                    fill="#1a1f71"
                    letter-spacing="0.5"
                >
                    VISA
                </text>
            </svg>
            <!-- Mastercard -->
            <svg
                viewBox="0 0 48 30"
                :class="compact ? 'h-6' : 'h-7'"
                class="w-auto rounded-[5px] border border-slate-200 bg-white"
                role="img"
                aria-label="Mastercard"
            >
                <circle cx="19.5" cy="15" r="8" fill="#eb001b" />
                <circle cx="28.5" cy="15" r="8" fill="#f79e1b" />
                <path d="M24 8.4a8 8 0 0 1 0 13.2a8 8 0 0 1 0-13.2z" fill="#ff5f00" />
            </svg>
        </span>
        <span>debit or credit cards · secure payment by Stripe</span>
    </div>
</template>
