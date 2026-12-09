<script setup lang="ts">
import { landingCopy } from '@/content/landing';
import { Quote } from 'lucide-vue-next';
/** Shown only once real reviews are added to landingCopy.testimonials.items (never invented ones). */
const items = landingCopy.testimonials.items;
</script>
<template>
    <section v-if="items.length" id="reviews" class="mw-section bg-background">
        <div class="mw-container">
            <h2 class="text-center text-[28px] font-bold tracking-tight text-foreground sm:text-[32px]">{{ landingCopy.testimonials.heading }}</h2>
            <ul class="mt-12 grid gap-5 md:grid-cols-3">
                <li v-for="item in items" :key="item.name + item.quote" class="mw-card flex flex-col p-6">
                    <Quote class="size-6 text-primary" aria-hidden="true" />
                    <blockquote class="mt-3 flex-1 text-base leading-[1.6] text-foreground">{{ item.quote }}</blockquote>
                    <p class="mt-5 text-sm font-semibold text-foreground">
                        {{ item.name }}<span v-if="item.detail" class="font-normal text-muted-foreground"> · {{ item.detail }}</span>
                    </p>
                </li>
            </ul>
        </div>
    </section>
</template>
