<script setup lang="ts">
import GoogleButton from '@/components/GoogleButton.vue';
import ImmediateAccessConsent from '@/components/ImmediateAccessConsent.vue';
import InputError from '@/components/InputError.vue';
import PaymentLogos from '@/components/payment/PaymentLogos.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import type { SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Eye, EyeOff, LoaderCircle, Lock } from 'lucide-vue-next';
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
const showPassword = ref(false);

/** Choosing a Qbank card picks its first plan, unless one of its plans is already chosen. */
function pickQbank(qbank: { plans: PlanOption[] }) {
    if (!qbank.plans.some((plan) => plan.id === form.plan_id)) form.plan_id = qbank.plans[0]?.id ?? null;
}

const submit = () => {
    // One password field with a show button; the server still checks the confirmation.
    form.password_confirmation = form.password;
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <AuthBase wide title="Create your account" description="Choose your Qbank, sign up and start revising today.">
        <Head title="Sign up" />

        <form @submit.prevent="submit" class="flex flex-col gap-6">
            <div class="grid gap-6 md:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] md:gap-8">
                <!-- 1. Qbank and plan: one card per Qbank with its own plans. -->
                <fieldset class="grid content-start gap-3">
                    <legend class="mb-3 flex items-center gap-2 text-sm font-semibold">
                        <span class="inline-flex size-6 items-center justify-center rounded-full bg-primary text-xs font-bold text-primary-foreground"
                            >1</span
                        >Choose your Qbank
                    </legend>
                    <p v-if="!qbanks.length" class="rounded-lg border border-dashed p-4 text-center text-sm text-muted-foreground">
                        No Qbank is on sale at the moment. Please check back later.
                    </p>
                    <section
                        v-for="qbank in qbanks"
                        :key="qbank.id"
                        class="cursor-pointer rounded-xl border p-4 transition"
                        :class="chosen?.qbank_id === qbank.id ? 'mw-gradient-border shadow-md' : 'hover:shadow-sm'"
                        @click="pickQbank(qbank)"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-semibold">{{ qbank.name }}</p>
                                <p class="text-xs text-muted-foreground">For {{ qbank.exams.join(', ') }}</p>
                            </div>
                            <CheckCircle2 v-if="chosen?.qbank_id === qbank.id" class="size-5 shrink-0 text-primary" aria-hidden="true" />
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-2" role="radiogroup" :aria-label="qbank.name + ' plans'">
                            <label
                                v-for="plan in qbank.plans"
                                :key="plan.id"
                                class="relative flex cursor-pointer flex-col rounded-lg border px-3 py-2.5 text-left transition"
                                :class="form.plan_id === plan.id ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'hover:border-primary/40'"
                                @click.stop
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
                    </section>
                    <InputError :message="form.errors.plan_id" />
                </fieldset>

                <!-- 2. The account. -->
                <fieldset class="grid content-start gap-4">
                    <legend class="mb-3 flex items-center gap-2 text-sm font-semibold">
                        <span class="inline-flex size-6 items-center justify-center rounded-full bg-primary text-xs font-bold text-primary-foreground"
                            >2</span
                        >Your account
                    </legend>
                    <template v-if="google">
                        <GoogleButton :plan="form.plan_id" label="Sign up with Google" />
                        <div class="relative text-center text-xs uppercase tracking-widest text-muted-foreground">
                            <span class="absolute inset-x-0 top-1/2 h-px bg-border" aria-hidden="true" />
                            <span class="relative bg-card px-3">or with your email</span>
                        </div>
                    </template>
                    <div class="grid gap-2">
                        <Label for="name">Full name</Label>
                        <Input class="h-11" id="name" type="text" required autocomplete="name" v-model="form.name" placeholder="Your full name" />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="email">Email address</Label>
                        <Input
                            class="h-11"
                            id="email"
                            type="email"
                            required
                            autocomplete="email"
                            v-model="form.email"
                            placeholder="you@example.com"
                        />
                        <InputError :message="form.errors.email" />
                    </div>
                    <div class="grid gap-2">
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
                </fieldset>
            </div>

            <!-- Manual payment (only when card payments are off). -->
            <fieldset v-if="!card" class="grid gap-3 rounded-xl border p-4">
                <legend class="px-1 text-sm font-semibold">Pay and enter your payment reference</legend>
                <p class="rounded-md bg-muted/60 p-3 text-xs leading-relaxed">{{ paymentInstructions }}</p>
                <div class="grid gap-4 md:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="payment_reference">Payment reference</Label>
                        <Input
                            id="payment_reference"
                            v-model="form.payment_reference"
                            required
                            minlength="3"
                            maxlength="255"
                            placeholder="Transaction ID or receipt number"
                        />
                        <InputError :message="form.errors.payment_reference" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="note">Note for the team (optional)</Label>
                        <textarea
                            placeholder="Anything the team should know (optional)"
                            id="note"
                            v-model="form.note"
                            rows="2"
                            maxlength="1000"
                            class="rounded-md border bg-background px-3 py-2 text-sm"
                        />
                    </div>
                </div>
            </fieldset>

            <!-- Summary and the one button. -->
            <div class="grid gap-3 border-t pt-5">
                <div v-if="chosen" class="flex items-center justify-between gap-3 rounded-lg bg-muted/50 px-4 py-3 text-sm">
                    <span class="min-w-0"
                        ><span class="font-semibold">{{ chosen.qbank }}</span> · {{ chosen.duration }}
                        <span class="block text-xs text-muted-foreground">One payment, no automatic renewal</span></span
                    >
                    <span class="text-right"
                        ><span class="block text-xs text-muted-foreground">Total</span><strong class="text-lg">{{ chosen.price }}</strong></span
                    >
                </div>
                <ImmediateAccessConsent v-model="form.immediate_access" :error="form.errors.immediate_access" />
                <Button type="submit" class="h-12 w-full text-base" :disabled="form.processing || !form.immediate_access || !chosen">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    <template v-if="card"
                        >Continue to secure payment<template v-if="chosen"> · {{ chosen.price }}</template></template
                    >
                    <template v-else>Subscribe and create account</template>
                </Button>
                <div v-if="card" class="flex flex-wrap items-center justify-center gap-x-3 gap-y-2 text-xs text-muted-foreground">
                    <span class="inline-flex items-center gap-1.5"><Lock class="size-3.5" aria-hidden="true" />Secure payment by Stripe</span>
                    <PaymentLogos size="sm" />
                </div>
                <p v-else class="text-center text-xs text-muted-foreground">
                    You can log in straight away. Your Qbank opens once the team confirms the payment.
                </p>
                <p class="text-center text-sm text-muted-foreground">
                    Already have an account?
                    <TextLink :href="route('login')" class="underline underline-offset-4">Log in</TextLink>
                    <span class="mx-1.5" aria-hidden="true">·</span>
                    <TextLink href="/how-to-subscribe" class="underline underline-offset-4">How it works</TextLink>
                </p>
            </div>
        </form>
    </AuthBase>
</template>
