<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Gauge } from 'lucide-vue-next';
import { computed } from 'vue';

export interface Readiness {
    ready: boolean;
    score: number | null;
    band: string | null;
    answered: number;
    needed: number;
    subjects: { id: number; name: string; slug: string; total: number; answered: number; accuracy: number | null; score: number }[];
}

/**
 * Exam readiness (App\Services\ReadinessService): a score ring, its band and the weakest subjects.
 * `full` lists every subject with its own score (Performance page).
 */
const props = defineProps<{ readiness: Readiness; full?: boolean }>();

const circumference = 2 * Math.PI * 42;
const dash = computed(() => ((props.readiness.score ?? 0) / 100) * circumference);
const tone = computed(() => {
    const score = props.readiness.score ?? 0;
    if (score >= 75) return 'text-success';
    if (score >= 40) return 'text-primary';
    return 'text-warning';
});
const shown = computed(() => (props.full ? props.readiness.subjects : props.readiness.subjects.slice(0, 3)));
const progress = computed(() => Math.min(100, Math.round((props.readiness.answered / Math.max(1, props.readiness.needed)) * 100)));
</script>

<template>
    <section class="mw-readiness rounded-xl border bg-card p-5 shadow-sm" aria-labelledby="readiness-title">
        <div class="flex items-center justify-between gap-3">
            <h2 id="readiness-title" class="flex items-center gap-2 text-sm font-semibold">
                <Gauge class="size-4 text-primary" aria-hidden="true" />Exam readiness
            </h2>
            <Link v-if="!full" href="/questions/performance" class="text-xs font-semibold text-primary hover:underline">Details</Link>
        </div>

        <template v-if="readiness.ready">
            <div class="mw-readiness-head mt-4">
                <div class="relative size-28 shrink-0">
                    <svg viewBox="0 0 100 100" class="size-full -rotate-90" aria-hidden="true">
                        <circle cx="50" cy="50" r="42" fill="none" stroke="currentColor" stroke-width="9" class="text-muted" />
                        <circle
                            cx="50"
                            cy="50"
                            r="42"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="9"
                            stroke-linecap="round"
                            :stroke-dasharray="`${dash} ${circumference}`"
                            :class="tone"
                        />
                    </svg>
                    <p class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-3xl font-bold tabular-nums leading-none">{{ readiness.score }}</span>
                        <span class="text-[11px] text-muted-foreground">out of 100</span>
                    </p>
                </div>
                <div class="min-w-0">
                    <p class="text-lg font-semibold" :class="tone">{{ readiness.band }}</p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        How much of the bank you have covered, and how well, with each subject weighted by its size.
                    </p>
                </div>
            </div>

            <div class="mt-5">
                <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">
                    {{ full ? 'By subject, weakest first' : 'Work on next' }}
                </p>
                <ul class="mt-2 space-y-2.5">
                    <li v-for="subject in shown" :key="subject.id">
                        <Link :href="'/questions/subjects/' + subject.slug" class="group block">
                            <span class="flex items-center justify-between gap-3 text-sm">
                                <span class="truncate font-medium group-hover:text-primary">{{ subject.name }}</span>
                                <span class="shrink-0 text-xs tabular-nums text-muted-foreground"
                                    >{{ subject.accuracy === null ? 'not started' : subject.accuracy + '% correct' }} · {{ subject.answered }}/{{
                                        subject.total
                                    }}</span
                                >
                            </span>
                            <span class="mt-1 block h-1.5 overflow-hidden rounded-full bg-muted">
                                <span class="block h-full rounded-full bg-primary" :style="{ width: subject.score + '%' }" />
                            </span>
                        </Link>
                    </li>
                </ul>
            </div>
            <p class="mt-4 text-xs text-muted-foreground">
                A guide to your revision, not a prediction of your exam result. A subject counts fully once you have answered 40 of its MCQs (or all
                of a smaller one). Only your first answer to each MCQ counts.
            </p>
        </template>

        <div v-else class="mt-4">
            <p class="text-sm text-muted-foreground">
                Answer {{ readiness.needed }} MCQs to see your readiness score and the subjects to work on next.
            </p>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-muted">
                <div class="h-full rounded-full bg-primary" :style="{ width: progress + '%' }" />
            </div>
            <p class="mt-1.5 text-xs tabular-nums text-muted-foreground">{{ readiness.answered }} of {{ readiness.needed }} answered</p>
            <Link href="/questions/bank" class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-primary hover:underline"
                >Start practising<ArrowRight class="size-4" aria-hidden="true"
            /></Link>
        </div>
    </section>
</template>
