<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { useForm } from '@inertiajs/vue3';
import { CalendarClock, Pencil } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * The exam countdown in the dashboard's welcome card (users.exam_date, ExamDateController): days,
 * hours, minutes and seconds to the start of the exam day, ticking live, and how many new MCQs a
 * day would cover what the student has not answered yet. With no date (or one that has passed)
 * it asks for the date.
 */
const props = defineProps<{ examDate: string | null; unanswered: number; examName?: string | null }>();

const editing = ref(false);
const form = useForm({ exam_date: props.examDate ?? '' });
const today = new Date().toISOString().slice(0, 10);

const now = ref(Date.now());
let ticker: ReturnType<typeof setInterval> | undefined;
onMounted(() => (ticker = setInterval(() => (now.value = Date.now()), 1000)));
onBeforeUnmount(() => clearInterval(ticker));

/** Time left until 00:00 on the exam day, in the student's own time zone. */
const left = computed(() => {
    if (!props.examDate) return null;
    const ms = Math.max(0, new Date(props.examDate + 'T00:00:00').getTime() - now.value);
    const seconds = Math.floor(ms / 1000);
    return {
        done: ms === 0,
        parts: [
            { value: Math.floor(seconds / 86400), label: 'Days' },
            { value: Math.floor((seconds % 86400) / 3600), label: 'Hours' },
            { value: Math.floor((seconds % 3600) / 60), label: 'Min' },
            { value: seconds % 60, label: 'Sec' },
        ],
    };
});
const daysLeft = computed(() =>
    props.examDate
        ? Math.max(0, Math.round((new Date(props.examDate + 'T00:00:00').getTime() - new Date(today + 'T00:00:00').getTime()) / 86400000))
        : 0,
);
const longDate = computed(() =>
    props.examDate
        ? new Date(props.examDate + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'long', year: 'numeric' })
        : '',
);
const perDay = computed(() => (daysLeft.value > 0 && props.unanswered > 0 ? Math.ceil(props.unanswered / daysLeft.value) : null));
const pad = (value: number) => String(value).padStart(2, '0');

function save() {
    form.put('/exam-date', { preserveScroll: true, onSuccess: () => (editing.value = false) });
}
function remove() {
    form.exam_date = '';
    save();
}
</script>

<template>
    <div class="w-full rounded-xl border bg-muted/40 p-4 sm:p-5 lg:w-[25rem]" aria-labelledby="exam-countdown-title">
        <div class="flex items-center justify-between gap-3">
            <p id="exam-countdown-title" class="flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-muted-foreground">
                <CalendarClock class="size-4 text-primary" aria-hidden="true" />{{ examDate && !editing ? 'Exam day' : 'Your exam' }}
            </p>
            <span v-if="examName" class="rounded-full border bg-card px-3 py-1 text-xs font-semibold">{{ examName }}</span>
        </div>

        <template v-if="examDate && left && !editing">
            <p class="mt-1 text-sm font-medium">{{ longDate }}</p>
            <p v-if="left.done" class="mt-3 text-2xl font-bold">Today. Good luck!</p>
            <div v-else class="mt-3 grid grid-cols-4 gap-2" role="timer" :aria-label="`${daysLeft} days to your exam`">
                <div v-for="part in left.parts" :key="part.label" class="rounded-lg border bg-card px-1 py-2 text-center shadow-sm">
                    <p class="text-2xl font-bold tabular-nums leading-none">{{ part.label === 'Days' ? part.value : pad(part.value) }}</p>
                    <p class="mt-1 text-[11px] font-medium uppercase tracking-wide text-muted-foreground">{{ part.label }}</p>
                </div>
            </div>
            <p v-if="perDay" class="mt-3 text-sm text-muted-foreground">
                About <strong class="tabular-nums text-foreground">{{ perDay }}</strong> new {{ perDay === 1 ? 'MCQ' : 'MCQs' }} a day covers the
                {{ unanswered.toLocaleString('en-GB') }} you have not answered yet.
            </p>
            <button
                type="button"
                class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline"
                @click="editing = true"
            >
                <Pencil class="size-3" aria-hidden="true" />Change date
            </button>
        </template>

        <form v-else class="mt-2 space-y-2" @submit.prevent="save">
            <p class="text-sm text-muted-foreground">Add your exam date to count down the days and see how many MCQs a day to aim for.</p>
            <div class="flex flex-wrap items-center gap-2">
                <label for="exam-date" class="sr-only">Exam date</label>
                <input
                    id="exam-date"
                    v-model="form.exam_date"
                    type="date"
                    :min="today"
                    required
                    class="h-9 rounded-md border bg-background px-3 text-sm"
                />
                <Button type="submit" size="sm" :disabled="form.processing || !form.exam_date">Save</Button>
                <Button v-if="editing" type="button" size="sm" variant="ghost" @click="editing = false">Cancel</Button>
                <Button v-if="editing && examDate" type="button" size="sm" variant="ghost" :disabled="form.processing" @click="remove">Remove</Button>
            </div>
            <p v-if="form.errors.exam_date" class="text-sm text-destructive">{{ form.errors.exam_date }}</p>
        </form>
    </div>
</template>
