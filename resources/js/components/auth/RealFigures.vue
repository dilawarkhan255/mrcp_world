<script setup lang="ts">
import { onMounted, ref } from 'vue';

/** The site's real totals (LandingController::totals), counting up once, rounded down to 50 with "+". */
const props = defineProps<{ totals: { questions: number; papers: number; chapters: number; images: number } }>();

const shown = (n: number): number => (n >= 100 ? Math.floor(n / 50) * 50 : n);
const items = [
    { label: 'MCQs', value: shown(props.totals.questions), plus: props.totals.questions >= 100 },
    { label: 'Past papers', value: shown(props.totals.papers), plus: false },
    { label: 'Textbook chapters', value: shown(props.totals.chapters), plus: props.totals.chapters >= 100 },
    { label: 'Clinical images', value: shown(props.totals.images), plus: props.totals.images >= 100 },
].filter((item) => item.value > 0);
const current = ref(items.map(() => 0));

onMounted(() => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        current.value = items.map((item) => item.value);
        return;
    }
    const start = performance.now();
    const step = (now: number) => {
        const p = Math.min(1, (now - start) / 1400);
        const eased = 1 - Math.pow(1 - p, 3);
        current.value = items.map((item) => Math.round(item.value * eased));
        if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
});
</script>

<template>
    <dl v-if="items.length" class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div v-for="(item, index) in items" :key="item.label" class="rounded-xl border bg-card/70 px-3 py-2.5 text-center backdrop-blur">
            <dt class="sr-only">{{ item.label }}</dt>
            <dd class="text-xl font-bold tabular-nums">
                {{ current[index].toLocaleString('en-GB') }}<span v-if="item.plus" class="text-primary">+</span>
            </dd>
            <dd class="text-[11px] font-medium text-muted-foreground">{{ item.label }}</dd>
        </div>
    </dl>
</template>
