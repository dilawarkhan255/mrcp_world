<script setup lang="ts">
import { computed } from 'vue';

/** "12 of 162 answered" with a thin bar: how far the student is through a subject or paper. */
const props = defineProps<{ answered: number; total: number }>();
const percent = computed(() => (props.total ? Math.min(100, Math.round((props.answered / props.total) * 100)) : 0));
</script>
<template>
    <div>
        <div
            class="h-1.5 overflow-hidden rounded-full bg-muted"
            role="progressbar"
            :aria-valuenow="percent"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-label="`${answered} of ${total} answered`"
        >
            <div class="h-full rounded-full bg-primary transition-all" :style="{ width: percent + '%' }"></div>
        </div>
        <p class="mt-1 text-xs text-muted-foreground">{{ answered }} of {{ total }} answered</p>
    </div>
</template>
