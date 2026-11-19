<script setup lang="ts">
// Expanded sidebar tree below a top-level item. Nodes with children open and close in place.
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import { SidebarMenuSub, SidebarMenuSubButton, SidebarMenuSubItem, useSidebar } from '@/components/ui/sidebar';
import { useNavActive } from '@/composables/useNavActive';
import { ACTIVE_CLASS } from '@/lib/nav-classes';
import { navIcon } from '@/lib/nav-icons';
import type { NavNode } from '@/types';
import { Link } from '@inertiajs/vue3';
import { Lock, Minus, Plus } from 'lucide-vue-next';

withDefaults(defineProps<{ nodes: NavNode[]; nested?: boolean }>(), { nested: false });

const { setOpenMobile } = useSidebar();
const { isActive, containsActive } = useNavActive();
const closeMobile = () => setOpenMobile(false);

// Long titles wrap onto a second line instead of being cut off; the row grows to fit.
const ROW = 'h-auto min-h-7 py-1.5';
const LABEL = 'min-w-0 flex-1 !whitespace-normal break-words leading-snug';
</script>
<template>
    <!-- Deeper levels indent less, so their titles keep room to show. -->
    <SidebarMenuSub :class="nested ? 'mx-1.5 px-1.5' : ''">
        <template v-for="node in nodes" :key="node.title + (node.href ?? '')">
            <SidebarMenuSubItem v-if="!node.children?.length">
                <SidebarMenuSubButton as-child :is-active="isActive(node)" :class="[ACTIVE_CLASS, ROW]">
                    <Link
                        :href="node.href ?? '/dashboard'"
                        :aria-current="isActive(node) ? 'page' : undefined"
                        :title="node.title"
                        @click="closeMobile"
                    >
                        <component :is="navIcon(node.icon)" v-if="navIcon(node.icon)" class="size-3.5 shrink-0" aria-hidden="true" />
                        <span :class="LABEL">{{ node.title }}</span>
                        <Lock v-if="node.locked" class="ml-auto size-3 shrink-0 text-muted-foreground" aria-label="Needs a subscription" />
                    </Link>
                </SidebarMenuSubButton>
            </SidebarMenuSubItem>
            <SidebarMenuSubItem v-else>
                <Collapsible v-slot="{ open }" :default-open="containsActive(node)">
                    <CollapsibleTrigger as-child>
                        <SidebarMenuSubButton
                            as="button"
                            class="w-full cursor-pointer text-left"
                            :class="[ROW, containsActive(node) ? 'font-semibold' : '']"
                            :title="node.title"
                        >
                            <component :is="navIcon(node.icon)" v-if="navIcon(node.icon)" class="size-3.5 shrink-0" aria-hidden="true" />
                            <span :class="LABEL">{{ node.title }}</span>
                            <Minus v-if="open" class="ml-auto size-3.5 shrink-0" />
                            <Plus v-else class="ml-auto size-3.5 shrink-0" />
                        </SidebarMenuSubButton>
                    </CollapsibleTrigger>
                    <CollapsibleContent>
                        <NavSubTree :nodes="node.children ?? []" nested />
                    </CollapsibleContent>
                </Collapsible>
            </SidebarMenuSubItem>
        </template>
    </SidebarMenuSub>
</template>
