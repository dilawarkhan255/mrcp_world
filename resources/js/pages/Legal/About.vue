<script setup lang="ts">
import SeoHead from '@/components/SeoHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { CheckCircle2, MessageSquare, Target, UserRound } from 'lucide-vue-next';
import { computed } from 'vue';

/**
 * About us: who runs the site, how the MCQs are written and checked, who it is for, and contact.
 * Totals and features are on the home page and the exam pages, not repeated here (2026-12-26).
 * Every line is true to what the app does; no people, qualifications or reviews are invented.
 */
const props = defineProps<{
    appName: string;
    /** Each exam with its own page (/mrcp-part-1 …) when it has one. */
    exams: { name: string; slug: string; page: string | null }[];
    email: string;
    /** The site's owner (config legal.owner_person) and the company that runs it; an empty or "[…]" value is hidden. */
    owner?: { person: string; company: string; qualifications?: string };
    /**
     * The doctors who review the MCQs (admin: System → About page), shown only when set.
     */
    team?: { name: string; role: string }[];
}>();
const ownerPerson = computed(() => props.owner?.person ?? '');
const ownerCompany = computed(() => {
    const company = props.owner?.company ?? '';
    return company.startsWith('[') ? '' : company;
});
const hasEmail = computed(() => props.email.includes('@'));

/** How MCQs are written and checked: only what the app really does. */
const checks = [
    'Explanations say why the answer is right and cite the NICE or WHO guidance it follows where it applies.',
    'A guideline title, year or link we are not sure of is not guessed: the MCQ is flagged for a person to check.',
    'Students can report any MCQ from the practice screen, and our team reviews it.',
    'When an MCQ is brought in line with new guidance, students see "Updated for current guidance" with the month.',
];
</script>

<template>
    <SeoHead fallback="About us" />
    <PublicLayout :app-name="appName">
        <section class="bg-gradient-to-b from-light-teal via-surface to-surface">
            <div class="mx-auto w-full max-w-5xl px-5 pb-12 pt-14 text-center md:px-8 md:pt-20">
                <p class="text-xs font-semibold uppercase tracking-widest text-dark-teal">About us</p>
                <h1 class="mx-auto mt-4 max-w-3xl text-4xl font-bold leading-tight tracking-tight text-ink sm:text-5xl">
                    Who we are and how we check our MCQs
                </h1>
                <p class="mx-auto mt-5 max-w-2xl text-base leading-relaxed text-muted-strong sm:text-lg">
                    {{ appName }} is an online question bank for the MRCP Part 1 and MRCP Part 2 written exams.
                </p>
            </div>
        </section>

        <!-- Who runs the site -->
        <section v-if="ownerPerson || team?.length" class="bg-white pt-12 md:pt-16">
            <div class="mx-auto w-full max-w-3xl px-5 text-center md:px-8">
                <p class="mw-eyebrow">Who runs {{ appName }}</p>
                <h2 v-if="ownerPerson" class="mt-2 font-heading text-2xl font-bold text-ink">Owned by {{ ownerPerson }}</h2>
                <p v-if="ownerPerson && owner?.qualifications" class="mt-1 text-muted-strong">{{ owner.qualifications }}</p>
                <p v-if="ownerCompany" class="mt-2 text-muted-strong">Run by {{ ownerCompany }}.</p>
                <h3 v-if="team?.length" class="mt-8 font-heading text-lg font-semibold text-ink">MCQ reviewers</h3>
                <ul v-if="team?.length" class="mt-3 grid gap-3 text-left sm:grid-cols-2">
                    <li v-for="person in team" :key="person.name" class="flex items-start gap-3 rounded-xl border bg-surface px-4 py-3">
                        <UserRound class="mt-0.5 size-5 shrink-0 text-teal" aria-hidden="true" />
                        <span
                            ><span class="block font-semibold text-ink">{{ person.name }}</span
                            ><span class="text-sm text-muted-strong">{{ person.role }}</span></span
                        >
                    </li>
                </ul>
            </div>
        </section>

        <!-- How MCQs are written and checked, and who it is for -->
        <section class="bg-white py-12 md:py-16">
            <div class="mx-auto grid w-full max-w-5xl gap-6 px-5 md:grid-cols-2 md:px-8">
                <div class="rounded-card border bg-white p-6 sm:p-8">
                    <h2 class="flex items-center gap-2 font-heading text-xl font-semibold text-ink">
                        <CheckCircle2 class="size-5 text-teal" aria-hidden="true" />How MCQs are written and checked
                    </h2>
                    <ul class="mt-4 space-y-3">
                        <li v-for="check in checks" :key="check" class="flex items-start gap-3 text-sm leading-relaxed text-muted-strong">
                            <CheckCircle2 class="mt-0.5 size-4 shrink-0 text-teal" aria-hidden="true" />
                            {{ check }}
                        </li>
                    </ul>
                </div>
                <div class="rounded-card border bg-white p-6 sm:p-8">
                    <h2 class="flex items-center gap-2 font-heading text-xl font-semibold text-ink">
                        <Target class="size-5 text-teal" aria-hidden="true" />Who it is for
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-muted-strong">
                        Doctors preparing for the MRCP (UK) Part 1 or Part 2 written exam, in the UK, Ireland or abroad. Each exam has its own Qbank,
                        so you pay only for the one you are sitting.
                    </p>
                    <ul v-if="exams.length" class="mt-5 space-y-2">
                        <li v-for="exam in exams" :key="exam.slug">
                            <a
                                :href="exam.page ?? '/exams/' + exam.slug + '/demo'"
                                class="flex items-center justify-between gap-3 rounded-xl bg-surface px-4 py-3 font-semibold text-ink hover:text-teal"
                                >{{ exam.name }}<span aria-hidden="true">→</span></a
                            >
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- Get in touch -->
        <section class="bg-white pb-12 md:pb-16">
            <div class="mx-auto w-full max-w-5xl px-5 md:px-8">
                <div
                    class="mw-stats-band flex flex-col gap-6 rounded-2xl p-8 text-white shadow-lg md:flex-row md:items-center md:justify-between md:p-10"
                >
                    <div>
                        <h2 class="text-2xl font-bold text-white sm:text-3xl">Questions? We are happy to help.</h2>
                        <p class="mt-2 text-white/85">
                            <template v-if="hasEmail">
                                Email us at
                                <a :href="'mailto:' + email" class="font-semibold text-white underline underline-offset-4">{{ email }}</a>
                                or send a message from the Contact page.
                            </template>
                            <template v-else>Send us a message from the Contact page.</template>
                        </p>
                    </div>
                    <a
                        href="/contact"
                        class="inline-flex min-h-[46px] items-center gap-2 self-start rounded-control bg-white px-5 text-sm font-semibold text-ink shadow-sm transition hover:bg-white/90 md:self-auto"
                    >
                        <MessageSquare class="size-4" aria-hidden="true" />Contact us
                    </a>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
