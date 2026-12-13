<script setup lang="ts">
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import type { PurchaseWelcomeData, SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, BookOpen, CalendarCheck, ClipboardList, FileText, Images, Library, Mail, Timer } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

/**
 * Once after a card payment (flash "welcome", App\Support\PurchaseWelcome): what the
 * student has just opened, with its real totals and one click into each part.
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

const number = (value: number) => value.toLocaleString('en-GB');

const stats = computed(() =>
    welcome.value
        ? [
              { label: 'MCQs', value: welcome.value.stats.questions, icon: ClipboardList },
              { label: 'Past papers', value: welcome.value.stats.papers, icon: FileText },
              { label: 'Textbook chapters', value: welcome.value.stats.chapters, icon: BookOpen },
              { label: 'Atlas images', value: welcome.value.stats.images, icon: Images },
          ].filter((stat) => stat.value > 0)
        : [],
);

const starts = [
    { title: 'Main MCQ Bank', text: 'Practise by subject, new MCQs first', href: '/questions/bank', icon: ClipboardList },
    { title: 'Past papers', text: 'Real exam-style sets', href: '/questions/past-papers', icon: FileText },
    { title: 'Mock exams', text: 'Timed, scored like the real day', href: '/questions/mocks', icon: Timer },
    { title: 'Extended textbook', text: 'Revise the theory by chapter', href: '/textbooks', icon: Library },
];
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent v-if="welcome" class="max-h-[92vh] gap-0 overflow-y-auto p-0 sm:max-w-xl">
            <div class="mw-welcome-hero relative overflow-hidden rounded-t-lg px-6 pb-6 pt-7 text-white">
                <div class="mw-welcome-rainbow absolute inset-x-0 top-0 h-1" aria-hidden="true" />
                <div class="flex items-center gap-3">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-white shadow-sm">
                        <img src="/brand/mrcp-world-mark.trim.png" alt="" class="size-9 object-contain" width="36" height="36" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-widest text-white/70">Payment confirmed</p>
                        <DialogTitle class="text-xl font-bold leading-tight text-white sm:text-2xl">Welcome to {{ welcome.qbank }}</DialogTitle>
                    </div>
                </div>
                <DialogDescription class="mt-4 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-white/85">
                    <CalendarCheck class="size-4 shrink-0" aria-hidden="true" />
                    <span
                        >Your access is open<template v-if="welcome.plan"> for {{ welcome.plan }}</template
                        ><template v-if="welcome.ends_at"
                            >, until <strong class="text-white">{{ welcome.ends_at }}</strong></template
                        >.</span
                    >
                </DialogDescription>
                <dl v-if="stats.length" class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    <div v-for="stat in stats" :key="stat.label" class="rounded-xl bg-white/10 px-3 py-2.5 ring-1 ring-white/15">
                        <dt class="flex items-center gap-1.5 text-[11px] font-medium uppercase tracking-wide text-white/70">
                            <component :is="stat.icon" class="size-3.5" aria-hidden="true" />{{ stat.label }}
                        </dt>
                        <dd class="mt-0.5 text-lg font-bold tabular-nums">{{ number(stat.value) }}</dd>
                    </div>
                </dl>
            </div>

            <div class="space-y-4 p-6">
                <p class="text-sm font-semibold">Where would you like to start?</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    <Link
                        v-for="start in starts"
                        :key="start.href"
                        :href="start.href"
                        class="group flex items-start gap-3 rounded-xl border bg-card p-3 transition hover:border-primary/40 hover:bg-muted/40"
                        @click="open = false"
                    >
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                            <component :is="start.icon" class="size-4" aria-hidden="true" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold">{{ start.title }}</span>
                            <span class="block text-xs text-muted-foreground">{{ start.text }}</span>
                        </span>
                    </Link>
                </div>
                <p class="flex items-start gap-2 rounded-lg bg-muted/50 px-3 py-2.5 text-xs text-muted-foreground">
                    <Mail class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />We have also emailed you a welcome guide with a few tips for a strong
                    start.
                </p>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" class="mw-btn mw-btn-secondary" @click="open = false">Go to my dashboard</button>
                    <Link href="/questions/bank" class="mw-btn mw-btn-primary" @click="open = false"
                        >Start revising<ArrowRight class="size-4" aria-hidden="true"
                    /></Link>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>

<style scoped>
.mw-welcome-hero {
    background:
        radial-gradient(120% 140% at 100% 0%, rgb(91 63 196 / 0.55) 0%, transparent 55%),
        linear-gradient(135deg, #0b2e70 0%, #12408f 55%, #0e7490 100%);
}
.mw-welcome-rainbow {
    background: var(--logo-gradient);
}
</style>
