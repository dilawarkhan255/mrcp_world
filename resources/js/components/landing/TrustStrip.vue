<script setup lang="ts">
import { landingCopy } from '@/content/landing';
import type { LandingExam, LandingStats } from '@/types/landing';
import { computed } from 'vue';

/** Real totals from the database (LandingController); a figure that is still 0 is not shown. */
const props = defineProps<{ stats?: LandingStats | null; exams: LandingExam[] }>();
const figures = computed(() => {
    const subjects = props.exams.reduce((sum, exam) => sum + (exam.subject_count ?? 0), 0);
    return [
        { value: props.stats?.questions ?? 0, label: landingCopy.stats.questions, text: null as string | null },
        { value: subjects, label: landingCopy.stats.subjects, text: null },
        { value: props.stats?.papers ?? 0, label: landingCopy.stats.papers, text: null },
        { value: props.exams.length, label: landingCopy.stats.parts, text: props.exams.map((exam) => exam.name).join(' & ') || null },
    ].filter((figure) => figure.value > 0);
});
const format = (value: number) => value.toLocaleString('en-GB');
</script>
<template>
    <section v-if="figures.length" aria-label="Key numbers" class="border-b bg-surface-2/60">
        <dl class="mw-container grid grid-cols-2 gap-6 py-8 md:grid-cols-4">
            <div v-for="figure in figures" :key="figure.label" class="text-center">
                <dt class="text-[13px] font-medium text-muted-foreground">{{ figure.label }}</dt>
                <dd class="mt-1 text-2xl font-bold tracking-tight text-foreground sm:text-[28px]">{{ figure.text ?? format(figure.value) }}</dd>
            </div>
        </dl>
    </section>
</template>
