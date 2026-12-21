<script setup lang="ts">
import { Pause, Play, Square, Volume2 } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

/**
 * Listen mode: reads a text aloud with the browser's own speech (Web Speech API, no account or
 * download), with pause, stop and speed. Long texts are read sentence by sentence, because some
 * browsers stop a long utterance part way. Hidden where the browser cannot speak.
 */
const props = defineProps<{ text: () => string; label?: string }>();

const supported = ref(false);
const state = ref<'idle' | 'playing' | 'paused'>('idle');
const rates = [1, 1.25, 1.5, 0.85];
const rate = ref(1);
let queue: string[] = [];
let run = 0;

onMounted(() => (supported.value = typeof window !== 'undefined' && 'speechSynthesis' in window));

function voice(): SpeechSynthesisVoice | undefined {
    const voices = window.speechSynthesis.getVoices();
    return voices.find((item) => item.lang === 'en-GB') ?? voices.find((item) => item.lang.startsWith('en'));
}

function chunks(text: string): string[] {
    const sentences =
        text
            .replace(/\s+/g, ' ')
            .trim()
            .match(/[^.!?]+[.!?]*\s*/g) ?? [];
    const parts: string[] = [];
    for (const sentence of sentences) {
        const last = parts[parts.length - 1];
        if (last !== undefined && last.length + sentence.length < 220) parts[parts.length - 1] = last + sentence;
        else parts.push(sentence);
    }
    return parts.filter((part) => part.trim());
}

function next(current: number) {
    if (current !== run) return;
    const part = queue.shift();
    if (part === undefined) {
        state.value = 'idle';
        return;
    }
    const utterance = new SpeechSynthesisUtterance(part);
    utterance.lang = 'en-GB';
    utterance.rate = rate.value;
    const chosen = voice();
    if (chosen) utterance.voice = chosen;
    utterance.onend = () => next(current);
    utterance.onerror = () => next(current);
    window.speechSynthesis.speak(utterance);
}

function play() {
    if (state.value === 'paused') {
        window.speechSynthesis.resume();
        state.value = 'playing';
        return;
    }
    stop();
    queue = chunks(props.text());
    if (!queue.length) return;
    state.value = 'playing';
    next(++run);
}
function pause() {
    window.speechSynthesis.pause();
    state.value = 'paused';
}
function stop() {
    run++;
    queue = [];
    if (supported.value) window.speechSynthesis.cancel();
    state.value = 'idle';
}
function changeRate() {
    rate.value = rates[(rates.indexOf(rate.value) + 1) % rates.length];
    // The new speed applies from the next sentence; restart so it applies now.
    if (state.value !== 'idle') play();
}

// A new question or chapter: stop reading the old one.
watch(() => props.text, stop);
onBeforeUnmount(stop);
</script>

<template>
    <div v-if="supported" class="inline-flex items-center gap-1 rounded-full border bg-card p-0.5 text-xs font-semibold shadow-sm">
        <button
            v-if="state !== 'playing'"
            type="button"
            class="inline-flex h-7 items-center gap-1.5 rounded-full px-2.5 text-primary hover:bg-primary/10"
            :title="state === 'paused' ? 'Carry on reading aloud' : 'Read aloud'"
            @click="play"
        >
            <component :is="state === 'paused' ? Play : Volume2" class="size-3.5" aria-hidden="true" />{{
                state === 'paused' ? 'Resume' : (label ?? 'Listen')
            }}
        </button>
        <button v-else type="button" class="inline-flex h-7 items-center gap-1.5 rounded-full px-2.5 text-primary hover:bg-primary/10" @click="pause">
            <Pause class="size-3.5" aria-hidden="true" />Pause
        </button>
        <template v-if="state !== 'idle'">
            <button
                type="button"
                class="h-7 rounded-full px-2 tabular-nums text-muted-foreground hover:bg-muted"
                title="Reading speed"
                @click="changeRate"
            >
                {{ rate }}×
            </button>
            <button
                type="button"
                class="flex size-7 items-center justify-center rounded-full text-muted-foreground hover:bg-muted"
                title="Stop"
                @click="stop"
            >
                <Square class="size-3" aria-hidden="true" /><span class="sr-only">Stop</span>
            </button>
        </template>
    </div>
</template>
