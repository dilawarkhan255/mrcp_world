<script setup lang="ts">
import SubscribeSteps from '@/components/landing/SubscribeSteps.vue';
import AcceptedCards from '@/components/payment/AcceptedCards.vue';
import JourneySkeleton from '@/components/payment/JourneySkeleton.vue';
import SeoHead from '@/components/SeoHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LandingPlanGroup } from '@/types/landing';
import { ArrowRight, HelpCircle, LogIn, PlayCircle } from 'lucide-vue-next';

/** How to subscribe: the four real steps with drawings, then help for members and doubts. */
defineProps<{ appName: string; plans: LandingPlanGroup[]; demoSlug: string | null; card: boolean }>();
</script>

<template>
    <SeoHead fallback="How to subscribe" />
    <PublicLayout :app-name="appName">
        <section class="bg-gradient-to-b from-light-teal via-surface to-surface">
            <div class="mx-auto w-full max-w-[1280px] px-5 pb-12 pt-14 md:px-8 md:pt-20">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-xs font-semibold uppercase tracking-widest text-dark-teal">How to subscribe</p>
                    <h1 class="mt-4 text-4xl font-bold leading-tight tracking-tight text-ink sm:text-5xl">Get your Qbank in 4 easy steps</h1>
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
                <AcceptedCards class="mt-6" />
                <p v-if="card" class="mt-3 text-center text-sm">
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

        <!-- The whole way at a glance, as skeletons of the real screens. -->
        <section class="bg-white pt-12 md:pt-16">
            <div class="mx-auto w-full max-w-[1280px] px-5 md:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <h2 class="text-3xl font-bold tracking-tight text-ink">The whole journey at a glance</h2>
                    <p class="mt-3 text-muted-strong">From the home page to your first question, and what to do if something goes wrong.</p>
                </div>
                <div class="mt-8">
                    <JourneySkeleton />
                </div>
            </div>
        </section>

        <section class="bg-white py-12 md:py-16">
            <div class="mx-auto grid w-full max-w-5xl gap-5 px-5 md:grid-cols-2 md:px-8">
                <div class="rounded-card border bg-white p-6">
                    <h2 class="flex items-center gap-2 font-heading text-lg font-semibold text-ink">
                        <LogIn class="size-5 text-teal" aria-hidden="true" />Already have an account?
                    </h2>
                    <p class="mt-2 text-sm leading-relaxed text-muted-strong">
                        Log in, open <strong>Subscription</strong>, choose your Qbank and plan, then press
                        <strong>Continue to secure payment</strong>. The same page renews a Qbank or adds the other one.
                    </p>
                    <a href="/login" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-teal hover:underline"
                        >Log in<ArrowRight class="size-4" aria-hidden="true"
                    /></a>
                </div>
                <div class="rounded-card border bg-white p-6">
                    <h2 class="flex items-center gap-2 font-heading text-lg font-semibold text-ink">
                        <HelpCircle class="size-5 text-teal" aria-hidden="true" />Need help?
                    </h2>
                    <p class="mt-2 text-sm leading-relaxed text-muted-strong">
                        If a payment does not go through or the email does not arrive, send us a message and we will sort it out.
                    </p>
                    <a href="/contact" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-teal hover:underline"
                        >Contact us<ArrowRight class="size-4" aria-hidden="true"
                    /></a>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
