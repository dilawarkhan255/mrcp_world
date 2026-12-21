<script setup lang="ts">
import { ArrowLeft, FlaskConical, LayoutGrid, Search, X } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

/**
 * The normal lab values, organised: a search, the groups as a list (chips on a phone) and one
 * card per group with test, range and unit. All cards show by default; choosing a group shows
 * only that group's card, in place at the top (no scrolling to it). Used by the pop-up on the
 * MCQ screens and by the Lab values page. The ranges come from the database (Content → Lab values).
 */
export interface LabGroup {
    title: string;
    items: { test: string; range: string; unit: string }[];
}
const props = defineProps<{ groups: LabGroup[]; note?: string; autofocus?: boolean; columns?: boolean }>();
const labValues = computed(() => ({ groups: props.groups, note: props.note ?? '' }));

const query = ref('');
/** The chosen group's title, or null for all groups. */
const active = ref<string | null>(null);
const scroller = ref<HTMLElement | null>(null);
const total = computed(() => labValues.value.groups.reduce((sum, group) => sum + group.items.length, 0));

const visible = computed(() => {
    const words = query.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
    if (!words.length) {
        return active.value ? labValues.value.groups.filter((group) => group.title === active.value) : labValues.value.groups;
    }
    return labValues.value.groups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => {
                const text = `${group.title} ${item.test} ${item.unit}`.toLowerCase();
                return words.every((word) => text.includes(word));
            }),
        }))
        .filter((group) => group.items.length);
});
const count = computed(() => visible.value.reduce((sum, group) => sum + group.items.length, 0));
/** One group chosen (and no search): its card gets the larger, detailed look. */
const single = computed(() => !query.value && active.value !== null);

async function show(title: string | null) {
    active.value = title;
    await nextTick();
    scroller.value?.scrollTo({ top: 0 });
}
// A search looks through every group.
watch(query, (value) => {
    if (value) active.value = null;
});

const slug = (title: string) => 'lab-' + title.toLowerCase().replace(/[^a-z0-9]+/g, '-');
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col">
        <div class="relative">
            <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
            <label for="lab-search" class="sr-only">Find a test</label>
            <input
                id="lab-search"
                v-model="query"
                type="search"
                :autofocus="props.autofocus"
                placeholder="Find a test, e.g. sodium, TSH or pH"
                class="mw-search-input h-10 w-full rounded-lg border bg-background pl-9 pr-9 text-sm shadow-sm"
            />
            <button
                v-if="query"
                type="button"
                class="absolute right-2 top-1/2 flex size-6 -translate-y-1/2 items-center justify-center rounded text-muted-foreground hover:bg-muted"
                @click="query = ''"
            >
                <X class="size-3.5" aria-hidden="true" /><span class="sr-only">Clear the search</span>
            </button>
        </div>

        <div class="mt-4 flex min-h-0 flex-1 gap-5">
            <!-- The groups: a list beside the cards from md up. -->
            <nav class="hidden w-52 shrink-0 overflow-y-auto md:block" aria-label="Groups of tests">
                <ul class="space-y-0.5">
                    <li>
                        <button
                            type="button"
                            class="flex w-full items-center gap-2 rounded-md px-3 py-1.5 text-left text-sm transition"
                            :class="
                                active === null && !query
                                    ? 'bg-primary/10 font-semibold text-primary'
                                    : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                            "
                            :aria-pressed="active === null && !query"
                            @click="
                                query = '';
                                show(null);
                            "
                        >
                            <LayoutGrid class="size-3.5 shrink-0" aria-hidden="true" />
                            <span class="flex-1">All groups</span><span class="text-xs tabular-nums opacity-70">{{ total }}</span>
                        </button>
                    </li>
                    <li class="my-1.5 border-t" aria-hidden="true"></li>
                    <li v-for="group in labValues.groups" :key="group.title">
                        <button
                            type="button"
                            class="flex w-full items-center justify-between rounded-md px-3 py-1.5 text-left text-sm transition"
                            :class="
                                active === group.title
                                    ? 'bg-primary/10 font-semibold text-primary'
                                    : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                            "
                            :aria-pressed="active === group.title"
                            @click="
                                query = '';
                                show(group.title);
                            "
                        >
                            {{ group.title }}<span class="text-xs tabular-nums opacity-70">{{ group.items.length }}</span>
                        </button>
                    </li>
                </ul>
            </nav>

            <div ref="scroller" class="min-h-0 flex-1 overflow-y-auto pr-1">
                <!-- The groups as chips on a phone. -->
                <div class="mb-3 flex gap-1.5 overflow-x-auto pb-1 md:hidden">
                    <button
                        type="button"
                        class="shrink-0 rounded-full border px-3 py-1 text-xs font-medium"
                        :class="active === null && !query ? 'border-primary bg-primary/10 text-primary' : 'text-muted-foreground'"
                        @click="
                            query = '';
                            show(null);
                        "
                    >
                        All
                    </button>
                    <button
                        v-for="group in labValues.groups"
                        :key="group.title"
                        type="button"
                        class="shrink-0 rounded-full border px-3 py-1 text-xs font-medium"
                        :class="active === group.title ? 'border-primary bg-primary/10 text-primary' : 'text-muted-foreground'"
                        @click="
                            query = '';
                            show(group.title);
                        "
                    >
                        {{ group.title }}
                    </button>
                </div>

                <p v-if="query" class="mb-3 text-xs text-muted-foreground">{{ count }} {{ count === 1 ? 'test' : 'tests' }} found</p>
                <p v-if="!visible.length" class="py-10 text-center text-sm text-muted-foreground">
                    {{ query ? `No test matches "${query}".` : 'No lab values yet.' }}
                </p>

                <!-- One group chosen: a single detailed card at the top. -->
                <section
                    v-if="single && visible[0]"
                    :key="visible[0].title"
                    class="mw-lab-card overflow-hidden rounded-xl border bg-card shadow-sm"
                    :aria-labelledby="slug(visible[0].title) + '-title'"
                >
                    <header class="relative flex flex-wrap items-center gap-3 border-b px-5 py-4">
                        <span class="absolute inset-x-0 top-0 h-[3px] [background:var(--logo-gradient)]" aria-hidden="true"></span>
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                            <FlaskConical class="size-5" aria-hidden="true" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">Normal ranges</p>
                            <h3 :id="slug(visible[0].title) + '-title'" class="text-base font-semibold leading-tight">{{ visible[0].title }}</h3>
                        </div>
                        <span class="rounded-full border bg-muted/40 px-2.5 py-0.5 text-xs font-medium tabular-nums text-muted-foreground">
                            {{ visible[0].items.length }} {{ visible[0].items.length === 1 ? 'test' : 'tests' }}
                        </span>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-primary hover:bg-primary/10"
                            @click="show(null)"
                        >
                            <ArrowLeft class="size-3.5" aria-hidden="true" />All groups
                        </button>
                    </header>
                    <table class="w-full text-sm">
                        <thead class="bg-muted/40 text-[11px] uppercase tracking-wider text-muted-foreground">
                            <tr>
                                <th scope="col" class="px-5 py-2 text-left font-semibold">Test</th>
                                <th scope="col" class="px-2 py-2 text-right font-semibold">Normal range</th>
                                <th scope="col" class="w-28 py-2 pl-2 pr-5 text-left font-semibold">Unit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in visible[0].items" :key="item.test" class="border-t transition-colors hover:bg-primary/[0.04]">
                                <th scope="row" class="px-5 py-2.5 text-left font-medium">{{ item.test }}</th>
                                <td class="whitespace-nowrap px-2 py-2.5 text-right font-semibold tabular-nums text-primary">{{ item.range }}</td>
                                <td class="w-28 whitespace-nowrap py-2.5 pl-2 pr-5 text-xs text-muted-foreground">{{ item.unit }}</td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <!-- All groups (or search results): every card. -->
                <div v-else :class="columns ? 'grid gap-4 xl:grid-cols-2' : 'space-y-4'">
                    <section
                        v-for="group in visible"
                        :id="slug(group.title)"
                        :key="group.title"
                        class="overflow-hidden rounded-xl border bg-card shadow-sm"
                        :aria-labelledby="slug(group.title) + '-title'"
                    >
                        <h3 :id="slug(group.title) + '-title'" class="border-b bg-muted/50 text-sm font-semibold">
                            <button
                                type="button"
                                class="flex w-full items-center justify-between px-4 py-2 text-left hover:text-primary"
                                :title="'Show only ' + group.title"
                                @click="
                                    query = '';
                                    show(group.title);
                                "
                            >
                                {{ group.title }}<span class="text-xs font-normal tabular-nums text-muted-foreground">{{ group.items.length }}</span>
                            </button>
                        </h3>
                        <table class="w-full text-sm">
                            <thead class="sr-only">
                                <tr>
                                    <th scope="col">Test</th>
                                    <th scope="col">Normal range</th>
                                    <th scope="col">Unit</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in group.items" :key="item.test" class="border-b last:border-0 even:bg-muted/20">
                                    <th scope="row" class="px-4 py-2 text-left font-normal">{{ item.test }}</th>
                                    <td class="whitespace-nowrap px-2 py-2 text-right font-semibold tabular-nums">{{ item.range }}</td>
                                    <td class="w-24 whitespace-nowrap py-2 pl-2 pr-4 text-xs text-muted-foreground">{{ item.unit }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </section>
                </div>
                <p class="mt-4 text-xs text-muted-foreground">{{ labValues.note }}</p>
            </div>
        </div>
    </div>
</template>

<style scoped>
.mw-lab-card {
    animation: mw-lab-in 180ms ease-out;
}
@keyframes mw-lab-in {
    from {
        opacity: 0;
        transform: translateY(4px);
    }
}
@media (prefers-reduced-motion: reduce) {
    .mw-lab-card {
        animation: none;
    }
}
</style>
