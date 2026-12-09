<script setup lang="ts">
import ThemeToggle from '@/components/landing/ThemeToggle.vue';
import { sectionLinks } from '@/content/public-nav';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { LayoutGrid, Menu, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * The public top bar (sticky): logo (home), Home, Features, Subjects, Pricing, FAQ,
 * Log in and the "Start free demo" button, plus a light/dark switch on pages
 * that follow the visitor's theme (allowDark). There is no inline login form: a
 * student logs in from the Log in page.
 */
const props = withDefaults(defineProps<{ appName: string; demoHref?: string; allowDark?: boolean }>(), {
    demoHref: '/#subjects',
    allowDark: false,
});
const page = usePage<SharedData>();
const signedIn = computed(() => !!page.props.auth?.user);
const open = ref(false);
const links = sectionLinks;

/** The link of the section in the address bar is marked; Home when there is none. */
const current = ref('/');
const syncCurrent = () => {
    current.value = window.location.pathname === '/' ? (window.location.hash ? '/' + window.location.hash : '/') : '';
};
onMounted(() => {
    syncCurrent();
    window.addEventListener('hashchange', syncCurrent);
});
onBeforeUnmount(() => window.removeEventListener('hashchange', syncCurrent));
const isCurrent = (href: string) => current.value === href;
</script>
<template>
    <header class="sticky top-0 z-40 border-b bg-background/90 backdrop-blur supports-[backdrop-filter]:bg-background/75">
        <div class="mx-auto flex h-16 w-full max-w-6xl items-center gap-3 px-5 sm:gap-6 md:h-[72px] md:px-8">
            <!-- The logo always goes back to the home page. -->
            <a href="/" class="flex shrink-0 items-center" :aria-label="props.appName + ', home page'">
                <img src="/brand/mrcp-world-logo.trim.png" :alt="props.appName" class="h-11 w-auto object-contain md:h-12 dark:hidden" height="48" />
                <img src="/brand/mrcp-world-logo.dark.png" alt="" class="hidden h-11 w-auto object-contain md:h-12 dark:block" height="48" />
            </a>

            <nav aria-label="Primary" class="hidden items-center gap-1 lg:flex">
                <a
                    v-for="link in links"
                    :key="link.href"
                    :href="link.href"
                    :aria-current="isCurrent(link.href) ? 'page' : undefined"
                    class="rounded-lg px-3 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-foreground"
                    :class="isCurrent(link.href) ? 'bg-accent text-foreground' : 'text-muted-foreground'"
                    >{{ link.label }}</a
                >
            </nav>

            <!-- The light/dark switch only where the page follows the theme (the landing page). -->
            <ThemeToggle v-if="props.allowDark" class="ml-auto" />

            <div class="hidden items-center gap-2 sm:flex" :class="{ 'ml-auto': !props.allowDark }">
                <a v-if="signedIn" href="/dashboard" class="mw-btn mw-btn-primary"><LayoutGrid class="size-4" aria-hidden="true" />Dashboard</a>
                <template v-else>
                    <a href="/login" class="mw-btn mw-btn-ghost">Log in</a>
                    <a :href="props.demoHref" class="mw-btn mw-btn-primary">Start free demo</a>
                </template>
            </div>

            <button
                type="button"
                class="inline-flex size-11 items-center justify-center rounded-lg border text-foreground sm:ml-0 lg:hidden"
                :class="{ 'ml-auto': !props.allowDark }"
                :aria-expanded="open"
                aria-controls="public-menu"
                :aria-label="open ? 'Close menu' : 'Open menu'"
                @click="open = !open"
            >
                <X v-if="open" class="size-5" aria-hidden="true" /><Menu v-else class="size-5" aria-hidden="true" />
            </button>
        </div>

        <!-- Small screens: the same links and buttons in a panel. -->
        <nav v-show="open" id="public-menu" aria-label="Menu" class="border-t bg-background px-5 pb-5 pt-2 lg:hidden">
            <a
                v-for="link in links"
                :key="link.href"
                :href="link.href"
                :aria-current="isCurrent(link.href) ? 'page' : undefined"
                class="block rounded-lg px-3 py-3 text-base font-medium text-foreground hover:bg-accent"
                :class="{ 'bg-accent': isCurrent(link.href) }"
                @click="open = false"
                >{{ link.label }}</a
            >
            <div class="mt-3 grid grid-cols-2 gap-3 sm:hidden">
                <a v-if="signedIn" href="/dashboard" class="mw-btn mw-btn-primary col-span-2">Dashboard</a>
                <template v-else>
                    <a href="/login" class="mw-btn mw-btn-secondary">Log in</a>
                    <a :href="props.demoHref" class="mw-btn mw-btn-primary">Start free demo</a>
                    <a href="/#pricing" class="mw-btn mw-btn-ghost col-span-2" @click="open = false">View plans</a>
                </template>
            </div>
        </nav>
    </header>
</template>
