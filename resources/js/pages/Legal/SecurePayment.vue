<script setup lang="ts">
import PaymentLogos from '@/components/payment/PaymentLogos.vue';
import SeoHead from '@/components/SeoHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { whatsappHelpLink } from '@/lib/whatsapp';
import type { SharedData } from '@/types';
import type { LandingPlan, LandingPlanGroup } from '@/types/landing';
import { usePage } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowRight,
    BadgeCheck,
    ChevronDown,
    CircleCheck,
    Landmark,
    Lock,
    MessageCircle,
    RefreshCw,
    ShieldAlert,
    ShieldCheck,
    Smartphone,
} from 'lucide-vue-next';
import { computed } from 'vue';

/**
 * Paying safely: where the card details go (diagram), how to recognise Stripe's real page (a drawing
 * with numbered marks), what to do when a card does not work (flowchart and a drawn bank app), a short
 * FAQ and WhatsApp help. Every line is true of Stripe Checkout (App\Services\StripeCheckout); the
 * drawings are illustrations, not screenshots, and name no bank.
 */
const props = defineProps<{ appName: string; plans: LandingPlanGroup[]; card: boolean }>();

const page = usePage<SharedData>();
const whatsapp = computed(() => whatsappHelpLink(page.props.links?.whatsapp_chat ?? null));

const cheapest = computed<(LandingPlan & { qbank?: string | null }) | null>(() => {
    const all = props.plans.flatMap((group) => group.plans.map((plan) => ({ ...plan, qbank: group.qbank ?? plan.name })));
    if (!all.length) return null;
    return [...all].sort((a, b) => Number(a.amount.replace(/,/g, '')) - Number(b.amount.replace(/,/g, '')))[0];
});
const planLine = computed(() => (cheapest.value ? `${cheapest.value.qbank} · ${cheapest.value.duration}` : 'Your Qbank and plan'));
const price = computed(() => cheapest.value?.price ?? '£');

const badges = [
    { icon: Lock, text: 'Card details go to Stripe only' },
    { icon: ShieldCheck, text: 'Bank check (3D Secure)' },
    { icon: BadgeCheck, text: 'One payment, nothing renews' },
];

const flow = [
    { icon: Smartphone, title: 'You', body: 'Enter your card, or tap Apple Pay / Google Pay, on the Stripe page.' },
    { icon: Lock, title: 'Stripe', body: 'Receives the card details, encrypted, and sends the payment to your bank.' },
    { icon: Landmark, title: 'Your bank', body: 'May ask for a code or a tap in its app, then approves the payment.' },
    { icon: CircleCheck, title: 'MRCP World', body: 'Hears only “paid”, and your Qbank opens. No card number reaches us.' },
];
const arrows = ['card details (encrypted)', 'payment request', '“paid” message only'];

const marks = [
    { title: 'The address', body: 'starts with https://checkout.stripe.com and shows a padlock.' },
    { title: 'Our name', body: 'MRCP World is shown at the top of the page.' },
    { title: 'Your plan and price', body: 'the Qbank and plan you chose, in pounds (GBP), the same as on our plans.' },
    { title: 'Ways to pay', body: 'card, Apple Pay or Google Pay, with “Powered by Stripe” at the bottom.' },
];

const fixes = [
    { title: 'Payment declined?', body: 'Nothing is charged when a payment fails.' },
    {
        title: 'Turn on online and international payments',
        body: 'In your bank app, open the card settings and switch both on. Some banks call them e-commerce or overseas payments.',
    },
    { title: 'Try again', body: 'Go back to Subscription and press Continue to secure payment once more.' },
    { title: 'Still not working?', body: 'Use another card, Apple Pay or Google Pay, or message us on WhatsApp and we will help.' },
];

const faq = [
    {
        q: 'Is it safe to pay by card here?',
        a: 'Yes. The payment happens on Stripe, a global payment company certified to the highest card security level (PCI DSS Level 1). Your card number goes to Stripe only; MRCP World never sees or stores it.',
    },
    {
        q: 'Will I pay more than the price shown?',
        a: 'We charge the price shown, in pounds (GBP), once. Nothing renews on its own. If your card is in another currency, your bank converts it and may add its own fee.',
    },
    {
        q: 'When does my Qbank open?',
        a: 'As soon as Stripe confirms the payment, usually within seconds. We also send a welcome email and a link to confirm your email address.',
    },
    {
        q: 'Can I get a refund?',
        a: 'Yes, under our refund policy. Read it before you pay.',
        link: { label: 'Refund policy', href: '/refund-policy' },
    },
];
</script>

<template>
    <SeoHead fallback="Paying safely with Stripe" />
    <PublicLayout :app-name="appName">
        <!-- 1. The promise -->
        <section class="bg-gradient-to-b from-light-teal via-surface to-surface">
            <div class="mx-auto w-full max-w-[1280px] px-5 pb-12 pt-14 md:px-8 md:pt-20">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-xs font-semibold uppercase tracking-widest text-dark-teal">Paying safely</p>
                    <h1 class="mt-4 text-4xl font-bold leading-tight tracking-tight text-ink sm:text-5xl">Your payment is safe with Stripe</h1>
                    <p class="mt-5 text-base leading-relaxed text-muted-strong sm:text-lg">
                        Card payments are handled by Stripe, a global payment company. Your card details go to Stripe only: we never see or store
                        them.
                    </p>
                </div>
                <p
                    v-if="!card"
                    class="border-amber/60 mx-auto mt-8 max-w-2xl rounded-xl border bg-white px-4 py-3 text-center text-sm text-muted-strong"
                >
                    Card payment is not available at the moment: when you sign up, you send your payment reference and the team opens your Qbank once
                    the payment is confirmed.
                </p>
                <ul class="mx-auto mt-8 flex max-w-3xl flex-wrap justify-center gap-3">
                    <li
                        v-for="badge in badges"
                        :key="badge.text"
                        class="flex items-center gap-2 rounded-full border bg-white px-4 py-2 text-sm font-medium text-ink shadow-sm"
                    >
                        <component :is="badge.icon" class="size-4 text-green-700" aria-hidden="true" />{{ badge.text }}
                    </li>
                </ul>
                <div v-if="card" class="mt-6 flex justify-center"><PaymentLogos /></div>
            </div>
        </section>

        <!-- 2. Where the card details go -->
        <section class="bg-white py-12 md:py-16">
            <div class="mx-auto w-full max-w-[1280px] px-5 md:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <h2 class="text-3xl font-bold tracking-tight text-ink">Where your card details go</h2>
                    <p class="mt-3 text-muted-strong">Four steps, a few seconds. Only Stripe and your bank see the card.</p>
                </div>
                <ol class="mx-auto mt-10 flex max-w-md flex-col items-stretch gap-2 lg:max-w-none lg:flex-row lg:items-center">
                    <template v-for="(node, index) in flow" :key="node.title">
                        <li
                            class="min-w-0 flex-1 rounded-card border p-5 text-center shadow-sm"
                            :class="index === 3 ? 'border-green-300 bg-green-50' : index === 1 ? 'border-indigo-200 bg-indigo-50' : 'bg-white'"
                        >
                            <span
                                class="mx-auto flex size-12 items-center justify-center rounded-2xl"
                                :class="
                                    index === 3 ? 'bg-green-600 text-white' : index === 1 ? 'bg-indigo-600 text-white' : 'bg-light-teal text-teal'
                                "
                            >
                                <component :is="node.icon" class="size-6" aria-hidden="true" />
                            </span>
                            <p class="mt-3 font-heading text-lg font-semibold text-ink">{{ node.title }}</p>
                            <p class="mt-1 text-sm leading-relaxed text-muted-strong">{{ node.body }}</p>
                        </li>
                        <li
                            v-if="index < arrows.length"
                            class="flex shrink-0 flex-col items-center justify-center gap-1 px-1 py-1 lg:w-24"
                            aria-hidden="true"
                        >
                            <ArrowRight class="hidden size-6 text-teal lg:block" />
                            <ArrowDown class="size-6 text-teal lg:hidden" />
                            <span class="text-center text-[11px] font-medium leading-tight text-muted-strong">{{ arrows[index] }}</span>
                        </li>
                    </template>
                </ol>
                <p
                    class="mx-auto mt-8 flex max-w-2xl items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-900"
                >
                    <ShieldCheck class="mt-0.5 size-5 shrink-0 text-green-700" aria-hidden="true" />
                    <span
                        >Stripe is certified to the highest card security level (<strong>PCI DSS Level 1</strong>). MRCP World only learns that you
                        paid, never your card number.</span
                    >
                </p>
            </div>
        </section>

        <!-- 3. How to recognise the real Stripe page -->
        <section class="bg-surface py-12 md:py-16">
            <div class="mx-auto grid w-full max-w-[1180px] items-center gap-10 px-5 md:px-8 lg:grid-cols-[1.15fr_1fr]">
                <figure>
                    <div class="mw-keep-white overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-lg">
                        <svg
                            viewBox="0 0 520 340"
                            class="block h-auto w-full"
                            font-family="Inter, system-ui, sans-serif"
                            role="img"
                            aria-label="A drawing of the Stripe payment page with four numbered marks"
                        >
                            <!-- Browser bar -->
                            <rect x="0" y="0" width="520" height="40" fill="#eef2f8" />
                            <circle cx="18" cy="20" r="5" fill="#f87171" />
                            <circle cx="34" cy="20" r="5" fill="#fbbf24" />
                            <circle cx="50" cy="20" r="5" fill="#34d399" />
                            <rect x="72" y="9" width="300" height="22" rx="11" fill="#ffffff" stroke="#dbe3ee" />
                            <rect x="84" y="15" width="8" height="7" rx="1.5" fill="#15803d" />
                            <path d="M85.5 15v-2.5a2.5 2.5 0 0 1 5 0V15" stroke="#15803d" stroke-width="1.5" fill="none" />
                            <text x="100" y="24.5" font-size="11" fill="#0f172a">
                                <tspan fill="#64748b">https://</tspan>
                                <tspan font-weight="600">checkout.stripe.com</tspan>
                                <tspan fill="#64748b">/c/pay/…</tspan>
                            </text>

                            <!-- Left: what you buy -->
                            <rect x="0" y="40" width="250" height="300" fill="#f8fafc" />
                            <rect x="28" y="64" width="24" height="24" rx="6" fill="#1e6fd9" />
                            <text x="40" y="81" font-size="12" font-weight="700" fill="#ffffff" text-anchor="middle">M</text>
                            <text x="60" y="81" font-size="13" font-weight="700" fill="#0b2e70">MRCP World</text>
                            <text x="28" y="122" font-size="11" fill="#64748b">{{ planLine }}</text>
                            <text x="28" y="152" font-size="28" font-weight="700" fill="#0f172a">{{ price }}</text>
                            <line x1="28" y1="176" x2="222" y2="176" stroke="#e2e8f0" />
                            <text x="28" y="196" font-size="10.5" fill="#64748b">Total due</text>
                            <text x="222" y="196" font-size="10.5" font-weight="600" fill="#0f172a" text-anchor="end">{{ price }}</text>

                            <!-- Right: how you pay -->
                            <rect x="274" y="62" width="218" height="28" rx="6" fill="#0f172a" />
                            <text x="383" y="80" font-size="11" font-weight="600" fill="#ffffff" text-anchor="middle">Apple Pay / Google Pay</text>
                            <text x="383" y="108" font-size="9.5" fill="#94a3b8" text-anchor="middle">or pay with card</text>
                            <text x="274" y="128" font-size="9.5" fill="#475569">Email</text>
                            <rect x="274" y="133" width="218" height="22" rx="5" fill="#ffffff" stroke="#cbd5e1" />
                            <text x="274" y="172" font-size="9.5" fill="#475569">Card information</text>
                            <rect x="274" y="177" width="218" height="22" rx="5" fill="#ffffff" stroke="#cbd5e1" />
                            <text x="282" y="192" font-size="10" fill="#94a3b8">1234 1234 1234 1234</text>
                            <rect x="274" y="199" width="109" height="22" fill="#ffffff" stroke="#cbd5e1" />
                            <text x="282" y="214" font-size="10" fill="#94a3b8">MM / YY</text>
                            <rect x="383" y="199" width="109" height="22" fill="#ffffff" stroke="#cbd5e1" />
                            <text x="391" y="214" font-size="10" fill="#94a3b8">CVC</text>
                            <rect x="274" y="238" width="218" height="30" rx="6" fill="#1e6fd9" />
                            <text x="383" y="257" font-size="12" font-weight="600" fill="#ffffff" text-anchor="middle">Pay</text>
                            <text x="383" y="296" font-size="9.5" fill="#94a3b8" text-anchor="middle">Powered by Stripe · Terms · Privacy</text>

                            <!-- Numbered marks -->
                            <g font-size="12" font-weight="700" text-anchor="middle">
                                <circle cx="388" cy="20" r="11" fill="#d9620b" />
                                <text x="388" y="24.5" fill="#fff">1</text>
                                <circle cx="166" cy="76" r="11" fill="#d9620b" />
                                <text x="166" y="80.5" fill="#fff">2</text>
                                <circle cx="166" cy="142" r="11" fill="#d9620b" />
                                <text x="166" y="146.5" fill="#fff">3</text>
                                <circle cx="502" cy="76" r="11" fill="#d9620b" />
                                <text x="502" y="80.5" fill="#fff">4</text>
                            </g>
                        </svg>
                    </div>
                    <figcaption class="mt-3 text-center text-xs text-muted-strong">
                        A drawing of Stripe's payment page. The real page may look a little different.
                    </figcaption>
                </figure>
                <div>
                    <h2 class="text-3xl font-bold tracking-tight text-ink">How to recognise the real Stripe page</h2>
                    <p class="mt-3 text-muted-strong">After <strong>Continue to secure payment</strong>, check these four things:</p>
                    <ol class="mt-6 space-y-4">
                        <li v-for="(mark, index) in marks" :key="mark.title" class="flex gap-3">
                            <span
                                class="flex size-7 shrink-0 items-center justify-center rounded-full bg-[#d9620b] text-sm font-bold text-white"
                                aria-hidden="true"
                                >{{ index + 1 }}</span
                            >
                            <p class="text-[0.95rem] leading-relaxed text-muted-strong">
                                <strong class="text-ink">{{ mark.title }}:</strong> {{ mark.body }}
                            </p>
                        </li>
                    </ol>
                    <p class="border-amber-200 bg-amber-50 text-amber-900 mt-6 flex items-start gap-3 rounded-xl border px-4 py-3 text-sm">
                        <ShieldAlert class="text-amber-700 mt-0.5 size-5 shrink-0" aria-hidden="true" />
                        <span>We never ask for your card number, PIN or one-time code by WhatsApp, email or phone. Pay only on the Stripe page.</span>
                    </p>
                </div>
            </div>
        </section>

        <!-- 4. When a card does not work -->
        <section class="bg-white py-12 md:py-16">
            <div class="mx-auto w-full max-w-[1180px] px-5 md:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <h2 class="text-3xl font-bold tracking-tight text-ink">Card not working?</h2>
                    <p class="mt-3 text-muted-strong">
                        Many banks, for example in Pakistan, keep online and international payments off until you turn them on. It takes a minute.
                    </p>
                </div>
                <div class="mt-10 grid items-center gap-10 lg:grid-cols-[1fr_auto]">
                    <!-- Flowchart -->
                    <ol class="mx-auto w-full max-w-xl">
                        <li v-for="(fix, index) in fixes" :key="fix.title" class="relative flex gap-4 pb-6 last:pb-0">
                            <span
                                v-if="index < fixes.length - 1"
                                class="from-teal/60 to-teal/10 absolute left-5 top-11 h-[calc(100%-2.75rem)] w-0.5 bg-gradient-to-b"
                                aria-hidden="true"
                            />
                            <span
                                class="relative flex size-10 shrink-0 items-center justify-center rounded-full text-sm font-bold"
                                :class="index === 0 ? 'bg-red-100 text-red-700' : index === 3 ? 'bg-green-600 text-white' : 'bg-teal text-white'"
                                aria-hidden="true"
                            >
                                <RefreshCw v-if="index === 2" class="size-4" />
                                <template v-else>{{ index + 1 }}</template>
                            </span>
                            <div class="flex-1 rounded-card border bg-white p-4 shadow-sm">
                                <p class="font-semibold text-ink">{{ fix.title }}</p>
                                <p class="mt-1 text-sm leading-relaxed text-muted-strong">{{ fix.body }}</p>
                            </div>
                        </li>
                    </ol>

                    <!-- A drawn bank app: the two switches to turn on -->
                    <figure class="mx-auto">
                        <div class="mw-keep-white w-[240px] rounded-[2.2rem] border-[10px] border-slate-800 bg-white shadow-xl">
                            <svg
                                viewBox="0 0 220 400"
                                class="block h-auto w-full"
                                font-family="Inter, system-ui, sans-serif"
                                role="img"
                                aria-label="A drawing of a bank app with online and international payments switched on"
                            >
                                <rect x="80" y="10" width="60" height="8" rx="4" fill="#1e293b" />
                                <text x="20" y="52" font-size="9" fill="#64748b">Your bank app</text>
                                <text x="20" y="72" font-size="15" font-weight="700" fill="#0f172a">Card settings</text>
                                <rect x="20" y="88" width="180" height="96" rx="12" fill="#1e6fd9" />
                                <rect x="34" y="104" width="26" height="18" rx="3" fill="#fbbf24" />
                                <text x="34" y="160" font-size="11" fill="#ffffff" letter-spacing="1.5">•••• •••• •••• 4821</text>
                                <text x="34" y="174" font-size="8" fill="#dbeafe">DEBIT CARD</text>
                                <g font-size="11" fill="#0f172a">
                                    <rect x="20" y="202" width="180" height="44" rx="10" fill="#f0fdf4" stroke="#86efac" />
                                    <text x="32" y="228" font-weight="600">Online payments</text>
                                    <rect x="158" y="214" width="32" height="18" rx="9" fill="#16a34a" />
                                    <circle cx="181" cy="223" r="7" fill="#ffffff" />
                                    <rect x="20" y="254" width="180" height="44" rx="10" fill="#f0fdf4" stroke="#86efac" />
                                    <text x="32" y="280" font-weight="600">International payments</text>
                                    <rect x="158" y="266" width="32" height="18" rx="9" fill="#16a34a" />
                                    <circle cx="181" cy="275" r="7" fill="#ffffff" />
                                    <rect x="20" y="306" width="180" height="44" rx="10" fill="#ffffff" stroke="#e2e8f0" />
                                    <text x="32" y="332" fill="#64748b">Contactless</text>
                                    <rect x="158" y="318" width="32" height="18" rx="9" fill="#cbd5e1" />
                                    <circle cx="167" cy="327" r="7" fill="#ffffff" />
                                </g>
                                <text x="110" y="378" font-size="8.5" fill="#64748b" text-anchor="middle">Names differ from bank to bank</text>
                            </svg>
                        </div>
                        <figcaption class="mt-3 text-center text-xs text-muted-strong">Switch both on, then pay again.</figcaption>
                    </figure>
                </div>

                <div class="mx-auto mt-10 flex max-w-xl flex-col items-center gap-3 text-center">
                    <a
                        v-if="whatsapp"
                        :href="whatsapp"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex min-h-[48px] items-center gap-2 rounded-control bg-[#25d366] px-6 text-base font-semibold text-white shadow-sm transition hover:bg-[#1ebe5a]"
                        ><MessageCircle class="size-5" aria-hidden="true" />Payment help on WhatsApp</a
                    >
                    <a v-else href="/contact" class="font-semibold text-teal hover:underline">Contact us for payment help →</a>
                </div>
            </div>
        </section>

        <!-- 5. Short FAQ and the way on -->
        <section class="bg-surface py-12 md:py-16">
            <div class="mx-auto w-full max-w-3xl px-5 md:px-8">
                <h2 class="text-center text-3xl font-bold tracking-tight text-ink">Questions about paying</h2>
                <div class="mt-8 divide-y rounded-card border bg-white shadow-sm">
                    <details v-for="item in faq" :key="item.q" class="group px-5 py-1 [&_summary::-webkit-details-marker]:hidden">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 py-4 text-left font-semibold text-ink">
                            {{ item.q }}
                            <ChevronDown class="size-5 shrink-0 text-muted-strong transition group-open:rotate-180" aria-hidden="true" />
                        </summary>
                        <p class="pb-5 text-[0.95rem] leading-relaxed text-muted-strong">
                            {{ item.a }}
                            <a v-if="item.link" :href="item.link.href" class="ml-1 font-semibold text-dark-teal hover:underline"
                                >{{ item.link.label }} →</a
                            >
                        </p>
                    </details>
                </div>
                <div class="mt-10 flex flex-wrap items-center justify-center gap-3">
                    <a href="/#pricing" class="mw-btn mw-btn-primary mw-btn-lg gap-2"
                        >See the plans<ArrowRight class="size-4" aria-hidden="true"
                    /></a>
                    <a
                        href="/how-to-subscribe"
                        class="inline-flex min-h-[48px] items-center gap-2 rounded-control border border-border bg-white px-6 text-base font-semibold text-ink shadow-sm transition hover:border-amber"
                        >How to subscribe in 4 steps</a
                    >
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
