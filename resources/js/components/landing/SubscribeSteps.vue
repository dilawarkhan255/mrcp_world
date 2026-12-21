<script setup lang="ts">
import type { LandingPlan, LandingPlanGroup } from '@/types/landing';
import { computed } from 'vue';

/**
 * How to subscribe, in the four real steps of the app (register with a package, Stripe
 * Checkout, email confirmation, the app opens), each with a small drawing of that screen.
 * The price in the drawings is the cheapest real plan; without plans no price is drawn.
 */
const props = defineProps<{ plans?: LandingPlanGroup[] }>();

const cheapest = computed<LandingPlan | null>(() => {
    const all = (props.plans ?? []).flatMap((group) => group.plans);
    if (!all.length) return null;
    return [...all].sort((a, b) => Number(a.amount.replace(/,/g, '')) - Number(b.amount.replace(/,/g, '')))[0];
});
const price = computed(() => cheapest.value?.price ?? '');
const planLine = computed(() => (cheapest.value ? `${cheapest.value.duration} · ${cheapest.value.price}` : '3 months'));

const steps = [
    {
        title: 'Choose your Qbank and sign up',
        body: 'Pick MRCP 1 or MRCP 2 and a 3 or 5 month plan, then enter your name, email and a password. Tick the box to start your access straight away.',
    },
    {
        title: 'Pay securely',
        body: 'You go to Stripe, our payment partner, and pay with a Visa or Mastercard card, Apple Pay or Google Pay. We never see your card details.',
    },
    {
        title: 'Confirm your email',
        body: 'Once your payment is confirmed, we send you a link by email. Click it to confirm your address. If you cannot find it, check your spam folder.',
    },
    {
        title: 'Start revising',
        body: 'Your Qbank opens at once. A welcome window shows where to start, and a welcome email confirms your plan and end date.',
    },
];
</script>

<template>
    <ol class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <li v-for="(step, index) in steps" :key="step.title" class="relative flex flex-col rounded-card border bg-white p-5 shadow-sm">
            <!-- A small drawing of the screen of this step. -->
            <div class="mw-keep-white overflow-hidden rounded-xl border border-slate-200 bg-[#f4f7fb]" aria-hidden="true">
                <svg viewBox="0 0 240 150" class="block h-auto w-full" font-family="Inter, system-ui, sans-serif" role="presentation">
                    <defs>
                        <linearGradient :id="'mw-step-grad-' + index" x1="0" x2="1" y1="0" y2="0">
                            <stop offset="0" stop-color="#d9620b" />
                            <stop offset="0.5" stop-color="#1f9d55" />
                            <stop offset="1" stop-color="#1e6fd9" />
                        </linearGradient>
                    </defs>
                    <!-- Browser window -->
                    <rect x="10" y="8" width="220" height="134" rx="8" fill="#ffffff" stroke="#dbe3ee" />
                    <path d="M10 16a8 8 0 0 1 8-8h204a8 8 0 0 1 8 8v8H10z" fill="#eef2f8" />
                    <circle cx="20" cy="16" r="2.5" fill="#f87171" />
                    <circle cx="28" cy="16" r="2.5" fill="#fbbf24" />
                    <circle cx="36" cy="16" r="2.5" fill="#34d399" />

                    <!-- 1. Sign-up form with the package -->
                    <g v-if="index === 0">
                        <text x="22" y="38" font-size="8" font-weight="700" fill="#0b2e70">Choose a package and sign up</text>
                        <rect x="22" y="45" width="96" height="22" rx="5" fill="#eaf6ef" stroke="#1f9d55" />
                        <circle cx="31" cy="56" r="3.5" fill="#1f9d55" />
                        <text x="38" y="54" font-size="6.5" font-weight="700" fill="#0b2e70">MRCP 1</text>
                        <text x="38" y="62" font-size="5.5" fill="#475569">{{ planLine }}</text>
                        <rect x="122" y="45" width="96" height="22" rx="5" fill="#ffffff" stroke="#dbe3ee" />
                        <circle cx="131" cy="56" r="3.5" fill="none" stroke="#94a3b8" />
                        <text x="138" y="54" font-size="6.5" font-weight="700" fill="#0b2e70">MRCP 2</text>
                        <text x="138" y="62" font-size="5.5" fill="#475569">{{ planLine }}</text>
                        <rect x="22" y="73" width="196" height="10" rx="3" fill="#f1f5f9" stroke="#e2e8f0" />
                        <text x="26" y="80.5" font-size="5.5" fill="#94a3b8">Name</text>
                        <rect x="22" y="87" width="196" height="10" rx="3" fill="#f1f5f9" stroke="#e2e8f0" />
                        <text x="26" y="94.5" font-size="5.5" fill="#94a3b8">Email</text>
                        <rect x="22" y="101" width="196" height="10" rx="3" fill="#f1f5f9" stroke="#e2e8f0" />
                        <text x="26" y="108.5" font-size="5.5" fill="#94a3b8">Password</text>
                        <rect x="22" y="115" width="7" height="7" rx="1.5" fill="#1e6fd9" />
                        <path d="M23.8 118.6l1.6 1.6 2.8-3" stroke="#fff" stroke-width="1.2" fill="none" />
                        <text x="33" y="121" font-size="5.5" fill="#475569">Start my access straight away</text>
                        <rect x="22" y="126" width="196" height="11" rx="4" :fill="'url(#mw-step-grad-' + index + ')'" />
                        <text x="120" y="133.5" font-size="6" font-weight="700" fill="#fff" text-anchor="middle">Create account and pay by card</text>
                    </g>

                    <!-- 2. Card payment on Stripe -->
                    <g v-else-if="index === 1">
                        <rect x="60" y="32" width="120" height="102" rx="8" fill="#ffffff" stroke="#dbe3ee" />
                        <rect x="74" y="42" width="10" height="8" rx="1.5" fill="none" stroke="#1f9d55" stroke-width="1.4" />
                        <path d="M76 42v-2.5a3 3 0 0 1 6 0V42" fill="none" stroke="#1f9d55" stroke-width="1.4" />
                        <text x="89" y="49" font-size="7" font-weight="700" fill="#0b2e70">Secure payment</text>
                        <text x="74" y="62" font-size="5.5" fill="#475569">Card number</text>
                        <rect x="140" y="56" width="12" height="7.5" rx="1.5" fill="#fff" stroke="#cbd5e1" stroke-width="0.6" />
                        <text x="146" y="61.6" font-size="3.6" font-weight="900" font-style="italic" fill="#1a1f71" text-anchor="middle">VISA</text>
                        <rect x="154" y="56" width="12" height="7.5" rx="1.5" fill="#fff" stroke="#cbd5e1" stroke-width="0.6" />
                        <circle cx="158.6" cy="59.75" r="2.4" fill="#eb001b" />
                        <circle cx="161.4" cy="59.75" r="2.4" fill="#f79e1b" fill-opacity="0.9" />
                        <rect x="74" y="65" width="92" height="12" rx="3" fill="#f8fafc" stroke="#cbd5e1" />
                        <text x="79" y="73.5" font-size="6.5" fill="#0f172a" letter-spacing="0.5">•••• •••• •••• 4242</text>
                        <rect x="74" y="81" width="44" height="12" rx="3" fill="#f8fafc" stroke="#cbd5e1" />
                        <text x="79" y="89.5" font-size="6" fill="#64748b">MM / YY</text>
                        <rect x="122" y="81" width="44" height="12" rx="3" fill="#f8fafc" stroke="#cbd5e1" />
                        <text x="127" y="89.5" font-size="6" fill="#64748b">CVC</text>
                        <rect x="74" y="101" width="92" height="14" rx="4" fill="#0b2e70" />
                        <text x="120" y="110.5" font-size="6.5" font-weight="700" fill="#fff" text-anchor="middle">
                            {{ price ? 'Pay ' + price : 'Pay' }}
                        </text>
                        <rect x="74" y="119" width="44" height="9" rx="2" fill="#000" />
                        <text x="96" y="125.6" font-size="5.2" font-weight="600" fill="#fff" text-anchor="middle">Apple Pay</text>
                        <rect x="122" y="119" width="44" height="9" rx="2" fill="#fff" stroke="#cbd5e1" stroke-width="0.6" />
                        <text x="133" y="125.6" font-size="5.6" font-weight="700" fill="#4285f4" text-anchor="middle">G</text>
                        <text x="147" y="125.6" font-size="5.2" font-weight="500" fill="#5f6368" text-anchor="middle">Pay</text>
                    </g>

                    <!-- 3. The confirmation email -->
                    <g v-else-if="index === 2">
                        <rect x="62" y="36" width="116" height="74" rx="6" fill="#ffffff" stroke="#dbe3ee" />
                        <path d="M62 42l58 36 58-36" fill="none" stroke="#1e6fd9" stroke-width="2" stroke-linejoin="round" />
                        <rect x="62" y="36" width="116" height="74" rx="6" fill="none" stroke="#1e6fd9" stroke-width="2" />
                        <circle cx="172" cy="38" r="9" fill="#d9620b" />
                        <text x="172" y="41.5" font-size="9" font-weight="700" fill="#fff" text-anchor="middle">1</text>
                        <rect x="78" y="118" width="84" height="14" rx="4" fill="#1e6fd9" />
                        <text x="120" y="127.5" font-size="6.5" font-weight="700" fill="#fff" text-anchor="middle">Verify email address</text>
                    </g>

                    <!-- 4. The app opens -->
                    <g v-else>
                        <circle cx="120" cy="50" r="15" fill="#1f9d55" />
                        <path d="M112.5 50.5l5 5 10-11" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                        <text x="120" y="80" font-size="8.5" font-weight="700" fill="#0b2e70" text-anchor="middle">Welcome aboard!</text>
                        <rect x="30" y="90" width="88" height="18" rx="4" fill="#eef4ff" stroke="#c7d7f5" />
                        <text x="74" y="101.5" font-size="6" font-weight="600" fill="#0b2e70" text-anchor="middle">MCQ Bank</text>
                        <rect x="122" y="90" width="88" height="18" rx="4" fill="#eef4ff" stroke="#c7d7f5" />
                        <text x="166" y="101.5" font-size="6" font-weight="600" fill="#0b2e70" text-anchor="middle">Past papers</text>
                        <rect x="30" y="112" width="88" height="18" rx="4" fill="#eef4ff" stroke="#c7d7f5" />
                        <text x="74" y="123.5" font-size="6" font-weight="600" fill="#0b2e70" text-anchor="middle">Mock exams</text>
                        <rect x="122" y="112" width="88" height="18" rx="4" fill="#eef4ff" stroke="#c7d7f5" />
                        <text x="166" y="123.5" font-size="6" font-weight="600" fill="#0b2e70" text-anchor="middle">Textbook</text>
                    </g>
                </svg>
            </div>

            <div class="mt-4 flex items-center gap-2.5">
                <span
                    class="flex size-8 shrink-0 items-center justify-center rounded-full bg-dark-teal text-sm font-bold text-white"
                    aria-hidden="true"
                    >{{ index + 1 }}</span
                >
                <h3 class="font-heading text-base font-semibold leading-snug text-ink">{{ step.title }}</h3>
            </div>
            <p class="mt-2 text-sm leading-relaxed text-muted-strong">{{ step.body }}</p>
        </li>
    </ol>
</template>
