/**
 * @fileoverview Types del sistema automático de faltas (strikes)
 */

export type StrikeSeverity = "light" | "medium" | "severe"

export type ViolationType =
    | "comment_profanity" | "rate_limit" | "report_minor" | "discarded_entry"
    | "api_abuse" | "spam" | "copyright" | "vandalism" | "unauthorized_access"
    | "offensive_content"

/** Cuántas faltas activas hay de cada gravedad */
export type StrikeCounts = Record<StrikeSeverity, number>

export interface StrikeRecord {
    id: number,
    type: ViolationType,
    severity: StrikeSeverity,
    attempts: number,
    post: { title: string, url: string | null } | null,
    /** "Y-m-d" */
    created_at: string,
    /** "Y-m-d" */
    expires_at: string,
}

/** settings/strikes */
export interface StrikesProps {
    counts: StrikeCounts,
    limits: StrikeCounts,
    banDays: number,
    months: number,
    strikes: StrikeRecord[],
}

/** auth/banned */
export interface BannedProps {
    ban: { permanent: boolean, until: string | null },
    contact: string,
}
