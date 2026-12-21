<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import ListFilter from '@/components/ListFilter.vue';
import AnsweredProgress from '@/components/practice/AnsweredProgress.vue';
import SimplePagination from '@/components/SimplePagination.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SharedData } from '@/types';
import type { PageSlice } from '@/types/practice';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
const props = defineProps<{
    exam: { id: number; name: string };
    availableQuestions: number;
    categories: PageSlice<{ id: number; name: string; slug: string; questions_count: number }>;
    /** No subscription: only the free demo questions are counted and practised. */
    demoOnly?: boolean;
    maxQuestions?: number;
    /** Per subject id: questions answered so far and the unfinished session to continue. */
    progress?: Record<number, { answered: number; open_session: number | null }>;
}>();
const page = usePage<SharedData>();
// The Main MCQ Bank excludes past paper questions.
const form = useForm<{ count: number; category_id: number | null; source: 'main' }>({ count: 10, category_id: null, source: 'main' });
/**
 * A subject starts with all its MCQs, new ones first; opening it again continues the
 * unfinished session there, unless restart asks for a new one. Mixed practice uses the number above.
 */
function start(category: { id: number; questions_count: number } | null, restart = false) {
    form.category_id = category?.id ?? null;
    form.transform((data) => ({ ...data, count: category ? category.questions_count : data.count, restart })).post('/questions/sessions');
}
const search = ref('');
const shown = computed(() => {
    const words = search.value.toLowerCase().split(/\s+/).filter(Boolean);
    return props.categories.data.filter((category) => words.every((word) => category.name.toLowerCase().includes(word)));
});
/** Answered MCQs over every subject listed, for the bar at the top. */
const totals = computed(() => ({
    answered: props.categories.data.reduce((sum, category) => sum + Math.min(answered(category.id), category.questions_count), 0),
    total: props.categories.data.reduce((sum, category) => sum + category.questions_count, 0),
}));
function answered(id: number): number {
    return props.progress?.[id]?.answered ?? 0;
}
</script>
<template>
    <Head title="Question bank" />
    <AppLayout :breadcrumbs="[{ title: 'Question bank', href: '/questions/bank' }]">
        <div class="mx-auto w-full max-w-7xl space-y-6 p-5 md:p-8 lg:p-10">
            <div class="mw-page-hero">
                <p class="text-sm font-semibold text-primary">{{ exam.name }}</p>
                <h1 class="mw-page-title mt-2">Question bank</h1>
                <p class="mt-3 text-sm text-muted-foreground">
                    {{ availableQuestions.toLocaleString() }} {{ demoOnly ? 'free demo' : 'published main bank' }} questions. Choose a subject or
                    practise across the bank.
                </p>
                <p v-if="demoOnly" class="mt-2 text-sm">
                    You are practising the free demo questions.
                    <Link href="/subscription" class="font-semibold text-primary">Subscribe</Link> to unlock the full bank and every past paper.
                </p>
            </div>
            <div class="flex flex-wrap items-end gap-4 rounded-xl border bg-card p-5">
                <label class="grid gap-2 text-sm font-medium"
                    >Questions per session<input
                        placeholder="e.g. 20"
                        required
                        v-model.number="form.count"
                        type="number"
                        min="1"
                        :max="maxQuestions ?? 100"
                        class="w-36 rounded-md border bg-background px-3 py-2"
                /></label>
                <Button :disabled="form.processing || !availableQuestions" @click="start(null)">Start mixed practice</Button>
                <p class="w-full text-xs text-muted-foreground">
                    For mixed practice. A subject includes every MCQ, those you have not answered first; open it again to continue where you left off.
                </p>
                <InputError :message="form.errors.count || form.errors.category_id" />
            </div>
            <div v-if="!availableQuestions" class="rounded-xl border border-dashed p-8 text-center">
                <h2 class="font-semibold">No published questions yet</h2>
                <p class="mt-2 text-sm text-muted-foreground">Questions will appear after an editor adds and publishes them.</p>
                <a v-if="page.props.auth.canManageContent" href="/admin/questions" class="mt-4 inline-block text-sm font-semibold text-primary"
                    >Manage questions →</a
                >
            </div>
            <div v-if="categories.data.length" class="flex flex-wrap items-end justify-between gap-4">
                <ListFilter v-model="search" label="Find a subject" :shown="shown.length" :total="categories.data.length" />
                <AnsweredProgress v-if="!demoOnly && totals.total" class="w-full max-w-xs" :answered="totals.answered" :total="totals.total" />
            </div>
            <p v-if="search && !shown.length" class="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                No subject matches “{{ search }}”.
            </p>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <section v-for="category in shown" :key="category.id" class="rounded-xl border bg-card p-5">
                    <h2 class="font-semibold">{{ category.name }}</h2>
                    <p class="mt-3 text-sm text-muted-foreground">{{ category.questions_count }} main bank questions</p>
                    <AnsweredProgress
                        v-if="!demoOnly && category.questions_count"
                        class="mb-3 mt-2"
                        :answered="answered(category.id)"
                        :total="category.questions_count"
                    />
                    <p v-else class="mb-3"></p>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            :variant="progress?.[category.id]?.open_session ? 'default' : 'outline'"
                            :disabled="form.processing || !category.questions_count"
                            @click="start(category)"
                            >{{
                                progress?.[category.id]?.open_session
                                    ? 'Continue'
                                    : answered(category.id)
                                      ? 'Practise (new first)'
                                      : 'Practise subject'
                            }}</Button
                        >
                        <Button
                            v-if="progress?.[category.id]?.open_session"
                            variant="outline"
                            :disabled="form.processing"
                            @click="start(category, true)"
                            >Start again</Button
                        >
                        <Button variant="ghost" as-child><Link :href="`/questions/subjects/${category.slug}`">Open subject</Link></Button>
                    </div>
                </section>
            </div>
            <SimplePagination :previous="categories.prev_page_url" :next="categories.next_page_url" :page="categories.current_page" />
        </div>
    </AppLayout>
</template>
