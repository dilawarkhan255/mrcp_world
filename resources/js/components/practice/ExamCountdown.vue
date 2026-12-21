<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { useForm } from '@inertiajs/vue3';
import { CalendarClock, Pencil } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/**
 * The dashboard's exam countdown (users.exam_date, ExamDateController): the days left and how many
 * new MCQs a day would cover what the student has not answered yet. With no date (or one that has
 * passed) it asks for the date.
 */
const props = defineProps<{ examDate: string | null; unanswered: number }>();

const editing = ref(false);
const form = useForm({ exam_date: props.examDate ?? '' });
const today = new Date().toISOString().slice(0, 10);

const daysLeft = computed(() => {
    if (!props.examDate) return null;
    return Math.max(0, Math.round((new Date(props.examDate + 'T00:00:00').getTime() - new Date(today + 'T00:00:00').getTime()) / 86400000));
});
const longDate = computed(() =>
    props.examDate
        ? new Date(props.examDate + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
        : '',
);
const perDay = computed(() => (daysLeft.value && props.unanswered > 0 ? Math.ceil(props.unanswered / daysLeft.value) : null));

function save() {
    form.put('/exam-date', { preserveScroll: true, onSuccess: () => (editing.value = false) });
}
function remove() {
    form.exam_date = '';
    save();
}
</script>

<template>
    <section class="rounded-xl border bg-card p-5 shadow-sm" aria-labelledby="exam-countdown-title">
        <div class="flex items-start gap-4">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <CalendarClock class="size-5" aria-hidden="true" />
            </span>
            <div class="min-w-0 flex-1">
                <template v-if="examDate && !editing">
                    <p id="exam-countdown-title" class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Your exam</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums">
                        <template v-if="daysLeft === 0">Today. Good luck!</template>
                        <template v-else>{{ daysLeft }} {{ daysLeft === 1 ? 'day' : 'days' }} to go</template>
                    </p>
                    <p class="mt-0.5 text-sm text-muted-foreground">{{ longDate }}</p>
                    <p v-if="perDay" class="mt-2 text-sm">
                        About <strong class="tabular-nums">{{ perDay }}</strong> new {{ perDay === 1 ? 'MCQ' : 'MCQs' }} a day covers the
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
                <form v-else class="space-y-2" @submit.prevent="save">
                    <p id="exam-countdown-title" class="font-semibold">When is your exam?</p>
                    <p class="text-sm text-muted-foreground">Add the date to count down the days and see how many MCQs a day to aim for.</p>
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
                        <Button v-if="editing && examDate" type="button" size="sm" variant="ghost" :disabled="form.processing" @click="remove"
                            >Remove</Button
                        >
                    </div>
                    <p v-if="form.errors.exam_date" class="text-sm text-destructive">{{ form.errors.exam_date }}</p>
                </form>
            </div>
        </div>
    </section>
</template>
