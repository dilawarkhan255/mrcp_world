<script setup lang="ts">
import SiteFooter from '@/components/landing/SiteFooter.vue';
import TopBar from '@/components/landing/TopBar.vue';
/**
 * The public pages. The landing page follows the visitor's light or dark mode
 * (allowDark: its light design gets dark colours from .mw-landing in app.css); the legal pages, contact and
 * the demo stay light (force-light), whatever the visitor's setting (see app.css).
 */
withDefaults(defineProps<{ appName: string; allowDark?: boolean; demoHref?: string }>(), { allowDark: false, demoHref: '/#subjects' });
</script>
<template>
    <div
        class="flex min-h-screen flex-col"
        :class="allowDark ? 'mw-landing bg-surface text-ink' : 'force-light bg-surface text-ink [color-scheme:light]'"
    >
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-card focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-foreground"
            >Skip to content</a
        >
        <TopBar :app-name="appName" :demo-href="demoHref" :allow-dark="allowDark" />
        <main id="main-content" class="flex-1">
            <slot />
        </main>
        <SiteFooter :app-name="appName" />
    </div>
</template>
