import { useRef, useState, type ReactElement } from 'react';
import { ArrowLeft } from 'lucide-react';
import { motion } from 'framer-motion';
import { fadeIn, listStagger, listItem } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import { clientNavGroups } from '@/components/layouts/clientNav';
import { Card, CardContent } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { useConfirm } from '@/components/ui/ConfirmDialog';
import { usePageProps } from '@/hooks/usePageProps';
import type { PortalPageProps } from '@/types/user';
import Conversation from '@/web/components/client-appointment/Conversation';
import RatingModal from '@/web/components/client-appointment/RatingModal';
import ReviewCard from '@/web/components/client-appointment/ReviewCard';
import StatusCard from '@/web/components/client-appointment/StatusCard';
import { factsOf, type AppointmentDTO, type MessageDTO } from '@/web/components/client-appointment/types';
import { cancellerFor } from '@/web/components/client-appointment/cancel';

const BACK = (
    <Button asChild variant="outline" size="sm">
        <a href="/portal/client/appointments" className="gap-1">
            <ArrowLeft className="h-4 w-4" /> All appointments
        </a>
    </Button>
);

const SHELL = {
    currentPage: 'client-appointments',
    navigation: clientNavGroups,
    homeHref: '/portal/client',
    profileLabel: 'Customer',
} as const;

function Detail({
    appointment,
    user,
    profileContext,
}: PortalPageProps & { appointment: AppointmentDTO }): ReactElement {
    const messages = usePageProps<MessageDTO[]>('messages', []);
    // The street, once given on this page: the ZIP and its ask give way to it.
    const [givenAddress, setGivenAddress] = useState<string | null>(null);
    // An email's "Leave a review" button lands here with ?rate=1.
    const [ratingOpen, setRatingOpen] = useState(
        () => appointment.can_rate === true && new URLSearchParams(window.location.search).get('rate') === '1',
    );
    const composerRef = useRef<HTMLTextAreaElement>(null);
    const { confirm, ConfirmDialog } = useConfirm();
    const facts = factsOf(appointment);
    const cancel = cancellerFor(appointment, facts, confirm);
    const company = appointment.company?.name;

    return (
        <>
            {ConfirmDialog}
            <PageShell
                user={user}
                profileContext={profileContext}
                {...SHELL}
                title={facts.title}
                subtitle={company ? `With ${company}` : undefined}
                breadcrumbs={[{ label: 'Appointments', href: '/portal/client/appointments' }, { label: facts.title }]}
                actions={BACK}
            >
                <div className="grid grid-cols-1 gap-3 lg:grid-cols-3">
                    <motion.div
                        variants={listStagger}
                        initial="hidden"
                        animate="visible"
                        className="space-y-4 lg:col-span-1"
                    >
                        <motion.div variants={listItem}>
                            <StatusCard
                                appointment={appointment}
                                facts={facts}
                                givenAddress={givenAddress}
                                onGivenAddress={setGivenAddress}
                                actions={{
                                    onReview: () => {
                                        setRatingOpen(true);
                                    },
                                    onMessage: () => composerRef.current?.focus(),
                                    onCancel: cancel,
                                }}
                            />
                        </motion.div>
                        {appointment.rating ? (
                            <motion.div variants={listItem}>
                                <ReviewCard rating={appointment.rating} review={appointment.review} />
                            </motion.div>
                        ) : null}
                    </motion.div>
                    <motion.div variants={fadeIn} initial="hidden" animate="visible" className="lg:col-span-2">
                        <Conversation
                            initialMessages={messages}
                            userId={user?.id}
                            appointmentId={appointment.id}
                            proName={facts.proName}
                            ended={facts.ended}
                            completed={appointment.status === 'completed'}
                            composerRef={composerRef}
                        />
                    </motion.div>
                </div>
                {ratingOpen ? (
                    <RatingModal
                        appointmentId={appointment.id}
                        goesPublic={appointment.rating_goes_public !== false}
                        onClose={() => {
                            setRatingOpen(false);
                        }}
                    />
                ) : null}
            </PageShell>
        </>
    );
}

export default function ClientAppointmentDetail(props: PortalPageProps): ReactElement {
    const appointment = usePageProps<AppointmentDTO | null>('appointment', null);
    if (appointment) return <Detail {...props} appointment={appointment} />;
    return (
        <PageShell user={props.user} profileContext={props.profileContext} {...SHELL}>
            <Card>
                <CardContent className="py-4 text-center text-sm text-muted-foreground">
                    Appointment not found.
                </CardContent>
            </Card>
        </PageShell>
    );
}
