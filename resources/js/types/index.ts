import type { LucideIcon } from 'lucide-vue-next';

export interface Auth {
    canManageContent: boolean;
    /** Admin role: small Delete buttons in the student app. */
    isAdmin?: boolean;
    /** The device limit is on: Settings shows Devices. */
    deviceLimit?: boolean;
    /** Name of the admin viewing the app as this student (read-only), or null. */
    impersonator?: string | null;
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export interface Exam {
    id: number;
    name: string;
    slug: string;
    /** Name of the Qbank the exam belongs to, used to group the switcher. */
    qbank?: string | null;
}
/** Community and app-store links configured in config/services.php. */
export interface CommunityLinks {
    whatsapp: string | null;
    play_store: string | null;
    whatsapp_chat?: string | null;
}
/** Company details from config/legal.php; null while unset. */
export interface CompanyDetails {
    address: string | null;
    email: string | null;
    phone: string | null;
    /** Social pages that are set (https only): facebook, instagram, linkedin. */
    social?: Partial<Record<'facebook' | 'instagram' | 'linkedin', string>>;
}
/** A node of the student sidebar, as defined in config/student.php. */
export interface NavNode {
    title: string;
    icon?: string;
    href?: string | null;
    /** Extra paths that keep this node active. */
    match?: string[];
    children?: NavNode[];
    /** Needs a subscription the student does not have. */
    locked?: boolean;
    /** A heading in the sidebar (for example "More"), not a link. */
    section?: string;
    /** The group lists the exam's subjects (Question Bank). */
    subjects?: boolean;
    /** A subject link of the Question Bank group. */
    subject?: boolean;
    /** Main bank MCQs of a subject (or of the whole bank), shown on its row. */
    count?: number;
}
/** Subscription state of the selected exam's Qbank. */
export interface AccessState {
    has_access: boolean;
    qbank: string | null;
}
/** The unfinished practice session offered once after a login (App\Support\ResumePrompt). */
export interface ResumePromptData {
    id: number;
    title: string;
    exam: string | null;
    answered: number;
    total: number;
    href: string;
    new_href: string;
}
export interface SharedData {
    [key: string]: unknown;
    exams: Exam[];
    currentExam: Exam | null;
    navigation: NavNode[];
    links?: CommunityLinks;
    company?: CompanyDetails;
    /** Which public pages of each exam exist (App\\Support\\ExamPage::links), keyed by page ("mrcp-part-1"). */
    publicPages?: Record<string, { page: boolean; demo: boolean; samples: boolean; daily: boolean }>;
    /** Today's seasonal look of the public pages (App\\Support\\SeasonalThemes), or null. */
    season?: {
        theme: 'winter' | 'christmas' | 'new-year' | 'ramadan' | 'eid' | 'spring' | 'summer' | 'autumn';
        name: string;
        year: number;
        message?: string | null;
    } | null;
    access?: AccessState | null;
    flash?: { status: string | null; welcome?: PurchaseWelcomeData | null };
    resumePrompt?: ResumePromptData | null;
    /** The AI tutor (Claude) is on when an API key is configured. */
    ai?: { enabled: boolean };
    /** The visitor help chat on the public pages (App\\Services\\HelpChat) is on. */
    helpChat?: boolean;
    /** Unread notifications for the bell of the student app. */
    notifications?: { unread: number } | null;
    /** Copy protection of the student app; watermark is the signed-in student's email and the date. */
    protection?: { enabled: boolean; watermark: string | null };
    /** card: payments by card on Stripe Checkout are on. */
    payments?: { card: boolean; provider?: 'stripe' | null };
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    leaderboard_opt_in?: boolean;
    leaderboard_name?: string | null;
    created_at: string;
    updated_at: string;
}

export type BreadcrumbItemType = BreadcrumbItem;

/** Shown once after a card payment (App\Support\PurchaseWelcome). */
export interface PurchaseWelcomeData {
    qbank: string;
    plan: string | null;
    ends_at: string | null;
    stats: { questions: number; papers: number; chapters: number; images: number };
}
