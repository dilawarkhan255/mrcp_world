<script setup lang="ts">
import { CheckCircle2 } from 'lucide-vue-next';

/**
 * A real screenshot of the practice screen (free demo, MRCP Part 1, after answering:
 * public/brand/app-practice.webp), in a browser frame, with the same question on a phone (app-practice-phone.webp), so visitors see the app before they sign up.
 */
defineProps<{ demoHref: string }>();
const points = ['Exam-style MCQs by subject', 'The answer and a detailed explanation', 'Textbook and images beside every MCQ'];
</script>

<template>
    <section class="bg-surface" aria-labelledby="app-preview-title">
        <div class="mx-auto w-full max-w-[1280px] px-5 pb-12 pt-4 md:px-8 md:pb-16">
            <div class="mx-auto max-w-2xl text-center">
                <h2 id="app-preview-title" class="text-3xl font-bold tracking-tight text-ink sm:text-4xl">See the question bank</h2>
                <p class="mt-3 text-muted-strong">This is the real practice screen, straight after answering a question.</p>
                <ul class="mt-4 flex flex-col items-center gap-2 text-sm text-muted-strong sm:flex-row sm:flex-wrap sm:justify-center sm:gap-x-5">
                    <li v-for="point in points" :key="point" class="flex items-center gap-1.5">
                        <CheckCircle2 class="size-4 text-teal" aria-hidden="true" />{{ point }}
                    </li>
                </ul>
            </div>
            <figure class="relative mx-auto mt-8 max-w-5xl md:pb-6 md:pr-10 lg:pr-16">
                <div class="mw-keep-white overflow-hidden rounded-2xl border bg-white shadow-2xl shadow-slate-900/10">
                    <div class="flex items-center gap-2 border-b bg-slate-50 px-4 py-2.5" aria-hidden="true">
                        <span class="size-3 rounded-full bg-[#ff5f57]"></span>
                        <span class="size-3 rounded-full bg-[#febc2e]"></span>
                        <span class="size-3 rounded-full bg-[#28c840]"></span>
                        <span class="mw-keep-white ml-3 hidden rounded-md border bg-white px-3 py-0.5 text-xs text-slate-500 sm:block"
                            >mrcpworld.com</span
                        >
                    </div>
                    <!-- The bottom fades out, so the screen reads as a window onto the app. -->
                    <div class="max-h-[680px] overflow-hidden [mask-image:linear-gradient(to_bottom,black_80%,transparent)] md:max-h-[560px]">
                        <!-- A phone gets the phone view of the same screen; larger screens the desktop one. -->
                        <picture>
                            <source media="(max-width: 767px)" srcset="/brand/app-practice-phone.webp" width="600" height="1299" />
                            <img
                                src="/brand/app-practice.webp"
                                width="1680"
                                height="1677"
                                loading="lazy"
                                decoding="async"
                                alt="The MRCP World practice screen: an MRCP Part 1 question on acute pancreatitis answered correctly, with its explanation and the Extended Textbook and Image Atlas beside it"
                                class="block h-auto w-full dark:brightness-[0.92]"
                            />
                        </picture>
                    </div>
                </div>
                <!-- The same question on a phone (md and up; on a phone the page itself is the phone view). -->
                <div
                    class="mw-keep-white absolute -bottom-2 right-0 hidden w-[150px] rotate-2 rounded-[26px] border-[6px] border-slate-900 bg-slate-900 shadow-2xl md:block lg:w-[190px] dark:border-slate-500 dark:bg-slate-500 dark:shadow-black/70 dark:ring-1 dark:ring-white/20"
                    aria-hidden="true"
                >
                    <span class="absolute left-1/2 top-1.5 z-10 h-1.5 w-12 -translate-x-1/2 rounded-full bg-slate-700 dark:bg-slate-700"></span>
                    <img
                        src="/brand/app-practice-phone.webp"
                        width="600"
                        height="1299"
                        loading="lazy"
                        decoding="async"
                        alt=""
                        class="block h-auto w-full rounded-[20px] dark:brightness-[0.92]"
                    />
                </div>
                <figcaption class="mt-4 text-center text-sm text-muted-soft">
                    A question from the free demo.
                    <a :href="demoHref" class="font-semibold text-dark-teal hover:underline">Try it yourself</a>
                </figcaption>
            </figure>
        </div>
    </section>
</template>
