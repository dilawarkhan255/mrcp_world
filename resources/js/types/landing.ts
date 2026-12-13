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
}

/** A real free-demo MCQ with a picture, shown in the hero (never its answer). */
export interface LandingShowcase {
    exam: string;
    slug: string;
    subject: string | null;
    text: string;
    image: string | null;
    options: Record<string, string>;
}

/** Real totals shown on the landing page. */
export interface LandingStats {
    questions: number;
    papers: number;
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

export interface HistogramBucket {
    start: number;
    end: number;
    count: number;
}

export interface LandingHistogram {
    buckets: HistogramBucket[];
    is_sample: boolean;
    candidates: number;
}
