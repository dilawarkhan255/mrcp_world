<script setup lang="ts">
import AdminDelete from '@/components/AdminDelete.vue';
import InputError from '@/components/InputError.vue';
import AnswerReveal from '@/components/practice/AnswerReveal.vue';
import AskAi from '@/components/practice/AskAi.vue';
import LabValues from '@/components/practice/LabValues.vue';
import QuestionComments from '@/components/practice/QuestionComments.vue';
import QuestionGrid from '@/components/practice/QuestionGrid.vue';
import QuestionLabels from '@/components/practice/QuestionLabels.vue';
import ReportMcqDialog from '@/components/practice/ReportMcqDialog.vue';
import ResourcesPanel from '@/components/practice/resources/ResourcesPanel.vue';
import RichText from '@/components/practice/RichText.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import { useStrictExam } from '@/composables/useStrictExam';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SharedData } from '@/types';
import type { CommentThread, MockFullExamRef, MockSession, NavigatorItem, PracticeQuestion } from '@/types/practice';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Award, Flag, Keyboard, ListOrdered, Maximize, ShieldAlert } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
const page = usePage<SharedData>();
const props = defineProps<{
    session: MockSession;
    question: PracticeQuestion;
    navigator: NavigatorItem[];
    serverTime: string;
    /** Null until the mock is closed. */
    comments?: CommentThread[] | null;
    canModerate?: boolean;
    /** Set when this mock is a paper of a full exam. */
    fullExam?: MockFullExamRef | null;
}>();
const title = computed(() =>
    props.fullExam ? 'Full exam · Paper ' + props.fullExam.paper + ' of ' + props.fullExam.papers : 'Mock exam #' + props.session.id,
);
const leaveUrl = computed(() => (props.fullExam ? '/questions/mocks/full/' + props.fullExam.id : '/questions/mocks'));
const form = useForm({ option: props.question.selected_option || '', seconds: 0 });
/** When the current question was shown, to send the time spent with the answer. */
let shownAt = Date.now();
watch(
    () => props.question.position,
    () => {
        shownAt = Date.now();
        drawer.value = false;
    },
);
const drawer = ref(false);
const flagging = ref(false);
const baseUrl = computed(() => '/questions/mocks/' + props.session.id);
/** Flag a question to come back to before closing the mock (shown in the navigator). */
function toggleFlag() {
    flagging.value = true;
    router.post(
        '/questions/sessions/' + props.session.id + '/flag/' + props.question.position,
        { flagged: !props.question.is_flagged },
        { preserveScroll: true, onFinish: () => (flagging.value = false) },
    );
}
function go(position: number) {
    if (position >= 1 && position <= props.session.total_questions) router.get(baseUrl.value, { position }, { preserveScroll: true });
}
/** Same keys as practice: A–E or 1–5 choose, Enter saves, ← → move, F flags. Not while typing. */
function onKey(event: KeyboardEvent) {
    if (event.ctrlKey || event.metaKey || event.altKey || event.defaultPrevented) return;
    const target = event.target as HTMLElement | null;
    if (target?.closest('input:not([type=radio]), textarea, select, [contenteditable=""], [contenteditable="true"], [role=dialog]')) return;
    const key = event.key;
    if (key === 'ArrowLeft') return void go(props.question.position - 1);
    if (key === 'ArrowRight') return void go(props.question.position + 1);
    if (key === 'f' || key === 'F') return void (flagging.value || toggleFlag());
    if (alreadyAnswered.value || isCompleted.value || form.processing) return;
    if (key === 'Enter' && form.option && !target?.closest('button, a')) {
        event.preventDefault();
        return void save();
    }
    const keys = Object.keys(props.question.options);
    const choice = /^[1-9]$/.test(key) ? keys[Number(key) - 1] : keys.find((option) => option.toUpperCase() === key.toUpperCase());
    if (choice) {
        event.preventDefault();
        form.option = choice;
    }
}
onMounted(() => window.addEventListener('keydown', onKey));
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
const bookmark = useForm({ question_id: 0 });
watch(
    () => props.question,
    (question) => {
        form.option = question.selected_option || '';
        form.clearErrors();
    },
);
const remaining = ref(0);
const autoSubmitted = ref(false);
const confirming = ref(false);
let timer: ReturnType<typeof setInterval> | null = null;
function stopTimer() {
    if (timer) {
        clearInterval(timer);
        timer = null;
    }
}
function finish() {
    stopTimer();
    router.post('/questions/mocks/' + props.session.id + '/finish', {}, { preserveScroll: true });
}
onMounted(() => {
    if (!props.session.expires_at) return;
    const diff = new Date(props.session.expires_at).getTime() - new Date(props.serverTime).getTime();
    remaining.value = Math.max(0, Math.round(diff / 1000));
    if (props.session.completed_at) return;
    timer = setInterval(() => {
        remaining.value -= 1;
        if (remaining.value <= 0) {
            remaining.value = 0;
            if (!autoSubmitted.value) {
                autoSubmitted.value = true;
                finish();
            }
        }
    }, 1000);
});
onBeforeUnmount(stopTimer);
const clock = computed(() => Math.floor(remaining.value / 60) + ':' + String(remaining.value % 60).padStart(2, '0'));
const answered = computed(() => props.session.answered_count);
const isCompleted = computed(() => !!props.session.completed_at);
const percentage = computed(() => (props.session.total_questions ? Math.round((answered.value / props.session.total_questions) * 100) : 0));
const scorePercentage = computed(() =>
    props.session.total_questions ? Math.round(((props.session.correct_count ?? 0) / props.session.total_questions) * 100) : 0,
);
const alreadyAnswered = computed(() => props.question.selected_option !== null);

/* Strict exam mode: leaving the screen once is a warning, then the mock fails (the server decides). */
const strictActive = computed(() => props.session.strict && !isCompleted.value && !!props.session.started_at);
const strict = useStrictExam({ active: () => strictActive.value, sessionId: () => props.session.id, baseUrl: () => baseUrl.value });
const { isFullscreen, fullscreenRefused, pendingLeave } = strict;
const needsFullscreen = computed(() => strictActive.value && strict.fullscreenSupported && !isFullscreen.value && !fullscreenRefused.value);
const leaveOpen = computed({ get: () => pendingLeave.value !== null, set: (open: boolean) => void (open || (pendingLeave.value = null)) });
/** The warning window opens once per warning (kept across question changes in this tab). */
const warningOpen = ref(false);
const warningKey = computed(() => 'mock-warning-' + props.session.id + '-' + props.session.strict_warnings);
function checkWarning() {
    if (!strictActive.value || props.session.strict_warnings < 1) return;
    try {
        if (sessionStorage.getItem(warningKey.value)) return;
        sessionStorage.setItem(warningKey.value, '1');
    } catch {
        // Storage off: show it anyway.
    }
    warningOpen.value = true;
}
onMounted(checkWarning);
watch(() => props.session.strict_warnings, checkWarning);
function acknowledgeWarning() {
    warningOpen.value = false;
    void strict.enterFullscreen();
}
const warningsLeft = computed(() => Math.max(0, props.session.fail_after - props.session.strict_warnings));
function clearResponse() {
    form.option = '';
    form.clearErrors();
}
function save() {
    form.seconds = Math.round((Date.now() - shownAt) / 1000);
    form.post('/questions/mocks/' + props.session.id + '/answer/' + props.question.position);
}
function toggleBookmark() {
    if (!props.question.question_id) return;
    if (props.question.bookmark_id) {
        bookmark.delete('/revision/bookmarks/' + props.question.bookmark_id);
        return;
    }
    bookmark.question_id = props.question.question_id;
    bookmark.post('/revision/bookmarks');
}
</script>
<template>
    <Head :title="title" />
    <AppLayout
        :breadcrumbs="[
            { title: 'Mock exams', href: '/questions/mocks' },
            { title: 'Attempt', href: '/questions/mocks/' + session.id },
        ]"
    >
        <div class="mx-auto w-full max-w-6xl space-y-6 p-6 md:p-10">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold">{{ title }}</h1>
                    <p class="mt-1 text-sm text-muted-foreground">{{ answered }} of {{ session.total_questions }} answered</p>
                </div>
                <div class="flex items-center gap-3">
                    <div
                        v-if="!isCompleted"
                        role="timer"
                        aria-live="off"
                        class="rounded-lg border px-4 py-2 text-lg font-semibold tabular-nums"
                        :class="remaining <= 60 ? 'border-danger text-danger-foreground' : 'mw-gradient-border'"
                    >
                        {{ clock }}
                    </div>
                    <Sheet v-model:open="drawer">
                        <SheetTrigger as-child>
                            <Button variant="outline" size="sm" class="lg:hidden"><ListOrdered class="size-4" aria-hidden="true" />Questions</Button>
                        </SheetTrigger>
                        <SheetContent side="right" class="w-[22rem] max-w-[90vw] p-4">
                            <SheetHeader class="mb-3 text-left">
                                <SheetTitle>Questions</SheetTitle>
                                <SheetDescription>Tap a number to open that question.</SheetDescription>
                            </SheetHeader>
                            <QuestionGrid
                                :items="navigator"
                                :current="question.position"
                                :base-url="baseUrl"
                                :hide-correctness="!isCompleted"
                                tall
                                @navigate="drawer = false"
                            />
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
                    <Button v-if="!isCompleted" variant="outline" class="mw-gradient-border" @click="confirming = true">Finish mock</Button>
                    <Button
                        v-if="question.question_id"
                        variant="outline"
                        size="sm"
                        class="mw-gradient-border"
                        :disabled="bookmark.processing"
                        @click="toggleBookmark"
                        >{{ question.is_bookmarked ? 'Bookmarked' : 'Bookmark' }}</Button
                    >
                    <Link :href="leaveUrl" class="mw-gradient-border rounded-lg px-4 py-2 text-sm"
                        ><span class="font-medium text-primary">Leave</span></Link
                    >
                </div>
            </div>
            <div
                v-if="confirming && !isCompleted"
                role="alert"
                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border bg-card p-4"
            >
                <p class="text-sm">Close this mock now? Unanswered questions stay unanswered and your score is revealed.</p>
                <div class="flex gap-2">
                    <Button size="sm" @click="finish">Close mock</Button>
                    <Button size="sm" variant="outline" class="mw-gradient-border" @click="confirming = false">Keep working</Button>
                </div>
            </div>
            <div>
                <div class="mb-2 flex justify-between text-xs text-muted-foreground">
                    <span>{{ answered }} answered</span><span>{{ percentage }}%</span>
                </div>
                <div
                    role="progressbar"
                    aria-label="Mock progress"
                    :aria-valuenow="answered"
                    :aria-valuemax="session.total_questions"
                    aria-valuemin="0"
                    class="h-2 overflow-hidden rounded-full bg-muted"
                >
                    <div class="mw-logo-line h-full transition-all" :style="{ width: percentage + '%' }" />
                </div>
            </div>
            <div
                v-if="strictActive"
                class="flex flex-wrap items-center gap-2 rounded-xl border px-4 py-3 text-sm font-medium"
                :class="session.strict_warnings > 0 ? 'border-danger bg-danger-soft' : 'border-danger/40 bg-danger-soft'"
            >
                <ShieldAlert class="size-4 shrink-0 text-danger-foreground" aria-hidden="true" />
                <span v-if="session.strict_warnings === 0"
                    >Strict exam mode: stay on this screen. Leaving it (another tab, window, app or page, or leaving full screen) gives one warning;
                    the second time, this mock fails.</span
                >
                <span v-else class="text-danger-foreground"
                    >Warning: you left the exam screen.
                    {{ warningsLeft <= 1 ? 'If you leave it again, this mock fails.' : 'Leaving again counts.' }}</span
                >
            </div>
            <div v-if="needsFullscreen" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border-2 border-danger bg-card p-4">
                <p class="text-sm font-medium">This mock runs in full screen. Go back to full screen to continue.</p>
                <Button @click="strict.enterFullscreen()"><Maximize class="size-4" aria-hidden="true" />Full screen</Button>
            </div>
            <Dialog v-model:open="warningOpen">
                <DialogContent class="max-w-md">
                    <DialogHeader>
                        <DialogTitle class="flex items-center gap-2 text-danger-foreground"
                            ><ShieldAlert class="size-5" aria-hidden="true" />Warning: you left the exam screen</DialogTitle
                        >
                        <DialogDescription>
                            This is your only warning. If you leave the exam screen again, this mock ends and is marked Failed.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter><Button @click="acknowledgeWarning">I understand, continue</Button></DialogFooter>
                </DialogContent>
            </Dialog>
            <Dialog v-model:open="leaveOpen">
                <DialogContent class="max-w-md">
                    <DialogHeader>
                        <DialogTitle>Leave the exam screen?</DialogTitle>
                        <DialogDescription>
                            Opening another page counts as leaving the exam.
                            {{ session.strict_warnings + 1 >= session.fail_after ? 'Your mock will fail.' : 'You will get your one warning.' }}
                            To stop now and keep your result, use Finish mock instead.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter class="gap-2">
                        <Button variant="outline" class="mw-gradient-border" @click="leaveOpen = false">Stay in the exam</Button>
                        <Button @click="strict.confirmLeave()">Leave anyway</Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
            <section v-if="session.failed_at" role="alert" class="rounded-xl border border-danger/40 bg-danger-soft p-5">
                <h2 class="flex items-center gap-2 text-lg font-bold text-danger-foreground">
                    <ShieldAlert class="size-5" aria-hidden="true" />Mock failed: you left the exam screen
                </h2>
                <p class="mt-2 text-sm">
                    The exam screen was left {{ session.strict_warnings }} times, so this mock ended on
                    {{ new Date(session.failed_at).toLocaleString() }} and earns no certificate.
                    <template v-if="fullExam && fullExam.paper < fullExam.papers"
                        >The full exam ends here: the next paper cannot be started.</template
                    >
                    You can still review the questions to learn from them.
                </p>
            </section>
            <section v-if="isCompleted" class="mw-logo-left mw-logo-soft rounded-xl border p-5">
                <h2 class="font-semibold">{{ session.failed_at ? 'Your answers (not counted)' : 'Mock closed' }}</h2>
                <p class="mt-2 text-sm">
                    MRCP-style practice score: {{ session.correct_count }} of {{ session.total_questions }} correct ({{ scorePercentage }}%). You
                    answered {{ answered }} of {{ session.total_questions }} questions. Use the navigator to review every question.
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    The percentage of questions answered correctly: not an official MRCP(UK) score or pass mark.
                </p>
                <a
                    v-if="session.certificate"
                    :href="session.certificate"
                    class="mt-3 inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    ><Award class="size-4" aria-hidden="true" />Download your certificate (PDF)</a
                >
                <Link
                    v-if="fullExam"
                    :href="leaveUrl"
                    class="mt-3 inline-block text-sm font-medium text-primary underline-offset-4 hover:underline"
                    >{{
                        fullExam.paper < fullExam.papers
                            ? 'Take a break, then start Paper ' + (fullExam.paper + 1) + ' →'
                            : 'See your full exam result →'
                    }}</Link
                >
            </section>
            <div class="grid gap-6 lg:grid-cols-[minmax(0,7fr)_minmax(0,3fr)]">
                <form class="space-y-6 rounded-xl border bg-card p-6 md:p-8" @submit.prevent="save">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Question {{ question.position }}</p>
                        <span class="flex items-center gap-2">
                            <ReportMcqDialog v-if="question.question_id && isCompleted" :question-id="question.question_id" :code="question.code" />
                            <AdminDelete
                                v-if="question.question_id"
                                :url="'/staff/questions/' + question.question_id"
                                label="Delete MCQ"
                                confirm-text="Delete this MCQ? It is archived: hidden from students everywhere. Restore it or delete it for good in the admin panel (MCQs → Archived)."
                            />
                        </span>
                    </div>
                    <QuestionLabels :labels="question.labels" :code="isCompleted ? question.code : null" />
                    <RichText :html="question.body_html" :text="question.body" variant="stem" />
                    <fieldset :disabled="alreadyAnswered || isCompleted || form.processing" class="space-y-3">
                        <legend class="mb-3 text-sm font-semibold">Choose one answer</legend>
                        <label
                            v-for="(text, key) in question.options"
                            :key="key"
                            class="flex cursor-pointer gap-3 rounded-lg border p-4"
                            :class="{
                                'mw-gradient-border': form.option === key,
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
                                          : form.option === key || question.selected_option === key
                                            ? 'border-primary bg-primary text-primary-foreground'
                                            : 'bg-background text-muted-foreground'
                                "
                                aria-hidden="true"
                                >{{ key }}</span
                            ><span class="whitespace-pre-wrap text-[0.95rem] leading-relaxed">{{ text }}</span></label
                        >
                    </fieldset>
                    <InputError :message="form.errors.option" />
                    <div class="flex flex-wrap items-center gap-3">
                        <Button v-if="!alreadyAnswered && !isCompleted" type="submit" :disabled="form.processing || !form.option">{{
                            form.processing ? 'Saving…' : 'Save answer'
                        }}</Button>
                        <Button
                            v-if="!alreadyAnswered && !isCompleted"
                            type="button"
                            variant="ghost"
                            :disabled="!form.option || form.processing"
                            @click="clearResponse"
                            >Clear response</Button
                        >
                        <Link
                            v-else-if="question.position < session.total_questions"
                            :href="'/questions/mocks/' + session.id + '?position=' + (question.position + 1)"
                            class="rounded-lg bg-primary px-4 py-2 text-sm text-primary-foreground"
                            >Next question</Link
                        >
                        <Link
                            v-else-if="!isCompleted"
                            :href="'/questions/mocks/' + session.id + '?position=1'"
                            class="rounded-lg bg-primary px-4 py-2 text-sm text-primary-foreground"
                            >Back to first question</Link
                        >
                    </div>
                    <AnswerReveal v-if="question.result" :result="question.result" :selected="question.selected_option" :options="question.options" />
                    <p class="hidden items-center gap-1.5 border-t pt-4 text-xs text-muted-foreground md:flex">
                        <Keyboard class="size-3.5" aria-hidden="true" />Shortcuts: <kbd class="mw-kbd">A</kbd>–<kbd class="mw-kbd">E</kbd> choose,
                        <kbd class="mw-kbd">Enter</kbd> save, <kbd class="mw-kbd">←</kbd> <kbd class="mw-kbd">→</kbd> move,
                        <kbd class="mw-kbd">F</kbd> flag, <kbd class="mw-kbd">L</kbd> lab values
                    </p>
                </form>
                <aside class="mw-sidebar-scroll space-y-3 lg:sticky lg:top-24 lg:max-h-[calc(100vh-7rem)] lg:self-start lg:overflow-y-auto lg:pr-1">
                    <QuestionGrid
                        class="hidden lg:block"
                        :items="navigator"
                        :current="question.position"
                        :base-url="'/questions/mocks/' + session.id"
                        :hide-correctness="!isCompleted"
                    />
                    <p class="text-xs text-muted-foreground">Saved answers are not scored until the mock is closed.</p>
                    <!-- AI is shown on every mock question but stays off until the mock closes (it is an exam). -->
                    <AskAi
                        v-if="page.props.ai?.enabled && question.question_id"
                        :session-id="session.id"
                        :position="question.position"
                        :answered="!!question.result"
                        :locked="isCompleted ? null : 'AI help is off during the mock. It opens for every question as soon as the mock closes.'"
                    />
                    <!-- No learning resources during an open mock: it is an exam. -->
                    <ResourcesPanel
                        v-if="isCompleted"
                        :key="question.position"
                        :result="question.result"
                        locked-text="You did not answer this question in the mock."
                    />
                </aside>
                <QuestionComments
                    v-if="comments && question.question_id"
                    :key="question.question_id"
                    :question-id="question.question_id"
                    :threads="comments"
                    :can-moderate="!!canModerate"
                    class="lg:col-start-1"
                />
            </div>
        </div>
    </AppLayout>
</template>
