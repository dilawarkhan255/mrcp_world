<script setup lang="ts">
import ImmediateAccessConsent from '@/components/ImmediateAccessConsent.vue';
import InputError from '@/components/InputError.vue';
import PaymentLogos from '@/components/payment/PaymentLogos.vue';
import ReferFriend from '@/components/payment/ReferFriend.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import CheckoutLayout from '@/layouts/CheckoutLayout.vue';
import { whatsappHelpLink } from '@/lib/whatsapp';
import type { SharedData } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Check, CheckCircle2, Clock, CreditCard, Info, LoaderCircle, Lock, MessageCircle, ShieldCheck } from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';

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
    /** Optional parts with published content (App\\Support\\QbankContent); a missing one is not listed as included. */
    content?: { papers: boolean; textbook: boolean; atlas: boolean };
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

/**
 * The checkout in the usual shop layout: choose the Qbank and the plan on the left, the order
 * summary with the one payment button on the right. The plan chosen on the landing page starts
 * selected; else the best value of the Qbank the student is on.
 */
const selectedId = ref<number>(
    props.qbanks.find((qbank) => qbank.plans.some((plan) => plan.id === props.selectedPlan))?.id ??
        props.qbanks.find((qbank) => qbank.is_selected && !qbank.pending)?.id ??
        props.qbanks.find((qbank) => !qbank.pending)?.id ??
        props.qbanks[0]?.id ??
        0,
);
const chosen = ref<Record<number, number>>(
    Object.fromEntries(
        props.qbanks.map((qbank) => {
            const fromLanding = qbank.plans.find((plan) => plan.id === props.selectedPlan);
            const plan = fromLanding ?? qbank.plans.find((item) => item.best_value) ?? qbank.plans[0];
            return [qbank.id, plan?.id ?? 0];
        }),
    ),
);
const selected = computed(() => props.qbanks.find((qbank) => qbank.id === selectedId.value) ?? null);
const plan = computed(() => {
    const qbank = selected.value;
    return qbank ? (qbank.plans.find((item) => item.id === chosen.value[qbank.id]) ?? null) : null;
});

/** A plan chosen in a Qbank's card: that Qbank and plan go into the order summary. */
function choose(qbank: QbankCard, item: QbankPlan) {
    selectedId.value = qbank.id;
    chosen.value[qbank.id] = item.id;
}

/** What every Qbank holds; the MCQ total is the real count. */
function includes(qbank: QbankCard): string[] {
    return [
        qbank.questions >= 100 ? `${Math.floor(qbank.questions / 50) * 50}+ MCQs with detailed explanations` : 'MCQs with detailed explanations',
        ...(qbank.content?.papers === false ? [] : ['Past paper MCQs']),
        ...(qbank.content?.textbook === false && qbank.content?.atlas === false
            ? []
            : qbank.content?.textbook === false
              ? ['Image Atlas']
              : qbank.content?.atlas === false
                ? ['Extended textbook']
                : ['Extended textbook and Image Atlas']),
        'Timed mock exams and performance tracking',
        ...(aiTutor.value ? ['AI tutor on every MCQ'] : []),
    ];
}

/** WhatsApp chat with a ready "I need help with my payment" message (hidden when no number is set). */
const paymentHelp = computed(() => whatsappHelpLink(page.props.links?.whatsapp_chat ?? null));
/** A cancelled payment, else one left unfinished before the first package: one short note beside the summary. */
const unfinished = computed(() => props.history.filter((row) => row.status === 'checkout'));
const paymentNotice = computed(() =>
    props.checkoutCancelled ? 'Payment cancelled' : unfinished.value.length && props.onboarding ? 'Payment not finished' : null,
);

const paying = ref(false);
const cardError = ref('');
/** One consent box; card payments and manual requests both send it. */
const consent = ref(false);
const consentError = ref('');
watch(consent, (value) => {
    if (value) consentError.value = '';
});
watch(selectedId, () => {
    cardError.value = '';
    requesting.value = false;
});
function payByCard() {
    if (!plan.value) return;
    if (!consent.value) {
        consentError.value = 'Tick this box to continue.';
        return;
    }
    paying.value = true;
    cardError.value = '';
    // The server answers with a redirect to Stripe Checkout.
    router.post(
        '/subscription/checkout',
        { plan_id: plan.value.id, immediate_access: consent.value },
        {
            onError: (errors) => {
                consentError.value = errors.immediate_access ?? '';
                if (errors.plan_id || !errors.immediate_access) cardError.value = errors.plan_id ?? 'The card payment could not be started.';
            },
            onFinish: () => (paying.value = false),
        },
    );
}

/** Paid another way (or card payments off): send the payment reference for the team to check. */
const requesting = ref(false);
const form = useForm({ plan_id: 0, payment_reference: '', note: '', immediate_access: false });
function submit() {
    if (!plan.value) return;
    consentError.value = '';
    form.plan_id = plan.value.id;
    form.transform((data) => ({ ...data, immediate_access: consent.value })).post('/subscription', {
        preserveScroll: true,
        onError: (errors) => (consentError.value = errors.immediate_access ?? ''),
        onSuccess: () => {
            requesting.value = false;
            form.reset();
        },
    });
}
onMounted(() => {
    if (!card.value && props.selectedPlan && selected.value && !selected.value.pending) requesting.value = true;
});
function date(value: string | null): string {
    return value ? new Date(value).toLocaleDateString(undefined, { day: 'numeric', month: 'long', year: 'numeric' }) : '—';
}
const steps = ['Account created', 'Choose your Qbank', 'Start revising'];
</script>
<template>
    <Head title="Subscription" />
    <component :is="layout" :breadcrumbs="[{ title: 'Subscription', href: '/subscription' }]">
        <div class="mx-auto w-full space-y-8" :class="onboarding ? 'max-w-6xl px-4 py-8 md:px-6 md:py-12' : 'max-w-7xl p-5 md:p-8 lg:p-10'">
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

            <div :class="onboarding ? '' : 'mw-page-hero'">
                <p v-if="!onboarding" class="text-xs font-semibold uppercase tracking-widest text-primary">Subscription</p>
                <h1 class="mw-page-title" :class="onboarding ? '' : 'mt-2'">Choose your Qbank</h1>
            </div>

            <div v-if="!qbanks.length" class="rounded-xl border border-dashed p-10 text-center text-muted-foreground">
                No Qbanks are available at the moment. Please check back later.
            </div>

            <div v-else class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_380px]">
                <!-- Left: one card per Qbank with its own plans; choosing a plan puts that Qbank in the summary. -->
                <div id="pick-qbank" class="grid min-w-0 items-start gap-5 md:grid-cols-2">
                    <section
                        v-for="qbank in qbanks"
                        :key="qbank.id"
                        class="flex min-w-0 cursor-pointer flex-col rounded-2xl border bg-card p-5 shadow-sm transition-shadow"
                        :class="selectedId === qbank.id ? 'mw-selected-border' : 'hover:shadow-md'"
                        @click="selectedId = qbank.id"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="mw-card-title">{{ qbank.name }}</h2>
                                <p class="mt-1 text-sm text-muted-foreground">For {{ qbank.exams.join(', ') }}</p>
                            </div>
                            <span
                                v-if="qbank.has_access"
                                class="inline-flex items-center gap-1 rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-800 dark:bg-green-950 dark:text-green-300"
                                ><CheckCircle2 class="size-3.5" aria-hidden="true" />{{
                                    qbank.ends_at ? 'Active until ' + date(qbank.ends_at) : 'Active'
                                }}</span
                            >
                            <span
                                v-else-if="qbank.pending"
                                class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold"
                                style="background: var(--tint-amber-bg); color: var(--tint-amber-fg)"
                                ><Clock class="size-3.5" aria-hidden="true" />Waiting for activation</span
                            >
                        </div>

                        <ul class="mt-4 space-y-1.5 text-sm">
                            <li v-for="item in includes(qbank)" :key="item" class="flex items-start gap-2">
                                <Check class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />{{ item }}
                            </li>
                        </ul>

                        <fieldset v-if="qbank.plans.length" class="mt-5 space-y-2.5">
                            <legend class="mb-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Choose your access</legend>
                            <label
                                v-for="item in qbank.plans"
                                :key="item.id"
                                class="relative flex cursor-pointer items-center justify-between gap-3 rounded-xl border p-4 transition-colors"
                                :class="
                                    selectedId === qbank.id && chosen[qbank.id] === item.id
                                        ? 'border-primary bg-primary/5 ring-1 ring-primary'
                                        : 'hover:bg-muted/40'
                                "
                            >
                                <span class="flex items-center gap-3">
                                    <input
                                        type="radio"
                                        :name="'plan-' + qbank.id"
                                        :value="item.id"
                                        :checked="selectedId === qbank.id && chosen[qbank.id] === item.id"
                                        class="size-4 accent-[hsl(var(--primary))]"
                                        @change="choose(qbank, item)"
                                    />
                                    <span>
                                        <span class="block font-semibold">{{ item.duration }}</span>
                                        <span v-if="item.per_month" class="block text-xs text-muted-foreground">{{ item.per_month }}</span>
                                    </span>
                                </span>
                                <span class="text-right">
                                    <span
                                        v-if="item.best_value"
                                        class="mb-1 block rounded-full bg-primary px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-primary-foreground"
                                        >Best value</span
                                    >
                                    <span class="text-2xl font-bold tabular-nums">{{ item.price }}</span>
                                </span>
                            </label>
                        </fieldset>
                        <p v-else class="mt-5 text-sm text-muted-foreground">No plan is on sale for this Qbank yet.</p>
                    </section>
                </div>

                <!-- Right: the order summary and the one payment button -->
                <aside class="min-w-0 space-y-4">
                    <div
                        v-if="paymentNotice"
                        role="status"
                        class="flex items-start gap-3 rounded-xl border border-l-4 bg-card p-4 text-sm"
                        style="border-left-color: #d97706"
                    >
                        <Info class="text-amber-600 mt-0.5 size-4 shrink-0" aria-hidden="true" />
                        <div class="min-w-0">
                            <p class="font-semibold">{{ paymentNotice }}</p>
                            <p class="mt-0.5 text-muted-foreground">You were not charged. You can try again.</p>
                        </div>
                    </div>

                    <section v-if="selected" class="rounded-2xl border bg-card p-5 shadow-sm" aria-labelledby="order-summary">
                        <h2 id="order-summary" class="mw-card-title">Order summary</h2>
                        <dl class="mt-4 space-y-2 text-sm">
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted-foreground">Qbank</dt>
                                <dd class="text-right font-medium">{{ selected.name }}</dd>
                            </div>
                            <div v-if="plan" class="flex justify-between gap-3">
                                <dt class="text-muted-foreground">Access</dt>
                                <dd class="text-right font-medium">{{ plan.duration }}</dd>
                            </div>
                            <div v-if="selected.has_access && selected.ends_at" class="flex justify-between gap-3">
                                <dt class="text-muted-foreground">Current access until</dt>
                                <dd class="text-right font-medium">{{ date(selected.ends_at) }}</dd>
                            </div>
                        </dl>
                        <div v-if="plan" class="mt-4 flex items-baseline justify-between border-t pt-4">
                            <span class="font-semibold">Total</span>
                            <span class="text-3xl font-bold tabular-nums">{{ plan.price }}</span>
                        </div>
                        <p class="mt-1 text-right text-xs text-muted-foreground">One payment, no automatic renewal</p>

                        <template v-if="plan && !selected.pending">
                            <div id="consent" class="mt-5">
                                <ImmediateAccessConsent v-model="consent" :error="consentError" />
                            </div>
                            <Button v-if="card" class="mt-4 w-full" size="lg" :disabled="paying" @click="payByCard"
                                ><LoaderCircle v-if="paying" class="size-4 animate-spin" aria-hidden="true" /><Lock
                                    v-else
                                    class="size-4"
                                    aria-hidden="true"
                                />{{ selected.has_access ? 'Extend access' : 'Continue to secure payment' }}</Button
                            >
                            <Button v-else-if="!requesting" class="mt-4 w-full" size="lg" @click="requesting = true"
                                ><CreditCard class="size-4" aria-hidden="true" />{{
                                    selected.has_access ? 'Extend access' : 'Request access'
                                }}</Button
                            >
                            <InputError v-if="cardError" class="mt-2" :message="cardError" />
                            <div v-if="card" class="mt-4 flex justify-center"><PaymentLogos size="sm" /></div>
                        </template>
                        <p v-else-if="selected.pending" class="mt-5 rounded-lg bg-muted/50 p-3 text-sm text-muted-foreground">
                            Your request for this Qbank is waiting for activation.
                        </p>

                        <!-- Paid another way: the payment reference for the team to check. -->
                        <form v-if="requesting && plan" class="mt-4 space-y-3 rounded-xl border p-4" @submit.prevent="submit">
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
                                <textarea v-model="form.note" rows="2" maxlength="1000" class="rounded-md border bg-background px-3 py-2 text-sm" />
                            </label>
                            <div class="flex flex-wrap items-center gap-2">
                                <Button type="submit" size="sm" :disabled="form.processing || !consent">{{
                                    form.processing ? 'Sending…' : 'Send request'
                                }}</Button>
                                <Button type="button" size="sm" variant="ghost" @click="requesting = false">Cancel</Button>
                                <p v-if="!consent" class="text-xs text-muted-foreground">Tick the box above first.</p>
                            </div>
                        </form>
                    </section>

                    <!-- Help and trust, in a few words; the details are on the Paying safely page. -->
                    <ul class="space-y-2 px-1 text-sm">
                        <li v-if="card" class="flex items-center gap-2 text-muted-foreground">
                            <ShieldCheck class="size-4 shrink-0 text-primary" aria-hidden="true" />Secure checkout by Stripe.
                            <a href="/secure-payment" target="_blank" class="font-medium text-primary hover:underline">How it works</a>
                        </li>
                        <li v-if="paymentHelp" class="flex items-center gap-2 text-muted-foreground">
                            <MessageCircle class="size-4 shrink-0 text-primary" aria-hidden="true" />Card not working?
                            <a :href="paymentHelp" target="_blank" rel="noopener" class="font-medium text-primary hover:underline"
                                >Payment help on WhatsApp</a
                            >
                        </li>
                        <!--
                            "Paid another way? Send us the reference" is switched off (owner, 2026-12-23): no other way to pay
                            is set up yet. With card payments off, "Request access" above still opens the form.
                        <li v-if="card && !requesting && selected && !selected.pending" class="flex items-center gap-2 text-muted-foreground">
                            <CreditCard class="size-4 shrink-0 text-primary" aria-hidden="true" />
                            <button type="button" class="font-medium hover:text-foreground hover:underline" @click="requesting = true">
                                Paid another way? Send us the reference
                            </button>
                        </li>
                        -->
                        <li class="flex items-center gap-2 text-muted-foreground">
                            <Check class="size-4 shrink-0 text-primary" aria-hidden="true" /><a
                                href="/refund-policy"
                                target="_blank"
                                class="hover:text-foreground hover:underline"
                                >Refund policy</a
                            >
                        </li>
                    </ul>
                </aside>
            </div>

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
