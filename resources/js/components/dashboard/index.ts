/**
 * Dashboard primitives, shared building blocks for the contractor and client dashboards (and admin once it migrates to
 * the same system). Each tile is its own file under 150 lines for readability.
 */
export { HeroBlock, type HeroAction } from './HeroBlock';
export { KpiCard } from './KpiCard';
export { AiBriefBlock } from './AiBriefBlock';
export { QuickStartRow } from './QuickStartRow';
export { useDashboardAiSummary } from './useDashboardAiSummary';
export * from './types';
export * from './utils';

// Contractor-specific blocks
export { EarningsBlock, type EarningsStats } from './contractor/EarningsBlock';
export { JobsInProgressBlock } from './contractor/JobsInProgressBlock';
export { CalendarPeekBlock } from './contractor/CalendarPeekBlock';
export { RecentLeadsBlock } from './contractor/RecentLeadsBlock';
export { TasksBlock } from './contractor/TasksBlock';
export { ReviewsBlock } from './contractor/ReviewsBlock';

// Client-specific blocks
export { NextAppointmentBlock } from './client/NextAppointmentBlock';
export { OutstandingInvoicesBlock } from './client/OutstandingInvoicesBlock';
export { FavoriteProsBlock } from './client/FavoriteProsBlock';
export { RebookServicesBlock } from './client/RebookServicesBlock';
export { PendingReviewsBlock } from './client/PendingReviewsBlock';
export { ActivityFeedBlock } from './client/ActivityFeedBlock';
export { BecomeContractorBlock } from './client/BecomeContractorBlock';
export { ConnectedProsBlock, type ConnectedCompany } from './client/ConnectedProsBlock';
export { FinishJoiningBlock, type PendingInvite } from './client/FinishJoiningBlock';
