<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { BookOpen, ChevronRight } from 'lucide-vue-next';

defineProps<{
    exam: { id: number; name: string };
    subjects: { name: string; chapters: { id: number; title: string; slug: string; summary: string | null }[] }[];
}>();
</script>
<template>
    <Head title="Textbook" />
    <AppLayout :breadcrumbs="[{ title: 'Textbook', href: '/textbooks' }]">
        <div class="mx-auto w-full max-w-7xl space-y-8 p-5 md:p-8 lg:p-10">
            <div class="mw-page-hero">
                <p class="text-sm font-semibold text-primary">{{ exam.name }}</p>
                <h1 class="mw-page-title mt-2">Extended textbook</h1>
                <p class="mt-2 text-sm text-muted-foreground">Chapters by subject, with tables, images and key points.</p>
            </div>
            <div v-if="!subjects.length" class="flex flex-col items-center gap-3 rounded-xl border border-dashed p-12 text-center">
                <BookOpen class="size-8 text-primary" aria-hidden="true" />
                <p class="text-sm text-muted-foreground">No chapters have been published for this exam yet.</p>
            </div>
            <section v-for="subject in subjects" :key="subject.name" class="space-y-3">
                <h2 class="mw-card-title flex items-center gap-2">
                    <span class="mw-logo-bar h-5 w-1 rounded-full" aria-hidden="true" />{{ subject.name }}
                </h2>
                <ul class="grid gap-3 sm:grid-cols-2">
                    <li v-for="chapter in subject.chapters" :key="chapter.id">
                        <Link
                            :href="'/textbooks/' + chapter.slug"
                            class="mw-logo-left group flex h-full items-start justify-between gap-3 rounded-xl border bg-card p-4 transition hover:-translate-y-0.5 hover:shadow-md"
                        >
                            <span>
                                <span class="block font-medium">{{ chapter.title }}</span>
                                <span v-if="chapter.summary" class="mt-1 line-clamp-2 block text-sm text-muted-foreground">{{
                                    chapter.summary
                                }}</span>
                            </span>
                            <ChevronRight
                                class="mt-0.5 size-4 shrink-0 text-primary opacity-60 transition group-hover:opacity-100"
                                aria-hidden="true"
                            />
                        </Link>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
