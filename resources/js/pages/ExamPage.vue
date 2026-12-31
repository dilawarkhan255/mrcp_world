<script setup lang="ts">
import ExplanationSample from '@/components/landing/ExplanationSample.vue';
import SeoHead from '@/components/SeoHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { SharedData } from '@/types';
import type { LandingSample } from '@/types/landing';
import { usePage } from '@inertiajs/vue3';
import { ArrowRight, ChevronDown, PlayCircle } from 'lucide-vue-next';
import { computed } from 'vue';

/**
 * The public page of one exam (/mrcp-part-1, /mrcp-part-2): what is specific to that exam (its
 * totals, subjects, format, an explanation other than the home page's, plans and questions),
 * not the general text of the home page (App\Support\ExamPage).
 */
const props = defineProps<{
    appName: string;
    part: string;
    name: string;
    exam: { name: string; slug: string };
    qbank: string;
    page: string;
    stats: { questions: number; papers: number; paper_questions?: number; subjects: number; chapters: number; images: number };
    demo: number;
    subjects: { name: string; questions: number }[];
    plans: { duration: string; price: string }[];
    faq: { q: string; a: string }[];
    sample: LandingSample | null;
    other: { url: string; name: string } | null;
}>();

/** Which of this exam's free pages exist (no link to a 404). */
const shared = usePage<SharedData>();
const hasSamples = computed(() => shared.props.publicPages?.[props.page]?.samples ?? true);
const hasDaily = computed(() => shared.props.publicPages?.[props.page]?.daily ?? true);

/** 5,291 → "5,250+"; small numbers stay exact. */
function rounded(value: number): string {
    return value >= 100 ? (Math.floor(value / 50) * 50).toLocaleString('en-GB') + '+' : value.toLocaleString('en-GB');
}
const figures = computed(() =>
    [
        { value: props.stats.questions, label: 'MCQs with full explanations' },
        { value: props.stats.paper_questions ?? 0, label: 'Past paper MCQs' },
        { value: props.stats.subjects, label: 'Subjects' },
        { value: props.stats.chapters, label: 'Textbook chapters' },
    ].filter((figure) => figure.value > 0),
);
// No free demo MCQs yet: the demo buttons say "Demo coming soon" and the top bar goes to the exam cards.
const demoHref = computed(() => (props.demo > 0 ? '/exams/' + props.exam.slug + '/demo' : '/#subjects'));
const signUpHref = computed(() => '/register?exam=' + props.exam.slug);
</script>

<template>
    <SeoHead :fallback="`${name} Question Bank`" />
    <PublicLayout :app-name="appName" :demo-href="demoHref">
        <!-- Hero -->
        <section class="bg-gradient-to-b from-light-teal via-surface to-surface">
            <div class="mx-auto w-full max-w-5xl px-5 pb-10 pt-12 text-center md:px-8 md:pt-16">
                <nav aria-label="Breadcrumb" class="flex justify-center gap-1.5 text-xs text-muted-soft">
                    <a href="/" class="hover:underline">Home</a> <span aria-hidden="true">/</span>
                    <span class="text-ink">{{ name }} Question Bank</span>
                </nav>
                <p class="mt-5 text-xs font-semibold uppercase tracking-widest text-dark-teal">MRCP (UK) {{ part }} written exam</p>
                <h1 class="mx-auto mt-3 max-w-3xl text-4xl font-bold leading-tight tracking-tight text-ink sm:text-5xl">{{ name }} Question Bank</h1>
                <p class="mx-auto mt-5 max-w-2xl text-base leading-relaxed text-muted-strong sm:text-lg">
                    <template v-if="stats.questions">{{ rounded(stats.questions) }} exam-style</template><template v-else>Exam-style</template> MCQs
                    for the MRCP {{ part }} written exam, with detailed explanations that cite NICE and WHO guidance where it applies. Practise by
                    subject or past paper, and sit a full mock exam of two 100-question papers with the official subject mix.
                </p>
                <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                    <span
                        v-if="demo === 0"
                        aria-disabled="true"
                        class="mw-btn mw-btn-secondary mw-btn-lg cursor-not-allowed gap-2 border-dashed opacity-80"
                        ><PlayCircle class="size-5" aria-hidden="true" />Demo coming soon</span
                    >
                    <a v-else :href="demoHref" class="mw-btn mw-btn-primary mw-btn-lg gap-2"
                        ><PlayCircle class="size-5" aria-hidden="true" />Try free {{ name }} questions</a
                    >
                    <a
                        href="#plans"
                        class="inline-flex min-h-[48px] items-center rounded-control border border-border bg-white px-6 text-base font-semibold text-ink shadow-sm transition hover:border-amber"
                        >See plans</a
                    >
                </div>
                <p v-if="demo" class="mt-3 text-sm text-muted-soft">
                    {{ demo }} free questions with answers and explanations, no account needed.
                    <a v-if="hasSamples" :href="'/' + page + '/sample-questions'" class="font-semibold text-dark-teal hover:underline"
                        >Read the sample questions</a
                    >
                    <template v-if="hasSamples && hasDaily"> · </template>
                    <a v-if="hasDaily" :href="'/' + page + '/mcq-of-the-day'" class="font-semibold text-dark-teal hover:underline"
                        >Today's MCQ of the day</a
                    >
                </p>
            </div>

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

        <!-- Subjects -->
        <section v-if="subjects.length" class="bg-white py-12 md:py-16">
            <div class="mx-auto w-full max-w-5xl px-5 md:px-8">
                <h2 class="text-center text-3xl font-bold tracking-tight text-ink">{{ name }} subjects</h2>
                <p class="mx-auto mt-3 max-w-2xl text-center text-muted-strong">
                    The subjects in the {{ name }} Qbank, with the number of MCQs in each.
                </p>
                <ul class="mt-8 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                    <li
                        v-for="subject in subjects"
                        :key="subject.name"
                        class="flex items-center justify-between gap-3 rounded-xl border bg-white px-4 py-3"
                    >
                        <span class="font-medium text-ink">{{ subject.name }}</span>
                        <span class="shrink-0 rounded-full bg-light-teal px-2.5 py-0.5 text-xs font-semibold text-dark-teal"
                            >{{ subject.questions }} MCQs</span
                        >
                    </li>
                </ul>
            </div>
        </section>

        <!-- A real explanation of this exam -->
        <ExplanationSample v-if="sample" :sample="sample" />

        <!-- Plans -->
        <section id="plans" class="scroll-mt-24 bg-surface py-12 md:py-16">
            <div class="mx-auto w-full max-w-3xl px-5 md:px-8">
                <h2 class="text-center text-3xl font-bold tracking-tight text-ink">{{ name }} plans</h2>
                <p class="mt-3 text-center text-muted-strong">Pay once. Nothing renews on its own.</p>
                <div v-if="plans.length" class="mt-8 grid gap-4 sm:grid-cols-2">
                    <div
                        v-for="plan in plans"
                        :key="plan.duration"
                        class="flex flex-col items-center rounded-2xl border bg-white p-6 text-center shadow-sm"
                    >
                        <p class="text-sm font-semibold uppercase tracking-wide text-muted-soft">{{ plan.duration }}</p>
                        <p class="mt-2 font-heading text-4xl font-bold text-ink">{{ plan.price }}</p>
                        <a :href="signUpHref" class="mw-btn mw-btn-primary mt-5 w-full gap-2"
                            >Subscribe<ArrowRight class="size-4" aria-hidden="true"
                        /></a>
                    </div>
                </div>
                <p v-else class="mt-8 rounded-xl border border-dashed bg-white p-6 text-center text-muted-soft">
                    Plans are being set up. Check back shortly.
                </p>
                <p class="mt-6 text-center text-sm">
                    <a href="/how-to-subscribe" class="font-semibold text-teal hover:underline">How to subscribe in 4 steps →</a>
                </p>
            </div>
        </section>

        <!-- Questions people ask -->
        <section class="bg-white py-12 md:py-16">
            <div class="mx-auto w-full max-w-3xl px-5 md:px-8">
                <h2 class="text-center text-3xl font-bold tracking-tight text-ink">{{ name }} questions answered</h2>
                <div class="mt-8 divide-y rounded-2xl border bg-white">
                    <details v-for="item in faq" :key="item.q" class="group px-5 py-4">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-ink">
                            {{ item.q }}<ChevronDown class="size-4 shrink-0 transition group-open:rotate-180" aria-hidden="true" />
                        </summary>
                        <p class="mt-2 text-sm leading-relaxed text-muted-strong">{{ item.a }}</p>
                    </details>
                </div>
            </div>
        </section>

        <!-- Start -->
        <section class="bg-white pb-14">
            <div class="mx-auto w-full max-w-5xl px-5 md:px-8">
                <div
                    class="mw-stats-band flex flex-col gap-6 rounded-2xl p-8 text-white shadow-lg md:flex-row md:items-center md:justify-between md:p-10"
                >
                    <div>
                        <h2 class="text-2xl font-bold text-white sm:text-3xl">Start your {{ name }} revision today</h2>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <a
                            v-if="demo > 0"
                            :href="demoHref"
                            class="inline-flex min-h-[46px] items-center gap-2 rounded-control bg-white px-5 text-sm font-semibold text-ink shadow-sm transition hover:bg-white/90"
                            >Try a free demo</a
                        >
                        <span
                            v-else
                            aria-disabled="true"
                            class="inline-flex min-h-[46px] cursor-not-allowed items-center gap-2 rounded-control border border-dashed border-white/50 px-5 text-sm font-semibold text-white/90"
                            >Demo coming soon</span
                        >
                        <a
                            :href="signUpHref"
                            class="inline-flex min-h-[46px] items-center gap-2 rounded-control border border-white/40 px-5 text-sm font-semibold text-white transition hover:bg-white/10"
                            >Sign up<ArrowRight class="size-4" aria-hidden="true"
                        /></a>
                    </div>
                </div>
                <p v-if="other" class="mt-6 text-center text-sm text-muted-strong">
                    Sitting the other part? See the
                    <a :href="other.url" class="font-semibold text-teal hover:underline">{{ other.name }} Question Bank</a>.
                </p>
            </div>
        </section>
    </PublicLayout>
</template>
