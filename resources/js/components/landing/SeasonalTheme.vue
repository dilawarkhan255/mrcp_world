<script setup lang="ts">
import { APP_NAME } from '@/lib/brand';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { ArrowRight, Flower2, Leaf, MoonStar, PartyPopper, Snowflake, Sun, TreePine, X } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

/**
 * Today's seasonal look of the public pages (shared prop `season`, calendar in System → Seasonal themes).
 * Every season and festival has its own colours and scene:
 * - Christmas: red and gold, a lit Christmas tree, Santa's sleigh crossing now and then, coloured lights, snow.
 * - New Year: navy and gold, fireworks and sparkles.
 * - Ramadan and Eid: night blue / emerald with gold, a crescent, swinging lanterns, golden lights, stars.
 * - Winter: icy blue and snow. Spring: blossom pink and falling petals. Summer: warm gold and the sun.
 *   Autumn: orange and falling leaves.
 * Each also has a slim strip (icon, greeting, message, a demo button) the visitor can close.
 * Decoration only: it never takes a click (pointer-events: none), stays at the screen edges, is lighter
 * on phones, stops for "reduce motion" and is never printed.
 */
const page = usePage<SharedData>();
const season = computed(() => page.props.season ?? null);
const theme = computed(() => season.value?.theme ?? null);

/** Fixed, evenly spread positions (no random numbers, so nothing jumps between visits). */
const fallers = Array.from({ length: 26 }, (_, index) => ({
    left: (index * 37 + 11) % 100,
    size: 10 + ((index * 7) % 9),
    duration: 11 + ((index * 5) % 9),
    delay: -((index * 13) % 17),
    drift: index % 2 === 0 ? 1 : -1,
    tint: index % 3,
    phoneHidden: index % 2 === 1,
}));
const stars = Array.from({ length: 22 }, (_, index) => ({
    left: (index * 29 + 7) % 100,
    top: 6 + ((index * 17) % 60),
    size: 11 + ((index * 5) % 11),
    delay: (index * 0.37) % 3,
    phoneHidden: index % 2 === 1,
}));
const fireworks = [
    { left: 7, top: 22, color: '#f5c518', delay: -0.2 },
    { left: 86, top: 18, color: '#ec6828', delay: -1.0 },
    { left: 14, top: 55, color: '#22d3ee', delay: -1.8 },
    { left: 80, top: 52, color: '#f472b6', delay: -2.6 },
    { left: 4, top: 80, color: '#a3e635', delay: -3.3 },
    { left: 90, top: 78, color: '#facc15', delay: -0.6 },
];
/** Christmas bulbs on the tree: x, y, colour. */
const treeBulbs = [
    [44, 40, 0],
    [58, 46, 1],
    [36, 62, 2],
    [52, 66, 3],
    [66, 72, 0],
    [28, 88, 1],
    [44, 92, 3],
    [60, 96, 2],
    [76, 100, 1],
    [20, 104, 0],
] as const;

/** Falling things per theme: snow, petals or leaves. */
const falling = computed(() => {
    switch (theme.value) {
        case 'winter':
        case 'christmas':
            return 'snow';
        case 'spring':
            return 'petal';
        case 'autumn':
            return 'leaf';
        default:
            return null;
    }
});
const twinkles = computed(() => ['new-year', 'ramadan', 'eid'].includes(theme.value ?? ''));
/** A row of small lights along the strip. */
const stripLights = computed(() => {
    if (theme.value === 'christmas') return ['#ef4444', '#facc15', '#22c55e', '#38bdf8'];
    if (theme.value === 'ramadan' || theme.value === 'eid' || theme.value === 'new-year') return ['#fcd34d', '#fbbf24', '#fde68a'];
    return null;
});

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
    <template v-if="season && greeting">
        <div
            v-if="!closed"
            class="mw-season-strip relative z-50 border-b border-white/10 bg-gradient-to-r text-white print:hidden"
            :class="greeting.band"
            :data-theme="season.theme"
            role="note"
            :aria-label="greeting.title"
        >
            <div class="mx-auto flex w-full max-w-[1280px] items-center gap-3 py-2 pl-4 pr-12 sm:justify-center sm:gap-4 sm:pl-8">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-white/15 ring-1 ring-white/20">
                    <component :is="greeting.icon" class="size-4" :class="greeting.accent" aria-hidden="true" />
                </span>
                <p class="min-w-0 text-[13px] leading-snug sm:text-sm">
                    <strong class="mr-2 font-semibold">{{ greeting.title }}</strong>
                    <span class="mr-2 hidden text-white/40 sm:inline" aria-hidden="true">·</span>
                    <span class="text-white/90">{{ greeting.text }}</span>
                </p>
                <a
                    :href="props.demoHref"
                    class="hidden shrink-0 items-center gap-1.5 rounded-full bg-white px-3.5 py-1.5 text-xs font-semibold shadow-sm transition hover:bg-white/90 sm:inline-flex"
                    :class="greeting.button"
                >
                    Start free demo<ArrowRight class="size-3.5" aria-hidden="true" />
                </a>
            </div>
            <!-- A string of small lights along the strip (Christmas: coloured; Ramadan, Eid, New Year: golden). -->
            <div
                v-if="stripLights"
                class="mw-strip-lights pointer-events-none absolute inset-x-0 -bottom-[5px] flex justify-around overflow-hidden"
                aria-hidden="true"
            >
                <span
                    v-for="n in 40"
                    :key="n"
                    class="mw-bulb"
                    :class="{ 'max-sm:hidden': n % 2 === 0 }"
                    :style="{ '--bulb': stripLights[n % stripLights.length], animationDelay: (n % 4) * 0.45 + 's' }"
                ></span>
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

        <div
            class="mw-season-layer pointer-events-none fixed inset-0 z-30 overflow-hidden print:hidden"
            :data-theme="season.theme"
            aria-hidden="true"
        >
            <!-- A soft glow of the theme's colours in the top corners. -->
            <div class="mw-glow absolute inset-x-0 top-0 h-[520px]"></div>

            <!-- Snow, petals or leaves. -->
            <template v-if="falling">
                <span
                    v-for="(item, index) in fallers"
                    :key="'f' + index"
                    class="mw-faller absolute -top-6 select-none"
                    :class="[{ 'max-sm:hidden': item.phoneHidden }, 'mw-' + falling, 'mw-tint-' + item.tint]"
                    :style="{
                        left: item.left + '%',
                        fontSize: item.size + 'px',
                        animationDuration: item.duration + 's',
                        animationDelay: item.delay + 's',
                        '--drift': item.drift * 28 + 'px',
                    }"
                >
                    <template v-if="falling === 'snow'">❄</template>
                    <svg v-else-if="falling === 'petal'" viewBox="0 0 20 20" class="size-[1em]">
                        <ellipse cx="10" cy="10" rx="5" ry="9" fill="currentColor" />
                    </svg>
                    <svg v-else viewBox="0 0 24 24" class="size-[1.3em]">
                        <path d="M12 2C7 6 4 10 5 15c1 4 4 6 7 7 3-1 6-3 7-7 1-5-2-9-7-13z" fill="currentColor" />
                        <path d="M12 4v18" stroke="rgb(0 0 0 / 0.18)" stroke-width="1" />
                    </svg>
                </span>
            </template>

            <!-- Stars and sparkles (New Year, Ramadan, Eid). -->
            <template v-if="twinkles">
                <span
                    v-for="(star, index) in stars"
                    :key="'s' + index"
                    class="mw-star absolute select-none"
                    :class="[{ 'max-sm:hidden': star.phoneHidden }, theme === 'new-year' ? 'mw-star-party' : 'mw-star-gold']"
                    :style="{ left: star.left + '%', top: star.top + '%', fontSize: star.size + 'px', animationDelay: star.delay + 's' }"
                    >✦</span
                >
            </template>

            <!-- Christmas: a lit tree in the corner (only from 1440px, where the page has a free side margin; narrower it covered the stats text) and Santa's sleigh crossing now and then. -->
            <template v-if="theme === 'christmas'">
                <svg class="mw-tree absolute bottom-24 left-3 hidden w-[84px] min-[1440px]:block" viewBox="0 0 100 130">
                    <polygon class="mw-tree-star" points="50,2 54,12 65,12 56,18 60,29 50,22 40,29 44,18 35,12 46,12" fill="#facc15" />
                    <polygon points="50,18 24,56 76,56" fill="#15803d" />
                    <polygon points="50,36 14,82 86,82" fill="#166534" />
                    <polygon points="50,58 4,112 96,112" fill="#14532d" />
                    <path
                        d="M30 50 Q50 60 70 48 M22 76 Q50 88 80 74 M12 104 Q50 116 90 102"
                        stroke="#fbbf24"
                        stroke-width="1.6"
                        fill="none"
                        opacity="0.8"
                    />
                    <rect x="43" y="112" width="14" height="16" rx="2" fill="#7c4a1e" />
                    <circle
                        v-for="([x, y, c], index) in treeBulbs"
                        :key="'b' + index"
                        class="mw-tree-bulb"
                        :cx="x"
                        :cy="y"
                        r="3.2"
                        :fill="['#ef4444', '#facc15', '#38bdf8', '#f472b6'][c]"
                        :style="{ animationDelay: (index % 4) * 0.4 + 's' }"
                    />
                </svg>
                <svg class="mw-sleigh absolute top-[110px] w-[180px] max-sm:hidden" viewBox="0 0 220 80">
                    <g fill="#8b5a2b">
                        <ellipse cx="40" cy="46" rx="22" ry="9" />
                        <circle cx="64" cy="34" r="7" />
                        <path d="M25 52 l-3 14 M33 54 l-1 13 M48 54 l2 13 M56 52 l4 13" stroke="#8b5a2b" stroke-width="3" stroke-linecap="round" />
                        <path d="M62 28 l-4 -10 l-4 4 M66 28 l4 -10 l4 4" stroke="#8b5a2b" stroke-width="2" fill="none" stroke-linecap="round" />
                    </g>
                    <circle cx="71" cy="35" r="2.6" fill="#ef4444" />
                    <path d="M68 38 Q95 32 122 40" stroke="#fbbf24" stroke-width="1.5" fill="none" />
                    <circle cx="150" cy="30" r="12" fill="#dc2626" />
                    <circle cx="150" cy="17" r="7" fill="#fcd9b6" />
                    <path d="M143 19 q7 11 14 0 q-2 8 -7 9 q-5 -1 -7 -9z" fill="#fff" />
                    <path d="M143 13 h14 l5 -10z" fill="#dc2626" />
                    <circle cx="163" cy="3" r="2.6" fill="#fff" />
                    <path d="M114 40 h66 q12 0 12 12 v8 h-74 q-6 0 -6 -8z" fill="#b91c1c" />
                    <path d="M114 44 h70" stroke="#fbbf24" stroke-width="2" />
                    <path d="M104 68 h88 q12 0 14 -10" stroke="#fbbf24" stroke-width="3" fill="none" stroke-linecap="round" />
                </svg>
            </template>

            <!-- Ramadan and Eid: a crescent with a star, and lanterns swinging from the top. -->
            <template v-if="theme === 'ramadan' || theme === 'eid'">
                <svg class="mw-crescent absolute left-[3%] top-[150px] w-[70px] max-md:hidden" viewBox="0 0 64 64">
                    <defs>
                        <mask id="mw-crescent-cut">
                            <rect width="64" height="64" fill="#fff" />
                            <circle cx="40" cy="26" r="22" fill="#000" />
                        </mask>
                    </defs>
                    <circle cx="30" cy="32" r="24" fill="#fcd34d" mask="url(#mw-crescent-cut)" />
                    <polygon points="50,14 52.5,20 59,20 54,24 56,30 50,26.5 44,30 46,24 41,20 47.5,20" fill="#fde68a" />
                </svg>
                <div class="absolute right-[3%] top-[118px] flex gap-5 max-md:hidden">
                    <svg
                        v-for="(lantern, index) in [
                            { h: 64, d: 0 },
                            { h: 96, d: 0.6 },
                            { h: 48, d: 1.2 },
                        ]"
                        :key="'l' + index"
                        class="mw-lantern w-[34px]"
                        :style="{ animationDelay: lantern.d + 's' }"
                        :viewBox="`0 0 40 ${lantern.h + 62}`"
                    >
                        <line x1="20" y1="0" x2="20" :y2="lantern.h" stroke="#d4a72c" stroke-width="1.2" />
                        <g :transform="`translate(0 ${lantern.h})`">
                            <path d="M14 0 h12 l4 8 h-20z" fill="#b7791f" />
                            <path class="mw-lantern-glow" d="M10 8 h20 q6 16 0 34 h-20 q-6 -18 0 -34z" fill="#fbbf24" />
                            <path d="M20 8 v34 M13 12 q-3 13 0 26 M27 12 q3 13 0 26" stroke="#b7791f" stroke-width="1.2" fill="none" />
                            <path d="M10 42 h20 l-4 8 h-12z" fill="#b7791f" />
                            <circle cx="20" cy="55" r="3" fill="#b7791f" />
                        </g>
                    </svg>
                </div>
            </template>

            <!-- New Year: fireworks bursting near the edges. -->
            <template v-if="theme === 'new-year'">
                <div
                    v-for="(burst, index) in fireworks"
                    :key="'w' + index"
                    class="mw-firework absolute size-24"
                    :class="{ 'max-sm:hidden': index > 1 }"
                    :style="{ left: burst.left + '%', top: burst.top + '%', '--spark': burst.color, animationDelay: burst.delay + 's' }"
                >
                    <span v-for="ray in 12" :key="ray" class="mw-ray" :style="{ transform: `rotate(${ray * 30}deg)` }"></span>
                </div>
            </template>

            <!-- Summer: the sun in the corner, its rays turning slowly. -->
            <template v-if="theme === 'summer'">
                <svg class="mw-sun absolute -right-6 top-[70px] w-[150px] max-md:w-[96px]" viewBox="0 0 120 120">
                    <defs>
                        <radialGradient id="mw-sun-core">
                            <stop offset="0%" stop-color="#fff7cc" />
                            <stop offset="55%" stop-color="#fcd34d" />
                            <stop offset="100%" stop-color="#f59e0b" />
                        </radialGradient>
                    </defs>
                    <g class="mw-sun-rays" fill="#fbbf24" opacity="0.85">
                        <rect v-for="ray in 12" :key="ray" x="57" y="4" width="6" height="18" rx="3" :transform="`rotate(${ray * 30} 60 60)`" />
                    </g>
                    <circle cx="60" cy="60" r="28" fill="url(#mw-sun-core)" />
                </svg>
            </template>
        </div>
    </template>
</template>

<style scoped>
/* Falling snow, petals and leaves. */
.mw-faller {
    animation-name: mw-fall;
    animation-timing-function: linear;
    animation-iteration-count: infinite;
    will-change: transform;
}
.mw-snow {
    color: rgb(125 175 230 / 0.55);
    text-shadow: 0 0 4px rgb(255 255 255 / 0.8);
}
:global(.dark) .mw-snow {
    color: rgb(220 235 255 / 0.75);
    text-shadow: none;
}
.mw-petal.mw-tint-0 {
    color: rgb(244 114 182 / 0.7);
}
.mw-petal.mw-tint-1 {
    color: rgb(251 207 232 / 0.9);
}
.mw-petal.mw-tint-2 {
    color: rgb(253 164 175 / 0.75);
}
.mw-leaf.mw-tint-0 {
    color: rgb(234 88 12 / 0.75);
}
.mw-leaf.mw-tint-1 {
    color: rgb(202 138 4 / 0.75);
}
.mw-leaf.mw-tint-2 {
    color: rgb(153 27 27 / 0.65);
}
@keyframes mw-fall {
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

/* Stars and sparkles. */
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

/* Lights along the strip and on the tree. */
.mw-bulb {
    width: 7px;
    height: 10px;
    border-radius: 50% 50% 45% 45%;
    background: var(--bulb);
    box-shadow: 0 0 6px 1px var(--bulb);
    animation: mw-blink 1.8s ease-in-out infinite;
}
.mw-tree-bulb {
    animation: mw-blink 1.6s ease-in-out infinite;
}
.mw-tree-star {
    filter: drop-shadow(0 0 4px rgb(250 204 21 / 0.9));
    animation: mw-blink 2.4s ease-in-out infinite;
}
@keyframes mw-blink {
    0%,
    100% {
        opacity: 1;
    }
    50% {
        opacity: 0.35;
    }
}

/* Santa crosses the screen every 30 seconds. */
.mw-sleigh {
    left: 0;
    animation: mw-sleigh 30s linear infinite;
    animation-delay: 2s;
    transform: translateX(-220px);
}
@keyframes mw-sleigh {
    0% {
        transform: translate(-220px, 0);
    }
    10% {
        transform: translate(30vw, -14px);
    }
    20% {
        transform: translate(60vw, 6px);
    }
    32%,
    100% {
        transform: translate(calc(100vw + 40px), -10px);
    }
}

/* Ramadan and Eid. */
.mw-crescent {
    filter: drop-shadow(0 0 10px rgb(252 211 77 / 0.7));
}
.mw-lantern {
    transform-origin: 50% 0;
    animation: mw-swing 3.6s ease-in-out infinite;
}
.mw-lantern-glow {
    filter: drop-shadow(0 0 6px rgb(251 191 36 / 0.95));
    animation: mw-blink 3s ease-in-out infinite;
}
@keyframes mw-swing {
    0%,
    100% {
        transform: rotate(-4deg);
    }
    50% {
        transform: rotate(4deg);
    }
}

/* New Year fireworks. */
.mw-firework {
    opacity: 0;
    animation: mw-burst 4s ease-out infinite;
}
.mw-ray {
    position: absolute;
    left: 50%;
    top: 50%;
    width: 3px;
    height: 40px;
    margin-left: -1.5px;
    margin-top: -40px;
    transform-origin: 50% 100%;
    border-radius: 3px;
    background: linear-gradient(to top, transparent 20%, var(--spark));
}
.mw-ray::before {
    content: '';
    position: absolute;
    left: 50%;
    top: -3px;
    width: 6px;
    height: 6px;
    margin-left: -3px;
    border-radius: 50%;
    background: var(--spark);
    box-shadow: 0 0 8px 2px var(--spark);
}
@keyframes mw-burst {
    0% {
        opacity: 0;
        transform: scale(0.2);
    }
    8% {
        opacity: 1;
    }
    30% {
        opacity: 0.9;
        transform: scale(1);
    }
    55%,
    100% {
        opacity: 0;
        transform: scale(1.15);
    }
}

/* The glow of each theme in the top corners. */
.mw-glow {
    opacity: 0.55;
    background:
        radial-gradient(40% 70% at 0% 0%, var(--glow-a), transparent 70%), radial-gradient(40% 70% at 100% 0%, var(--glow-b), transparent 70%);
}
[data-theme='christmas'] .mw-glow {
    --glow-a: rgb(220 38 38 / 0.35);
    --glow-b: rgb(22 163 74 / 0.3);
}
[data-theme='new-year'] .mw-glow {
    --glow-a: rgb(250 204 21 / 0.3);
    --glow-b: rgb(147 51 234 / 0.3);
}
[data-theme='ramadan'] .mw-glow {
    --glow-a: rgb(99 102 241 / 0.32);
    --glow-b: rgb(251 191 36 / 0.28);
}
[data-theme='eid'] .mw-glow {
    --glow-a: rgb(16 185 129 / 0.32);
    --glow-b: rgb(251 191 36 / 0.28);
}
[data-theme='winter'] .mw-glow {
    --glow-a: rgb(56 189 248 / 0.3);
    --glow-b: rgb(147 197 253 / 0.3);
}
[data-theme='spring'] .mw-glow {
    --glow-a: rgb(244 114 182 / 0.3);
    --glow-b: rgb(132 204 22 / 0.25);
}
[data-theme='summer'] .mw-glow {
    --glow-a: rgb(251 146 60 / 0.3);
    --glow-b: rgb(250 204 21 / 0.38);
}
[data-theme='autumn'] .mw-glow {
    --glow-a: rgb(234 88 12 / 0.3);
    --glow-b: rgb(180 83 9 / 0.3);
}

/* Summer sun. */
.mw-sun {
    filter: drop-shadow(0 0 18px rgb(251 191 36 / 0.55));
}
.mw-sun-rays {
    transform-origin: 60px 60px;
    animation: mw-turn 40s linear infinite;
}
@keyframes mw-turn {
    to {
        transform: rotate(360deg);
    }
}

@media (prefers-reduced-motion: reduce) {
    .mw-season-layer {
        display: none;
    }
    .mw-bulb {
        animation: none;
    }
}
</style>
