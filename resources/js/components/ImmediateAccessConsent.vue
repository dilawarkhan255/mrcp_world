<script setup lang="ts">
import InputError from '@/components/InputError.vue';

/**
 * The consent a student gives before paying: access starts straight away and the
 * 14-day right to cancel ends once it does (UK rules for digital content). The
 * server checks it too (App\Support\ImmediateAccessConsent).
 */
const accepted = defineModel<boolean>({ required: true });
defineProps<{ error?: string }>();
</script>
<template>
    <div class="grid gap-1.5">
        <label class="flex items-start gap-2.5 text-xs leading-relaxed">
            <input v-model="accepted" type="checkbox" name="immediate_access" class="mt-0.5 size-4 shrink-0 accent-primary" />
            <span>
                I want my access to start straight away. I understand that once it starts I lose my 14-day right to cancel, as explained in the
                <a href="/refund-policy" target="_blank" class="font-medium underline underline-offset-2 hover:text-foreground">Refund policy</a>.
            </span>
        </label>
        <InputError :message="error" />
    </div>
</template>
