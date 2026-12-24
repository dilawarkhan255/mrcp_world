<script setup lang="ts">
import { landingCopy } from '@/content/landing';
import { BookOpenCheck, CreditCard, Library, Sparkles } from 'lucide-vue-next';

/** "Why students choose MRCP World": four true differences, each with an icon (landing-copy.json `why`). */
const icons = { explain: BookOpenCheck, book: Library, ai: Sparkles, card: CreditCard } as const;
const copy = landingCopy.why;
const tints = ['teal', 'indigo', 'plum', 'amber'];
</script>

<template>
    <section id="features" class="scroll-mt-24 bg-white py-12 md:py-16" aria-labelledby="why-title">
        <div class="mx-auto w-full max-w-[1280px] px-5 md:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <h2 id="why-title" class="text-3xl font-bold tracking-tight text-ink sm:text-4xl">{{ copy.heading }}</h2>
                <p class="mt-3 text-muted-strong">{{ copy.intro }}</p>
            </div>
            <ul class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <li
                    v-for="(item, index) in copy.items"
                    :key="item.title"
                    class="rounded-2xl border bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                >
                    <span
                        class="flex size-12 items-center justify-center rounded-xl"
                        :style="{ backgroundColor: `var(--tint-${tints[index % 4]}-bg)`, color: `var(--tint-${tints[index % 4]}-fg)` }"
                        aria-hidden="true"
                    >
                        <component :is="icons[item.icon as keyof typeof icons] ?? BookOpenCheck" class="size-6" />
                    </span>
                    <h3 class="mt-4 text-lg font-semibold text-ink">{{ item.title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted-strong">{{ item.body }}</p>
                </li>
            </ul>
        </div>
    </section>
</template>
