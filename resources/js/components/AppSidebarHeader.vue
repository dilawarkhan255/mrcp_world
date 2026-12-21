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
import { Home, Shield } from 'lucide-vue-next';
import { computed } from 'vue';

/**
 * Top bar of the student app: sidebar toggle and the page's name (the breadcrumb trail from xl) on the left;
 * the Admin panel button (staff only), search, notifications and Day/Dark in one pill, and the account menu on the
 * right. Its height matches the sidebar's logo row, so their bottom borders line up; the look is in .mw-topbar.
 */
const props = defineProps<{
    breadcrumbs?: BreadcrumbItemType[];
}>();
const page = usePage<SharedData>();
const current = computed(() => props.breadcrumbs?.at(-1)?.title ?? '');
</script>

<template>
    <header class="mw-topbar sticky top-0 z-30 flex h-20 shrink-0 items-center gap-2 px-3 sm:gap-3 sm:px-4 md:px-6">
        <SidebarToggle />
        <!-- Below xl the bar shows only the page's name; from xl the whole trail. -->
        <p v-if="current" class="min-w-0 flex-1 truncate text-[15px] font-semibold tracking-tight xl:hidden" :title="current">{{ current }}</p>
        <!-- The breadcrumbs take the space left and cut a long subject name ("…"), so the bar never gets wider than the screen. -->
        <nav v-if="breadcrumbs && breadcrumbs.length > 0" aria-label="Breadcrumb" class="hidden min-w-0 flex-1 overflow-hidden xl:block">
            <Breadcrumb>
                <BreadcrumbList class="flex-nowrap">
                    <BreadcrumbItem class="shrink-0">
                        <BreadcrumbLink href="/dashboard" class="inline-flex items-center" aria-label="Dashboard"
                            ><Home class="size-4" aria-hidden="true"
                        /></BreadcrumbLink>
                    </BreadcrumbItem>
                    <BreadcrumbSeparator />
                    <template v-for="(item, index) in breadcrumbs" :key="index">
                        <BreadcrumbItem :class="index === breadcrumbs.length - 1 ? 'min-w-0' : 'shrink-0 whitespace-nowrap'">
                            <BreadcrumbPage
                                v-if="index === breadcrumbs.length - 1"
                                class="block truncate rounded-full bg-primary/[0.07] px-2.5 py-0.5 font-semibold text-primary"
                                :title="item.title"
                                >{{ item.title }}</BreadcrumbPage
                            >
                            <BreadcrumbLink v-else :href="item.href">{{ item.title }}</BreadcrumbLink>
                        </BreadcrumbItem>
                        <BreadcrumbSeparator v-if="index !== breadcrumbs.length - 1" />
                    </template>
                </BreadcrumbList>
            </Breadcrumb>
        </nav>
        <div class="ml-auto flex shrink-0 items-center gap-1.5 sm:gap-2.5">
            <!-- Staff reach the admin panel from every page; the label shows from sm (icon only below, and on lg where the sidebar takes room). -->
            <Button v-if="page.props.auth.canManageContent" as-child variant="outline" class="h-9 gap-2 rounded-full px-3">
                <a href="/admin" title="Open the admin panel" aria-label="Admin panel"
                    ><Shield class="size-4" aria-hidden="true" /><span class="hidden sm:inline lg:hidden xl:inline">Admin panel</span></a
                >
            </Button>
            <GlobalSearch />
            <!-- Notifications and Day/Dark sit together in one quiet pill. -->
            <div class="mw-topbar-tools flex items-center gap-0.5 rounded-full border bg-card p-0.5 shadow-sm">
                <NotificationBell />
                <ThemeToggle />
            </div>
            <span class="hidden h-8 w-px bg-border sm:block" aria-hidden="true" />
            <TopbarUser />
        </div>
    </header>
</template>
