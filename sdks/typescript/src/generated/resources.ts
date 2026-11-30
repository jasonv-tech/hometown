// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT
// Generated from the Hometown API contract 2026-10-05. Do not edit.

import type { RequestOptions } from '../options.ts';
import type { Transport } from '../transport.ts';
import type * as Models from './models.ts';

/** Calls on the account. */
export class AccountResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * The account and key making the call.
   */
  retrieve(options: RequestOptions = {}): Promise<Models.Account> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/me',
        idempotent: false,
      },
      options,
    );
  }
}

/** Calls on app. */
export class AppResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Disconnect the app.
   *
   * An app with an OAuth token ends its own access to the pro. The developer receives
   * app.uninstalled.
   */
  disconnect(options: RequestOptions = {}): Promise<void> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/app/disconnect',
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of appointments.list(). */
export interface AppointmentsListParams {
  readonly limit?: number | undefined;
  /**
   * The id of the last item of the previous page.
   */
  readonly starting_after?: string | undefined;
}

/** Calls on appointments. */
export class AppointmentsResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Cancel an appointment.
   *
   * Cancels it as the pro. Needs the `schedule:write` scope.
   */
  cancel(id: string, options: RequestOptions = {}): Promise<void> {
    return this.#transport.request(
      {
        method: 'DELETE',
        path: '/appointments/{id}',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Book an appointment.
   *
   * Refused with 409 slot_unavailable outside the working hours or over another booking. Needs the
   * `schedule:write` scope.
   */
  create(body: Models.WriteAppointment, options: RequestOptions = {}): Promise<Models.Appointment> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/appointments',
        body,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Get an appointment.
   *
   * One appointment. Needs the `schedule:read` scope.
   */
  retrieve(id: string, options: RequestOptions = {}): Promise<Models.Appointment> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/appointments/{id}',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * List appointments.
   *
   * The company's appointments, newest first. Needs the `schedule:read` scope.
   */
  list(params: AppointmentsListParams = {}, options: RequestOptions = {}): Promise<Models.AppointmentList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/appointments',
        query: params,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Update an appointment.
   *
   * Changes the details or the contact phone. Needs the `schedule:write` scope.
   */
  update(id: string, options: RequestOptions = {}): Promise<Models.Appointment> {
    return this.#transport.request(
      {
        method: 'PATCH',
        path: '/appointments/{id}',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of availability.retrieve(). */
export interface AvailabilityRetrieveParams {
  readonly from?: string | undefined;
  readonly to?: string | undefined;
}

/** Calls on availability. */
export class AvailabilityResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Get availability.
   *
   * The weekly hours and what is booked or blocked between from and to. Needs the `schedule:read`
   * scope.
   */
  retrieve(params: AvailabilityRetrieveParams = {}, options: RequestOptions = {}): Promise<Models.Availability> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/availability',
        query: params,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Set the weekly hours.
   *
   * Replaces the weekly hours. Needs the `schedule:write` scope.
   */
  put(body: Models.WriteAvailability, options: RequestOptions = {}): Promise<Models.Availability> {
    return this.#transport.request(
      {
        method: 'PUT',
        path: '/availability',
        body,
        idempotent: false,
      },
      options,
    );
  }
}

/** Calls on the balance. */
export class BalanceResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Credits available, by lot.
   */
  retrieve(options: RequestOptions = {}): Promise<Models.Balance> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/balance',
        idempotent: false,
      },
      options,
    );
  }
}

/** Calls on billing. */
export class BillingResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Open a Checkout page.
   *
   * Opens a Stripe Checkout page to buy a credit pack, the Business plan or the Records add-on. Send
   * the buyer to `url`. Credits arrive when the invoice is paid, a few seconds after the payment,
   * and never when the page returns. Needs a live key with the `billing:manage` scope and a billing
   * profile with the legal name, address and country, which the dashboard keeps. A plan the account
   * already has answers 409 `plan_active`; while a page for a plan is open, the same page is
   * returned.
   */
  createCheckout(body: Models.CreateCheckoutSession, options: RequestOptions = {}): Promise<Models.CheckoutSession> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/billing/checkout',
        body,
        idempotent: true,
      },
      options,
    );
  }
}

/** Calls on block offs. */
export class BlockOffsResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Block time.
   *
   * A time no one can book. Needs the `schedule:write` scope.
   */
  create(body: Models.WriteBlockOff, options: RequestOptions = {}): Promise<Models.BlockOff> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/block-offs',
        body,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Remove a block-off.
   *
   * Frees the time. Needs the `schedule:write` scope.
   */
  delete(id: string, options: RequestOptions = {}): Promise<void> {
    return this.#transport.request(
      {
        method: 'DELETE',
        path: '/block-offs/{id}',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * List block-offs.
   *
   * Times the pro blocked. Needs the `schedule:read` scope.
   */
  list(options: RequestOptions = {}): Promise<void> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/block-offs',
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of connections.list(). */
export interface ConnectionsListParams {
  readonly limit?: number | undefined;
  /**
   * The id of the last item of the previous page.
   */
  readonly starting_after?: string | undefined;
}

/** Calls on connections. */
export class ConnectionsResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * List connections.
   *
   * The pros the pro is connected to. Needs the `social:read` scope.
   */
  list(params: ConnectionsListParams = {}, options: RequestOptions = {}): Promise<Models.ConnectionList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/connections',
        query: params,
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of contractorEstimates.list(). */
export interface ContractorEstimatesListParams {
  readonly limit?: number | undefined;
  /**
   * The id of the last item of the previous page.
   */
  readonly starting_after?: string | undefined;
}

/** Calls on contractor estimates. */
export class ContractorEstimatesResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Draft an estimate.
   *
   * A draft the pro reviews in the app before sending. Needs the `estimates:write` scope.
   */
  create(body: Models.WriteContractorEstimate, options: RequestOptions = {}): Promise<Models.ContractorEstimate> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/contractor-estimates',
        body,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Get one of the pro's estimates.
   *
   * One estimate of the pro. Needs the `estimates:read` scope.
   */
  retrieve(id: string, options: RequestOptions = {}): Promise<Models.ContractorEstimate> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/contractor-estimates/{id}',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * List estimates.
   *
   * The estimates the pro sent or drafted. Needs the `estimates:read` scope.
   */
  list(
    params: ContractorEstimatesListParams = {},
    options: RequestOptions = {},
  ): Promise<Models.ContractorEstimateList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/contractor-estimates',
        query: params,
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of customers.listEstimates(). */
export interface CustomersListEstimatesParams {
  readonly limit?: number | undefined;
  /**
   * The id of the last item of the previous page.
   */
  readonly starting_after?: string | undefined;
}

/** Query parameters of customers.list(). */
export interface CustomersListParams {
  readonly limit?: number | undefined;
  /**
   * The id of the last item of the previous page.
   */
  readonly starting_after?: string | undefined;
  /**
   * Only the customer with this external_id.
   */
  readonly external_id?: string | undefined;
}

/** Calls on customers. */
export class CustomersResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Create a customer.
   *
   * external_id is your own id for the customer and is unique in each environment. Phone and email
   * are stored encrypted. Customers and records share a cap of 50,000 per environment. Needs the
   * Records add-on and the `customers:write` scope.
   */
  create(body: Models.CreateCustomer, options: RequestOptions = {}): Promise<Models.Customer> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/customers',
        body,
        idempotent: true,
      },
      options,
    );
  }

  /**
   * Delete a customer.
   *
   * The customer is erased at once with its phone and email. Estimates linked to it stay and lose
   * the link. Needs the Records add-on and the `customers:write` scope.
   */
  delete(id: string, options: RequestOptions = {}): Promise<void> {
    return this.#transport.request(
      {
        method: 'DELETE',
        path: '/customers/{id}',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Get a customer.
   *
   * Needs the Records add-on and the `customers:write` scope.
   */
  retrieve(id: string, options: RequestOptions = {}): Promise<Models.Customer> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/customers/{id}',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * List a customer's estimates.
   *
   * Estimates created with this customer_id, and their follow-ups, newest first. Needs the Records
   * add-on and the `customers:write` scope.
   */
  listEstimates(
    id: string,
    params: CustomersListEstimatesParams = {},
    options: RequestOptions = {},
  ): Promise<Models.EstimateList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/customers/{id}/estimates',
        pathParams: { id },
        query: params,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * List customers.
   *
   * The customers of the key's environment, newest first. Needs the Records add-on and the
   * `customers:write` scope.
   */
  list(params: CustomersListParams = {}, options: RequestOptions = {}): Promise<Models.CustomerList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/customers',
        query: params,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Update a customer.
   *
   * Send only the fields to change; null clears a field. Needs the Records add-on and the
   * `customers:write` scope.
   */
  update(id: string, body: Models.UpdateCustomer, options: RequestOptions = {}): Promise<Models.Customer> {
    return this.#transport.request(
      {
        method: 'PATCH',
        path: '/customers/{id}',
        pathParams: { id },
        body,
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of estimates.list(). */
export interface EstimatesListParams {
  readonly limit?: number | undefined;
  /**
   * The id of the last estimate of the previous page.
   */
  readonly starting_after?: string | undefined;
  readonly status?: 'priced' | 'needs_detail' | 'unsupported' | 'unclear' | 'processing' | 'failed' | undefined;
  readonly from?: string | undefined;
  readonly to?: string | undefined;
}

/** Calls on estimates. */
export class EstimatesResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Estimate a job.
   *
   * 10 credits for text or a conversation, 25 with photos. A priced, needs_detail, unsupported or
   * unclear answer spends them; any 4xx or 5xx does not. A test key never spends credits; input.text
   * starting with `sandbox:` answers from the sandbox.
   */
  create(body: Models.CreateEstimate, options: RequestOptions = {}): Promise<Models.Estimate> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/estimates',
        body,
        idempotent: true,
      },
      options,
    );
  }

  /**
   * Delete an estimate.
   *
   * Deletes the estimate, its follow-ups and everything they held, at once. A follow-up carries the
   * text of the estimate it answers, so it is deleted with it. Deleting a follow-up leaves the
   * estimate it answered.
   */
  delete(id: string, options: RequestOptions = {}): Promise<void> {
    return this.#transport.request(
      {
        method: 'DELETE',
        path: '/estimates/{id}',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Answer an estimate's question and estimate again.
   *
   * 5 credits. The earlier exchange is carried over; send only what the customer says now.
   */
  followUp(id: string, body: Models.FollowUp, options: RequestOptions = {}): Promise<Models.Estimate> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/estimates/{id}/follow-up',
        pathParams: { id },
        body,
        idempotent: true,
      },
      options,
    );
  }

  /**
   * Get an estimate.
   */
  retrieve(id: string, options: RequestOptions = {}): Promise<Models.Estimate> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/estimates/{id}',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * List estimates, newest first.
   */
  list(params: EstimatesListParams = {}, options: RequestOptions = {}): Promise<Models.EstimateList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/estimates',
        query: params,
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of events.list(). */
export interface EventsListParams {
  readonly limit?: number | undefined;
  /**
   * The id of the last item of the previous page.
   */
  readonly starting_after?: string | undefined;
  /**
   * New types may be added; ignore a type you do not handle.
   */
  readonly type?:
    | 'estimate.completed'
    | 'estimate.failed'
    | 'credits.low'
    | 'credits.exhausted'
    | 'api_key.rotated'
    | 'api_key.expiring'
    | 'api_key.suspicious_activity'
    | 'webhook.test'
    | (string & {})
    | undefined;
}

/** Calls on events. */
export class EventsResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Get an event and its deliveries.
   *
   * The event as receivers got it, and every delivery attempt with what the endpoint answered.
   */
  retrieve(id: string, options: RequestOptions = {}): Promise<Models.EventWithDeliveries> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/events/{id}',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * List events, newest first.
   *
   * Events of the key's environment from the last 30 days.
   */
  list(params: EventsListParams = {}, options: RequestOptions = {}): Promise<Models.EventList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/events',
        query: params,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Send an event again.
   *
   * Sends the event again with the same body and Hometown-Event-Id. By default it goes to every
   * active endpoint that listens to its type. With endpoint, it goes only to that endpoint, if it is
   * active. An event older than 30 days answers 422 event_not_redeliverable, or 404 not_found once
   * it has been deleted.
   */
  redeliver(id: string, body?: Models.RedeliverEvent, options: RequestOptions = {}): Promise<Models.Redelivery> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/events/{id}/redeliver',
        pathParams: { id },
        body,
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of feed.list(). */
export interface FeedListParams {
  readonly limit?: number | undefined;
  /**
   * The id of the last item of the previous page.
   */
  readonly starting_after?: string | undefined;
  readonly tab?: 'following' | 'discover' | undefined;
}

/** Calls on feed. */
export class FeedResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Post.
   *
   * Every post made through the API is moderated before it shows; the answer is 202 with
   * moderation_status pending. Ten social writes a minute. Needs the `social:write` scope.
   */
  createPost(body: Models.WritePost, options: RequestOptions = {}): Promise<Models.Post> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/feed/posts',
        body,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Delete a post.
   *
   * One of the pro's posts. Needs the `social:write` scope.
   */
  deletePost(id: string, options: RequestOptions = {}): Promise<void> {
    return this.#transport.request(
      {
        method: 'DELETE',
        path: '/feed/posts/{id}',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Get a post.
   *
   * A published post, or one of the pro's. Needs the `social:read` scope.
   */
  retrievePost(id: string, options: RequestOptions = {}): Promise<Models.Post> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/feed/posts/{id}',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * List the feed.
   *
   * Published posts, from connections (following) or everyone (discover). Needs the `social:read`
   * scope.
   */
  list(params: FeedListParams = {}, options: RequestOptions = {}): Promise<Models.PostList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/feed',
        query: params,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * React.
   *
   * Reacts to a published post. Needs the `social:write` scope.
   */
  react(id: string, body: Models.WriteReaction, options: RequestOptions = {}): Promise<Models.Reaction> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/feed/posts/{id}/reactions',
        pathParams: { id },
        body,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Remove a reaction.
   *
   * Takes the pro's reaction back. Needs the `social:write` scope.
   */
  removeReaction(id: string, kind: string, options: RequestOptions = {}): Promise<void> {
    return this.#transport.request(
      {
        method: 'DELETE',
        path: '/feed/posts/{id}/reactions/{kind}',
        pathParams: { id, kind },
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of invoices.list(). */
export interface InvoicesListParams {
  readonly limit?: number | undefined;
  /**
   * The id of the last item of the previous page.
   */
  readonly starting_after?: string | undefined;
}

/** Calls on invoices. */
export class InvoicesResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Get an invoice.
   *
   * One invoice of the pro. Needs the `estimates:read` scope.
   */
  retrieve(id: string, options: RequestOptions = {}): Promise<Models.Invoice> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/invoices/{id}',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * List invoices.
   *
   * The pro's invoices, newest first. Needs the `estimates:read` scope.
   */
  list(params: InvoicesListParams = {}, options: RequestOptions = {}): Promise<Models.InvoiceList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/invoices',
        query: params,
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of jobs.list(). */
export interface JobsListParams {
  readonly limit?: number | undefined;
  /**
   * The id of the last item of the previous page.
   */
  readonly starting_after?: string | undefined;
  readonly updated_since?: string | undefined;
}

/** Calls on jobs. */
export class JobsResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Create a job.
   *
   * A job in the pro's app; scheduled_at without an offset is read in the company's time zone. Needs
   * the `jobs:write` scope.
   */
  create(body: Models.WriteJob, options: RequestOptions = {}): Promise<Models.Job> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/jobs',
        body,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Get a job.
   *
   * One job of the pro. Needs the `jobs:read` scope.
   */
  retrieve(id: string, options: RequestOptions = {}): Promise<Models.Job> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/jobs/{id}',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * List a job's photos.
   *
   * Signed links, valid for 15 minutes. Needs the `jobs:read` scope.
   */
  listPhotos(id: string, options: RequestOptions = {}): Promise<void> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/jobs/{id}/photos',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * List jobs.
   *
   * The pro's jobs, newest first. Needs the `jobs:read` scope.
   */
  list(params: JobsListParams = {}, options: RequestOptions = {}): Promise<Models.JobList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/jobs',
        query: params,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Update a job.
   *
   * Changes the fields sent. Needs the `jobs:write` scope.
   */
  update(id: string, body: Models.WriteJob, options: RequestOptions = {}): Promise<Models.Job> {
    return this.#transport.request(
      {
        method: 'PATCH',
        path: '/jobs/{id}',
        pathParams: { id },
        body,
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of mileage.list(). */
export interface MileageListParams {
  readonly limit?: number | undefined;
  /**
   * The id of the last item of the previous page.
   */
  readonly starting_after?: string | undefined;
}

/** Calls on mileage. */
export class MileageResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * List mileage.
   *
   * The pro's trips, newest first. Needs the `estimates:read` scope.
   */
  list(params: MileageListParams = {}, options: RequestOptions = {}): Promise<Models.MileageList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/mileage',
        query: params,
        idempotent: false,
      },
      options,
    );
  }
}

/** Calls on plugins. */
export class PluginsResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * List a plugin's installs.
   *
   * The last 100 businesses that installed one of your plugins, with the scopes each granted.
   * Developer accounts only. Needs the `plugins:read` scope.
   */
  listInstalls(id: string, options: RequestOptions = {}): Promise<Models.PluginInstallList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/plugins/{id}/installs',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Send a plugin version for review.
   *
   * Review takes up to ten business days. Developer accounts only. Needs the `plugins:write` scope.
   */
  submitVersion(
    id: string,
    body: Models.WritePluginSubmission,
    options: RequestOptions = {},
  ): Promise<Models.PluginSubmission> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/plugins/{id}/submissions',
        pathParams: { id },
        body,
        idempotent: false,
      },
      options,
    );
  }
}

/** Calls on profile. */
export class ProfileResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Get the profile.
   *
   * The pro's public profile. Needs the `social:read` scope.
   */
  retrieve(options: RequestOptions = {}): Promise<Models.Profile> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/profile',
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Update the profile.
   *
   * Changes the fields sent. Needs the `social:write` scope.
   */
  update(body: Models.WriteProfile, options: RequestOptions = {}): Promise<Models.Profile> {
    return this.#transport.request(
      {
        method: 'PATCH',
        path: '/profile',
        body,
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of receipts.list(). */
export interface ReceiptsListParams {
  readonly limit?: number | undefined;
  /**
   * The id of the last item of the previous page.
   */
  readonly starting_after?: string | undefined;
}

/** Calls on receipts. */
export class ReceiptsResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * List receipts.
   *
   * The pro's receipts, newest first. Needs the `estimates:read` scope.
   */
  list(params: ReceiptsListParams = {}, options: RequestOptions = {}): Promise<Models.ReceiptList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/receipts',
        query: params,
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of records.list(). */
export interface RecordsListParams {
  readonly limit?: number | undefined;
  /**
   * The id of the last record of the previous page.
   */
  readonly starting_after?: string | undefined;
}

/** Calls on records. */
export class RecordsResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Delete a record.
   *
   * The record is erased at once. Needs the Records add-on and the `records:write` scope.
   */
  delete(collection: string, id: string, options: RequestOptions = {}): Promise<void> {
    return this.#transport.request(
      {
        method: 'DELETE',
        path: '/records/{collection}/{id}',
        pathParams: { collection, id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Get a record.
   *
   * Needs the Records add-on and the `records:read` scope.
   */
  retrieve(collection: string, id: string, options: RequestOptions = {}): Promise<Models.StoredRecord> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/records/{collection}/{id}',
        pathParams: { collection, id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * List records.
   *
   * The records of a collection in the key's environment, by id in ascending order. Needs the
   * Records add-on and the `records:read` scope.
   */
  list(collection: string, params: RecordsListParams = {}, options: RequestOptions = {}): Promise<Models.RecordList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/records/{collection}',
        pathParams: { collection },
        query: params,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Create or replace a record.
   *
   * Creates the record, or replaces its payload when updated_at_ms is equal to or later than the
   * stored one. An older write changes nothing and answers with the stored record. The payload is a
   * JSON object of at most 64 KB. Needs the Records add-on and the `records:write` scope.
   */
  put(
    collection: string,
    id: string,
    body: Models.PutRecord,
    options: RequestOptions = {},
  ): Promise<Models.StoredRecord> {
    return this.#transport.request(
      {
        method: 'PUT',
        path: '/records/{collection}/{id}',
        pathParams: { collection, id },
        body,
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of referrals.list(). */
export interface ReferralsListParams {
  readonly limit?: number | undefined;
  /**
   * The id of the last item of the previous page.
   */
  readonly starting_after?: string | undefined;
}

/** Calls on referrals. */
export class ReferralsResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Accept a referral.
   *
   * Takes the job and agrees to its commission. Needs the `social:write` scope.
   */
  accept(id: string, options: RequestOptions = {}): Promise<Models.Referral> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/referrals/{id}/accept',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Refer a job.
   *
   * Hands a job to a connection, with a commission of at most 20 %. Needs the `social:write` scope.
   */
  create(body: Models.WriteReferral, options: RequestOptions = {}): Promise<Models.Referral> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/referrals',
        body,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * List referrals.
   *
   * Jobs the pro sent or got from a connection. Needs the `social:read` scope.
   */
  list(params: ReferralsListParams = {}, options: RequestOptions = {}): Promise<Models.ReferralList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/referrals',
        query: params,
        idempotent: false,
      },
      options,
    );
  }
}

/** Calls on regions. */
export class RegionsResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Regions, their currency, language and time zone.
   */
  list(options: RequestOptions = {}): Promise<Models.RegionList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/regions',
        idempotent: false,
      },
      options,
    );
  }
}

/** Calls on reviews. */
export class ReviewsResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * List Google reviews.
   *
   * The connected profile's reviews as Google gives them, attributed; empty with no connection.
   * Needs the `reviews:read` scope.
   */
  listGoogle(options: RequestOptions = {}): Promise<Models.GoogleReviewList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/reviews/google',
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of tasks.list(). */
export interface TasksListParams {
  readonly region?: string | undefined;
  readonly limit?: number | undefined;
  readonly starting_after?: string | undefined;
}

/** Calls on tasks. */
export class TasksResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * The jobs that can be priced in a region.
   */
  list(params: TasksListParams = {}, options: RequestOptions = {}): Promise<Models.TaskList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/tasks',
        query: params,
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of threads.listMessages(). */
export interface ThreadsListMessagesParams {
  readonly limit?: number | undefined;
  /**
   * The id of the last item of the previous page.
   */
  readonly starting_after?: string | undefined;
}

/** Query parameters of threads.list(). */
export interface ThreadsListParams {
  readonly updated_since?: string | undefined;
}

/** Calls on threads. */
export class ThreadsResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * List messages.
   *
   * The messages the customer sees. Needs the `messages:read` scope.
   */
  listMessages(
    id: string,
    params: ThreadsListMessagesParams = {},
    options: RequestOptions = {},
  ): Promise<Models.ThreadMessageList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/threads/{id}/messages',
        pathParams: { id },
        query: params,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * List conversations.
   *
   * The pro's conversations, without the assistant's actions. Needs the `messages:read` scope.
   */
  list(params: ThreadsListParams = {}, options: RequestOptions = {}): Promise<void> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/threads',
        query: params,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Send a message.
   *
   * Written as the pro; on a text conversation it goes out by SMS. Needs the `messages:write` scope.
   */
  sendMessage(
    id: string,
    body: Models.WriteThreadMessage,
    options: RequestOptions = {},
  ): Promise<Models.ThreadMessage> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/threads/{id}/messages',
        pathParams: { id },
        body,
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of usage.retrieve(). */
export interface UsageRetrieveParams {
  /**
   * First day, in UTC. Defaults to 29 days before today. The range covers at most 90 days.
   */
  readonly from?: string | undefined;
  /**
   * Last day, in UTC, on or after from. Defaults to today.
   */
  readonly to?: string | undefined;
  readonly group_by?: 'day' | 'route' | undefined;
}

/** Calls on usage. */
export class UsageResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Requests, errors, credits and p95 latency, by day or route.
   */
  retrieve(params: UsageRetrieveParams = {}, options: RequestOptions = {}): Promise<Models.Usage> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/usage',
        query: params,
        idempotent: false,
      },
      options,
    );
  }
}

/** Query parameters of webhookEndpoints.list(). */
export interface WebhookEndpointsListParams {
  readonly limit?: number | undefined;
  /**
   * The id of the last item of the previous page.
   */
  readonly starting_after?: string | undefined;
}

/** Calls on webhook endpoints. */
export class WebhookEndpointsResource {
  readonly #transport: Transport;

  /** @internal */
  constructor(transport: Transport) {
    this.#transport = transport;
  }

  /**
   * Create a webhook endpoint.
   *
   * Hometown checks the URL before it is saved. It must use HTTPS on port 443 or 1024 to 65535,
   * resolve to public addresses only and answer without a redirect. An environment has at most 16
   * active endpoints. The answer carries the signing secret, which is not shown again. This
   * operation takes no Idempotency-Key, so the secret is never stored for a replay.
   */
  create(body: Models.CreateWebhookEndpoint, options: RequestOptions = {}): Promise<Models.WebhookEndpoint> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/webhook_endpoints',
        body,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Delete a webhook endpoint.
   *
   * Deliveries still waiting for it are dropped, and its delivery history goes with it.
   */
  delete(id: string, options: RequestOptions = {}): Promise<void> {
    return this.#transport.request(
      {
        method: 'DELETE',
        path: '/webhook_endpoints/{id}',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Get a webhook endpoint.
   */
  retrieve(id: string, options: RequestOptions = {}): Promise<Models.WebhookEndpoint> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/webhook_endpoints/{id}',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * List webhook endpoints.
   *
   * The endpoints of the key's environment, newest first.
   */
  list(params: WebhookEndpointsListParams = {}, options: RequestOptions = {}): Promise<Models.WebhookEndpointList> {
    return this.#transport.request(
      {
        method: 'GET',
        path: '/webhook_endpoints',
        query: params,
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Rotate the signing secret.
   *
   * A new secret signs every delivery from now on. For 24 hours the previous secret signs too, as a
   * second v1 in Hometown-Signature, so receivers can switch without missing an event.
   */
  rotateSecret(id: string, options: RequestOptions = {}): Promise<Models.WebhookEndpoint> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/webhook_endpoints/{id}/rotate_secret',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Send a test event.
   *
   * Sends webhook.test to this endpoint, signed like any event, whatever events it subscribes to and
   * even while it is disabled. It is tried once and never retried; GET the event to read the answer.
   */
  test(id: string, options: RequestOptions = {}): Promise<Models.Event> {
    return this.#transport.request(
      {
        method: 'POST',
        path: '/webhook_endpoints/{id}/test',
        pathParams: { id },
        idempotent: false,
      },
      options,
    );
  }

  /**
   * Update a webhook endpoint.
   *
   * Change the URL, the description or the events, or enable or disable the endpoint. A new URL is
   * checked like on create.
   */
  update(
    id: string,
    body: Models.UpdateWebhookEndpoint,
    options: RequestOptions = {},
  ): Promise<Models.WebhookEndpoint> {
    return this.#transport.request(
      {
        method: 'PATCH',
        path: '/webhook_endpoints/{id}',
        pathParams: { id },
        body,
        idempotent: false,
      },
      options,
    );
  }
}

/** One property per resource; the client extends it. */
export abstract class Resources {
  readonly account: AccountResource;
  readonly app: AppResource;
  readonly appointments: AppointmentsResource;
  readonly availability: AvailabilityResource;
  readonly balance: BalanceResource;
  readonly billing: BillingResource;
  readonly blockOffs: BlockOffsResource;
  readonly connections: ConnectionsResource;
  readonly contractorEstimates: ContractorEstimatesResource;
  readonly customers: CustomersResource;
  readonly estimates: EstimatesResource;
  readonly events: EventsResource;
  readonly feed: FeedResource;
  readonly invoices: InvoicesResource;
  readonly jobs: JobsResource;
  readonly mileage: MileageResource;
  readonly plugins: PluginsResource;
  readonly profile: ProfileResource;
  readonly receipts: ReceiptsResource;
  readonly records: RecordsResource;
  readonly referrals: ReferralsResource;
  readonly regions: RegionsResource;
  readonly reviews: ReviewsResource;
  readonly tasks: TasksResource;
  readonly threads: ThreadsResource;
  readonly usage: UsageResource;
  readonly webhookEndpoints: WebhookEndpointsResource;

  protected constructor(transport: Transport) {
    this.account = new AccountResource(transport);
    this.app = new AppResource(transport);
    this.appointments = new AppointmentsResource(transport);
    this.availability = new AvailabilityResource(transport);
    this.balance = new BalanceResource(transport);
    this.billing = new BillingResource(transport);
    this.blockOffs = new BlockOffsResource(transport);
    this.connections = new ConnectionsResource(transport);
    this.contractorEstimates = new ContractorEstimatesResource(transport);
    this.customers = new CustomersResource(transport);
    this.estimates = new EstimatesResource(transport);
    this.events = new EventsResource(transport);
    this.feed = new FeedResource(transport);
    this.invoices = new InvoicesResource(transport);
    this.jobs = new JobsResource(transport);
    this.mileage = new MileageResource(transport);
    this.plugins = new PluginsResource(transport);
    this.profile = new ProfileResource(transport);
    this.receipts = new ReceiptsResource(transport);
    this.records = new RecordsResource(transport);
    this.referrals = new ReferralsResource(transport);
    this.regions = new RegionsResource(transport);
    this.reviews = new ReviewsResource(transport);
    this.tasks = new TasksResource(transport);
    this.threads = new ThreadsResource(transport);
    this.usage = new UsageResource(transport);
    this.webhookEndpoints = new WebhookEndpointsResource(transport);
  }
}
