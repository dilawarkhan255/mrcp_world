/**
 * Every piece of copy on the public landing page lives in this file.
 *
 * Keep every claim true to what the app does: no pass rates, question counts
 * or guideline titles that are not in the product.
 */
import { APP_NAME } from '@/lib/brand';

export const landingCopy = {
    hero: {
        badge: 'For MRCP Part 1 and MRCP Part 2',
        title: 'Revise smarter. Walk into the exam knowing your score.',
        body: 'Practise exam-style MCQs by subject or past paper, with detailed explanations that cite NICE and WHO guidance where it applies. Sit timed mock exams and see exactly which subjects still need work.',
        primary: 'Find your exam',
        secondary: 'Try a free demo',
        points: [
            'Explanations that cite NICE and WHO guidance',
            'Picks up where you stopped, new questions first',
            'Works on phone, tablet and laptop',
        ],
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
        questions: 'MCQs with full explanations',
        papers: 'Past papers',
        chapters: 'Textbook chapters',
        images: 'Image Atlas pictures',
    },
    why: {
        heading: 'Everything you need to pass, in one place',
        intro: 'Not just a list of questions: every MCQ connects to the textbook, the Image Atlas and the guidance behind the answer.',
        items: [
            {
                icon: 'explain',
                title: 'Explanations that teach',
                body: 'Why the answer is right and why each other option is wrong, with summary tables, key points and a mnemonic to remember it.',
            },
            {
                icon: 'papers',
                title: 'Past paper MCQs',
                body: 'Practise organised papers or every past paper question of one subject, and see how often a topic comes back.',
            },
            {
                icon: 'mock',
                title: 'Timed mock exams',
                body: 'The clock runs on the server like the real exam; answers and scores appear only when the mock ends.',
            },
            {
                icon: 'book',
                title: 'Extended textbook',
                body: 'Short chapters arranged by subject, linked from each MCQ, so a weak topic is one click away.',
            },
            {
                icon: 'atlas',
                title: 'Image Atlas',
                body: 'Clinical pictures, ECGs and scans found from the topic of the question you just answered.',
            },
            {
                icon: 'tutor',
                title: 'Knowledge Tutor and AI help',
                body: 'Spaced-repetition facts for revision, and an AI tutor that explains a question in other words when you are stuck.',
            },
            {
                icon: 'progress',
                title: 'Progress you can trust',
                body: 'Every answer is saved: continue where you stopped, new questions first, and see your accuracy per subject.',
            },
            {
                icon: 'compare',
                title: 'Compare with others',
                body: 'See how other candidates answered each question, and where you stand on the weekly leaderboard.',
            },
        ],
    },
    cta: {
        heading: 'Start revising today',
        body: (price: string | null): string =>
            price ? `Try the free demo now, then unlock a whole Qbank from ${price}.` : 'Try the free demo now, then unlock a whole Qbank.',
        primary: 'Try a free demo',
        secondary: 'See plans',
    },
    exams: {
        heading: 'Choose your exam',
        intro: 'Pick the exam you are sitting. MRCP 1 is in the MRCPWorld 1 Qbank and MRCP 2 in the MRCPWorld 2 Qbank.',
        demo: 'Take a demo',
        signUp: 'Sign up',
        logIn: 'Log in',
        questions: (count: number): string => `${count}+ questions`,
        mcqs: 'MCQs',
        subjects: 'Subjects',
        papers: 'Past papers',
        empty: 'Exams are being prepared. Check back shortly.',
    },
    features: {
        textbook: {
            title: 'A textbook that follows the syllabus',
            body: 'The extended textbook is arranged by subject, in short chapters. Read up on a weak area, then go straight to the questions on the same subject.',
        },
        build: {
            title: 'Build a test from exactly what you need',
            body: 'Choose a subject or a past paper and how many questions you want, then start. For exam practice, sit a timed mock: the clock runs on the server and the answers are revealed only when the mock ends.',
        },
        compare: {
            title: 'Am I on track? See how you compare',
            body: 'After each answer, see how other candidates answered the same question. Your performance page tracks accuracy by subject and by day, and the weekly leaderboard shows where you stand.',
        },
    },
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
    pricing: {
        heading: 'Simple plans',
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
