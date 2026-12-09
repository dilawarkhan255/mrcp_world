<script setup lang="ts">
import AnsweredProgress from '@/components/practice/AnsweredProgress.vue';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import type { ResumePromptData, SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { PlayCircle, Plus } from 'lucide-vue-next';
import { ref, watch } from 'vue';

/**
 * Once after a login, or when a signed-in student opens the site again: continue the
 * unfinished practice session or start a new one (App\Support\ResumePrompt).
 */
const page = usePage<SharedData>();
const prompt = ref<ResumePromptData | null>(null);
const open = ref(false);

watch(
    () => page.props.resumePrompt,
    (value) => {
        // Not when the student is already on that session.
        if (value && !page.url.startsWith(value.href)) {
            prompt.value = value;
            open.value = true;
        }
    },
    { immediate: true },
);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent v-if="prompt" class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Continue where you left off?</DialogTitle>
                <DialogDescription>You have a practice session you did not finish.</DialogDescription>
            </DialogHeader>
            <div class="rounded-xl border bg-muted/40 p-4">
                <p v-if="prompt.exam" class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">{{ prompt.exam }}</p>
                <p class="mt-1 font-semibold">{{ prompt.title }}</p>
                <AnsweredProgress class="mt-3" :answered="prompt.answered" :total="prompt.total" />
            </div>
            <DialogFooter class="gap-2 sm:gap-2">
                <Link :href="prompt.new_href" class="mw-btn mw-btn-secondary" @click="open = false"
                    ><Plus class="size-4" aria-hidden="true" />Start a new session</Link
                >
                <Link :href="prompt.href" class="mw-btn mw-btn-primary" @click="open = false"
                    ><PlayCircle class="size-4" aria-hidden="true" />Continue session</Link
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
