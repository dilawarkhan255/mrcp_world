<script setup lang="ts">
import RichText from '@/components/practice/RichText.vue';
import { landingCopy, landingSeo } from '@/content/landing';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { postJson } from '@/lib/post-json';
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
    }[];
}>();

type Result = {
    correct_option: string;
    is_correct: boolean;
    explanation: string | null;
    explanation_html?: string | null;
    mnemonics_html?: string | null;
};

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

function optionClass(key: string): string {
    const current = question.value;
    const answer = result.value;
    if (!current) {
        return '';
    }
    if (!answer) {
        return 'border-border text-ink hover:border-teal hover:bg-light-teal';
    }
    if (key === answer.correct_option) {
        return 'border-teal bg-light-teal text-dark-teal';
    }
    if (key === choices[current.id]) {
        return 'border-destructive bg-destructive/10 text-destructive';
    }
    return 'border-border text-muted-strong';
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
        <div class="mx-auto w-full max-w-3xl px-5 py-16 md:px-8 md:py-20">
            <p class="text-sm font-semibold uppercase tracking-widest text-teal">{{ exam.name }}</p>
            <h1 class="mt-3 text-3xl font-bold tracking-tight text-ink sm:text-4xl">{{ copy.title }}</h1>
            <p class="mt-4 text-base leading-relaxed text-muted-strong">{{ copy.intro }}</p>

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

                <section v-if="finished" class="mt-6 rounded-card border bg-white p-8 text-center shadow-sm" aria-live="polite">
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

                <article v-else-if="question" class="mt-6 rounded-card border bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-wide text-muted-soft">
                        {{ copy.progress(index + 1, questions.length) }}
                        <span v-if="question.source" class="rounded-full bg-light-teal px-2 py-0.5 normal-case tracking-normal text-dark-teal">{{
                            question.source
                        }}</span>
                    </div>
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-border" aria-hidden="true">
                        <div class="h-full bg-teal transition-all" :style="{ width: ((index + 1) / questions.length) * 100 + '%' }"></div>
                    </div>
                    <RichText :html="question.body_html" :text="question.body" class="mt-5 text-base text-ink" />
                    <ul class="mt-5 space-y-2">
                        <li v-for="(text, key) in question.options" :key="key">
                            <button
                                type="button"
                                class="w-full rounded-control border px-4 py-3 text-left text-sm transition disabled:cursor-default"
                                :class="optionClass(String(key))"
                                :disabled="!!result || loading"
                                @click="choose(String(key))"
                            >
                                <span class="font-semibold">{{ key }}.</span> {{ text }}
                            </button>
                        </li>
                    </ul>
                    <p v-if="!result" class="mt-3 text-xs text-muted-soft">{{ loading ? copy.checking : copy.pick }}</p>
                    <p v-if="error" class="mt-3 text-sm text-destructive" role="alert">{{ error }}</p>

                    <div v-if="result" class="mt-5" aria-live="polite">
                        <p class="text-sm font-semibold" :class="result.is_correct ? 'text-dark-teal' : 'text-destructive'">
                            {{ result.is_correct ? copy.correct : copy.wrong(result.correct_option) }}
                        </p>
                        <RichText
                            v-if="result.explanation"
                            :html="result.explanation_html"
                            :text="result.explanation"
                            class="mcq-content mt-4 border-l-2 border-teal pl-3 text-sm text-ink"
                        />
                        <div
                            v-if="result.mnemonics_html"
                            class="mt-4 rounded-control border-l-4 p-4"
                            style="border-color: var(--amber); background: var(--tint-amber-bg)"
                        >
                            <p class="text-sm font-semibold text-ink">Mnemonic</p>
                            <RichText :html="result.mnemonics_html" class="mt-1 text-sm text-ink" />
                        </div>
                        <div class="mt-6 flex justify-end">
                            <button
                                type="button"
                                class="inline-flex min-h-[44px] items-center justify-center rounded-control bg-primary px-6 text-sm font-semibold text-primary-foreground transition focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2"
                                @click="next"
                            >
                                {{ isLast ? copy.finish : copy.next }}
                            </button>
                        </div>
                    </div>
                </article>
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
