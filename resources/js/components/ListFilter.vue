<script setup lang="ts">
import { Search, X } from 'lucide-vue-next';
/** A small "find in this list" box above a list of subjects or papers. */
defineProps<{ label: string; shown: number; total: number }>();
const model = defineModel<string>({ default: '' });
</script>
<template>
    <div class="flex flex-wrap items-center gap-3">
        <label class="relative w-full max-w-sm">
            <span class="sr-only">{{ label }}</span>
            <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
            <input
                v-model="model"
                type="search"
                :placeholder="label"
                class="mw-search-input h-10 w-full rounded-lg border bg-background pl-9 pr-9 text-sm outline-none transition focus-visible:border-primary focus-visible:ring-2 focus-visible:ring-primary/20"
            />
            <button
                v-if="model"
                type="button"
                class="absolute right-2 top-1/2 inline-flex size-6 -translate-y-1/2 items-center justify-center rounded text-muted-foreground hover:text-foreground"
                aria-label="Clear the search"
                @click="model = ''"
            >
                <X class="size-4" aria-hidden="true" />
            </button>
        </label>
        <p v-if="model" class="text-xs text-muted-foreground" aria-live="polite">{{ shown }} of {{ total }} shown</p>
    </div>
</template>
