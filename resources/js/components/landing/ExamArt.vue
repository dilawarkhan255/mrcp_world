<script setup lang="ts">
/**
 * A drawn picture for an exam card on the home page (our own SVG, no outside images):
 * an ECG strip on its pink grid, or a blood film of red cells with a neutrophil.
 */
const props = defineProps<{ kind: 'ecg' | 'film' }>();

const W = 640;
const H = 150;

/** One heartbeat (P, QRS, T) starting at x, on the baseline y. */
function beat(x: number, y: number): string {
    return [
        `L${x + 18} ${y}`,
        `Q${x + 26} ${y - 10} ${x + 34} ${y}`,
        `L${x + 44} ${y}`,
        `L${x + 48} ${y + 8}`,
        `L${x + 55} ${y - 62}`,
        `L${x + 62} ${y + 18}`,
        `L${x + 67} ${y}`,
        `L${x + 84} ${y}`,
        `Q${x + 98} ${y - 20} ${x + 112} ${y}`,
    ].join(' ');
}
const trace = (() => {
    let d = `M0 ${H / 2 + 20}`;
    for (let x = 0; x < W; x += 150) d += ' ' + beat(x, H / 2 + 20);
    return d + ` L${W} ${H / 2 + 20}`;
})();

/** Fixed, spread-out spots for the cells (a small seeded generator, so every load looks the same). */
const cells = (() => {
    let seed = 7;
    const next = () => (seed = (seed * 9301 + 49297) % 233280) / 233280;
    const list: { x: number; y: number; r: number; target: boolean }[] = [];
    for (let tries = 0; list.length < 46 && tries < 3000; tries++) {
        const r = 15 + next() * 5;
        const x = next() * W;
        const y = next() * H;
        if (Math.abs(x - 330) < 48 && Math.abs(y - 75) < 48) continue;
        if (list.every((c) => Math.hypot(c.x - x, c.y - y) > c.r + r + 3)) list.push({ x, y, r, target: list.length % 9 === 4 });
    }
    return list;
})();
</script>

<template>
    <svg :viewBox="`0 0 ${W} ${H}`" preserveAspectRatio="xMidYMid slice" class="block h-full w-full" aria-hidden="true" focusable="false">
        <template v-if="props.kind === 'ecg'">
            <defs>
                <pattern id="ecg-small" width="8" height="8" patternUnits="userSpaceOnUse">
                    <path d="M8 0H0V8" fill="none" stroke="#f7c6cf" stroke-width="0.6" />
                </pattern>
                <pattern id="ecg-large" width="40" height="40" patternUnits="userSpaceOnUse">
                    <rect width="40" height="40" fill="url(#ecg-small)" />
                    <path d="M40 0H0V40" fill="none" stroke="#ee9aab" stroke-width="1.1" />
                </pattern>
            </defs>
            <rect :width="W" :height="H" fill="#fff5f7" />
            <rect :width="W" :height="H" fill="url(#ecg-large)" />
            <path :d="trace" fill="none" stroke="#1f2a44" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round" />
        </template>
        <template v-else>
            <defs>
                <radialGradient id="rbc" cx="50%" cy="50%" r="50%">
                    <stop offset="0%" stop-color="#f6c9c6" />
                    <stop offset="45%" stop-color="#eaa19c" />
                    <stop offset="100%" stop-color="#d9726c" />
                </radialGradient>
                <radialGradient id="rbc-target" cx="50%" cy="50%" r="50%">
                    <stop offset="0%" stop-color="#d9726c" />
                    <stop offset="22%" stop-color="#d9726c" />
                    <stop offset="32%" stop-color="#f6d2cf" />
                    <stop offset="62%" stop-color="#f3c3bf" />
                    <stop offset="100%" stop-color="#d9726c" />
                </radialGradient>
            </defs>
            <rect :width="W" :height="H" fill="#fbf1ee" />
            <circle
                v-for="(cell, i) in cells"
                :key="i"
                :cx="cell.x"
                :cy="cell.y"
                :r="cell.r"
                :fill="cell.target ? 'url(#rbc-target)' : 'url(#rbc)'"
            />
            <!-- A neutrophil: pale cytoplasm with a lobed purple nucleus. -->
            <circle cx="330" cy="75" r="34" fill="#efdcef" stroke="#d8bcd8" stroke-width="1" />
            <g fill="#6b3d8f">
                <ellipse cx="314" cy="66" rx="11" ry="9" />
                <ellipse cx="334" cy="60" rx="10" ry="9" />
                <ellipse cx="347" cy="78" rx="10" ry="9" />
                <ellipse cx="326" cy="88" rx="11" ry="8" />
            </g>
            <path d="M318 70 L330 63 M340 65 L345 72 M343 83 L332 87" stroke="#6b3d8f" stroke-width="4" stroke-linecap="round" />
        </template>
    </svg>
</template>
