<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle, Monitor, Smartphone } from 'lucide-vue-next';

/**
 * The account is already used on all its devices (App\Services\DeviceGuard): one account is for one
 * person. With the password, one device can be removed to use this one instead.
 */
const props = defineProps<{
    limit: number;
    devices: { id: number; name: string; country: string | null; last_seen: string | null; current: boolean }[];
    removalsLeft: number;
    email: string;
}>();
const form = useForm<{ device: number | null; password: string }>({ device: props.devices[props.devices.length - 1]?.id ?? null, password: '' });
const isPhone = (name: string) => /iPhone|Android|iPad/.test(name);
const seen = (iso: string | null) =>
    iso ? new Date(iso).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : 'Not yet';
const submit = () => form.post(route('devices.limit.update'), { onFinish: () => form.reset('password') });
</script>

<template>
    <AuthLayout
        title="This account is already in use on its devices"
        :description="`An account is for one person and works on up to ${limit} device${limit === 1 ? '' : 's'}, one at a time.`"
    >
        <Head title="Device limit reached" />

        <div class="space-y-5">
            <p class="text-sm text-muted-foreground">
                The account <strong class="text-foreground">{{ email }}</strong> is used on these devices:
            </p>
            <fieldset class="space-y-2">
                <legend class="sr-only">Devices</legend>
                <label
                    v-for="device in devices"
                    :key="device.id"
                    class="flex items-center gap-3 rounded-lg border p-3 transition"
                    :class="form.device === device.id ? 'border-primary bg-primary/5' : 'hover:bg-muted/40'"
                >
                    <input
                        v-model="form.device"
                        type="radio"
                        name="device"
                        :value="device.id"
                        class="size-4 accent-primary"
                        :disabled="removalsLeft < 1"
                    />
                    <component :is="isPhone(device.name) ? Smartphone : Monitor" class="size-5 shrink-0 text-muted-foreground" aria-hidden="true" />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium">{{ device.name }}</span>
                        <span class="block text-xs text-muted-foreground"
                            >Last used {{ seen(device.last_seen) }}{{ device.country ? ' · ' + device.country : '' }}</span
                        >
                    </span>
                </label>
            </fieldset>
            <InputError :message="form.errors.device" />

            <form v-if="removalsLeft > 0" class="space-y-4" @submit.prevent="submit">
                <p class="text-sm text-muted-foreground">
                    Changed phone or computer? Choose the device you no longer use and enter your password to use this one instead. You can do this
                    {{ removalsLeft }} more time{{ removalsLeft === 1 ? '' : 's' }} this month.
                </p>
                <div class="grid gap-2">
                    <Label for="password">Password</Label>
                    <Input id="password" v-model="form.password" type="password" required autocomplete="current-password" />
                    <InputError :message="form.errors.password" />
                </div>
                <Button class="w-full" :disabled="form.processing || form.device === null">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Remove it and use this device
                </Button>
            </form>
            <p v-else class="rounded-lg border border-dashed p-3 text-sm text-muted-foreground">
                You have already changed devices this month. If you got a new phone or computer, contact us and we will reset your devices.
            </p>

            <p class="text-center text-sm text-muted-foreground">
                <Link :href="route('contact')" class="font-medium text-primary hover:underline">Contact us</Link>
                ·
                <Link :href="route('login')" class="font-medium text-primary hover:underline">Back to log in</Link>
            </p>
        </div>
    </AuthLayout>
</template>
