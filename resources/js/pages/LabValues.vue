<script setup lang="ts">
import LabValuesBrowser, { type LabGroup } from '@/components/practice/LabValuesBrowser.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import { FlaskConical } from 'lucide-vue-next';

/** The normal lab values as a page, for revision (the MCQ screens open the same list in a pop-up). From the database. */
defineProps<{ groups: LabGroup[]; note: string }>();
</script>

<template>
    <Head title="Lab values" />
    <AppLayout :breadcrumbs="[{ title: 'Lab values', href: '/lab-values' }]">
        <div class="mx-auto flex w-full max-w-7xl flex-col p-5 md:p-8 lg:p-10">
            <div class="mw-page-hero mb-6 flex items-start gap-4">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                    <FlaskConical class="size-6" aria-hidden="true" />
                </span>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-primary">Revision</p>
                    <h1 class="mw-page-title">Normal lab values</h1>
                    <p class="mt-2 max-w-2xl text-sm text-muted-foreground">
                        Adult reference ranges by group. On a question screen, press <kbd class="mw-kbd">L</kbd> to open them beside the question.
                    </p>
                </div>
            </div>
            <LabValuesBrowser :groups="groups" :note="note" columns />
        </div>
    </AppLayout>
</template>
