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
        <div class="mx-auto flex h-16 w-full max-w-[1280px] items-center gap-4 px-5 md:h-[72px] md:px-8">
            <!-- The logo always goes back to the home page. -->
            <a href="/" class="flex shrink-0 items-center" :aria-label="props.appName + ', home page'">
                <img src="/brand/mrcp-world-logo.trim.png" :alt="props.appName" class="h-11 w-auto object-contain md:h-12 dark:hidden" height="48" />
                <img src="/brand/mrcp-world-logo.dark.png" alt="" class="hidden h-11 w-auto object-contain md:h-12 dark:block" height="48" />
            </a>

            <!-- Page sections in one pill, centred between the logo and the buttons. -->
            <nav aria-label="Primary" class="mx-auto hidden items-center gap-0.5 rounded-full border bg-card/70 p-1 shadow-sm lg:flex">
                <a
                    v-for="link in links"
                    :key="link.href"
                    :href="link.href"
                    :aria-current="isCurrent(link.href) ? 'page' : undefined"
                    class="whitespace-nowrap rounded-full px-2.5 py-1.5 text-sm font-medium transition-colors xl:px-4"
                    :class="
                        isCurrent(link.href)
                            ? 'bg-primary text-primary-foreground shadow-sm dark:bg-white/10 dark:text-foreground'
                            : 'text-muted-foreground hover:bg-accent hover:text-foreground'
                    "
                    >{{ link.label }}</a
                >
            </nav>

            <!-- Right side: the light/dark switch (only where the page follows the theme), then the account buttons. -->
            <div class="ml-auto flex items-center gap-1.5 lg:ml-0">
                <ThemeToggle v-if="props.allowDark" />
                <div class="hidden items-center gap-1.5 sm:flex">
                    <a v-if="signedIn" href="/dashboard" class="mw-btn mw-btn-primary"><LayoutGrid class="size-4" aria-hidden="true" />Dashboard</a>
                    <template v-else>
                        <a href="/login" class="mw-btn mw-btn-ghost px-3">Log in</a>
                        <a :href="props.demoHref" class="mw-btn mw-btn-primary">Start free demo</a>
                    </template>
                </div>
                <button
                    type="button"
                    class="inline-flex size-10 items-center justify-center rounded-full border text-foreground transition-colors hover:bg-accent lg:hidden"
                    :aria-expanded="open"
                    aria-controls="public-menu"
                    :aria-label="open ? 'Close menu' : 'Open menu'"
                    @click="open = !open"
                >
                    <X v-if="open" class="size-5" aria-hidden="true" /><Menu v-else class="size-5" aria-hidden="true" />
                </button>
            </div>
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
