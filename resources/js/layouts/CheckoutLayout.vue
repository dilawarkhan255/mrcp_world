<script setup lang="ts">
import AccessBanner from '@/components/AccessBanner.vue';
import ThemeToggle from '@/components/landing/ThemeToggle.vue';
import TopbarUser from '@/components/TopbarUser.vue';
import { APP_NAME } from '@/lib/brand';
import { Lock } from 'lucide-vue-next';

/**
 * The focused checkout page for a student who has not bought a package yet: no app
 * menu (nothing they cannot open yet), only the brand, the account menu and the page.
 */
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background">
        <header class="sticky top-0 z-30 border-b bg-background/90 backdrop-blur">
            <div class="mx-auto flex h-16 w-full max-w-6xl items-center justify-between gap-3 px-4 md:px-6">
                <span class="flex items-center gap-2">
                    <img src="/brand/mrcp-world-mark.trim.png" alt="" class="size-9 object-contain" width="36" height="36" />
                    <span class="font-heading text-base font-semibold">{{ APP_NAME }}</span>
                </span>
                <div class="flex items-center gap-2">
                    <span class="hidden items-center gap-1.5 text-xs font-medium text-muted-foreground sm:inline-flex"
                        ><Lock class="size-3.5" aria-hidden="true" />Secure checkout</span
                    >
                    <ThemeToggle />
                    <TopbarUser />
                </div>
            </div>
        </header>
        <AccessBanner />
        <main class="flex-1">
            <slot />
        </main>
        <footer class="border-t">
            <div class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-5 text-xs text-muted-foreground md:px-6">
                <span>© {{ new Date().getFullYear() }} {{ APP_NAME }}</span>
                <nav class="flex flex-wrap gap-4" aria-label="Help and policies">
                    <a href="/contact" class="hover:text-foreground">Contact us</a>
                    <a href="/refund-policy" class="hover:text-foreground">Refund policy</a>
                    <a href="/terms" class="hover:text-foreground">Terms</a>
                    <a href="/privacy" class="hover:text-foreground">Privacy</a>
                </nav>
            </div>
        </footer>
    </div>
</template>
