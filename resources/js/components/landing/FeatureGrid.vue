<script setup lang="ts">
import { landingCopy } from '@/content/landing';
import { BarChart3, BookCheck, FileStack, GraduationCap, MessageSquareText, Moon } from 'lucide-vue-next';

/** Six features, each with a simple line icon. */
const icons = { standard: GraduationCap, explain: MessageSquareText, guideline: BookCheck, papers: FileStack, progress: BarChart3, dark: Moon };
const why = landingCopy.why;
</script>
<template>
    <section id="features" class="mw-section bg-background">
        <div class="mw-container">
            <div class="mx-auto max-w-2xl text-center">
                <p class="mw-eyebrow">{{ why.eyebrow }}</p>
                <h2 class="mt-3 text-[28px] font-bold tracking-tight text-foreground sm:text-[32px]">{{ why.heading }}</h2>
                <p class="mw-lead mt-4">{{ why.intro }}</p>
            </div>
            <ul class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <li v-for="item in why.items" :key="item.title" class="mw-card p-6">
                    <span class="flex size-10 items-center justify-center rounded-lg border bg-surface-2 text-primary">
                        <component :is="icons[item.icon as keyof typeof icons]" class="size-5" aria-hidden="true" />
                    </span>
                    <h3 class="mw-card-title mt-4 text-foreground">{{ item.title }}</h3>
                    <p class="mt-2 text-[15px] leading-[1.6] text-muted-foreground">{{ item.body }}</p>
                </li>
            </ul>
        </div>
    </section>
</template>
