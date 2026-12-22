<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Check, Copy, Crown, MessageCircle, PlayCircle, Swords } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** One challenge: its scoreboard, the link to share and the student's own go. */
const props = defineProps<{
    challenge: {
        token: string;
        link: string;
        exam: string | null;
        subject: string | null;
        by: string;
        mine: boolean;
        size: number;
        created_at: string | null;
    };
    /** The creator's score, shown to friends once the creator finished. */
    target: { correct: number; total: number } | null;
    scoreboard: { name: string; me: boolean; answered: number; correct: number; total: number; finished: boolean }[];
    session: number | null;
    canTake: boolean;
}>();
const page = usePage<{ errors: Record<string, string> }>();
const form = useForm({});
const copied = ref(false);
const me = computed(() => props.scoreboard.find((row) => row.me));
const message = computed(() => {
    const score = me.value?.finished ? `I scored ${me.value.correct}/${me.value.total}. ` : '';
    const topic = props.challenge.subject ? ` on ${props.challenge.subject}` : '';
    return `${score}Can you beat me? ${props.challenge.size} ${props.challenge.exam ?? 'MRCP'} MCQs${topic}: ${props.challenge.link}`;
});
const whatsapp = computed(() => 'https://wa.me/?text=' + encodeURIComponent(message.value));

async function copy() {
    try {
        await navigator.clipboard.writeText(props.challenge.link);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2000);
    } catch {
        (document.getElementById('challenge-link') as HTMLInputElement | null)?.select();
    }
}
</script>

<template>
    <Head title="Challenge" />
    <AppLayout
        :breadcrumbs="[
            { title: 'Challenge a friend', href: '/challenges' },
            { title: 'Scoreboard', href: '/challenges/' + challenge.token },
        ]"
    >
        <div class="mx-auto w-full max-w-7xl space-y-6 p-5 md:p-8 lg:p-10">
            <section class="mw-page-hero">
                <p class="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-primary">
                    <Swords class="size-4" aria-hidden="true" />Challenge
                </p>
                <h1 class="mw-page-title">{{ challenge.mine ? 'Your challenge' : challenge.by + ' challenged you' }}</h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    {{ challenge.size }} {{ challenge.exam }} MCQs{{ challenge.subject ? ' in ' + challenge.subject : ' from all subjects' }}.
                    Everyone answers the same MCQs.
                    <template v-if="target"
                        >Score to beat: <strong class="text-foreground">{{ target.correct }}/{{ target.total }}</strong
                        >.</template
                    >
                </p>

                <div class="mt-5 flex flex-wrap gap-2">
                    <Link v-if="session" :href="'/questions/sessions/' + session" class="mw-btn mw-btn-primary gap-2">
                        <PlayCircle class="size-4" aria-hidden="true" />{{ me?.finished ? 'Review your answers' : 'Answer your MCQs' }}
                    </Link>
                    <button
                        v-else-if="canTake"
                        type="button"
                        class="mw-btn mw-btn-primary gap-2"
                        :disabled="form.processing"
                        @click="form.post(`/challenges/${challenge.token}/take`)"
                    >
                        <PlayCircle class="size-4" aria-hidden="true" />Take the challenge
                    </button>
                    <p v-else class="rounded-lg border border-dashed px-4 py-2 text-sm text-muted-foreground">
                        This challenge is from the {{ challenge.exam }} Qbank.
                        <Link href="/subscription" class="font-semibold text-primary hover:underline">Subscribe</Link> to take it.
                    </p>
                </div>
                <p v-if="page.props.errors?.challenge" class="mt-2 text-sm text-destructive">{{ page.props.errors.challenge }}</p>
            </section>

            <section class="mw-card p-5 md:p-6" aria-labelledby="share-title">
                <h2 id="share-title" class="mw-card-title">Send it to your friends</h2>
                <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                    <label for="challenge-link" class="sr-only">Challenge link</label>
                    <input
                        id="challenge-link"
                        :value="challenge.link"
                        readonly
                        class="h-10 min-w-0 flex-1 rounded-md border bg-muted/40 px-3 text-sm"
                    />
                    <button type="button" class="mw-btn mw-btn-secondary h-10 gap-2" @click="copy">
                        <component :is="copied ? Check : Copy" class="size-4" aria-hidden="true" />{{ copied ? 'Copied' : 'Copy link' }}
                    </button>
                    <a :href="whatsapp" target="_blank" rel="noopener" class="mw-btn mw-btn-primary h-10 gap-2"
                        ><MessageCircle class="size-4" aria-hidden="true" />Share on WhatsApp</a
                    >
                </div>
                <p class="mt-2 text-xs text-muted-foreground">Friends need an account with this Qbank to take part.</p>
            </section>

            <section class="mw-card overflow-hidden" aria-labelledby="board-title">
                <h2 id="board-title" class="border-b px-5 py-3 font-semibold">Scoreboard</h2>
                <ol>
                    <li
                        v-for="(row, index) in scoreboard"
                        :key="index"
                        class="flex items-center gap-4 border-b px-5 py-3 last:border-0"
                        :class="row.me ? 'bg-primary/5' : ''"
                    >
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-bold"
                            :class="index === 0 && row.answered ? 'bg-amber-soft text-amber' : 'bg-muted text-muted-foreground'"
                        >
                            <Crown v-if="index === 0 && row.answered" class="size-4" aria-label="First" />
                            <template v-else>{{ index + 1 }}</template>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium">{{ row.name }}{{ row.me ? ' (you)' : '' }}</span>
                            <span class="text-xs text-muted-foreground">{{
                                row.finished ? 'Finished' : `${row.answered} of ${row.total} answered`
                            }}</span>
                        </span>
                        <span class="text-lg font-bold tabular-nums"
                            >{{ row.correct }}<span class="text-sm font-normal text-muted-foreground">/{{ row.total }}</span></span
                        >
                    </li>
                </ol>
            </section>
        </div>
    </AppLayout>
</template>
