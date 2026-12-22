<script setup lang="ts">
import RichText from '@/components/practice/RichText.vue';
import SeoHead from '@/components/SeoHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { ArrowRight, BookMarked, Check, CheckCircle2, Eye, PlayCircle, X } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

/**
 * Free sample questions of one exam (/mrcp-part-1/sample-questions), from its free demo MCQs
 * (App\Support\SampleQuestions). Choose an option or press Show answer to see the answer and
 * the explanation; the answers are in the page for search engines too.
 */
interface SampleQuestion {
    number: number;
    subject: string | null;
    body_html: string | null;
    options: Record<string, string>;
    correct_option: string;
    explanation_html: string | null;
    key_points_html: string | null;
    references: { source: string; title: string; url: string | null; year: string | null }[];
}
const props = defineProps<{
    appName: string;
    page: string;
    part: string;
    name: string;
    exam: { name: string; slug: string };
    questions: SampleQuestion[];
    subjects: string[];
    total: number;
}>();

/** The option each visitor chose, and the questions whose answer is shown. */
const chosen = reactive<Record<number, string>>({});
const shown = reactive<Record<number, boolean>>({});
const correct = computed(() => props.questions.filter((q) => chosen[q.number] === q.correct_option).length);
const answered = computed(() => Object.keys(chosen).length);
const demoHref = computed(() => '/exams/' + props.exam.slug + '/demo');
const signUpHref = computed(() => '/register?exam=' + props.exam.slug);
const more = computed(() => (props.total >= 100 ? (Math.floor(props.total / 50) * 50).toLocaleString('en-GB') + '+' : String(props.total)));

function choose(question: SampleQuestion, key: string) {
    if (shown[question.number]) return;
    chosen[question.number] = key;
    shown[question.number] = true;
}
function optionClass(question: SampleQuestion, key: string): string {
    if (!shown[question.number]) return 'cursor-pointer hover:border-primary/50 hover:bg-primary/5';
    if (key === question.correct_option) return 'mw-state-correct font-medium';
    if (key === chosen[question.number]) return 'mw-state-wrong';
    return 'text-muted-strong opacity-80';
}
</script>

<template>
    <SeoHead :fallback="`${name} Sample Questions`" />
    <PublicLayout :app-name="appName" :demo-href="demoHref">
        <section class="bg-gradient-to-b from-light-teal via-surface to-surface">
            <div class="mx-auto w-full max-w-4xl px-5 pb-8 pt-12 text-center md:px-8 md:pt-16">
                <nav aria-label="Breadcrumb" class="flex flex-wrap justify-center gap-1.5 text-xs text-muted-soft">
                    <a href="/" class="hover:underline">Home</a> <span aria-hidden="true">/</span>
                    <a :href="'/' + page" class="hover:underline">{{ name }} Question Bank</a> <span aria-hidden="true">/</span>
                    <span class="text-ink">Sample questions</span>
                </nav>
                <p class="mt-5 text-xs font-semibold uppercase tracking-widest text-dark-teal">Free · answers and explanations included</p>
                <h1 class="mx-auto mt-3 max-w-3xl text-4xl font-bold leading-tight tracking-tight text-ink sm:text-5xl">
                    {{ name }} sample questions
                </h1>
                <p class="mx-auto mt-5 max-w-2xl text-base leading-relaxed text-muted-strong sm:text-lg">
                    {{ questions.length }} exam-style MRCP {{ part }} MCQs. Choose an answer to see if you are right, then read the full explanation,
                    which cites NICE and WHO guidance where it applies.
                </p>
                <ul v-if="subjects.length" class="mt-5 flex flex-wrap justify-center gap-2" aria-label="Subjects">
                    <li
                        v-for="subject in subjects"
                        :key="subject"
                        class="rounded-full border bg-white px-3 py-1 text-xs font-medium text-muted-strong"
                    >
                        {{ subject }}
                    </li>
                </ul>
            </div>
        </section>

        <main class="mx-auto w-full max-w-4xl space-y-6 px-5 pb-12 md:px-8">
            <article
                v-for="question in questions"
                :id="'q' + question.number"
                :key="question.number"
                class="rounded-2xl border bg-white p-5 shadow-sm sm:p-7"
            >
                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                    <span class="rounded-full bg-light-teal px-3 py-1 text-dark-teal">Question {{ question.number }}</span>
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
                            :disabled="shown[question.number]"
                            @click="choose(question, String(key))"
                        >
                            <span
                                class="flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                                :class="shown[question.number] && key === question.correct_option ? 'bg-success text-white' : 'bg-surface text-ink'"
                            >
                                <Check
                                    v-if="shown[question.number] && key === question.correct_option"
                                    class="size-3.5"
                                    stroke-width="3"
                                    aria-label="Correct answer"
                                />
                                <X
                                    v-else-if="shown[question.number] && key === chosen[question.number]"
                                    class="size-3.5"
                                    stroke-width="3"
                                    aria-label="Your answer"
                                />
                                <template v-else>{{ key }}</template>
                            </span>
                            <span class="pt-0.5">{{ text }}</span>
                        </button>
                    </li>
                </ul>
                <button
                    v-if="!shown[question.number]"
                    type="button"
                    class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-dark-teal hover:underline"
                    @click="shown[question.number] = true"
                >
                    <Eye class="size-4" aria-hidden="true" />Show answer
                </button>

                <!-- Kept in the page (v-show), so search engines read the answers too. -->
                <div v-show="shown[question.number]" class="mt-6 border-t pt-5">
                    <p class="text-sm font-semibold text-ink">
                        <template v-if="chosen[question.number]">{{
                            chosen[question.number] === question.correct_option ? 'Correct. ' : 'Not quite. '
                        }}</template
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

            <section class="rounded-2xl border bg-white p-6 text-center shadow-sm sm:p-8" aria-labelledby="more-title">
                <p v-if="answered" class="text-sm font-semibold text-dark-teal">
                    <CheckCircle2 class="mr-1 inline size-4" aria-hidden="true" />You got {{ correct }} of {{ answered }} right
                </p>
                <h2 id="more-title" class="mt-2 text-2xl font-bold text-ink">
                    <template v-if="total > questions.length">{{ more }} more {{ name }} MCQs are waiting</template>
                    <template v-else>Keep practising {{ name }}</template>
                </h2>
                <p class="mx-auto mt-3 max-w-xl text-muted-strong">
                    Practise by subject and past paper, sit timed mock exams and track your progress, with a detailed explanation for every answer.
                </p>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <a :href="signUpHref" class="mw-btn mw-btn-primary gap-2"
                        >Get the full {{ name }} bank<ArrowRight class="size-4" aria-hidden="true"
                    /></a>
                    <a :href="demoHref" class="mw-btn mw-btn-secondary gap-2"><PlayCircle class="size-4" aria-hidden="true" />Try the timed demo</a>
                </div>
            </section>
        </main>
    </PublicLayout>
</template>
