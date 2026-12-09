<script setup lang="ts">
import { landingCopy } from '@/content/landing';
import type { LandingPlanGroup } from '@/types/landing';
import { computed } from 'vue';

const props = defineProps<{ plans: LandingPlanGroup[]; demoHref: string }>();
/** The cheapest plan's price as the plans show it ("£8"), so the line follows the admin's prices. */
const fromPrice = computed(() => {
    const all = props.plans.flatMap((group) => group.plans).filter((plan) => Number(plan.amount.replace(/,/g, '')) > 0);
    all.sort((a, b) => Number(a.amount.replace(/,/g, '')) - Number(b.amount.replace(/,/g, '')));
    return all[0] ? `${all[0].price}${all[0].duration ? ' for ' + all[0].duration : ''}` : null;
});
</script>
<template>
    <section class="bg-background pb-20">
        <div class="mw-container">
            <div class="mw-card flex flex-col items-center gap-6 px-6 py-12 text-center md:flex-row md:justify-between md:px-12 md:text-left">
                <div>
                    <h2 class="text-[28px] font-bold tracking-tight text-foreground sm:text-[32px]">{{ landingCopy.cta.heading }}</h2>
                    <p class="mw-lead mt-3 max-w-xl">{{ landingCopy.cta.body(fromPrice) }}</p>
                </div>
                <div class="flex flex-col gap-3 sm:flex-row">
                    <a :href="demoHref" class="mw-btn mw-btn-lg mw-btn-primary">{{ landingCopy.cta.primary }}</a>
                    <a href="/#pricing" class="mw-btn mw-btn-lg mw-btn-secondary">{{ landingCopy.cta.secondary }}</a>
                </div>
            </div>
        </div>
    </section>
</template>
