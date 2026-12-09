/**
 * Every piece of copy on the public landing page lives in this file.
 *
 * Keep every claim true to what the app does: no pass rates, question counts
 * or guideline titles that are not in the product.
 */
import { APP_NAME } from '@/lib/brand';

export const landingCopy = {
    hero: {
        badge: 'MRCP Part 1 and Part 2 Written',
        title: 'Pass MRCP Part 1 & Part 2 with confidence',
        body: 'Exam-standard MCQs with a detailed explanation for every option, referenced to NICE and WHO guidance where it applies. Practise by subject or past paper, sit timed mocks and see exactly where to focus.',
        primary: 'Try free MCQs',
        secondary: 'View plans',
        points: ['Free demo, no account needed', 'Explanations for every option', 'Phone, tablet and laptop'],
    },
    /** A sample of the practice screen in the hero, written for the landing page (not from the bank). */
    preview: {
        label: 'Sample question',
        subject: 'Cardiology',
        stem: 'A 72-year-old man is found to have atrial fibrillation. He has hypertension and type 2 diabetes; eGFR is 68 mL/min/1.73 m². What is the most appropriate treatment to reduce his stroke risk?',
        options: [
            { key: 'A', text: 'Aspirin 75 mg daily' },
            { key: 'B', text: 'Apixaban' },
            { key: 'C', text: 'Clopidogrel 75 mg daily' },
            { key: 'D', text: 'No antithrombotic treatment' },
        ],
        correct: 'B',
        heading: 'Why B is correct',
        explanation:
            'CHA₂DS₂-VASc is 3 (age 65–74, hypertension, diabetes). NICE NG196 recommends a direct-acting oral anticoagulant such as apixaban; aspirin alone is not recommended for stroke prevention in AF.',
        resources: ['Extended textbook: Atrial fibrillation', 'Image Atlas: ECG in AF', 'NICE NG196'],
    },
    stats: {
        questions: 'Published MCQs',
        subjects: 'Subjects',
        papers: 'Past papers',
        parts: 'Exams covered',
    },
    why: {
        eyebrow: 'Features',
        heading: 'Built for serious MRCP preparation',
        intro: 'Every MCQ is written to the exam standard and connects to the guidance, textbook and pictures behind the answer.',
        items: [
            {
                icon: 'standard',
                title: 'Exam-standard difficulty',
                body: 'Clinical vignettes in the style and depth of the MRCP Part 1 and Part 2 Written papers.',
            },
            {
                icon: 'explain',
                title: 'Every option explained',
                body: 'Why the right answer is right and why each other option is wrong, with key points and memory aids.',
            },
            {
                icon: 'guideline',
                title: 'NICE and WHO referenced',
                body: 'Explanations point to the relevant NICE and WHO guidance wherever a topic has it.',
            },
            {
                icon: 'papers',
                title: 'Subject and past-paper practice',
                body: 'Practise one subject at a time or work through organised past paper MCQs; your place is always saved.',
            },
            {
                icon: 'progress',
                title: 'Performance tracking',
                body: 'Accuracy by subject and by day, timed mock exams and a review queue for the questions you got wrong.',
            },
            {
                icon: 'dark',
                title: 'Distraction-free, with dark mode',
                body: 'A calm reading layout for long sessions, keyboard shortcuts and a dark mode for late-night revision.',
            },
        ],
    },
    cta: {
        heading: 'Ready to start revising?',
        body: (price: string | null): string =>
            price ? `Try the free demo now, then unlock a whole Qbank from ${price}.` : 'Try the free demo now, then unlock a whole Qbank.',
        primary: 'Try free MCQs',
        secondary: 'View plans',
    },
    subjects: {
        eyebrow: 'Subjects',
        heading: 'Every subject of the syllabus',
        intro: 'Choose your exam to see the subjects in its Qbank. Each Qbank is sold separately.',
        mcqs: 'MCQs',
        papers: 'past papers',
        demo: 'Try the free demo',
        empty: 'Subjects are being added. Check back shortly.',
    },
    how: {
        eyebrow: 'How it works',
        heading: 'Start in three steps',
        steps: [
            { title: 'Register', body: 'Create your account in a minute with your email.' },
            {
                title: 'Try the free demo',
                body: 'Answer real sample MCQs in the full practice screen, with the complete explanation after each one.',
            },
            { title: 'Subscribe and practise', body: 'Unlock your Qbank for 3 or 5 months. Access opens as soon as the payment is confirmed.' },
        ],
    },
    /**
     * Real reviews only, added by the site owner with the student's permission. While the list is
     * empty the section is not shown. Shape: { quote: '…', name: 'First name or initials', detail: 'MRCP Part 1, 2026' }.
     */
    testimonials: {
        heading: 'What candidates say',
        items: [] as { quote: string; name: string; detail?: string }[],
    },
    faq: {
        eyebrow: 'FAQ',
        heading: 'Frequently asked questions',
        items: [
            {
                q: 'What is in each Qbank?',
                a: 'MRCP Part 1 and MRCP Part 2 Written each have their own Qbank. Each one has a main MCQ bank organised by subject, past paper MCQs, timed mock exams, the extended textbook, the image atlas and the Knowledge Tutor.',
            },
            {
                q: 'How long does a subscription last?',
                a: 'You choose 3 or 5 months when you subscribe; the current prices are in the plans above. Each Qbank is bought separately.',
            },
            {
                q: 'Can I try it before paying?',
                a: 'Yes. Every exam has free demo questions in the real practice screen, with the full explanation after each answer.',
            },
            {
                q: 'Does it remember where I stopped?',
                a: 'Yes. Every answer is saved. Opening a subject or past paper again continues your session, with the questions you have not answered yet first. You can also start again at any time.',
            },
            {
                q: 'Are the explanations referenced?',
                a: 'Explanations are written in detail and point to the relevant NICE and WHO guidance where a topic has it, with key points and memory aids.',
            },
            {
                q: 'Can I use it on my phone?',
                a: 'Yes. It works in any up-to-date browser on a phone, tablet or computer. There is nothing to install.',
            },
            {
                q: 'Can I get a refund?',
                a: 'Our refund policy explains when you can get your money back and how to ask.',
                link: { label: 'Read the refund policy', href: '/refund-policy' },
            },
            { q: 'I have another question', a: 'Send us a message and we will reply by email.', link: { label: 'Contact us', href: '/contact' } },
        ] as { q: string; a: string; link?: { label: string; href: string } }[],
    },
    pricing: {
        eyebrow: 'Pricing',
        heading: 'Simple, one-off plans',
        best: 'Best value',
        perMonth: (amount: string): string => `about ${amount} a month`,
        includes: [
            'Main MCQ bank and every past paper MCQ',
            'Timed mock exams and performance tracking',
            'Extended textbook, Image Atlas and Knowledge Tutor',
            'No automatic renewal',
        ],
        intro: 'Each Qbank is sold separately, for 3 or 5 months. It includes its main MCQ bank and every past paper MCQ.',
        choose: 'Subscribe',
        member: 'Already a member? Log in to renew',
        placeholderPrice: '[PRICE]',
        empty: 'Plans are being set up. Check back shortly.',
    },
    footer: {
        rights: 'All rights reserved.',
    },
    demo: {
        title: 'Free demo questions',
        intro: 'Answer each sample question to see the explanation, as in the full question bank.',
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
