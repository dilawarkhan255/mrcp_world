<script setup lang="ts">
import { landingCopy } from '@/content/landing';
import { BookOpen, Check, CheckCircle2, FileText, Image as ImageIcon, Timer } from 'lucide-vue-next';

/**
 * Hero: headline, the two calls to action and, on the right, a preview of the
 * real practice screen built in HTML (the sample MCQ is written in content/landing.ts,
 * it is not taken from the bank).
 */
defineProps<{ demoHref: string }>();
const copy = landingCopy.hero;
const preview = landingCopy.preview;
const resourceIcons = [BookOpen, ImageIcon, FileText];
</script>
<template>
    <section class="border-b bg-background">
        <div class="mw-container grid items-center gap-12 py-14 md:py-20 lg:grid-cols-[1.05fr_1fr] lg:gap-16">
            <div class="text-center lg:text-left">
                <p
                    class="inline-flex items-center gap-2 rounded-full border bg-card px-3.5 py-1.5 text-[13px] font-medium text-muted-foreground shadow-sm"
                >
                    <span class="size-1.5 rounded-full bg-success" aria-hidden="true" />{{ copy.badge }}
                </p>
                <h1 class="mt-6 text-[36px] font-bold leading-[1.1] tracking-tight text-foreground sm:text-[44px] lg:text-[52px]">
                    {{ copy.title }}
                </h1>
                <p class="mw-lead mx-auto mt-5 max-w-xl lg:mx-0">{{ copy.body }}</p>
                <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row lg:justify-start">
                    <a :href="demoHref" class="mw-btn mw-btn-lg mw-btn-primary">{{ copy.primary }}</a>
                    <a href="/#pricing" class="mw-btn mw-btn-lg mw-btn-secondary">{{ copy.secondary }}</a>
                </div>
                <ul
                    class="mt-8 flex flex-col items-center gap-x-6 gap-y-2 text-sm text-muted-foreground sm:flex-row sm:flex-wrap sm:justify-center lg:justify-start"
                >
                    <li v-for="point in copy.points" :key="point" class="flex items-center gap-2">
                        <Check class="size-4 shrink-0 text-success" aria-hidden="true" />{{ point }}
                    </li>
                </ul>
            </div>

            <!-- A preview of the practice screen, not an image: it stays sharp and follows light and dark mode. -->
            <div class="mw-card overflow-hidden text-left shadow-lg" role="img" :aria-label="preview.label + ': ' + preview.subject">
                <div class="flex items-center justify-between gap-3 border-b bg-surface-2 px-5 py-3">
                    <span class="text-[13px] font-semibold text-foreground">{{ preview.subject }} · Question 12 of 40</span>
                    <span class="inline-flex items-center gap-1.5 rounded-md border bg-card px-2 py-1 text-xs font-medium text-muted-foreground"
                        ><Timer class="size-3.5" aria-hidden="true" />01:24</span
                    >
                </div>
                <div class="p-5 sm:p-6">
                    <div class="h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                        <div class="h-full w-[30%] rounded-full bg-primary" />
                    </div>
                    <p class="mt-5 text-[15px] leading-[1.7] text-foreground sm:text-base">{{ preview.stem }}</p>
                    <ul class="mt-5 space-y-2.5">
                        <li
                            v-for="option in preview.options"
                            :key="option.key"
                            class="flex items-center gap-3 rounded-lg border px-3.5 py-2.5 text-sm"
                            :class="option.key === preview.correct ? 'mw-state-correct' : 'text-foreground'"
                        >
                            <span
                                class="flex size-6 shrink-0 items-center justify-center rounded-full border text-xs font-semibold"
                                :class="option.key === preview.correct ? 'border-success bg-success text-background' : 'text-muted-foreground'"
                                >{{ option.key }}</span
                            >
                            <span class="flex-1">{{ option.text }}</span>
                            <CheckCircle2 v-if="option.key === preview.correct" class="size-4 shrink-0" aria-hidden="true" />
                        </li>
                    </ul>
                    <div class="mt-5 rounded-lg border bg-surface-2 p-4">
                        <p class="border-l-2 border-success pl-2.5 text-sm font-semibold text-success-foreground">{{ preview.heading }}</p>
                        <p class="mt-2 text-sm leading-[1.65] text-muted-foreground">{{ preview.explanation }}</p>
                        <ul class="mt-3 flex flex-wrap gap-2">
                            <li
                                v-for="(resource, index) in preview.resources"
                                :key="resource"
                                class="inline-flex items-center gap-1.5 rounded-md border bg-card px-2 py-1 text-xs font-medium text-muted-foreground"
                            >
                                <component :is="resourceIcons[index] ?? FileText" class="size-3.5" aria-hidden="true" />{{ resource }}
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
