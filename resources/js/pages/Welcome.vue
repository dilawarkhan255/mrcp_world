<script setup lang="ts">
import ExamGrid from '@/components/landing/ExamGrid.vue';
import Faq from '@/components/landing/Faq.vue';
import FeatureGrid from '@/components/landing/FeatureGrid.vue';
import FinalCta from '@/components/landing/FinalCta.vue';
import FloatingActions from '@/components/landing/FloatingActions.vue';
import Hero from '@/components/landing/Hero.vue';
import HowItWorks from '@/components/landing/HowItWorks.vue';
import PricingPlans from '@/components/landing/PricingPlans.vue';
import Testimonials from '@/components/landing/Testimonials.vue';
import TrustStrip from '@/components/landing/TrustStrip.vue';
import { landingSeo } from '@/content/landing';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LandingExam, LandingPlanGroup, LandingStats } from '@/types/landing';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
const props = defineProps<{
    appName: string;
    exams: LandingExam[];
    plans: LandingPlanGroup[];
    stats?: LandingStats;
}>();
/** Every "free demo" button opens the first exam's demo; without an exam it goes to the subjects. */
const demoHref = computed(() => (props.exams[0] ? '/exams/' + props.exams[0].slug + '/demo' : '/#subjects'));
</script>
<template>
    <!-- Description, canonical, social and structured data come from the server (App\Support\Seo in app.blade.php). -->
    <Head :title="landingSeo.title" />
    <PublicLayout :app-name="appName" allow-dark :demo-href="demoHref">
        <Hero :demo-href="demoHref" />
        <TrustStrip :stats="stats" :exams="exams" />
        <FeatureGrid />
        <ExamGrid :exams="exams" />
        <HowItWorks />
        <Testimonials />
        <PricingPlans :plans="plans" />
        <Faq />
        <FinalCta :plans="plans" :demo-href="demoHref" />
        <FloatingActions />
    </PublicLayout>
</template>
