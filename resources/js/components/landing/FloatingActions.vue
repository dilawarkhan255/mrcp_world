<script setup lang="ts">
import { ArrowUp } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Landing page "Back to top" button, shown after scrolling, just above the help button
 * (WhatsApp moved into the help button's menu, components/landing/HelpChat.vue).
 */
const scrolled = ref(false);

const onScroll = () => {
    scrolled.value = window.scrollY > 600;
};
onMounted(() => {
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
});
onBeforeUnmount(() => window.removeEventListener('scroll', onScroll));

function toTop() {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
}
</script>
<template>
    <div class="pointer-events-none fixed bottom-20 right-4 z-40 flex flex-col items-end gap-3 md:bottom-[5.5rem] md:right-6">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-y-2 opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="translate-y-2 opacity-0"
        >
            <button
                v-show="scrolled"
                type="button"
                class="mw-fab pointer-events-auto inline-flex size-11 items-center justify-center rounded-full transition"
                aria-label="Back to top"
                title="Back to top"
                @click="toTop"
            >
                <ArrowUp class="size-5" stroke-width="2.5" aria-hidden="true" />
            </button>
        </Transition>
    </div>
</template>
