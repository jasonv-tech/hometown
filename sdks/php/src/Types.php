<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT
// Generated from the Hometown API contract 2026-10-05. Do not edit.

declare(strict_types=1);

namespace Hometown\Estimator;

/**
 * The objects the API sends and receives, as array shapes with the keys of the wire. Import one into
 * your own PHPDoc with: @phpstan-import-type Estimate from \Hometown\Estimator\Types
 *
 * @phpstan-type Account array{
 *     object?: 'account',
 *     tenant?: array<string, mixed>,
 *     key?: array<string, mixed>,
 *     api_version?: string,
 *     limits?: array<string, mixed>,
 * }
 * @phpstan-type Address array{
 *     line1?: string|null,
 *     line2?: string|null,
 *     city?: string|null,
 *     region?: string|null,
 *     postal_code?: string|null,
 *     country?: string|null,
 * }
 * @phpstan-type Appointment array{
 *     id?: string,
 *     object?: 'appointment',
 *     status?: string,
 *     scheduled_at?: string,
 *     duration_minutes?: int,
 *     details?: string,
 *     contact_phone?: string,
 *     price_min_cents?: int,
 *     price_max_cents?: int,
 *     created_at?: string,
 * }
 * @phpstan-type AppointmentList array{
 *     object: 'list',
 *     data: list<Appointment>,
 *     has_more: bool,
 * }
 * @phpstan-type Availability array{
 *     object?: 'availability',
 *     timezone?: string,
 *     weekly?: AvailabilityWeekly,
 *     busy?: list<AvailabilityBusyInner>,
 * }
 * @phpstan-type AvailabilityBusyInner array{
 *     start?: string,
 *     end?: string,
 *     kind?: 'appointment'|'block_off',
 *     id?: string,
 * }
 * @phpstan-type AvailabilityWeekly array{
 *     days?: list<int>,
 *     windows?: list<AvailabilityWeeklyWindowsInner>,
 * }
 * @phpstan-type AvailabilityWeeklyWindowsInner array{
 *     start?: string,
 *     end?: string,
 * }
 * @phpstan-type Balance array{
 *     object?: 'balance',
 *     available?: int,
 *     lots?: list<BalanceLot>,
 * }
 * @phpstan-type BalanceLot array{
 *     credits_total?: int,
 *     credits_remaining?: int,
 *     expires_at?: string|null,
 *     source?: string,
 * }
 * @phpstan-type BlockOff array{
 *     id?: string,
 *     object?: 'block_off',
 *     reason?: string,
 *     start?: string,
 *     end?: string,
 * }
 * @phpstan-type BusinessCustomer array{
 *     id?: string,
 *     object?: 'customer',
 *     first_name?: string,
 *     last_name?: string,
 *     phone?: string,
 *     email?: string,
 *     address?: string,
 *     notes?: string,
 *     created_at?: string,
 *     updated_at?: string,
 * }
 * @phpstan-type BusinessCustomerList array{
 *     object: 'list',
 *     data: list<BusinessCustomer>,
 *     has_more: bool,
 * }
 * @phpstan-type CheckoutSession array{
 *     id: string,
 *     object: 'checkout_session',
 *     pack: string,
 *     amount_cents: int,
 *     currency: string,
 *     url: string,
 *     expires_at: string,
 * }
 * @phpstan-type Connection array{
 *     id?: string,
 *     object?: 'connection',
 *     name?: string,
 *     company?: string,
 *     since?: string,
 * }
 * @phpstan-type ConnectionList array{
 *     object: 'list',
 *     data: list<Connection>,
 *     has_more: bool,
 * }
 * @phpstan-type ContractorEstimate array{
 *     id?: string,
 *     object?: 'contractor_estimate',
 *     status?: string,
 *     service_title?: string,
 *     price_min_cents?: int,
 *     price_max_cents?: int,
 *     sent_at?: string,
 *     created_at?: string,
 * }
 * @phpstan-type ContractorEstimateList array{
 *     object: 'list',
 *     data: list<ContractorEstimate>,
 *     has_more: bool,
 * }
 * @phpstan-type CreateCheckoutSession array{
 *     pack: string,
 *     success_url: string,
 *     cancel_url: string,
 * }
 * @phpstan-type CreateCustomer array{
 *     external_id: string,
 *     name?: string|null,
 *     phone?: string|null,
 *     email?: string|null,
 *     address?: Address|null,
 *     region_code?: string|null,
 *     notes?: string|null,
 *     metadata?: array<string, string>,
 * }
 * @phpstan-type CreateEstimate array{
 *     input: EstimateInput,
 *     region?: string,
 *     currency?: string,
 *     locale?: string,
 *     hourly_rate?: float,
 *     crew_size?: int,
 *     include_extras?: bool,
 *     mode?: 'sync'|'async',
 *     end_user_id?: string,
 *     metadata?: array<string, string>,
 *     customer_id?: string,
 * }
 * @phpstan-type CreateWebhookEndpoint array{
 *     url: string,
 *     description?: string|null,
 *     events: list<'estimate.completed'|'estimate.failed'|'credits.low'|'credits.exhausted'|'api_key.rotated'|'api_key.expiring'|'api_key.suspicious_activity'>,
 * }
 * @phpstan-type Customer array{
 *     id: string,
 *     object: 'customer',
 *     environment: 'live'|'test',
 *     external_id: string,
 *     name?: string|null,
 *     phone?: string|null,
 *     email?: string|null,
 *     address?: Address|null,
 *     region?: string|null,
 *     notes?: string|null,
 *     metadata?: array<string, mixed>,
 *     estimates_count: int,
 *     created_at: string,
 *     updated_at?: string|null,
 * }
 * @phpstan-type CustomerList array{
 *     object?: 'list',
 *     data?: list<Customer>,
 *     has_more?: bool,
 * }
 * @phpstan-type Delivery array{
 *     endpoint?: string,
 *     attempt?: int,
 *     status_code?: int|null,
 *     error?: string|null,
 *     duration_ms?: int|null,
 *     delivered_at?: string|null,
 *     next_attempt_at?: string|null,
 *     created_at?: string,
 * }
 * @phpstan-type Estimate array{
 *     id: string,
 *     object: 'estimate',
 *     status: string,
 *     environment: 'live'|'test',
 *     region?: string,
 *     currency?: string,
 *     locale?: string,
 *     locale_fallback?: string|null,
 *     task?: EstimateTask|null,
 *     scope?: EstimateScope|null,
 *     labor?: Labor|null,
 *     price?: Price|null,
 *     calendar?: EstimateCalendar|null,
 *     steps?: list<EstimateStep>,
 *     extras?: list<EstimateExtra>,
 *     unpriced?: list<string>,
 *     question?: string|null,
 *     usage?: EstimateUsage,
 *     customer_id?: string,
 *     metadata?: array<string, mixed>,
 *     created_at: string,
 *     error?: EstimateError,
 * }
 * @phpstan-type EstimateCalendar array{
 *     days?: int,
 *     minutes_per_day?: int,
 *     total_minutes?: int,
 * }
 * @phpstan-type EstimateError array{
 *     code: 'model_unavailable'|'unsupported_in_region'|'internal_error',
 *     detail: string,
 * }
 * @phpstan-type EstimateExtra array{
 *     task?: EstimateExtraTask,
 *     labor?: Labor,
 *     price?: Price,
 * }
 * @phpstan-type EstimateExtraTask array{
 *     slug?: string,
 * }
 * @phpstan-type EstimateInput array{
 *     text?: string,
 *     messages?: list<Message>,
 *     images?: list<Image>,
 * }
 * @phpstan-type EstimateList array{
 *     object?: 'list',
 *     data?: list<Estimate>,
 *     has_more?: bool,
 * }
 * @phpstan-type EstimateScope array{
 *     quantity?: float|null,
 *     crew_size?: int|null,
 *     confidence?: string,
 * }
 * @phpstan-type EstimateStep array{
 *     text?: string,
 * }
 * @phpstan-type EstimateTask array{
 *     slug?: string,
 *     trade?: string,
 *     action?: string,
 *     unit?: string,
 *     exact_match?: bool,
 * }
 * @phpstan-type EstimateUsage array{
 *     model_calls?: int,
 *     credits?: int,
 * }
 * @phpstan-type Event array{
 *     id: string,
 *     object: 'event',
 *     type: string,
 *     api_version: string,
 *     environment: 'live'|'test',
 *     created_at: string,
 *     data: EventData,
 * }
 * @phpstan-type EventData array{
 *     object: array<string, mixed>,
 *     previous?: array<string, mixed>,
 *     anomaly?: array<string, mixed>,
 * }
 * @phpstan-type EventList array{
 *     object?: 'list',
 *     data?: list<Event>,
 *     has_more?: bool,
 * }
 * @phpstan-type EventWithDeliveries array{
 *     id: string,
 *     object: 'event',
 *     type: string,
 *     api_version: string,
 *     environment: 'live'|'test',
 *     created_at: string,
 *     data: EventData,
 *     deliveries?: list<Delivery>,
 * }
 * @phpstan-type FieldError array{
 *     param?: string,
 *     code?: string,
 *     detail?: string,
 * }
 * @phpstan-type FollowUp array{
 *     input: FollowUpInput,
 *     region?: string,
 *     currency?: string,
 *     locale?: string,
 *     hourly_rate?: float,
 *     crew_size?: int,
 *     include_extras?: bool,
 *     metadata?: array<string, mixed>,
 * }
 * @phpstan-type FollowUpInput array{
 *     messages: list<Message>,
 * }
 * @phpstan-type GoogleReviewList array{
 *     object?: 'list',
 *     rating?: float,
 *     total?: int,
 *     attribution?: string,
 *     data?: list<GoogleReviewListDataInner>,
 *     has_more?: bool,
 * }
 * @phpstan-type GoogleReviewListDataInner array{
 *     id?: string,
 *     object?: string,
 *     stars?: int,
 *     comment?: string,
 *     reviewer?: string,
 *     reply?: string,
 *     created_at?: string,
 * }
 * @phpstan-type Image array{
 *     data: string,
 *     mime?: string,
 * }
 * @phpstan-type Invoice array{
 *     id?: string,
 *     object?: 'invoice',
 *     status?: string,
 *     total_cents?: int,
 *     discount_cents?: int,
 *     due_at?: string,
 *     sent_at?: string,
 *     paid_at?: string,
 *     created_at?: string,
 * }
 * @phpstan-type InvoiceList array{
 *     object: 'list',
 *     data: list<Invoice>,
 *     has_more: bool,
 * }
 * @phpstan-type Job array{
 *     id?: string,
 *     object?: 'job',
 *     customer?: string,
 *     status?: 'scheduled'|'in_progress'|'completed'|'cancelled'|'pending',
 *     service_title?: string,
 *     scheduled_at?: string,
 *     duration_minutes?: int,
 *     price_min_cents?: int,
 *     price_max_cents?: int,
 *     currency?: string,
 *     photos_count?: int,
 *     external_id?: string,
 *     updated_at?: string,
 *     created_at?: string,
 * }
 * @phpstan-type JobList array{
 *     object: 'list',
 *     data: list<Job>,
 *     has_more: bool,
 * }
 * @phpstan-type Labor array{
 *     hours?: float,
 *     elapsed_hours?: float,
 *     hourly_rate_cents?: int,
 *     rate_source?: 'override'|'tenant'|'typical'|'band',
 *     by_the_hour?: bool,
 * }
 * @phpstan-type Message array{
 *     role: 'customer'|'assistant',
 *     content: string,
 * }
 * @phpstan-type Mileage array{
 *     id?: string,
 *     object?: 'mileage',
 *     miles?: float,
 *     purpose?: string,
 *     started_at?: string,
 *     ended_at?: string,
 * }
 * @phpstan-type MileageList array{
 *     object: 'list',
 *     data: list<Mileage>,
 *     has_more: bool,
 * }
 * @phpstan-type PluginInstall array{
 *     id?: string,
 *     object?: 'plugin_install',
 *     scopes?: list<string>,
 *     installed_at?: string,
 *     revoked_at?: string,
 * }
 * @phpstan-type PluginInstallList array{
 *     object: 'list',
 *     data: list<PluginInstall>,
 *     has_more: bool,
 * }
 * @phpstan-type PluginSubmission array{
 *     id?: string,
 *     object?: 'plugin_submission',
 *     version?: string,
 *     status?: 'draft'|'submitted'|'in_review'|'changes_requested'|'approved'|'rejected',
 *     sla_due_at?: string,
 * }
 * @phpstan-type Post array{
 *     id?: string,
 *     object?: 'post',
 *     body?: string,
 *     visibility?: string,
 *     moderation_status?: 'pending'|'approved'|'rejected'|'flagged_for_review',
 *     mine?: bool,
 *     reactions_count?: int,
 *     published_at?: string,
 *     created_at?: string,
 * }
 * @phpstan-type PostList array{
 *     object: 'list',
 *     data: list<Post>,
 *     has_more: bool,
 * }
 * @phpstan-type Price array{
 *     min_cents?: int,
 *     max_cents?: int,
 * }
 * @phpstan-type Profile array{
 *     object?: 'profile',
 *     headline?: string,
 *     bio?: string,
 *     location?: string,
 * }
 * @phpstan-type PutRecord array{
 *     payload: array<string, mixed>,
 *     updated_at_ms: int,
 * }
 * @phpstan-type Reaction array{
 *     object?: 'reaction',
 *     post?: string,
 *     kind?: string,
 * }
 * @phpstan-type Receipt array{
 *     id?: string,
 *     object?: 'receipt',
 *     vendor?: string,
 *     total_cents?: int,
 *     category?: string,
 *     captured_at?: string,
 * }
 * @phpstan-type ReceiptList array{
 *     object: 'list',
 *     data: list<Receipt>,
 *     has_more: bool,
 * }
 * @phpstan-type Record array{
 *     id: string,
 *     object: 'record',
 *     environment: 'live'|'test',
 *     collection: string,
 *     payload: array<string, mixed>,
 *     updated_at_ms: int,
 *     created_at: string,
 *     updated_at?: string|null,
 * }
 * @phpstan-type RecordList array{
 *     object?: 'list',
 *     data?: list<Record>,
 *     has_more?: bool,
 * }
 * @phpstan-type RedeliverEvent array{
 *     endpoint?: string,
 * }
 * @phpstan-type Redelivery array{
 *     id: string,
 *     object: 'event',
 *     type: string,
 *     api_version: string,
 *     environment: 'live'|'test',
 *     created_at: string,
 *     data: EventData,
 *     deliveries_queued?: int,
 * }
 * @phpstan-type Referral array{
 *     id?: string,
 *     object?: 'referral',
 *     status?: string,
 *     direction?: 'sent'|'received',
 *     appointment?: string,
 *     commission_bps?: int,
 *     reason?: string,
 *     expires_at?: string,
 *     created_at?: string,
 * }
 * @phpstan-type ReferralList array{
 *     object: 'list',
 *     data: list<Referral>,
 *     has_more: bool,
 * }
 * @phpstan-type Region array{
 *     code?: string,
 *     country?: string,
 *     name?: string,
 *     currency?: string,
 *     locale?: string,
 *     timezone?: string,
 *     tasks_priced?: int,
 * }
 * @phpstan-type RegionList array{
 *     object?: 'list',
 *     data?: list<Region>,
 *     has_more?: bool,
 * }
 * @phpstan-type Task array{
 *     slug?: string,
 *     trade?: string,
 *     action?: string,
 *     unit?: string,
 *     label?: string,
 * }
 * @phpstan-type TaskList array{
 *     object?: 'list',
 *     data?: list<Task>,
 *     has_more?: bool,
 * }
 * @phpstan-type Thread array{
 *     id?: string,
 *     object?: 'thread',
 *     channel?: 'sms'|'chat',
 *     updated_at?: string,
 *     created_at?: string,
 * }
 * @phpstan-type ThreadList array{
 *     object: 'list',
 *     data: list<Thread>,
 *     has_more: bool,
 * }
 * @phpstan-type ThreadMessage array{
 *     id?: string,
 *     object?: 'message',
 *     role?: string,
 *     text?: string,
 *     created_at?: string,
 * }
 * @phpstan-type ThreadMessageList array{
 *     object: 'list',
 *     data: list<ThreadMessage>,
 *     has_more: bool,
 * }
 * @phpstan-type UpdateCustomer array{
 *     external_id?: string,
 *     name?: string|null,
 *     phone?: string|null,
 *     email?: string|null,
 *     address?: Address|null,
 *     region_code?: string|null,
 *     notes?: string|null,
 *     metadata?: array<string, string>,
 * }
 * @phpstan-type UpdateWebhookEndpoint array{
 *     url?: string,
 *     description?: string|null,
 *     events?: list<'estimate.completed'|'estimate.failed'|'credits.low'|'credits.exhausted'|'api_key.rotated'|'api_key.expiring'|'api_key.suspicious_activity'>,
 *     status?: 'active'|'disabled',
 * }
 * @phpstan-type Usage array{
 *     object?: 'usage',
 *     from?: string,
 *     to?: string,
 *     data?: list<UsageBucket>,
 * }
 * @phpstan-type UsageBucket array{
 *     day?: string,
 *     route?: string,
 *     requests?: int,
 *     errors?: int,
 *     credits?: int,
 *     p95_latency_ms?: int|null,
 * }
 * @phpstan-type WebhookEndpoint array{
 *     id: string,
 *     object: 'webhook_endpoint',
 *     url: string,
 *     description?: string|null,
 *     events: list<string>,
 *     status: 'active'|'disabled',
 *     disabled_reason?: 'failed_deliveries'|'disabled_by_owner'|null,
 *     environment: 'live'|'test',
 *     api_version: string,
 *     secret?: string,
 *     created_at: string,
 * }
 * @phpstan-type WebhookEndpointList array{
 *     object?: 'list',
 *     data?: list<WebhookEndpoint>,
 *     has_more?: bool,
 * }
 * @phpstan-type WriteAppointment array{
 *     scheduled_at: string,
 *     duration_minutes: int,
 *     details?: string,
 *     contact_phone?: string,
 *     price_min_cents?: int,
 *     price_max_cents?: int,
 * }
 * @phpstan-type WriteAvailability array{
 *     days: list<int>,
 *     windows: list<AvailabilityWeeklyWindowsInner>,
 * }
 * @phpstan-type WriteBlockOff array{
 *     start: string,
 *     end: string,
 *     reason?: string,
 * }
 * @phpstan-type WriteBusinessCustomer array{
 *     first_name?: string,
 *     last_name?: string,
 *     phone?: string,
 *     email?: string,
 *     address?: string,
 *     notes?: string,
 * }
 * @phpstan-type WriteContractorEstimate array{
 *     service_title: string,
 *     service_description?: string,
 *     price_min_cents: int,
 *     price_max_cents: int,
 * }
 * @phpstan-type WriteJob array{
 *     customer?: string,
 *     service_title?: string,
 *     status?: string,
 *     scheduled_at?: string,
 *     duration_minutes?: int,
 *     price_min_cents?: int,
 *     price_max_cents?: int,
 *     notes?: string,
 *     external_id?: string,
 * }
 * @phpstan-type WritePluginSubmission array{
 *     manifest: array<string, mixed>,
 * }
 * @phpstan-type WritePost array{
 *     body: string,
 *     visibility?: 'public'|'connections',
 *     service_title?: string,
 * }
 * @phpstan-type WriteProfile array{
 *     headline?: string,
 *     bio?: string,
 *     location?: string,
 * }
 * @phpstan-type WriteReaction array{
 *     kind: string,
 * }
 * @phpstan-type WriteReferral array{
 *     appointment: string,
 *     to: string,
 *     reason?: string,
 *     commission_bps: int,
 * }
 * @phpstan-type WriteThreadMessage array{
 *     text: string,
 * }
 */
final class Types {}
