<script setup lang="ts">
import ImmediateAccessConsent from '@/components/ImmediateAccessConsent.vue';
import InputError from '@/components/InputError.vue';
import PaymentMethods from '@/components/PaymentMethods.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { CreditCard, LoaderCircle, ShieldCheck } from 'lucide-vue-next';
import { computed } from 'vue';

/**
 * Card payment through PayFast Pakistan. The card details are posted to our server,
 * which passes them to PayFast and never stores them; the form is cleared after
 * every attempt. 3-D Secure then opens the bank's page; some cards get an OTP here.
 */
const props = defineProps<{
    plan: { id: number; qbank: string; duration: string; price: string; charged: string | null };
    otpFor: number | null;
    failure?: string | null;
}>();

const year = new Date().getFullYear();
const years = Array.from({ length: 16 }, (_, i) => year + i);
const months = Array.from({ length: 12 }, (_, i) => String(i + 1).padStart(2, '0'));

const form = useForm({
    plan_id: props.plan.id,
    card_number: '',
    expiry_month: '',
    expiry_year: '',
    cvv: '',
    mobile: '',
    immediate_access: false,
});
const otp = useForm({ otp: '' });

/** Groups the card number in fours as it is typed. */
const cardNumber = computed({
    get: () => form.card_number.replace(/(\d{4})(?=\d)/g, '$1 '),
    set: (value: string) => (form.card_number = value.replace(/\D/g, '').slice(0, 19)),
});

function pay() {
    form.post('/subscription/payfast', {
        preserveScroll: true,
        // Card details never stay in the page after an attempt.
        onFinish: () => form.reset('card_number', 'cvv', 'expiry_month', 'expiry_year'),
    });
}
function sendOtp() {
    if (props.otpFor === null) return;
    otp.post(`/subscription/payfast/${props.otpFor}/otp`, { preserveScroll: true, onFinish: () => otp.reset('otp') });
}
</script>
<template>
    <Head title="Pay by card" />
    <AppLayout
        :breadcrumbs="[
            { title: 'Subscription', href: '/subscription' },
            { title: 'Pay by card', href: `/subscription/payfast/plans/${plan.id}` },
        ]"
    >
        <div class="mx-auto w-full max-w-xl space-y-6 p-6 md:p-10">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-primary">Pay by card</p>
                <h1 class="mt-2 text-2xl font-semibold">{{ plan.qbank }}</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ plan.duration }} · {{ plan.price }}<template v-if="plan.charged"> · charged as {{ plan.charged }}</template>
                </p>
            </div>

            <p v-if="failure" role="alert" class="rounded-lg border border-destructive/40 bg-destructive/10 p-3 text-sm">{{ failure }}</p>

            <!-- Some cards are confirmed with a code the bank sends instead of a 3-D Secure page. -->
            <form v-if="otpFor !== null" class="space-y-4 rounded-xl border bg-card p-6" @submit.prevent="sendOtp">
                <div class="flex items-center gap-2 font-semibold">
                    <ShieldCheck class="size-4 text-primary" aria-hidden="true" />Confirm with your bank
                </div>
                <p class="text-sm text-muted-foreground">Your bank sent a one-time code to your phone or email. Enter it to finish the payment.</p>
                <div class="grid gap-2">
                    <Label for="otp">One-time code</Label>
                    <Input id="otp" v-model="otp.otp" inputmode="numeric" autocomplete="one-time-code" maxlength="8" required />
                    <InputError :message="otp.errors.otp" />
                </div>
                <Button type="submit" class="w-full" :disabled="otp.processing">
                    <LoaderCircle v-if="otp.processing" class="size-4 animate-spin" aria-hidden="true" />Confirm payment
                </Button>
            </form>

            <form v-else class="space-y-5 rounded-xl border bg-card p-6" autocomplete="on" @submit.prevent="pay">
                <div class="grid gap-2">
                    <Label for="card_number">Card number</Label>
                    <Input
                        id="card_number"
                        v-model="cardNumber"
                        inputmode="numeric"
                        autocomplete="cc-number"
                        placeholder="1234 5678 9012 3456"
                        maxlength="23"
                        required
                    />
                    <InputError :message="form.errors.card_number || form.errors.plan_id" />
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div class="grid gap-2">
                        <Label for="expiry_month">Month</Label>
                        <select
                            id="expiry_month"
                            v-model="form.expiry_month"
                            autocomplete="cc-exp-month"
                            required
                            class="h-9 rounded-md border bg-background px-2 text-sm"
                        >
                            <option value="" disabled>MM</option>
                            <option v-for="m in months" :key="m" :value="m">{{ m }}</option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="expiry_year">Year</Label>
                        <select
                            id="expiry_year"
                            v-model="form.expiry_year"
                            autocomplete="cc-exp-year"
                            required
                            class="h-9 rounded-md border bg-background px-2 text-sm"
                        >
                            <option value="" disabled>YYYY</option>
                            <option v-for="y in years" :key="y" :value="String(y)">{{ y }}</option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="cvv">CVV</Label>
                        <Input
                            id="cvv"
                            v-model="form.cvv"
                            type="password"
                            inputmode="numeric"
                            autocomplete="cc-csc"
                            maxlength="4"
                            placeholder="123"
                            required
                        />
                    </div>
                </div>
                <InputError :message="form.errors.expiry_month || form.errors.expiry_year || form.errors.cvv" />
                <div class="grid gap-2">
                    <Label for="mobile">Mobile number</Label>
                    <Input id="mobile" v-model="form.mobile" type="tel" autocomplete="tel" placeholder="+447123456789" required />
                    <p class="text-xs text-muted-foreground">PayFast asks for it to confirm the payment; your bank may send a code to it.</p>
                    <InputError :message="form.errors.mobile" />
                </div>

                <ImmediateAccessConsent v-model="form.immediate_access" :error="form.errors.immediate_access" />

                <Button type="submit" class="h-11 w-full text-base" :disabled="form.processing || !form.immediate_access">
                    <LoaderCircle v-if="form.processing" class="size-4 animate-spin" aria-hidden="true" />
                    <CreditCard v-else class="size-4" aria-hidden="true" />Pay {{ plan.charged ?? plan.price }}
                </Button>
                <PaymentMethods />
            </form>

            <p class="text-center text-xs text-muted-foreground">
                <Link href="/subscription" class="underline underline-offset-2 hover:text-foreground">Back to plans</Link>
            </p>
        </div>
    </AppLayout>
</template>
