<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LandingStats } from '@/types/landing';
import { Head } from '@inertiajs/vue3';
import { ArrowRight, BookOpen, CheckCircle2, ClipboardList, MessageSquare, Stethoscope, Target, Timer } from 'lucide-vue-next';
import { computed } from 'vue';

/**
 * About us: what the site is, who it is for, what a subscriber gets (real totals) and how
 * to reach the team. Every line is true to what the app does; no people, results or
 * numbers are invented (the owner adds the team later).
 */
const props = defineProps<{
    appName: string;
    stats: LandingStats;
    exams: { name: string; slug: string; questions: number }[];
    email: string;
    /** The site's owner (config legal.owner_person) and the company that runs it; an empty or "[…]" value is hidden. */
    owner?: { person: string; company: string };
}>();
const ownerPerson = computed(() => props.owner?.person ?? '');
const ownerCompany = computed(() => {
    const company = props.owner?.company ?? '';
    return company.startsWith('[') ? '' : company;
});

/** 10,636 → "10,600+"; small numbers stay exact. */
function rounded(value: number): string {
    return value >= 100 ? (Math.floor(value / 50) * 50).toLocaleString('en-GB') + '+' : String(value);
}
const figures = computed(() =>
    [
        { value: props.stats.questions, label: 'MCQs with full explanations' },
        { value: props.stats.papers, label: 'Past papers' },
        { value: props.stats.chapters, label: 'Textbook chapters' },
        { value: props.stats.images, label: 'Image Atlas pictures' },
    ].filter((figure) => figure.value > 0),
);
const demoSlug = computed(() => props.exams[0]?.slug ?? null);
const hasEmail = computed(() => props.email.includes('@'));

const offers = [
    {
        icon: ClipboardList,
        title: 'Exam-style MCQs',
        body: 'Practise by subject or by past paper. Unanswered MCQs come first and your place is saved.',
    },
    {
        icon: BookOpen,
        title: 'Detailed explanations',
        body: 'Why the answer is right, why the other options are wrong, and the NICE or WHO guidance where it applies.',
    },
    { icon: Timer, title: 'Timed mock exams', body: 'Sit a mock against the clock, then see your score and which subjects still need work.' },
    { icon: Stethoscope, title: 'Textbook and Image Atlas', body: 'Revise the theory by chapter and study clinical pictures next to the questions.' },
];

const principles = [
    'Every MCQ has a full explanation, not just the answer.',
    'Explanations name the NICE or WHO guidance where it applies.',
    'Students can send feedback on any MCQ, and our team reviews it.',
    'One clear price per Qbank, with no automatic renewal.',
];
</script>

<template>
    <Head title="About us">
        <meta
            name="description"
            :content="`${appName} is an online question bank for the MRCP Part 1 and MRCP Part 2 written exams: exam-style MCQs with detailed explanations, past papers and timed mocks.`"
        />
    </Head>
    <PublicLayout :app-name="appName">
        <!-- Who we are -->
        <section class="bg-gradient-to-b from-light-teal via-surface to-surface">
            <div class="mx-auto w-full max-w-5xl px-5 pb-10 pt-14 text-center md:px-8 md:pt-20">
                <p class="text-xs font-semibold uppercase tracking-widest text-dark-teal">About us</p>
                <h1 class="mx-auto mt-4 max-w-3xl text-4xl font-bold leading-tight tracking-tight text-ink sm:text-5xl">
                    Helping doctors pass the MRCP written exams
                </h1>
                <p class="mx-auto mt-5 max-w-2xl text-base leading-relaxed text-muted-strong sm:text-lg">
                    {{ appName }} is an online question bank for the MRCP Part 1 and MRCP Part 2 written exams. We help you practise with exam-style
                    MCQs, understand every answer and see exactly where you stand before exam day.
                </p>
            </div>

            <!-- Real totals, the same as on the home page. -->
            <div v-if="figures.length" class="mx-auto w-full max-w-5xl px-5 pb-12 md:px-8">
                <dl
                    class="mw-stats-band grid overflow-hidden rounded-2xl text-white shadow-lg"
                    :class="['grid-cols-1', 'grid-cols-2', 'grid-cols-3', 'grid-cols-2 md:grid-cols-4'][figures.length - 1]"
                >
                    <div
                        v-for="(figure, index) in figures"
                        :key="figure.label"
                        class="flex flex-col-reverse px-5 py-6 text-center"
                        :class="index > 0 ? 'md:border-l md:border-white/15' : ''"
                    >
                        <dt class="mt-1 text-xs font-medium text-white/80 sm:text-sm">{{ figure.label }}</dt>
                        <dd class="font-heading text-2xl font-bold tabular-nums text-white sm:text-3xl">{{ rounded(figure.value) }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        <!-- What you get -->
        <section class="bg-white py-12 md:py-16">
            <div class="mx-auto w-full max-w-5xl px-5 md:px-8">
                <h2 class="text-center text-3xl font-bold tracking-tight text-ink">What you get</h2>
                <div class="mt-10 grid gap-5 sm:grid-cols-2">
                    <article v-for="offer in offers" :key="offer.title" class="flex gap-4 rounded-card border bg-white p-6 shadow-sm">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-light-teal text-dark-teal">
                            <component :is="offer.icon" class="size-5" aria-hidden="true" />
                        </span>
                        <div>
                            <h3 class="font-heading text-lg font-semibold text-ink">{{ offer.title }}</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-muted-strong">{{ offer.body }}</p>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- Who it is for, and how we work -->
        <section class="bg-surface py-12 md:py-16">
            <div class="mx-auto grid w-full max-w-5xl gap-6 px-5 md:grid-cols-2 md:px-8">
                <div class="rounded-card border bg-white p-6 sm:p-8">
                    <h2 class="flex items-center gap-2 font-heading text-xl font-semibold text-ink">
                        <Target class="size-5 text-teal" aria-hidden="true" />Who it is for
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-muted-strong">
                        Doctors preparing for the MRCP (UK) Part 1 or Part 2 written exam, in the UK, Ireland or abroad. Each exam has its own Qbank,
                        so you pay only for the one you are sitting.
                    </p>
                    <ul v-if="exams.length" class="mt-5 space-y-2">
                        <li v-for="exam in exams" :key="exam.slug" class="flex items-center justify-between gap-3 rounded-xl bg-surface px-4 py-3">
                            <span class="font-semibold text-ink">{{ exam.name }}</span>
                            <span v-if="exam.questions" class="text-sm text-muted-strong">{{ rounded(exam.questions) }} MCQs</span>
                        </li>
                    </ul>
                </div>
                <div class="rounded-card border bg-white p-6 sm:p-8">
                    <h2 class="flex items-center gap-2 font-heading text-xl font-semibold text-ink">
                        <CheckCircle2 class="size-5 text-teal" aria-hidden="true" />How we work
                    </h2>
                    <ul class="mt-4 space-y-3">
                        <li v-for="principle in principles" :key="principle" class="flex items-start gap-3 text-sm leading-relaxed text-muted-strong">
                            <CheckCircle2 class="mt-0.5 size-4 shrink-0 text-teal" aria-hidden="true" />
                            {{ principle }}
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- Who runs the site -->
        <section v-if="ownerPerson" class="bg-white pt-12 md:pt-16">
            <div class="mx-auto w-full max-w-3xl px-5 text-center md:px-8">
                <p class="mw-eyebrow">Who runs {{ appName }}</p>
                <h2 class="mt-2 font-heading text-2xl font-bold text-ink">Owned by {{ ownerPerson }}</h2>
                <p class="mt-2 text-muted-strong">
                    {{ appName }} is owned by {{ ownerPerson }}<template v-if="ownerCompany"> and run by {{ ownerCompany }}</template
                    >.
                </p>
            </div>
        </section>

        <!-- Get in touch -->
        <section class="bg-white py-12 md:py-16">
            <div class="mx-auto w-full max-w-5xl px-5 md:px-8">
                <div
                    class="mw-stats-band flex flex-col gap-6 rounded-2xl p-8 text-white shadow-lg md:flex-row md:items-center md:justify-between md:p-10"
                >
                    <div>
                        <h2 class="text-2xl font-bold text-white sm:text-3xl">Questions? We are happy to help.</h2>
                        <p class="mt-2 text-white/85">
                            <template v-if="hasEmail">
                                Email us at
                                <a :href="'mailto:' + email" class="font-semibold text-white underline underline-offset-4">{{ email }}</a>
                                or send a message from the Contact page.
                            </template>
                            <template v-else>Send us a message from the Contact page.</template>
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <a
                            href="/contact"
                            class="inline-flex min-h-[46px] items-center gap-2 rounded-control bg-white px-5 text-sm font-semibold text-ink shadow-sm transition hover:bg-white/90"
                        >
                            <MessageSquare class="size-4" aria-hidden="true" />Contact us
                        </a>
                        <a
                            v-if="demoSlug"
                            :href="'/exams/' + demoSlug + '/demo'"
                            class="inline-flex min-h-[46px] items-center gap-2 rounded-control border border-white/40 px-5 text-sm font-semibold text-white transition hover:bg-white/10"
                        >
                            Try a free demo<ArrowRight class="size-4" aria-hidden="true" />
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
