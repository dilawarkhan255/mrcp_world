<script setup lang="ts">
import PublicQuestionCard, { type PublicQuestion } from '@/components/landing/PublicQuestionCard.vue';
import SeoHead from '@/components/SeoHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { ArrowRight, CheckCircle2, PlayCircle } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

/**
 * Free sample questions of one exam (/mrcp-part-1/sample-questions), from its sample MCQs (the demo's until admins choose them)
 * (App\Support\SampleQuestions). Choose an option or press Show answer to see the answer and
 * the explanation; the answers are in the page for search engines too.
 */
const props = defineProps<{
    appName: string;
    page: string;
    part: string;
    name: string;
    exam: { name: string; slug: string };
    questions: PublicQuestion[];
    subjects: string[];
    total: number;
}>();

/** The option each visitor chose. */
const chosen = reactive<Record<number, string>>({});
const correct = computed(() => props.questions.filter((q) => chosen[q.number] === q.correct_option).length);
const answered = computed(() => Object.keys(chosen).length);
// The free demo button only while the exam has demo MCQs (an empty demo is never linked).
const shared = usePage<SharedData>();
const hasDemo = computed(() => shared.props.publicPages?.[props.page]?.demo ?? true);
const demoHref = computed(() => (hasDemo.value ? '/exams/' + props.exam.slug + '/demo' : '/#subjects'));
const signUpHref = computed(() => '/register?exam=' + props.exam.slug);
const more = computed(() => (props.total >= 100 ? (Math.floor(props.total / 50) * 50).toLocaleString('en-GB') + '+' : String(props.total)));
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
                    {{ name }} sample questions with answers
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
            <PublicQuestionCard
                v-for="question in questions"
                :id="'q' + question.number"
                :key="question.number"
                :question="question"
                @answered="(key) => (chosen[question.number] = key)"
            />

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
                    <a v-if="hasDemo" :href="demoHref" class="mw-btn mw-btn-secondary gap-2"
                        ><PlayCircle class="size-4" aria-hidden="true" />Try the free demo</a
                    >
                </div>
            </section>
        </main>
    </PublicLayout>
</template>
