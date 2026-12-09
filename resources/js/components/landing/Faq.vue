<script setup lang="ts">
import { landingCopy } from '@/content/landing';
import { ChevronDown } from 'lucide-vue-next';
const faq = landingCopy.faq;
</script>
<template>
    <section id="faq" class="mw-section bg-background">
        <div class="mx-auto w-full max-w-3xl px-5 md:px-8">
            <div class="text-center">
                <p class="mw-eyebrow">{{ faq.eyebrow }}</p>
                <h2 class="mt-3 text-[28px] font-bold tracking-tight text-foreground sm:text-[32px]">{{ faq.heading }}</h2>
            </div>
            <div class="mw-card mt-10 divide-y">
                <details v-for="item in faq.items" :key="item.q" class="group px-5 [&_summary::-webkit-details-marker]:hidden">
                    <summary
                        class="flex cursor-pointer list-none items-center justify-between gap-4 rounded-lg py-4 text-left text-base font-semibold text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    >
                        {{ item.q }}
                        <ChevronDown class="size-5 shrink-0 text-muted-foreground transition group-open:rotate-180" aria-hidden="true" />
                    </summary>
                    <p class="pb-5 text-[15px] leading-[1.6] text-muted-foreground">
                        {{ item.a }}
                        <a v-if="item.link" :href="item.link.href" class="ml-1 font-semibold text-primary hover:underline">{{ item.link.label }} →</a>
                    </p>
                </details>
            </div>
        </div>
    </section>
</template>
