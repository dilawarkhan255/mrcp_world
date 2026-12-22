<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle2, LogIn, Swords, Target, UserPlus, Users } from 'lucide-vue-next';

/**
 * A friend's challenge link opened by a visitor or by a student without a package
 * (ChallengeController::invite): who sent it, the subject, the score to beat and how to join.
 * No MCQ is shown here.
 */
defineProps<{
    appName: string;
    challenge: { by: string; exam: string | null; subject: string | null; size: number; players: number };
    target: { correct: number; total: number } | null;
    loggedIn: boolean;
    registerUrl: string;
}>();
</script>

<template>
    <Head :title="'Challenge from ' + challenge.by" />
    <PublicLayout :app-name="appName">
        <main class="mw-container py-12 md:py-16">
            <div class="mx-auto max-w-xl rounded-2xl border bg-card p-6 text-center shadow-sm md:p-10">
                <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-primary/10 text-primary">
                    <Swords class="size-7" aria-hidden="true" />
                </span>
                <p class="mt-5 text-xs font-semibold uppercase tracking-[0.18em] text-primary">You have been challenged</p>
                <h1 class="mt-2 text-2xl font-bold md:text-3xl">{{ challenge.by }} challenged you</h1>
                <p class="mt-3 text-muted-foreground">
                    {{ challenge.size }} {{ challenge.exam ?? 'MRCP' }} MCQs{{ challenge.subject ? ' in ' + challenge.subject : '' }}. Everyone
                    answers the same MCQs and the scoreboard shows who did best.
                </p>

                <dl class="mt-6 grid grid-cols-3 gap-2 text-sm">
                    <div class="rounded-xl bg-muted/50 p-3">
                        <dt class="text-xs text-muted-foreground">MCQs</dt>
                        <dd class="mt-1 text-lg font-bold tabular-nums">{{ challenge.size }}</dd>
                    </div>
                    <div class="rounded-xl bg-muted/50 p-3">
                        <dt class="flex items-center justify-center gap-1 text-xs text-muted-foreground">
                            <Target class="size-3" aria-hidden="true" />Score to beat
                        </dt>
                        <dd class="mt-1 text-lg font-bold tabular-nums">{{ target ? target.correct + '/' + target.total : '—' }}</dd>
                    </div>
                    <div class="rounded-xl bg-muted/50 p-3">
                        <dt class="flex items-center justify-center gap-1 text-xs text-muted-foreground">
                            <Users class="size-3" aria-hidden="true" />Players
                        </dt>
                        <dd class="mt-1 text-lg font-bold tabular-nums">{{ challenge.players }}</dd>
                    </div>
                </dl>

                <div v-if="loggedIn" class="mt-8 space-y-3">
                    <Link href="/subscription" class="mw-btn mw-btn-primary w-full gap-2">Choose a package to take it</Link>
                    <p class="text-xs text-muted-foreground">The challenge waits on your dashboard once your package is active.</p>
                </div>
                <div v-else class="mt-8 space-y-3">
                    <a :href="registerUrl" class="mw-btn mw-btn-primary w-full gap-2"
                        ><UserPlus class="size-4" aria-hidden="true" />Sign up to accept</a
                    >
                    <Link href="/login" class="mw-btn mw-btn-secondary w-full gap-2"
                        ><LogIn class="size-4" aria-hidden="true" />I have an account: log in</Link
                    >
                </div>

                <ul class="mt-8 space-y-2 text-left text-sm text-muted-foreground">
                    <li class="flex gap-2">
                        <CheckCircle2 class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />Each answer comes with a full explanation.
                    </li>
                    <li class="flex gap-2">
                        <CheckCircle2 class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />Only first names show on the scoreboard.
                    </li>
                    <li class="flex gap-2">
                        <CheckCircle2 class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />You need the
                        {{ challenge.exam ?? 'MRCP' }} Qbank to take part.
                    </li>
                </ul>
            </div>
        </main>
    </PublicLayout>
</template>
