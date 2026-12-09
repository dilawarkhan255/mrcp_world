<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';
import { Moon, Sun } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

/**
 * Light / dark switch for the landing page. The choice is saved like the one in
 * Settings → Appearance (useAppearance), so the student app follows it too.
 */
const { updateAppearance } = useAppearance();
const dark = ref(false);

onMounted(() => {
    dark.value = document.documentElement.classList.contains('dark');
});

function toggle() {
    dark.value = !dark.value;
    updateAppearance(dark.value ? 'dark' : 'light');
}
</script>
<template>
    <button
        type="button"
        class="inline-flex size-10 shrink-0 items-center justify-center rounded-full border text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
        :aria-label="dark ? 'Switch to light mode' : 'Switch to dark mode'"
        :title="dark ? 'Light mode' : 'Dark mode'"
        @click="toggle"
    >
        <Sun v-if="dark" class="size-[18px]" aria-hidden="true" />
        <Moon v-else class="size-[18px]" aria-hidden="true" />
    </button>
</template>
