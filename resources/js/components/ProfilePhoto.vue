<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { useInitials } from '@/composables/useInitials';
import type { SharedData, User } from '@/types';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Camera, LoaderCircle, Trash2 } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';

/**
 * Settings → Profile: the photo shown in the account circle. The server turns it
 * into a centred 256 px square; without a photo the circle shows the initials.
 */
const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user as User);
const { getInitials } = useInitials();

const input = ref<HTMLInputElement | null>(null);
const preview = ref<string | null>(null);
const form = useForm<{ photo: File | null }>({ photo: null });
const removing = ref(false);

function choose(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0];
    if (!file) return;
    clearPreview();
    preview.value = URL.createObjectURL(file);
    form.photo = file;
    form.post(route('profile.photo.update'), {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            form.reset();
            clearPreview();
            if (input.value) input.value.value = '';
        },
    });
}
function remove() {
    removing.value = true;
    router.delete(route('profile.photo.destroy'), { preserveScroll: true, onFinish: () => (removing.value = false) });
}
function clearPreview() {
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = null;
}
onBeforeUnmount(clearPreview);
</script>

<template>
    <div class="space-y-6">
        <HeadingSmall title="Profile photo" description="Shown in the round account icon. JPG, PNG or WebP, up to 4 MB." />
        <div class="flex flex-wrap items-center gap-5">
            <Avatar size="base" class="size-20 shrink-0 ring-2 ring-primary/20">
                <AvatarImage v-if="preview || user.avatar" :src="preview ?? user.avatar ?? ''" :alt="user.name" />
                <AvatarFallback class="bg-primary text-2xl font-semibold text-primary-foreground">{{ getInitials(user.name) }}</AvatarFallback>
            </Avatar>
            <div class="flex flex-wrap items-center gap-2">
                <input
                    ref="input"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="sr-only"
                    aria-label="Choose a profile photo"
                    @change="choose"
                />
                <Button type="button" variant="outline" :disabled="form.processing" @click="input?.click()">
                    <LoaderCircle v-if="form.processing" class="size-4 animate-spin" aria-hidden="true" />
                    <Camera v-else class="size-4" aria-hidden="true" />{{ user.avatar ? 'Change photo' : 'Upload photo' }}
                </Button>
                <Button v-if="user.avatar" type="button" variant="ghost" :disabled="removing || form.processing" @click="remove">
                    <Trash2 class="size-4" aria-hidden="true" />Remove
                </Button>
            </div>
        </div>
        <InputError :message="form.errors.photo" />
    </div>
</template>
