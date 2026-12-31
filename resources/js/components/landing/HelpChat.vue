<script setup lang="ts">
import { APP_NAME } from '@/lib/brand';
import { postJson } from '@/lib/post-json';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { LifeBuoy, Loader2, MessageCircleQuestion, Send, X } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

/**
 * The one help button of the public pages (audit 2026-12-31: "Ask us" and WhatsApp merged), in the
 * bottom-right corner. It opens a small menu with both ways to get help: the help chat, where Claude
 * answers questions about the site from its own facts (App\Services\HelpChat, when switched on), and
 * WhatsApp (links.whatsapp_chat, when set). The chat is kept in this browser tab between pages.
 */
const props = withDefaults(defineProps<{ chat?: boolean }>(), { chat: true });
interface Turn {
    role: 'user' | 'assistant';
    /** The visitor's text, or the reply as safe HTML from the server. */
    text: string;
}

const STORE_KEY = 'mw-help-chat';
const page = usePage<SharedData>();
const whatsapp = computed(() => page.props.links?.whatsapp_chat ?? null);

const open = ref(false);
/** The small menu with the two ways to get help. */
const menu = ref(false);
function toggle() {
    if (open.value) {
        open.value = false;
        return;
    }
    menu.value = !menu.value;
}
function openChat() {
    menu.value = false;
    open.value = true;
}
function onKey(event: KeyboardEvent) {
    if (event.key === 'Escape') {
        menu.value = false;
        open.value = false;
    }
}
onMounted(() => window.addEventListener('keydown', onKey));
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
const token = ref<string | null>(null);
const turns = ref<Turn[]>([]);
const message = ref('');
const loading = ref(false);
const error = ref<string | null>(null);
const scroller = ref<HTMLElement | null>(null);
const input = ref<HTMLInputElement | null>(null);

const suggestions = ['How much does it cost?', 'How do I buy a Qbank?', 'Can I try it free first?', 'What is in MRCP Part 1?'];

onMounted(() => {
    try {
        const saved = JSON.parse(sessionStorage.getItem(STORE_KEY) ?? '{}') as { token?: string; turns?: Turn[]; open?: boolean };
        token.value = saved.token ?? null;
        turns.value = Array.isArray(saved.turns) ? saved.turns.slice(-30) : [];
        open.value = props.chat && !!saved.open;
    } catch {
        // Storage can be blocked: the chat still works for this page.
    }
});
watch(
    [token, turns, open],
    () => {
        try {
            sessionStorage.setItem(STORE_KEY, JSON.stringify({ token: token.value, turns: turns.value.slice(-30), open: open.value }));
        } catch {
            // Ignore: nothing to keep.
        }
    },
    { deep: true },
);

async function scrollDown() {
    await nextTick();
    scroller.value?.scrollTo({ top: scroller.value.scrollHeight, behavior: 'smooth' });
}
watch(open, async (value) => {
    if (!value) return;
    await scrollDown();
    input.value?.focus();
});

async function send(text?: string) {
    const value = (text ?? message.value).trim();
    if (loading.value || value.length < 2) return;
    error.value = null;
    turns.value.push({ role: 'user', text: value });
    message.value = '';
    loading.value = true;
    await scrollDown();
    try {
        const { ok, data } = await postJson<{ token?: string; html?: string; error?: string; message?: string }>('/help-chat', {
            message: value,
            token: token.value,
            page: window.location.pathname,
        });
        if (ok && data.html) {
            token.value = data.token ?? token.value;
            turns.value.push({ role: 'assistant', text: data.html });
        } else {
            error.value = data.error ?? data.message ?? 'The chat could not answer right now. Please try again.';
        }
    } catch {
        error.value = 'The chat could not be reached. Please check your connection and try again.';
    } finally {
        loading.value = false;
        await scrollDown();
    }
}

function restart() {
    token.value = null;
    turns.value = [];
    error.value = null;
}
</script>

<template>
    <div class="mw-help-chat fixed bottom-4 right-4 z-40 md:bottom-6 md:right-6 print:hidden">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-y-3 opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="translate-y-3 opacity-0"
        >
            <section
                v-if="open"
                class="absolute bottom-16 right-0 flex h-[min(560px,calc(100vh-7rem))] w-[min(380px,calc(100vw-2.5rem))] flex-col overflow-hidden rounded-2xl border bg-card text-card-foreground shadow-2xl"
                role="dialog"
                aria-label="Help chat"
            >
                <header class="relative flex items-center gap-3 border-b px-4 py-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                        <MessageCircleQuestion class="size-5" aria-hidden="true" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold leading-tight">Ask {{ APP_NAME }}</p>
                        <p class="text-xs text-muted-foreground">Plans, buying, the free demo and more</p>
                    </div>
                    <button
                        v-if="turns.length"
                        type="button"
                        class="rounded-md px-2 py-1 text-xs font-medium text-muted-foreground hover:bg-muted hover:text-foreground"
                        @click="restart"
                    >
                        New chat
                    </button>
                    <button
                        type="button"
                        class="flex size-10 items-center justify-center rounded-full text-muted-foreground hover:bg-muted hover:text-foreground"
                        aria-label="Close the chat"
                        @click="open = false"
                    >
                        <X class="size-4" aria-hidden="true" />
                    </button>
                </header>

                <div ref="scroller" class="flex-1 space-y-3 overflow-y-auto px-4 py-4" aria-live="polite">
                    <div class="max-w-[88%] rounded-2xl rounded-tl-sm bg-muted px-3.5 py-2.5 text-sm leading-relaxed">
                        Hi! I can answer questions about {{ APP_NAME }}: what each Qbank has, prices, how to buy and the free demo. What would you
                        like to know?
                    </div>
                    <div v-if="!turns.length" class="flex flex-wrap gap-2">
                        <button
                            v-for="suggestion in suggestions"
                            :key="suggestion"
                            type="button"
                            class="rounded-full border px-3 py-1.5 text-xs font-medium text-primary transition hover:border-primary hover:bg-primary/5"
                            @click="send(suggestion)"
                        >
                            {{ suggestion }}
                        </button>
                    </div>
                    <template v-for="(turn, index) in turns" :key="index">
                        <div
                            v-if="turn.role === 'user'"
                            class="ml-auto max-w-[85%] whitespace-pre-wrap rounded-2xl rounded-tr-sm bg-primary px-3.5 py-2.5 text-sm leading-relaxed text-primary-foreground"
                        >
                            {{ turn.text }}
                        </div>
                        <!-- eslint-disable-next-line vue/no-v-html -- server HTML, raw HTML stripped (QuestionContent::html) -->
                        <div
                            v-else
                            class="mw-help-reply max-w-[88%] rounded-2xl rounded-tl-sm bg-muted px-3.5 py-2.5 text-sm leading-relaxed"
                            v-html="turn.text"
                        ></div>
                    </template>
                    <p v-if="loading" class="flex items-center gap-2 text-xs text-muted-foreground">
                        <Loader2 class="size-3.5 animate-spin" aria-hidden="true" />Writing a reply…
                    </p>
                    <div v-if="error" class="rounded-xl border border-destructive/30 bg-destructive/5 px-3 py-2 text-xs text-destructive">
                        {{ error }}
                        <a v-if="whatsapp" :href="whatsapp" target="_blank" rel="noopener noreferrer" class="ml-1 font-semibold underline"
                            >WhatsApp</a
                        >
                        <a href="/contact" class="ml-1 font-semibold underline">Contact page</a>
                    </div>
                </div>

                <form class="border-t p-3" @submit.prevent="send()">
                    <div class="flex items-center gap-2">
                        <label for="help-chat-input" class="sr-only">Your question</label>
                        <input
                            id="help-chat-input"
                            ref="input"
                            v-model="message"
                            type="text"
                            maxlength="500"
                            autocomplete="off"
                            placeholder="Type your question…"
                            class="h-10 min-w-0 flex-1 rounded-full border bg-background px-4 text-sm outline-none focus-visible:border-primary focus-visible:ring-2 focus-visible:ring-primary/20"
                        />
                        <button
                            type="submit"
                            class="mw-btn-primary flex size-10 shrink-0 items-center justify-center rounded-full text-white disabled:opacity-50"
                            :disabled="loading || message.trim().length < 2"
                            aria-label="Send"
                        >
                            <Send class="size-4" aria-hidden="true" />
                        </button>
                    </div>
                    <p class="mt-2 text-center text-[11px] text-muted-foreground">
                        AI answers about the site only, and can make mistakes. Please don't share personal details.
                    </p>
                </form>
            </section>
        </Transition>

        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="translate-y-2 opacity-0"
            leave-active-class="transition duration-100 ease-in"
            leave-to-class="translate-y-2 opacity-0"
        >
            <div
                v-if="menu && !open"
                id="mw-help-menu"
                class="absolute bottom-16 right-0 w-[min(280px,calc(100vw-2rem))] overflow-hidden rounded-2xl border bg-card p-2 text-card-foreground shadow-2xl"
                role="menu"
                aria-label="Get help"
            >
                <button
                    v-if="props.chat"
                    type="button"
                    role="menuitem"
                    class="flex min-h-[48px] w-full items-center gap-3 rounded-xl px-3 py-2 text-left hover:bg-muted focus-visible:bg-muted focus-visible:outline-none"
                    @click="openChat"
                >
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                        <MessageCircleQuestion class="size-5" aria-hidden="true" />
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold">Ask a question</span>
                        <span class="block text-xs text-muted-foreground">Plans, buying and the free demo</span>
                    </span>
                </button>
                <a
                    v-if="whatsapp"
                    :href="whatsapp"
                    target="_blank"
                    rel="noopener noreferrer"
                    role="menuitem"
                    class="flex min-h-[48px] w-full items-center gap-3 rounded-xl px-3 py-2 hover:bg-muted focus-visible:bg-muted focus-visible:outline-none"
                    @click="menu = false"
                >
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#25D366] text-white">
                        <svg viewBox="0 0 24 24" class="size-5" fill="currentColor" aria-hidden="true">
                            <path
                                d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.39-1.48-.88-.79-1.48-1.76-1.65-2.06-.17-.3-.02-.46.13-.6.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.69.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35M12.05 21.5h-.01a9.4 9.4 0 0 1-4.8-1.31l-.34-.2-3.56.93.95-3.47-.22-.36a9.37 9.37 0 0 1-1.44-5c0-5.19 4.23-9.41 9.43-9.41a9.36 9.36 0 0 1 6.66 2.76 9.35 9.35 0 0 1 2.76 6.66c0 5.2-4.23 9.42-9.43 9.42m8.02-17.44A11.27 11.27 0 0 0 12.05.75C5.8.75.71 5.84.71 12.09c0 2 .52 3.95 1.52 5.66L.62 23.62l6.02-1.58a11.3 11.3 0 0 0 5.41 1.38h.01c6.25 0 11.34-5.09 11.34-11.34 0-3.03-1.18-5.88-3.33-8.02"
                            />
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold">WhatsApp us</span>
                        <span class="block text-xs text-muted-foreground">Payment help and other questions</span>
                    </span>
                </a>
            </div>
        </Transition>

        <button
            type="button"
            class="mw-fab inline-flex h-12 items-center gap-2 rounded-full pl-4 pr-5 text-sm font-semibold transition hover:scale-[1.03]"
            :aria-expanded="menu || open"
            aria-controls="mw-help-menu"
            @click="toggle"
        >
            <X v-if="menu || open" class="size-5" aria-hidden="true" />
            <LifeBuoy v-else class="size-5" aria-hidden="true" />
            {{ menu || open ? 'Close' : 'Help' }}
        </button>
    </div>
</template>

<style scoped>
.mw-help-reply :deep(p) {
    margin: 0 0 0.5rem;
}
.mw-help-reply :deep(p:last-child) {
    margin-bottom: 0;
}
.mw-help-reply :deep(ul),
.mw-help-reply :deep(ol) {
    margin: 0.25rem 0 0.5rem;
    padding-left: 1.1rem;
    list-style: disc;
}
.mw-help-reply :deep(a) {
    color: hsl(var(--primary));
    font-weight: 600;
    text-decoration: underline;
}
</style>
