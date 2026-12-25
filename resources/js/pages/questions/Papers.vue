<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import ListFilter from '@/components/ListFilter.vue';
import AnsweredProgress from '@/components/practice/AnsweredProgress.vue';
import SimplePagination from '@/components/SimplePagination.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import type { PageSlice } from '@/types/practice';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { FileClock, ListChecks, Play } from 'lucide-vue-next';
import { computed, ref } from 'vue';
type PaperRow = {
    id: number;
    title: string;
    /** The real year of the sitting; null for a subject set (placeholder years are never sent). */
    year: number | null;
    sitting: string | null;
    description: string | null;
    image_url: string | null;
    questions_count: number;
};
const props = defineProps<{
    exam: { id: number; name: string };
    subjects: PageSlice<{ id: number; name: string; slug: string; questions_count: number }>;
    /** Real dated past papers, newest first. */
    papers: PaperRow[];
    /** Subject-wise sets of past paper MCQs (no real sitting), in their list order. */
    sets: PaperRow[];
    /** Per subject id / paper id: questions answered so far and the unfinished session to continue. */
    subjectProgress?: Record<number, { answered: number; open_session: number | null }>;
    paperProgress?: Record<number, { answered: number; open_session: number | null }>;
}>();
const subjectSearch = ref('');
const paperSearch = ref('');
const setSearch = ref('');
function matches(text: string, search: string): boolean {
    const words = search
        .toLowerCase()
        .split(/[\s,]+/)
        .filter(Boolean);
    return words.every((word) => text.toLowerCase().includes(word));
}
const shownSubjects = computed(() => props.subjects.data.filter((subject) => matches(subject.name, subjectSearch.value)));
const shownPapers = computed(() =>
    props.papers.filter((paper) => matches([paper.title, paper.year ?? '', paper.sitting ?? ''].join(' '), paperSearch.value)),
);
const shownSets = computed(() => props.sets.filter((set) => matches(set.title, setSearch.value)));
/** "September 2026" or "2026"; nothing for a subject set. */
function when(paper: PaperRow): string {
    return paper.year === null ? '' : (paper.sitting ? paper.sitting + ' ' : '') + paper.year;
}
const form = useForm<{ count: number; category_id: number | null; past_paper_id: number | null; source: 'past' | null }>({
    count: 50,
    category_id: null,
    past_paper_id: null,
    source: null,
});
// A paper or a subject starts with all its MCQs, new ones first; opening it again continues
// the unfinished session there unless restart asks for a new one.
function start(id: number, count: number, restart = false) {
    form.past_paper_id = id;
    form.category_id = null;
    form.source = null;
    form.count = count;
    form.transform((data) => ({ ...data, restart })).post('/questions/sessions');
}
function startSubject(categoryId: number, count: number, restart = false) {
    form.category_id = categoryId;
    form.past_paper_id = null;
    form.source = 'past';
    form.count = count;
    form.transform((data) => ({ ...data, restart })).post('/questions/sessions');
}
</script>
<template>
    <Head title="Past papers" />
    <AppLayout :breadcrumbs="[{ title: 'Past papers', href: '/questions/past-papers' }]">
        <div class="mx-auto w-full max-w-7xl space-y-6 p-5 md:p-8 lg:p-10">
            <div class="mw-page-hero">
                <p class="text-sm font-semibold text-primary">{{ exam.name }}</p>
                <h1 class="mw-page-title mt-2">Past papers</h1>
                <p class="mt-3 text-sm text-muted-foreground">Practise published questions organised by paper.</p>
            </div>
            <InputError :message="form.errors.count || form.errors.category_id || form.errors.past_paper_id || form.errors.source" />

            <section class="space-y-4">
                <div>
                    <h2 class="mw-section-title">Past papers</h2>
                    <p class="mt-1 text-sm text-muted-foreground">Real exam sittings, newest first.</p>
                </div>
                <div v-if="!papers.length" class="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                    No dated past papers yet.
                </div>
                <ListFilter
                    v-if="papers.length > 4"
                    v-model="paperSearch"
                    label="Find a paper (title or year)"
                    :shown="shownPapers.length"
                    :total="papers.length"
                />
                <p v-if="paperSearch && !shownPapers.length" class="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                    Nothing matches “{{ paperSearch }}”.
                </p>
                <div class="grid gap-4 md:grid-cols-2">
                    <section v-for="paper in shownPapers" :key="paper.id" class="flex overflow-hidden rounded-xl border bg-card shadow-sm">
                        <div class="relative hidden w-36 shrink-0 bg-muted sm:block">
                            <img
                                v-if="paper.image_url"
                                :src="paper.image_url"
                                :alt="paper.title"
                                loading="lazy"
                                class="absolute inset-0 h-full w-full object-cover"
                            />
                            <div v-else class="flex h-full items-center justify-center">
                                <FileClock class="size-10 text-muted-foreground/60" aria-hidden="true" />
                            </div>
                        </div>
                        <div class="flex flex-1 flex-col p-5">
                            <p class="text-xs font-semibold uppercase tracking-wider text-primary">{{ when(paper) || 'Subject set' }}</p>
                            <h3 class="mt-1 text-lg font-semibold">{{ paper.title }}</h3>
                            <p v-if="paper.description" class="mt-2 line-clamp-3 text-sm text-muted-foreground">{{ paper.description }}</p>
                            <p class="mt-2 flex items-center gap-1.5 text-sm text-muted-foreground">
                                <ListChecks class="size-4" aria-hidden="true" />{{ paper.questions_count }} published questions
                            </p>
                            <AnsweredProgress
                                v-if="paper.questions_count"
                                class="mb-4 mt-2"
                                :answered="paperProgress?.[paper.id]?.answered ?? 0"
                                :total="paper.questions_count"
                            />
                            <div class="mt-auto flex flex-wrap gap-2">
                                <Button :disabled="form.processing || !paper.questions_count" @click="start(paper.id, paper.questions_count)"
                                    ><Play class="size-4" aria-hidden="true" />{{
                                        paperProgress?.[paper.id]?.open_session ? 'Continue paper' : 'Start paper practice'
                                    }}</Button
                                >
                                <Button
                                    v-if="paperProgress?.[paper.id]?.open_session"
                                    variant="outline"
                                    :disabled="form.processing"
                                    @click="start(paper.id, paper.questions_count, true)"
                                    >Start again</Button
                                >
                            </div>
                        </div>
                    </section>
                </div>
            </section>
            <section class="space-y-4">
                <div>
                    <h2 class="mw-section-title">By subject</h2>
                    <p class="mt-1 text-sm text-muted-foreground">Past paper MCQs grouped by subject, across all papers.</p>
                </div>
                <div v-if="!subjects.data.length" class="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                    No subjects yet.
                </div>
                <ListFilter
                    v-if="subjects.data.length > 6"
                    v-model="subjectSearch"
                    label="Find a subject"
                    :shown="shownSubjects.length"
                    :total="subjects.data.length"
                />
                <p
                    v-if="subjectSearch && !shownSubjects.length"
                    class="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground"
                >
                    No subject matches “{{ subjectSearch }}”.
                </p>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <article v-for="subject in shownSubjects" :key="subject.id" class="rounded-xl border bg-card p-5">
                        <h3 class="font-semibold">{{ subject.name }}</h3>
                        <p class="mt-3 text-sm text-muted-foreground">{{ subject.questions_count }} past paper questions</p>
                        <AnsweredProgress
                            v-if="subject.questions_count"
                            class="mb-3 mt-2"
                            :answered="subjectProgress?.[subject.id]?.answered ?? 0"
                            :total="subject.questions_count"
                        />
                        <div class="flex flex-wrap gap-2">
                            <Button
                                :variant="subjectProgress?.[subject.id]?.open_session ? 'default' : 'outline'"
                                :disabled="form.processing || !subject.questions_count"
                                @click="startSubject(subject.id, subject.questions_count)"
                                >{{ subjectProgress?.[subject.id]?.open_session ? 'Continue' : 'Practise subject' }}</Button
                            >
                            <Button
                                v-if="subjectProgress?.[subject.id]?.open_session"
                                variant="outline"
                                :disabled="form.processing"
                                @click="startSubject(subject.id, subject.questions_count, true)"
                                >Start again</Button
                            >
                            <Button variant="ghost" as-child
                                ><Link :href="`/questions/subjects/${subject.slug}/past-papers`">Open subject</Link></Button
                            >
                        </div>
                    </article>
                </div>
                <SimplePagination :previous="subjects.prev_page_url" :next="subjects.next_page_url" :page="subjects.current_page" />
            </section>

            <section class="space-y-4">
                <div>
                    <h2 class="mw-section-title">Subject sets</h2>
                    <p class="mt-1 text-sm text-muted-foreground">Past paper MCQs collected by subject, without a dated sitting.</p>
                </div>
                <div v-if="!sets.length" class="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                    No subject sets yet.
                </div>
                <ListFilter v-if="sets.length > 4" v-model="setSearch" label="Find a subject set" :shown="shownSets.length" :total="sets.length" />
                <p v-if="setSearch && !shownSets.length" class="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                    Nothing matches “{{ setSearch }}”.
                </p>
                <div class="grid gap-4 md:grid-cols-2">
                    <section v-for="paper in shownSets" :key="paper.id" class="flex overflow-hidden rounded-xl border bg-card shadow-sm">
                        <div class="relative hidden w-36 shrink-0 bg-muted sm:block">
                            <img
                                v-if="paper.image_url"
                                :src="paper.image_url"
                                :alt="paper.title"
                                loading="lazy"
                                class="absolute inset-0 h-full w-full object-cover"
                            />
                            <div v-else class="flex h-full items-center justify-center">
                                <FileClock class="size-10 text-muted-foreground/60" aria-hidden="true" />
                            </div>
                        </div>
                        <div class="flex flex-1 flex-col p-5">
                            <p class="text-xs font-semibold uppercase tracking-wider text-primary">{{ when(paper) || 'Subject set' }}</p>
                            <h3 class="mt-1 text-lg font-semibold">{{ paper.title }}</h3>
                            <p v-if="paper.description" class="mt-2 line-clamp-3 text-sm text-muted-foreground">{{ paper.description }}</p>
                            <p class="mt-2 flex items-center gap-1.5 text-sm text-muted-foreground">
                                <ListChecks class="size-4" aria-hidden="true" />{{ paper.questions_count }} published questions
                            </p>
                            <AnsweredProgress
                                v-if="paper.questions_count"
                                class="mb-4 mt-2"
                                :answered="paperProgress?.[paper.id]?.answered ?? 0"
                                :total="paper.questions_count"
                            />
                            <div class="mt-auto flex flex-wrap gap-2">
                                <Button :disabled="form.processing || !paper.questions_count" @click="start(paper.id, paper.questions_count)"
                                    ><Play class="size-4" aria-hidden="true" />{{
                                        paperProgress?.[paper.id]?.open_session ? 'Continue set' : 'Start set practice'
                                    }}</Button
                                >
                                <Button
                                    v-if="paperProgress?.[paper.id]?.open_session"
                                    variant="outline"
                                    :disabled="form.processing"
                                    @click="start(paper.id, paper.questions_count, true)"
                                    >Start again</Button
                                >
                            </div>
                        </div>
                    </section>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
