<script setup lang="ts">
import RichText from '@/components/practice/RichText.vue';
import { landingCopy } from '@/content/landing';
import type { LandingSample } from '@/types/landing';
import { ArrowRight, BookMarked, Check } from 'lucide-vue-next';

/**
 * A real sample (or, as a fallback, free-demo) MCQ with its correct answer and the start of its explanation
 * (LandingController::sample), so a visitor sees the quality before signing up.
 */
defineProps<{ sample: LandingSample }>();
const copy = landingCopy.sample;
</script>
<template>
    <section id="sample" class="scroll-mt-24 border-y border-border/60 bg-white py-12 md:py-16">
        <div class="mx-auto w-full max-w-[1280px] px-5 md:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-xs font-semibold uppercase tracking-widest text-dark-teal">
                    {{ sample.source === 'sample' ? copy.eyebrowSample : copy.eyebrow }}
                </p>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-ink sm:text-4xl">{{ copy.heading }}</h2>
            </div>

            <div class="mt-10 grid overflow-hidden rounded-2xl border bg-white shadow-lg lg:grid-cols-2">
                <!-- The question with its options, the correct one marked. -->
                <div class="p-6 sm:p-8">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <span class="rounded-full bg-light-teal px-3 py-1 text-dark-teal">{{ sample.exam }}</span>
                        <span v-if="sample.subject" class="rounded-full border px-3 py-1 text-muted-strong">{{ sample.subject }}</span>
                    </div>
                    <div class="mt-5 text-[15px] leading-relaxed text-ink">
                        <RichText :html="sample.body_html" variant="stem" />
                    </div>
                    <ul class="mt-5 space-y-2" :aria-label="copy.question">
                        <li
                            v-for="(text, key) in sample.options"
                            :key="key"
                            class="flex items-start gap-3 rounded-xl border px-3.5 py-2.5 text-sm"
                            :class="key === sample.correct_option ? 'mw-state-correct font-medium' : 'text-muted-strong'"
                        >
                            <span
                                class="flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                                :class="key === sample.correct_option ? 'bg-success text-white' : 'bg-surface text-ink'"
                            >
                                <Check v-if="key === sample.correct_option" class="size-3.5" stroke-width="3" :aria-label="copy.answer" />
                                <template v-else>{{ key }}</template>
                            </span>
                            <span class="pt-0.5">{{ text }}</span>
                        </li>
                    </ul>
                </div>

                <!-- The start of the explanation and its references. -->
                <div class="bg-surface/60 flex flex-col border-t p-6 sm:p-8 lg:border-l lg:border-t-0">
                    <p class="text-xs font-semibold uppercase tracking-widest text-muted-soft">{{ copy.explanation }}</p>
                    <!-- A long explanation fades out at the bottom (a mask, so it works in light and dark). -->
                    <div
                        class="mt-3 flex-1 text-[15px] text-ink"
                        :class="
                            sample.more
                                ? 'max-h-[380px] overflow-hidden [mask-image:linear-gradient(to_bottom,black_70%,transparent)] lg:max-h-[540px]'
                                : ''
                        "
                    >
                        <RichText :html="sample.explanation_html" variant="reading" />
                    </div>
                    <p v-if="sample.more && sample.samples" class="mt-2 text-xs italic text-muted-soft">{{ copy.continued }}</p>

                    <div v-if="sample.references.length" class="mt-5">
                        <p class="text-xs font-semibold uppercase tracking-widest text-muted-soft">{{ copy.references }}</p>
                        <ul class="mt-2 space-y-1.5">
                            <li v-for="reference in sample.references" :key="reference.title" class="flex items-start gap-2 text-sm text-ink">
                                <BookMarked class="mt-0.5 size-4 shrink-0 text-teal" aria-hidden="true" />
                                <span>
                                    <span
                                        v-if="reference.source !== 'Other'"
                                        class="mr-1.5 rounded bg-dark-teal px-1.5 py-0.5 text-[10px] font-bold uppercase text-white"
                                        >{{ reference.source }}</span
                                    >{{ reference.title }}
                                </span>
                            </li>
                        </ul>
                    </div>

                    <a :href="sample.samples ?? '/exams/' + sample.slug + '/demo'" class="mw-btn mw-btn-primary mt-6 gap-2 self-start">
                        {{ sample.samples ? copy.cta : copy.ctaDemo }}
                        <ArrowRight class="size-4" aria-hidden="true" />
                    </a>
                </div>
            </div>
        </div>
    </section>
</template>
