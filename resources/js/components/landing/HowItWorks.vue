<script setup lang="ts">
import { landingCopy } from '@/content/landing';
const how = landingCopy.how;
</script>
<template>
    <section id="how-it-works" class="mw-section bg-background">
        <div class="mw-container">
            <div class="mx-auto max-w-2xl text-center">
                <p class="mw-eyebrow">{{ how.eyebrow }}</p>
                <h2 class="mt-3 text-[28px] font-bold tracking-tight text-foreground sm:text-[32px]">{{ how.heading }}</h2>
            </div>
            <ol class="mt-12 grid gap-5 md:grid-cols-3">
                <li v-for="(step, index) in how.steps" :key="step.title" class="mw-card p-6">
                    <span class="flex size-9 items-center justify-center rounded-full bg-primary text-sm font-bold text-primary-foreground">{{
                        index + 1
                    }}</span>
                    <h3 class="mw-card-title mt-4 text-foreground">{{ step.title }}</h3>
                    <p class="mt-2 text-[15px] leading-[1.6] text-muted-foreground">{{ step.body }}</p>
                </li>
            </ol>
        </div>
    </section>
</template>
