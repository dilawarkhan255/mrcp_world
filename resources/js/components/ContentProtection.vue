<script setup lang="ts">
import { useContentProtection } from '@/composables/useContentProtection';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
/**
 * Content protection for every page (mounted once in app.ts), on for students and
 * visitors and off for content staff (they copy content while editing) and on the
 * subscription pages. A signed-in student also gets the watermark with their email
 * and ID; the composable adds the date and time and keeps the layer in place.
 */
const page = usePage<SharedData>();
const protection = computed(() => page.props.protection ?? null);
const enabled = computed(() => !!protection.value?.enabled);
const watermark = computed(() => (enabled.value ? (protection.value?.watermark ?? null) : null));
useContentProtection(enabled, watermark);
</script>
<template>
    <!-- No visible markup: the composable adds the watermark layer to the body itself. -->
    <span hidden />
</template>
