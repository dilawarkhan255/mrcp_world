<script setup lang="ts">
import { landingCopy } from '@/content/landing';
import { CalendarClock, FileText, FlaskConical, Gauge, Layers, Swords, Target, Timer } from 'lucide-vue-next';

/** The study tools beyond the question bank, eight small tiles (landing-copy.json `tools`). */
const icons = {
    timer: Timer,
    papers: FileText,
    cards: Layers,
    coach: Target,
    gauge: Gauge,
    users: Swords,
    flask: FlaskConical,
    calendar: CalendarClock,
} as const;
const copy = landingCopy.tools;
</script>

<template>
    <section class="bg-surface py-12 md:py-16" aria-labelledby="tools-title">
        <div class="mx-auto w-full max-w-[1280px] px-5 md:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <h2 id="tools-title" class="text-3xl font-bold tracking-tight text-ink sm:text-4xl">{{ copy.heading }}</h2>
                <p class="mt-3 text-muted-strong">{{ copy.intro }}</p>
            </div>
            <ul class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <li v-for="item in copy.items" :key="item.title" class="flex gap-4 rounded-2xl border bg-white p-5 shadow-sm">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-light-teal text-dark-teal" aria-hidden="true">
                        <component :is="icons[item.icon as keyof typeof icons] ?? Layers" class="size-5" />
                    </span>
                    <div>
                        <h3 class="font-semibold text-ink">{{ item.title }}</h3>
                        <p class="mt-1 text-sm leading-relaxed text-muted-strong">{{ item.body }}</p>
                    </div>
                </li>
            </ul>
        </div>
    </section>
</template>
