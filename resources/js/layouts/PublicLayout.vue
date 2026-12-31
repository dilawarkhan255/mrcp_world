<script setup lang="ts">
import HelpChat from '@/components/landing/HelpChat.vue';
import SeasonalTheme from '@/components/landing/SeasonalTheme.vue';
import SiteFooter from '@/components/landing/SiteFooter.vue';
import TopBar from '@/components/landing/TopBar.vue';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
/**
 * The public pages. The landing page follows the visitor's light or dark mode
 * (allowDark: its light design gets dark colours from .mw-landing in app.css); the legal pages, contact and
 * the demo stay light (force-light), whatever the visitor's setting (see app.css).
 * seasonal: today's seasonal look (SeasonalTheme.vue); the demo's practice screen turns it off.
 * helpChat: the visitor help chat (HelpChat.vue, when switched on); the demo's practice screen turns it off.
 */
withDefaults(defineProps<{ appName: string; allowDark?: boolean; demoHref?: string; seasonal?: boolean; helpChat?: boolean }>(), {
    allowDark: false,
    demoHref: '/#subjects',
    seasonal: true,
    helpChat: true,
});
const page = usePage<SharedData>();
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
        <SeasonalTheme v-if="seasonal" :demo-href="demoHref" />
        <TopBar :app-name="appName" :demo-href="demoHref" :allow-dark="allowDark" />
        <main id="main-content" class="flex-1">
            <slot />
        </main>
        <SiteFooter :app-name="appName" />
        <!-- One help button (chat and WhatsApp) whenever either is available. -->
        <HelpChat v-if="helpChat && (page.props.helpChat || page.props.links?.whatsapp_chat)" :chat="!!page.props.helpChat" />
    </div>
</template>
