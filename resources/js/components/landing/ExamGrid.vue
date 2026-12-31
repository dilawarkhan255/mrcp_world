<script setup lang="ts">
import ExamArt from '@/components/landing/ExamArt.vue';
import { landingCopy } from '@/content/landing';
import type { LandingExam, LandingPlan, LandingPlanGroup } from '@/types/landing';
import { ArrowRight, BookOpen, FileText, Layers, PlayCircle } from 'lucide-vue-next';

/**
 * "Choose your exam": one card per exam with its real totals (MCQs, past paper MCQs, subjects),
 * a few of its subjects, the lowest real price of its Qbank, a demo and a sign-up button.
 */
const props = defineProps<{ exams: LandingExam[]; plans?: LandingPlanGroup[] }>();
const copy = landingCopy.exams;
const tints = ['teal', 'amber', 'indigo', 'plum'];
/** How many subject names a card shows before "+N more". */
const SUBJECTS_SHOWN = 4;

function tileStyle(index: number): Record<string, string> {
    const tint = tints[index % tints.length];
    return { backgroundColor: `var(--tint-${tint}-bg)`, color: `var(--tint-${tint}-fg)` };
}
/** The exam's name without "Qbank" ("MRCP 1 Qbank" → "MRCP 1"), shown in the coloured tile. */
function badge(exam: LandingExam): string {
    return exam.name.replace(/\s*qbank\s*/gi, ' ').trim() || exam.name;
}
/** MRCP Part 2 gets the blood film, every other exam the ECG strip. */
function art(exam: LandingExam): 'ecg' | 'film' {
    return exam.page === '/mrcp-part-2' ? 'film' : 'ecg';
}
/** Real totals only; a zero is left out rather than shown. */
function figures(exam: LandingExam): { icon: typeof Layers; value: number; label: string }[] {
    return [
        { icon: Layers, value: exam.question_count, label: copy.mcqs },
        { icon: FileText, value: exam.paper_question_count ?? 0, label: copy.papers },
        { icon: BookOpen, value: exam.subject_count ?? 0, label: copy.subjects },
    ].filter((figure) => figure.value > 0);
}
/** 10,636 → "10,600+"; small numbers stay exact. */
function rounded(value: number): string {
    return value >= 100 ? (Math.floor(value / 50) * 50).toLocaleString('en-GB') + '+' : String(value);
}
/** The cheapest real plan of the Qbank that holds this exam, if it is on sale. */
function cheapest(exam: LandingExam): LandingPlan | null {
    const group = (props.plans ?? []).find((g) => g.exams.includes(exam.name));
    if (!group?.plans.length) return null;
    return [...group.plans].sort((a, b) => Number(a.amount.replace(/,/g, '')) - Number(b.amount.replace(/,/g, '')))[0];
}
</script>
<template>
    <section id="subjects" class="scroll-mt-24 bg-surface">
        <div class="mx-auto w-full max-w-[1280px] px-5 pb-12 pt-6 md:px-8 md:pb-16 md:pt-10">
            <div class="mx-auto max-w-2xl text-center">
                <h2 class="text-3xl font-bold tracking-tight text-ink sm:text-4xl">{{ copy.heading }}</h2>
                <p class="mt-3 text-muted-strong">{{ copy.intro }}</p>
            </div>
            <p v-if="!props.exams.length" class="mt-10 rounded-card border border-dashed bg-white p-10 text-center text-muted-soft">
                {{ copy.empty }}
            </p>
            <div
                v-else
                class="mx-auto mt-10 grid grid-cols-1 gap-6"
                :class="props.exams.length === 2 ? 'max-w-5xl md:grid-cols-2' : 'sm:grid-cols-2 lg:grid-cols-3'"
            >
                <article
                    v-for="(exam, index) in props.exams"
                    :key="exam.id"
                    class="group relative flex h-full flex-col overflow-hidden rounded-2xl border bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg"
                >
                    <!-- The logo gradient as a thin top edge, then a drawn picture of the exam's world. -->
                    <span class="mw-stats-band absolute inset-x-0 top-0 z-10 h-1.5" aria-hidden="true"></span>
                    <div class="h-28 overflow-hidden border-b sm:h-32">
                        <ExamArt :kind="art(exam)" />
                    </div>
                    <div class="flex flex-1 flex-col p-6 sm:p-7">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-center gap-4">
                                <span
                                    class="inline-flex h-12 items-center justify-center whitespace-nowrap rounded-xl px-4 font-heading text-sm font-bold"
                                    :style="tileStyle(index)"
                                    aria-hidden="true"
                                    >{{ badge(exam) }}</span
                                >
                                <h3 class="font-heading text-xl font-semibold text-ink">{{ exam.name }}</h3>
                            </div>
                            <p v-if="cheapest(exam)" class="shrink-0 text-right leading-tight">
                                <span class="block text-xs font-medium text-muted-soft">{{ copy.from }}</span>
                                <span class="font-heading text-xl font-bold text-ink">{{ cheapest(exam)!.price }}</span>
                                <span v-if="cheapest(exam)!.duration" class="block text-xs text-muted-soft">/ {{ cheapest(exam)!.duration }}</span>
                            </p>
                        </div>

                        <dl
                            v-if="figures(exam).length"
                            class="mt-6 grid gap-2 rounded-xl bg-surface p-3"
                            :class="['grid-cols-1', 'grid-cols-2', 'grid-cols-3', 'grid-cols-2 sm:grid-cols-4'][figures(exam).length - 1]"
                        >
                            <div
                                v-for="figure in figures(exam)"
                                :key="figure.label"
                                class="flex flex-col-reverse items-center justify-end px-1 text-center"
                            >
                                <dt class="mt-0.5 text-[11px] font-medium uppercase tracking-wide text-muted-soft sm:text-xs">{{ figure.label }}</dt>
                                <dd class="inline-flex items-center gap-1.5 font-heading text-lg font-bold tabular-nums text-ink sm:text-xl">
                                    <component :is="figure.icon" class="hidden size-4 text-teal sm:block" aria-hidden="true" />
                                    {{ rounded(figure.value) }}
                                </dd>
                            </div>
                        </dl>

                        <div v-if="exam.subjects?.length" class="mt-5 flex-1">
                            <p class="text-xs font-semibold uppercase tracking-wide text-muted-soft">{{ copy.includes }}</p>
                            <ul class="mt-2 flex min-h-[4.25rem] flex-wrap content-start gap-2">
                                <li
                                    v-for="subject in exam.subjects.slice(0, SUBJECTS_SHOWN)"
                                    :key="subject"
                                    class="rounded-full border bg-white px-3 py-1 text-xs font-medium text-muted-strong"
                                >
                                    {{ subject }}
                                </li>
                                <li
                                    v-if="exam.subjects.length > SUBJECTS_SHOWN"
                                    class="rounded-full bg-light-teal px-3 py-1 text-xs font-semibold text-dark-teal"
                                >
                                    {{ copy.more(exam.subjects.length - SUBJECTS_SHOWN) }}
                                </li>
                            </ul>
                        </div>
                        <div v-else class="flex-1"></div>

                        <div class="mt-7 grid grid-cols-2 gap-3">
                            <span
                                v-if="exam.demo_count === 0"
                                aria-disabled="true"
                                class="inline-flex min-h-[46px] cursor-not-allowed items-center justify-center gap-2 whitespace-nowrap rounded-control border border-dashed border-border bg-white px-4 text-sm font-semibold text-muted-soft"
                            >
                                <PlayCircle class="size-4" aria-hidden="true" />
                                {{ copy.demoSoon }}
                            </span>
                            <a
                                v-else
                                :href="'/exams/' + exam.slug + '/demo'"
                                class="inline-flex min-h-[46px] items-center justify-center gap-2 whitespace-nowrap rounded-control border border-border bg-white px-4 text-sm font-semibold text-ink transition hover:border-amber hover:text-[#d9620b] focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2"
                            >
                                <PlayCircle class="size-4" aria-hidden="true" />
                                {{ copy.demo }}
                            </a>
                            <a :href="'/register?exam=' + exam.slug" class="mw-btn mw-btn-primary min-h-[46px] gap-2 whitespace-nowrap">
                                {{ copy.signUp }}
                                <ArrowRight class="size-4 transition group-hover:translate-x-0.5" aria-hidden="true" />
                            </a>
                        </div>
                        <!-- Each link on its own line, so every card ends the same way. -->
                        <p class="mt-4 flex min-h-[3rem] flex-col items-center justify-start gap-1 text-sm font-semibold">
                            <a v-if="exam.samples" :href="exam.samples" class="text-teal hover:underline">Free sample questions</a>
                            <a v-if="exam.page" :href="exam.page" class="text-teal hover:underline"
                                >More about the {{ badge(exam) }} question bank →</a
                            >
                        </p>
                    </div>
                </article>
            </div>
        </div>
    </section>
</template>
