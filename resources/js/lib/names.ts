/** Titles skipped when greeting someone by first name ("Dr Sara Khan" → "Sara"). */
const TITLES = new Set(['dr', 'prof', 'professor', 'mr', 'mrs', 'ms', 'miss', 'mx']);

/** The first name to greet a user with; the full name when it is only a title, empty when there is no name. */
export function firstName(name: string | null | undefined): string {
    const parts = (name ?? '').trim().split(/\s+/).filter(Boolean);
    const first = parts.find((part) => !TITLES.has(part.replace(/\.$/, '').toLowerCase()));
    return first ?? parts.join(' ');
}
