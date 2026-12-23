<script setup lang="ts">
import { landingCopy } from '@/content/landing';
import type { SharedData } from '@/types';
import type { LandingPlanGroup } from '@/types/landing';
import { usePage } from '@inertiajs/vue3';
import { Check, Lock } from 'lucide-vue-next';
import { computed } from 'vue';

/**
 * "Simple plans" as in the original design: one card per Qbank (the first one
 * dark and highlighted), with one row per plan (for example 3 and 5 months).
 */
defineProps<{ plans: LandingPlanGroup[] }>();
const card = computed(() => !!usePage<SharedData>().props.payments?.card);
</script>
<template>
    <section id="pricing" class="scroll-mt-24 bg-surface py-12 md:py-16">
        <div class="mx-auto w-full max-w-[1280px] px-5 md:px-8">
            <h2 class="text-3xl font-bold tracking-tight text-ink sm:text-4xl">{{ landingCopy.pricing.heading }}</h2>
            <p class="mt-3 max-w-2xl text-muted-strong">{{ landingCopy.pricing.intro }}</p>
            <p v-if="!plans.length" class="mt-10 rounded-card border border-dashed bg-white p-10 text-center text-sm text-muted-soft">
                {{ landingCopy.pricing.placeholderPrice }} · {{ landingCopy.pricing.empty }}
            </p>
            <div v-else class="mt-10 grid grid-cols-1 gap-5 md:grid-cols-2">
                <article
                    v-for="(group, index) in plans"
                    :key="group.qbank ?? group.plans[0]?.id"
                    class="relative flex h-full flex-col overflow-hidden rounded-card border p-6 shadow-sm"
                    :class="index === 0 ? 'mw-plan-dark border-transparent text-white shadow-lg' : 'bg-white text-ink'"
                >
                    <span v-if="index === 0" class="brand-rainbow absolute inset-x-0 top-0 h-1" aria-hidden="true" />
                    <h3 class="font-heading text-lg font-semibold">{{ group.qbank ?? group.plans[0]?.name }}</h3>
                    <ul v-if="group.exams.length" class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm">
                        <li v-for="exam in group.exams" :key="exam" class="flex items-center gap-1.5">
                            <Check class="size-4 shrink-0" :class="index === 0 ? 'text-amber' : 'text-teal'" aria-hidden="true" />{{ exam }}
                        </li>
                    </ul>
                    <ul class="mt-5 flex-1 space-y-3">
                        <li
                            v-for="plan in group.plans"
                            :key="plan.id"
                            class="flex flex-wrap items-center justify-between gap-3 rounded-control border p-4"
                            :class="index === 0 ? 'border-white/15 bg-white/5' : ''"
                        >
                            <p class="font-heading text-3xl font-bold tracking-tight">
                                {{ plan.price }}
                                <span class="text-sm font-medium" :class="index === 0 ? 'text-white/70' : 'text-muted-soft'"
                                    >/ {{ plan.duration }}</span
                                >
                            </p>
                            <a
                                :href="'/register?plan=' + plan.id"
                                class="mw-btn mw-btn-primary min-h-[44px] px-5"
                                :aria-label="landingCopy.pricing.choose + ': ' + (group.qbank ?? plan.name) + ', ' + plan.duration"
                            >
                                {{ landingCopy.pricing.choose }}
                            </a>
                        </li>
                    </ul>
                    <a
                        :href="'/subscription?plan=' + group.plans[0]?.id"
                        class="mt-4 text-center text-xs font-semibold underline-offset-2 hover:underline"
                        :class="index === 0 ? 'text-white/80' : 'text-muted-strong'"
                        >{{ landingCopy.pricing.member }}</a
                    >
                </article>
            </div>
            <p v-if="card" class="mt-6 text-center text-sm text-muted-strong">
                <Lock class="mr-1 inline size-4 align-[-3px] text-teal" aria-hidden="true" />Secure payment by Stripe:
                <a href="/secure-payment" class="font-semibold text-dark-teal hover:underline">how it works →</a>
            </p>
        </div>
    </section>
</template>
