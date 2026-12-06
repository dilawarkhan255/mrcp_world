<script setup lang="ts">
import { landingCopy } from '@/content/landing';
import type { LandingStats } from '@/types/landing';
import { BookOpen, Check, CheckCircle2, FileText, Image as ImageIcon, Lightbulb } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{ demoSlug: string | null; stats?: LandingStats | null }>();
const copy = landingCopy.hero;
const preview = landingCopy.preview;
const resourceIcons = [BookOpen, ImageIcon, FileText];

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
function rounded(value: number): string {
    return value >= 100 ? Math.floor(value / 50) * 50 + '+' : String(value);
}
</script>
<template>
    <section class="relative overflow-hidden bg-gradient-to-b from-light-teal via-surface to-surface">
        <!-- Soft brand glow behind the preview. -->
        <div
            class="pointer-events-none absolute -right-40 top-10 hidden size-[640px] rounded-full opacity-40 blur-3xl lg:block"
            style="background: radial-gradient(circle, var(--tint-teal-bg), transparent 65%)"
            aria-hidden="true"
        ></div>
        <div class="relative mx-auto grid w-full max-w-[1280px] items-center gap-12 px-5 py-14 md:px-8 md:py-20 lg:grid-cols-[1.05fr_1fr] lg:gap-14">
            <div class="text-center lg:text-left">
                <p
                    class="inline-flex items-center rounded-full border border-amber bg-white px-4 py-2 text-xs font-semibold tracking-wide text-dark-teal shadow-sm sm:text-sm"
                >
                    {{ copy.badge }}
                </p>
                <h1 class="mt-7 text-4xl font-bold leading-[1.08] tracking-tight text-ink sm:text-[44px] lg:text-[54px]">
                    {{ copy.title }}
                </h1>
                <p class="mx-auto mt-6 max-w-[600px] text-base leading-relaxed text-muted-strong sm:text-lg lg:mx-0">{{ copy.body }}</p>
                <ul class="mx-auto mt-6 grid max-w-[600px] gap-2 text-left text-sm text-ink sm:text-[15px] lg:mx-0">
                    <li v-for="point in copy.points" :key="point" class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-light-teal text-dark-teal"
                            ><Check class="size-3.5" aria-hidden="true"
                        /></span>
                        {{ point }}
                    </li>
                </ul>
                <div class="mt-9 flex flex-wrap items-center justify-center gap-4 lg:justify-start">
                    <a
                        href="#exams"
                        class="inline-flex min-h-[48px] items-center justify-center rounded-control bg-primary px-7 py-3 text-base font-semibold text-primary-foreground shadow-md transition hover:-translate-y-0.5 hover:shadow-lg focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2"
                    >
                        {{ copy.primary }}
                    </a>
                    <a
                        v-if="demoSlug"
                        :href="'/exams/' + demoSlug + '/demo'"
                        class="inline-flex min-h-[48px] items-center justify-center rounded-control border border-border bg-white px-7 py-3 text-base font-semibold text-ink shadow-sm transition hover:border-amber hover:text-[#d9620b] focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2"
                    >
                        {{ copy.secondary }}
                    </a>
                </div>
            </div>

            <!-- A sample of the real practice screen: question, answered options, explanation and resources. -->
            <figure class="relative mx-auto w-full max-w-[560px]" :aria-label="preview.label">
                <div class="rounded-2xl border bg-white p-5 shadow-[0_24px_60px_-20px_rgba(11,42,111,0.35)] sm:p-6">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="rounded-full bg-light-teal px-2.5 py-1 font-semibold text-dark-teal">{{ preview.label }}</span>
                        <span class="rounded-full bg-secondary px-2.5 py-1 font-medium text-secondary-foreground">{{ preview.subject }}</span>
                    </div>
                    <p class="mt-4 font-serif text-[15px] leading-[1.65] text-ink sm:text-base">{{ preview.stem }}</p>
                    <ul class="mt-4 space-y-2">
                        <li
                            v-for="option in preview.options"
                            :key="option.key"
                            class="flex items-center gap-3 rounded-lg border px-3.5 py-2.5 text-sm"
                            :class="option.key === preview.correct ? 'border-green-600 bg-green-50 font-medium text-ink' : 'text-muted-strong'"
                        >
                            <span class="font-semibold">{{ option.key }}.</span><span class="flex-1">{{ option.text }}</span>
                            <CheckCircle2 v-if="option.key === preview.correct" class="size-4 text-green-600" aria-hidden="true" />
                        </li>
                    </ul>
                    <div class="mt-4 border-t pt-4">
                        <p class="border-l-4 border-green-700 pl-2.5 font-serif text-[15px] font-semibold text-green-700">{{ preview.heading }}</p>
                        <p class="mt-2 text-[13.5px] leading-relaxed text-ink">{{ preview.explanation }}</p>
                    </div>
                    <!-- The resources that open after the answer: textbook, atlas and guidance. -->
                    <div class="mt-4 rounded-xl bg-surface p-3" aria-hidden="true">
                        <p class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-muted-soft">
                            <Lightbulb class="size-3.5 text-amber" />Resources for this MCQ
                        </p>
                        <ul class="mt-2 flex flex-wrap gap-2">
                            <li
                                v-for="(resource, index) in preview.resources"
                                :key="resource"
                                class="inline-flex items-center gap-1.5 rounded-full border bg-white px-2.5 py-1 text-xs text-ink"
                            >
                                <component :is="resourceIcons[index]" class="size-3.5 shrink-0 text-dark-teal" />{{ resource }}
                            </li>
                        </ul>
                    </div>
                </div>
            </figure>
        </div>

        <!-- Real totals of what a subscriber gets today. -->
        <div v-if="figures.length" class="relative mx-auto w-full max-w-[1280px] px-5 pb-14 md:px-8">
            <dl
                class="grid gap-px overflow-hidden rounded-2xl border bg-border shadow-sm"
                :class="figures.length === 1 ? 'grid-cols-1' : figures.length === 3 ? 'grid-cols-3' : 'grid-cols-2 md:grid-cols-4'"
            >
                <div v-for="figure in figures" :key="figure.label" class="flex flex-col-reverse bg-white px-5 py-5 text-center">
                    <dt class="mt-1 text-xs font-medium text-muted-soft sm:text-sm">{{ figure.label }}</dt>
                    <dd class="font-heading text-2xl font-bold tabular-nums text-ink sm:text-3xl">{{ rounded(figure.value) }}</dd>
                </div>
            </dl>
        </div>
    </section>
</template>
