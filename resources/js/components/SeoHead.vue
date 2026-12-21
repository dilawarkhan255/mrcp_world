<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * The title and description of a public page, the same ones the server writes into the first HTML
 * (App\\Support\\Seo, shared prop `seo`). Google reads pages after their JavaScript, so a shorter Vue
 * title would replace the one written for search. `head-key` replaces the server's description
 * instead of adding a second one.
 */
const props = defineProps<{ fallback?: string }>();
const page = usePage<{ seo?: { title: string; description: string } }>();
const title = computed(() => page.props.seo?.title ?? props.fallback ?? '');
</script>

<template>
    <Head :title="title">
        <meta v-if="page.props.seo" head-key="description" name="description" :content="page.props.seo.description" />
    </Head>
</template>
