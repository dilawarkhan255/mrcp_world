<script setup lang="ts">
import { landingCopy } from '@/content/landing';
import type { LandingPlanGroup } from '@/types/landing';
import { computed } from 'vue';

const props = defineProps<{ plans: LandingPlanGroup[]; demoSlug: string | null }>();
/** The cheapest plan's price as the plans show it ("£8"), so the line follows the admin's prices. */
const fromPrice = computed(() => {
    const all = props.plans.flatMap((group) => group.plans).filter((plan) => Number(plan.amount) > 0);
    all.sort((a, b) => Number(a.amount) - Number(b.amount));
    return all[0] ? `${all[0].price}${all[0].duration ? ' for ' + all[0].duration : ''}` : null;
});
</script>
<template>
    <!-- The closing banner: the brand's blue gradient, in light and dark mode. -->
    <section class="bg-white px-5 pb-14 md:px-8 md:pb-16">
        <div
            class="mx-auto flex w-full max-w-[1280px] flex-col items-center gap-6 overflow-hidden rounded-3xl px-6 py-12 text-center text-white shadow-lg md:flex-row md:justify-between md:px-12 md:text-left"
            style="background: linear-gradient(120deg, #0b2a6f 0%, #12458f 55%, #0e7c86 100%)"
        >
            <div>
                <h2 class="text-3xl font-bold tracking-tight text-white sm:text-4xl">{{ landingCopy.cta.heading }}</h2>
                <p class="mt-3 max-w-xl text-base text-white/85 sm:text-lg">{{ landingCopy.cta.body(fromPrice) }}</p>
            </div>
            <div class="flex flex-wrap justify-center gap-3">
                <a
                    v-if="demoSlug"
                    :href="'/exams/' + demoSlug + '/demo'"
                    class="mw-keep-white inline-flex min-h-[48px] items-center justify-center rounded-control bg-white px-7 text-base font-semibold text-[#0b2a6f] shadow-sm transition hover:-translate-y-0.5 focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#0b2a6f]"
                    >{{ landingCopy.cta.primary }}</a
                >
                <a
                    href="#pricing"
                    class="inline-flex min-h-[48px] items-center justify-center rounded-control border border-white/40 px-7 text-base font-semibold text-white transition hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-white"
                    >{{ landingCopy.cta.secondary }}</a
                >
            </div>
        </div>
    </section>
</template>
