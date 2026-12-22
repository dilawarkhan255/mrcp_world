<script setup lang="ts">
/**
 * The ways to pay that are switched on in the owner's Stripe dashboard (checked 2026-12-14):
 * Visa and Mastercard cards, Apple Pay and Google Pay. Simple drawings of the acceptance marks.
 * Add another one only once it is switched on in Stripe.
 */
withDefaults(defineProps<{ size?: 'sm' | 'md' }>(), { size: 'md' });
</script>

<template>
    <span class="mw-keep-white inline-flex flex-wrap items-center gap-1.5" role="list" aria-label="Visa, Mastercard, Apple Pay and Google Pay">
        <!-- Visa -->
        <svg
            viewBox="0 0 48 30"
            :class="size === 'sm' ? 'h-6' : 'h-7'"
            class="mw-keep-white w-auto rounded-[5px] border border-slate-200 bg-white"
            role="listitem"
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
            :class="size === 'sm' ? 'h-6' : 'h-7'"
            class="mw-keep-white w-auto rounded-[5px] border border-slate-200 bg-white"
            role="listitem"
            aria-label="Mastercard"
        >
            <circle cx="19.5" cy="15" r="8" fill="#eb001b" />
            <circle cx="28.5" cy="15" r="8" fill="#f79e1b" />
            <path d="M24 8.4a8 8 0 0 1 0 13.2a8 8 0 0 1 0-13.2z" fill="#ff5f00" />
        </svg>
        <!-- Apple Pay -->
        <svg
            viewBox="0 0 48 30"
            :class="size === 'sm' ? 'h-6' : 'h-7'"
            class="w-auto rounded-[5px] border border-black bg-black"
            role="listitem"
            aria-label="Apple Pay"
        >
            <path
                d="M14.3 10.6c.6-.7 1-1.7.9-2.6-.9 0-1.9.6-2.5 1.3-.6.6-1 1.6-.9 2.5 1 .1 1.9-.5 2.5-1.2zm.9 1.4c-1.4-.1-2.5.8-3.2.8-.7 0-1.6-.7-2.7-.7-1.4 0-2.7.8-3.4 2.1-1.5 2.5-.4 6.3 1 8.4.7 1 1.5 2.1 2.6 2.1 1 0 1.4-.7 2.7-.7 1.2 0 1.6.7 2.7.6 1.1 0 1.8-1 2.5-2.1.8-1.1 1.1-2.2 1.1-2.3 0 0-2.2-.8-2.2-3.3 0-2.1 1.7-3 1.8-3.1-1-1.4-2.5-1.6-3-1.6z"
                fill="#fff"
                transform="translate(1 -1) scale(0.95)"
            />
            <text
                x="32"
                y="20"
                text-anchor="middle"
                font-family="-apple-system, 'Helvetica Neue', Arial, sans-serif"
                font-size="11.5"
                font-weight="600"
                fill="#fff"
            >
                Pay
            </text>
        </svg>
        <!-- Google Pay -->
        <svg
            viewBox="0 0 48 30"
            :class="size === 'sm' ? 'h-6' : 'h-7'"
            class="mw-keep-white w-auto rounded-[5px] border border-slate-200 bg-white"
            role="listitem"
            aria-label="Google Pay"
        >
            <text x="6" y="20" font-family="Arial, Helvetica, sans-serif" font-size="13" font-weight="700" fill="#4285f4">G</text>
            <text x="17" y="20" font-family="Arial, Helvetica, sans-serif" font-size="11.5" font-weight="500" fill="#5f6368">Pay</text>
        </svg>
    </span>
</template>
