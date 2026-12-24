<script setup lang="ts">
import type { TrySample } from '@/components/auth/TryQuestion.vue';
import GoogleButton from '@/components/GoogleButton.vue';
import ImmediateAccessConsent from '@/components/ImmediateAccessConsent.vue';
import InputError from '@/components/InputError.vue';
import PaymentLogos from '@/components/payment/PaymentLogos.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthShowcaseLayout from '@/layouts/auth/AuthShowcaseLayout.vue';
import type { SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Eye, EyeOff, LoaderCircle, Lock } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface PlanOption {
    id: number;
    qbank_id: number;
    qbank: string;
    exams: string[];
    price: string;
    duration: string;
    per_month: string | null;
    best_value: boolean;
}

const props = defineProps<{
    selectedExam?: { name: string; slug: string } | null;
    plans: PlanOption[];
    selectedPlan?: number | null;
    paymentInstructions: string;
    /** "Continue with Google" is on (the Google keys are set). */
    google?: boolean;
    /** One free-demo MCQ to try beside the form, and the real totals. */
    sample?: TrySample | null;
    totals?: { questions: number; papers: number; chapters: number; images: number } | null;
}>();

/** With card payments on, the account is created and the student goes straight to Stripe Checkout. */
const card = computed(() => !!usePage<SharedData>().props.payments?.card);

// The account is created together with the subscription request.
const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    plan_id: props.selectedPlan ?? (props.plans.length === 1 ? props.plans[0].id : null),
    payment_reference: '',
    note: '',
    immediate_access: false,
});

/** One card per Qbank, with its own plans (as on the checkout). */
const qbanks = computed(() => {
    const groups = new Map<number, { id: number; name: string; exams: string[]; plans: PlanOption[] }>();
    for (const plan of props.plans) {
        const group = groups.get(plan.qbank_id) ?? { id: plan.qbank_id, name: plan.qbank, exams: plan.exams, plans: [] };
        group.plans.push(plan);
        groups.set(plan.qbank_id, group);
    }
    return [...groups.values()];
});
const chosen = computed(() => props.plans.find((plan) => plan.id === form.plan_id) ?? null);
const activeQbank = computed(() => qbanks.value.find((qbank) => qbank.id === chosen.value?.qbank_id) ?? qbanks.value[0] ?? null);
const showPassword = ref(false);

/** Choosing a Qbank picks its first plan, unless one of its plans is already chosen. */
function pickQbank(qbank: { plans: PlanOption[] }) {
    if (!qbank.plans.some((plan) => plan.id === form.plan_id)) form.plan_id = qbank.plans[0]?.id ?? null;
}
if (form.plan_id === null && qbanks.value[0]) pickQbank(qbanks.value[0]);

const submit = () => {
    // One password field with a show button; the server still checks the confirmation.
    form.password_confirmation = form.password;
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <AuthShowcaseLayout mode="register" :sample="sample" :totals="totals">
        <Head title="Sign up" />
        <h1 class="text-2xl font-bold tracking-tight">Create your account</h1>
        <p class="mt-1 text-sm text-muted-foreground">Start revising today. Access opens as soon as you pay.</p>

        <form @submit.prevent="submit" class="mt-5 flex flex-col gap-4">
            <template v-if="google">
                <GoogleButton :plan="form.plan_id" label="Sign up with Google" />
                <div class="relative text-center text-xs uppercase tracking-widest text-muted-foreground">
                    <span class="absolute inset-x-0 top-1/2 h-px bg-border" aria-hidden="true" />
                    <span class="relative bg-card px-3">or with your email</span>
                </div>
            </template>

            <!-- Qbank, then its plans. -->
            <fieldset class="grid gap-2">
                <legend class="mb-2 text-sm font-medium">Your exam</legend>
                <p v-if="!qbanks.length" class="rounded-lg border border-dashed p-3 text-center text-sm text-muted-foreground">
                    No Qbank is on sale at the moment. Please check back later.
                </p>
                <div v-else class="grid gap-1 rounded-xl bg-muted p-1" :style="{ gridTemplateColumns: `repeat(${qbanks.length}, minmax(0, 1fr))` }">
                    <button
                        v-for="qbank in qbanks"
                        :key="qbank.id"
                        type="button"
                        class="rounded-lg px-3 py-2 text-sm font-semibold transition"
                        :class="activeQbank?.id === qbank.id ? 'bg-card text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'"
                        :aria-pressed="activeQbank?.id === qbank.id"
                        @click="pickQbank(qbank)"
                    >
                        {{ qbank.exams.map((exam) => exam.replace(/\s*qbank\s*/i, ' ').trim()).join(', ') || qbank.name }}
                    </button>
                </div>
                <div v-if="activeQbank" class="mt-1 grid grid-cols-2 gap-2" role="radiogroup" :aria-label="activeQbank.name + ' plans'">
                    <label
                        v-for="plan in activeQbank.plans"
                        :key="plan.id"
                        class="relative flex cursor-pointer flex-col rounded-xl border px-3 py-2.5 transition"
                        :class="form.plan_id === plan.id ? 'mw-gradient-border shadow-md' : 'hover:border-primary/40'"
                    >
                        <input v-model="form.plan_id" type="radio" name="plan" :value="plan.id" class="sr-only" required />
                        <span
                            v-if="plan.best_value"
                            class="absolute -top-2 right-2 rounded-full bg-primary px-2 py-px text-[10px] font-bold uppercase tracking-wide text-primary-foreground"
                            >Best value</span
                        >
                        <span class="text-xs font-medium text-muted-foreground">{{ plan.duration }}</span>
                        <span class="text-xl font-bold leading-tight">{{ plan.price }}</span>
                        <span v-if="plan.per_month" class="text-[11px] text-muted-foreground">{{ plan.per_month }}</span>
                    </label>
                </div>
                <InputError :message="form.errors.plan_id" />
            </fieldset>

            <div class="grid gap-1.5">
                <Label for="name">Full name</Label>
                <Input class="h-11" id="name" type="text" required autocomplete="name" v-model="form.name" placeholder="Your full name" />
                <InputError :message="form.errors.name" />
            </div>
            <div class="grid gap-1.5">
                <Label for="email">Email address</Label>
                <Input class="h-11" id="email" type="email" required autocomplete="email" v-model="form.email" placeholder="you@example.com" />
                <InputError :message="form.errors.email" />
            </div>
            <div class="grid gap-1.5">
                <Label for="password">Password</Label>
                <div class="relative">
                    <Input
                        class="h-11 pr-11"
                        id="password"
                        :type="showPassword ? 'text' : 'password'"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        v-model="form.password"
                        placeholder="At least 8 characters"
                    />
                    <button
                        type="button"
                        class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-muted-foreground hover:text-foreground"
                        :aria-label="showPassword ? 'Hide password' : 'Show password'"
                        @click="showPassword = !showPassword"
                    >
                        <component :is="showPassword ? EyeOff : Eye" class="size-4" aria-hidden="true" />
                    </button>
                </div>
                <InputError :message="form.errors.password || form.errors.password_confirmation" />
            </div>

            <!-- Manual payment (only when card payments are off). -->
            <fieldset v-if="!card" class="grid gap-3 rounded-xl border p-3">
                <legend class="px-1 text-sm font-semibold">Payment reference</legend>
                <p class="rounded-md bg-muted/60 p-2.5 text-xs leading-relaxed">{{ paymentInstructions }}</p>
                <Input
                    id="payment_reference"
                    v-model="form.payment_reference"
                    required
                    minlength="3"
                    maxlength="255"
                    placeholder="Transaction ID or receipt number"
                    aria-label="Payment reference"
                />
                <InputError :message="form.errors.payment_reference" />
                <textarea
                    placeholder="Note for the team (optional)"
                    id="note"
                    v-model="form.note"
                    rows="2"
                    maxlength="1000"
                    aria-label="Note for the team"
                    class="rounded-md border bg-background px-3 py-2 text-sm"
                />
            </fieldset>

            <ImmediateAccessConsent v-model="form.immediate_access" :error="form.errors.immediate_access" />
            <Button type="submit" class="h-12 w-full text-base" :disabled="form.processing || !form.immediate_access || !chosen">
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                <template v-if="card"
                    >Continue to secure payment<template v-if="chosen"> · {{ chosen.price }}</template></template
                >
                <template v-else>Subscribe and create account</template>
            </Button>
            <div v-if="card" class="-mt-1 flex flex-wrap items-center justify-center gap-x-3 gap-y-2 text-xs text-muted-foreground">
                <span class="inline-flex items-center gap-1.5"><Lock class="size-3.5" aria-hidden="true" />Secure payment by Stripe</span>
                <PaymentLogos size="sm" />
            </div>
            <p v-else class="text-center text-xs text-muted-foreground">
                You can log in straight away. Your Qbank opens once the team confirms the payment.
            </p>
            <p class="text-center text-xs text-muted-foreground">
                One payment, no automatic renewal ·
                <TextLink href="/how-to-subscribe" class="underline underline-offset-4">How it works</TextLink>
            </p>
        </form>
    </AuthShowcaseLayout>
</template>
