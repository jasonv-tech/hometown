import { useMemo, useState, type ReactElement } from 'react';
import { motion } from 'framer-motion';
import { IconChevronDown as ChevronDown } from '@/components/icons';
import { PageShell } from '@/components/layouts/PageShell';
import { fadeIn, listItem, listStagger } from '@/lib/motion';
import type { PortalPageProps } from '@/types/user';
import { DocCard } from '@/web/components/verification/DocCard';
import { StatusHero } from '@/web/components/verification/StatusHero';
import { useVerification, type Verification } from '@/web/components/verification/useVerification';
import {
    DOC_TYPES,
    readPageData,
    SUBTITLE,
    type DocKind,
    type VerificationDocument,
} from '@/web/components/verification/verificationData';

/** The newest document of each kind. */
function newestByType(docs: VerificationDocument[]): Partial<Record<string, VerificationDocument>> {
    const map: Partial<Record<string, VerificationDocument>> = {};
    for (const d of docs) map[d.type] ??= d;
    return map;
}

function Cards({
    kinds,
    byType,
    v,
}: {
    kinds: DocKind[];
    byType: Partial<Record<string, VerificationDocument>>;
    v: Verification;
}): ReactElement[] {
    return kinds.map((kind) => (
        <DocCard
            key={kind.key}
            kind={kind}
            doc={byType[kind.key]}
            busy={v.busyType === kind.key}
            onUpload={(file) => void v.upload(kind.key, file)}
            onWithdraw={(doc) => void v.withdraw(doc)}
        />
    ));
}

/** A verified pro sees what is on file; the other upload spots wait behind one line. */
function MoreDocuments({ children }: { children: ReactElement[] }): ReactElement {
    return (
        <details className="group mt-4 rounded-xl border border-border bg-card">
            <summary className="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 px-4 text-sm font-medium text-foreground [&::-webkit-details-marker]:hidden">
                Add another document
                <ChevronDown
                    className="h-4 w-4 text-muted-foreground transition-transform group-open:rotate-180"
                    aria-hidden="true"
                />
            </summary>
            <div className="grid grid-cols-1 gap-4 border-t border-border p-4 md:grid-cols-2">{children}</div>
        </details>
    );
}

export default function ContractorVerification({ user, profileContext }: PortalPageProps): ReactElement {
    const [initial] = useState(readPageData);
    const v = useVerification(initial);
    const byType = useMemo(() => newestByType(v.docs), [v.docs]);
    const verified = v.status === 'verified';
    const onFile = verified ? DOC_TYPES.filter((dt) => byType[dt.key]) : DOC_TYPES;
    const others = verified ? DOC_TYPES.filter((dt) => !byType[dt.key]) : [];
    // A pro the team verified without documents has nothing on file to point to.
    const subtitle = verified && onFile.length === 0 ? 'Our team verified your business.' : SUBTITLE[v.status];

    return (
        <>
            {v.ConfirmDialog}
            <PageShell
                user={user}
                profileContext={profileContext}
                currentPage="contractor-verification"
                title="Verification"
                subtitle={subtitle}
            >
                <motion.div variants={fadeIn} initial="hidden" animate="visible" className="mb-4">
                    {/* Set by the team's last review; nothing on this page changes it. */}
                    <StatusHero status={v.status} rejectionReason={initial.rejectionReason} />
                </motion.div>
                <motion.div
                    variants={listStagger}
                    initial="hidden"
                    animate="visible"
                    className="grid grid-cols-1 gap-4 md:grid-cols-2"
                >
                    {Cards({ kinds: onFile, byType, v }).map((card) => (
                        <motion.div key={card.key} variants={listItem}>
                            {card}
                        </motion.div>
                    ))}
                </motion.div>
                {others.length > 0 && <MoreDocuments>{Cards({ kinds: others, byType, v })}</MoreDocuments>}
            </PageShell>
        </>
    );
}
