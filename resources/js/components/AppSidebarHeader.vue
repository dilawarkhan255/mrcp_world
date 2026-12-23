<script setup lang="ts">
import GlobalSearch from '@/components/GlobalSearch.vue';
import NotificationBell from '@/components/NotificationBell.vue';
import SidebarToggle from '@/components/SidebarToggle.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import TopbarUser from '@/components/TopbarUser.vue';
import type { BreadcrumbItemType, SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Home, UserCog } from 'lucide-vue-next';
import { computed } from 'vue';

/**
 * Top bar of the student app, in two rows.
 * Row 1, cells split by thin lines: the menu button; the search across the free width (an icon on phones);
 * the Admin panel link (person icon + small "Admin", staff only), notifications, Day/Dark; the account menu. Its height matches the
 * sidebar's logo row, so their bottom borders line up.
 * Row 2: Back, Home and the breadcrumb trail with tall chevrons; the current page in the primary colour.
 * The look is in .mw-topbar (app.css).
 */
const props = defineProps<{
    breadcrumbs?: BreadcrumbItemType[];
}>();
const page = usePage<SharedData>();
const trail = computed(() => (props.breadcrumbs ?? []).filter((item) => item.href !== '/dashboard'));

function back() {
    if (window.history.length > 1) {
        window.history.back();
    } else {
        router.visit('/dashboard');
    }
}
</script>

<template>
    <header class="mw-topbar sticky top-0 z-30 shrink-0">
        <div class="flex h-14 items-stretch">
            <div class="mw-topbar-cell border-r px-2 md:px-3">
                <SidebarToggle />
            </div>
            <!-- Search takes the free width; on phones it is an icon that opens a box under the bar. -->
            <div class="mw-topbar-search flex min-w-0 flex-1 items-center px-3 md:px-0">
                <GlobalSearch />
            </div>
            <a
                v-if="page.props.auth.canManageContent"
                href="/admin"
                class="mw-topbar-cell mw-topbar-icon mw-topbar-admin"
                title="Open the admin panel"
            >
                <UserCog class="size-5" aria-hidden="true" /><span class="mw-topbar-admin-label">Admin</span>
            </a>
            <div class="mw-topbar-cell mw-topbar-icon"><NotificationBell /></div>
            <div class="mw-topbar-cell mw-topbar-icon"><ThemeToggle /></div>
            <div class="mw-topbar-cell mw-topbar-user border-l px-2 sm:px-4">
                <TopbarUser />
            </div>
        </div>
        <!-- The breadcrumbs take the space left and cut a long subject name ("…"), so the bar never gets wider than the screen. -->
        <nav class="mw-subbar flex h-9 min-w-0 items-stretch border-t text-sm" aria-label="Breadcrumb">
            <button v-if="trail.length" type="button" class="mw-subbar-back shrink-0 border-r" @click="back">
                <ArrowLeft class="size-4" aria-hidden="true" />Back
            </button>
            <ol class="flex min-w-0 flex-1 items-stretch">
                <li class="flex shrink-0 items-stretch">
                    <Link href="/dashboard" class="mw-subbar-link" :class="{ 'is-current': !trail.length }" aria-label="Dashboard">
                        <Home class="size-4" aria-hidden="true" /><span v-if="!trail.length" class="ml-2">Dashboard</span>
                    </Link>
                </li>
                <li
                    v-for="(item, index) in trail"
                    :key="index"
                    class="items-stretch"
                    :class="index === trail.length - 1 ? 'flex min-w-0' : 'hidden shrink-0 whitespace-nowrap sm:flex'"
                >
                    <svg class="mw-subbar-chevron" viewBox="0 0 12 40" preserveAspectRatio="none" aria-hidden="true">
                        <path d="M1 0 L11 20 L1 40" />
                    </svg>
                    <span v-if="index === trail.length - 1" class="mw-subbar-link is-current min-w-0" aria-current="page" :title="item.title"
                        ><span class="block truncate">{{ item.title }}</span></span
                    >
                    <Link v-else :href="item.href" class="mw-subbar-link">{{ item.title }}</Link>
                </li>
            </ol>
        </nav>
    </header>
</template>
