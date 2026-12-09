<script setup lang="ts">
import { landingCopy } from '@/content/landing';
import { ChevronDown } from 'lucide-vue-next';
</script>
<template>
    <section id="faq" class="scroll-mt-24 bg-white py-12 md:py-16">
        <div class="mx-auto w-full max-w-3xl px-5 md:px-8">
            <h2 class="text-center text-3xl font-bold tracking-tight text-ink sm:text-4xl">{{ landingCopy.faq.heading }}</h2>
            <div class="mt-10 divide-y rounded-card border bg-white shadow-sm">
                <details v-for="item in landingCopy.faq.items" :key="item.q" class="group px-5 py-1 [&_summary::-webkit-details-marker]:hidden">
                    <summary
                        class="flex cursor-pointer list-none items-center justify-between gap-4 rounded-control py-4 text-left text-base font-semibold text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal"
                    >
                        {{ item.q }}
                        <ChevronDown class="size-5 shrink-0 text-muted-strong transition group-open:rotate-180" aria-hidden="true" />
                    </summary>
                    <p class="pb-5 text-[0.95rem] leading-relaxed text-muted-strong">
                        {{ item.a }}
                        <a v-if="item.link" :href="item.link.href" class="ml-1 font-semibold text-dark-teal hover:underline"
                            >{{ item.link.label }} →</a
                        >
                    </p>
                </details>
            </div>
        </div>
    </section>
</template>
