<script setup lang="ts">
import ExamGrid from '@/components/landing/ExamGrid.vue';
import ExplanationSample from '@/components/landing/ExplanationSample.vue';
import Faq from '@/components/landing/Faq.vue';
import FinalCta from '@/components/landing/FinalCta.vue';
import FloatingActions from '@/components/landing/FloatingActions.vue';
import Hero from '@/components/landing/Hero.vue';
import PricingPlans from '@/components/landing/PricingPlans.vue';
import StudyTools from '@/components/landing/StudyTools.vue';
import Testimonials from '@/components/landing/Testimonials.vue';
import WhyUs from '@/components/landing/WhyUs.vue';
import SeoHead from '@/components/SeoHead.vue';
import { landingCopy, landingSeo } from '@/content/landing';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LandingExam, LandingPlanGroup, LandingSample, LandingStats } from '@/types/landing';
import { computed } from 'vue';
const props = defineProps<{
    appName: string;
    exams: LandingExam[];
    plans: LandingPlanGroup[];
    sample?: LandingSample | null;
    /** Real totals, shown under the hero. */
    stats?: LandingStats;
    /** Real student reviews published in admin; none hides the section. */
    testimonials?: { name: string; detail: string; quote: string }[];
}>();
/** Every "free demo" button opens the first exam's demo; without an exam the top bar goes to the exams. */
// The first exam that has free demo MCQs (an empty demo is never linked).
const demoSlug = computed(() => props.exams.find((exam) => (exam.demo_count ?? 1) > 0)?.slug ?? null);
/** The first exam's free sample questions page, for the hero's "read sample questions" link. */
const samplesHref = computed(() => props.exams.find((exam) => exam.samples)?.samples ?? null);
const demoHref = computed(() => (demoSlug.value ? '/exams/' + demoSlug.value + '/demo' : '/#subjects'));
</script>
<template>
    <!-- Description, canonical, social and structured data come from the server (App\Support\Seo in app.blade.php). -->
    <!-- The original landing design (centred hero, exams, plans), with the new top bar and footer; nothing said twice. -->
    <SeoHead :fallback="landingSeo.title" />
    <PublicLayout :app-name="appName" allow-dark :demo-href="demoHref">
        <Hero :demo-slug="demoSlug" :stats="stats" :samples-href="samplesHref" />
        <ExamGrid :exams="exams" :plans="plans" />
        <WhyUs />
        <ExplanationSample v-if="sample" :sample="sample" />
        <StudyTools />
        <Testimonials :reviews="testimonials" />
        <!-- How to subscribe has its own page (/how-to-subscribe): here one line before the plans. -->
        <section id="how-to-subscribe" class="scroll-mt-24 bg-white py-10 md:py-12">
            <p class="mx-auto max-w-2xl px-5 text-center text-muted-strong">
                {{ landingCopy.subscribe.line }}
                <a href="/how-to-subscribe" class="font-semibold text-teal hover:underline">{{ landingCopy.subscribe.link }}</a>
            </p>
        </section>
        <PricingPlans :plans="plans" />
        <Faq />
        <FinalCta :plans="plans" :demo-slug="demoSlug" />
        <FloatingActions />
    </PublicLayout>
</template>
