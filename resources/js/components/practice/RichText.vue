<script setup lang="ts">
/**
 * Shows MCQ Markdown that the server rendered with raw HTML stripped and
 * unsafe links removed (App\Support\QuestionContent). Falls back to the
 * plain text when no HTML is available, for example in older snapshots.
 */
/** stem: the question case, set in the reading serif; reading: an explanation or chapter, in a roomier sans. */
defineProps<{ html?: string | null; text?: string | null; variant?: 'stem' | 'reading' }>();
</script>
<template>
    <!-- eslint-disable-next-line vue/no-v-html -->
    <div v-if="html" class="mcq-content" :class="variant ? 'mcq-' + variant : null" v-html="html" />
    <p v-else-if="text" class="whitespace-pre-wrap leading-relaxed" :class="variant ? 'mcq-' + variant : null">{{ text }}</p>
</template>
