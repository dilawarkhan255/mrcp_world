<script setup lang="ts">
import { APP_NAME } from '@/lib/brand';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { ArrowRight, Moon, PartyPopper, Snowflake, TreePine, X } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

/**
 * Today's seasonal look of the public pages (shared prop `season`, calendar in
 * System → Seasonal themes): light falling snow (Winter, Christmas), twinkling
 * sparkles (New Year) or stars (Ramadan, Eid), and a slim strip for every theme
 * (icon, heading, message, a demo button) the visitor can close. Decoration only: it never covers a click (pointer-events: none),
 * stops for "reduce motion", is fewer on phones and is never printed.
 */
const page = usePage<SharedData>();
const season = computed(() => page.props.season ?? null);

const snow = computed(() => season.value?.theme === 'winter' || season.value?.theme === 'christmas');
const sparkles = computed(() => season.value !== null && !snow.value);

/** Fixed, evenly spread positions (no random numbers, so nothing jumps between visits). */
const flakes = Array.from({ length: 26 }, (_, index) => ({
    left: (index * 37 + 11) % 100,
    size: 10 + ((index * 7) % 9),
    duration: 11 + ((index * 5) % 9),
    delay: -((index * 13) % 17),
    drift: index % 2 === 0 ? 1 : -1,
    phoneHidden: index % 2 === 1,
}));
const stars = Array.from({ length: 22 }, (_, index) => ({
    left: (index * 29 + 7) % 100,
    top: 6 + ((index * 17) % 60),
    size: 11 + ((index * 5) % 11),
    delay: (index * 0.37) % 3,
    phoneHidden: index % 2 === 1,
}));

/**
 * The strip of each theme: its colours, icon, heading and default message (an admin may
 * write another message in the calendar). Greetings and revision words only, never an offer.
 */
const STRIPS = {
    winter: {
        icon: Snowflake,
        band: 'from-[#0c2a5b] via-[#174a8b] to-[#2a78b8]',
        accent: 'text-sky-200',
        title: () => 'Winter revision season',
        text: 'Stay warm and keep revising for MRCP.',
    },
    christmas: {
        icon: TreePine,
        band: 'from-[#0f3d2e] via-[#155a3c] to-[#1d6b47]',
        accent: 'text-amber-300',
        title: () => 'Merry Christmas',
        text: `Wishing you a calm and happy break from all of us at ${APP_NAME}.`,
    },
    'new-year': {
        icon: PartyPopper,
        band: 'from-[#0b1f4a] via-[#162f6b] to-[#0b1f4a]',
        accent: 'text-amber-300',
        title: (year: number) => `Happy New Year ${year}!`,
        text: 'Make this the year you pass MRCP.',
    },
    ramadan: {
        icon: Moon,
        band: 'from-[#0a3340] via-[#0d4f5c] to-[#0f6f78]',
        accent: 'text-amber-300',
        title: () => 'Ramadan Mubarak',
        text: 'Revise at your own pace, any time of day or night.',
    },
    eid: {
        icon: Moon,
        band: 'from-[#064e3b] via-[#0b5e47] to-[#0f766e]',
        accent: 'text-amber-300',
        title: () => 'Eid Mubarak',
        text: `Warm wishes from all of us at ${APP_NAME}.`,
    },
} as const;

const props = withDefaults(defineProps<{ demoHref?: string }>(), { demoHref: '/#subjects' });

const greeting = computed(() => {
    const current = season.value;
    if (!current) return null;
    const strip = STRIPS[current.theme];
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
    <template v-if="season">
        <div
            v-if="greeting && !closed"
            class="mw-season-strip relative z-50 border-b border-white/10 bg-gradient-to-r text-white print:hidden"
            :class="greeting.band"
            role="note"
            :aria-label="greeting.title"
        >
            <div class="mx-auto flex w-full max-w-[1280px] items-center gap-3 py-2 pl-4 pr-12 sm:justify-center sm:gap-4 sm:pl-8">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-white/10 ring-1 ring-white/15">
                    <component :is="greeting.icon" class="size-4" :class="greeting.accent" aria-hidden="true" />
                </span>
                <p class="min-w-0 text-[13px] leading-snug sm:text-sm">
                    <strong class="mr-2 font-semibold">{{ greeting.title }}</strong>
                    <span class="mr-2 hidden text-white/40 sm:inline" aria-hidden="true">·</span>
                    <span class="text-white/85">{{ greeting.text }}</span>
                </p>
                <a
                    :href="props.demoHref"
                    class="hidden shrink-0 items-center gap-1.5 rounded-full bg-white px-3.5 py-1.5 text-xs font-semibold text-[#0c2a5b] shadow-sm transition hover:bg-white/90 sm:inline-flex"
                >
                    Start free demo<ArrowRight class="size-3.5" aria-hidden="true" />
                </a>
            </div>
            <button
                type="button"
                class="absolute right-2 top-1/2 flex size-8 -translate-y-1/2 items-center justify-center rounded-full text-white/80 transition hover:bg-white/10 hover:text-white"
                aria-label="Close"
                @click="close"
            >
                <X class="size-4" aria-hidden="true" />
            </button>
        </div>

        <div class="mw-season-layer pointer-events-none fixed inset-0 z-30 overflow-hidden print:hidden" aria-hidden="true">
            <template v-if="snow">
                <span
                    v-for="(flake, index) in flakes"
                    :key="'f' + index"
                    class="mw-flake absolute -top-6 select-none"
                    :class="{ 'max-sm:hidden': flake.phoneHidden }"
                    :style="{
                        left: flake.left + '%',
                        fontSize: flake.size + 'px',
                        animationDuration: flake.duration + 's',
                        animationDelay: flake.delay + 's',
                        '--drift': flake.drift * 28 + 'px',
                    }"
                    >❄</span
                >
            </template>
            <template v-else-if="sparkles">
                <span
                    v-for="(star, index) in stars"
                    :key="'s' + index"
                    class="mw-star absolute select-none"
                    :class="[{ 'max-sm:hidden': star.phoneHidden }, season.theme === 'new-year' ? 'mw-star-party' : 'mw-star-gold']"
                    :style="{ left: star.left + '%', top: star.top + '%', fontSize: star.size + 'px', animationDelay: star.delay + 's' }"
                    >✦</span
                >
            </template>
        </div>
    </template>
</template>

<style scoped>
.mw-flake {
    color: rgb(125 175 230 / 0.55);
    text-shadow: 0 0 4px rgb(255 255 255 / 0.8);
    animation-name: mw-snow-fall;
    animation-timing-function: linear;
    animation-iteration-count: infinite;
    will-change: transform;
}
:global(.dark) .mw-flake {
    color: rgb(220 235 255 / 0.75);
    text-shadow: none;
}
@keyframes mw-snow-fall {
    from {
        transform: translate3d(0, -2rem, 0) rotate(0deg);
    }
    50% {
        transform: translate3d(var(--drift), 50vh, 0) rotate(180deg);
    }
    to {
        transform: translate3d(0, 105vh, 0) rotate(360deg);
    }
}
.mw-star {
    opacity: 0;
    animation: mw-twinkle 3s ease-in-out infinite;
}
.mw-star-gold {
    color: rgb(217 164 38 / 0.9);
}
.mw-star-party:nth-child(3n) {
    color: rgb(230 172 30 / 0.95);
}
.mw-star-party:nth-child(3n + 1) {
    color: rgb(20 160 160 / 0.85);
}
.mw-star-party:nth-child(3n + 2) {
    color: rgb(236 104 40 / 0.85);
}
@keyframes mw-twinkle {
    0%,
    100% {
        opacity: 0;
        transform: scale(0.6);
    }
    50% {
        opacity: 1;
        transform: scale(1);
    }
}
@media (prefers-reduced-motion: reduce) {
    .mw-season-layer {
        display: none;
    }
}
</style>
