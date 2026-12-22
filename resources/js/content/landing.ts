/**
 * The copy of the public landing page: the texts shared with the server HTML come from
 * landing-copy.json; the rest (labels, functions) lives here.
 *
 * Keep every claim true to what the app does: no pass rates, question counts
 * or guideline titles that are not in the product.
 */
import { APP_NAME } from '@/lib/brand';
// Copy that the server HTML for search engines also shows (App\Support\LandingCopy): edit it there.
import shared from './landing-copy.json';

export const landingCopy = {
    hero: shared.hero,
    /** Labels of the real totals under the hero (no invented numbers). */
    stats: shared.stats,
    exams: {
        ...shared.exams,
        demo: 'Take a demo',
        signUp: 'Sign up',
        logIn: 'Log in',
        questions: (count: number): string => `${count}+ questions`,
        mcqs: 'MCQs',
        subjects: 'Subjects',
        papers: 'Past papers',
        from: 'From',
        includes: 'Subjects include',
        more: (count: number): string => `+${count} more`,
        empty: 'Exams are being prepared. Check back shortly.',
    },
    sample: {
        ...shared.sample,
        question: 'Question',
        answer: 'Correct answer',
        explanation: 'Explanation',
        references: 'References',
        continued: 'The full explanation goes on in the free demo.',
        cta: 'Try this question in the free demo',
    },
    features: shared.features,
    /** Why MRCP World (four true differences) and the study tools grid. */
    why: shared.why,
    tools: shared.tools,
    progress: {
        heading: 'Topic',
        attempted: 'Attempted',
        sampleLabel: 'Sample progress',
    },
    histogram: {
        title: 'Score distribution',
        low: '20%',
        high: '100%',
        you: 'Your score (outlined)',
        sample: 'Sample distribution',
        sampleNote: 'Shown with sample numbers until enough mock exams have been completed.',
        real: 'Real candidate results',
    },
    how: shared.how,
    /**
     * Real reviews only, added by the site owner with the student's permission. While the list is
     * empty the section is not shown. Shape: { quote: '…', name: 'First name or initials', detail: 'MRCP Part 1, 2026' }.
     */
    testimonials: {
        heading: 'What candidates say',
        items: [] as { quote: string; name: string; detail?: string }[],
    },
    faq: {
        heading: shared.faq.heading,
        items: shared.faq.items as { q: string; a: string; link?: { label: string; href: string } }[],
    },
    cta: {
        heading: shared.cta.heading,
        body: (price: string | null): string =>
            price ? `Try the free demo now, then unlock a whole Qbank from ${price}.` : 'Try the free demo now, then unlock a whole Qbank.',
        primary: 'Try a free demo',
        secondary: 'See plans',
    },
    pricing: {
        ...shared.pricing,
        choose: 'Subscribe',
        member: 'Already a member? Log in to renew',
        placeholderPrice: '[PRICE]',
        empty: 'Plans are being set up. Check back shortly.',
    },
    footer: {
        rights: 'All rights reserved.',
        copyrightTitle: 'Content protected by copyright',
        copyright:
            'All questions, explanations, textbook chapters and images on this site are protected by copyright. Copying, sharing or posting them on any website, app or social media without our written permission is not allowed.',
    },
    demo: {
        ...shared.demo,
        empty: 'No demo questions are available for this exam yet.',
        banner: (count: number): string => `Demo mode: ${count} sample questions. Subscribe to unlock the full question bank and past papers.`,
        progress: (current: number, total: number): string => `Question ${current} of ${total}`,
        pick: 'Choose an answer to see the explanation.',
        checking: 'Checking your answer…',
        correct: 'Correct.',
        wrong: (key: string): string => `Not quite. The correct answer is ${key}.`,
        next: 'Next question',
        finish: 'See my score',
        scoreLabel: 'Your demo score',
        unlockBody:
            'The full question bank has every subject and past paper, with detailed explanations, timed mock exams and your progress by subject.',
        unlock: 'Unlock all questions',
        again: 'Try the demo again',
        tooMany: 'Too many answers in a short time. Wait a minute and try again.',
        failed: 'The answer could not be loaded. Please try again.',
        back: 'Back to the landing page',
    },
} as const;

export const landingSeo = {
    // The brand first, as Google shows it above the link; short enough not to be cut. Same as App\Support\Seo.
    title: `${APP_NAME} - MRCP Part 1 & Part 2 Question Bank`,
    description:
        'MCQ question bank, past paper MCQs, timed mock exams and an extended textbook for MRCP Part 1 and MRCP Part 2. Detailed explanations with NICE and WHO references where relevant.',
    ogTitle: 'MRCP World — MRCP question bank and mock exams',
    ogDescription: 'MCQ banks, past paper MCQs and timed mock exams for MRCP Part 1 and MRCP Part 2.',
    ogType: 'website',
};
