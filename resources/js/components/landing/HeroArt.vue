<script setup lang="ts">
/**
 * The hero's background drawing (our own SVG, no photo): a stethoscope on the left and three
 * answer options on the right, one ticked, in the logo colours at low strength, so the text in the
 * middle stays clear. Screens from 1280px only (narrower ones would put it under the title); still for reduce-motion.
 */
</script>

<template>
    <div class="pointer-events-none absolute inset-0 hidden overflow-hidden xl:block" aria-hidden="true">
        <svg class="absolute h-0 w-0">
            <defs>
                <linearGradient id="hero-logo" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#f28c28" />
                    <stop offset="25%" stop-color="#f5c518" />
                    <stop offset="48%" stop-color="#2dbe4e" />
                    <stop offset="70%" stop-color="#1bb8d6" />
                    <stop offset="86%" stop-color="#1e6fd9" />
                    <stop offset="100%" stop-color="#5b3fc4" />
                </linearGradient>
            </defs>
        </svg>

        <!-- A stethoscope, its tube curling down the left side. -->
        <svg viewBox="0 0 300 520" class="mw-hero-float absolute -left-6 top-16 w-[230px] opacity-40 xl:left-6 xl:w-[260px] dark:opacity-30">
            <g fill="none" stroke="url(#hero-logo)" stroke-width="7" stroke-linecap="round" stroke-linejoin="round">
                <path d="M104 34 C98 96 116 150 150 182" />
                <path d="M196 34 C202 96 184 150 150 182" />
                <path d="M150 182 C150 300 52 318 74 420 C92 496 206 486 214 420" />
                <circle cx="214" cy="392" r="34" />
                <circle cx="214" cy="392" r="18" stroke-width="5" />
            </g>
            <g fill="url(#hero-logo)">
                <circle cx="104" cy="30" r="10" />
                <circle cx="196" cy="30" r="10" />
            </g>
        </svg>

        <!-- Three answer options, the middle one ticked. -->
        <svg
            viewBox="0 0 320 300"
            class="mw-hero-float mw-hero-float-late absolute -right-12 top-24 w-[270px] opacity-45 xl:right-0 xl:w-[290px] dark:opacity-30"
        >
            <g
                v-for="(row, index) in [0, 1, 2]"
                :key="row"
                :transform="`translate(${index === 1 ? 0 : 24} ${20 + index * 92}) rotate(${index === 1 ? -3 : 2})`"
            >
                <rect width="280" height="68" rx="20" class="fill-white/80 dark:fill-white/5" stroke="url(#hero-logo)" stroke-width="3" />
                <circle cx="38" cy="34" r="18" :fill="index === 1 ? 'url(#hero-logo)' : 'none'" stroke="url(#hero-logo)" stroke-width="3" />
                <path
                    v-if="index === 1"
                    d="M29 34 l7 7 l13 -14"
                    fill="none"
                    stroke="#fff"
                    stroke-width="4"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
                <text v-else x="38" y="40" text-anchor="middle" font-size="17" font-weight="700" fill="url(#hero-logo)">
                    {{ index === 0 ? 'A' : 'C' }}
                </text>
                <rect x="72" y="24" :width="index === 1 ? 170 : 140" height="9" rx="4.5" fill="url(#hero-logo)" opacity="0.55" />
                <rect x="72" y="40" :width="index === 1 ? 110 : 90" height="7" rx="3.5" fill="url(#hero-logo)" opacity="0.3" />
            </g>
        </svg>

        <!-- A few small medical crosses and dots between them. -->
        <svg viewBox="0 0 1280 520" preserveAspectRatio="none" class="absolute inset-0 h-full w-full opacity-40 dark:opacity-25">
            <g fill="url(#hero-logo)">
                <path d="M262 36h6v-6h6v6h6v6h-6v6h-6v-6h-6z" />
                <path d="M1056 326h7v-7h7v7h7v7h-7v7h-7v-7h-7z" />
                <circle cx="1120" cy="34" r="5" />
                <circle cx="318" cy="250" r="4" />
            </g>
        </svg>
    </div>
</template>

<style scoped>
.mw-hero-float {
    animation: mw-hero-float 9s ease-in-out infinite;
}
.mw-hero-float-late {
    animation-delay: -4.5s;
}
@keyframes mw-hero-float {
    0%,
    100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-10px);
    }
}
@media (prefers-reduced-motion: reduce) {
    .mw-hero-float {
        animation: none;
    }
}
</style>
