<script setup lang="ts">
import AccessBanner from '@/components/AccessBanner.vue';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import ResumePrompt from '@/components/practice/ResumePrompt.vue';
import PurchaseWelcome from '@/components/PurchaseWelcome.vue';
import type { BreadcrumbItemType } from '@/types';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <AccessBanner />
            <slot />
        </AppContent>
        <ResumePrompt />
        <PurchaseWelcome />
    </AppShell>
</template>
