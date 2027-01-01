<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { requestExamFullscreen } from '@/composables/useStrictExam';
import { ShieldAlert } from 'lucide-vue-next';
import { ref, watch } from 'vue';

/**
 * The strict exam rules, shown before every mock or paper starts: the student ticks that they
 * agree, and the start click also opens full screen. The server refuses a start without `agree`.
 */
const props = defineProps<{ open: boolean; title: string; processing?: boolean; error?: string }>();
const emit = defineEmits<{ 'update:open': [boolean]; start: [] }>();
const agreed = ref(false);
watch(
    () => props.open,
    (open) => {
        if (open) agreed.value = false;
    },
);
function start() {
    if (!agreed.value) return;
    requestExamFullscreen();
    emit('start');
}
</script>

<template>
    <Dialog :open="open" @update:open="(value: boolean) => emit('update:open', value)">
        <DialogContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2"
                    ><ShieldAlert class="size-5 text-danger-foreground" aria-hidden="true" />{{ title }}: strict exam mode</DialogTitle
                >
                <DialogDescription>Read these rules. They are applied like a real exam.</DialogDescription>
            </DialogHeader>
            <div class="rounded-lg border border-danger/40 bg-danger-soft p-4 text-sm">
                <p class="font-semibold">If you leave the exam screen, your mock fails.</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li>The mock opens in full screen. Stay on this screen until you finish.</li>
                    <li>Opening another tab, window, app or page of the site, leaving full screen, or locking your phone counts as leaving.</li>
                    <li>The first time you leave, you get one warning. The second time, the mock ends and is marked <strong>Failed</strong>.</li>
                    <li>No notes, books, other websites or help from anyone.</li>
                </ul>
            </div>
            <p class="text-sm text-muted-foreground">
                A mock completed without failing (at least 20 questions, or the full exam) earns a certificate you can download as a PDF. Its score is
                an MRCP-style practice score, not an official MRCP(UK) score.
            </p>
            <label class="flex cursor-pointer items-start gap-3 text-sm font-medium">
                <input v-model="agreed" type="checkbox" class="mt-0.5 size-4 accent-[hsl(var(--primary))]" />
                I have read the rules and agree that leaving the exam screen twice fails my mock.
            </label>
            <InputError :message="error" />
            <DialogFooter class="gap-2">
                <Button variant="outline" class="mw-gradient-border" @click="emit('update:open', false)">Not now</Button>
                <Button :disabled="!agreed || processing" @click="start">Agree and start</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
