<script setup lang="ts">
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { firstName as personFirstName } from '@/lib/names';
import type { PurchaseWelcomeData, SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, BookOpen, Check, ClipboardList, FileText, Images, Library, Mail, ShieldCheck, Timer } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

/**
 * Once after a card payment (flash "welcome", App\Support\PurchaseWelcome): a short
 * receipt of what the student has just opened (Qbank, plan, end date), its real totals,
 * a suggested first plan and one click into each part. Staff preview it at /staff/welcome-preview.
 */
const page = usePage<SharedData>();
const welcome = ref<PurchaseWelcomeData | null>(null);
const open = ref(false);

watch(
    () => page.props.flash?.welcome,
    (value) => {
        if (value) {
            welcome.value = value;
            open.value = true;
        }
    },
    { immediate: true },
);

/** "Dr Sara Khan" → "Sara"; empty when the account has no name. */
const firstName = computed(() => personFirstName(page.props.auth?.user?.name));

const number = (value: number) => value.toLocaleString('en-GB');

const stats = computed(() =>
    welcome.value
        ? [
              { label: 'MCQs', value: welcome.value.stats.questions, icon: ClipboardList },
              { label: 'Past papers', value: welcome.value.stats.papers, icon: FileText },
              { label: 'Chapters', value: welcome.value.stats.chapters, icon: BookOpen },
              { label: 'Atlas images', value: welcome.value.stats.images, icon: Images },
          ].filter((stat) => stat.value > 0)
        : [],
);

/** The access receipt: only the lines we know. */
const receipt = computed(() =>
    welcome.value
        ? [
              { label: 'Qbank', value: welcome.value.qbank },
              { label: 'Plan', value: welcome.value.plan },
              { label: 'Access until', value: welcome.value.ends_at },
          ].filter((line): line is { label: string; value: string } => !!line.value)
        : [],
);

/** A simple first plan; every step is something the app really does. */
const plan = [
    'Practise a subject in the Main MCQ Bank: unanswered MCQs come first.',
    'Sit a timed mock exam to see where you stand.',
    'Review your wrong and flagged MCQs, then read the matching chapter.',
];

const starts = [
    { title: 'Main MCQ Bank', text: 'By subject, new MCQs first', href: '/questions/bank', icon: ClipboardList, recommended: true },
    { title: 'Past papers', text: 'Exam-style sets', href: '/questions/past-papers', icon: FileText, recommended: false },
    { title: 'Mock exams', text: 'Timed and scored', href: '/questions/mocks', icon: Timer, recommended: false },
    { title: 'Extended textbook', text: 'Theory by chapter', href: '/textbooks', icon: Library, recommended: false },
];
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent v-if="welcome" class="max-h-[94vh] gap-0 overflow-y-auto p-0 sm:max-w-2xl">
            <!-- Header: confirmation, greeting and the real totals. -->
            <div class="mw-welcome-hero relative overflow-hidden px-6 pb-6 pt-8 text-white sm:px-8">
                <div class="mw-welcome-rainbow absolute inset-x-0 top-0 h-1" aria-hidden="true" />
                <div class="mw-welcome-glow pointer-events-none absolute -right-16 -top-20 size-64 rounded-full" aria-hidden="true" />

                <div class="relative flex flex-col items-center text-center">
                    <span class="mw-welcome-check flex size-14 items-center justify-center rounded-full bg-white text-emerald-600 shadow-lg">
                        <Check class="size-7" stroke-width="3" aria-hidden="true" />
                    </span>
                    <p
                        class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-[11px] font-semibold uppercase tracking-widest text-white/85 ring-1 ring-white/20"
                    >
                        <ShieldCheck class="size-3.5" aria-hidden="true" />Payment confirmed
                    </p>
                    <DialogTitle class="mt-3 text-2xl font-bold leading-tight text-white sm:text-[28px]">
                        Welcome aboard<template v-if="firstName">, {{ firstName }}</template
                        >!
                    </DialogTitle>
                    <DialogDescription class="mt-2 max-w-md text-sm leading-relaxed text-white/80">
                        Your {{ welcome.qbank }} is open now. Everything below is ready for you.
                    </DialogDescription>
                </div>

                <dl
                    v-if="stats.length"
                    class="relative mt-6 grid gap-px overflow-hidden rounded-xl bg-white/15 ring-1 ring-white/15"
                    :class="['grid-cols-1', 'grid-cols-2', 'grid-cols-3', 'grid-cols-2 sm:grid-cols-4'][stats.length - 1]"
                >
                    <div v-for="stat in stats" :key="stat.label" class="flex flex-col-reverse items-center bg-[#0c2f6e]/60 px-3 py-3 text-center">
                        <dt class="mt-0.5 flex items-center gap-1 text-[11px] font-medium uppercase tracking-wide text-white/70">
                            <component :is="stat.icon" class="size-3.5" aria-hidden="true" />{{ stat.label }}
                        </dt>
                        <dd class="text-xl font-bold tabular-nums">{{ number(stat.value) }}</dd>
                    </div>
                </dl>
            </div>

            <div class="space-y-6 p-6 sm:p-8">
                <!-- Receipt of the access just bought. -->
                <dl v-if="receipt.length" class="grid divide-y rounded-xl border sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                    <div v-for="line in receipt" :key="line.label" class="px-4 py-3">
                        <dt class="text-[11px] font-medium uppercase tracking-wide text-muted-foreground">{{ line.label }}</dt>
                        <dd class="mt-0.5 truncate text-sm font-semibold" :title="line.value">{{ line.value }}</dd>
                    </div>
                </dl>

                <!-- A suggested first plan. -->
                <section>
                    <h3 class="text-sm font-semibold">A good way to start</h3>
                    <ol class="mt-3 space-y-2.5">
                        <li v-for="(step, index) in plan" :key="step" class="flex items-start gap-3 text-sm text-muted-foreground">
                            <span
                                class="flex size-6 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-bold text-primary"
                                aria-hidden="true"
                                >{{ index + 1 }}</span
                            >
                            <span class="pt-0.5 leading-relaxed">{{ step }}</span>
                        </li>
                    </ol>
                </section>

                <!-- One click into each part. -->
                <section>
                    <h3 class="text-sm font-semibold">Jump straight in</h3>
                    <div class="mt-3 grid gap-2.5 sm:grid-cols-2">
                        <Link
                            v-for="start in starts"
                            :key="start.href"
                            :href="start.href"
                            class="group relative flex items-center gap-3 rounded-xl border bg-card p-3.5 transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-md"
                            :class="start.recommended ? 'border-primary/40 ring-1 ring-primary/20' : ''"
                            @click="open = false"
                        >
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <component :is="start.icon" class="size-5" aria-hidden="true" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm font-semibold">
                                    <span class="whitespace-nowrap">{{ start.title }}</span>
                                    <span
                                        v-if="start.recommended"
                                        class="whitespace-nowrap rounded-full bg-primary/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-primary"
                                        >Start here</span
                                    >
                                </span>
                                <span class="block text-xs text-muted-foreground">{{ start.text }}</span>
                            </span>
                            <ArrowRight
                                class="size-4 shrink-0 text-muted-foreground transition group-hover:translate-x-0.5 group-hover:text-primary"
                                aria-hidden="true"
                            />
                        </Link>
                    </div>
                </section>

                <div class="flex flex-col gap-4 border-t pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="flex items-start gap-2 text-xs text-muted-foreground">
                        <Mail class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />A welcome email with these details is on its way.
                    </p>
                    <div class="flex flex-col-reverse gap-2 sm:flex-row">
                        <button type="button" class="mw-btn mw-btn-secondary" @click="open = false">Go to dashboard</button>
                        <Link href="/questions/bank" class="mw-btn mw-btn-primary" @click="open = false"
                            >Start revising<ArrowRight class="size-4" aria-hidden="true"
                        /></Link>
                    </div>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>

<style scoped>
.mw-welcome-hero {
    background:
        radial-gradient(120% 140% at 100% 0%, rgb(91 63 196 / 0.5) 0%, transparent 55%),
        linear-gradient(135deg, #0b2e70 0%, #12408f 55%, #0e7490 100%);
}
.mw-welcome-rainbow {
    background: var(--logo-gradient);
}
.mw-welcome-glow {
    background: radial-gradient(circle, rgb(255 255 255 / 0.18) 0%, transparent 70%);
}
/* The tick pops in once, with a soft ring; still for people who prefer less motion. */
.mw-welcome-check {
    animation: mw-welcome-pop 0.5s cubic-bezier(0.34, 1.56, 0.64, 1) both;
    box-shadow: 0 0 0 8px rgb(255 255 255 / 0.12);
}
@keyframes mw-welcome-pop {
    from {
        transform: scale(0.4);
        opacity: 0;
    }
    to {
        transform: scale(1);
        opacity: 1;
    }
}
@media (prefers-reduced-motion: reduce) {
    .mw-welcome-check {
        animation: none;
    }
}
</style>
