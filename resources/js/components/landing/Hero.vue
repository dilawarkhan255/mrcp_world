<script setup lang="ts">
import { landingCopy } from '@/content/landing';
import type { LandingShowcase, LandingStats } from '@/types/landing';
import { ArrowRight, CheckCircle2, Lock, Smartphone, Zap } from 'lucide-vue-next';
import { computed } from 'vue';

/**
 * The hero: badge, title, one paragraph, two buttons and four true promises; beside it a
 * real MCQ of the free demo (picture and options, never the answer); then a line of real
 * totals (MCQs, past papers, chapters, pictures). Without a demo MCQ with a picture the
 * hero stays centred as before.
 */
const props = defineProps<{ demoSlug: string | null; stats?: LandingStats | null; showcase?: LandingShowcase | null }>();
const copy = landingCopy.hero;
const trustIcons = [Lock, Zap, Smartphone, CheckCircle2];

/** Real totals, shown only once there is something to show (no invented numbers). */
const figures = computed(() =>
    props.stats
        ? [
              { value: props.stats.questions, label: landingCopy.stats.questions },
              { value: props.stats.papers, label: landingCopy.stats.papers },
              { value: props.stats.chapters, label: landingCopy.stats.chapters },
              { value: props.stats.images, label: landingCopy.stats.images },
          ].filter((figure) => figure.value > 0)
        : [],
);
/** 10,636 → "10600+"; small numbers stay exact. */
function rounded(value: number): string {
    return value >= 100 ? Math.floor(value / 50) * 50 + '+' : String(value);
}
const demoHref = computed(() => (props.showcase ? '/exams/' + props.showcase.slug + '/demo' : null));
</script>
<template>
    <section class="mw-hero relative overflow-hidden bg-gradient-to-b from-light-teal via-surface to-surface">
        <div class="mw-hero-glow pointer-events-none absolute inset-0" aria-hidden="true" />
        <div
            class="relative mx-auto grid w-full max-w-[1280px] items-center gap-12 px-5 pb-8 pt-12 md:px-8 md:pb-12 md:pt-16"
            :class="showcase ? 'lg:grid-cols-[1.05fr_0.95fr]' : ''"
        >
            <div :class="showcase ? 'text-center lg:text-left' : 'text-center'">
                <p
                    class="inline-flex items-center rounded-full border border-amber bg-white px-4 py-2 text-xs font-semibold tracking-wide text-dark-teal shadow-sm sm:text-sm"
                >
                    {{ copy.badge }}
                </p>
                <h1
                    class="mt-8 text-4xl font-bold leading-[1.08] tracking-tight text-ink sm:text-[44px] lg:text-[54px]"
                    :class="showcase ? 'mx-auto max-w-4xl lg:mx-0' : 'mx-auto max-w-4xl'"
                >
                    {{ copy.title }}
                </h1>
                <p
                    class="mt-6 max-w-[620px] text-base leading-relaxed text-muted-strong sm:text-lg"
                    :class="showcase ? 'mx-auto lg:mx-0' : 'mx-auto'"
                >
                    {{ copy.body }}
                </p>
                <div class="mt-10 flex flex-wrap items-center gap-4" :class="showcase ? 'justify-center lg:justify-start' : 'justify-center'">
                    <a href="#subjects" class="mw-btn mw-btn-primary mw-btn-lg">{{ copy.primary }}</a>
                    <a
                        v-if="demoSlug"
                        :href="'/exams/' + demoSlug + '/demo'"
                        class="inline-flex min-h-[48px] items-center justify-center rounded-control border border-border bg-white px-7 py-3 text-base font-semibold text-ink shadow-sm transition hover:border-amber hover:text-[#d9620b] focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2"
                    >
                        {{ copy.secondary }}
                    </a>
                </div>
                <ul
                    class="mt-8 grid max-w-[620px] grid-cols-1 gap-x-6 gap-y-2.5 text-left text-sm text-muted-strong sm:grid-cols-2"
                    :class="showcase ? 'mx-auto lg:mx-0' : 'mx-auto'"
                >
                    <li v-for="(promise, index) in copy.trust" :key="promise" class="flex items-center gap-2">
                        <component :is="trustIcons[index % trustIcons.length]" class="size-4 shrink-0 text-teal" aria-hidden="true" />{{ promise }}
                    </li>
                </ul>
            </div>

            <!-- A real MCQ of the free demo: the stem's first paragraph, its picture and the options; the answer stays in the demo. -->
            <div v-if="showcase && demoHref" class="relative mx-auto w-full max-w-[560px]">
                <div class="mw-hero-card-glow absolute -inset-3 hidden rounded-[28px] opacity-70 blur-2xl sm:block" aria-hidden="true" />
                <article class="mw-keep-white relative overflow-hidden rounded-[22px] border bg-white text-left text-ink shadow-xl">
                    <div class="mw-hero-rainbow h-1" aria-hidden="true" />
                    <div class="p-5 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-[11px] font-semibold uppercase tracking-widest text-dark-teal">{{ copy.showcase.eyebrow }}</p>
                            <p class="flex gap-1.5 text-[11px] font-semibold">
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-700">{{ showcase.exam }}</span>
                                <span v-if="showcase.subject" class="rounded-full bg-sky-50 px-2 py-0.5 text-sky-800">{{ showcase.subject }}</span>
                            </p>
                        </div>
                        <p class="mt-3 text-[15px] leading-relaxed text-slate-800">{{ showcase.text }}</p>
                        <div v-if="showcase.image" class="mw-keep-white mt-4 overflow-hidden rounded-xl border bg-white">
                            <img
                                :src="showcase.image"
                                alt="Picture shown with the question"
                                class="block max-h-52 w-full object-contain"
                                loading="eager"
                            />
                        </div>
                        <ol class="mt-4 space-y-2">
                            <li v-for="(option, key) in showcase.options" :key="key">
                                <a
                                    :href="demoHref"
                                    class="mw-keep-white flex items-start gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 transition hover:border-sky-400 hover:bg-sky-50"
                                >
                                    <span
                                        class="flex size-6 shrink-0 items-center justify-center rounded-md border border-slate-300 bg-slate-50 text-xs font-bold text-slate-700"
                                        >{{ key }}</span
                                    >
                                    <span class="min-w-0 pt-0.5">{{ option }}</span>
                                </a>
                            </li>
                        </ol>
                        <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
                            <p class="text-xs text-slate-500">{{ copy.showcase.note }}</p>
                            <a :href="demoHref" class="mw-btn mw-btn-primary"
                                >{{ copy.showcase.cta }}<ArrowRight class="size-4" aria-hidden="true"
                            /></a>
                        </div>
                    </div>
                </article>
            </div>
        </div>

        <!-- Real totals of what a subscriber gets today. -->
        <div v-if="figures.length" class="relative mx-auto w-full max-w-[1280px] px-5 pb-6 md:px-8 md:pb-8">
            <!-- The brand's blue gradient (as on the closing banner), white figures, in light and dark mode. -->
            <dl
                class="mw-stats-band grid overflow-hidden rounded-2xl text-white shadow-lg"
                :class="figures.length === 1 ? 'grid-cols-1' : figures.length === 3 ? 'grid-cols-3' : 'grid-cols-2 md:grid-cols-4'"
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

<style scoped>
.mw-hero-glow {
    background:
        radial-gradient(42% 50% at 85% 20%, rgb(30 111 217 / 0.12) 0%, transparent 70%),
        radial-gradient(35% 45% at 10% 10%, rgb(242 140 40 / 0.1) 0%, transparent 70%);
}
.mw-hero-card-glow {
    background: var(--logo-gradient);
}
.mw-hero-rainbow {
    background: var(--logo-gradient);
}
</style>
