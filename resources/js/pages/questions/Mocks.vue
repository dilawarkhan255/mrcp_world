<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import MockRulesDialog from '@/components/practice/MockRulesDialog.vue';
import { Button } from '@/components/ui/button';
import YajraTable, { type YajraColumn } from '@/components/YajraTable.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { escapeHtml, openAction, progressColumn, startedColumn, statusColumn } from '@/lib/session-table';
import type { FullExamOffer, MockLimits, MockPreset } from '@/types/practice';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
const props = defineProps<{
    exam: { id: number; name: string };
    presets: MockPreset[];
    availableQuestions: number;
    limits: MockLimits;
    fullExam: FullExamOffer;
}>();
/** A full exam starts only when every paper can be full (the server checks it too). */
const fullNeeded = computed(() => props.fullExam.questions * props.fullExam.papers);
const canStartFull = computed(() => props.availableQuestions >= fullNeeded.value);
const fullForm = useForm<{ count?: number; agree: boolean }>({ agree: false });
const form = useForm<{ count: number; minutes: number; agree: boolean }>({ count: 20, minutes: 30, agree: false });
/** Every mock is strict: the rules dialog comes first, and "Agree and start" sends the start. */
const rules = ref<{ title: string; run: () => void } | null>(null);
const rulesOpen = computed({ get: () => rules.value !== null, set: (open: boolean) => void (open || (rules.value = null)) });
function startFull() {
    rules.value = {
        title: 'Full exam',
        run: () => {
            fullForm.agree = true;
            fullForm.post('/questions/mocks/full', { onSuccess: () => (rules.value = null) });
        },
    };
}
function start(count: number, minutes: number) {
    rules.value = {
        title: count + ' questions · ' + minutes + ' minutes',
        run: () => {
            form.count = count;
            form.minutes = minutes;
            form.agree = true;
            form.post('/questions/mocks', { onSuccess: () => (rules.value = null) });
        },
    };
}
const attemptColumns: YajraColumn[] = [
    {
        data: 'id',
        title: 'Mock',
        orderable: true,
        render: (value, row) =>
            (row.paper ? 'Full exam · Paper ' + escapeHtml(row.paper) : '#' + escapeHtml(value)) +
            '<span class="mt-1 block text-xs text-muted-foreground">' +
            (row.paper ? '#' + escapeHtml(value) + ' · ' : '') +
            escapeHtml(row.total_questions) +
            ' questions</span>',
    },
    startedColumn,
    progressColumn,
    {
        data: 'correct_count',
        title: 'Score',
        orderable: true,
        render: (value, row) =>
            value === null
                ? '<span class="text-muted-foreground">Shown when it ends</span>'
                : escapeHtml(value) +
                  ' / ' +
                  escapeHtml(row.total_questions) +
                  '<span class="mt-1 block text-xs text-muted-foreground">' +
                  escapeHtml(row.score) +
                  '%</span>',
    },
    { data: 'minutes', title: 'Time used', render: (value) => (value === null ? '—' : escapeHtml(value) + ' min') },
    statusColumn,
];
const attemptActions = [openAction(() => '/questions/mocks/')];
</script>
<template>
    <Head title="Mock exams" />
    <AppLayout :breadcrumbs="[{ title: 'Mock exams', href: '/questions/mocks' }]">
        <div class="mx-auto w-full max-w-7xl space-y-6 p-5 md:p-8 lg:p-10">
            <div class="mw-page-hero">
                <p class="text-sm font-semibold text-primary">{{ exam.name }}</p>
                <h1 class="mw-page-title mt-2">Mock exams</h1>
                <p class="mt-3 text-sm text-muted-foreground">
                    Timed papers drawn from the published question bank. The countdown is enforced by the server, and answers are only revealed once
                    the mock is closed.
                </p>
                <p class="mt-3 rounded-lg border border-danger/40 bg-danger-soft px-3 py-2 text-sm font-medium">
                    Strict exam mode: every mock runs in full screen. Leaving the exam screen once gives a warning; the second time, the mock fails.
                </p>
            </div>
            <MockRulesDialog
                v-model:open="rulesOpen"
                :title="rules?.title ?? 'Mock'"
                :processing="form.processing || fullForm.processing"
                :error="form.errors.agree || fullForm.errors.agree || form.errors.count || form.errors.minutes || fullForm.errors.count"
                @start="rules?.run()"
            />
            <section class="mw-logo-left flex flex-wrap items-center justify-between gap-4 rounded-xl border bg-card p-5">
                <div class="max-w-2xl">
                    <h2 class="font-semibold">Full exam</h2>
                    <p class="mt-2 text-sm text-muted-foreground">
                        Paper 1 and Paper 2, like the real written exam: {{ fullExam.questions }} questions and {{ fullExam.minutes / 60 }} hours
                        each. Questions follow the official subject mix, none repeats between the papers, and you can take a break before Paper 2.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link
                        v-if="fullExam.unfinished"
                        :href="'/questions/mocks/full/' + fullExam.unfinished"
                        class="mw-gradient-border rounded-lg px-4 py-2 text-sm"
                        ><span class="font-medium text-primary">Continue full exam</span></Link
                    >
                    <Button
                        :disabled="fullForm.processing || !canStartFull"
                        :aria-describedby="canStartFull ? undefined : 'full-exam-why'"
                        @click="startFull"
                        >Start full exam</Button
                    >
                </div>
                <p v-if="!canStartFull" id="full-exam-why" class="w-full text-sm text-muted-foreground">
                    A full exam needs {{ fullNeeded.toLocaleString() }} published questions ({{ fullExam.papers }} papers of
                    {{ fullExam.questions }}); {{ availableQuestions.toLocaleString() }} are published now.
                </p>
                <InputError class="w-full" :message="fullForm.errors.count" />
            </section>
            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <article
                    v-for="preset in presets"
                    :key="preset.title"
                    class="relative flex flex-col overflow-hidden rounded-xl border bg-card p-5 transition hover:-translate-y-0.5 hover:shadow-md"
                >
                    <span class="mw-logo-line absolute inset-x-0 top-0 h-1" aria-hidden="true" />
                    <h2 class="font-semibold">{{ preset.title }}</h2>
                    <p class="mt-2 text-sm text-muted-foreground">{{ preset.questions }} questions · {{ preset.minutes }} minutes</p>
                    <Button
                        class="mt-4 w-full"
                        :disabled="form.processing || preset.questions > availableQuestions"
                        :aria-describedby="preset.questions > availableQuestions ? 'preset-why-' + preset.questions : undefined"
                        @click="start(preset.questions, preset.minutes)"
                        >Start mock</Button
                    >
                    <p v-if="preset.questions > availableQuestions" :id="'preset-why-' + preset.questions" class="mt-2 text-xs text-muted-foreground">
                        Needs {{ preset.questions }} published questions; {{ availableQuestions.toLocaleString() }} are published now.
                    </p>
                </article>
            </section>
            <section class="mw-logo-left rounded-xl border bg-card p-5">
                <h2 class="font-semibold">Custom mock</h2>
                <div class="mt-4 flex flex-wrap items-end gap-4">
                    <label class="grid gap-2 text-sm font-medium"
                        >Questions<input
                            placeholder="e.g. 40"
                            required
                            v-model.number="form.count"
                            type="number"
                            :min="1"
                            :max="limits.maxQuestions"
                            class="w-36 rounded-md border bg-background px-3 py-2"
                    /></label>
                    <label class="grid gap-2 text-sm font-medium"
                        >Minutes<input
                            placeholder="e.g. 90"
                            required
                            v-model.number="form.minutes"
                            type="number"
                            :min="1"
                            :max="limits.maxMinutes"
                            class="w-36 rounded-md border bg-background px-3 py-2"
                    /></label>
                    <Button :disabled="form.processing || !availableQuestions" @click="start(form.count, form.minutes)">Start custom mock</Button>
                </div>
                <p class="mt-4 text-xs text-muted-foreground">
                    Up to {{ limits.maxQuestions }} questions and {{ limits.maxMinutes }} minutes per mock. If fewer questions are published, the mock
                    contains the available ones.
                </p>
                <InputError class="mt-2" :message="form.errors.count || form.errors.minutes" />
            </section>
            <section class="space-y-3">
                <h2 class="mw-card-title flex items-center gap-2">
                    <span class="mw-logo-bar h-5 w-1 rounded-full" aria-hidden="true" />Recent attempts
                </h2>
                <YajraTable
                    url="/questions/mocks/data"
                    :columns="attemptColumns"
                    :actions="attemptActions"
                    search-placeholder="Mock number…"
                    empty-text="No mock exams attempted yet."
                />
            </section>
        </div>
    </AppLayout>
</template>
