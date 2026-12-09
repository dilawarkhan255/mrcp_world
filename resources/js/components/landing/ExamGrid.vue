<script setup lang="ts">
import { landingCopy } from '@/content/landing';
import type { LandingExam } from '@/types/landing';
import { computed, ref } from 'vue';

/** Subjects: one tab per exam (MRCP Part 1, Part 2) listing the subjects students can open. */
const props = defineProps<{ exams: LandingExam[] }>();
const copy = landingCopy.subjects;
const active = ref(0);
const exam = computed(() => props.exams[active.value] ?? null);

function onKey(event: KeyboardEvent) {
    if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') return;
    const step = event.key === 'ArrowRight' ? 1 : -1;
    active.value = (active.value + step + props.exams.length) % props.exams.length;
    document.getElementById('subject-tab-' + active.value)?.focus();
}
</script>
<template>
    <section id="subjects" class="mw-section border-y bg-surface-2/60">
        <div class="mw-container">
            <div class="mx-auto max-w-2xl text-center">
                <p class="mw-eyebrow">{{ copy.eyebrow }}</p>
                <h2 class="mt-3 text-[28px] font-bold tracking-tight text-foreground sm:text-[32px]">{{ copy.heading }}</h2>
                <p class="mw-lead mt-4">{{ copy.intro }}</p>
            </div>

            <p v-if="!exams.length" class="mw-card mt-10 p-10 text-center text-sm text-muted-foreground">{{ copy.empty }}</p>
            <div v-else class="mt-10">
                <div role="tablist" aria-label="Exams" class="mx-auto flex w-fit gap-1 rounded-xl border bg-card p-1 shadow-sm" @keydown="onKey">
                    <button
                        v-for="(item, index) in exams"
                        :id="'subject-tab-' + index"
                        :key="item.id"
                        type="button"
                        role="tab"
                        :aria-selected="active === index"
                        :aria-controls="'subject-panel-' + index"
                        :tabindex="active === index ? 0 : -1"
                        class="rounded-lg px-5 py-2 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        :class="active === index ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground'"
                        @click="active = index"
                    >
                        {{ item.name }}
                    </button>
                </div>

                <div
                    v-if="exam"
                    :id="'subject-panel-' + active"
                    role="tabpanel"
                    :aria-labelledby="'subject-tab-' + active"
                    tabindex="0"
                    class="mw-card mt-6 p-6 md:p-8"
                >
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <p class="text-sm text-muted-foreground">
                            <span class="font-semibold text-foreground">{{ exam.question_count.toLocaleString('en-GB') }}</span> {{ copy.mcqs
                            }}<template v-if="exam.paper_count">
                                · <span class="font-semibold text-foreground">{{ exam.paper_count }}</span> {{ copy.papers }}</template
                            >
                        </p>
                        <a :href="'/exams/' + exam.slug + '/demo'" class="mw-btn mw-btn-secondary">{{ copy.demo }}</a>
                    </div>
                    <ul v-if="exam.subjects?.length" class="mt-6 grid gap-x-6 gap-y-1 sm:grid-cols-2 lg:grid-cols-3">
                        <li
                            v-for="subject in exam.subjects"
                            :key="subject"
                            class="flex items-center gap-2.5 border-b border-dashed py-2.5 text-[15px] text-foreground"
                        >
                            <span class="size-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true" />{{ subject }}
                        </li>
                    </ul>
                    <p v-else class="mt-6 text-sm text-muted-foreground">{{ copy.empty }}</p>
                </div>
            </div>
        </div>
    </section>
</template>
