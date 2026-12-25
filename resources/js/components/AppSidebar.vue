<script setup lang="ts">
import ExamSwitcher from '@/components/ExamSwitcher.vue';
import NavFlyout from '@/components/NavFlyout.vue';
import NavSubjects from '@/components/NavSubjects.vue';
import NavSubTree from '@/components/NavSubTree.vue';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import { DropdownMenu, DropdownMenuContent, DropdownMenuLabel, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import {
    Sidebar,
    SidebarContent,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useNavActive } from '@/composables/useNavActive';
import { ACTIVE_CLASS } from '@/lib/nav-classes';
import { navIcon } from '@/lib/nav-icons';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronRight, Lock, MessageCircle, Smartphone } from 'lucide-vue-next';
import { computed, nextTick, onMounted, watch } from 'vue';

/**
 * Student sidebar: the logo row (the same height as the top bar, so their
 * bottom borders line up), the exam switcher and the navigation. Appearance,
 * search, notifications and the user menu live in the top bar. It opens and
 * closes only from the top bar's menu button (like the admin panel); there is
 * no rail on its edge, which used to sit over the menu's scrollbar.
 */
const page = usePage<SharedData>();
const { state, isMobile, setOpenMobile } = useSidebar();
const { isActive, containsActive } = useNavActive();

const navigation = computed(() => page.props.navigation ?? []);
const community = computed(() =>
    [
        { title: 'WhatsApp group', href: page.props.links?.whatsapp ?? null, icon: MessageCircle },
        { title: 'Android app', href: page.props.links?.play_store ?? null, icon: Smartphone },
    ].filter((link): link is { title: string; href: string; icon: typeof MessageCircle } => !!link.href),
);
// Icon-only mode (desktop). On mobile the sheet always shows the full labels.
const collapsed = computed(() => state.value === 'collapsed' && !isMobile.value);
const closeMobile = () => setOpenMobile(false);

/**
 * The menu scrolls on its own (a long subject list); the open page's link is
 * scrolled into view, so subject 16 is not hidden below the fold after a click.
 */
function showActiveLink() {
    nextTick(() => {
        const link = document.querySelector('[data-sidebar=content] [aria-current=page]');
        link?.scrollIntoView({ block: 'nearest' });
    });
}
onMounted(() => setTimeout(showActiveLink, 250));
watch(
    () => page.url,
    () => setTimeout(showActiveLink, 250),
);
</script>

<template>
    <Sidebar collapsible="icon">
        <!-- The logo row is as tall as the navbar's first row (56px); like a business app it has no line under it, and the menu starts a little below. -->
        <SidebarHeader
            class="relative z-10 h-20 shrink-0 flex-row items-center justify-start bg-sidebar p-0 group-data-[collapsible=icon]:justify-center"
        >
            <!-- The logo's left edge lines up with the menu icons below it (--mw-menu-icon-x, app.css). -->
            <Link
                href="/dashboard"
                class="mw-sidebar-logo flex h-full items-center group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:px-0"
                aria-label="MRCP World dashboard"
            >
                <!-- Full logo when expanded; the small mark alone when the sidebar is icon-only. -->
                <img
                    src="/brand/mrcp-world-logo.trim.png"
                    alt="MRCP World MCQ Bank"
                    class="h-16 w-auto object-contain group-data-[collapsible=icon]:hidden dark:hidden"
                />
                <!-- Dark mode: the same logo with the word "World" in a light colour. -->
                <img
                    src="/brand/mrcp-world-logo.dark.png"
                    alt="MRCP World MCQ Bank"
                    class="hidden h-16 w-auto object-contain group-data-[collapsible=icon]:!hidden dark:block"
                />
                <img src="/brand/mrcp-world-mark.trim.png" alt="" class="hidden size-9 object-contain group-data-[collapsible=icon]:block" />
            </Link>
        </SidebarHeader>

        <SidebarContent class="mw-sidebar-scroll gap-0 px-3 pb-4 pt-4 group-data-[collapsible=icon]:px-2">
            <div class="mb-2 border-b border-sidebar-border pb-2">
                <ExamSwitcher />
            </div>
            <SidebarMenu>
                <template v-for="(item, index) in navigation" :key="item.title + '-' + index">
                    <!-- A section heading, for example "More". -->
                    <li v-if="item.section" class="list-none">
                        <SidebarGroupLabel class="mt-3 px-2 text-[10px] uppercase tracking-wider">{{ item.section }}</SidebarGroupLabel>
                    </li>

                    <!-- A plain link. -->
                    <SidebarMenuItem v-else-if="!item.children?.length">
                        <SidebarMenuButton as-child :is-active="isActive(item)" :tooltip="item.title" :class="ACTIVE_CLASS">
                            <Link :href="item.href ?? '/dashboard'" :aria-current="isActive(item) ? 'page' : undefined" @click="closeMobile">
                                <component :is="navIcon(item.icon)" v-if="navIcon(item.icon)" class="mw-nav-icon" />
                                <span class="group-data-[collapsible=icon]:hidden">{{ item.title }}</span>
                                <Lock
                                    v-if="item.locked"
                                    class="ml-auto size-3.5 text-muted-foreground group-data-[collapsible=icon]:hidden"
                                    aria-label="Needs a subscription"
                                />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>

                    <!-- A group: a dropdown with sub-menus when icon-only, otherwise an expanding list. -->
                    <SidebarMenuItem v-else>
                        <DropdownMenu v-if="collapsed">
                            <DropdownMenuTrigger as-child>
                                <SidebarMenuButton :is-active="containsActive(item)" :tooltip="item.title" :class="ACTIVE_CLASS">
                                    <component :is="navIcon(item.icon)" v-if="navIcon(item.icon)" class="mw-nav-icon" />
                                    <span class="group-data-[collapsible=icon]:hidden">{{ item.title }}</span>
                                </SidebarMenuButton>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent side="right" align="start" class="min-w-56">
                                <DropdownMenuLabel>{{ item.title }}</DropdownMenuLabel>
                                <NavFlyout :nodes="item.children ?? []" />
                            </DropdownMenuContent>
                        </DropdownMenu>

                        <Collapsible v-else v-slot="{ open }" :default-open="containsActive(item)">
                            <CollapsibleTrigger as-child>
                                <SidebarMenuButton :is-active="containsActive(item)" :class="ACTIVE_CLASS">
                                    <component :is="navIcon(item.icon)" v-if="navIcon(item.icon)" class="mw-nav-icon" />
                                    <span class="group-data-[collapsible=icon]:hidden">{{ item.title }}</span>
                                    <ChevronRight
                                        class="mw-nav-chevron ml-auto size-4 group-data-[collapsible=icon]:hidden"
                                        :class="{ 'is-open': open }"
                                        aria-hidden="true"
                                    />
                                </SidebarMenuButton>
                            </CollapsibleTrigger>
                            <CollapsibleContent>
                                <!-- An open group is a light card under its title (app.css .mw-nav-card). -->
                                <div class="mw-nav-card">
                                    <NavSubjects v-if="item.subjects" :nodes="item.children ?? []" />
                                    <NavSubTree v-else :nodes="item.children ?? []" />
                                </div>
                            </CollapsibleContent>
                        </Collapsible>
                    </SidebarMenuItem>
                </template>
            </SidebarMenu>

            <SidebarMenu v-if="community.length" class="mt-3 border-t border-sidebar-border pt-3">
                <SidebarMenuItem v-for="link in community" :key="link.title">
                    <SidebarMenuButton as-child :tooltip="link.title">
                        <a :href="link.href" target="_blank" rel="noopener noreferrer" @click="closeMobile"
                            ><component :is="link.icon" /><span class="group-data-[collapsible=icon]:hidden">{{ link.title }}</span></a
                        >
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarContent>
    </Sidebar>
</template>
