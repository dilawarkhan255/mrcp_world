<script setup lang="ts">
import ExamGrid from '@/components/landing/ExamGrid.vue';
import Faq from '@/components/landing/Faq.vue';
import FeatureGrid from '@/components/landing/FeatureGrid.vue';
import FeatureSplit from '@/components/landing/FeatureSplit.vue';
import FinalCta from '@/components/landing/FinalCta.vue';
import Hero from '@/components/landing/Hero.vue';
import HowItWorks from '@/components/landing/HowItWorks.vue';
import PricingPlans from '@/components/landing/PricingPlans.vue';
import ScoreHistogram from '@/components/landing/ScoreHistogram.vue';
import Testimonials from '@/components/landing/Testimonials.vue';
import TextbookCard from '@/components/landing/TextbookCard.vue';
import TopicProgressCard from '@/components/landing/TopicProgressCard.vue';
import { landingCopy, landingSeo } from '@/content/landing';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LandingExam, LandingHistogram, LandingPlanGroup, LandingStats } from '@/types/landing';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
const props = defineProps<{
    appName: string;
    exams: LandingExam[];
    plans: LandingPlanGroup[];
    histogram: LandingHistogram;
    stats?: LandingStats;
}>();
const demoSlug = computed(() => props.exams[0]?.slug ?? null);
</script>
<template>
    <!-- Description, canonical, social and structured data come from the server (App\Support\Seo in app.blade.php). -->
    <Head :title="landingSeo.title" />
    <PublicLayout :app-name="appName">
        <Hero :demo-slug="demoSlug" :stats="stats" />
        <ExamGrid :exams="exams" />
        <FeatureGrid />
        <HowItWorks />
        <FeatureSplit tone="surface" :title="landingCopy.features.textbook.title" :body="landingCopy.features.textbook.body">
            <TextbookCard />
        </FeatureSplit>
        <FeatureSplit tone="white" visual="left" :title="landingCopy.features.build.title" :body="landingCopy.features.build.body">
            <TopicProgressCard />
        </FeatureSplit>
        <FeatureSplit tone="surface" :title="landingCopy.features.compare.title" :body="landingCopy.features.compare.body">
            <ScoreHistogram :histogram="histogram" />
        </FeatureSplit>
        <Testimonials />
        <PricingPlans :plans="plans" />
        <Faq />
        <FinalCta :plans="plans" :demo-slug="demoSlug" />
    </PublicLayout>
</template>
