export interface PageSlice<T> {
    data: T[];
    current_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}
export interface SessionSummary {
    id: number;
    total_questions: number;
    answered_count: number;
    correct_count: number;
    completed_at: string | null;
    created_at?: string;
}
export interface QuestionLabels {
    subject: string | null;
    system: string | null;
    repeats: number;
    reference: string | null;
}
export interface QuestionReference {
    source: string;
    title: string;
    url: string | null;
    year: string | null;
    /** source: the editor's link; nice: the NICE page built from the guidance code; search: a web search for the citation. */
    link?: 'source' | 'nice' | 'search';
}
export interface ImageLink {
    label: string;
    url: string;
}
/** Aggregated answers of every student; null until enough students answered. */
export interface CandidateStats {
    attempts: number;
    correct_percent: number;
    average_seconds: number | null;
    options: Record<string, number>;
    topic_percent: number | null;
}
export interface QuestionResult {
    is_correct: boolean;
    correct_option: string;
    explanation: string | null;
    /** Server-rendered Markdown with raw HTML stripped. */
    explanation_html?: string | null;
    key_points_html?: string | null;
    mnemonics_html?: string | null;
    references?: QuestionReference[];
    youtube_id?: string | null;
    /** Every YouTube link uploaded or added for the MCQ. */
    youtube_links?: { label: string; url: string }[];
    /** Uploaded image links: web addresses or Image Atlas searches (/image-atlas?q=…). */
    image_links?: ImageLink[];
    image_search?: string | null;
    /** Live search links for the search term, shown when no image link was uploaded. */
    image_searches?: { site: string; label: string; url: string }[];
    time_seconds?: number | null;
    candidates?: CandidateStats | null;
    /** Right sidebar resources of this MCQ (App\Services\QuestionResources). */
    resources?: QuestionResources;
    /** When an editor brought the MCQ in line with current guidance (PracticeService::guidelineUpdate). */
    guideline_update?: { date: string; note: string | null } | null;
    /** The MCQ's topic from its upload, shown only after the answer (it often names it). */
    topic?: string | null;
}
export interface QuestionResources {
    textbook: { items: { title: string; summary: string | null; url: string }[]; linked: boolean; subject: string | null };
    atlas: {
        items: { id: number; title: string; diagnosis: string | null; image_url: string; url: string; credit: string | null }[];
        linked: boolean;
    };
    web: { term: string | null; google_images: string | null; youtube: string | null };
}
export interface PracticeQuestion {
    position: number;
    code?: string | null;
    body: string;
    /** Server-rendered Markdown with raw HTML stripped. */
    body_html?: string | null;
    options: Record<string, string>;
    selected_option: string | null;
    is_read?: boolean;
    is_flagged?: boolean;
    labels?: QuestionLabels;
    question_id?: number;
    is_bookmarked?: boolean;
    bookmark_id?: number | null;
    note?: string | null;
    result?: QuestionResult;
}
export interface MockPreset {
    title: string;
    questions: number;
    minutes: number;
}
export interface MockLimits {
    maxQuestions: number;
    maxMinutes: number;
}
export interface MockSession {
    id: number;
    total_questions: number;
    answered_count: number;
    /** Null while the mock runs. */
    correct_count: number | null;
    completed_at: string | null;
    started_at: string | null;
    expires_at: string | null;
    duration_seconds: number | null;
    /** Strict exam mode (every mock since 2027-01-01). */
    strict: boolean;
    strict_warnings: number;
    fail_after: number;
    failed_at: string | null;
    /** Download link of the certificate, when the closed mock earns one. */
    certificate: string | null;
}
/** The full exam a mock paper belongs to (Paper 1 + Paper 2). */
export interface MockFullExamRef {
    id: number;
    paper: number;
    papers: number;
}
export interface FullExamOffer {
    papers: number;
    questions: number;
    minutes: number;
    /** Paper 1 id of the student's full exam that is not finished yet. */
    unfinished: number | null;
}
export interface FullExamPaper {
    id: number;
    paper: number;
    status: 'waiting' | 'running' | 'closed';
    total_questions: number;
    answered_count: number;
    correct_count: number | null;
    percent: number | null;
    minutes_used: number | null;
    minutes_allowed: number;
    /** Failed in strict exam mode (left the exam screen twice). */
    failed: boolean;
}
export interface FullExamResult {
    id: number;
    started_at: string | null;
    papers: FullExamPaper[];
    finished: boolean;
    total: number;
    correct: number;
    percent: number | null;
    minutes: number;
    subjects: { name: string; total: number; correct: number; percent: number }[];
    wrong_count: number;
    /** A paper failed in strict exam mode: the full exam ended. */
    failed: boolean;
    /** Download link of the certificate once both papers closed without failing. */
    certificate: string | null;
}
export interface NavigatorItem {
    position: number;
    answered: boolean;
    read?: boolean;
    flagged?: boolean;
    /** Null while the answer is hidden (an open mock) or unanswered. */
    correct?: boolean | null;
}
export interface ReviewItem {
    id: number;
    body: string;
    options: Record<string, string>;
    student_option: string | null;
    correct_option: string;
    explanation: string | null;
    wrong_count: number;
    last_answered_at: string | null;
}
export interface PerformanceSummary {
    answered: number;
    correct: number;
    accuracy: number;
    sessions: number;
    completed: number;
    mocks: number;
}
export interface TrendPoint {
    day: string;
    answered: number;
    correct: number;
}
export interface CategoryPerformance {
    id: number;
    name: string;
    answered: number;
    correct: number;
    accuracy: number;
}
export interface WeakQuestion {
    id: number;
    body: string;
    wrong_count: number;
}
export interface CommentThread {
    id: number;
    body: string;
    created_at: string | null;
    is_hidden: boolean;
    is_pinned: boolean;
    author: string;
    author_role: string;
    is_mine: boolean;
    question: { id: number; code: string; body: string } | null;
    replies: CommentThread[];
}
export interface CommentQuestion {
    id: number;
    code: string;
    body: string;
}
export interface BookmarkItem {
    id: number;
    question_id: number;
    code: string | null;
    body: string | null;
    category: string | null;
    note: string | null;
    created_at: string | null;
}
