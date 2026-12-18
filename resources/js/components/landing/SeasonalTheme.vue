<script setup lang="ts">
import { APP_NAME } from '@/lib/brand';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { Moon, PartyPopper, Snowflake, X } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

/**
 * Today's seasonal look of the public pages (shared prop `season`, calendar in
 * System → Seasonal themes): light falling snow (Winter, Christmas), twinkling
 * sparkles (New Year) or stars (Ramadan, Eid), and for a festival a slim greeting
 * the visitor can close. Decoration only: it never covers a click (pointer-events: none),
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

const greeting = computed(() => {
    switch (season.value?.theme) {
        case 'christmas':
            return { icon: Snowflake, text: `Merry Christmas from ${APP_NAME}. Wishing you a calm and happy break.` };
        case 'new-year':
            return { icon: PartyPopper, text: `Happy New Year ${season.value.year}! Wishing you success in your MRCP exams.` };
        case 'ramadan':
            return { icon: Moon, text: `Ramadan Mubarak from ${APP_NAME}.` };
        case 'eid':
            return { icon: Moon, text: `Eid Mubarak from ${APP_NAME}!` };
        default:
            return null;
    }
});

/** A closed greeting stays closed for that festival (this browser only). */
const closed = ref(true);
const storageKey = computed(() => 'mw-season-closed:' + (season.value?.name ?? ''));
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
            class="mw-season-greeting relative z-50 bg-gradient-to-r from-[#0c2a5b] via-[#123f7a] to-[#0f6f78] text-white print:hidden"
            role="note"
        >
            <div class="mx-auto flex w-full max-w-[1280px] items-center justify-center gap-2 px-10 py-2 text-center text-sm font-medium">
                <component :is="greeting.icon" class="text-amber-300 size-4 shrink-0" aria-hidden="true" />
                <span>{{ greeting.text }}</span>
            </div>
            <button
                type="button"
                class="absolute right-2 top-1/2 flex size-8 -translate-y-1/2 items-center justify-center rounded-full text-white/80 transition hover:bg-white/10 hover:text-white"
                aria-label="Close the greeting"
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
