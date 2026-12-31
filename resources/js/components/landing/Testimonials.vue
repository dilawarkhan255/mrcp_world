<script setup lang="ts">
import { landingCopy } from '@/content/landing';
import { Quote } from 'lucide-vue-next';
import { computed } from 'vue';

/** Real reviews published in admin (Community → Student reviews), then any in landingCopy; hidden while none (never invented ones). */
const props = defineProps<{ reviews?: { name: string; detail: string; quote: string }[] }>();
const items = computed(() => [...(props.reviews ?? []), ...landingCopy.testimonials.items]);
</script>
<template>
    <section v-if="items.length" id="reviews" class="scroll-mt-24 bg-white py-12 md:py-16">
        <div class="mx-auto w-full max-w-[1280px] px-5 md:px-8">
            <h2 class="text-center text-3xl font-bold tracking-tight text-ink sm:text-4xl">{{ landingCopy.testimonials.heading }}</h2>
            <ul class="mt-12 grid gap-5 md:grid-cols-3">
                <li v-for="item in items" :key="item.name + item.quote" class="flex flex-col rounded-card border bg-surface p-6 shadow-sm">
                    <Quote class="size-6 text-dark-teal" aria-hidden="true" />
                    <blockquote class="mt-3 flex-1 text-base leading-relaxed text-ink">{{ item.quote }}</blockquote>
                    <p class="mt-5 text-sm font-semibold text-ink">
                        {{ item.name }}<span v-if="item.detail" class="font-normal text-muted-strong"> · {{ item.detail }}</span>
                    </p>
                </li>
            </ul>
        </div>
    </section>
</template>
