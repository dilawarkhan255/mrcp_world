<script setup lang="ts">
import AnswerReveal from '@/components/practice/AnswerReveal.vue';
import QuestionLabels from '@/components/practice/QuestionLabels.vue';
import ResourcesPanel from '@/components/practice/resources/ResourcesPanel.vue';
import RichText from '@/components/practice/RichText.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import type { QuestionLabels as Labels, QuestionResult } from '@/types/practice';
import { Head } from '@inertiajs/vue3';
import { Eye, EyeOff, Pencil } from 'lucide-vue-next';
import { ref } from 'vue';

/** "Preview as student" (admin panel): the MCQ in the real practice screen. Nothing is saved. */
const props = defineProps<{
    question: { id: number; code: string | null; body: string; body_html?: string | null; options: Record<string, string>; labels?: Labels };
    status: { exam: string | null; published: boolean; archived: boolean; paper: string | null };
    result: QuestionResult;
    editUrl: string;
}>();
const chosen = ref<string | null>(null);
const revealed = ref(false);
function choose(key: string) {
    if (revealed.value) return;
    chosen.value = key;
    revealed.value = true;
}
function toggle() {
    revealed.value = !revealed.value;
    if (!revealed.value) chosen.value = null;
}
function optionClass(key: string): string {
    if (!revealed.value) return 'hover:border-primary/50';
    if (key === props.result.correct_option) return 'border-green-600 bg-green-50 dark:bg-green-950/40';
    if (key === chosen.value) return 'border-red-500 bg-red-50 dark:bg-red-950/40';
    return '';
}
</script>
<template>
    <Head title="Preview MCQ" />
    <AppLayout :breadcrumbs="[{ title: 'Preview as student', href: '#' }]">
        <div class="mx-auto w-full max-w-7xl space-y-6 p-4 md:p-8">
            <div
                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-dashed border-primary/40 bg-primary/5 px-4 py-3 text-sm"
            >
                <p>
                    <strong>Preview as student</strong> · MCQ #{{ question.id }}<template v-if="question.code"> · {{ question.code }}</template
                    ><template v-if="status.exam"> · {{ status.exam }}</template
                    ><template v-if="status.paper"> · {{ status.paper }}</template>
                    <span
                        class="ml-2 rounded-full px-2 py-0.5 text-xs font-semibold"
                        :class="
                            status.archived ? 'bg-red-100 text-red-700' : status.published ? 'bg-green-100 text-green-800' : 'bg-amber-soft text-ink'
                        "
                        >{{ status.archived ? 'Archived' : status.published ? 'Visible to students' : 'Not visible to students (draft)' }}</span
                    >
                </p>
                <div class="flex gap-2">
                    <Button variant="outline" size="sm" @click="toggle"
                        ><component :is="revealed ? EyeOff : Eye" class="size-4" aria-hidden="true" />{{
                            revealed ? 'Hide answer' : 'Show answer'
                        }}</Button
                    >
                    <Button as="a" :href="editUrl" size="sm"><Pencil class="size-4" aria-hidden="true" />Open in admin</Button>
                </div>
            </div>
            <div class="grid gap-6 lg:grid-cols-[minmax(0,7fr)_minmax(0,3fr)]">
                <div class="min-w-0 space-y-6 rounded-xl border bg-card p-5 md:p-8">
                    <QuestionLabels :labels="question.labels" :code="question.code" />
                    <RichText :html="question.body_html" :text="question.body" variant="stem" />
                    <fieldset class="space-y-3">
                        <legend class="mb-3 text-sm font-semibold">Choose one answer</legend>
                        <button
                            v-for="(text, key) in question.options"
                            :key="key"
                            type="button"
                            class="flex w-full gap-3 rounded-lg border p-4 text-left transition-colors"
                            :class="optionClass(String(key))"
                            @click="choose(String(key))"
                        >
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-full border text-sm font-semibold">{{ key }}</span>
                            <span class="whitespace-pre-wrap text-[0.95rem] leading-relaxed">{{ text }}</span>
                        </button>
                    </fieldset>
                    <AnswerReveal
                        v-if="revealed"
                        :result="{ ...result, is_correct: chosen === null || chosen === result.correct_option }"
                        :selected="chosen"
                        :options="question.options"
                    />
                </div>
                <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
                    <ResourcesPanel :result="revealed ? result : undefined" />
                </aside>
            </div>
        </div>
    </AppLayout>
</template>
