<script setup lang="ts">
import labValues from '@/content/lab-values.json';
import { Search, X } from 'lucide-vue-next';
import { computed, nextTick, ref } from 'vue';

/**
 * The normal lab values, organised: a search, the groups as a list (chips on a phone) and one
 * table per group with test, range and unit. Used by the pop-up on the MCQ screens and by the
 * Lab values page. The ranges live in content/lab-values.json.
 */
const props = defineProps<{ autofocus?: boolean; columns?: boolean }>();

const query = ref('');
const active = ref(labValues.groups[0]?.title ?? '');
const scroller = ref<HTMLElement | null>(null);

const groups = computed(() => {
    const words = query.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
    if (!words.length) return labValues.groups;
    return labValues.groups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => {
                const text = `${group.title} ${item.test} ${item.unit}`.toLowerCase();
                return words.every((word) => text.includes(word));
            }),
        }))
        .filter((group) => group.items.length);
});
const count = computed(() => groups.value.reduce((total, group) => total + group.items.length, 0));

const slug = (title: string) => 'lab-' + title.toLowerCase().replace(/[^a-z0-9]+/g, '-');
async function show(title: string) {
    active.value = title;
    await nextTick();
    document.getElementById(slug(title))?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
/** The group at the top of the list becomes the highlighted one while scrolling. */
function onScroll() {
    const box = scroller.value;
    if (!box || query.value) return;
    const top = box.getBoundingClientRect().top;
    for (const group of groups.value) {
        const element = document.getElementById(slug(group.title));
        if (element && element.getBoundingClientRect().bottom > top + 24) {
            active.value = group.title;
            break;
        }
    }
}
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
                class="h-10 w-full rounded-lg border bg-background pl-9 pr-9 text-sm shadow-sm"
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
            <!-- The groups: a list beside the tables from md up. -->
            <nav v-if="!query" class="hidden w-48 shrink-0 md:block" aria-label="Groups of tests">
                <ul class="space-y-0.5">
                    <li v-for="group in labValues.groups" :key="group.title">
                        <button
                            type="button"
                            class="flex w-full items-center justify-between rounded-md px-3 py-1.5 text-left text-sm transition"
                            :class="
                                active === group.title
                                    ? 'bg-primary/10 font-semibold text-primary'
                                    : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                            "
                            @click="show(group.title)"
                        >
                            {{ group.title }}<span class="text-xs tabular-nums opacity-70">{{ group.items.length }}</span>
                        </button>
                    </li>
                </ul>
            </nav>

            <div ref="scroller" class="min-h-0 flex-1 overflow-y-auto pr-1" @scroll.passive="onScroll">
                <!-- The groups as chips on a phone. -->
                <div v-if="!query" class="mb-3 flex gap-1.5 overflow-x-auto pb-1 md:hidden">
                    <button
                        v-for="group in labValues.groups"
                        :key="group.title"
                        type="button"
                        class="shrink-0 rounded-full border px-3 py-1 text-xs font-medium"
                        :class="active === group.title ? 'border-primary bg-primary/10 text-primary' : 'text-muted-foreground'"
                        @click="show(group.title)"
                    >
                        {{ group.title }}
                    </button>
                </div>

                <p v-if="query" class="mb-3 text-xs text-muted-foreground">{{ count }} {{ count === 1 ? 'test' : 'tests' }} found</p>
                <p v-if="!groups.length" class="py-10 text-center text-sm text-muted-foreground">No test matches "{{ query }}".</p>

                <div :class="columns ? 'grid gap-4 xl:grid-cols-2' : 'space-y-4'">
                    <section
                        v-for="group in groups"
                        :id="slug(group.title)"
                        :key="group.title"
                        class="scroll-mt-2 overflow-hidden rounded-xl border bg-card shadow-sm"
                        :aria-labelledby="slug(group.title) + '-title'"
                    >
                        <h3 :id="slug(group.title) + '-title'" class="border-b bg-muted/50 px-4 py-2 text-sm font-semibold">{{ group.title }}</h3>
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
