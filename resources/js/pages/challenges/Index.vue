<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowRight, Swords, Users } from 'lucide-vue-next';
import { computed } from 'vue';

/** Challenge a friend: start a challenge and see the ones you took (App\Services\Challenges). */
defineProps<{
    size: number;
    challenges: {
        token: string;
        exam: string | null;
        by: string;
        players: number;
        correct: number;
        answered: number;
        total: number;
        created_at: string | null;
    }[];
}>();
const page = usePage<{ errors: Record<string, string> }>();
const form = useForm({});
const error = computed(() => page.props.errors?.challenge);
const day = (iso: string | null) => (iso ? new Date(iso).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' }) : '');
</script>

<template>
    <Head title="Challenge a friend" />
    <AppLayout :breadcrumbs="[{ title: 'Challenge a friend', href: '/challenges' }]">
        <div class="mx-auto w-full max-w-5xl space-y-8 p-5 md:p-8 lg:p-10">
            <section class="relative overflow-hidden rounded-2xl border bg-card p-6 shadow-sm md:p-8">
                <span class="brand-rainbow absolute inset-x-0 top-0 h-1" aria-hidden="true" />
                <div class="flex flex-wrap items-center justify-between gap-6">
                    <div class="max-w-xl">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-[0.18em] text-primary">Revise together</p>
                        <h1 class="mw-page-title">Challenge a friend</h1>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Get {{ size }} random MCQs from the main bank, answer them, then send the link. Everyone who opens it answers the same
                            {{ size }} MCQs and the scoreboard shows who did best.
                        </p>
                    </div>
                    <button type="button" class="mw-btn mw-btn-primary gap-2" :disabled="form.processing" @click="form.post('/challenges')">
                        <Swords class="size-4" aria-hidden="true" />New challenge
                    </button>
                </div>
                <p v-if="error" class="mt-4 text-sm text-destructive">{{ error }}</p>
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
                                <span class="block truncate font-semibold">{{ item.exam }} · by {{ item.by }}</span>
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
