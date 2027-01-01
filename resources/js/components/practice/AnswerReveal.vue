<script setup lang="ts">
import ListenButton from '@/components/practice/ListenButton.vue';
import RichText from '@/components/practice/RichText.vue';
import { APP_NAME } from '@/lib/brand';
import { readableText } from '@/lib/readable';
import type { QuestionResult } from '@/types/practice';
import { BadgeCheck, CheckCircle2, Clock, Lightbulb, Sparkles, Users, XCircle } from 'lucide-vue-next';
import { computed, ref } from 'vue';
const props = defineProps<{
    result: QuestionResult;
    selected: string | null;
    options: Record<string, string>;
}>();
const candidates = computed(() => props.result.candidates ?? null);
/** Listen mode reads the correct answer, the explanation and the key points as shown. */
const reading = ref<HTMLElement | null>(null);
function listenText(): string {
    const answer = props.options[props.result.correct_option];
    const intro = `The correct answer is ${props.result.correct_option}${answer ? ': ' + answer : ''}. `;
    return intro + readableText(reading.value);
}
function seconds(value: number | null | undefined): string {
    if (value === null || value === undefined) return '—';
    if (value < 60) return value + 's';
    return Math.floor(value / 60) + 'm ' + String(value % 60).padStart(2, '0') + 's';
}
</script>
<template>
    <section role="status" class="space-y-5">
        <div
            class="flex items-start gap-3 rounded-xl border p-4"
            :class="result.is_correct ? 'border-success/40 bg-success-soft' : 'border-danger/40 bg-danger-soft'"
        >
            <component
                :is="result.is_correct ? CheckCircle2 : XCircle"
                class="mt-0.5 size-5 shrink-0"
                :class="result.is_correct ? 'text-success-foreground' : 'text-destructive'"
                aria-hidden="true"
            />
            <div class="min-w-0">
                <h2 class="font-semibold" :class="result.is_correct ? 'text-success-foreground' : 'text-destructive'">
                    {{ result.is_correct ? 'Correct answer' : 'Incorrect answer' }}
                </h2>
                <p class="mt-1 text-sm">
                    Correct option: <strong>{{ result.correct_option }}</strong>
                    <span v-if="selected && !result.is_correct"> · You chose {{ selected }}</span>
                    <span v-if="result.time_seconds !== null && result.time_seconds !== undefined" class="text-muted-foreground">
                        · Your time {{ seconds(result.time_seconds) }}</span
                    >
                </p>
            </div>
        </div>

        <div v-if="candidates" class="rounded-xl border bg-card p-4">
            <h3 class="flex items-center gap-2 text-sm font-semibold">
                <Users class="size-4 text-primary" aria-hidden="true" />Candidate performance
            </h3>
            <dl class="mt-3 grid grid-cols-3 gap-3 text-center">
                <div class="rounded-lg bg-muted/60 p-3">
                    <dt class="text-[11px] uppercase tracking-wide text-muted-foreground">Candidates correct</dt>
                    <dd class="text-xl font-semibold tabular-nums">{{ candidates.correct_percent }}%</dd>
                </div>
                <div class="rounded-lg bg-muted/60 p-3">
                    <dt class="text-[11px] uppercase tracking-wide text-muted-foreground">Topic average</dt>
                    <dd class="text-xl font-semibold tabular-nums">{{ candidates.topic_percent === null ? '—' : candidates.topic_percent + '%' }}</dd>
                </div>
                <div class="rounded-lg bg-muted/60 p-3">
                    <dt class="flex items-center justify-center gap-1 text-[11px] uppercase tracking-wide text-muted-foreground">
                        <Clock class="size-3" aria-hidden="true" />Average time
                    </dt>
                    <dd class="text-xl font-semibold tabular-nums">{{ seconds(candidates.average_seconds) }}</dd>
                </div>
            </dl>
            <ul class="mt-4 space-y-1.5" aria-label="How candidates answered">
                <li v-for="(_, key) in options" :key="key" class="flex items-center gap-2 text-xs">
                    <span class="w-4 font-semibold">{{ key }}</span>
                    <span class="h-2 flex-1 overflow-hidden rounded-full bg-muted">
                        <span
                            class="block h-full rounded-full"
                            :class="key === result.correct_option ? 'bg-success' : 'mw-logo-line opacity-50'"
                            :style="{ width: (candidates.options[key] ?? 0) + '%' }"
                        />
                    </span>
                    <span class="w-9 text-right tabular-nums text-muted-foreground">{{ candidates.options[key] ?? 0 }}%</span>
                </li>
            </ul>
            <p class="mt-3 text-[11px] text-muted-foreground">
                Based on {{ candidates.attempts.toLocaleString() }} answers. Refreshed every few minutes.
            </p>
        </div>

        <p v-if="result.topic" class="text-sm text-muted-foreground"><span class="font-semibold text-foreground">Topic:</span> {{ result.topic }}</p>

        <p
            v-if="result.guideline_update"
            class="flex flex-wrap items-center gap-x-2 gap-y-1 rounded-lg border border-success/30 bg-success-soft px-3 py-2 text-sm text-success-foreground"
        >
            <BadgeCheck class="size-4 shrink-0" aria-hidden="true" />
            <strong>Updated for current guidance · {{ result.guideline_update.date }}</strong>
            <span v-if="result.guideline_update.note" class="opacity-90">{{ result.guideline_update.note }}</span>
        </p>

        <div ref="reading" class="space-y-5">
            <div v-if="result.explanation_html || result.explanation" class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-lg font-semibold">Explanation</h3>
                    <ListenButton data-no-read :key="result.correct_option + (result.explanation ?? '').length" :text="listenText" label="Listen" />
                </div>
                <RichText :html="result.explanation_html" :text="result.explanation" variant="reading" />
            </div>

            <div v-if="result.key_points_html" class="mw-logo-left rounded-xl bg-secondary/60 p-4">
                <h3 class="mb-2 flex items-center gap-2 text-sm font-semibold">
                    <Lightbulb class="size-4 text-primary" aria-hidden="true" />Key points
                </h3>
                <RichText :html="result.key_points_html" class="text-sm" />
            </div>
        </div>

        <div v-if="result.mnemonics_html" class="rounded-xl border-l-4 p-4" style="border-color: var(--amber); background: var(--tint-amber-bg)">
            <h3 class="mb-2 flex items-center gap-2 text-sm font-semibold" style="color: var(--tint-amber-fg)">
                <Sparkles class="size-4" aria-hidden="true" />Mnemonic
            </h3>
            <RichText :html="result.mnemonics_html" class="text-sm" />
        </div>

        <!-- Copyright notice under every explanation (Terms of use: copyright). -->
        <p class="border-t pt-3 text-[11px] leading-relaxed text-muted-foreground">
            © {{ APP_NAME }}. This question and explanation are copyright and for your personal revision only. Copying, sharing or posting them on
            any website or social media is not allowed.
            <a href="/terms" class="underline hover:text-foreground">Terms of use</a>
        </p>
    </section>
</template>
