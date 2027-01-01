<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import MockRulesDialog from '@/components/practice/MockRulesDialog.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import type { FullExamPaper, FullExamResult } from '@/types/practice';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Award, ShieldAlert } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/**
 * The full exam (Paper 1 + Paper 2): each paper's state, starting the next paper after a break, and the
 * result as papers close. Scores are percentages of the questions, never an official MRCP(UK) score.
 */
const props = defineProps<{
    exam: { id: number; name: string };
    fullExam: FullExamResult;
}>();
const start = useForm<{ paper?: number; agree: boolean }>({ agree: false });
/** The paper waiting for the student to agree to the strict exam rules. */
const rulesFor = ref<number | null>(null);
const rulesOpen = computed({ get: () => rulesFor.value !== null, set: (open: boolean) => void (open || (rulesFor.value = null)) });
const review = useForm({});
const base = computed(() => '/questions/mocks/full/' + props.fullExam.id);
/** The paper the student can start now: the first waiting one whose papers before it are closed. */
const nextPaper = computed<FullExamPaper | null>(() => {
    for (const paper of props.fullExam.papers) {
        if (paper.status === 'running') return null;
        if (paper.status === 'waiting') return paper;
    }
    return null;
});
const closedCount = computed(() => props.fullExam.papers.filter((paper) => paper.status === 'closed').length);
function startPaper(paper: number) {
    rulesFor.value = paper;
}
function agreeAndStart() {
    if (rulesFor.value === null) return;
    start.agree = true;
    start.post(base.value + '/start/' + rulesFor.value, { onSuccess: () => (rulesFor.value = null) });
}
function reviewWrong() {
    review.post(base.value + '/review');
}
function hours(minutes: number): string {
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;
    if (h && !m) return h + ' h';
    return (h ? h + ' h ' : '') + m + ' min';
}
</script>
<template>
    <Head title="Full exam" />
    <AppLayout
        :breadcrumbs="[
            { title: 'Mock exams', href: '/questions/mocks' },
            { title: 'Full exam', href: base },
        ]"
    >
        <div class="mx-auto w-full max-w-7xl space-y-6 p-5 md:p-8 lg:p-10">
            <div class="mw-page-hero">
                <p class="text-sm font-semibold text-primary">{{ exam.name }}</p>
                <h1 class="mw-page-title mt-2">Full exam</h1>
                <p class="mt-3 text-sm text-muted-foreground">
                    {{ fullExam.papers.length }} papers, each with its own timer. Take a break between them: the next paper's timer starts only when
                    you start it.
                </p>
            </div>

            <section class="grid gap-4 md:grid-cols-2">
                <article v-for="paper in fullExam.papers" :key="paper.id" class="mw-logo-left rounded-xl border bg-card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="font-semibold">Paper {{ paper.paper }}</h2>
                        <span class="mw-meta" :class="paper.failed ? 'font-semibold text-danger-foreground' : ''">{{
                            paper.failed
                                ? 'Failed'
                                : paper.status === 'closed'
                                  ? 'Finished'
                                  : paper.status === 'running'
                                    ? 'In progress'
                                    : 'Not started'
                        }}</span>
                    </div>
                    <p class="mt-2 text-sm text-muted-foreground">
                        {{ paper.total_questions }} questions · {{ hours(paper.minutes_allowed) }}
                        <template v-if="paper.status !== 'waiting'"> · {{ paper.answered_count }} answered</template>
                    </p>
                    <p v-if="paper.percent !== null" class="mt-3 text-2xl font-semibold tabular-nums">
                        {{ paper.percent }}%
                        <span class="text-sm font-normal text-muted-foreground"
                            >{{ paper.correct_count }} of {{ paper.total_questions }} correct · {{ hours(paper.minutes_used ?? 0) }} used</span
                        >
                    </p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <Link
                            v-if="paper.status === 'running'"
                            :href="'/questions/mocks/' + paper.id"
                            class="rounded-lg bg-primary px-4 py-2 text-sm text-primary-foreground"
                            >Continue Paper {{ paper.paper }}</Link
                        >
                        <Button
                            v-else-if="nextPaper && nextPaper.id === paper.id && !fullExam.failed"
                            :disabled="start.processing"
                            @click="startPaper(paper.paper)"
                            >Start Paper {{ paper.paper }}</Button
                        >
                        <Link
                            v-else-if="paper.status === 'closed'"
                            :href="'/questions/mocks/' + paper.id + '?position=1'"
                            class="mw-gradient-border rounded-lg px-4 py-2 text-sm"
                            ><span class="font-medium text-primary">Review Paper {{ paper.paper }}</span></Link
                        >
                    </div>
                    <p v-if="nextPaper && nextPaper.id === paper.id && paper.paper > 1" class="mt-3 text-xs text-muted-foreground">
                        The {{ hours(paper.minutes_allowed) }} timer starts when you press Start.
                    </p>
                </article>
            </section>
            <InputError :message="start.errors.paper" />
            <MockRulesDialog
                v-model:open="rulesOpen"
                :title="'Paper ' + (rulesFor ?? '')"
                :processing="start.processing"
                :error="start.errors.agree || start.errors.paper"
                @start="agreeAndStart"
            />
            <section v-if="fullExam.failed" role="alert" class="rounded-xl border border-danger/40 bg-danger-soft p-5">
                <h2 class="flex items-center gap-2 text-lg font-bold text-danger-foreground">
                    <ShieldAlert class="size-5" aria-hidden="true" />Full exam failed: the exam screen was left
                </h2>
                <p class="mt-2 text-sm">
                    A paper failed in strict exam mode, so the full exam ended and earns no certificate. You can still review it.
                </p>
            </section>

            <section v-if="closedCount > 0" class="space-y-4 rounded-xl border bg-card p-5 md:p-6">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 class="mw-section-title">{{ fullExam.finished ? 'Your MRCP-style practice score' : 'Result so far' }}</h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{ fullExam.correct }} of {{ fullExam.total }} correct · {{ hours(fullExam.minutes) }} used
                            <template v-if="!fullExam.finished"> · finished papers only</template>
                        </p>
                    </div>
                    <p class="text-4xl font-semibold tabular-nums">{{ fullExam.percent }}%</p>
                </div>
                <p class="text-xs text-muted-foreground">
                    The percentage of questions you answered correctly. It is not an official MRCP(UK) score and not a pass mark.
                </p>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[22rem] text-sm">
                        <thead>
                            <tr class="border-b text-left text-muted-foreground">
                                <th class="py-2 pr-4 font-medium">Subject</th>
                                <th class="py-2 pr-4 text-right font-medium">Correct</th>
                                <th class="py-2 text-right font-medium">Score</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="subject in fullExam.subjects" :key="subject.name" class="border-b last:border-0">
                                <td class="py-2 pr-4">{{ subject.name }}</td>
                                <td class="py-2 pr-4 text-right tabular-nums">{{ subject.correct }} / {{ subject.total }}</td>
                                <td class="py-2 text-right font-medium tabular-nums">{{ subject.percent }}%</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a
                        v-if="fullExam.certificate"
                        :href="fullExam.certificate"
                        class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                        ><Award class="size-4" aria-hidden="true" />Download your certificate (PDF)</a
                    >
                    <Button v-if="fullExam.wrong_count" :disabled="review.processing" @click="reviewWrong"
                        >Review wrong answers ({{ fullExam.wrong_count }})</Button
                    >
                    <Link href="/questions/mocks" class="mw-gradient-border rounded-lg px-4 py-2 text-sm"
                        ><span class="font-medium text-primary">Back to mock exams</span></Link
                    >
                </div>
            </section>
        </div>
    </AppLayout>
</template>
