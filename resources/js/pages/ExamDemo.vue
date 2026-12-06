<script setup lang="ts">
import AnswerReveal from '@/components/practice/AnswerReveal.vue';
import QuestionLabels from '@/components/practice/QuestionLabels.vue';
import ResourcesPanel from '@/components/practice/resources/ResourcesPanel.vue';
import RichText from '@/components/practice/RichText.vue';
import { landingCopy, landingSeo } from '@/content/landing';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { postJson } from '@/lib/post-json';
import type { QuestionLabels as Labels, QuestionResult } from '@/types/practice';
import { Head, Link } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const props = defineProps<{
    appName: string;
    exam: { name: string; slug: string; description: string | null };
    questions: {
        id: number;
        body: string;
        body_html?: string | null;
        options: Record<string, string>;
        /** Main MCQ bank or Past paper. */
        source?: string;
        labels?: Labels;
    }[];
}>();

/** The same result a subscriber gets in practice: explanation, key points, mnemonic, references and resources. */
type Result = QuestionResult;

const copy = landingCopy.demo;
const index = ref(0);
const finished = ref(false);
const loading = ref(false);
const error = ref('');
const choices = reactive<Record<number, string>>({});
const results = reactive<Record<number, Result>>({});

const question = computed(() => props.questions[index.value]);
const result = computed(() => (question.value ? results[question.value.id] : undefined));
const score = computed(() => Object.values(results).filter((item) => item.is_correct).length);
const isLast = computed(() => index.value === props.questions.length - 1);
const signUpHref = computed(() => '/register?exam=' + props.exam.slug);

async function choose(key: string): Promise<void> {
    const current = question.value;
    if (!current || results[current.id] || loading.value) {
        return;
    }
    choices[current.id] = key;
    loading.value = true;
    error.value = '';
    const response = await postJson<Result>(`/exams/${props.exam.slug}/demo/${current.id}/answer`, { choice: key });
    loading.value = false;
    if (response.ok) {
        results[current.id] = response.data;
    } else {
        delete choices[current.id];
        error.value = response.status === 429 ? copy.tooMany : copy.failed;
    }
}

// The option colours of the real practice screen.
function optionClass(key: string): string {
    const current = question.value;
    const answer = result.value;
    if (!current || !answer) {
        return 'hover:border-primary/50';
    }
    if (key === answer.correct_option) {
        return 'border-green-600 bg-green-50';
    }
    if (key === choices[current.id]) {
        return 'border-red-500 bg-red-50';
    }
    return '';
}

function go(position: number): void {
    index.value = position;
    finished.value = false;
}

function next(): void {
    if (isLast.value) {
        finished.value = true;
    } else {
        index.value++;
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function restart(): void {
    for (const key of Object.keys(results)) {
        delete results[Number(key)];
        delete choices[Number(key)];
    }
    index.value = 0;
    finished.value = false;
}
</script>
<template>
    <Head :title="`${copy.title} · ${exam.name}`">
        <meta name="description" :content="landingSeo.description" />
        <meta property="og:title" :content="landingSeo.ogTitle" />
        <meta property="og:description" :content="landingSeo.ogDescription" />
        <meta property="og:type" :content="landingSeo.ogType" />
    </Head>
    <PublicLayout :app-name="appName">
        <div class="mx-auto w-full max-w-6xl px-5 py-12 md:px-8 md:py-16">
            <p class="text-sm font-semibold uppercase tracking-widest text-teal">{{ exam.name }}</p>
            <h1 class="mt-3 text-3xl font-bold tracking-tight text-ink sm:text-4xl">{{ copy.title }}</h1>
            <p class="mt-4 max-w-3xl text-base leading-relaxed text-muted-strong">{{ copy.intro }}</p>

            <p v-if="!questions.length" class="mt-10 rounded-card border border-dashed bg-white p-10 text-center text-sm text-muted-soft">
                {{ copy.empty }}
            </p>

            <template v-else>
                <p
                    class="mt-8 rounded-control border px-4 py-3 text-sm font-medium"
                    style="border-color: var(--amber); background: var(--tint-amber-bg)"
                    role="note"
                >
                    {{ copy.banner(questions.length) }}
                </p>

                <section v-if="finished" class="mx-auto mt-6 max-w-3xl rounded-card border bg-white p-8 text-center shadow-sm" aria-live="polite">
                    <p class="text-sm font-semibold uppercase tracking-wide text-muted-soft">{{ copy.scoreLabel }}</p>
                    <p class="mt-2 text-5xl font-bold text-ink">{{ score }} / {{ questions.length }}</p>
                    <p class="mx-auto mt-4 max-w-md text-base text-muted-strong">{{ copy.unlockBody }}</p>
                    <div class="mt-6 flex flex-wrap justify-center gap-3">
                        <Link
                            :href="signUpHref"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-control bg-primary px-6 text-sm font-semibold text-primary-foreground transition focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2"
                            >{{ copy.unlock }}</Link
                        >
                        <button
                            type="button"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-control border border-border bg-white px-6 text-sm font-semibold text-ink transition hover:border-teal"
                            @click="restart"
                        >
                            {{ copy.again }}
                        </button>
                    </div>
                </section>

                <!-- The real practice screen: MCQ and explanation on the left, the resources sidebar on the right. -->
                <div v-else-if="question" class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,7fr)_minmax(0,3fr)]">
                    <div class="min-w-0 space-y-4">
                        <nav class="flex flex-wrap items-center gap-1.5" aria-label="Demo questions">
                            <button
                                v-for="(item, position) in questions"
                                :key="item.id"
                                type="button"
                                class="size-8 rounded-md border text-xs font-semibold tabular-nums transition"
                                :class="[
                                    position === index ? 'border-primary ring-2 ring-primary/30' : 'border-border bg-white',
                                    results[item.id] ? (results[item.id].is_correct ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700') : '',
                                ]"
                                :aria-current="position === index ? 'step' : undefined"
                                @click="go(position)"
                            >
                                {{ position + 1 }}
                            </button>
                            <span class="ml-2 text-xs font-semibold uppercase tracking-wide text-muted-soft">{{
                                copy.progress(index + 1, questions.length)
                            }}</span>
                        </nav>
                        <article class="space-y-6 rounded-xl border bg-card p-5 shadow-sm md:p-8">
                            <div class="flex flex-wrap items-center gap-2">
                                <span v-if="question.source" class="rounded-full bg-light-teal px-2.5 py-0.5 text-xs font-semibold text-dark-teal">{{
                                    question.source
                                }}</span>
                                <QuestionLabels v-if="question.labels" :labels="question.labels" />
                            </div>
                            <RichText :html="question.body_html" :text="question.body" variant="stem" class="text-ink" />
                            <fieldset :disabled="!!result || loading" class="space-y-3">
                                <legend class="mb-3 text-sm font-semibold">Choose one answer</legend>
                                <button
                                    v-for="(text, key) in question.options"
                                    :key="key"
                                    type="button"
                                    class="flex w-full gap-3 rounded-lg border p-4 text-left transition-colors disabled:cursor-default"
                                    :class="optionClass(String(key))"
                                    @click="choose(String(key))"
                                >
                                    <span class="font-semibold">{{ key }}.</span
                                    ><span class="whitespace-pre-wrap text-[0.95rem] leading-relaxed">{{ text }}</span>
                                </button>
                            </fieldset>
                            <p v-if="!result" class="text-xs text-muted-soft">{{ loading ? copy.checking : copy.pick }}</p>
                            <p v-if="error" class="text-sm text-destructive" role="alert">{{ error }}</p>

                            <template v-if="result">
                                <AnswerReveal :result="result" :selected="choices[question.id] ?? null" :options="question.options" />
                                <div class="flex justify-end">
                                    <button
                                        type="button"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-control bg-primary px-6 text-sm font-semibold text-primary-foreground transition focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2"
                                        @click="next"
                                    >
                                        {{ isLast ? copy.finish : copy.next }}
                                    </button>
                                </div>
                            </template>
                        </article>
                    </div>
                    <aside class="min-w-0">
                        <ResourcesPanel :result="result ?? null" />
                    </aside>
                </div>
            </template>

            <div class="mt-12 flex flex-wrap gap-3">
                <Link
                    v-if="!finished"
                    :href="signUpHref"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-control bg-primary px-6 text-sm font-semibold text-primary-foreground transition focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2"
                    >{{ copy.unlock }}</Link
                >
                <Link
                    href="/"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-control border border-border bg-white px-6 text-sm font-semibold text-ink transition hover:border-teal focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2"
                    >{{ copy.back }}</Link
                >
            </div>
        </div>
    </PublicLayout>
</template>
