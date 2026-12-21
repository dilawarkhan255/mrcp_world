/**
 * The text of a page part for Listen mode: headings, paragraphs, list items and table cells one
 * after another, each ending as a sentence, leaving out anything inside [data-no-read].
 */
export function readableText(root: HTMLElement | null): string {
    if (!root) return '';
    const blocks = Array.from(root.querySelectorAll<HTMLElement>('h1, h2, h3, h4, p, li, td, th')).filter(
        (element) => !element.closest('[data-no-read]') && !element.querySelector('p, li, td, th'),
    );
    return blocks
        .map((element) => (element.textContent ?? '').replace(/\s+/g, ' ').trim())
        .filter(Boolean)
        .map((text) => (/[.!?:]$/.test(text) ? text : text + '.'))
        .join(' ');
}
