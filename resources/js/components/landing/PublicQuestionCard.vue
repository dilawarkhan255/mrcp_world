<script setup lang="ts">
import RichText from '@/components/practice/RichText.vue';
import { BookMarked, Check, Eye, X } from 'lucide-vue-next';
import { ref } from 'vue';

/**
 * One public MCQ with its answer (the sample questions and the MCQ of the day): choose an option
 * or press Show answer. The answer and explanation stay in the page (v-show), for search engines.
 */
export interface PublicQuestion {
    number: number;
    subject: string | null;
    body_html: string | null;
    options: Record<string, string>;
    correct_option: string;
    explanation_html: string | null;
    key_points_html: string | null;
    references: { source: string; title: string; url: string | null; year: string | null }[];
}
defineProps<{ question: PublicQuestion; label?: string }>();
const emit = defineEmits<{ answered: [key: string, correct: boolean] }>();

const chosen = ref<string | null>(null);
const shown = ref(false);

function choose(question: PublicQuestion, key: string) {
    if (shown.value) return;
    chosen.value = key;
    shown.value = true;
    emit('answered', key, key === question.correct_option);
}
function reveal() {
    shown.value = true;
}
function optionClass(question: PublicQuestion, key: string): string {
    if (!shown.value) return 'cursor-pointer hover:border-primary/50 hover:bg-primary/5';
    if (key === question.correct_option) return 'mw-state-correct font-medium';
    if (key === chosen.value) return 'mw-state-wrong';
    return 'text-muted-strong opacity-80';
}
</script>

<template>
    <article class="rounded-2xl border bg-white p-5 shadow-sm sm:p-7">
        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
            <span class="rounded-full bg-light-teal px-3 py-1 text-dark-teal">{{ label ?? 'Question ' + question.number }}</span>
            <span v-if="question.subject" class="rounded-full border px-3 py-1 text-muted-strong">{{ question.subject }}</span>
        </div>
        <div class="mt-4 text-[15px] leading-relaxed text-ink sm:text-base">
            <RichText :html="question.body_html" variant="stem" />
        </div>
        <ul class="mt-5 space-y-2" :aria-label="'Options for question ' + question.number">
            <li v-for="(text, key) in question.options" :key="key">
                <button
                    type="button"
                    class="flex w-full items-start gap-3 rounded-xl border px-3.5 py-2.5 text-left text-sm transition"
                    :class="optionClass(question, String(key))"
                    :disabled="shown"
                    @click="choose(question, String(key))"
                >
                    <span
                        class="flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                        :class="shown && key === question.correct_option ? 'bg-success text-white' : 'bg-surface text-ink'"
                    >
                        <Check v-if="shown && key === question.correct_option" class="size-3.5" stroke-width="3" aria-label="Correct answer" />
                        <X v-else-if="shown && key === chosen" class="size-3.5" stroke-width="3" aria-label="Your answer" />
                        <template v-else>{{ key }}</template>
                    </span>
                    <span class="pt-0.5">{{ text }}</span>
                </button>
            </li>
        </ul>
        <button
            v-if="!shown"
            type="button"
            class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-dark-teal hover:underline"
            @click="reveal"
        >
            <Eye class="size-4" aria-hidden="true" />Show answer
        </button>

        <!-- Kept in the page (v-show), so search engines read the answers too. -->
        <div v-show="shown" class="mt-6 border-t pt-5">
            <p class="text-sm font-semibold text-ink">
                <template v-if="chosen">{{ chosen === question.correct_option ? 'Correct. ' : 'Not quite. ' }}</template
                >The answer is {{ question.correct_option }}: {{ question.options[question.correct_option] }}
            </p>
            <p class="mt-4 text-xs font-semibold uppercase tracking-widest text-muted-soft">Explanation</p>
            <div class="mt-2 text-[15px] text-ink"><RichText :html="question.explanation_html" variant="reading" /></div>
            <template v-if="question.key_points_html">
                <p class="mt-5 text-xs font-semibold uppercase tracking-widest text-muted-soft">Key points</p>
                <div class="mt-2 text-[15px] text-ink"><RichText :html="question.key_points_html" variant="reading" /></div>
            </template>
            <div v-if="question.references.length" class="mt-5">
                <p class="text-xs font-semibold uppercase tracking-widest text-muted-soft">References</p>
                <ul class="mt-2 space-y-1.5">
                    <li v-for="reference in question.references" :key="reference.title" class="flex items-start gap-2 text-sm text-ink">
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
        </div>
    </article>
</template>
