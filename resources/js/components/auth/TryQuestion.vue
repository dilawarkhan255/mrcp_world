<script setup lang="ts">
import RichText from '@/components/practice/RichText.vue';
import { ArrowRight, Check, Sparkles, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/**
 * "Try one now" beside the login and sign-up forms: one real free-demo MCQ
 * (LandingController::sample, its answer is public in the demo too). Choosing
 * an option marks it and opens the start of the explanation, then invites the
 * student to unlock the rest of the bank.
 */
export interface TrySample {
    exam: string;
    subject: string | null;
    body_html: string | null;
    options: Record<string, string>;
    correct_option: string;
    explanation_html: string | null;
}
const props = defineProps<{ sample: TrySample; more: string; cta: string }>();
const emit = defineEmits<{ unlock: [] }>();

const chosen = ref<string | null>(null);
const right = computed(() => chosen.value === props.sample.correct_option);

function optionClass(key: string): string {
    if (chosen.value === null) return 'hover:border-primary/50 hover:bg-primary/5';
    if (key === props.sample.correct_option) return 'mw-state-correct font-medium';
    if (key === chosen.value) return 'mw-state-wrong';
    return 'opacity-60';
}
</script>

<template>
    <article class="relative overflow-hidden rounded-2xl border bg-card shadow-xl shadow-slate-900/5">
        <span class="mw-logo-line absolute inset-x-0 top-0 h-1" aria-hidden="true" />
        <div class="flex flex-wrap items-center gap-2 border-b px-5 py-3 text-xs font-semibold">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-2.5 py-1 text-primary"
                ><Sparkles class="size-3.5" aria-hidden="true" />Try one now · free</span
            >
            <span class="rounded-full border px-2.5 py-1 text-muted-foreground">{{ sample.exam }}</span>
            <span v-if="sample.subject" class="rounded-full border px-2.5 py-1 text-muted-foreground">{{ sample.subject }}</span>
        </div>
        <div class="px-5 py-4">
            <div class="mw-try-stem text-[15px] leading-relaxed"><RichText :html="sample.body_html" variant="stem" /></div>
            <ul class="mt-4 space-y-2" aria-label="Options">
                <li v-for="(text, key) in sample.options" :key="key">
                    <button
                        type="button"
                        class="flex w-full items-start gap-3 rounded-xl border px-3 py-2 text-left text-sm transition"
                        :class="optionClass(String(key))"
                        :disabled="chosen !== null"
                        @click="chosen = String(key)"
                    >
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-bold">
                            <Check v-if="chosen && key === sample.correct_option" class="size-3.5" stroke-width="3" aria-label="Correct answer" />
                            <X v-else-if="chosen && key === chosen" class="size-3.5" stroke-width="3" aria-label="Your answer" />
                            <template v-else>{{ key }}</template>
                        </span>
                        <span class="pt-0.5">{{ text }}</span>
                    </button>
                </li>
            </ul>
            <p v-if="chosen === null" class="mt-3 text-xs text-muted-foreground">Choose an answer to see the explanation.</p>
        </div>

        <div v-if="chosen !== null" class="border-t bg-muted/30 px-5 py-4">
            <p class="text-sm font-semibold" :class="right ? 'text-success' : 'text-danger'">
                {{ right ? 'Correct!' : 'Not quite.' }} The answer is {{ sample.correct_option }}.
            </p>
            <div class="mw-try-explanation relative mt-2 max-h-40 overflow-hidden text-sm">
                <RichText :html="sample.explanation_html" variant="reading" />
                <span class="pointer-events-none absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-[hsl(var(--card))] to-transparent" />
            </div>
            <button type="button" class="mw-btn mw-btn-primary mt-3 w-full gap-2" @click="emit('unlock')">
                {{ cta }} {{ more }} more like this<ArrowRight class="size-4" aria-hidden="true" />
            </button>
        </div>
    </article>
</template>
