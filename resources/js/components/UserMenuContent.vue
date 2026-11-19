<script setup lang="ts">
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { DropdownMenuGroup, DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator } from '@/components/ui/dropdown-menu';
import { useInitials } from '@/composables/useInitials';
import type { SharedData, User } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { CreditCard, LayoutDashboard, LogOut, Settings } from 'lucide-vue-next';
import { computed } from 'vue';

/** The account menu: who is logged in (name and email in full), then the account links. */
defineProps<{ user: User }>();

const page = usePage<SharedData>();
const staff = computed(() => !!page.props.auth.canManageContent);
const impersonating = computed(() => !!page.props.auth.impersonator);
const { getInitials } = useInitials();
</script>

<template>
    <DropdownMenuLabel class="p-0 font-normal">
        <div class="flex items-center gap-3 rounded-lg bg-muted/50 px-3 py-3">
            <Avatar size="sm" class="size-11 shrink-0 ring-2 ring-primary/20">
                <AvatarImage v-if="user.avatar" :src="user.avatar" :alt="user.name" class="size-full object-cover" />
                <AvatarFallback class="size-full bg-primary text-base font-semibold text-primary-foreground">{{
                    getInitials(user.name)
                }}</AvatarFallback>
            </Avatar>
            <div class="min-w-0 flex-1 leading-snug">
                <p class="break-words text-sm font-semibold text-foreground">{{ user.name }}</p>
                <p class="break-all text-xs text-muted-foreground">{{ user.email }}</p>
            </div>
        </div>
    </DropdownMenuLabel>
    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <DropdownMenuItem :as-child="true">
            <Link class="flex w-full cursor-pointer items-center" :href="route('profile.edit')" as="button">
                <Settings class="mr-2 size-4" aria-hidden="true" />Settings
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem :as-child="true">
            <Link class="flex w-full cursor-pointer items-center" href="/subscription" as="button">
                <CreditCard class="mr-2 size-4" aria-hidden="true" />Subscription
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="staff" :as-child="true">
            <a class="flex w-full cursor-pointer items-center" href="/admin"><LayoutDashboard class="mr-2 size-4" aria-hidden="true" />Admin panel</a>
        </DropdownMenuItem>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <DropdownMenuItem :as-child="true">
        <Link
            class="flex w-full cursor-pointer items-center"
            method="post"
            :href="impersonating ? '/impersonation/stop' : route('logout')"
            as="button"
        >
            <LogOut class="mr-2 size-4" aria-hidden="true" />{{ impersonating ? 'Return to the admin panel' : 'Log out' }}
        </Link>
    </DropdownMenuItem>
</template>
