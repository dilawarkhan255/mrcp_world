<script setup lang="ts">
import PublicQuestionCard, { type PublicQuestion } from '@/components/landing/PublicQuestionCard.vue';
import SeoHead from '@/components/SeoHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { ArrowRight, CalendarDays, Check, Copy, Facebook, MessageCircle, PlayCircle } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/**
 * Today's free MCQ of one exam part (/mrcp-part-1/mcq-of-the-day, App\Support\McqOfTheDay): a new
 * one every day (UK date), with buttons to share it on WhatsApp and Facebook.
 */
const props = defineProps<{
    appName: string;
    page: string;
    part: string;
    name: string;
    date: string;
    exam: { name: string; slug: string };
    question: PublicQuestion;
    bankTotal: number;
    other: { href: string; name: string } | null;
}>();

/** The sample questions page exists only while the exam has some (no link to a 404). */
const shared = usePage<SharedData>();
const hasSamples = computed(() => shared.props.publicPages?.[props.page]?.samples ?? true);
const result = ref<boolean | null>(null);
const copied = ref(false);
const day = computed(() =>
    new Date(props.date + 'T12:00:00').toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }),
);
const url = computed(() => (typeof window === 'undefined' ? '' : window.location.origin) + '/' + props.page + '/mcq-of-the-day');
const shareText = computed(() => `Today's ${props.name} MCQ: can you get it right? ${url.value}`);
const whatsapp = computed(() => 'https://wa.me/?text=' + encodeURIComponent(shareText.value));
const facebook = computed(() => 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url.value));
const demoHref = computed(() => ((shared.props.publicPages?.[props.page]?.demo ?? true) ? '/exams/' + props.exam.slug + '/demo' : '/#subjects'));
const signUpHref = computed(() => '/register?exam=' + props.exam.slug);
const more = computed(() =>
    props.bankTotal >= 100 ? (Math.floor(props.bankTotal / 50) * 50).toLocaleString('en-GB') + '+' : String(props.bankTotal),
);

async function copy() {
    try {
        await navigator.clipboard.writeText(url.value);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2000);
    } catch {
        // Clipboard blocked: nothing to do, the address is in the browser bar.
    }
}
</script>

<template>
    <SeoHead :fallback="`${name} MCQ of the Day`" />
    <PublicLayout :app-name="appName" :demo-href="demoHref">
        <section class="bg-gradient-to-b from-light-teal via-surface to-surface">
            <div class="mx-auto w-full max-w-4xl px-5 pb-8 pt-12 text-center md:px-8 md:pt-16">
                <nav aria-label="Breadcrumb" class="flex flex-wrap justify-center gap-1.5 text-xs text-muted-soft">
                    <a href="/" class="hover:underline">Home</a> <span aria-hidden="true">/</span>
                    <a :href="'/' + page" class="hover:underline">{{ name }} Question Bank</a> <span aria-hidden="true">/</span>
                    <span class="text-ink">MCQ of the day</span>
                </nav>
                <p class="mt-5 inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-widest text-dark-teal">
                    <CalendarDays class="size-4" aria-hidden="true" />{{ day }}
                </p>
                <h1 class="mx-auto mt-3 max-w-3xl text-4xl font-bold leading-tight tracking-tight text-ink sm:text-5xl">{{ name }} MCQ of the day</h1>
                <p class="mx-auto mt-4 max-w-2xl text-base leading-relaxed text-muted-strong sm:text-lg">
                    A new exam-style question every day, free. Choose your answer, then read the full explanation.
                </p>
            </div>
        </section>

        <main class="mx-auto w-full max-w-4xl space-y-6 px-5 pb-12 md:px-8">
            <PublicQuestionCard :question="question" label="Today's question" @answered="(_key, correct) => (result = correct)" />

            <section class="rounded-2xl border bg-white p-5 shadow-sm sm:p-6" aria-labelledby="share-title">
                <h2 id="share-title" class="font-semibold text-ink">
                    <template v-if="result === true">Well done! Challenge your friends</template>
                    <template v-else-if="result === false">Share it: can your friends get it right?</template>
                    <template v-else>Share today's question</template>
                </h2>
                <p class="mt-1 text-sm text-muted-strong">A new {{ name }} question comes every day. Come back tomorrow.</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a :href="whatsapp" target="_blank" rel="noopener" class="mw-btn mw-btn-secondary h-10 gap-2"
                        ><MessageCircle class="size-4" aria-hidden="true" />WhatsApp</a
                    >
                    <a :href="facebook" target="_blank" rel="noopener" class="mw-btn mw-btn-secondary h-10 gap-2"
                        ><Facebook class="size-4" aria-hidden="true" />Facebook</a
                    >
                    <button type="button" class="mw-btn mw-btn-secondary h-10 gap-2" @click="copy">
                        <component :is="copied ? Check : Copy" class="size-4" aria-hidden="true" />{{ copied ? 'Copied' : 'Copy link' }}
                    </button>
                </div>
                <p v-if="other" class="mt-4 text-sm">
                    <a :href="other.href" class="font-semibold text-dark-teal hover:underline">{{ other.name }} MCQ of the day →</a>
                </p>
            </section>

            <section class="rounded-2xl border bg-white p-6 text-center shadow-sm sm:p-8" aria-labelledby="more-title">
                <h2 id="more-title" class="text-2xl font-bold text-ink">Want more than one a day?</h2>
                <p class="mx-auto mt-3 max-w-xl text-muted-strong">
                    {{ more }} {{ name }} MCQs by subject and past paper, timed mock exams and progress tracking, with a detailed explanation for
                    every answer.
                </p>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <a :href="signUpHref" class="mw-btn mw-btn-primary gap-2"
                        >Get the full {{ name }} bank<ArrowRight class="size-4" aria-hidden="true"
                    /></a>
                    <a v-if="hasSamples" :href="'/' + page + '/sample-questions'" class="mw-btn mw-btn-secondary gap-2"
                        ><PlayCircle class="size-4" aria-hidden="true" />Free sample questions</a
                    >
                </div>
            </section>
        </main>
    </PublicLayout>
</template>
