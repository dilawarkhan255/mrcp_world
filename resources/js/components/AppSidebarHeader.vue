<script setup lang="ts">
import GlobalSearch from '@/components/GlobalSearch.vue';
import NotificationBell from '@/components/NotificationBell.vue';
import SidebarToggle from '@/components/SidebarToggle.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import TopbarUser from '@/components/TopbarUser.vue';
import { Breadcrumb, BreadcrumbItem, BreadcrumbLink, BreadcrumbList, BreadcrumbPage, BreadcrumbSeparator } from '@/components/ui/breadcrumb';
import { Button } from '@/components/ui/button';
import type { BreadcrumbItemType, SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { Shield } from 'lucide-vue-next';

/**
 * Top bar of the student app: sidebar toggle and breadcrumbs on the left;
 * the Admin panel button (staff only), search, notifications, Day/Dark and the account menu on the right. Its
 * height matches the sidebar's logo row, so their bottom borders line up.
 */
defineProps<{
    breadcrumbs?: BreadcrumbItemType[];
}>();
const page = usePage<SharedData>();
</script>

<template>
    <header
        class="sticky top-0 z-30 flex h-20 shrink-0 items-center gap-2 border-b border-sidebar-border bg-background/90 px-3 backdrop-blur sm:gap-3 sm:px-4 md:px-6"
    >
        <SidebarToggle />
        <!-- The breadcrumbs take the space left and cut a long subject name ("…"), so the bar never gets wider than the screen. -->
        <nav v-if="breadcrumbs && breadcrumbs.length > 0" aria-label="Breadcrumb" class="hidden min-w-0 flex-1 overflow-hidden xl:block">
            <Breadcrumb>
                <BreadcrumbList class="flex-nowrap">
                    <template v-for="(item, index) in breadcrumbs" :key="index">
                        <BreadcrumbItem :class="index === breadcrumbs.length - 1 ? 'min-w-0' : 'shrink-0 whitespace-nowrap'">
                            <BreadcrumbPage v-if="index === breadcrumbs.length - 1" class="block truncate" :title="item.title">{{
                                item.title
                            }}</BreadcrumbPage>
                            <BreadcrumbLink v-else :href="item.href">{{ item.title }}</BreadcrumbLink>
                        </BreadcrumbItem>
                        <BreadcrumbSeparator v-if="index !== breadcrumbs.length - 1" />
                    </template>
                </BreadcrumbList>
            </Breadcrumb>
        </nav>
        <div class="ml-auto flex shrink-0 items-center gap-1 sm:gap-2">
            <!-- Staff reach the admin panel from every page; the label shows from sm (icon only below, and on lg where the sidebar takes room). -->
            <Button v-if="page.props.auth.canManageContent" as-child variant="outline" class="h-9 gap-2 px-3">
                <a href="/admin" title="Open the admin panel" aria-label="Admin panel"
                    ><Shield class="size-4" aria-hidden="true" /><span class="hidden sm:inline lg:hidden xl:inline">Admin panel</span></a
                >
            </Button>
            <GlobalSearch />
            <NotificationBell />
            <ThemeToggle />
            <TopbarUser />
        </div>
    </header>
</template>
