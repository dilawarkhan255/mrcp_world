<script setup lang="ts">
import HeroArt from '@/components/landing/HeroArt.vue';
import { landingCopy } from '@/content/landing';
import type { LandingStats } from '@/types/landing';
import { CheckCircle2, Lock, Smartphone, Zap } from 'lucide-vue-next';
import { computed } from 'vue';

/**
 * The centred hero of the original landing design: badge, title, one paragraph and
 * two buttons, four true promises, then a line of real totals (MCQs, past papers, chapters, pictures).
 */
const props = defineProps<{ demoSlug: string | null; stats?: LandingStats | null; samplesHref?: string | null }>();
const copy = landingCopy.hero;
/** One icon per promise, in the order of landing-copy.json (Stripe, when access opens, any device). */
const trustIcons = [Lock, Zap, Smartphone];

/** Real totals, shown only once there is something to show (no invented numbers). */
const figures = computed(() =>
    props.stats
        ? [
              { value: props.stats.questions, label: landingCopy.stats.questions },
              { value: props.stats.papers, label: landingCopy.stats.papers },
              { value: props.stats.sets ?? 0, label: landingCopy.stats.sets },
              { value: props.stats.chapters, label: landingCopy.stats.chapters },
              { value: props.stats.images, label: landingCopy.stats.images },
          ].filter((figure) => figure.value > 0)
        : [],
);
/** 10,636 → "10600+"; small numbers stay exact. */
function rounded(value: number): string {
    return value >= 100 ? Math.floor(value / 50) * 50 + '+' : String(value);
}
</script>
<template>
    <section class="relative isolate overflow-hidden bg-gradient-to-b from-light-teal via-surface to-surface">
        <HeroArt />
        <div class="relative mx-auto w-full max-w-[1280px] px-5 pb-8 pt-12 text-center md:px-8 md:pb-10 md:pt-16">
            <p
                class="inline-flex items-center rounded-full border border-amber bg-white px-4 py-2 text-xs font-semibold tracking-wide text-dark-teal shadow-sm sm:text-sm"
            >
                {{ copy.badge }}
            </p>
            <h1 class="mx-auto mt-8 max-w-4xl text-4xl font-bold leading-[1.08] tracking-tight text-ink sm:text-[44px] lg:text-[56px]">
                {{ copy.title }}
            </h1>
            <p class="mx-auto mt-6 max-w-[620px] text-base leading-relaxed text-muted-strong sm:text-lg">{{ copy.body }}</p>
            <div class="mt-10 flex flex-wrap items-center justify-center gap-4">
                <a href="#subjects" class="mw-btn mw-btn-primary mw-btn-lg">{{ copy.primary }}</a>
                <a
                    v-if="demoSlug"
                    :href="'/exams/' + demoSlug + '/demo'"
                    class="inline-flex min-h-[48px] items-center justify-center rounded-control border border-border bg-white px-7 py-3 text-base font-semibold text-ink shadow-sm transition hover:border-amber hover:text-[#d9620b] focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2"
                >
                    {{ copy.secondary }}
                </a>
            </div>
            <p v-if="samplesHref" class="mt-4 text-sm text-muted-strong">
                Or
                <a :href="samplesHref" class="font-semibold text-dark-teal underline-offset-4 hover:underline"
                    >read free sample questions with answers</a
                >, no account needed.
            </p>
            <ul class="mx-auto mt-8 flex max-w-3xl flex-wrap items-center justify-center gap-x-6 gap-y-3 text-sm font-medium text-muted-strong">
                <li v-for="(promise, index) in copy.trust" :key="promise" class="inline-flex items-center gap-2">
                    <component :is="trustIcons[index] ?? CheckCircle2" class="size-4 shrink-0 text-teal" aria-hidden="true" />
                    {{ promise }}
                </li>
            </ul>
        </div>

        <!-- Real totals of what a subscriber gets today. -->
        <div v-if="figures.length" class="mx-auto w-full max-w-[1280px] px-5 pb-6 md:px-8 md:pb-8">
            <!-- The brand's blue gradient (as on the closing banner), white figures, in light and dark mode. -->
            <dl
                class="mw-stats-band grid overflow-hidden rounded-2xl text-white shadow-lg"
                :class="['grid-cols-1', 'grid-cols-2', 'grid-cols-3', 'grid-cols-2 md:grid-cols-4', 'grid-cols-2 md:grid-cols-5'][figures.length - 1]"
            >
                <div
                    v-for="(figure, index) in figures"
                    :key="figure.label"
                    class="flex flex-col-reverse px-5 py-6 text-center"
                    :class="index > 0 ? 'md:border-l md:border-white/15' : ''"
                >
                    <dt class="mt-1 text-xs font-medium text-white/80 sm:text-sm">{{ figure.label }}</dt>
                    <dd class="font-heading text-2xl font-bold tabular-nums text-white sm:text-3xl">{{ rounded(figure.value) }}</dd>
                </div>
            </dl>
        </div>
    </section>
</template>
