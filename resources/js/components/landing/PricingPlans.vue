<script setup lang="ts">
import { landingCopy } from '@/content/landing';
import type { LandingPlan, LandingPlanGroup } from '@/types/landing';
import { Check } from 'lucide-vue-next';

/**
 * One block per Qbank with a card per plan, prices exactly as the admin set them.
 * "Best value" marks the plan of a Qbank with the lowest price per day (worked out, not chosen).
 */
defineProps<{ plans: LandingPlanGroup[] }>();
const copy = landingCopy.pricing;
const amountOf = (plan: LandingPlan) => Number(plan.amount.replace(/,/g, '')) || 0;
const perDay = (plan: LandingPlan) => (plan.duration_days > 0 ? amountOf(plan) / plan.duration_days : Infinity);
function bestId(group: LandingPlanGroup): number | null {
    if (group.plans.length < 2) return null;
    return [...group.plans].sort((a, b) => perDay(a) - perDay(b))[0]?.id ?? null;
}
function monthly(plan: LandingPlan): string | null {
    if (plan.currency !== 'GBP' || plan.duration_days < 60 || amountOf(plan) <= 0) return null;
    return '£' + ((amountOf(plan) / plan.duration_days) * 30).toFixed(2);
}
</script>
<template>
    <section id="pricing" class="mw-section border-y bg-surface-2/60">
        <div class="mw-container">
            <div class="mx-auto max-w-2xl text-center">
                <p class="mw-eyebrow">{{ copy.eyebrow }}</p>
                <h2 class="mt-3 text-[28px] font-bold tracking-tight text-foreground sm:text-[32px]">{{ copy.heading }}</h2>
                <p class="mw-lead mt-4">{{ copy.intro }}</p>
            </div>
            <p v-if="!plans.length" class="mw-card mt-10 p-10 text-center text-sm text-muted-foreground">
                {{ copy.placeholderPrice }} · {{ copy.empty }}
            </p>
            <div v-else class="mt-12 space-y-12">
                <div v-for="group in plans" :key="group.qbank ?? group.plans[0]?.id">
                    <h3 class="mw-section-title text-center text-foreground">{{ group.qbank ?? group.plans[0]?.name }}</h3>
                    <p v-if="group.exams.length" class="mt-1 text-center text-sm text-muted-foreground">{{ group.exams.join(' · ') }}</p>
                    <div class="mx-auto mt-6 grid max-w-4xl gap-5 md:grid-cols-2">
                        <article
                            v-for="plan in group.plans"
                            :key="plan.id"
                            class="mw-card relative flex flex-col p-6 md:p-8"
                            :class="bestId(group) === plan.id ? 'border-primary ring-1 ring-primary' : ''"
                        >
                            <span
                                v-if="bestId(group) === plan.id"
                                class="absolute -top-3 left-6 rounded-full bg-primary px-3 py-1 text-xs font-semibold text-primary-foreground"
                                >{{ copy.best }}</span
                            >
                            <p class="text-[15px] font-semibold text-foreground">{{ plan.duration }}</p>
                            <p class="mt-3 text-[40px] font-bold leading-none tracking-tight text-foreground">{{ plan.price }}</p>
                            <p class="mt-2 min-h-5 text-[13px] font-medium text-muted-foreground">
                                <template v-if="monthly(plan)">{{ copy.perMonth(monthly(plan) ?? '') }}</template>
                            </p>
                            <ul class="mt-6 flex-1 space-y-3">
                                <li v-for="item in copy.includes" :key="item" class="flex items-start gap-2.5 text-[15px] text-foreground">
                                    <Check class="mt-0.5 size-4 shrink-0 text-success" aria-hidden="true" />{{ item }}
                                </li>
                            </ul>
                            <a
                                :href="'/register?plan=' + plan.id"
                                class="mw-btn mt-8 w-full"
                                :class="bestId(group) === plan.id ? 'mw-btn-primary' : 'mw-btn-secondary'"
                                :aria-label="copy.choose + ': ' + (group.qbank ?? plan.name) + ', ' + plan.duration"
                                >{{ copy.choose }}</a
                            >
                        </article>
                    </div>
                    <p class="mt-4 text-center">
                        <a
                            :href="'/subscription?plan=' + group.plans[0]?.id"
                            class="text-[13px] font-medium text-muted-foreground underline-offset-2 hover:text-foreground hover:underline"
                            >{{ copy.member }}</a
                        >
                    </p>
                </div>
            </div>
        </div>
    </section>
</template>
