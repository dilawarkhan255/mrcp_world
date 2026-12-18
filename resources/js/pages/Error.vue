<script setup lang="ts">
import { APP_NAME } from '@/lib/brand';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
/**
 * Error page for 403, 404, 419, 429, 500 and 503 (bootstrap/app.php). It needs no shared props:
 * a missing route is answered before the session and the Inertia middleware run.
 */
const props = defineProps<{ status: number; title?: string; text?: string }>();
const copy: Record<number, { title: string; text: string }> = {
    403: { title: 'You do not have access to this page', text: 'Your account cannot open this page. If you think this is a mistake, contact us.' },
    404: { title: 'Page not found', text: 'The page you are looking for does not exist or has moved.' },
    419: {
        title: 'This page has expired',
        text: 'You were away for a while, so the form expired for your security. Go back, refresh the page and try again.',
    },
    429: { title: 'Too many requests', text: 'Please wait a minute and try again.' },
    500: { title: 'Something went wrong', text: 'An error happened on our side. It has been logged; please try again in a moment.' },
    503: { title: 'Back shortly', text: 'We are updating the site. Please try again in a few minutes.' },
};
/** A page may give its own title and text (for example the reading pause of App\Http\Middleware\WatchContentReads). */
const message = computed(() => {
    const base = copy[props.status] ?? copy[500];
    return { title: props.title ?? base.title, text: props.text ?? base.text };
});
function back() {
    if (window.history.length > 1) window.history.back();
    else window.location.href = '/';
}
</script>
<template>
    <Head :title="message.title" />
    <div class="force-light flex min-h-screen flex-col items-center justify-center bg-surface px-6 py-16 text-center text-ink [color-scheme:light]">
        <a href="/" class="mb-10 inline-flex items-center gap-2">
            <img src="/brand/mrcp-world-mark.trim.png" alt="" class="size-10 object-contain" width="40" height="40" />
            <span class="font-heading text-lg font-semibold">{{ APP_NAME }}</span>
        </a>
        <p class="font-heading text-6xl font-bold tracking-tight text-dark-teal">{{ status }}</p>
        <h1 class="mw-page-title mt-4 font-heading">{{ message.title }}</h1>
        <p class="mt-3 max-w-md text-muted-strong">{{ message.text }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <button
                type="button"
                class="rounded-control border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold hover:bg-light-teal"
                @click="back"
            >
                Go back
            </button>
            <a href="/" class="rounded-control bg-dark-teal px-5 py-2.5 text-sm font-semibold text-white hover:opacity-90">Home page</a>
            <a href="/contact" class="px-3 py-2.5 text-sm font-semibold text-dark-teal hover:underline">Contact us</a>
        </div>
    </div>
</template>
