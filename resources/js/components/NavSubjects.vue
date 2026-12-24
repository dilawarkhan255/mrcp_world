<script setup lang="ts">
// The Question Bank group of the sidebar: "Main MCQ Bank" on top, then the exam's subjects in a
// framed box that scrolls on its own (so Past Papers, Textbook… stay in view): its scrollbar always
// shows, a fade and a "More" arrow say when subjects are hidden below (a fade above when scrolled),
// a filter when the list is long, and the open subject scrolled into view.
import { SidebarMenuSub, SidebarMenuSubButton, SidebarMenuSubItem, useSidebar } from '@/components/ui/sidebar';
import { useNavActive } from '@/composables/useNavActive';
import { navIcon } from '@/lib/nav-icons';
import type { NavNode } from '@/types';
import { Link } from '@inertiajs/vue3';
import { ChevronDown, Lock, Search, X } from 'lucide-vue-next';
import { computed, nextTick, onMounted, ref, watch } from 'vue';

const props = defineProps<{ nodes: NavNode[] }>();

/** A filter box shows from this many subjects. */
const FILTER_FROM = 8;

const { setOpenMobile } = useSidebar();
const { isActive } = useNavActive();
const closeMobile = () => setOpenMobile(false);

const fixed = computed(() => props.nodes.filter((node) => !node.subject));
const subjects = computed(() => props.nodes.filter((node) => node.subject));
const query = ref('');
const shown = computed(() => {
    const words = query.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
    return words.length ? subjects.value.filter((node) => words.every((word) => node.title.toLowerCase().includes(word))) : subjects.value;
});

const box = ref<HTMLElement | null>(null);
/** Subjects hidden above or below the box's view, for its fades and the "More" arrow. */
const hiddenAbove = ref(false);
const hiddenBelow = ref(false);
function measure(): void {
    const el = box.value;
    hiddenAbove.value = !!el && el.scrollTop > 2;
    hiddenBelow.value = !!el && el.scrollTop + el.clientHeight < el.scrollHeight - 2;
}
/** One box-height down, keeping a row of the old view. */
function showMore(): void {
    box.value?.scrollBy({ top: box.value.clientHeight - 32, behavior: 'smooth' });
}
onMounted(async () => {
    await nextTick();
    const active = box.value?.querySelector<HTMLElement>('[data-active="true"]');
    if (box.value && active) {
        // Only the box scrolls (never the page): put the open subject near the middle.
        box.value.scrollTop = active.offsetTop - box.value.clientHeight / 2 + active.clientHeight / 2;
    }
    measure();
});
watch(shown, () => nextTick(measure));

function formatCount(count?: number): string {
    return count === undefined ? '' : count >= 1000 ? (count / 1000).toFixed(count >= 10000 ? 0 : 1) + 'k' : String(count);
}
</script>
<template>
    <SidebarMenuSub class="mw-subjects ml-2.5 mr-1 pl-1.5 pr-1">
        <SidebarMenuSubItem v-for="node in fixed" :key="node.title">
            <SidebarMenuSubButton as-child :is-active="isActive(node)" class="mw-subject-link h-8">
                <Link :href="node.href ?? '/dashboard'" :aria-current="isActive(node) ? 'page' : undefined" @click="closeMobile">
                    <component :is="navIcon(node.icon)" v-if="navIcon(node.icon)" class="size-3.5 shrink-0" aria-hidden="true" />
                    <span class="min-w-0 flex-1 truncate font-medium">{{ node.title }}</span>
                    <Lock v-if="node.locked" class="size-3 shrink-0 text-muted-foreground" aria-label="Needs a subscription" />
                    <span v-else-if="node.count" class="mw-subject-count">{{ formatCount(node.count) }}</span>
                </Link>
            </SidebarMenuSubButton>
        </SidebarMenuSubItem>

        <template v-if="subjects.length">
            <li class="mt-1.5 flex items-center justify-between px-2 text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">
                <span>Subjects</span><span class="tabular-nums">{{ subjects.length }}</span>
            </li>
            <li v-if="subjects.length >= FILTER_FROM" class="relative mb-1 mt-1">
                <Search class="pointer-events-none absolute left-2 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                <label for="mw-subject-filter" class="sr-only">Filter subjects</label>
                <input
                    id="mw-subject-filter"
                    v-model="query"
                    type="search"
                    autocomplete="off"
                    placeholder="Filter subjects…"
                    class="mw-search-input h-8 w-full rounded-md border border-sidebar-border bg-background pl-7 pr-7 text-xs outline-none focus-visible:border-primary focus-visible:ring-2 focus-visible:ring-primary/20"
                    @keydown.esc="query = ''"
                />
                <button
                    v-if="query"
                    type="button"
                    class="absolute right-1.5 top-1/2 flex size-5 -translate-y-1/2 items-center justify-center rounded text-muted-foreground hover:bg-muted hover:text-foreground"
                    aria-label="Clear the filter"
                    @click="query = ''"
                >
                    <X class="size-3" aria-hidden="true" />
                </button>
            </li>
            <li class="mw-subjects-frame" :class="{ 'is-hidden-above': hiddenAbove, 'is-hidden-below': hiddenBelow }">
                <ul ref="box" class="mw-subjects-box relative space-y-0.5" aria-label="Subjects" @scroll.passive="measure">
                    <SidebarMenuSubItem v-for="node in shown" :key="node.href ?? node.title">
                        <SidebarMenuSubButton as-child :is-active="isActive(node)" class="mw-subject-link h-auto min-h-8 py-1.5">
                            <Link
                                :href="node.href ?? '/dashboard'"
                                :aria-current="isActive(node) ? 'page' : undefined"
                                :title="node.title + (node.count ? ' · ' + node.count + ' MCQs' : '')"
                                @click="closeMobile"
                            >
                                <component :is="navIcon(node.icon)" v-if="navIcon(node.icon)" class="size-3.5 shrink-0" aria-hidden="true" />
                                <!-- A long name takes a second line rather than being cut. -->
                                <span class="line-clamp-2 min-w-0 flex-1 leading-snug">{{ node.title }}</span>
                                <span v-if="node.count" class="mw-subject-count">{{ formatCount(node.count) }}</span>
                            </Link>
                        </SidebarMenuSubButton>
                    </SidebarMenuSubItem>
                    <li v-if="!shown.length" class="px-2 py-3 text-center text-xs text-muted-foreground">No subject matches “{{ query }}”.</li>
                </ul>
                <button v-if="hiddenBelow" type="button" class="mw-subjects-more" @click="showMore">
                    More subjects <ChevronDown class="size-3" aria-hidden="true" />
                </button>
            </li>
        </template>
    </SidebarMenuSub>
</template>
