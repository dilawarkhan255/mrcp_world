<script setup lang="ts">
import SubscribeSteps from '@/components/landing/SubscribeSteps.vue';
import SeoHead from '@/components/SeoHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LandingPlanGroup } from '@/types/landing';
import { ArrowRight, LogIn, PlayCircle, RotateCcw } from 'lucide-vue-next';

/** How to subscribe: the four real steps with drawings, then short help for an existing account and a payment that did not go through. */
defineProps<{ appName: string; plans: LandingPlanGroup[]; demoSlug: string | null; card: boolean }>();
</script>

<template>
    <SeoHead fallback="How to subscribe" />
    <PublicLayout :app-name="appName">
        <section class="bg-gradient-to-b from-light-teal via-surface to-surface">
            <div class="mx-auto w-full max-w-[1280px] px-5 pb-12 pt-14 md:px-8 md:pt-20">
                <div class="mx-auto max-w-2xl text-center">
                    <h1 class="text-4xl font-bold leading-tight tracking-tight text-ink sm:text-5xl">How to subscribe in 4 easy steps</h1>
                    <p class="mt-5 text-base leading-relaxed text-muted-strong sm:text-lg">
                        It takes about two minutes. You only need an email address and a bank card.
                    </p>
                </div>

                <p
                    v-if="!card"
                    class="border-amber/60 mx-auto mt-8 max-w-2xl rounded-xl border bg-white px-4 py-3 text-center text-sm text-muted-strong"
                >
                    Card payment is not available at the moment: when you sign up, you send your payment reference and the team opens your Qbank once
                    the payment is confirmed.
                </p>

                <div class="mt-10">
                    <SubscribeSteps :plans="plans" />
                </div>
                <p v-if="card" class="mt-6 text-center text-sm">
                    <a href="/secure-payment" class="font-semibold text-teal hover:underline">Is it safe? See how payment works →</a>
                </p>

                <div class="mt-10 flex flex-wrap items-center justify-center gap-3">
                    <a href="/register" class="mw-btn mw-btn-primary mw-btn-lg gap-2"
                        >Choose your Qbank<ArrowRight class="size-4" aria-hidden="true"
                    /></a>
                    <a
                        v-if="demoSlug"
                        :href="'/exams/' + demoSlug + '/demo'"
                        class="inline-flex min-h-[48px] items-center gap-2 rounded-control border border-border bg-white px-6 text-base font-semibold text-ink shadow-sm transition hover:border-amber"
                    >
                        <PlayCircle class="size-4" aria-hidden="true" />Try a free demo first
                    </a>
                </div>
            </div>
        </section>

        <!-- Help for the two side roads (the steps above are the main road). -->
        <section class="bg-white py-12 md:py-16">
            <div class="mx-auto grid w-full max-w-[1280px] gap-4 px-5 md:grid-cols-2 md:px-8">
                <div class="rounded-xl border bg-surface p-5">
                    <h2 class="flex items-center gap-2 font-semibold text-ink">
                        <LogIn class="size-4 text-teal" aria-hidden="true" />Already have an account?
                    </h2>
                    <p class="mt-2 text-sm text-muted-strong">
                        <a href="/login" class="font-semibold text-teal hover:underline">Log in</a>, open the Subscription page and press Continue to
                        secure payment. Renewing works the same way.
                    </p>
                </div>
                <div class="rounded-xl border bg-surface p-5">
                    <h2 class="flex items-center gap-2 font-semibold text-ink">
                        <RotateCcw class="size-4 text-[#d9620b]" aria-hidden="true" />Payment cancelled or declined?
                    </h2>
                    <p class="mt-2 text-sm text-muted-strong">
                        You are not charged. Stripe sends you back to the Subscription page: try again or use another card. Still stuck?
                        <a href="/contact" class="font-semibold text-teal hover:underline">Contact us</a>.
                    </p>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
