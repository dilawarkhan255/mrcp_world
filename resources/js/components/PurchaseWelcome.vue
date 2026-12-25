<script setup lang="ts">
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { firstName as personFirstName } from '@/lib/names';
import type { PurchaseWelcomeData, SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, BookOpen, Check, ClipboardList, FileText, Images, Library, ShieldCheck, Timer } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

/**
 * Once after a card payment (flash "welcome", App\Support\PurchaseWelcome): a short, centred
 * window that fits without scrolling: what the student has just opened (Qbank, until when),
 * its real totals and one click into each part. Staff preview it at /staff/welcome-preview.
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
              { label: 'Subject sets', value: welcome.value.stats.sets ?? 0, icon: FileText },
              { label: 'Chapters', value: welcome.value.stats.chapters, icon: BookOpen },
              { label: 'Atlas images', value: welcome.value.stats.images, icon: Images },
          ].filter((stat) => stat.value > 0)
        : [],
);

const starts = [
    { title: 'MCQ Bank', href: '/questions/bank', icon: ClipboardList },
    { title: 'Past papers', href: '/questions/past-papers', icon: FileText },
    { title: 'Mock exams', href: '/questions/mocks', icon: Timer },
    { title: 'Textbook', href: '/textbooks', icon: Library },
];
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent v-if="welcome" class="gap-0 overflow-hidden p-0 sm:max-w-md">
            <!-- Header: confirmation and greeting. -->
            <div class="mw-welcome-hero relative overflow-hidden px-6 pb-5 pt-6 text-center text-white">
                <div class="mw-welcome-rainbow absolute inset-x-0 top-0 h-1" aria-hidden="true" />
                <div class="mw-welcome-glow pointer-events-none absolute -right-16 -top-20 size-56 rounded-full" aria-hidden="true" />
                <span
                    class="mw-welcome-check relative mx-auto flex size-12 items-center justify-center rounded-full bg-white text-emerald-600 shadow-lg"
                >
                    <Check class="size-6" stroke-width="3" aria-hidden="true" />
                </span>
                <p
                    class="relative mx-auto mt-3 inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-0.5 text-[11px] font-semibold uppercase tracking-widest text-white/85 ring-1 ring-white/20"
                >
                    <ShieldCheck class="size-3.5" aria-hidden="true" />Payment confirmed
                </p>
                <DialogTitle class="relative mt-2 text-2xl font-bold leading-tight text-white">
                    Welcome aboard<template v-if="firstName">, {{ firstName }}</template
                    >!
                </DialogTitle>
                <DialogDescription class="relative mt-1.5 text-sm leading-relaxed text-white/80">
                    Your <strong class="text-white">{{ welcome.qbank }}</strong> is open<template v-if="welcome.ends_at">
                        until <strong class="whitespace-nowrap text-white">{{ welcome.ends_at }}</strong></template
                    >.
                </DialogDescription>
            </div>

            <div class="space-y-5 p-6">
                <!-- The real totals, in one line of figures. -->
                <dl
                    v-if="stats.length"
                    class="grid divide-x rounded-xl border"
                    :class="['grid-cols-1', 'grid-cols-2', 'grid-cols-3', 'grid-cols-4', 'grid-cols-3 sm:grid-cols-5'][stats.length - 1]"
                >
                    <div v-for="stat in stats" :key="stat.label" class="flex flex-col-reverse items-center px-1 py-2.5 text-center">
                        <dt class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">{{ stat.label }}</dt>
                        <dd class="text-base font-bold tabular-nums">{{ number(stat.value) }}</dd>
                    </div>
                </dl>

                <!-- One click into each part. -->
                <div>
                    <p class="text-center text-sm font-semibold">Where would you like to start?</p>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <Link
                            v-for="start in starts"
                            :key="start.href"
                            :href="start.href"
                            class="flex items-center gap-2.5 rounded-xl border bg-card px-3 py-2.5 text-sm font-medium transition hover:border-primary/40 hover:bg-muted/40"
                            @click="open = false"
                        >
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <component :is="start.icon" class="size-4" aria-hidden="true" />
                            </span>
                            {{ start.title }}
                        </Link>
                    </div>
                </div>

                <Link href="/questions/bank" class="mw-btn mw-btn-primary w-full" @click="open = false"
                    >Start revising<ArrowRight class="size-4" aria-hidden="true"
                /></Link>
                <p class="-mt-2 text-center text-xs text-muted-foreground">A welcome email with these details is on its way.</p>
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
