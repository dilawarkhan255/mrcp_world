<script setup lang="ts">
import { ArrowDown, ArrowRight, CornerDownRight, LogIn, RotateCcw } from 'lucide-vue-next';

/**
 * The whole way from the home page to the first question, as wireframe "skeletons" of the
 * real screens, with the two side roads: an existing account, and a payment that did not go
 * through (Stripe sends the student back to the Subscription page to try again).
 */
const screens = [
    { key: 'home', title: 'Home page', note: 'Press Sign up or Subscribe' },
    { key: 'signup', title: 'Sign up', note: 'Choose the Qbank and plan, enter your details' },
    { key: 'stripe', title: 'Stripe payment', note: 'Pay by card, Apple Pay or Google Pay' },
    { key: 'email', title: 'Your inbox', note: 'Click the link to confirm your email' },
    { key: 'app', title: 'Your Qbank', note: 'The welcome window shows where to start' },
];
</script>

<template>
    <div class="mw-keep-white rounded-2xl border bg-white p-5 shadow-sm sm:p-8">
        <!-- The main road: five screens in a row (a column on phones). -->
        <ol class="flex flex-col items-stretch gap-2 lg:flex-row lg:items-start lg:gap-0">
            <template v-for="(screen, index) in screens" :key="screen.key">
                <li class="flex flex-1 flex-col items-center text-center">
                    <div class="w-full max-w-[220px] rounded-xl border-2 border-slate-200 bg-slate-50 p-2" aria-hidden="true">
                        <div class="mb-1.5 flex gap-1">
                            <span class="size-1.5 rounded-full bg-slate-300" /><span class="size-1.5 rounded-full bg-slate-300" /><span
                                class="size-1.5 rounded-full bg-slate-300"
                            />
                        </div>
                        <div class="h-[92px] rounded-md bg-white p-2">
                            <!-- Home: a top bar, a title and two buttons -->
                            <template v-if="screen.key === 'home'">
                                <div class="flex items-center justify-between">
                                    <span class="h-2 w-6 rounded bg-slate-300" /><span class="h-2 w-9 rounded bg-[#d9620b]/70" />
                                </div>
                                <div class="mx-auto mt-3 h-2.5 w-4/5 rounded bg-slate-300" />
                                <div class="mx-auto mt-1 h-2.5 w-3/5 rounded bg-slate-300" />
                                <div class="mt-3 flex justify-center gap-1.5">
                                    <span class="h-3.5 w-12 rounded bg-[#1e6fd9]" /><span class="h-3.5 w-12 rounded border border-slate-300" />
                                </div>
                            </template>
                            <!-- Sign up: two package cards, fields, a button -->
                            <template v-else-if="screen.key === 'signup'">
                                <div class="flex gap-1">
                                    <span class="h-5 flex-1 rounded border-2 border-[#1f9d55] bg-[#eaf6ef]" /><span
                                        class="h-5 flex-1 rounded border border-slate-300"
                                    />
                                </div>
                                <div class="mt-1.5 h-2.5 rounded bg-slate-200" />
                                <div class="mt-1 h-2.5 rounded bg-slate-200" />
                                <div class="mt-1 h-2.5 rounded bg-slate-200" />
                                <div class="mt-1.5 h-3.5 rounded bg-gradient-to-r from-[#d9620b] via-[#1f9d55] to-[#1e6fd9]" />
                            </template>
                            <!-- Stripe: card fields and a Pay button -->
                            <template v-else-if="screen.key === 'stripe'">
                                <div class="flex items-center gap-1">
                                    <span class="h-2.5 w-2.5 rounded-sm border-2 border-[#1f9d55]" /><span class="h-2 w-14 rounded bg-slate-300" />
                                </div>
                                <div class="mt-2 h-3.5 rounded border border-slate-300 bg-slate-50" />
                                <div class="mt-1 flex gap-1">
                                    <span class="h-3.5 flex-1 rounded border border-slate-300 bg-slate-50" /><span
                                        class="h-3.5 flex-1 rounded border border-slate-300 bg-slate-50"
                                    />
                                </div>
                                <div class="mt-2 h-4 rounded bg-[#0b2e70]" />
                            </template>
                            <!-- Email: an envelope and a button -->
                            <template v-else-if="screen.key === 'email'">
                                <svg viewBox="0 0 60 36" class="mx-auto h-11 w-auto">
                                    <rect x="2" y="2" width="56" height="32" rx="3" fill="#fff" stroke="#1e6fd9" stroke-width="2.5" />
                                    <path d="M3 4l27 17 27-17" fill="none" stroke="#1e6fd9" stroke-width="2.5" stroke-linejoin="round" />
                                </svg>
                                <div class="mx-auto mt-2 h-4 w-3/4 rounded bg-[#1e6fd9]" />
                            </template>
                            <!-- The app: a sidebar and the welcome window -->
                            <template v-else>
                                <div class="flex h-full gap-1.5">
                                    <div class="w-5 space-y-1 rounded bg-slate-100 p-0.5">
                                        <span class="block h-1.5 rounded bg-slate-300" /><span class="block h-1.5 rounded bg-slate-300" /><span
                                            class="block h-1.5 rounded bg-slate-300"
                                        />
                                    </div>
                                    <div class="flex flex-1 flex-col items-center justify-center rounded border border-slate-200">
                                        <span
                                            class="flex size-5 items-center justify-center rounded-full bg-[#1f9d55] text-[10px] font-bold text-white"
                                            >✓</span
                                        >
                                        <span class="mt-1.5 h-1.5 w-12 rounded bg-slate-300" />
                                        <span class="mt-1.5 h-3 w-14 rounded bg-[#1e6fd9]" />
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                    <p class="mt-2 flex items-center gap-1.5 text-sm font-semibold text-ink">
                        <span class="flex size-5 items-center justify-center rounded-full bg-dark-teal text-[11px] font-bold text-white">{{
                            index + 1
                        }}</span
                        >{{ screen.title }}
                    </p>
                    <p class="mt-0.5 max-w-[200px] text-xs leading-snug text-muted-strong">{{ screen.note }}</p>
                </li>
                <li
                    v-if="index < screens.length - 1"
                    class="flex items-center justify-center py-1 text-teal lg:mt-12 lg:px-1 lg:py-0"
                    aria-hidden="true"
                >
                    <ArrowRight class="hidden size-5 lg:block" /><ArrowDown class="size-5 lg:hidden" />
                </li>
            </template>
        </ol>

        <!-- The side roads. -->
        <div class="mt-8 grid gap-4 md:grid-cols-2">
            <div class="rounded-xl border-2 border-dashed border-slate-300 p-4">
                <p class="flex items-center gap-2 text-sm font-semibold text-ink">
                    <LogIn class="size-4 text-teal" aria-hidden="true" />Already have an account?
                </p>
                <p class="mt-2 flex flex-wrap items-center gap-1.5 text-xs text-muted-strong">
                    <span class="rounded-full bg-surface px-2.5 py-1 font-medium text-ink">Log in</span
                    ><CornerDownRight class="size-3.5" aria-hidden="true" /><span class="rounded-full bg-surface px-2.5 py-1 font-medium text-ink"
                        >Subscription page</span
                    ><CornerDownRight class="size-3.5" aria-hidden="true" /><span class="rounded-full bg-surface px-2.5 py-1 font-medium text-ink"
                        >Continue to secure payment</span
                    ><CornerDownRight class="size-3.5" aria-hidden="true" /><span class="rounded-full bg-surface px-2.5 py-1 font-medium text-ink"
                        >Stripe payment (step 3)</span
                    >
                </p>
            </div>
            <div class="border-amber/70 rounded-xl border-2 border-dashed p-4">
                <p class="flex items-center gap-2 text-sm font-semibold text-ink">
                    <RotateCcw class="size-4 text-[#d9620b]" aria-hidden="true" />Payment cancelled or declined?
                </p>
                <p class="mt-2 flex flex-wrap items-center gap-1.5 text-xs text-muted-strong">
                    <span class="rounded-full bg-surface px-2.5 py-1 font-medium text-ink">Back to the Subscription page</span
                    ><CornerDownRight class="size-3.5" aria-hidden="true" /><span class="rounded-full bg-surface px-2.5 py-1 font-medium text-ink"
                        >Try again or use another card</span
                    ><CornerDownRight class="size-3.5" aria-hidden="true" /><span class="rounded-full bg-surface px-2.5 py-1 font-medium text-ink"
                        >Still stuck? Contact us</span
                    >
                </p>
            </div>
        </div>
    </div>
</template>
