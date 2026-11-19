<script setup lang="ts">
import UserMenuContent from '@/components/UserMenuContent.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useInitials } from '@/composables/useInitials';
import type { SharedData, User } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { ChevronDown } from 'lucide-vue-next';
import { computed } from 'vue';

/** Account menu in the top bar: the avatar, and on wider screens the name and role. */
const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user as User);
const role = computed(() => (page.props.auth.isAdmin ? 'Admin' : page.props.auth.canManageContent ? 'Staff' : 'Student'));
const { getInitials } = useInitials();
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <button
                type="button"
                class="flex max-w-[15rem] items-center gap-2.5 rounded-full border border-transparent py-1 pl-1 pr-1 transition-colors hover:border-border hover:bg-muted/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring data-[state=open]:border-border data-[state=open]:bg-muted/60 md:pr-3"
                :aria-label="'Account menu for ' + user.name"
                :title="user.name + ' · ' + user.email"
            >
                <Avatar size="sm" class="size-9 shrink-0 ring-2 ring-primary/20">
                    <AvatarImage v-if="user.avatar" :src="user.avatar" :alt="user.name" class="size-full object-cover" />
                    <AvatarFallback class="size-full bg-primary text-sm font-semibold text-primary-foreground">{{
                        getInitials(user.name)
                    }}</AvatarFallback>
                </Avatar>
                <span class="hidden min-w-0 flex-col text-left leading-tight md:flex">
                    <span class="truncate text-sm font-semibold text-foreground">{{ user.name }}</span>
                    <span class="truncate text-xs text-muted-foreground">{{ role }}</span>
                </span>
                <ChevronDown class="hidden size-4 shrink-0 text-muted-foreground md:block" aria-hidden="true" />
            </button>
        </DropdownMenuTrigger>
        <DropdownMenuContent class="w-72 max-w-[calc(100vw-1.5rem)] rounded-xl p-1.5" align="end" :side-offset="8">
            <UserMenuContent :user="user" />
        </DropdownMenuContent>
    </DropdownMenu>
</template>
