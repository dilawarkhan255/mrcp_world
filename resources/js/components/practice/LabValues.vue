<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import labValues from '@/content/lab-values.json';
import { FlaskConical, Search } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Normal lab values beside the MCQ (practice and mock screens), like the reference ranges the
 * real exam provides. The ranges live in content/lab-values.json. L opens the panel.
 */
const open = ref(false);
const query = ref('');

const groups = computed(() => {
    const words = query.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
    if (!words.length) return labValues.groups;
    return labValues.groups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => {
                const text = `${group.title} ${item.test}`.toLowerCase();
                return words.every((word) => text.includes(word));
            }),
        }))
        .filter((group) => group.items.length);
});

/** L opens the panel; ignored while typing and with Ctrl, Alt or Command held. */
function onKey(event: KeyboardEvent) {
    if (event.ctrlKey || event.metaKey || event.altKey || event.defaultPrevented || open.value) return;
    const target = event.target instanceof Element ? event.target : null;
    if (target?.closest('input, textarea, select, [contenteditable=""], [contenteditable="true"], [role=dialog]')) return;
    if (event.key === 'l' || event.key === 'L') {
        event.preventDefault();
        open.value = true;
    }
}
onMounted(() => window.addEventListener('keydown', onKey));
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>

<template>
    <Sheet v-model:open="open">
        <SheetTrigger as-child>
            <Button variant="outline" size="sm" title="Normal lab values (L)"><FlaskConical class="size-4" aria-hidden="true" />Lab values</Button>
        </SheetTrigger>
        <SheetContent side="right" class="flex w-[26rem] max-w-[92vw] flex-col gap-0 p-0">
            <SheetHeader class="border-b p-4 text-left">
                <SheetTitle>Normal lab values</SheetTitle>
                <SheetDescription>{{ labValues.note }}</SheetDescription>
                <div class="relative mt-2">
                    <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                    <label for="lab-search" class="sr-only">Find a test</label>
                    <input
                        id="lab-search"
                        v-model="query"
                        type="search"
                        placeholder="Find a test, e.g. sodium"
                        class="h-9 w-full rounded-md border bg-background pl-9 pr-3 text-sm"
                    />
                </div>
            </SheetHeader>
            <div class="flex-1 overflow-y-auto p-4">
                <p v-if="!groups.length" class="py-6 text-center text-sm text-muted-foreground">No test matches "{{ query }}".</p>
                <section v-for="group in groups" :key="group.title" class="mb-5 last:mb-0">
                    <h3 class="mb-1.5 text-xs font-semibold uppercase tracking-widest text-primary">{{ group.title }}</h3>
                    <table class="w-full text-sm">
                        <tbody>
                            <tr v-for="item in group.items" :key="item.test" class="border-b last:border-0">
                                <th scope="row" class="py-1.5 pr-3 text-left font-normal">{{ item.test }}</th>
                                <td class="whitespace-nowrap py-1.5 text-right font-medium tabular-nums">{{ item.range }}</td>
                                <td class="w-20 whitespace-nowrap py-1.5 pl-2 text-xs text-muted-foreground">{{ item.unit }}</td>
                            </tr>
                        </tbody>
                    </table>
                </section>
            </div>
        </SheetContent>
    </Sheet>
</template>
