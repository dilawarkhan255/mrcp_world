<script setup lang="ts">
import { landingCopy } from '@/content/landing';

/** The centred hero of the original landing design: badge, title, one paragraph and two buttons. */
defineProps<{ demoSlug: string | null }>();
const copy = landingCopy.hero;
</script>
<template>
    <section class="bg-gradient-to-b from-light-teal via-surface to-surface">
        <div class="mx-auto w-full max-w-[1280px] px-5 py-16 text-center md:px-8 md:py-24">
            <p
                class="inline-flex items-center rounded-full border border-amber bg-white px-4 py-2 text-xs font-semibold tracking-wide text-dark-teal shadow-sm sm:text-sm"
            >
                {{ copy.badge }}
            </p>
            <h1 class="mx-auto mt-8 max-w-4xl text-4xl font-bold leading-[1.08] tracking-tight text-ink sm:text-[44px] lg:text-[56px]">
                {{ copy.title }}
            </h1>
            <p class="mx-auto mt-6 max-w-[620px] text-base leading-relaxed text-muted-strong sm:text-lg">{{ copy.body }}</p>
            <div class="mt-10 flex flex-wrap items-center justify-center gap-4">
                <a href="#subjects" class="mw-btn mw-btn-primary mw-btn-lg">{{ copy.primary }}</a>
                <a
                    v-if="demoSlug"
                    :href="'/exams/' + demoSlug + '/demo'"
                    class="inline-flex min-h-[48px] items-center justify-center rounded-control border border-border bg-white px-7 py-3 text-base font-semibold text-ink shadow-sm transition hover:border-amber hover:text-[#d9620b] focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2"
                >
                    {{ copy.secondary }}
                </a>
            </div>
        </div>
    </section>
</template>
