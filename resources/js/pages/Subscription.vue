<script setup lang="ts">
import ImmediateAccessConsent from '@/components/ImmediateAccessConsent.vue';
import InputError from '@/components/InputError.vue';
import AcceptedCards from '@/components/payment/AcceptedCards.vue';
import PaymentTrust from '@/components/payment/PaymentTrust.vue';
import ReferFriend from '@/components/payment/ReferFriend.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import CheckoutLayout from '@/layouts/CheckoutLayout.vue';
import { whatsappHelpLink } from '@/lib/whatsapp';
import type { SharedData } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Check, CheckCircle2, Clock, CreditCard, Info, LoaderCircle, Lock, RotateCcw, ShieldCheck } from 'lucide-vue-next';
import { computed, nextTick, onMounted, ref, watch } from 'vue';

interface QbankPlan {
    id: number;
    name: string;
    price: string;
    duration_days: number;
    duration: string;
    per_month: string | null;
    best_value: boolean;
}
interface QbankCard {
    id: number;
    name: string;
    description: string | null;
    exams: string[];
    is_selected: boolean;
    has_access: boolean;
    ends_at: string | null;
    pending: boolean;
    questions: number;
    plans: QbankPlan[];
}
interface HistoryRow {
    id: number;
    qbank: string | null;
    state: string;
    status: string;
    starts_at: string | null;
    ends_at: string | null;
    created_at: string | null;
}

const props = defineProps<{
    qbanks: QbankCard[];
    history: HistoryRow[];
    paymentInstructions: string;
    selectedPlan?: number | null;
    checkoutCancelled?: boolean;
    /** No running package yet: the focused checkout page, without the app's menu. */
    onboarding?: boolean;
    /** Refer a friend (App\Services\Referrals); null while onboarding or when switched off. */
    referral?: { link: string; days: number; joined: number; rewarded: number } | null;
}>();
const page = usePage<SharedData>();
/** Card payments on Stripe Checkout; the manual request stays for other ways of paying. */
const card = computed(() => !!page.props.payments?.card);
const aiTutor = computed(() => !!page.props.ai?.enabled);
const layout = computed(() => (props.onboarding ? CheckoutLayout : AppLayout));

/** The plan chosen on each Qbank card: the one from the landing page, else the best value, else the first. */
const chosen = ref<Record<number, number>>(
    Object.fromEntries(
        props.qbanks.map((qbank) => {
            const fromLanding = qbank.plans.find((plan) => plan.id === props.selectedPlan);
            const plan = fromLanding ?? qbank.plans.find((item) => item.best_value) ?? qbank.plans[0];
            return [qbank.id, plan?.id ?? 0];
        }),
    ),
);
function chosenPlan(qbank: QbankCard): QbankPlan | undefined {
    return qbank.plans.find((plan) => plan.id === chosen.value[qbank.id]);
}

/** WhatsApp chat with a ready "I need help with my payment" message (hidden when no number is set). */
const paymentHelp = computed(() => whatsappHelpLink(page.props.links?.whatsapp_chat ?? null));
/** A card payment started and left unfinished: the student was not charged. */
const unfinished = computed(() => props.history.filter((row) => row.status === 'checkout'));

/** What every Qbank holds; the MCQ total is the real count. */
function features(qbank: QbankCard): string[] {
    return [
        qbank.questions >= 100 ? `${Math.floor(qbank.questions / 50) * 50}+ MCQs with detailed explanations` : 'MCQs with detailed explanations',
        'Past paper MCQs',
        'Extended textbook and Image Atlas',
        'Timed mock exams and performance tracking',
        ...(aiTutor.value ? ['AI tutor on every MCQ'] : []),
    ];
}

const paying = ref<number | null>(null);
const cardErrors = ref<Record<number, string>>({});
/** One consent box for the page; card payments and manual requests both send it. */
const consent = ref(false);
const consentError = ref('');
/** The card whose consent box shows the error (the one whose button was pressed). */
const consentFor = ref<number | null>(null);
watch(consent, (value) => {
    if (value) consentError.value = '';
});
function payByCard(qbank: QbankCard) {
    const plan = chosenPlan(qbank);
    if (!plan) return;
    consentFor.value = qbank.id;
    if (!consent.value) {
        consentError.value = 'Tick this box to continue.';
        document.getElementById('consent-' + qbank.id)?.scrollIntoView({ block: 'center', behavior: 'smooth' });
        return;
    }
    paying.value = plan.id;
    cardErrors.value = {};
    consentError.value = '';
    // The server answers with a redirect to Stripe Checkout.
    router.post(
        '/subscription/checkout',
        { plan_id: plan.id, immediate_access: consent.value },
        {
            onError: (errors) => {
                consentError.value = errors.immediate_access ?? '';
                if (errors.plan_id || !errors.immediate_access)
                    cardErrors.value = { [qbank.id]: errors.plan_id ?? 'The card payment could not be started.' };
            },
            onFinish: () => (paying.value = null),
        },
    );
}

const requesting = ref<number | null>(null);
const form = useForm({ plan_id: 0, payment_reference: '', note: '', immediate_access: false });
function open(qbank: QbankCard) {
    const plan = chosenPlan(qbank);
    if (!plan) return;
    requesting.value = qbank.id;
    consentFor.value = qbank.id;
    form.plan_id = plan.id;
    form.clearErrors();
}
function submit() {
    consentError.value = '';
    form.transform((data) => ({ ...data, immediate_access: consent.value })).post('/subscription', {
        preserveScroll: true,
        onError: (errors) => (consentError.value = errors.immediate_access ?? ''),
        onSuccess: () => {
            requesting.value = null;
            form.reset();
        },
    });
}
// A plan chosen on the landing page is selected on its card (and opens the request form when payment is manual).
onMounted(() => {
    const qbank = props.qbanks.find((item) => !item.pending && item.plans.some((plan) => plan.id === props.selectedPlan));
    if (qbank) {
        if (!card.value) open(qbank);
        nextTick(() => document.getElementById('qbank-' + qbank.id)?.scrollIntoView({ block: 'center' }));
    }
});
function date(value: string | null): string {
    return value ? new Date(value).toLocaleDateString(undefined, { day: 'numeric', month: 'long', year: 'numeric' }) : '—';
}
const steps = ['Account created', 'Choose your Qbank', 'Start revising'];
</script>
<template>
    <Head title="Subscription" />
    <component :is="layout" :breadcrumbs="[{ title: 'Subscription', href: '/subscription' }]">
        <div class="mx-auto w-full space-y-8" :class="onboarding ? 'max-w-5xl px-4 py-8 md:px-6 md:py-12' : 'max-w-7xl p-5 md:p-8 lg:p-10'">
            <!-- Steps: only while the student has no package yet. -->
            <ol v-if="onboarding" class="flex flex-wrap items-center justify-center gap-x-3 gap-y-2 text-sm" aria-label="Sign-up steps">
                <li v-for="(step, index) in steps" :key="step" class="flex items-center gap-2" :aria-current="index === 1 ? 'step' : undefined">
                    <span
                        class="inline-flex size-6 items-center justify-center rounded-full text-xs font-semibold"
                        :class="
                            index === 0
                                ? 'bg-primary text-primary-foreground'
                                : index === 1
                                  ? 'mw-btn-primary text-white'
                                  : 'border text-muted-foreground'
                        "
                        ><Check v-if="index === 0" class="size-3.5" aria-hidden="true" /><template v-else>{{ index + 1 }}</template></span
                    >
                    <span :class="index === 1 ? 'font-semibold text-foreground' : 'text-muted-foreground'">{{ step }}</span>
                    <span v-if="index < steps.length - 1" class="mx-1 hidden h-px w-10 bg-border sm:block" aria-hidden="true" />
                </li>
            </ol>

            <div :class="onboarding ? 'text-center' : 'mw-page-hero'">
                <p v-if="!onboarding" class="text-xs font-semibold uppercase tracking-widest text-primary">Subscription</p>
                <h1 class="mw-page-title mt-2">Choose your Qbank</h1>
                <p class="mt-3 text-muted-foreground" :class="onboarding ? 'mx-auto max-w-2xl' : 'max-w-2xl text-sm'">
                    Each Qbank includes its main MCQ bank and every past paper MCQ, the extended textbook and the Image Atlas. Pay once, no automatic
                    renewal.
                </p>
            </div>

            <div
                v-if="unfinished.length && onboarding"
                role="status"
                class="mx-auto flex max-w-3xl items-start gap-3 rounded-xl border px-4 py-3 text-sm"
                style="background: var(--tint-amber-bg); color: var(--tint-amber-fg)"
            >
                <RotateCcw class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                <span
                    >Your card payment for <strong>{{ unfinished[0].qbank }}</strong> was not finished, so you have not been charged. Choose a plan
                    below to try again.
                    <a v-if="paymentHelp" :href="paymentHelp" target="_blank" rel="noopener" class="font-semibold underline underline-offset-2"
                        >Need help? WhatsApp us</a
                    ></span
                >
            </div>
            <p
                v-if="checkoutCancelled"
                role="status"
                class="mx-auto flex max-w-3xl items-start gap-3 rounded-xl border px-4 py-3 text-sm"
                style="background: var(--tint-amber-bg); color: var(--tint-amber-fg)"
            >
                <Info class="mt-0.5 size-4 shrink-0" aria-hidden="true" /><span
                    >The card payment was cancelled. You have not been charged; you can try again below.
                    <a v-if="paymentHelp" :href="paymentHelp" target="_blank" rel="noopener" class="font-semibold underline underline-offset-2"
                        >Need help? WhatsApp us</a
                    ></span
                >
            </p>

            <div v-if="!qbanks.length" class="rounded-xl border border-dashed p-10 text-center text-muted-foreground">
                No Qbanks are available at the moment. Please check back later.
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <section
                    v-for="qbank in qbanks"
                    :id="'qbank-' + qbank.id"
                    :key="qbank.id"
                    class="flex min-w-0 flex-col rounded-2xl border bg-card p-5 shadow-sm sm:p-6"
                    :class="qbank.is_selected ? 'mw-gradient-border' : ''"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="mw-card-title">{{ qbank.name }}</h2>
                            <p class="mt-1 text-sm text-muted-foreground">For {{ qbank.exams.join(', ') }}</p>
                        </div>
                        <span
                            v-if="qbank.has_access"
                            class="inline-flex items-center gap-1 rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-800 dark:bg-green-950 dark:text-green-300"
                            ><CheckCircle2 class="size-3.5" aria-hidden="true" />Active</span
                        >
                        <span
                            v-else-if="qbank.pending"
                            class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold"
                            style="background: var(--tint-amber-bg); color: var(--tint-amber-fg)"
                            ><Clock class="size-3.5" aria-hidden="true" />Waiting for activation</span
                        >
                    </div>
                    <p v-if="qbank.has_access && qbank.ends_at" class="mt-3 text-sm">Access until {{ date(qbank.ends_at) }}.</p>

                    <ul class="mt-5 space-y-2 text-sm">
                        <li v-for="feature in features(qbank)" :key="feature" class="flex items-start gap-2">
                            <Check class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />{{ feature }}
                        </li>
                    </ul>

                    <fieldset v-if="qbank.plans.length" class="mt-6 space-y-2.5">
                        <legend class="mb-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Choose your access</legend>
                        <label
                            v-for="plan in qbank.plans"
                            :key="plan.id"
                            class="relative flex cursor-pointer items-center justify-between gap-3 rounded-xl border p-4 transition-colors"
                            :class="chosen[qbank.id] === plan.id ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'hover:bg-muted/40'"
                        >
                            <span class="flex items-center gap-3">
                                <input
                                    v-model="chosen[qbank.id]"
                                    type="radio"
                                    :name="'plan-' + qbank.id"
                                    :value="plan.id"
                                    class="size-4 accent-[hsl(var(--primary))]"
                                />
                                <span>
                                    <span class="block font-semibold">{{ plan.duration }}</span>
                                    <span v-if="plan.per_month" class="block text-xs text-muted-foreground">{{ plan.per_month }}</span>
                                </span>
                            </span>
                            <span class="text-right">
                                <span
                                    v-if="plan.best_value"
                                    class="mb-1 block rounded-full bg-primary px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-primary-foreground"
                                    >Best value</span
                                >
                                <span class="text-2xl font-bold tabular-nums">{{ plan.price }}</span>
                            </span>
                        </label>
                    </fieldset>
                    <p v-else class="mt-6 text-sm text-muted-foreground">No plan is on sale for this Qbank yet.</p>

                    <div v-if="qbank.plans.length" class="mt-auto space-y-3 pt-6">
                        <!-- The consent sits right above the payment button; one tick counts for every card. -->
                        <div v-if="!qbank.pending" :id="'consent-' + qbank.id" class="rounded-xl border bg-muted/30 p-3">
                            <ImmediateAccessConsent v-model="consent" :error="consentFor === qbank.id ? consentError : ''" />
                        </div>
                        <Button v-if="card" class="w-full" size="lg" :disabled="qbank.pending || paying !== null" @click="payByCard(qbank)"
                            ><LoaderCircle v-if="paying === chosen[qbank.id]" class="size-4 animate-spin" aria-hidden="true" /><Lock
                                v-else
                                class="size-4"
                                aria-hidden="true"
                            />{{ qbank.has_access ? 'Renew' : 'Continue to secure payment' }} · {{ chosenPlan(qbank)?.price }}</Button
                        >
                        <Button v-else-if="requesting !== qbank.id" class="w-full" size="lg" :disabled="qbank.pending" @click="open(qbank)"
                            ><CreditCard class="size-4" aria-hidden="true" />{{ qbank.has_access ? 'Renew' : 'Request access' }}</Button
                        >
                        <p v-if="card" class="flex flex-wrap items-center justify-center gap-x-2 gap-y-1 text-xs text-muted-foreground">
                            <span class="inline-flex items-center gap-1"><Lock class="size-3" aria-hidden="true" />Secure checkout by Stripe</span>
                            <template v-if="paymentHelp">
                                <span aria-hidden="true">·</span>
                                <a
                                    :href="paymentHelp"
                                    target="_blank"
                                    rel="noopener"
                                    class="font-medium text-primary underline-offset-2 hover:underline"
                                    >Payment help on WhatsApp</a
                                >
                            </template>
                        </p>
                        <InputError v-if="cardErrors[qbank.id]" :message="cardErrors[qbank.id]" />
                        <button
                            v-if="card && requesting !== qbank.id"
                            type="button"
                            class="block w-full text-center text-xs font-medium text-muted-foreground underline-offset-2 hover:underline disabled:opacity-50"
                            :disabled="qbank.pending"
                            @click="open(qbank)"
                        >
                            Paid another way? Send us the reference
                        </button>
                        <form v-if="requesting === qbank.id" class="space-y-3 rounded-xl border p-4" @submit.prevent="submit">
                            <p class="rounded-md bg-muted/60 p-3 text-xs leading-relaxed">{{ paymentInstructions }}</p>
                            <label class="grid gap-1.5 text-sm font-medium"
                                >Payment reference
                                <input
                                    v-model="form.payment_reference"
                                    required
                                    minlength="3"
                                    maxlength="255"
                                    placeholder="Transaction ID or receipt number"
                                    class="rounded-md border bg-background px-3 py-2 text-sm"
                                />
                            </label>
                            <InputError :message="form.errors.payment_reference || form.errors.plan_id" />
                            <label class="grid gap-1.5 text-sm font-medium"
                                >Note for the team (optional)
                                <textarea
                                    v-model="form.note"
                                    placeholder="Anything the team should know (optional)"
                                    rows="2"
                                    maxlength="1000"
                                    class="rounded-md border bg-background px-3 py-2 text-sm"
                                />
                            </label>
                            <div class="flex flex-wrap items-center gap-2">
                                <Button type="submit" size="sm" :disabled="form.processing || !consent">{{
                                    form.processing ? 'Sending…' : 'Send request'
                                }}</Button>
                                <Button type="button" size="sm" variant="ghost" @click="requesting = null">Cancel</Button>
                                <p v-if="!consent" class="text-xs text-muted-foreground">Tick the box above first.</p>
                            </div>
                        </form>
                    </div>
                </section>
            </div>

            <!-- The ways to pay, under the plans. -->
            <div v-if="card && qbanks.length" class="space-y-2 text-center">
                <AcceptedCards />
                <p class="mx-auto max-w-2xl text-xs leading-relaxed text-muted-foreground">
                    We never see your card details. A card from Pakistan or another country works when your bank allows online international payments.
                </p>
            </div>

            <ul v-if="qbanks.length" class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-xs text-muted-foreground">
                <li class="flex items-center gap-1.5"><ShieldCheck class="size-4 text-primary" aria-hidden="true" />Secure payment by Stripe</li>
                <li class="flex items-center gap-1.5">
                    <Check class="size-4 text-primary" aria-hidden="true" />One-off payment, no automatic renewal
                </li>
                <li><a href="/refund-policy" class="underline underline-offset-2 hover:text-foreground">Refund policy</a></li>
            </ul>

            <!-- Why the card payment is safe, what happens next, and WhatsApp help when a card does not work. -->
            <PaymentTrust v-if="card && qbanks.length" />

            <ReferFriend v-if="referral && !onboarding" :referral="referral" />

            <section v-if="history.length && !onboarding" class="space-y-3">
                <h2 class="mw-card-title">Your requests and subscriptions</h2>
                <div class="overflow-x-auto rounded-xl border bg-card">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left text-xs uppercase tracking-wide text-muted-foreground">
                            <tr>
                                <th class="px-4 py-2">Qbank</th>
                                <th class="px-4 py-2">State</th>
                                <th class="px-4 py-2">From</th>
                                <th class="px-4 py-2">Until</th>
                                <th class="px-4 py-2">Requested</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in history" :key="row.id" class="border-t">
                                <td class="px-4 py-2 font-medium">{{ row.qbank }}</td>
                                <td class="px-4 py-2">{{ row.state }}</td>
                                <td class="px-4 py-2">{{ date(row.starts_at) }}</td>
                                <td class="px-4 py-2">{{ date(row.ends_at) }}</td>
                                <td class="px-4 py-2">{{ date(row.created_at) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </component>
</template>
