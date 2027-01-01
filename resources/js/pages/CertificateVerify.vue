<script setup lang="ts">
import SeoHead from '@/components/SeoHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { BadgeCheck, CircleX } from 'lucide-vue-next';

/**
 * Public check of a mock certificate by its number (MockCertificateController::verify): a real
 * number shows what the certificate says; anything else says it was not found. Not indexed.
 */
defineProps<{
    appName: string;
    code: string;
    certificate: {
        name: string;
        exam: string;
        kind: string;
        questions: number;
        correct: number;
        percent: number;
        minutes: number;
        completed_at: string;
        code: string;
    } | null;
}>();
</script>

<template>
    <SeoHead fallback="Certificate check" />
    <PublicLayout :app-name="appName">
        <section class="bg-surface">
            <div class="mx-auto w-full max-w-2xl px-5 py-14 md:px-8 md:py-20">
                <p class="text-center text-xs font-semibold uppercase tracking-widest text-dark-teal">Certificate check</p>
                <h1 class="mt-3 text-center text-3xl font-bold tracking-tight text-ink">
                    {{ certificate ? 'This certificate is genuine' : 'Certificate not found' }}
                </h1>
                <div v-if="certificate" class="mt-8 overflow-hidden rounded-2xl border bg-white">
                    <span class="mw-logo-line block h-1" aria-hidden="true" />
                    <div class="space-y-4 p-6 md:p-8">
                        <p class="flex items-center gap-2 font-semibold text-success-foreground">
                            <BadgeCheck class="size-5" aria-hidden="true" />Issued by {{ appName }}
                        </p>
                        <dl class="grid gap-3 text-sm sm:grid-cols-[10rem_1fr]">
                            <dt class="text-muted-strong">Name</dt>
                            <dd class="font-semibold text-ink">{{ certificate.name }}</dd>
                            <dt class="text-muted-strong">Mock</dt>
                            <dd class="text-ink">{{ certificate.exam }} · {{ certificate.kind }}</dd>
                            <dt class="text-muted-strong">MRCP-style practice score</dt>
                            <dd class="font-semibold text-ink">
                                {{ certificate.percent }}% ({{ certificate.correct }} of {{ certificate.questions }} correct)
                            </dd>
                            <dt class="text-muted-strong">Time used</dt>
                            <dd class="text-ink">{{ certificate.minutes }} minutes</dd>
                            <dt class="text-muted-strong">Completed</dt>
                            <dd class="text-ink">{{ certificate.completed_at }}</dd>
                            <dt class="text-muted-strong">Certificate no.</dt>
                            <dd class="font-mono text-ink">{{ certificate.code }}</dd>
                        </dl>
                        <p class="border-t pt-4 text-xs text-muted-strong">
                            Taken in strict exam mode (the exam screen was never left twice). A practice result on {{ appName }}: it is not an
                            MRCP(UK) examination result, score or qualification.
                        </p>
                    </div>
                </div>
                <div v-else class="mt-8 rounded-2xl border bg-white p-6 text-center md:p-8">
                    <CircleX class="mx-auto size-8 text-danger-foreground" aria-hidden="true" />
                    <p class="mt-3 text-ink">
                        No certificate has the number <span class="font-mono">{{ code }}</span
                        >. Check that it was typed exactly as printed.
                    </p>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
