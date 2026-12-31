export interface LandingExam {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    code: string;
    question_count: number;
    /** Subjects with published MCQs, and published past papers, of the exam's bank. */
    subject_count?: number;
    paper_count?: number;
    /** Published MCQs in published past papers. */
    paper_question_count?: number;
    /** Published free demo MCQs; 0 shows "Demo coming soon". */
    demo_count?: number;
    /** Names of the subjects students can open, in the students' order. */
    subjects?: string[];
    /** The exam's own public page (/mrcp-part-1, /mrcp-part-2), when it has one. */
    page?: string | null;
    /** Its free sample questions page, when it has free demo MCQs. */
    samples?: string | null;
}

/** Real totals shown on the landing page. */
export interface LandingStats {
    questions: number;
    papers: number;
    /** Published MCQs in published past papers. */
    paper_questions?: number;
    chapters: number;
    images: number;
}

export interface LandingPlan {
    id: number;
    name: string;
    /** The Qbank the plan unlocks, and the exams it covers. */
    qbank?: string | null;
    exams?: string[];
    duration?: string;
    duration_days: number;
    price: string;
    amount: string;
    currency: string;
}

/** The plans of one Qbank (for example 3 months and 5 months). */
export interface LandingPlanGroup {
    qbank: string | null;
    exams: string[];
    plans: LandingPlan[];
}

/** A real free-demo MCQ with its answer and the start of its explanation (home page). */
export interface LandingSample {
    id: number;
    exam: string;
    slug: string;
    subject: string | null;
    body_html: string | null;
    options: Record<string, string>;
    correct_option: string;
    explanation_html: string | null;
    /** True when the explanation goes on beyond the excerpt. */
    more: boolean;
    /** The free sample questions page this MCQ is on. */
    samples?: string | null;
    /** Where it comes from: the sample questions set, or the free demo (the fallback). */
    source?: 'sample' | 'demo';
    references: { source: string; title: string; url: string | null; year: string | null }[];
}
