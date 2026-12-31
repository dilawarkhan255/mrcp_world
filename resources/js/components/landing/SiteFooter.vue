<script setup lang="ts">
import PaymentLogos from '@/components/payment/PaymentLogos.vue';
import { landingCopy } from '@/content/landing';
import { accountLinks, companyLinks, legalLinks, type PublicLink } from '@/content/public-nav';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { ArrowRight, ChevronDown, Facebook, Instagram, Linkedin, Mail, MapPin, MessageCircle, Phone, ShieldCheck, Smartphone } from 'lucide-vue-next';
import { computed } from 'vue';
const props = defineProps<{ appName: string }>();
const page = usePage<SharedData>();
/** Community links come from config/services.php; a missing link is hidden. */
const links = computed(() => page.props.links ?? { whatsapp: null, play_store: null });
/** Office address, email and phone from config/legal.php (LEGAL_* in .env); unset ones are hidden. */
const company = computed(() => page.props.company ?? { address: null, email: null, phone: null });
const tel = computed(() => (company.value.phone ? 'tel:' + company.value.phone.replace(/[^\d+]/g, '') : ''));
const year = new Date().getFullYear();
/**
 * Social pages from config/legal.php (SOCIAL_*_URL). All three icons show (owner's choice 2026-12-21,
 * YouTube removed 2026-12-22); one without a link is a plain icon marked "coming soon", never a dummy link.
 * On hover each icon takes its own brand colour (.mw-social-*, app.css).
 */
const socialIcons = { facebook: Facebook, instagram: Instagram, linkedin: Linkedin } as const;
const socialNames = { facebook: 'Facebook', instagram: 'Instagram', linkedin: 'LinkedIn' } as const;
const social = computed(() =>
    (Object.keys(socialIcons) as (keyof typeof socialIcons)[]).map((key) => ({
        key,
        url: company.value.social?.[key] ?? null,
        icon: socialIcons[key],
        name: socialNames[key],
    })),
);
/** One footer dropdown open at a time (the `name` attribute does it in new browsers; this covers older ones). */
function closeOthers(event: Event) {
    const opened = event.target as HTMLDetailsElement;
    if (!opened.open) return;
    document.querySelectorAll<HTMLDetailsElement>('details[name="footer-exams"][open]').forEach((other) => {
        if (other !== opened) other.open = false;
    });
}
const cardPayments = computed(() => !!page.props.payments?.card);
/** Page sections (Home, Features, Subjects, Pricing, FAQ) live in the top bar only. */
/** An exam page, its sample questions or its MCQ of the day only when it exists (no link to a 404). */
function exists(href: string): boolean {
    const match = href.match(/^\/(mrcp-part-\d)(?:\/(sample-questions|mcq-of-the-day))?$/);
    const pages = page.props.publicPages;
    if (!match || !pages) return true;
    const state = pages[match[1]];
    if (!state || !state.page) return false;
    if (match[2] === 'sample-questions') return state.samples;
    if (match[2] === 'mcq-of-the-day') return state.daily;
    return true;
}
const explore = computed<PublicLink[]>(() =>
    companyLinks
        .filter((link) => exists(link.href))
        .map((link) => (link.children ? { ...link, children: link.children.filter((child) => exists(child.href)) } : link)),
);
const columns = computed(() => [
    { title: 'Account', links: accountLinks },
    { title: 'Explore', links: explore.value },
    { title: 'Legal', links: legalLinks },
]);
</script>
<template>
    <footer class="border-t bg-card text-foreground">
        <!-- Copyright notice, a strip above the footer links (Terms of use: copyright). -->
        <section aria-labelledby="footer-copyright" class="border-b bg-muted/40">
            <div class="mx-auto flex w-full max-w-[1280px] flex-col gap-4 px-5 py-6 sm:flex-row sm:items-center sm:justify-between sm:gap-8 md:px-8">
                <div class="flex items-start gap-4">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-light-teal text-dark-teal">
                        <ShieldCheck class="size-5" aria-hidden="true" />
                    </span>
                    <div>
                        <h2 id="footer-copyright" class="text-sm font-semibold text-foreground">{{ landingCopy.footer.copyrightTitle }}</h2>
                        <p class="mt-1 max-w-3xl text-sm leading-relaxed text-muted-foreground">{{ landingCopy.footer.copyright }}</p>
                    </div>
                </div>
                <a
                    href="/terms"
                    class="ml-14 inline-flex min-h-[42px] shrink-0 items-center justify-center gap-2 self-start rounded-control border border-border bg-background px-4 text-sm font-semibold text-foreground shadow-sm transition hover:border-teal hover:text-teal sm:ml-0 sm:self-center"
                >
                    Terms of use<ArrowRight class="size-4" aria-hidden="true" />
                </a>
            </div>
        </section>
        <div class="mx-auto grid w-full max-w-[1280px] gap-10 px-5 py-12 sm:grid-cols-2 md:grid-cols-[2fr_1fr_1fr_1fr] md:gap-12 md:px-8 md:py-14">
            <!-- Brand and company details span the whole row on small tablets. -->
            <div class="space-y-4 sm:col-span-2 md:col-span-1">
                <a href="/" class="inline-flex" :aria-label="props.appName + ', home page'">
                    <img
                        src="/brand/mrcp-world-logo.trim.png"
                        :alt="props.appName"
                        class="h-12 w-auto object-contain dark:hidden"
                        height="48"
                        loading="lazy"
                    />
                    <img
                        src="/brand/mrcp-world-logo.dark.png"
                        alt=""
                        class="hidden h-12 w-auto object-contain dark:block"
                        height="48"
                        loading="lazy"
                    />
                </a>
                <p class="max-w-xs text-sm text-muted-foreground">MCQ banks, past paper MCQs and timed mock exams for MRCP Part 1 and MRCP Part 2.</p>
                <address v-if="company.address || company.email || company.phone" class="space-y-2 text-sm not-italic text-muted-foreground">
                    <p v-if="company.address" class="flex max-w-xs items-start gap-2">
                        <MapPin class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" /><span>{{ company.address }}</span>
                    </p>
                    <p v-if="company.email" class="flex items-center gap-2">
                        <Mail class="size-4 shrink-0 text-primary" aria-hidden="true" />
                        <a :href="'mailto:' + company.email" class="break-all font-semibold hover:text-foreground">{{ company.email }}</a>
                    </p>
                    <p v-if="company.phone" class="flex items-center gap-2">
                        <Phone class="size-4 shrink-0 text-primary" aria-hidden="true" />
                        <a :href="tel" class="font-semibold hover:text-foreground">{{ company.phone }}</a>
                    </p>
                </address>
                <ul class="flex flex-wrap gap-2" aria-label="Follow us">
                    <li v-for="item in social" :key="item.key">
                        <span
                            v-if="!item.url"
                            class="mw-social flex size-10 cursor-pointer items-center justify-center rounded-full border text-muted-foreground/70"
                            :class="'mw-social-' + item.key"
                            :title="item.name + ': coming soon'"
                        >
                            <component :is="item.icon" class="size-[18px]" aria-hidden="true" />
                            <span class="sr-only">{{ item.name }}: coming soon</span>
                        </span>
                        <a
                            v-else
                            :href="item.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mw-social flex size-10 items-center justify-center rounded-full border text-muted-foreground"
                            :class="'mw-social-' + item.key"
                            :aria-label="appName + ' on ' + item.name"
                            :title="item.name"
                        >
                            <component :is="item.icon" class="size-[18px]" aria-hidden="true" />
                        </a>
                    </li>
                </ul>
                <div v-if="links.whatsapp || links.play_store" class="flex flex-wrap gap-3">
                    <a
                        v-if="links.whatsapp"
                        :href="links.whatsapp"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border px-4 text-sm font-semibold text-foreground transition hover:bg-accent"
                        ><MessageCircle class="size-4" aria-hidden="true" />Join our WhatsApp group</a
                    >
                    <a
                        v-if="links.play_store"
                        :href="links.play_store"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border px-4 text-sm font-semibold text-foreground transition hover:bg-accent"
                        ><Smartphone class="size-4" aria-hidden="true" />Get it on Google Play</a
                    >
                </div>
            </div>
            <nav v-for="column in columns" :key="column.title" :aria-label="column.title">
                <h2 class="text-sm font-semibold text-foreground">{{ column.title }}</h2>
                <ul class="mt-4 space-y-1">
                    <li v-for="link in column.links" :key="link.label">
                        <!-- An exam's pages fold into one line, one open at a time; the links stay in the page for search engines. -->
                        <details v-if="link.children" name="footer-exams" class="group" @toggle="closeOthers">
                            <summary
                                class="inline-flex min-h-[36px] cursor-pointer list-none items-center gap-1 text-sm font-medium text-muted-foreground transition hover:text-foreground [&::-webkit-details-marker]:hidden"
                            >
                                {{ link.label }}
                                <ChevronDown class="size-3.5 transition-transform group-open:rotate-180" aria-hidden="true" />
                            </summary>
                            <ul class="mb-1 ml-1 space-y-0.5 border-l pl-3">
                                <li v-for="child in link.children" :key="child.href">
                                    <a
                                        :href="child.href"
                                        class="inline-flex min-h-[32px] items-center text-sm text-muted-foreground transition hover:text-foreground"
                                        >{{ child.label }}</a
                                    >
                                </li>
                            </ul>
                        </details>
                        <a
                            v-else
                            :href="link.href"
                            class="inline-flex min-h-[36px] items-center text-sm font-medium text-muted-foreground transition hover:text-foreground"
                            >{{ link.label }}</a
                        >
                    </li>
                </ul>
            </nav>
        </div>
        <div class="border-t">
            <!-- Room at the bottom (pb-36) so the corner buttons ("Ask us", WhatsApp, Back to top) never sit on the last line. -->
            <div
                class="mx-auto flex w-full max-w-[1280px] flex-col gap-2 px-5 pb-36 pt-5 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between md:px-8"
            >
                <p>© {{ year }} {{ props.appName }}. {{ landingCopy.footer.rights }}</p>
                <!-- The ways to pay that are on in Stripe (hidden while card payment is off). -->
                <p v-if="cardPayments" class="flex flex-wrap items-center gap-2">
                    <span class="text-xs">Secure payment by Stripe</span>
                    <PaymentLogos size="sm" />
                </p>
                <p>MRCP Part 1 and MRCP Part 2 Written</p>
            </div>
        </div>
    </footer>
</template>
