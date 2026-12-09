<script setup lang="ts">
import { landingCopy } from '@/content/landing';
</script>
<template>
    <section id="how-it-works" class="bg-light-teal/40 scroll-mt-24 py-12 md:py-16">
        <div class="mx-auto w-full max-w-[1280px] px-5 md:px-8">
            <div class="mx-auto max-w-3xl text-center">
                <h2 class="text-3xl font-bold tracking-tight text-ink sm:text-4xl">{{ landingCopy.how.heading }}</h2>
                <p class="mt-4 text-base leading-relaxed text-muted-strong sm:text-lg">{{ landingCopy.how.intro }}</p>
            </div>
            <ol class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <li v-for="(step, index) in landingCopy.how.steps" :key="step.title" class="relative rounded-card border bg-white p-6 shadow-sm">
                    <span
                        class="flex size-10 items-center justify-center rounded-full bg-dark-teal text-base font-bold text-white shadow-sm"
                        aria-hidden="true"
                        >{{ index + 1 }}</span
                    >
                    <h3 class="mt-4 text-lg font-semibold text-ink">{{ step.title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted-strong">{{ step.body }}</p>
                </li>
            </ol>
        </div>
    </section>
</template>
