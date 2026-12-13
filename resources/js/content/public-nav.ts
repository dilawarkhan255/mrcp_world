/**
 * The links of the public site, used by the top bar and the footer, so
 * every page links to the same places. Section links start with "/" so
 * they also work from the legal pages and the exam demos.
 */
export interface PublicLink {
    label: string;
    href: string;
}

export const sectionLinks: PublicLink[] = [
    { label: 'Home', href: '/' },
    { label: 'Features', href: '/#features' },
    { label: 'Subjects', href: '/#subjects' },
    { label: 'Pricing', href: '/#pricing' },
    { label: 'How to buy', href: '/how-to-subscribe' },
    { label: 'FAQ', href: '/#faq' },
    { label: 'About', href: '/about' },
];

export const accountLinks: PublicLink[] = [
    { label: 'Log in', href: '/login' },
    { label: 'Subscribe', href: '/#pricing' },
];

export const companyLinks: PublicLink[] = [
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
