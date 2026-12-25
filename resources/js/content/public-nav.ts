/**
 * The links of the public site, used by the top bar and the footer, so
 * every page links to the same places. Section links start with "/" so
 * they also work from the legal pages and the exam demos.
 */
export interface PublicLink {
    label: string;
    href: string;
    /** Shown in a small dropdown under the label (the footer's exam links). */
    children?: PublicLink[];
}

export const sectionLinks: PublicLink[] = [
    { label: 'Home', href: '/' },
    { label: 'Features', href: '/#features' },
    { label: 'Subjects', href: '/#subjects' },
    { label: 'Pricing', href: '/#pricing' },
    { label: 'How to subscribe', href: '/how-to-subscribe' },
    { label: 'About', href: '/about' },
];

export const accountLinks: PublicLink[] = [
    { label: 'Log in', href: '/login' },
    { label: 'Subscribe', href: '/#pricing' },
    { label: 'Paying safely', href: '/secure-payment' },
];

export const companyLinks: PublicLink[] = [
    {
        label: 'MRCP Part 1',
        href: '/mrcp-part-1',
        children: [
            { label: 'Question bank', href: '/mrcp-part-1' },
            { label: 'Sample questions', href: '/mrcp-part-1/sample-questions' },
            { label: 'MCQ of the day', href: '/mrcp-part-1/mcq-of-the-day' },
        ],
    },
    {
        label: 'MRCP Part 2',
        href: '/mrcp-part-2',
        children: [
            { label: 'Question bank', href: '/mrcp-part-2' },
            { label: 'Sample questions', href: '/mrcp-part-2/sample-questions' },
            { label: 'MCQ of the day', href: '/mrcp-part-2/mcq-of-the-day' },
        ],
    },
    { label: 'About us', href: '/about' },
    { label: 'How to subscribe', href: '/how-to-subscribe' },
    { label: 'Contact', href: '/contact' },
];

export const legalLinks: PublicLink[] = [
    { label: 'Terms of use', href: '/terms' },
    { label: 'Privacy notice', href: '/privacy' },
    { label: 'Refund policy', href: '/refund-policy' },
    { label: 'Cookie settings', href: '/cookie-settings' },
];
