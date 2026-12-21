<script setup lang="ts">
import RichText from '@/components/practice/RichText.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { postJson } from '@/lib/post-json';
import type { SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, Crosshair, Info, Loader2, Repeat, RotateCcw, Sparkles, Target, TrendingDown, XCircle } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/**
 * The Mistake Coach (App\Services\MistakeCoach): the student's wrong answers of the last days,
 * by subject and topic, MCQs got wrong more than once and the latest mistakes to open again,
 * with optional AI advice written from these numbers only.
 */
interface Summary {
    days: number;
    answered: number;
    wrong: number;
    accuracy: number | null;
    repeated: number;
    subjects: { name: string; answered: number; wrong: number; accuracy: number }[];
    topics: { topic: string; wrong: number }[];
    recent: { session_id: number; position: number; subject: string; topic: string | null; answered_at: string }[];
}

const props = defineProps<{ exam: { id: number; name: string }; summary: Summary }>();

const page = usePage<SharedData>();
const aiEnabled = computed(() => !!page.props.ai?.enabled);
const maxWrong = computed(() => Math.max(1, ...props.summary.subjects.map((subject) => subject.wrong)));

const loading = ref(false);
const advice = ref<string | null>(null);
const error = ref<string | null>(null);
const remaining = ref<number | null>(null);

async function askCoach() {
    if (loading.value) return;
    loading.value = true;
    error.value = null;
    try {
        const { ok, status, data } = await postJson<{ html?: string; error?: string; message?: string; remaining?: number }>('/coach/ai', {});
        remaining.value = data.remaining ?? remaining.value;
        if (ok && data.html) advice.value = data.html;
        else
            error.value =
                data.error ??
                data.message ??
                (status === 429 ? 'Too many requests. Please wait a minute.' : 'The AI coach is not available right now.');
    } catch {
        error.value = 'The AI coach could not be reached. Please try again.';
    } finally {
        loading.value = false;
    }
}

function when(value: string): string {
    return new Date(value.replace(' ', 'T') + (value.includes('Z') ? '' : 'Z')).toLocaleDateString(undefined, { day: 'numeric', month: 'short' });
}
</script>

<template>
    <Head title="Mistake Coach" />
    <AppLayout :breadcrumbs="[{ title: 'Mistake Coach', href: '/coach' }]">
        <div class="mx-auto w-full max-w-7xl space-y-8 p-5 md:p-8 lg:p-10">
            <div class="mw-page-hero">
                <p class="text-sm font-semibold text-primary">{{ exam.name }}</p>
                <h1 class="mw-page-title mt-2 flex items-center gap-2"><Crosshair class="size-7 text-primary" aria-hidden="true" />Mistake Coach</h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    Your wrong answers of the last {{ summary.days }} days: where they cluster, what you keep missing, and what to revise next.
                </p>
                <p class="mt-2 flex items-start gap-1.5 text-xs text-muted-foreground">
                    <Info class="mt-0.5 size-3.5 shrink-0 text-primary" aria-hidden="true" />
                    Worked out from your own saved answers in this exam (mock exams are left out).
                    <template v-if="aiEnabled">
                        The AI advice is written by Claude from these subjects and counts only; your name and email are never sent.</template
                    >
                </p>
            </div>

            <div
                v-if="summary.wrong === 0"
                class="flex flex-col items-center gap-3 rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground"
            >
                <Target class="size-8 text-primary" aria-hidden="true" />
                <p v-if="summary.answered === 0">
                    No answers in the last {{ summary.days }} days yet. Practise some MCQs and your coach will appear here.
                </p>
                <p v-else>No mistakes in your last {{ summary.answered }} answers. Well done: keep going.</p>
                <Link href="/questions/bank" class="mw-btn mw-btn-primary h-10 px-5 text-sm">Practise MCQs</Link>
            </div>

            <template v-else>
                <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="mw-card relative overflow-hidden p-4">
                        <span class="mw-logo-line absolute inset-x-0 top-0 h-1" aria-hidden="true" />
                        <dt class="mw-meta">Answered</dt>
                        <dd class="mt-1 text-2xl font-bold tabular-nums">{{ summary.answered }}</dd>
                    </div>
                    <div class="mw-card relative overflow-hidden p-4">
                        <span class="mw-logo-line absolute inset-x-0 top-0 h-1" aria-hidden="true" />
                        <dt class="mw-meta">Wrong</dt>
                        <dd class="mt-1 text-2xl font-bold tabular-nums text-destructive">{{ summary.wrong }}</dd>
                    </div>
                    <div class="mw-card relative overflow-hidden p-4">
                        <span class="mw-logo-line absolute inset-x-0 top-0 h-1" aria-hidden="true" />
                        <dt class="mw-meta">Correct</dt>
                        <dd class="mt-1 text-2xl font-bold tabular-nums">{{ summary.accuracy ?? 0 }}%</dd>
                    </div>
                    <div class="mw-card relative overflow-hidden p-4">
                        <span class="mw-logo-line absolute inset-x-0 top-0 h-1" aria-hidden="true" />
                        <dt class="mw-meta">Wrong more than once</dt>
                        <dd class="mt-1 text-2xl font-bold tabular-nums">{{ summary.repeated }}</dd>
                    </div>
                </dl>

                <div class="grid gap-5 lg:grid-cols-2">
                    <section class="relative space-y-3 overflow-hidden rounded-xl border bg-card p-5">
                        <span class="mw-logo-line absolute inset-x-0 top-0 h-1" aria-hidden="true" />
                        <h2 class="flex items-center gap-2 font-semibold">
                            <TrendingDown class="size-4 text-destructive" aria-hidden="true" />Subjects with the most mistakes
                        </h2>
                        <ol class="space-y-3">
                            <li v-for="subject in summary.subjects" :key="subject.name">
                                <div class="flex items-baseline justify-between gap-2 text-sm">
                                    <span class="min-w-0 truncate font-medium">{{ subject.name }}</span>
                                    <span class="shrink-0 text-xs tabular-nums text-muted-foreground"
                                        >{{ subject.wrong }} wrong of {{ subject.answered }} · {{ subject.accuracy }}% correct</span
                                    >
                                </div>
                                <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-muted">
                                    <div class="h-full rounded-full bg-destructive/70" :style="{ width: (100 * subject.wrong) / maxWrong + '%' }" />
                                </div>
                            </li>
                        </ol>
                    </section>
                    <section class="relative space-y-3 overflow-hidden rounded-xl border bg-card p-5">
                        <span class="mw-logo-line absolute inset-x-0 top-0 h-1" aria-hidden="true" />
                        <h2 class="flex items-center gap-2 font-semibold">
                            <Target class="size-4 text-primary" aria-hidden="true" />Topics to revise
                        </h2>
                        <ul v-if="summary.topics.length" class="flex flex-wrap gap-2">
                            <li
                                v-for="topic in summary.topics"
                                :key="topic.topic"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm"
                            >
                                {{ topic.topic }}
                                <span class="rounded-full bg-destructive/10 px-1.5 text-xs font-semibold tabular-nums text-destructive">{{
                                    topic.wrong
                                }}</span>
                            </li>
                        </ul>
                        <p v-else class="text-sm text-muted-foreground">These MCQs have no topic yet: see the subjects instead.</p>
                        <div class="flex flex-wrap gap-2 pt-2">
                            <Link href="/questions/review" class="mw-btn mw-btn-primary h-9 gap-1.5 px-4 text-sm"
                                ><RotateCcw class="size-4" aria-hidden="true" />Review my mistakes</Link
                            >
                        </div>
                        <p class="flex items-start gap-1.5 text-xs text-muted-foreground">
                            <Repeat class="mt-0.5 size-3.5 shrink-0 text-primary" aria-hidden="true" />Tip: after an answer, press
                            <strong>Similar MCQs</strong> to practise more on the same topic.
                        </p>
                    </section>
                </div>

                <section v-if="aiEnabled" class="relative space-y-3 overflow-hidden rounded-xl border bg-card p-5">
                    <span class="mw-logo-line absolute inset-x-0 top-0 h-1" aria-hidden="true" />
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="flex items-center gap-2 font-semibold"><Sparkles class="size-4 text-primary" aria-hidden="true" />AI coach</h2>
                        <Button type="button" :disabled="loading" @click="askCoach">
                            <Loader2 v-if="loading" class="size-4 animate-spin" aria-hidden="true" />
                            <Sparkles v-else class="size-4" aria-hidden="true" />{{ advice ? 'Ask again' : 'Coach me on my mistakes' }}
                        </Button>
                    </div>
                    <p v-if="!advice && !error" class="text-sm text-muted-foreground">
                        Claude reads the subjects and topics above and tells you the pattern, what to revise first and the key points to check.
                    </p>
                    <RichText v-if="advice" :html="advice" class="text-[15px]" />
                    <p v-if="error" class="rounded-lg border border-destructive/30 bg-destructive/5 px-3 py-2 text-sm text-destructive">
                        {{ error }}
                    </p>
                    <p v-if="remaining !== null" class="text-xs text-muted-foreground">AI requests left today: {{ remaining }}</p>
                </section>

                <section class="space-y-3">
                    <h2 class="mw-card-title flex items-center gap-2">
                        <XCircle class="size-5 text-destructive" aria-hidden="true" />Latest mistakes
                    </h2>
                    <ul class="divide-y rounded-xl border bg-card">
                        <li v-for="item in summary.recent" :key="item.session_id + ':' + item.position">
                            <Link
                                :href="'/questions/sessions/' + item.session_id + '?position=' + item.position"
                                class="flex items-center gap-3 px-4 py-3 text-sm transition hover:bg-muted/50"
                            >
                                <XCircle class="size-4 shrink-0 text-destructive" aria-hidden="true" />
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-medium">{{ item.topic ?? item.subject }}</span>
                                    <span class="text-xs text-muted-foreground">{{ item.subject }} · {{ when(item.answered_at) }}</span>
                                </span>
                                <span class="flex shrink-0 items-center gap-1 text-xs font-semibold text-primary"
                                    >Open<ArrowRight class="size-3.5" aria-hidden="true"
                                /></span>
                            </Link>
                        </li>
                    </ul>
                </section>
            </template>
        </div>
    </AppLayout>
</template>
