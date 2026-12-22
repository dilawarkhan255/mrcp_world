<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { Monitor, Smartphone } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** Settings → Devices: the browsers this account is used on (App\Services\DeviceGuard). */
defineProps<{
    enabled: boolean;
    limit: number;
    devices: { id: number; name: string; country: string | null; last_seen: string | null; added: string | null; current: boolean }[];
    removalsLeft: number;
}>();
const page = usePage<{ errors: Record<string, string>; flash?: { status?: string | null } }>();
const status = computed(() => page.props.flash?.status);
const removing = ref<number | null>(null);
const breadcrumbItems: BreadcrumbItem[] = [{ title: 'Devices', href: '/settings/devices' }];
const isPhone = (name: string) => /iPhone|Android|iPad/.test(name);
const day = (iso: string | null) => (iso ? new Date(iso).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : '—');

function remove(id: number, name: string) {
    if (!window.confirm(`Remove ${name}? It will be signed out and this counts as one of your device changes this month.`)) return;
    removing.value = id;
    router.delete(`/settings/devices/${id}`, { preserveScroll: true, onFinish: () => (removing.value = null) });
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Devices" />

        <SettingsLayout>
            <div class="space-y-6">
                <HeadingSmall
                    title="Your devices"
                    :description="
                        enabled
                            ? `An account is for one person. It works on up to ${limit} device${limit === 1 ? '' : 's'}, one at a time.`
                            : 'Staff accounts have no device limit.'
                    "
                />

                <ul v-if="devices.length" class="divide-y rounded-lg border">
                    <li v-for="device in devices" :key="device.id" class="flex items-center gap-3 p-4">
                        <component
                            :is="isPhone(device.name) ? Smartphone : Monitor"
                            class="size-5 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <div class="min-w-0 flex-1">
                            <p class="flex items-center gap-2 text-sm font-medium">
                                <span class="truncate">{{ device.name }}</span>
                                <span v-if="device.current" class="rounded-full bg-primary/10 px-2 py-0.5 text-[11px] font-semibold text-primary"
                                    >This device</span
                                >
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Added {{ day(device.added) }} · last used {{ day(device.last_seen)
                                }}{{ device.country ? ' · ' + device.country : '' }}
                            </p>
                        </div>
                        <button
                            v-if="!device.current"
                            type="button"
                            class="rounded-md border px-3 py-1.5 text-sm font-medium transition hover:bg-muted disabled:opacity-50"
                            :disabled="removalsLeft < 1 || removing === device.id"
                            @click="remove(device.id, device.name)"
                        >
                            Remove
                        </button>
                    </li>
                </ul>
                <p v-else class="text-sm text-muted-foreground">No devices yet.</p>

                <InputError :message="page.props.errors?.device" />
                <p v-if="status" class="text-sm text-muted-foreground">{{ status }}</p>
                <p v-if="enabled" class="text-xs text-muted-foreground">
                    Got a new phone or computer? Remove the old one here. You can remove {{ removalsLeft }} more device{{
                        removalsLeft === 1 ? '' : 's'
                    }}
                    this month; after that, contact us and we will help.
                </p>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
