<script setup lang="ts">
import { APP_NAME } from '@/lib/brand';
import { Check, Copy, Gift, MessageCircle } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/**
 * Refer a friend (App\Services\Referrals): the student's own sign-up link. When a friend who
 * signs up with it pays by card, the student gets free days. The friend pays the full price.
 */
const props = defineProps<{ referral: { link: string; days: number; joined: number; rewarded: number } }>();

const copied = ref(false);
const reward = computed(() => (props.referral.days === 30 ? '1 month' : `${props.referral.days} days`));
const message = computed(
    () => `I'm revising for the MRCP with ${APP_NAME}: exam-style MCQs with detailed explanations. Sign up here: ${props.referral.link}`,
);
const whatsapp = computed(() => 'https://wa.me/?text=' + encodeURIComponent(message.value));

async function copy() {
    try {
        await navigator.clipboard.writeText(props.referral.link);
    } catch {
        // Older browsers: select the field so the student can copy it themselves.
        (document.getElementById('referral-link') as HTMLInputElement | null)?.select();
        return;
    }
    copied.value = true;
    setTimeout(() => (copied.value = false), 2000);
}
</script>

<template>
    <section class="mw-card relative overflow-hidden p-5 md:p-6" aria-labelledby="refer-title">
        <span class="brand-rainbow absolute inset-x-0 top-0 h-1" aria-hidden="true" />
        <div class="flex flex-wrap items-start gap-4">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <Gift class="size-5" aria-hidden="true" />
            </span>
            <div class="min-w-0 flex-1">
                <h2 id="refer-title" class="mw-card-title">Invite a friend, get {{ reward }} free</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Share your link. When a friend signs up with it and pays by card, we add {{ referral.days }} free days to your access. One reward
                    for each friend who subscribes.
                </p>
            </div>
        </div>

        <div class="mt-4 flex flex-col gap-2 sm:flex-row">
            <label for="referral-link" class="sr-only">Your invite link</label>
            <input
                id="referral-link"
                :value="referral.link"
                readonly
                class="h-10 min-w-0 flex-1 rounded-md border bg-muted/40 px-3 text-sm"
                @focus="($event.target as HTMLInputElement).select()"
            />
            <button type="button" class="mw-btn mw-btn-primary h-10 gap-2" @click="copy">
                <component :is="copied ? Check : Copy" class="size-4" aria-hidden="true" />{{ copied ? 'Copied' : 'Copy link' }}
            </button>
            <a :href="whatsapp" target="_blank" rel="noopener" class="mw-btn mw-btn-secondary h-10 gap-2">
                <MessageCircle class="size-4" aria-hidden="true" />Share on WhatsApp
            </a>
        </div>

        <p class="mt-3 text-xs text-muted-foreground">
            {{ referral.joined }} {{ referral.joined === 1 ? 'friend has' : 'friends have' }} signed up with your link · {{ referral.rewarded }}
            {{ referral.rewarded === 1 ? 'reward' : 'rewards' }} earned
        </p>
    </section>
</template>
