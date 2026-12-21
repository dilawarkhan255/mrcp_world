<script setup lang="ts">
import LabValuesBrowser from '@/components/practice/LabValuesBrowser.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { ExternalLink, FlaskConical } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Normal lab values in a pop-up card on the practice and mock screens, like the reference ranges
 * the real exam provides. L opens it, Esc closes it. The full list is also a page (/lab-values).
 */
const open = ref(false);

/** L opens the card; ignored while typing and with Ctrl, Alt or Command held. */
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
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button variant="outline" size="sm" title="Normal lab values (L)"><FlaskConical class="size-4" aria-hidden="true" />Lab values</Button>
        </DialogTrigger>
        <DialogContent class="flex h-[85vh] max-h-[760px] w-[96vw] max-w-4xl flex-col gap-0 overflow-hidden p-0">
            <DialogHeader class="border-b px-5 py-4 text-left">
                <DialogTitle class="flex items-center gap-2">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary"
                        ><FlaskConical class="size-4" aria-hidden="true"
                    /></span>
                    Normal lab values
                </DialogTitle>
                <DialogDescription class="flex flex-wrap items-center gap-x-3">
                    Adult reference ranges. Press <kbd class="mw-kbd">Esc</kbd> to go back to the question.
                    <a href="/lab-values" target="_blank" class="inline-flex items-center gap-1 font-semibold text-primary hover:underline"
                        >Open as a page<ExternalLink class="size-3" aria-hidden="true"
                    /></a>
                </DialogDescription>
            </DialogHeader>
            <div class="flex min-h-0 flex-1 flex-col p-5">
                <LabValuesBrowser autofocus />
            </div>
        </DialogContent>
    </Dialog>
</template>
