<script setup lang="ts">
import AdminDelete from '@/components/AdminDelete.vue';
import InputError from '@/components/InputError.vue';
import AnswerReveal from '@/components/practice/AnswerReveal.vue';
import AskAi from '@/components/practice/AskAi.vue';
import LabValues from '@/components/practice/LabValues.vue';
import PrivateNote from '@/components/practice/PrivateNote.vue';
import QuestionComments from '@/components/practice/QuestionComments.vue';
import QuestionGrid from '@/components/practice/QuestionGrid.vue';
import QuestionLabels from '@/components/practice/QuestionLabels.vue';
import ReportMcqDialog from '@/components/practice/ReportMcqDialog.vue';
import ResourcesPanel from '@/components/practice/resources/ResourcesPanel.vue';
import RichText from '@/components/practice/RichText.vue';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SharedData } from '@/types';
import type { CommentThread, NavigatorItem, PracticeQuestion, SessionSummary } from '@/types/practice';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Bookmark,
    BookmarkCheck,
    ChevronLeft,
    ChevronRight,
    Eraser,
    Eye,
    EyeOff,
    Flag,
    Keyboard,
    ListOrdered,
    Shuffle,
    Swords,
    Timer,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
const page = usePage<SharedData>();
const props = defineProps<{
    session: SessionSummary;
    /** The challenge this session belongs to (its scoreboard), if any. */
    challenge?: string | null;
    question: PracticeQuestion;
    /** The question navigator: right column on desktop, a drawer on phones. */
    navigator: NavigatorItem[];
    maxQuestions?: number;
    /** Null until the question is answered: a discussion can give the answer away. */
    comments?: CommentThread[] | null;
    canModerate?: boolean;
}>();
const form = useForm({ option: props.question.selected_option || '', seconds: 0 });
const bookmark = useForm({ question_id: 0 });
const marking = ref(false);
const flagging = ref(false);
const drawer = ref(false);
/** When the current question was shown, to send the time spent with the answer. */
let shownAt = Date.now();
/** Seconds on this question, shown in the header; it stops once the question is answered. */
const elapsed = ref(0);
const clock = computed(() => {
    const minutes = Math.floor(elapsed.value / 60);
    const seconds = elapsed.value % 60;
    return minutes + ':' + String(seconds).padStart(2, '0');
});
let ticker: ReturnType<typeof setInterval> | undefined;
watch(
    () => props.question.position,
    () => {
        shownAt = Date.now();
        elapsed.value = 0;
        drawer.value = false;
    },
);
watch(
    () => props.question,
    (question) => {
        form.option = question.selected_option || '';
        form.clearErrors();
    },
);
const baseUrl = computed(() => '/questions/sessions/' + props.session.id);
/** "Similar MCQs": a new session of MCQs on the same topic (App\\Services\\SimilarQuestions). */
const similarBusy = ref(false);
function practiseSimilar() {
    router.post(
        `/questions/sessions/${props.session.id}/similar/${props.question.position}`,
        {},
        {
            onStart: () => (similarBusy.value = true),
            onFinish: () => (similarBusy.value = false),
        },
    );
}
const answered = computed(() => !!props.question.result || props.question.selected_option !== null);
const percentage = computed(() => Math.round((props.session.answered_count / props.session.total_questions) * 100));
function submit() {
    form.seconds = Math.round((Date.now() - shownAt) / 1000);
    form.post(baseUrl.value + '/answer/' + props.question.position, { preserveScroll: true });
}
function clearResponse() {
    form.option = '';
    form.clearErrors();
}
function toggleRead() {
    marking.value = true;
    router.post(
        baseUrl.value + '/read/' + props.question.position,
        { read: !props.question.is_read },
        { preserveScroll: true, onFinish: () => (marking.value = false) },
    );
}
function toggleFlag() {
    flagging.value = true;
    router.post(
        baseUrl.value + '/flag/' + props.question.position,
        { flagged: !props.question.is_flagged },
        { preserveScroll: true, onFinish: () => (flagging.value = false) },
    );
}
function go(position: number) {
    if (position >= 1 && position <= props.session.total_questions) router.get(baseUrl.value, { position }, { preserveScroll: true });
}
/**
 * Keyboard: A–E (or 1–5) choose an option, Enter submits, ← and → move between questions, F flags.
 * Ignored while typing (notes, comments, Ask AI) and with Ctrl, Alt or Command held.
 */
function onKey(event: KeyboardEvent) {
    if (event.ctrlKey || event.metaKey || event.altKey || event.defaultPrevented) return;
    const target = event.target as HTMLElement | null;
    if (target?.closest('input:not([type=radio]), textarea, select, [contenteditable=""], [contenteditable="true"], [role=dialog]')) return;
    const key = event.key;
    if (key === 'ArrowLeft') return void go(props.question.position - 1);
    if (key === 'ArrowRight') return void go(props.question.position + 1);
    if (key === 'f' || key === 'F') return void (flagging.value || toggleFlag());
    if (answered.value || form.processing) return;
    if (key === 'Enter' && form.option && !target?.closest('button, a')) {
        event.preventDefault();
        return void submit();
    }
    const keys = Object.keys(props.question.options);
    const choice = /^[1-9]$/.test(key) ? keys[Number(key) - 1] : keys.find((option) => option.toUpperCase() === key.toUpperCase());
    if (choice) {
        event.preventDefault();
        form.option = choice;
    }
}
onMounted(() => {
    window.addEventListener('keydown', onKey);
    ticker = setInterval(() => {
        if (!answered.value) elapsed.value = Math.round((Date.now() - shownAt) / 1000);
    }, 1000);
});
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKey);
    clearInterval(ticker);
});
function toggleBookmark() {
    if (!props.question.question_id) return;
    if (props.question.bookmark_id) {
        bookmark.delete('/revision/bookmarks/' + props.question.bookmark_id, { preserveScroll: true });
        return;
    }
    bookmark.question_id = props.question.question_id;
    bookmark.post('/revision/bookmarks', { preserveScroll: true });
}
</script>
<template>
    <Head :title="'Practice · Question ' + question.position" />
    <AppLayout
        :breadcrumbs="[
            { title: 'Sessions', href: '/questions/sessions' },
            { title: 'Practice', href: baseUrl },
        ]"
    >
        <div class="mx-auto w-full max-w-7xl space-y-6 p-4 md:p-8">
            <header class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Practice session</p>
                    <h1 class="flex flex-wrap items-center gap-x-3 text-xl font-semibold">
                        Question {{ question.position }} of {{ session.total_questions }}
                        <span
                            v-if="!question.result && !session.completed_at"
                            class="inline-flex items-center gap-1 rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium tabular-nums text-muted-foreground"
                            :title="'Time on this question'"
                            ><Timer class="size-3.5" aria-hidden="true" /><span class="sr-only">Time on this question:</span>{{ clock }}</span
                        >
                    </h1>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Sheet v-model:open="drawer">
                        <SheetTrigger as-child>
                            <Button variant="outline" size="sm" class="lg:hidden"><ListOrdered class="size-4" aria-hidden="true" />Questions</Button>
                        </SheetTrigger>
                        <SheetContent side="right" class="w-[22rem] max-w-[90vw] p-4">
                            <SheetHeader class="mb-3 text-left">
                                <SheetTitle>Questions</SheetTitle>
                                <SheetDescription>Tap a number to open that question.</SheetDescription>
                            </SheetHeader>
                            <QuestionGrid :items="navigator" :current="question.position" :base-url="baseUrl" tall @navigate="drawer = false" />
                        </SheetContent>
                    </Sheet>
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="flagging"
                        :aria-pressed="question.is_flagged ? 'true' : 'false'"
                        :class="question.is_flagged ? 'border-amber bg-amber-soft' : ''"
                        title="Flag to come back to it (F)"
                        @click="toggleFlag"
                        ><Flag class="size-4" :class="question.is_flagged ? 'fill-amber text-amber' : ''" aria-hidden="true" />{{
                            question.is_flagged ? 'Flagged' : 'Flag'
                        }}</Button
                    >
                    <LabValues />
                    <Button
                        v-if="question.question_id"
                        variant="outline"
                        size="sm"
                        :disabled="bookmark.processing"
                        :aria-pressed="question.is_bookmarked ? 'true' : 'false'"
                        @click="toggleBookmark"
                        ><component :is="question.is_bookmarked ? BookmarkCheck : Bookmark" class="size-4" aria-hidden="true" />{{
                            question.is_bookmarked ? 'Bookmarked' : 'Bookmark'
                        }}</Button
                    >
                    <Button variant="outline" size="sm" :disabled="marking" :aria-pressed="question.is_read ? 'true' : 'false'" @click="toggleRead"
                        ><component :is="question.is_read ? EyeOff : Eye" class="size-4" aria-hidden="true" />{{
                            question.is_read ? 'Unmark read' : 'Mark as read'
                        }}</Button
                    >
                    <ReportMcqDialog v-if="question.question_id" :question-id="question.question_id" :code="question.code" />
                    <AdminDelete
                        v-if="question.question_id"
                        :url="'/staff/questions/' + question.question_id"
                        label="Delete MCQ"
                        confirm-text="Delete this MCQ? It is archived: hidden from students everywhere. Restore it or delete it for good in the admin panel (MCQs → Archived)."
                    />
                    <Link v-if="challenge" :href="'/challenges/' + challenge" class="mw-btn mw-btn-secondary h-9 gap-1.5 px-3 text-sm"
                        ><Swords class="size-4" aria-hidden="true" />Scoreboard</Link
                    >
                    <Link href="/questions/sessions" class="px-2 text-sm font-semibold text-primary">Leave session</Link>
                </div>
            </header>

            <div>
                <div class="mb-2 flex justify-between text-xs text-muted-foreground">
                    <span>{{ session.answered_count }} answered · {{ session.correct_count }} correct</span><span>{{ percentage }}%</span>
                </div>
                <div
                    role="progressbar"
                    aria-label="Session progress"
                    :aria-valuenow="session.answered_count"
                    :aria-valuemax="session.total_questions"
                    aria-valuemin="0"
                    class="h-2 overflow-hidden rounded-full bg-muted"
                >
                    <div class="mw-logo-line h-full transition-all" :style="{ width: percentage + '%' }" />
                </div>
            </div>

            <section v-if="session.completed_at" class="mw-logo-left mw-logo-soft rounded-xl border p-5">
                <h2 class="font-semibold">Session completed</h2>
                <p class="mt-2 text-sm">
                    {{ session.correct_count }} of {{ session.total_questions }} correct ({{
                        Math.round((session.correct_count / session.total_questions) * 100)
                    }}%). Use Previous and Next to review each saved answer.
                </p>
            </section>

            <!-- MCQ and explanation on the left (70%); the learning resources on the right (30%). The MCQ number is in the header. -->
            <div class="grid gap-6 lg:grid-cols-[minmax(0,7fr)_minmax(0,3fr)]">
                <div class="min-w-0 space-y-6">
                    <form class="space-y-6 rounded-xl border bg-card p-5 md:p-8" @submit.prevent="submit">
                        <QuestionLabels :labels="question.labels" :code="question.code" />
                        <RichText :html="question.body_html" :text="question.body" variant="stem" />
                        <fieldset :disabled="answered || form.processing" class="space-y-3">
                            <legend class="mb-3 text-sm font-semibold">Choose one answer</legend>
                            <label
                                v-for="(text, key) in question.options"
                                :key="key"
                                class="flex cursor-pointer gap-3 rounded-lg border p-4 transition-colors hover:border-primary/50"
                                :class="{
                                    'mw-gradient-border': form.option === key && !question.result,
                                    'mw-state-correct': question.result?.correct_option === key,
                                    'mw-state-wrong': question.result && !question.result.is_correct && question.selected_option === key,
                                }"
                                ><input v-model="form.option" type="radio" name="answer" :value="key" class="sr-only" /><span
                                    class="flex size-7 shrink-0 items-center justify-center rounded-full border text-sm font-semibold transition-colors"
                                    :class="
                                        question.result?.correct_option === key
                                            ? 'border-success bg-success text-background'
                                            : question.result && question.selected_option === key
                                              ? 'border-danger bg-danger text-background'
                                              : form.option === key
                                                ? 'border-primary bg-primary text-primary-foreground'
                                                : 'bg-background text-muted-foreground'
                                    "
                                    aria-hidden="true"
                                    >{{ key }}</span
                                ><span class="whitespace-pre-wrap text-[0.95rem] leading-relaxed">{{ text }}</span></label
                            >
                        </fieldset>
                        <InputError :message="form.errors.option" />
                        <div v-if="!answered" class="flex flex-wrap items-center gap-3">
                            <Button type="submit" :disabled="form.processing || !form.option">{{
                                form.processing ? 'Saving…' : 'Submit answer'
                            }}</Button>
                            <Button type="button" variant="ghost" :disabled="!form.option || form.processing" @click="clearResponse"
                                ><Eraser class="size-4" aria-hidden="true" />Clear response</Button
                            >
                        </div>
                        <AnswerReveal
                            v-if="question.result"
                            :result="question.result"
                            :selected="question.selected_option"
                            :options="question.options"
                        />
                        <div
                            v-if="question.result && question.question_id"
                            class="flex flex-wrap items-center gap-3 rounded-xl border border-dashed px-4 py-3"
                        >
                            <Shuffle class="size-4 shrink-0 text-primary" aria-hidden="true" />
                            <p class="min-w-0 flex-1 text-sm text-muted-foreground">Want more on this topic? Practise MCQs like this one.</p>
                            <Button type="button" variant="secondary" size="sm" :disabled="similarBusy" @click="practiseSimilar">Similar MCQs</Button>
                        </div>
                    </form>

                    <QuestionComments
                        v-if="comments && question.question_id"
                        :key="question.question_id"
                        :question-id="question.question_id"
                        :threads="comments"
                        :can-moderate="!!canModerate"
                    />

                    <nav class="flex items-center justify-between gap-3" aria-label="Previous and next question">
                        <Link
                            v-if="question.position > 1"
                            :href="baseUrl + '?position=' + (question.position - 1)"
                            class="inline-flex items-center gap-1 rounded-lg border bg-card px-4 py-2 text-sm"
                            ><ChevronLeft class="size-4" aria-hidden="true" />Previous</Link
                        ><span v-else /><Link
                            v-if="question.position < session.total_questions"
                            :href="baseUrl + '?position=' + (question.position + 1)"
                            class="inline-flex items-center gap-1 rounded-lg bg-primary px-4 py-2 text-sm text-primary-foreground"
                            >Next<ChevronRight class="size-4" aria-hidden="true" /></Link
                        ><Link v-else href="/questions/sessions" class="rounded-lg border bg-card px-4 py-2 text-sm">Back to sessions</Link>
                    </nav>
                    <p class="text-xs text-muted-foreground">
                        Answers are saved when submitted and cannot be changed. Unsubmitted choices are not saved.
                    </p>
                    <p class="hidden items-center gap-1.5 text-xs text-muted-foreground md:flex">
                        <Keyboard class="size-3.5" aria-hidden="true" />Shortcuts: <kbd class="mw-kbd">A</kbd>–<kbd class="mw-kbd">E</kbd> choose,
                        <kbd class="mw-kbd">Enter</kbd> submit, <kbd class="mw-kbd">←</kbd> <kbd class="mw-kbd">→</kbd> move,
                        <kbd class="mw-kbd">F</kbd> flag, <kbd class="mw-kbd">L</kbd> lab values
                    </p>
                </div>

                <!-- Scrolls on its own on desktop, below the 80px navbar. -->
                <aside class="mw-sidebar-scroll space-y-4 lg:sticky lg:top-24 lg:max-h-[calc(100vh-7rem)] lg:self-start lg:overflow-y-auto lg:pr-1">
                    <QuestionGrid class="hidden lg:block" :items="navigator" :current="question.position" :base-url="baseUrl" />
                    <AskAi
                        v-if="page.props.ai?.enabled && question.question_id"
                        :session-id="session.id"
                        :position="question.position"
                        :answered="!!question.result"
                    />
                    <ResourcesPanel :key="question.position" :result="question.result" />
                    <PrivateNote
                        v-if="question.question_id"
                        :question-id="question.question_id"
                        :bookmark-id="question.bookmark_id"
                        :note="question.note"
                    />
                </aside>
            </div>
        </div>
    </AppLayout>
</template>
