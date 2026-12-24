<script setup lang="ts">
import ReferFriend from '@/components/payment/ReferFriend.vue';
import AnsweredProgress from '@/components/practice/AnsweredProgress.vue';
import ExamCountdown from '@/components/practice/ExamCountdown.vue';
import ReadinessCard, { type Readiness } from '@/components/practice/ReadinessCard.vue';
import StatCard from '@/components/StatCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { firstName as personFirstName } from '@/lib/names';
import type { SharedData } from '@/types';
import type { TrendPoint } from '@/types/practice';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    BookOpen,
    CalendarDays,
    CheckCircle2,
    ClipboardList,
    FileClock,
    Images,
    ListChecks,
    ListTodo,
    PlayCircle,
    RotateCcw,
    Sparkles,
    Swords,
    Target,
} from 'lucide-vue-next';
import { computed } from 'vue';
const props = defineProps<{
    stats: { answered: number; correct: number; sessions: number; completed: number };
    trend: TrendPoint[];
    /** Distinct MCQs answered at least once, per bank (main / past). */
    coverage?: Record<string, { answered: number; total: number }>;
    /** The unfinished practice session to continue. */
    resume?: { id: number; title: string; answered: number; total: number } | null;
    /** The student's exam date (Y-m-d), when set and not passed. */
    examDate?: string | null;
    /** Exam readiness (App\Services\ReadinessService). */
    readiness?: Readiness | null;
    /** A friend's challenge opened before signing up or paying, waiting to be taken. */
    pendingChallenge?: { token: string; by: string; size: number; subject: string | null } | null;
    /** Refer a friend: the student's invite link (App\Services\Referrals::summary). */
    referral?: { link: string; days: number; joined: number; rewarded: number } | null;
}>();
const banks = computed(() =>
    [
        { key: 'main', title: 'Main MCQ Bank', href: '/questions/bank' },
        { key: 'past', title: 'Past Papers', href: '/questions/past-papers' },
    ]
        .map((bank) => ({ ...bank, ...(props.coverage?.[bank.key] ?? { answered: 0, total: 0 }) }))
        .filter((bank) => bank.total > 0),
);
const page = usePage<SharedData>();
const firstName = computed(() => personFirstName(page.props.auth.user.name));
const maxAnswered = computed(() => Math.max(1, ...props.trend.map((point) => point.answered)));
const trendAnswered = computed(() => props.trend.reduce((total, point) => total + point.answered, 0));
function barHeight(answered: number): string {
    return Math.round((answered / maxAnswered.value) * 100) + '%';
}
function shortDay(day: string): string {
    return new Date(day).toLocaleDateString(undefined, { day: 'numeric', month: 'short' });
}
// Quick start, in the same order as the sidebar.
const tools = [
    { title: 'Question bank', href: '/questions/bank', icon: ListChecks, description: 'Practise the main MCQ bank by subject or across the bank.' },
    { title: 'Past papers', href: '/questions/past-papers', icon: FileClock, description: 'Past paper MCQs, organised unit by unit.' },
    { title: 'Extended textbook', href: '/textbooks', icon: BookOpen, description: 'Chapters by subject with tables and key points.' },
    { title: 'Image Atlas', href: '/image-atlas', icon: Images, description: 'Clinical images with findings and teaching points.' },
    { title: 'Review questions', href: '/questions/review', icon: RotateCcw, description: 'Go back over the questions you got wrong.' },
    { title: 'Mock tests', href: '/questions/mocks', icon: ClipboardList, description: 'Timed papers that feel like the real exam.' },
    { title: 'AI Study Plan', href: '/study-plan', icon: Sparkles, description: 'Your weakest subjects and a plan for the next 7 days.' },
];
</script>
<template>
    <Head title="Dashboard" />
    <AppLayout :breadcrumbs="[{ title: 'Dashboard', href: '/dashboard' }]">
        <div class="mx-auto w-full max-w-7xl space-y-8 p-5 md:p-8 lg:p-10">
            <section class="mw-page-hero flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-[0.18em] text-primary">Your learning space</p>
                    <h1 class="mw-page-title">Welcome back, {{ firstName }}.</h1>
                    <p class="mt-3 text-sm text-muted-foreground">A little progress, every day. Make your next study session count.</p>
                </div>
                <div class="flex flex-col items-start gap-2 sm:items-end">
                    <span class="rounded-full border bg-card px-4 py-2 text-xs font-semibold">{{
                        page.props.currentExam?.name || 'Choose your exam'
                    }}</span>
                    <ExamCountdown :exam-date="examDate ?? null" />
                </div>
            </section>
            <Link
                v-if="pendingChallenge"
                :href="'/challenges/' + pendingChallenge.token"
                class="flex flex-wrap items-center gap-4 rounded-xl border border-primary/30 bg-primary/5 p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
            >
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                    <Swords class="size-5" aria-hidden="true" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold">{{ pendingChallenge.by }} challenged you</span>
                    <span class="block text-sm text-muted-foreground"
                        >{{ pendingChallenge.size }} MCQs{{ pendingChallenge.subject ? ' in ' + pendingChallenge.subject : '' }}. Can you beat
                        them?</span
                    >
                </span>
                <span class="mw-btn mw-btn-primary h-9 px-4 text-sm">Take the challenge</span>
            </Link>
            <div v-if="resume || banks.length || readiness" class="grid gap-4 lg:grid-cols-3">
                <ReadinessCard v-if="readiness" :readiness="readiness" class="lg:row-span-2" />
                <Link
                    v-if="resume"
                    :href="'/questions/sessions/' + resume.id"
                    class="group flex items-center gap-4 rounded-xl border bg-primary p-5 text-primary-foreground shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                >
                    <PlayCircle class="size-10 shrink-0 opacity-90" aria-hidden="true" />
                    <span class="min-w-0">
                        <span class="block text-xs font-semibold uppercase tracking-widest opacity-80">Continue where you left off</span>
                        <span class="mt-1 block truncate text-lg font-semibold">{{ resume.title }}</span>
                        <span class="block text-sm opacity-85">{{ resume.answered }} of {{ resume.total }} answered</span>
                    </span>
                </Link>
                <Link
                    v-for="bank in banks"
                    :key="bank.key"
                    :href="bank.href"
                    class="rounded-xl border bg-card p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                >
                    <span class="flex items-center justify-between text-sm font-semibold"
                        >{{ bank.title }}<ArrowUpRight class="size-4 text-primary" aria-hidden="true"
                    /></span>
                    <AnsweredProgress class="mt-3" :answered="bank.answered" :total="bank.total" />
                </Link>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    title="Questions answered"
                    :value="stats.answered.toLocaleString()"
                    description="Across your saved sessions"
                    :icon="CheckCircle2"
                />
                <StatCard
                    title="Accuracy"
                    :value="stats.answered ? Math.round((stats.correct / stats.answered) * 100) + '%' : '—'"
                    description="Correct answers / submitted answers"
                    :icon="Target"
                />
                <StatCard
                    title="Sessions completed"
                    :value="stats.completed.toLocaleString()"
                    description="Completed practice sessions"
                    :icon="ListTodo"
                />
                <StatCard
                    title="In progress"
                    :value="(stats.sessions - stats.completed).toLocaleString()"
                    description="Resume in Previous sessions"
                    :icon="CalendarDays"
                />
            </div>
            <section class="overflow-hidden rounded-xl border bg-card shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b px-6 py-5">
                    <div>
                        <h2 class="font-semibold">Your study activity</h2>
                        <p class="mt-1 text-xs text-muted-foreground">Answers submitted in the last 14 days.</p>
                    </div>
                    <Link href="/questions/performance" class="text-xs font-semibold text-primary">Full performance →</Link>
                </div>
                <div class="px-6 py-7">
                    <!-- items-stretch: each column takes the full height, so the bars' percentage heights work. -->
                    <div class="flex h-24 items-stretch gap-1.5">
                        <div v-for="point in trend" :key="point.day" class="flex flex-1 flex-col items-center gap-2">
                            <div class="flex w-full flex-1 items-end">
                                <div
                                    class="mw-logo-bar w-full rounded-t"
                                    :style="{ height: barHeight(point.answered) }"
                                    :title="point.day + ': ' + point.answered + ' answers'"
                                />
                            </div>
                            <span class="text-[10px] text-muted-foreground">{{ shortDay(point.day) }}</span>
                        </div>
                    </div>
                    <p class="mt-5 text-sm text-muted-foreground">
                        <template v-if="trendAnswered">You answered {{ trendAnswered }} questions in the last 14 days.</template>
                        <template v-else>No answers saved in the last 14 days. Start a session to build your streak.</template>
                    </p>
                </div>
            </section>
            <section>
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="mw-card-title">Quick start</h2>
                    <span class="hidden text-xs text-muted-foreground sm:block">Your revision toolkit</span>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <Link
                        v-for="tool in tools"
                        :key="tool.title"
                        :href="tool.href"
                        class="group relative flex flex-col overflow-hidden rounded-xl border bg-card p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                    >
                        <span class="mw-logo-line absolute inset-x-0 top-0 h-1 opacity-70 transition group-hover:opacity-100" aria-hidden="true" />
                        <div class="mb-4 flex items-start justify-between">
                            <span class="mw-logo-soft flex size-11 items-center justify-center rounded-xl"
                                ><component :is="tool.icon" class="size-5 text-primary" aria-hidden="true" /></span
                            ><ArrowUpRight class="size-4 text-primary opacity-60 transition group-hover:opacity-100" aria-hidden="true" />
                        </div>
                        <h3 class="font-semibold">{{ tool.title }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-muted-foreground">{{ tool.description }}</p>
                    </Link>
                </div>
            </section>
            <ReferFriend v-if="referral" :referral="referral" />
        </div>
    </AppLayout>
</template>
