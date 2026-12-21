<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { CalendarClock, Check, Pencil, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * The exam countdown as one slim line under the exam's name in the dashboard's welcome card
 * (users.exam_date, ExamDateController): the exam day and the days, hours, minutes and seconds to
 * its start, ticking live. With no date (or one that has passed) it offers "Add exam date".
 */
const props = defineProps<{ examDate: string | null }>();

const editing = ref(false);
const form = useForm({ exam_date: props.examDate ?? '' });
const today = new Date().toISOString().slice(0, 10);

const now = ref(Date.now());
let ticker: ReturnType<typeof setInterval> | undefined;
onMounted(() => (ticker = setInterval(() => (now.value = Date.now()), 1000)));
onBeforeUnmount(() => clearInterval(ticker));

/** Time left until 00:00 on the exam day, in the student's own time zone. */
const parts = computed(() => {
    if (!props.examDate) return null;
    const seconds = Math.floor(Math.max(0, new Date(props.examDate + 'T00:00:00').getTime() - now.value) / 1000);
    const pad = (value: number) => String(value).padStart(2, '0');
    return seconds === 0
        ? null
        : [
              { value: String(Math.floor(seconds / 86400)), unit: 'd' },
              { value: pad(Math.floor((seconds % 86400) / 3600)), unit: 'h' },
              { value: pad(Math.floor((seconds % 3600) / 60)), unit: 'm' },
              { value: pad(seconds % 60), unit: 's' },
          ];
});
const shortDate = computed(() =>
    props.examDate
        ? new Date(props.examDate + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' })
        : '',
);

function save() {
    form.put('/exam-date', { preserveScroll: true, onSuccess: () => (editing.value = false) });
}
function remove() {
    form.exam_date = '';
    save();
}
</script>

<template>
    <div class="flex flex-col items-start gap-1 sm:items-end">
        <form v-if="editing" class="flex flex-wrap items-center gap-1.5" @submit.prevent="save">
            <label for="exam-date" class="sr-only">Exam date</label>
            <input
                id="exam-date"
                v-model="form.exam_date"
                type="date"
                :min="today"
                required
                class="h-8 rounded-md border bg-background px-2 text-xs"
            />
            <button type="submit" class="mw-btn mw-btn-primary h-8 px-3 text-xs" :disabled="form.processing || !form.exam_date">
                <Check class="size-3.5" aria-hidden="true" />Save
            </button>
            <button v-if="examDate" type="button" class="h-8 px-2 text-xs font-semibold text-muted-foreground hover:text-foreground" @click="remove">
                Remove
            </button>
            <button
                type="button"
                class="flex size-8 items-center justify-center rounded-md text-muted-foreground hover:bg-muted"
                title="Cancel"
                @click="editing = false"
            >
                <X class="size-4" aria-hidden="true" /><span class="sr-only">Cancel</span>
            </button>
        </form>

        <div v-else-if="examDate" class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground">
            <CalendarClock class="size-3.5 text-primary" aria-hidden="true" />
            <span class="font-medium text-foreground">Exam {{ shortDate }}</span>
            <span v-if="parts" class="flex items-center gap-1" role="timer" :aria-label="`${parts[0].value} days to your exam`">
                <span
                    v-for="part in parts"
                    :key="part.unit"
                    class="rounded-md border bg-muted/50 px-1.5 py-0.5 font-semibold tabular-nums text-foreground"
                    >{{ part.value }}<span class="ml-px font-normal text-muted-foreground">{{ part.unit }}</span></span
                >
            </span>
            <span v-else class="font-semibold text-foreground">Today. Good luck!</span>
            <button type="button" class="rounded p-0.5 hover:bg-muted hover:text-foreground" title="Change the exam date" @click="editing = true">
                <Pencil class="size-3" aria-hidden="true" /><span class="sr-only">Change the exam date</span>
            </button>
        </div>

        <button
            v-else
            type="button"
            class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:underline"
            @click="editing = true"
        >
            <CalendarClock class="size-3.5" aria-hidden="true" />Add your exam date for a countdown
        </button>
        <p v-if="form.errors.exam_date" class="text-xs text-destructive">{{ form.errors.exam_date }}</p>
    </div>
</template>
