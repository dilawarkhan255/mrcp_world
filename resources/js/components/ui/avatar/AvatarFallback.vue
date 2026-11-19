<script setup lang="ts">
import { AvatarFallback, type AvatarFallbackProps } from 'radix-vue';

const props = defineProps<AvatarFallbackProps>();
</script>

<template>
    <!-- Fills the circle and centres the initials both ways (the classes passed in are merged onto this). -->
    <AvatarFallback v-bind="props" class="flex h-full w-full select-none items-center justify-center text-center uppercase leading-none">
        <slot />
    </AvatarFallback>
</template>
