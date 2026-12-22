<script setup lang="ts">
import AppPreview from '@/components/landing/AppPreview.vue';
import ExamGrid from '@/components/landing/ExamGrid.vue';
import ExplanationSample from '@/components/landing/ExplanationSample.vue';
import Faq from '@/components/landing/Faq.vue';
import FeatureSplit from '@/components/landing/FeatureSplit.vue';
import FinalCta from '@/components/landing/FinalCta.vue';
import FloatingActions from '@/components/landing/FloatingActions.vue';
import Hero from '@/components/landing/Hero.vue';
import HowItWorks from '@/components/landing/HowItWorks.vue';
import PricingPlans from '@/components/landing/PricingPlans.vue';
import ScoreHistogram from '@/components/landing/ScoreHistogram.vue';
import StudyTools from '@/components/landing/StudyTools.vue';
import SubscribeSteps from '@/components/landing/SubscribeSteps.vue';
import Testimonials from '@/components/landing/Testimonials.vue';
import TextbookCard from '@/components/landing/TextbookCard.vue';
import TopicProgressCard from '@/components/landing/TopicProgressCard.vue';
import WhyUs from '@/components/landing/WhyUs.vue';
import AcceptedCards from '@/components/payment/AcceptedCards.vue';
import SeoHead from '@/components/SeoHead.vue';
import { landingCopy, landingSeo } from '@/content/landing';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LandingExam, LandingHistogram, LandingPlanGroup, LandingSample, LandingStats } from '@/types/landing';
import { computed } from 'vue';
const props = defineProps<{
    appName: string;
    exams: LandingExam[];
    plans: LandingPlanGroup[];
    sample?: LandingSample | null;
    histogram: LandingHistogram;
    /** Real totals, shown under the hero. */
    stats?: LandingStats;
}>();
/** Every "free demo" button opens the first exam's demo; without an exam the top bar goes to the exams. */
const demoSlug = computed(() => props.exams[0]?.slug ?? null);
/** The first exam's free sample questions page, for the hero's "read sample questions" link. */
const samplesHref = computed(() => props.exams.find((exam) => exam.samples)?.samples ?? null);
const demoHref = computed(() => (demoSlug.value ? '/exams/' + demoSlug.value + '/demo' : '/#subjects'));
</script>
<template>
    <!-- Description, canonical, social and structured data come from the server (App\Support\Seo in app.blade.php). -->
    <!-- The original landing design (centred hero, exams, three feature splits, plans), with the new top bar, footer and additions. -->
    <SeoHead :fallback="landingSeo.title" />
    <PublicLayout :app-name="appName" allow-dark :demo-href="demoHref">
        <Hero :demo-slug="demoSlug" :stats="stats" :samples-href="samplesHref" />
        <AppPreview :demo-href="demoHref" />
        <ExamGrid :exams="exams" :plans="plans" />
        <WhyUs />
        <ExplanationSample v-if="sample" :sample="sample" />
        <FeatureSplit id="features" tone="white" :title="landingCopy.features.textbook.title" :body="landingCopy.features.textbook.body">
            <TextbookCard />
        </FeatureSplit>
        <FeatureSplit tone="surface" visual="left" :title="landingCopy.features.build.title" :body="landingCopy.features.build.body">
            <TopicProgressCard />
        </FeatureSplit>
        <FeatureSplit tone="white" :title="landingCopy.features.compare.title" :body="landingCopy.features.compare.body">
            <ScoreHistogram :histogram="histogram" />
        </FeatureSplit>
        <StudyTools />
        <HowItWorks />
        <Testimonials />
        <!-- How to subscribe, right before the plans, so a newcomer sees the steps. -->
        <section id="how-to-subscribe" class="scroll-mt-24 bg-white py-12 md:py-16">
            <div class="mx-auto w-full max-w-[1280px] px-5 md:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <h2 class="text-3xl font-bold tracking-tight text-ink sm:text-4xl">How to subscribe</h2>
                    <p class="mt-3 text-muted-strong">Four easy steps, about two minutes. You only need an email address and a bank card.</p>
                </div>
                <div class="mt-10">
                    <SubscribeSteps :plans="plans" />
                </div>
                <AcceptedCards class="mt-6" />
                <p class="mt-3 text-center text-sm">
                    <a href="/how-to-subscribe" class="font-semibold text-teal hover:underline">See the whole journey with pictures →</a>
                </p>
            </div>
        </section>
        <PricingPlans :plans="plans" />
        <Faq />
        <FinalCta :plans="plans" :demo-slug="demoSlug" />
        <FloatingActions />
    </PublicLayout>
</template>
