<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowRight, Swords, Users } from 'lucide-vue-next';
import { computed } from 'vue';

/**
 * Challenge a friend: choose a subject (or all) and 5, 10 or 20 MCQs, then share the link;
 * below, the challenges you set or took (App\Services\Challenges).
 */
const props = defineProps<{
    size: number;
    sizes: number[];
    subjects: { id: number; name: string; count: number }[];
    challenges: {
        token: string;
        exam: string | null;
        subject: string | null;
        by: string;
        players: number;
        correct: number;
        answered: number;
        total: number;
        created_at: string | null;
    }[];
}>();
const page = usePage<{ errors: Record<string, string> }>();
const form = useForm<{ category_id: number | null; size: number }>({ category_id: null, size: props.size });
const error = computed(() => page.props.errors?.challenge ?? page.props.errors?.size ?? page.props.errors?.category_id);
const steps = ['Choose a subject and how many MCQs', 'Answer them yourself', 'Send the link on WhatsApp', 'Compare scores on the scoreboard'];
const day = (iso: string | null) => (iso ? new Date(iso).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' }) : '');
</script>

<template>
    <Head title="Challenge a friend" />
    <AppLayout :breadcrumbs="[{ title: 'Challenge a friend', href: '/challenges' }]">
        <div class="mx-auto w-full max-w-7xl space-y-8 p-5 md:p-8 lg:p-10">
            <section class="mw-page-hero">
                <p class="mb-2 text-xs font-semibold uppercase tracking-[0.18em] text-primary">Revise together</p>
                <h1 class="mw-page-title">Challenge a friend</h1>
                <p class="mt-3 max-w-2xl text-sm text-muted-foreground">
                    Everyone who opens your link answers the same MCQs, each in their own session, and the scoreboard shows who did best.
                </p>
                <ol class="mt-4 flex flex-wrap gap-2 text-xs">
                    <li v-for="(step, index) in steps" :key="step" class="inline-flex items-center gap-1.5 rounded-full border bg-card px-3 py-1">
                        <span class="flex size-4 items-center justify-center rounded-full bg-primary text-[10px] font-bold text-primary-foreground">{{
                            index + 1
                        }}</span>
                        {{ step }}
                    </li>
                </ol>
            </section>

            <section class="mw-card p-5 md:p-6" aria-labelledby="new-title">
                <h2 id="new-title" class="mw-card-title">New challenge</h2>
                <form class="mt-4 grid gap-5 md:grid-cols-[1fr_auto_auto] md:items-end" @submit.prevent="form.post('/challenges')">
                    <div>
                        <label for="challenge-subject" class="mb-1.5 block text-sm font-medium">Subject</label>
                        <select
                            id="challenge-subject"
                            v-model="form.category_id"
                            class="h-10 w-full rounded-md border bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                        >
                            <option :value="null">All subjects (mixed)</option>
                            <option v-for="subject in subjects" :key="subject.id" :value="subject.id">
                                {{ subject.name }} ({{ subject.count }} MCQs)
                            </option>
                        </select>
                    </div>
                    <fieldset>
                        <legend class="mb-1.5 block text-sm font-medium">MCQs</legend>
                        <div class="inline-flex rounded-lg border bg-muted/40 p-1" role="radiogroup" aria-label="Number of MCQs">
                            <button
                                v-for="option in sizes"
                                :key="option"
                                type="button"
                                role="radio"
                                :aria-checked="form.size === option"
                                class="h-8 min-w-12 rounded-md px-3 text-sm font-semibold transition"
                                :class="form.size === option ? 'bg-card text-primary shadow-sm' : 'text-muted-foreground hover:text-foreground'"
                                @click="form.size = option"
                            >
                                {{ option }}
                            </button>
                        </div>
                    </fieldset>
                    <button type="submit" class="mw-btn mw-btn-primary h-10 gap-2" :disabled="form.processing">
                        <Swords class="size-4" aria-hidden="true" />Start the challenge
                    </button>
                </form>
                <p v-if="error" class="mt-3 text-sm text-destructive">{{ error }}</p>
            </section>

            <section class="space-y-3">
                <h2 class="mw-section-title">Your challenges</h2>
                <p v-if="!challenges.length" class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                    No challenges yet. Start one and send it to your study group.
                </p>
                <ul v-else class="grid gap-3 sm:grid-cols-2">
                    <li v-for="item in challenges" :key="item.token">
                        <Link
                            :href="'/challenges/' + item.token"
                            class="flex items-center gap-4 rounded-xl border bg-card p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                        >
                            <span
                                class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-lg font-bold tabular-nums text-primary"
                            >
                                {{ item.correct }}
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-semibold">{{ item.subject ?? 'All subjects' }} · by {{ item.by }}</span>
                                <span class="mt-0.5 flex items-center gap-3 text-xs text-muted-foreground">
                                    <span>{{ item.correct }}/{{ item.total }} correct{{ item.answered < item.total ? ' so far' : '' }}</span>
                                    <span class="inline-flex items-center gap-1"><Users class="size-3" aria-hidden="true" />{{ item.players }}</span>
                                    <span>{{ day(item.created_at) }}</span>
                                </span>
                            </span>
                            <ArrowRight class="size-4 text-primary" aria-hidden="true" />
                        </Link>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
