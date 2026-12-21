<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import { Construction } from 'lucide-vue-next';
defineProps<{ title: string; href: string }>();
</script>
<template>
    <Head :title="title" />
    <AppLayout :breadcrumbs="[{ title, href }]">
        <div class="mx-auto w-full max-w-7xl p-5 md:p-8 lg:p-10">
            <div class="mw-page-hero">
                <p class="text-xs font-semibold uppercase tracking-widest text-primary">Your learning space</p>
                <h1 class="mw-page-title">{{ title }}</h1>
            </div>
            <div class="mt-8 rounded-xl border border-dashed bg-card px-6 py-16 text-center">
                <Construction class="mx-auto size-9 text-primary" />
                <h2 class="mw-card-title mt-4">Coming soon</h2>
                <p class="mt-2 text-sm text-muted-foreground">This area will be available in a future phase.</p>
            </div>
        </div>
    </AppLayout>
</template>
