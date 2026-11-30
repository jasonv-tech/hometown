export type DocType = 'id_front' | 'id_back' | 'business_license' | 'insurance' | 'w9' | 'other';
export type DocStatus = 'pending' | 'approved' | 'rejected';
export type VerificationStatus = 'unverified' | 'under_review' | 'verified' | 'rejected';

export interface VerificationDocument {
    id: number;
    type: DocType;
    status: DocStatus;
    original_name: string | null;
    mime_type: string | null;
    size_bytes: number | null;
    uploaded_at: string | null;
    reviewed_at: string | null;
    rejection_reason: string | null;
    preview_url: string;
}

export interface DocKind {
    key: DocType;
    label: string;
    helper: string;
}

export const DOC_TYPES: DocKind[] = [
    { key: 'id_front', label: 'Government ID (front)', helper: "Driver's license, state ID, or passport." },
    { key: 'id_back', label: 'Government ID (back)', helper: 'Required only if your ID has data on the back.' },
    {
        key: 'business_license',
        label: 'Business license',
        helper: 'Optional but speeds up review for licensed trades.',
    },
    {
        key: 'insurance',
        label: 'Liability insurance',
        helper: 'Optional. Helps for jobs that require proof of insurance.',
    },
    { key: 'w9', label: 'W-9 form', helper: 'Optional. Upload one only if our team asks for it.' },
    { key: 'other', label: 'Other', helper: 'Anything else our team asked you for.' },
];

/** The line under the title says what to do now, which depends on where the pro stands. */
export const SUBTITLE: Record<VerificationStatus, string> = {
    // Nothing tracks when a document expires: the line says only what the pro can do.
    verified: 'Your documents are on file. If one changes, upload the new one here.',
    under_review: 'Our team is reviewing what you sent.',
    rejected: 'Replace the document our team flagged, then send it again.',
    unverified: 'Upload your ID so our team can review it.',
};

export interface VerificationPage {
    status: VerificationStatus;
    rejectionReason: string | null;
    documents: VerificationDocument[];
}

const STATUSES: VerificationStatus[] = ['unverified', 'under_review', 'verified', 'rejected'];

/** What the Blade view printed on the mount point. */
export function readPageData(): VerificationPage {
    const data = document.getElementById('web-app')?.dataset ?? {};
    let documents: VerificationDocument[] = [];
    try {
        documents = JSON.parse(data['documents'] ?? '[]') as VerificationDocument[];
    } catch {
        documents = [];
    }
    const status = STATUSES.find((s) => s === data['verificationStatus']) ?? 'unverified';
    return { status, rejectionReason: data['rejectionReason'] || null, documents };
}
