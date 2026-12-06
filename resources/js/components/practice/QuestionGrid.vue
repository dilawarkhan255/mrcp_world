<script setup lang="ts">
import type { NavigatorItem } from '@/types/practice';
import { Link } from '@inertiajs/vue3';
import { Flag } from 'lucide-vue-next';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
const props = defineProps<{
    items: NavigatorItem[];
    current: number;
    /** Session URL; the grid links to "?position=N". */
    baseUrl: string;
    /** Mock mode: answered questions are neutral because correctness is hidden. */
    hideCorrectness?: boolean;
    /** Taller list, used inside the mobile drawer. */
    tall?: boolean;
}>();
const emit = defineEmits<{ navigate: [] }>();
const counts = computed(() => ({
    answered: props.items.filter((item) => item.answered).length,
    correct: props.items.filter((item) => item.correct === true).length,
    wrong: props.items.filter((item) => item.correct === false).length,
    read: props.items.filter((item) => item.read).length,
    flagged: props.items.filter((item) => item.flagged).length,
}));
const list = ref<HTMLElement | null>(null);
/** Keep the current question in view inside the list's own scroll, without moving the page. */
function reveal(smooth: boolean): void {
    const box = list.value;
    const active = box?.querySelector<HTMLElement>('[aria-current="step"]');
    if (!box || !active) return;
    const top = active.offsetTop; // the list is positioned, so this is measured from its top
    if (top < box.scrollTop || top + active.offsetHeight > box.scrollTop + box.clientHeight) {
        box.scrollTo({ top: Math.max(0, top - box.clientHeight / 2 + active.offsetHeight / 2), behavior: smooth ? 'smooth' : 'auto' });
    }
}
onMounted(() => reveal(false));
watch(
    () => props.current,
    () => nextTick(() => reveal(true)),
);
function tone(item: NavigatorItem): string {
    if (item.position === props.current) return 'border-primary bg-primary text-primary-foreground shadow-sm ring-2 ring-primary/25';
    if (item.correct === true) return 'border-green-600 bg-green-50 text-green-800 dark:bg-green-950 dark:text-green-300';
    if (item.correct === false) return 'border-red-500 bg-red-50 text-red-700 dark:bg-red-950 dark:text-red-300';
    if (item.answered) return 'border-primary/60 bg-secondary text-secondary-foreground';
    return 'bg-card hover:border-primary/50 hover:bg-primary/5';
}
function label(item: NavigatorItem): string {
    const state = item.correct === true ? 'correct' : item.correct === false ? 'incorrect' : item.answered ? 'answered' : 'not answered';
    return 'Question ' + item.position + ', ' + state + (item.flagged ? ', flagged' : '') + (item.read ? ', marked as read' : '');
}
</script>
<template>
    <section class="space-y-3 rounded-xl border bg-card p-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold">Questions</h2>
            <span class="text-xs tabular-nums text-muted-foreground">{{ counts.answered }}/{{ items.length }} answered</span>
        </div>
        <nav
            ref="list"
            aria-label="Question navigator"
            class="mw-sidebar-scroll relative grid grid-cols-6 content-start gap-1.5 overflow-y-auto overscroll-contain pr-1 sm:grid-cols-8 lg:grid-cols-6"
            :class="tall ? 'max-h-[calc(100vh-14rem)]' : 'max-h-[15rem]'"
        >
            <Link
                v-for="item in items"
                :key="item.position"
                :href="baseUrl + '?position=' + item.position"
                preserve-scroll
                :aria-label="label(item)"
                :aria-current="item.position === current ? 'step' : undefined"
                class="relative flex h-8 items-center justify-center rounded-md border text-xs font-medium tabular-nums transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                :class="tone(item)"
                @click="emit('navigate')"
                >{{ item.position }}<Flag v-if="item.flagged" class="absolute -right-1 -top-1 size-3 fill-amber text-amber" aria-hidden="true" /><span
                    v-else-if="item.read"
                    class="absolute right-0.5 top-0.5 size-1.5 rounded-full bg-amber"
                    aria-hidden="true"
            /></Link>
        </nav>
        <ul class="grid grid-cols-2 gap-x-3 gap-y-1 text-[11px] text-muted-foreground">
            <template v-if="!hideCorrectness">
                <li class="flex items-center gap-1.5">
                    <span class="size-2.5 rounded-sm border border-green-600 bg-green-50" />Correct {{ counts.correct }}
                </li>
                <li class="flex items-center gap-1.5">
                    <span class="size-2.5 rounded-sm border border-red-500 bg-red-50" />Incorrect {{ counts.wrong }}
                </li>
            </template>
            <li v-else class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm border border-primary/60 bg-secondary" />Saved</li>
            <li class="flex items-center gap-1.5"><Flag class="size-3 fill-amber text-amber" />Flagged {{ counts.flagged }}</li>
            <li class="flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-amber" />Read {{ counts.read }}</li>
        </ul>
    </section>
</template>
