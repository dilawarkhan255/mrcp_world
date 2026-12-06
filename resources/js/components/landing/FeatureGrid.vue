<script setup lang="ts">
import { landingCopy } from '@/content/landing';
import { BarChart3, BookOpen, Brain, FileClock, GraduationCap, Image as ImageIcon, ListChecks, Timer } from 'lucide-vue-next';
import type { Component } from 'vue';

/** What makes the Qbank more than a list of questions: one card per feature the app really has. */
const icons: Record<string, Component> = {
    explain: GraduationCap,
    papers: FileClock,
    mock: Timer,
    book: BookOpen,
    atlas: ImageIcon,
    tutor: Brain,
    progress: ListChecks,
    compare: BarChart3,
};
const tints = ['teal', 'amber', 'indigo', 'plum'];
</script>
<template>
    <section id="features" class="scroll-mt-24 bg-white py-16 md:py-24">
        <div class="mx-auto w-full max-w-[1280px] px-5 md:px-8">
            <div class="mx-auto max-w-3xl text-center">
                <h2 class="text-3xl font-bold tracking-tight text-ink sm:text-4xl">{{ landingCopy.why.heading }}</h2>
                <p class="mt-4 text-base leading-relaxed text-muted-strong sm:text-lg">{{ landingCopy.why.intro }}</p>
            </div>
            <ul class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <li
                    v-for="(item, index) in landingCopy.why.items"
                    :key="item.title"
                    class="group rounded-card border bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-md"
                >
                    <span
                        class="flex size-11 items-center justify-center rounded-xl transition group-hover:scale-105"
                        :style="{
                            backgroundColor: `var(--tint-${tints[index % tints.length]}-bg)`,
                            color: `var(--tint-${tints[index % tints.length]}-fg)`,
                        }"
                        aria-hidden="true"
                        ><component :is="icons[item.icon]" class="size-5"
                    /></span>
                    <h3 class="mt-4 text-base font-semibold text-ink">{{ item.title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted-soft">{{ item.body }}</p>
                </li>
            </ul>
        </div>
    </section>
</template>
