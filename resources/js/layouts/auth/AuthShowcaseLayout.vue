<script setup lang="ts">
import RealFigures from '@/components/auth/RealFigures.vue';
import TryQuestion, { type TrySample } from '@/components/auth/TryQuestion.vue';
import { APP_NAME } from '@/lib/brand';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * Login and sign-up (2026-12-24): the form on one side, and beside it one real free MCQ the
 * visitor can answer there and then, with the site's real totals. On a phone the form comes
 * first and the question under it.
 */
const props = defineProps<{
    mode: 'register' | 'login';
    sample?: TrySample | null;
    totals?: { questions: number; papers: number; chapters: number; images: number } | null;
}>();

const more = computed(() => {
    const n = props.totals?.questions ?? 0;
    return n >= 100 ? (Math.floor(n / 50) * 50).toLocaleString('en-GB') + '+' : '';
});

/** From the question to the form: on a phone it is above, so scroll up and focus the first field. */
function toForm() {
    const form = document.getElementById('auth-form');
    form?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    window.setTimeout(
        () => form?.querySelector<HTMLInputElement>('input:not([type=radio]):not([type=checkbox])')?.focus({ preventScroll: true }),
        400,
    );
}
</script>

<template>
    <div class="relative min-h-svh overflow-hidden bg-background">
        <div class="mw-auth-backdrop" aria-hidden="true" />
        <header class="relative mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-5 py-4 md:px-8">
            <Link :href="route('home')" class="inline-flex" :aria-label="APP_NAME + ', home page'">
                <img src="/brand/mrcp-world-logo.trim.png" :alt="APP_NAME" class="h-12 w-auto object-contain dark:hidden" height="48" />
                <img src="/brand/mrcp-world-logo.dark.png" :alt="APP_NAME" class="hidden h-12 w-auto object-contain dark:block" height="48" />
            </Link>
            <p class="text-sm text-muted-foreground">
                <template v-if="mode === 'register'"
                    ><span class="hidden sm:inline">Already have an account? </span
                    ><Link :href="route('login')" class="font-semibold text-primary hover:underline">Log in</Link></template
                >
                <template v-else
                    ><span class="hidden sm:inline">New to {{ APP_NAME }}? </span
                    ><Link :href="route('register')" class="font-semibold text-primary hover:underline">Create an account</Link></template
                >
            </p>
        </header>

        <main
            class="relative mx-auto grid w-full max-w-6xl items-start gap-8 px-5 pb-12 pt-2 md:px-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,27rem)] lg:gap-12 lg:pt-8"
        >
            <!-- The form (first on a phone). -->
            <div id="auth-form" class="order-1 scroll-mt-4 lg:order-2">
                <div class="relative overflow-hidden rounded-2xl border bg-card p-6 shadow-xl shadow-slate-900/5 sm:p-7">
                    <span class="mw-logo-line absolute inset-x-0 top-0 h-1" aria-hidden="true" />
                    <slot />
                </div>
                <p class="mt-4 text-center text-xs text-muted-foreground">
                    <Link :href="route('legal.terms')" class="hover:text-foreground">Terms</Link>
                    <span class="mx-2">·</span>
                    <Link :href="route('legal.privacy')" class="hover:text-foreground">Privacy</Link>
                    <span class="mx-2">·</span>
                    <Link :href="route('legal.refunds')" class="hover:text-foreground">Refunds</Link>
                </p>
            </div>

            <!-- The showcase: a real question to try and the real totals. -->
            <section class="order-2 space-y-5 lg:order-1" aria-labelledby="showcase-title">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-primary">MRCP Part 1 · MRCP Part 2</p>
                    <h2 id="showcase-title" class="mt-2 text-3xl font-bold leading-tight tracking-tight sm:text-4xl">
                        <template v-if="mode === 'register'"
                            >See how we teach.<br /><span class="mw-auth-strong-text">Answer one now.</span></template
                        >
                        <template v-else>Welcome back.<br /><span class="mw-auth-strong-text">Warm up with one question.</span></template>
                    </h2>
                </div>
                <TryQuestion
                    v-if="sample"
                    :sample="sample"
                    :more="more"
                    :cta="mode === 'register' ? 'Sign up to unlock' : 'Log in for'"
                    @unlock="toForm"
                />
                <RealFigures v-if="totals" :totals="totals" />
            </section>
        </main>
    </div>
</template>
