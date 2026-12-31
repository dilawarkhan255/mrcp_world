<script setup lang="ts">
import { APP_NAME } from '@/lib/brand';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { ArrowRight, Flower2, Leaf, MoonStar, PartyPopper, Snowflake, Sun, TreePine, X } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

/**
 * Today's seasonal greeting on the public pages (shared prop `season`, calendar in System → Seasonal themes,
 * switched off and on with the admin "Seasonal theme" switch): only a slim strip above the top bar with an
 * icon, the greeting, a message and a demo button, which the visitor can close. Since the audit of
 * 2026-12-31 nothing floats over the content any more (no fireworks, sparkles, lights, snow or scenes).
 */
const page = usePage<SharedData>();
const season = computed(() => page.props.season ?? null);

/**
 * The strip of each theme: its colours, icon, heading and default message (an admin may write
 * another message in the calendar). Greetings and revision words only, never an offer.
 */
const STRIPS = {
    winter: {
        icon: Snowflake,
        band: 'from-[#0c2a5b] via-[#174a8b] to-[#2a78b8]',
        accent: 'text-sky-200',
        button: 'text-[#0c2a5b]',
        title: () => 'Winter revision season',
        text: 'Stay warm and keep revising for MRCP.',
    },
    christmas: {
        icon: TreePine,
        band: 'from-[#7f1d1d] via-[#b91c1c] to-[#7f1d1d]',
        accent: 'text-amber-300',
        button: 'text-[#991b1b]',
        title: () => 'Merry Christmas',
        text: `Wishing you a calm and happy break from all of us at ${APP_NAME}.`,
    },
    'new-year': {
        icon: PartyPopper,
        band: 'from-[#0b1f4a] via-[#1e2f6e] to-[#3b1d5e]',
        accent: 'text-amber-300',
        button: 'text-[#0b1f4a]',
        title: (year: number) => `Happy New Year ${year}!`,
        text: 'Make this the year you pass MRCP.',
    },
    ramadan: {
        icon: MoonStar,
        band: 'from-[#1e1b4b] via-[#312e81] to-[#4c1d95]',
        accent: 'text-amber-300',
        button: 'text-[#312e81]',
        title: () => 'Ramadan Mubarak',
        text: 'Revise at your own pace, any time of day or night.',
    },
    eid: {
        icon: MoonStar,
        band: 'from-[#064e3b] via-[#047857] to-[#065f46]',
        accent: 'text-amber-300',
        button: 'text-[#065f46]',
        title: () => 'Eid Mubarak',
        text: `Warm wishes to you and your family from all of us at ${APP_NAME}.`,
    },
    spring: {
        icon: Flower2,
        band: 'from-[#9d174d] via-[#db2777] to-[#65a30d]',
        accent: 'text-pink-100',
        button: 'text-[#9d174d]',
        title: () => 'Happy spring',
        text: 'Fresh days, fresh start: a few MCQs a day adds up.',
    },
    summer: {
        icon: Sun,
        band: 'from-[#c2410c] via-[#ea580c] to-[#f59e0b]',
        accent: 'text-yellow-100',
        button: 'text-[#c2410c]',
        title: () => 'Summer revision',
        text: 'Long days, steady progress. Keep a little revision going.',
    },
    autumn: {
        icon: Leaf,
        band: 'from-[#7c2d12] via-[#b45309] to-[#92400e]',
        accent: 'text-amber-200',
        button: 'text-[#7c2d12]',
        title: () => 'Autumn revision season',
        text: 'Cosy evenings are made for revising. Keep going.',
    },
} as const;

const props = withDefaults(defineProps<{ demoHref?: string }>(), { demoHref: '/#subjects' });

const greeting = computed(() => {
    const current = season.value;
    if (!current) return null;
    const strip = STRIPS[current.theme];
    if (!strip) return null;
    return { ...strip, title: strip.title(current.year), text: current.message || strip.text };
});

/** A closed strip stays closed for that theme this season (this browser only); next year it shows again. */
const closed = ref(true);
const storageKey = computed(() => 'mw-season-closed:' + (season.value?.name ?? '') + ':' + (season.value?.year ?? ''));
onMounted(() => {
    try {
        closed.value = window.localStorage.getItem(storageKey.value) === '1';
    } catch {
        closed.value = false;
    }
});
function close() {
    closed.value = true;
    try {
        window.localStorage.setItem(storageKey.value, '1');
    } catch {
        // Private mode: it stays closed until the next page.
    }
}
</script>

<template>
    <div
        v-if="season && greeting && !closed"
        class="mw-season-strip relative z-50 border-b border-white/10 bg-gradient-to-r text-white print:hidden"
        :class="greeting.band"
        :data-theme="season.theme"
        role="note"
        :aria-label="greeting.title"
    >
        <div class="mx-auto flex w-full max-w-[1280px] items-center gap-3 py-2 pl-4 pr-14 sm:justify-center sm:gap-4 sm:pl-8">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-white/15 ring-1 ring-white/20">
                <component :is="greeting.icon" class="size-4" :class="greeting.accent" aria-hidden="true" />
            </span>
            <p class="min-w-0 text-[13px] leading-snug sm:text-sm">
                <strong class="mr-2 font-semibold">{{ greeting.title }}</strong>
                <span class="mr-2 hidden text-white/60 sm:inline" aria-hidden="true">·</span>
                <span class="text-white">{{ greeting.text }}</span>
            </p>
            <a
                :href="props.demoHref"
                class="hidden min-h-[36px] shrink-0 items-center gap-1.5 rounded-full bg-white px-3.5 py-1.5 text-xs font-semibold shadow-sm transition hover:bg-white/90 sm:inline-flex"
                :class="greeting.button"
            >
                Start free demo<ArrowRight class="size-3.5" aria-hidden="true" />
            </a>
        </div>
        <button
            type="button"
            class="absolute right-1 top-1/2 flex size-11 -translate-y-1/2 items-center justify-center rounded-full text-white transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-white"
            aria-label="Close the seasonal greeting"
            @click="close"
        >
            <X class="size-4" aria-hidden="true" />
        </button>
    </div>
</template>
