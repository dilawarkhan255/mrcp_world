/**
 * The MCQ code a student may see. Codes made by an upload (HTML-GASTRO…-00E25E4FD185,
 * PDF-<hash>-012) are bookkeeping for the editors and mean nothing to students, so they
 * are hidden; a code an editor typed (CARD-014) is kept.
 */
export function studentCode(code: string | null | undefined): string | null {
    return code && !/^(?:HTML|PDF)-/i.test(code) ? code : null;
}
