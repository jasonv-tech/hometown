// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT
// Generated from the Hometown API contract 2026-10-05. Do not edit.

export interface Account {
  readonly object?: 'account' | undefined;
  readonly tenant?: Readonly<Record<string, unknown>> | undefined;
  readonly key?: Readonly<Record<string, unknown>> | undefined;
  readonly api_version?: string | undefined;
  readonly limits?: Readonly<Record<string, unknown>> | undefined;
}

export interface Address {
  readonly line1?: string | null | undefined;
  readonly line2?: string | null | undefined;
  readonly city?: string | null | undefined;
  readonly region?: string | null | undefined;
  readonly postal_code?: string | null | undefined;
  readonly country?: string | null | undefined;
}

export interface Appointment {
  readonly id?: string | undefined;
  readonly object?: 'appointment' | undefined;
  readonly status?: string | undefined;
  readonly scheduled_at?: string | undefined;
  readonly duration_minutes?: number | undefined;
  readonly details?: string | undefined;
  readonly contact_phone?: string | undefined;
  readonly price_min_cents?: number | undefined;
  readonly price_max_cents?: number | undefined;
  readonly created_at?: string | undefined;
}

export interface AppointmentList {
  readonly object: 'list';
  readonly data: readonly Appointment[];
  readonly has_more: boolean;
}

export interface Availability {
  readonly object?: 'availability' | undefined;
  readonly timezone?: string | undefined;
  readonly weekly?: AvailabilityWeekly | undefined;
  readonly busy?: readonly AvailabilityBusyInner[] | undefined;
}

export interface AvailabilityBusyInner {
  readonly start?: string | undefined;
  readonly end?: string | undefined;
  readonly kind?: 'appointment' | 'block_off' | undefined;
  readonly id?: string | undefined;
}

export interface AvailabilityWeekly {
  readonly days?: readonly number[] | undefined;
  readonly windows?: readonly AvailabilityWeeklyWindowsInner[] | undefined;
}

export interface AvailabilityWeeklyWindowsInner {
  readonly start?: string | undefined;
  readonly end?: string | undefined;
}

export interface Balance {
  readonly object?: 'balance' | undefined;
  readonly available?: number | undefined;
  readonly lots?: readonly BalanceLot[] | undefined;
}

export interface BalanceLot {
  readonly credits_total?: number | undefined;
  readonly credits_remaining?: number | undefined;
  readonly expires_at?: string | null | undefined;
  readonly source?: string | undefined;
}

export interface BlockOff {
  readonly id?: string | undefined;
  readonly object?: 'block_off' | undefined;
  readonly reason?: string | undefined;
  readonly start?: string | undefined;
  readonly end?: string | undefined;
}

export interface BusinessCustomer {
  readonly id?: string | undefined;
  readonly object?: 'customer' | undefined;
  readonly first_name?: string | undefined;
  readonly last_name?: string | undefined;
  readonly phone?: string | undefined;
  readonly email?: string | undefined;
  readonly address?: string | undefined;
  readonly notes?: string | undefined;
  readonly created_at?: string | undefined;
  readonly updated_at?: string | undefined;
}

export interface BusinessCustomerList {
  readonly object: 'list';
  readonly data: readonly BusinessCustomer[];
  readonly has_more: boolean;
}

export interface CheckoutSession {
  /**
   * Stripe's Checkout Session id.
   */
  readonly id: string;
  readonly object: 'checkout_session';
  /**
   * What the page sells, as requested.
   */
  readonly pack: string;
  /**
   * What the page charges now, in the minor unit of currency, before tax.
   */
  readonly amount_cents: number;
  /**
   * ISO 4217, uppercase.
   */
  readonly currency: string;
  /**
   * The Checkout page. Send the customer here.
   */
  readonly url: string;
  /**
   * After this moment the page no longer accepts a payment.
   */
  readonly expires_at: string;
}

export interface Connection {
  readonly id?: string | undefined;
  readonly object?: 'connection' | undefined;
  readonly name?: string | undefined;
  readonly company?: string | undefined;
  readonly since?: string | undefined;
}

export interface ConnectionList {
  readonly object: 'list';
  readonly data: readonly Connection[];
  readonly has_more: boolean;
}

export interface ContractorEstimate {
  readonly id?: string | undefined;
  readonly object?: 'contractor_estimate' | undefined;
  readonly status?: string | undefined;
  readonly service_title?: string | undefined;
  readonly price_min_cents?: number | undefined;
  readonly price_max_cents?: number | undefined;
  readonly sent_at?: string | undefined;
  readonly created_at?: string | undefined;
}

export interface ContractorEstimateList {
  readonly object: 'list';
  readonly data: readonly ContractorEstimate[];
  readonly has_more: boolean;
}

export interface CreateCheckoutSession {
  /**
   * What to buy: `credits_2500`, `credits_10000` or `credits_50000` (a pack that lasts 12 months),
   * `plan_api_business` (the Business plan) or `addon_records` (the Records add-on). Another value
   * answers 422 `pack_unknown`.
   */
  readonly pack:
    'credits_2500' | 'credits_10000' | 'credits_50000' | 'plan_api_business' | 'addon_records' | (string & {});
  /**
   * Where Stripe sends the customer after paying. HTTPS only.
   */
  readonly success_url: string;
  /**
   * Where Stripe sends the customer who leaves without paying. HTTPS only.
   */
  readonly cancel_url: string;
}

export interface CreateCustomer {
  /**
   * Your id for the customer, unique in each environment.
   */
  readonly external_id: string;
  readonly name?: string | null | undefined;
  /**
   * E.164, like +16015550123.
   */
  readonly phone?: string | null | undefined;
  readonly email?: string | null | undefined;
  readonly address?: Address | null | undefined;
  /**
   * A region from GET /v1/regions.
   */
  readonly region_code?: string | null | undefined;
  readonly notes?: string | null | undefined;
  /**
   * Returned as it was sent.
   */
  readonly metadata?: Readonly<Record<string, string>> | undefined;
}

export interface CreateEstimate {
  readonly input: EstimateInput;
  /**
   * Defaults to the account's region.
   */
  readonly region?: string | undefined;
  /**
   * Must be the region's currency.
   */
  readonly currency?: string | undefined;
  readonly locale?: string | undefined;
  /**
   * Prices at this rate (rate_source override).
   */
  readonly hourly_rate?: number | undefined;
  readonly crew_size?: number | undefined;
  readonly include_extras?: boolean | undefined;
  /**
   * sync answers with the finished estimate. async answers 202 with status processing at once; GET
   * the estimate, or listen for estimate.completed and estimate.failed.
   */
  readonly mode?: 'sync' | 'async' | undefined;
  readonly end_user_id?: string | undefined;
  /**
   * Returned as it was sent; never read by the model.
   */
  readonly metadata?: Readonly<Record<string, string>> | undefined;
  /**
   * Links the estimate to a customer of the Records add-on, in the key's environment. Follow-ups
   * keep the link.
   */
  readonly customer_id?: string | undefined;
}

export interface CreateWebhookEndpoint {
  /**
   * HTTPS, on a host that resolves to a public address, answering without redirects.
   */
  readonly url: string;
  readonly description?: string | null | undefined;
  readonly events: readonly (
    | 'estimate.completed'
    | 'estimate.failed'
    | 'credits.low'
    | 'credits.exhausted'
    | 'api_key.rotated'
    | 'api_key.expiring'
    | 'api_key.suspicious_activity'
  )[];
}

export interface Customer {
  readonly id: string;
  readonly object: 'customer';
  readonly environment: 'live' | 'test';
  readonly external_id: string;
  readonly name?: string | null | undefined;
  readonly phone?: string | null | undefined;
  readonly email?: string | null | undefined;
  readonly address?: Address | null | undefined;
  readonly region?: string | null | undefined;
  readonly notes?: string | null | undefined;
  readonly metadata?: Readonly<Record<string, unknown>> | undefined;
  /**
   * Estimates linked to this customer.
   */
  readonly estimates_count: number;
  readonly created_at: string;
  readonly updated_at?: string | null | undefined;
}

export interface CustomerList {
  readonly object?: 'list' | undefined;
  readonly data?: readonly Customer[] | undefined;
  readonly has_more?: boolean | undefined;
}

export interface Delivery {
  readonly endpoint?: string | undefined;
  readonly attempt?: number | undefined;
  readonly status_code?: number | null | undefined;
  readonly error?: string | null | undefined;
  readonly duration_ms?: number | null | undefined;
  readonly delivered_at?: string | null | undefined;
  readonly next_attempt_at?: string | null | undefined;
  readonly created_at?: string | undefined;
}

export interface Estimate {
  readonly id: string;
  readonly object: 'estimate';
  /**
   * priced, needs_detail, unsupported and unclear are answers. processing and failed occur only with
   * mode async. New values may be added; treat one you do not know as not finished.
   */
  readonly status: 'priced' | 'needs_detail' | 'unsupported' | 'unclear' | 'processing' | 'failed' | (string & {});
  readonly environment: 'live' | 'test';
  readonly region?: string | undefined;
  readonly currency?: string | undefined;
  readonly locale?: string | undefined;
  /**
   * en when at least one line of steps came back in English. Null when every line is in the locale.
   */
  readonly locale_fallback?: string | null | undefined;
  readonly task?: EstimateTask | null | undefined;
  readonly scope?: EstimateScope | null | undefined;
  readonly labor?: Labor | null | undefined;
  readonly price?: Price | null | undefined;
  readonly calendar?: EstimateCalendar | null | undefined;
  readonly steps?: readonly EstimateStep[] | undefined;
  /**
   * Other jobs the customer mentioned, priced alike.
   */
  readonly extras?: readonly EstimateExtra[] | undefined;
  readonly unpriced?: readonly string[] | undefined;
  /**
   * On needs_detail and unclear: what to ask the customer.
   */
  readonly question?: string | null | undefined;
  readonly usage?: EstimateUsage | undefined;
  /**
   * Present when the estimate is linked to a customer.
   */
  readonly customer_id?: string | undefined;
  readonly metadata?: Readonly<Record<string, unknown>> | undefined;
  readonly created_at: string;
  /**
   * Only when status is failed: why an async estimate did not finish. Nothing is charged.
   */
  readonly error?: EstimateError | undefined;
}

export interface EstimateCalendar {
  readonly days?: number | undefined;
  readonly minutes_per_day?: number | undefined;
  readonly total_minutes?: number | undefined;
}

/**
 * Only when status is failed: why an async estimate did not finish. Nothing is charged.
 */
export interface EstimateError {
  readonly code: 'model_unavailable' | 'unsupported_in_region' | 'internal_error';
  readonly detail: string;
}

export interface EstimateExtra {
  readonly task?: EstimateExtraTask | undefined;
  readonly labor?: Labor | undefined;
  readonly price?: Price | undefined;
}

export interface EstimateExtraTask {
  readonly slug?: string | undefined;
}

export interface EstimateInput {
  readonly text?: string | undefined;
  readonly messages?: readonly Message[] | undefined;
  readonly images?: readonly Image[] | undefined;
}

export interface EstimateList {
  readonly object?: 'list' | undefined;
  readonly data?: readonly Estimate[] | undefined;
  readonly has_more?: boolean | undefined;
}

export interface EstimateScope {
  readonly quantity?: number | null | undefined;
  readonly crew_size?: number | null | undefined;
  readonly confidence?: string | undefined;
}

export interface EstimateStep {
  readonly text?: string | undefined;
}

export interface EstimateTask {
  readonly slug?: string | undefined;
  readonly trade?: string | undefined;
  readonly action?: string | undefined;
  readonly unit?: string | undefined;
  readonly exact_match?: boolean | undefined;
}

export interface EstimateUsage {
  readonly model_calls?: number | undefined;
  readonly credits?: number | undefined;
}

export interface Event {
  readonly id: string;
  readonly object: 'event';
  /**
   * New types may be added; ignore a type you do not handle.
   */
  readonly type:
    | 'estimate.completed'
    | 'estimate.failed'
    | 'credits.low'
    | 'credits.exhausted'
    | 'api_key.rotated'
    | 'api_key.expiring'
    | 'api_key.suspicious_activity'
    | 'webhook.test'
    | (string & {});
  readonly api_version: string;
  readonly environment: 'live' | 'test';
  readonly created_at: string;
  /**
   * object is the resource the event is about, as the API returns it: an estimate, a balance, an API
   * key or a webhook endpoint.
   */
  readonly data: EventData;
}

/**
 * object is the resource the event is about, as the API returns it: an estimate, a balance, an API
 * key or a webhook endpoint.
 */
export interface EventData {
  readonly object: Readonly<Record<string, unknown>>;
  /**
   * Only on api_key.rotated: the key it replaces and when that key stops working.
   */
  readonly previous?: Readonly<Record<string, unknown>> | undefined;
  /**
   * Only on api_key.suspicious_activity: the rule that fired, whether the key was paused, and the
   * figures behind it.
   */
  readonly anomaly?: Readonly<Record<string, unknown>> | undefined;
}

export interface EventList {
  readonly object?: 'list' | undefined;
  readonly data?: readonly Event[] | undefined;
  readonly has_more?: boolean | undefined;
}

export interface EventWithDeliveries {
  readonly id: string;
  readonly object: 'event';
  /**
   * New types may be added; ignore a type you do not handle.
   */
  readonly type:
    | 'estimate.completed'
    | 'estimate.failed'
    | 'credits.low'
    | 'credits.exhausted'
    | 'api_key.rotated'
    | 'api_key.expiring'
    | 'api_key.suspicious_activity'
    | 'webhook.test'
    | (string & {});
  readonly api_version: string;
  readonly environment: 'live' | 'test';
  readonly created_at: string;
  /**
   * object is the resource the event is about, as the API returns it: an estimate, a balance, an API
   * key or a webhook endpoint.
   */
  readonly data: EventData;
  readonly deliveries?: readonly Delivery[] | undefined;
}

export interface FieldError {
  readonly param?: string | undefined;
  readonly code?: string | undefined;
  readonly detail?: string | undefined;
}

export interface FollowUp {
  readonly input: FollowUpInput;
  readonly region?: string | undefined;
  readonly currency?: string | undefined;
  readonly locale?: string | undefined;
  readonly hourly_rate?: number | undefined;
  readonly crew_size?: number | undefined;
  readonly include_extras?: boolean | undefined;
  readonly metadata?: Readonly<Record<string, unknown>> | undefined;
}

export interface FollowUpInput {
  readonly messages: readonly Message[];
}

export interface GoogleReviewList {
  readonly object?: 'list' | undefined;
  readonly rating?: number | undefined;
  readonly total?: number | undefined;
  readonly attribution?: string | undefined;
  readonly data?: readonly GoogleReviewListDataInner[] | undefined;
  readonly has_more?: boolean | undefined;
}

export interface GoogleReviewListDataInner {
  readonly id?: string | undefined;
  readonly object?: string | undefined;
  readonly stars?: number | undefined;
  readonly comment?: string | undefined;
  readonly reviewer?: string | undefined;
  readonly reply?: string | undefined;
  readonly created_at?: string | undefined;
}

export interface Image {
  /**
   * Base64 of a JPEG, PNG or WebP, at most 5 MB.
   */
  readonly data: string;
  readonly mime?: string | undefined;
}

export interface Invoice {
  readonly id?: string | undefined;
  readonly object?: 'invoice' | undefined;
  readonly status?: string | undefined;
  readonly total_cents?: number | undefined;
  readonly discount_cents?: number | undefined;
  readonly due_at?: string | undefined;
  readonly sent_at?: string | undefined;
  readonly paid_at?: string | undefined;
  readonly created_at?: string | undefined;
}

export interface InvoiceList {
  readonly object: 'list';
  readonly data: readonly Invoice[];
  readonly has_more: boolean;
}

export interface Job {
  readonly id?: string | undefined;
  readonly object?: 'job' | undefined;
  readonly customer?: string | undefined;
  readonly status?: 'scheduled' | 'in_progress' | 'completed' | 'cancelled' | 'pending' | undefined;
  readonly service_title?: string | undefined;
  readonly scheduled_at?: string | undefined;
  readonly duration_minutes?: number | undefined;
  readonly price_min_cents?: number | undefined;
  readonly price_max_cents?: number | undefined;
  readonly currency?: string | undefined;
  readonly photos_count?: number | undefined;
  readonly external_id?: string | undefined;
  readonly updated_at?: string | undefined;
  readonly created_at?: string | undefined;
}

export interface JobList {
  readonly object: 'list';
  readonly data: readonly Job[];
  readonly has_more: boolean;
}

export interface Labor {
  readonly hours?: number | undefined;
  readonly elapsed_hours?: number | undefined;
  readonly hourly_rate_cents?: number | undefined;
  readonly rate_source?: 'override' | 'tenant' | 'typical' | 'band' | undefined;
  readonly by_the_hour?: boolean | undefined;
}

export interface Message {
  readonly role: 'customer' | 'assistant';
  readonly content: string;
}

export interface Mileage {
  readonly id?: string | undefined;
  readonly object?: 'mileage' | undefined;
  readonly miles?: number | undefined;
  readonly purpose?: string | undefined;
  readonly started_at?: string | undefined;
  readonly ended_at?: string | undefined;
}

export interface MileageList {
  readonly object: 'list';
  readonly data: readonly Mileage[];
  readonly has_more: boolean;
}

export interface PluginInstall {
  readonly id?: string | undefined;
  readonly object?: 'plugin_install' | undefined;
  readonly scopes?: readonly string[] | undefined;
  readonly installed_at?: string | undefined;
  readonly revoked_at?: string | undefined;
}

export interface PluginInstallList {
  readonly object: 'list';
  readonly data: readonly PluginInstall[];
  readonly has_more: boolean;
}

export interface PluginSubmission {
  readonly id?: string | undefined;
  readonly object?: 'plugin_submission' | undefined;
  readonly version?: string | undefined;
  readonly status?: 'draft' | 'submitted' | 'in_review' | 'changes_requested' | 'approved' | 'rejected' | undefined;
  readonly sla_due_at?: string | undefined;
}

export interface Post {
  readonly id?: string | undefined;
  readonly object?: 'post' | undefined;
  readonly body?: string | undefined;
  readonly visibility?: string | undefined;
  readonly moderation_status?: 'pending' | 'approved' | 'rejected' | 'flagged_for_review' | undefined;
  readonly mine?: boolean | undefined;
  readonly reactions_count?: number | undefined;
  readonly published_at?: string | undefined;
  readonly created_at?: string | undefined;
}

export interface PostList {
  readonly object: 'list';
  readonly data: readonly Post[];
  readonly has_more: boolean;
}

export interface Price {
  readonly min_cents?: number | undefined;
  readonly max_cents?: number | undefined;
}

export interface Profile {
  readonly object?: 'profile' | undefined;
  readonly headline?: string | undefined;
  readonly bio?: string | undefined;
  readonly location?: string | undefined;
}

export interface PutRecord {
  /**
   * Any JSON object, at most 64 KB.
   */
  readonly payload: Readonly<Record<string, unknown>>;
  /**
   * When you changed the record, in milliseconds since the Unix epoch, by your clock. The latest
   * write wins.
   */
  readonly updated_at_ms: number;
}

export interface Reaction {
  readonly object?: 'reaction' | undefined;
  readonly post?: string | undefined;
  readonly kind?: string | undefined;
}

export interface Receipt {
  readonly id?: string | undefined;
  readonly object?: 'receipt' | undefined;
  readonly vendor?: string | undefined;
  readonly total_cents?: number | undefined;
  readonly category?: string | undefined;
  readonly captured_at?: string | undefined;
}

export interface ReceiptList {
  readonly object: 'list';
  readonly data: readonly Receipt[];
  readonly has_more: boolean;
}

export interface RecordList {
  readonly object?: 'list' | undefined;
  readonly data?: readonly StoredRecord[] | undefined;
  readonly has_more?: boolean | undefined;
}

export interface RedeliverEvent {
  /**
   * A whe_ id: send to this endpoint only.
   */
  readonly endpoint?: string | undefined;
}

export interface Redelivery {
  readonly id: string;
  readonly object: 'event';
  /**
   * New types may be added; ignore a type you do not handle.
   */
  readonly type:
    | 'estimate.completed'
    | 'estimate.failed'
    | 'credits.low'
    | 'credits.exhausted'
    | 'api_key.rotated'
    | 'api_key.expiring'
    | 'api_key.suspicious_activity'
    | 'webhook.test'
    | (string & {});
  readonly api_version: string;
  readonly environment: 'live' | 'test';
  readonly created_at: string;
  /**
   * object is the resource the event is about, as the API returns it: an estimate, a balance, an API
   * key or a webhook endpoint.
   */
  readonly data: EventData;
  readonly deliveries_queued?: number | undefined;
}

export interface Referral {
  readonly id?: string | undefined;
  readonly object?: 'referral' | undefined;
  readonly status?: string | undefined;
  readonly direction?: 'sent' | 'received' | undefined;
  readonly appointment?: string | undefined;
  readonly commission_bps?: number | undefined;
  readonly reason?: string | undefined;
  readonly expires_at?: string | undefined;
  readonly created_at?: string | undefined;
}

export interface ReferralList {
  readonly object: 'list';
  readonly data: readonly Referral[];
  readonly has_more: boolean;
}

export interface Region {
  readonly code?: string | undefined;
  readonly country?: string | undefined;
  readonly name?: string | undefined;
  readonly currency?: string | undefined;
  readonly locale?: string | undefined;
  readonly timezone?: string | undefined;
  readonly tasks_priced?: number | undefined;
}

export interface RegionList {
  readonly object?: 'list' | undefined;
  readonly data?: readonly Region[] | undefined;
  readonly has_more?: boolean | undefined;
}

export interface StoredRecord {
  readonly id: string;
  readonly object: 'record';
  readonly environment: 'live' | 'test';
  readonly collection: string;
  readonly payload: Readonly<Record<string, unknown>>;
  readonly updated_at_ms: number;
  readonly created_at: string;
  readonly updated_at?: string | null | undefined;
}

export interface Task {
  readonly slug?: string | undefined;
  readonly trade?: string | undefined;
  readonly action?: string | undefined;
  readonly unit?: string | undefined;
  readonly label?: string | undefined;
}

export interface TaskList {
  readonly object?: 'list' | undefined;
  readonly data?: readonly Task[] | undefined;
  readonly has_more?: boolean | undefined;
}

export interface Thread {
  readonly id?: string | undefined;
  readonly object?: 'thread' | undefined;
  readonly channel?: 'sms' | 'chat' | undefined;
  readonly updated_at?: string | undefined;
  readonly created_at?: string | undefined;
}

export interface ThreadList {
  readonly object: 'list';
  readonly data: readonly Thread[];
  readonly has_more: boolean;
}

export interface ThreadMessage {
  readonly id?: string | undefined;
  readonly object?: 'message' | undefined;
  readonly role?: string | undefined;
  readonly text?: string | undefined;
  readonly created_at?: string | undefined;
}

export interface ThreadMessageList {
  readonly object: 'list';
  readonly data: readonly ThreadMessage[];
  readonly has_more: boolean;
}

export interface UpdateCustomer {
  /**
   * Your id for the customer, unique in each environment.
   */
  readonly external_id?: string | undefined;
  readonly name?: string | null | undefined;
  /**
   * E.164, like +16015550123.
   */
  readonly phone?: string | null | undefined;
  readonly email?: string | null | undefined;
  readonly address?: Address | null | undefined;
  /**
   * A region from GET /v1/regions.
   */
  readonly region_code?: string | null | undefined;
  readonly notes?: string | null | undefined;
  /**
   * Returned as it was sent.
   */
  readonly metadata?: Readonly<Record<string, string>> | undefined;
}

export interface UpdateWebhookEndpoint {
  readonly url?: string | undefined;
  readonly description?: string | null | undefined;
  readonly events?:
    | readonly (
        | 'estimate.completed'
        | 'estimate.failed'
        | 'credits.low'
        | 'credits.exhausted'
        | 'api_key.rotated'
        | 'api_key.expiring'
        | 'api_key.suspicious_activity'
      )[]
    | undefined;
  /**
   * active enables a disabled endpoint again, within the limit of 16 per environment.
   */
  readonly status?: 'active' | 'disabled' | undefined;
}

export interface Usage {
  readonly object?: 'usage' | undefined;
  readonly from?: string | undefined;
  readonly to?: string | undefined;
  readonly data?: readonly UsageBucket[] | undefined;
}

export interface UsageBucket {
  readonly day?: string | undefined;
  readonly route?: string | undefined;
  readonly requests?: number | undefined;
  readonly errors?: number | undefined;
  readonly credits?: number | undefined;
  readonly p95_latency_ms?: number | null | undefined;
}

export interface WebhookEndpoint {
  readonly id: string;
  readonly object: 'webhook_endpoint';
  readonly url: string;
  readonly description?: string | null | undefined;
  readonly events: readonly (
    | 'estimate.completed'
    | 'estimate.failed'
    | 'credits.low'
    | 'credits.exhausted'
    | 'api_key.rotated'
    | 'api_key.expiring'
    | 'api_key.suspicious_activity'
    | 'webhook.test'
    | (string & {})
  )[];
  readonly status: 'active' | 'disabled';
  /**
   * failed_deliveries when every retry of a delivery failed; disabled_by_owner when you disabled it.
   */
  readonly disabled_reason?: 'failed_deliveries' | 'disabled_by_owner' | null | undefined;
  readonly environment: 'live' | 'test';
  /**
   * The account's API version when the endpoint was created. Each event's body uses the account's
   * version at the time of the event; read it in the event's api_version.
   */
  readonly api_version: string;
  /**
   * Only in the answer to create and rotate_secret. Store it: it is not shown again.
   */
  readonly secret?: string | undefined;
  readonly created_at: string;
}

export interface WebhookEndpointList {
  readonly object?: 'list' | undefined;
  readonly data?: readonly WebhookEndpoint[] | undefined;
  readonly has_more?: boolean | undefined;
}

export interface WriteAppointment {
  readonly scheduled_at: string;
  readonly duration_minutes: number;
  readonly details?: string | undefined;
  readonly contact_phone?: string | undefined;
  readonly price_min_cents?: number | undefined;
  readonly price_max_cents?: number | undefined;
}

export interface WriteAvailability {
  readonly days: readonly number[];
  readonly windows: readonly AvailabilityWeeklyWindowsInner[];
}

export interface WriteBlockOff {
  readonly start: string;
  readonly end: string;
  readonly reason?: string | undefined;
}

export interface WriteBusinessCustomer {
  readonly first_name?: string | undefined;
  readonly last_name?: string | undefined;
  readonly phone?: string | undefined;
  readonly email?: string | undefined;
  readonly address?: string | undefined;
  readonly notes?: string | undefined;
}

export interface WriteContractorEstimate {
  readonly service_title: string;
  readonly service_description?: string | undefined;
  readonly price_min_cents: number;
  readonly price_max_cents: number;
}

export interface WriteJob {
  readonly customer?: string | undefined;
  readonly service_title?: string | undefined;
  readonly status?: string | undefined;
  readonly scheduled_at?: string | undefined;
  readonly duration_minutes?: number | undefined;
  readonly price_min_cents?: number | undefined;
  readonly price_max_cents?: number | undefined;
  readonly notes?: string | undefined;
  readonly external_id?: string | undefined;
}

export interface WritePluginSubmission {
  /**
   * The plugin manifest, as described in Build a plugin.
   */
  readonly manifest: Readonly<Record<string, unknown>>;
}

export interface WritePost {
  readonly body: string;
  readonly visibility?: 'public' | 'connections' | undefined;
  readonly service_title?: string | undefined;
}

export interface WriteProfile {
  readonly headline?: string | undefined;
  readonly bio?: string | undefined;
  readonly location?: string | undefined;
}

export interface WriteReaction {
  readonly kind: string;
}

export interface WriteReferral {
  readonly appointment: string;
  readonly to: string;
  readonly reason?: string | undefined;
  readonly commission_bps: number;
}

export interface WriteThreadMessage {
  readonly text: string;
}
