# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
# Generated from the Hometown API contract 2026-10-05. Do not edit.

"""One class per resource of the API. The client extends Resources."""

from __future__ import annotations

from typing import TYPE_CHECKING, Literal, cast

from hometown_estimator._transport import Operation

if TYPE_CHECKING:
    from hometown_estimator._generated import models
    from hometown_estimator._transport import Transport

__all__ = [
    "AccountResource",
    "AppResource",
    "AppointmentsResource",
    "AvailabilityResource",
    "BalanceResource",
    "BillingResource",
    "BlockOffsResource",
    "ConnectionsResource",
    "ContractorEstimatesResource",
    "CustomersResource",
    "EstimatesResource",
    "EventsResource",
    "FeedResource",
    "InvoicesResource",
    "JobsResource",
    "MileageResource",
    "PluginsResource",
    "ProfileResource",
    "ReceiptsResource",
    "RecordsResource",
    "ReferralsResource",
    "RegionsResource",
    "Resources",
    "ReviewsResource",
    "TasksResource",
    "ThreadsResource",
    "UsageResource",
    "WebhookEndpointsResource",
]


class AccountResource:
    """Calls on the account."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def retrieve(
        self,
        *,
        timeout: float | None = None,
    ) -> models.Account:
        """The account and key making the call."""
        answer = self._transport.request(
            Operation(
                "GET",
                "/me",
            ),
            timeout=timeout,
        )
        return cast("models.Account", answer)


class AppResource:
    """Calls on app."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def disconnect(
        self,
        *,
        timeout: float | None = None,
    ) -> None:
        """Disconnect the app.

        An app with an OAuth token ends its own access to the pro. The developer receives
        app.uninstalled.
        """
        self._transport.request(
            Operation(
                "POST",
                "/app/disconnect",
            ),
            timeout=timeout,
        )


class AppointmentsResource:
    """Calls on appointments."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def cancel(
        self,
        appointment_id: str,
        *,
        timeout: float | None = None,
    ) -> None:
        """Cancel an appointment.

        Cancels it as the pro. Needs the `schedule:write` scope.
        """
        self._transport.request(
            Operation(
                "DELETE",
                "/appointments/{id}",
                path_params={"id": appointment_id},
            ),
            timeout=timeout,
        )

    def create(
        self,
        body: models.WriteAppointment,
        *,
        timeout: float | None = None,
    ) -> models.Appointment:
        """Book an appointment.

        Refused with 409 slot_unavailable outside the working hours or over another booking. Needs the
        `schedule:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/appointments",
                body=body,
            ),
            timeout=timeout,
        )
        return cast("models.Appointment", answer)

    def retrieve(
        self,
        appointment_id: str,
        *,
        timeout: float | None = None,
    ) -> models.Appointment:
        """Get an appointment.

        One appointment. Needs the `schedule:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/appointments/{id}",
                path_params={"id": appointment_id},
            ),
            timeout=timeout,
        )
        return cast("models.Appointment", answer)

    def list(
        self,
        *,
        limit: int | None = None,
        starting_after: str | None = None,
        timeout: float | None = None,
    ) -> models.AppointmentList:
        """List appointments.

        The company's appointments, newest first. Needs the `schedule:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/appointments",
                query={"limit": limit, "starting_after": starting_after},
            ),
            timeout=timeout,
        )
        return cast("models.AppointmentList", answer)

    def update(
        self,
        appointment_id: str,
        *,
        timeout: float | None = None,
    ) -> models.Appointment:
        """Update an appointment.

        Changes the details or the contact phone. Needs the `schedule:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "PATCH",
                "/appointments/{id}",
                path_params={"id": appointment_id},
            ),
            timeout=timeout,
        )
        return cast("models.Appointment", answer)


class AvailabilityResource:
    """Calls on availability."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def retrieve(
        self,
        *,
        from_: str | None = None,
        to: str | None = None,
        timeout: float | None = None,
    ) -> models.Availability:
        """Get availability.

        The weekly hours and what is booked or blocked between from and to. Needs the `schedule:read`
        scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/availability",
                query={"from": from_, "to": to},
            ),
            timeout=timeout,
        )
        return cast("models.Availability", answer)

    def put(
        self,
        body: models.WriteAvailability,
        *,
        timeout: float | None = None,
    ) -> models.Availability:
        """Set the weekly hours.

        Replaces the weekly hours. Needs the `schedule:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "PUT",
                "/availability",
                body=body,
            ),
            timeout=timeout,
        )
        return cast("models.Availability", answer)


class BalanceResource:
    """Calls on the balance."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def retrieve(
        self,
        *,
        timeout: float | None = None,
    ) -> models.Balance:
        """Credits available, by lot."""
        answer = self._transport.request(
            Operation(
                "GET",
                "/balance",
            ),
            timeout=timeout,
        )
        return cast("models.Balance", answer)


class BillingResource:
    """Calls on billing."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def create_checkout(
        self,
        body: models.CreateCheckoutSession,
        *,
        idempotency_key: str | None = None,
        timeout: float | None = None,
    ) -> models.CheckoutSession:
        """Open a Checkout page.

        Opens a Stripe Checkout page to buy a credit pack, the Business plan or the Records add-on. Send
        the buyer to `url`. Credits arrive when the invoice is paid, a few seconds after the payment,
        and never when the page returns. Needs a live key with the `billing:manage` scope and a billing
        profile with the legal name, address and country, which the dashboard keeps. A plan the account
        already has answers 409 `plan_active`; while a page for a plan is open, the same page is
        returned.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/billing/checkout",
                body=body,
                idempotent=True,
            ),
            idempotency_key=idempotency_key,
            timeout=timeout,
        )
        return cast("models.CheckoutSession", answer)


class BlockOffsResource:
    """Calls on block offs."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def create(
        self,
        body: models.WriteBlockOff,
        *,
        timeout: float | None = None,
    ) -> models.BlockOff:
        """Block time.

        A time no one can book. Needs the `schedule:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/block-offs",
                body=body,
            ),
            timeout=timeout,
        )
        return cast("models.BlockOff", answer)

    def delete(
        self,
        block_off_id: str,
        *,
        timeout: float | None = None,
    ) -> None:
        """Remove a block-off.

        Frees the time. Needs the `schedule:write` scope.
        """
        self._transport.request(
            Operation(
                "DELETE",
                "/block-offs/{id}",
                path_params={"id": block_off_id},
            ),
            timeout=timeout,
        )

    def list(
        self,
        *,
        timeout: float | None = None,
    ) -> None:
        """List block-offs.

        Times the pro blocked. Needs the `schedule:read` scope.
        """
        self._transport.request(
            Operation(
                "GET",
                "/block-offs",
            ),
            timeout=timeout,
        )


class ConnectionsResource:
    """Calls on connections."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def list(
        self,
        *,
        limit: int | None = None,
        starting_after: str | None = None,
        timeout: float | None = None,
    ) -> models.ConnectionList:
        """List connections.

        The pros the pro is connected to. Needs the `social:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/connections",
                query={"limit": limit, "starting_after": starting_after},
            ),
            timeout=timeout,
        )
        return cast("models.ConnectionList", answer)


class ContractorEstimatesResource:
    """Calls on contractor estimates."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def create(
        self,
        body: models.WriteContractorEstimate,
        *,
        timeout: float | None = None,
    ) -> models.ContractorEstimate:
        """Draft an estimate.

        A draft the pro reviews in the app before sending. Needs the `estimates:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/contractor-estimates",
                body=body,
            ),
            timeout=timeout,
        )
        return cast("models.ContractorEstimate", answer)

    def retrieve(
        self,
        contractor_estimate_id: str,
        *,
        timeout: float | None = None,
    ) -> models.ContractorEstimate:
        """Get one of the pro's estimates.

        One estimate of the pro. Needs the `estimates:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/contractor-estimates/{id}",
                path_params={"id": contractor_estimate_id},
            ),
            timeout=timeout,
        )
        return cast("models.ContractorEstimate", answer)

    def list(
        self,
        *,
        limit: int | None = None,
        starting_after: str | None = None,
        timeout: float | None = None,
    ) -> models.ContractorEstimateList:
        """List estimates.

        The estimates the pro sent or drafted. Needs the `estimates:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/contractor-estimates",
                query={"limit": limit, "starting_after": starting_after},
            ),
            timeout=timeout,
        )
        return cast("models.ContractorEstimateList", answer)


class CustomersResource:
    """Calls on customers."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def create(
        self,
        body: models.CreateCustomer,
        *,
        idempotency_key: str | None = None,
        timeout: float | None = None,
    ) -> models.Customer:
        """Create a customer.

        external_id is your own id for the customer and is unique in each environment. Phone and email
        are stored encrypted. Customers and records share a cap of 50,000 per environment. Needs the
        Records add-on and the `customers:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/customers",
                body=body,
                idempotent=True,
            ),
            idempotency_key=idempotency_key,
            timeout=timeout,
        )
        return cast("models.Customer", answer)

    def delete(
        self,
        customer_id: str,
        *,
        timeout: float | None = None,
    ) -> None:
        """Delete a customer.

        The customer is erased at once with its phone and email. Estimates linked to it stay and lose
        the link. Needs the Records add-on and the `customers:write` scope.
        """
        self._transport.request(
            Operation(
                "DELETE",
                "/customers/{id}",
                path_params={"id": customer_id},
            ),
            timeout=timeout,
        )

    def retrieve(
        self,
        customer_id: str,
        *,
        timeout: float | None = None,
    ) -> models.Customer:
        """Get a customer.

        Needs the Records add-on and the `customers:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/customers/{id}",
                path_params={"id": customer_id},
            ),
            timeout=timeout,
        )
        return cast("models.Customer", answer)

    def list_estimates(
        self,
        customer_id: str,
        *,
        limit: int | None = None,
        starting_after: str | None = None,
        timeout: float | None = None,
    ) -> models.EstimateList:
        """List a customer's estimates.

        Estimates created with this customer_id, and their follow-ups, newest first. Needs the Records
        add-on and the `customers:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/customers/{id}/estimates",
                path_params={"id": customer_id},
                query={"limit": limit, "starting_after": starting_after},
            ),
            timeout=timeout,
        )
        return cast("models.EstimateList", answer)

    def list(
        self,
        *,
        limit: int | None = None,
        starting_after: str | None = None,
        external_id: str | None = None,
        timeout: float | None = None,
    ) -> models.CustomerList:
        """List customers.

        The customers of the key's environment, newest first. Needs the Records add-on and the
        `customers:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/customers",
                query={"limit": limit, "starting_after": starting_after, "external_id": external_id},
            ),
            timeout=timeout,
        )
        return cast("models.CustomerList", answer)

    def update(
        self,
        customer_id: str,
        body: models.UpdateCustomer,
        *,
        timeout: float | None = None,
    ) -> models.Customer:
        """Update a customer.

        Send only the fields to change; null clears a field. Needs the Records add-on and the
        `customers:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "PATCH",
                "/customers/{id}",
                path_params={"id": customer_id},
                body=body,
            ),
            timeout=timeout,
        )
        return cast("models.Customer", answer)


class EstimatesResource:
    """Calls on estimates."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def create(
        self,
        body: models.CreateEstimate,
        *,
        idempotency_key: str | None = None,
        timeout: float | None = None,
    ) -> models.Estimate:
        """Estimate a job.

        10 credits for text or a conversation, 25 with photos. A priced, needs_detail, unsupported or
        unclear answer spends them; any 4xx or 5xx does not. A test key never spends credits; input.text
        starting with `sandbox:` answers from the sandbox.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/estimates",
                body=body,
                idempotent=True,
            ),
            idempotency_key=idempotency_key,
            timeout=timeout,
        )
        return cast("models.Estimate", answer)

    def delete(
        self,
        estimate_id: str,
        *,
        timeout: float | None = None,
    ) -> None:
        """Delete an estimate.

        Deletes the estimate, its follow-ups and everything they held, at once. A follow-up carries the
        text of the estimate it answers, so it is deleted with it. Deleting a follow-up leaves the
        estimate it answered.
        """
        self._transport.request(
            Operation(
                "DELETE",
                "/estimates/{id}",
                path_params={"id": estimate_id},
            ),
            timeout=timeout,
        )

    def follow_up(
        self,
        estimate_id: str,
        body: models.FollowUp,
        *,
        idempotency_key: str | None = None,
        timeout: float | None = None,
    ) -> models.Estimate:
        """Answer an estimate's question and estimate again.

        5 credits. The earlier exchange is carried over; send only what the customer says now.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/estimates/{id}/follow-up",
                path_params={"id": estimate_id},
                body=body,
                idempotent=True,
            ),
            idempotency_key=idempotency_key,
            timeout=timeout,
        )
        return cast("models.Estimate", answer)

    def retrieve(
        self,
        estimate_id: str,
        *,
        timeout: float | None = None,
    ) -> models.Estimate:
        """Get an estimate."""
        answer = self._transport.request(
            Operation(
                "GET",
                "/estimates/{id}",
                path_params={"id": estimate_id},
            ),
            timeout=timeout,
        )
        return cast("models.Estimate", answer)

    def list(
        self,
        *,
        limit: int | None = None,
        starting_after: str | None = None,
        status: Literal["priced", "needs_detail", "unsupported", "unclear", "processing", "failed"] | None = None,
        from_: str | None = None,
        to: str | None = None,
        timeout: float | None = None,
    ) -> models.EstimateList:
        """List estimates, newest first."""
        answer = self._transport.request(
            Operation(
                "GET",
                "/estimates",
                query={"limit": limit, "starting_after": starting_after, "status": status, "from": from_, "to": to},
            ),
            timeout=timeout,
        )
        return cast("models.EstimateList", answer)


class EventsResource:
    """Calls on events."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def retrieve(
        self,
        event_id: str,
        *,
        timeout: float | None = None,
    ) -> models.EventWithDeliveries:
        """Get an event and its deliveries.

        The event as receivers got it, and every delivery attempt with what the endpoint answered.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/events/{id}",
                path_params={"id": event_id},
            ),
            timeout=timeout,
        )
        return cast("models.EventWithDeliveries", answer)

    def list(
        self,
        *,
        limit: int | None = None,
        starting_after: str | None = None,
        event_type: str | None = None,
        timeout: float | None = None,
    ) -> models.EventList:
        """List events, newest first.

        Events of the key's environment from the last 30 days.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/events",
                query={"limit": limit, "starting_after": starting_after, "type": event_type},
            ),
            timeout=timeout,
        )
        return cast("models.EventList", answer)

    def redeliver(
        self,
        event_id: str,
        body: models.RedeliverEvent | None = None,
        *,
        timeout: float | None = None,
    ) -> models.Redelivery:
        """Send an event again.

        Sends the event again with the same body and Hometown-Event-Id. By default it goes to every
        active endpoint that listens to its type. With endpoint, it goes only to that endpoint, if it is
        active. An event older than 30 days answers 422 event_not_redeliverable, or 404 not_found once
        it has been deleted.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/events/{id}/redeliver",
                path_params={"id": event_id},
                body=body,
            ),
            timeout=timeout,
        )
        return cast("models.Redelivery", answer)


class FeedResource:
    """Calls on feed."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def create_post(
        self,
        body: models.WritePost,
        *,
        timeout: float | None = None,
    ) -> models.Post:
        """Post.

        Every post made through the API is moderated before it shows; the answer is 202 with
        moderation_status pending. Ten social writes a minute. Needs the `social:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/feed/posts",
                body=body,
            ),
            timeout=timeout,
        )
        return cast("models.Post", answer)

    def delete_post(
        self,
        feed_id: str,
        *,
        timeout: float | None = None,
    ) -> None:
        """Delete a post.

        One of the pro's posts. Needs the `social:write` scope.
        """
        self._transport.request(
            Operation(
                "DELETE",
                "/feed/posts/{id}",
                path_params={"id": feed_id},
            ),
            timeout=timeout,
        )

    def retrieve_post(
        self,
        feed_id: str,
        *,
        timeout: float | None = None,
    ) -> models.Post:
        """Get a post.

        A published post, or one of the pro's. Needs the `social:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/feed/posts/{id}",
                path_params={"id": feed_id},
            ),
            timeout=timeout,
        )
        return cast("models.Post", answer)

    def list(
        self,
        *,
        limit: int | None = None,
        starting_after: str | None = None,
        tab: Literal["following", "discover"] | None = None,
        timeout: float | None = None,
    ) -> models.PostList:
        """List the feed.

        Published posts, from connections (following) or everyone (discover). Needs the `social:read`
        scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/feed",
                query={"limit": limit, "starting_after": starting_after, "tab": tab},
            ),
            timeout=timeout,
        )
        return cast("models.PostList", answer)

    def react(
        self,
        feed_id: str,
        body: models.WriteReaction,
        *,
        timeout: float | None = None,
    ) -> models.Reaction:
        """React.

        Reacts to a published post. Needs the `social:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/feed/posts/{id}/reactions",
                path_params={"id": feed_id},
                body=body,
            ),
            timeout=timeout,
        )
        return cast("models.Reaction", answer)

    def remove_reaction(
        self,
        feed_id: str,
        kind: str,
        *,
        timeout: float | None = None,
    ) -> None:
        """Remove a reaction.

        Takes the pro's reaction back. Needs the `social:write` scope.
        """
        self._transport.request(
            Operation(
                "DELETE",
                "/feed/posts/{id}/reactions/{kind}",
                path_params={"id": feed_id, "kind": kind},
            ),
            timeout=timeout,
        )


class InvoicesResource:
    """Calls on invoices."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def retrieve(
        self,
        invoice_id: str,
        *,
        timeout: float | None = None,
    ) -> models.Invoice:
        """Get an invoice.

        One invoice of the pro. Needs the `estimates:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/invoices/{id}",
                path_params={"id": invoice_id},
            ),
            timeout=timeout,
        )
        return cast("models.Invoice", answer)

    def list(
        self,
        *,
        limit: int | None = None,
        starting_after: str | None = None,
        timeout: float | None = None,
    ) -> models.InvoiceList:
        """List invoices.

        The pro's invoices, newest first. Needs the `estimates:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/invoices",
                query={"limit": limit, "starting_after": starting_after},
            ),
            timeout=timeout,
        )
        return cast("models.InvoiceList", answer)


class JobsResource:
    """Calls on jobs."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def create(
        self,
        body: models.WriteJob,
        *,
        timeout: float | None = None,
    ) -> models.Job:
        """Create a job.

        A job in the pro's app; scheduled_at without an offset is read in the company's time zone. Needs
        the `jobs:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/jobs",
                body=body,
            ),
            timeout=timeout,
        )
        return cast("models.Job", answer)

    def retrieve(
        self,
        job_id: str,
        *,
        timeout: float | None = None,
    ) -> models.Job:
        """Get a job.

        One job of the pro. Needs the `jobs:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/jobs/{id}",
                path_params={"id": job_id},
            ),
            timeout=timeout,
        )
        return cast("models.Job", answer)

    def list_photos(
        self,
        job_id: str,
        *,
        timeout: float | None = None,
    ) -> None:
        """List a job's photos.

        Signed links, valid for 15 minutes. Needs the `jobs:read` scope.
        """
        self._transport.request(
            Operation(
                "GET",
                "/jobs/{id}/photos",
                path_params={"id": job_id},
            ),
            timeout=timeout,
        )

    def list(
        self,
        *,
        limit: int | None = None,
        starting_after: str | None = None,
        updated_since: str | None = None,
        timeout: float | None = None,
    ) -> models.JobList:
        """List jobs.

        The pro's jobs, newest first. Needs the `jobs:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/jobs",
                query={"limit": limit, "starting_after": starting_after, "updated_since": updated_since},
            ),
            timeout=timeout,
        )
        return cast("models.JobList", answer)

    def update(
        self,
        job_id: str,
        body: models.WriteJob,
        *,
        timeout: float | None = None,
    ) -> models.Job:
        """Update a job.

        Changes the fields sent. Needs the `jobs:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "PATCH",
                "/jobs/{id}",
                path_params={"id": job_id},
                body=body,
            ),
            timeout=timeout,
        )
        return cast("models.Job", answer)


class MileageResource:
    """Calls on mileage."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def list(
        self,
        *,
        limit: int | None = None,
        starting_after: str | None = None,
        timeout: float | None = None,
    ) -> models.MileageList:
        """List mileage.

        The pro's trips, newest first. Needs the `estimates:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/mileage",
                query={"limit": limit, "starting_after": starting_after},
            ),
            timeout=timeout,
        )
        return cast("models.MileageList", answer)


class PluginsResource:
    """Calls on plugins."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def list_installs(
        self,
        plugin_id: str,
        *,
        timeout: float | None = None,
    ) -> models.PluginInstallList:
        """List a plugin's installs.

        The last 100 businesses that installed one of your plugins, with the scopes each granted.
        Developer accounts only. Needs the `plugins:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/plugins/{id}/installs",
                path_params={"id": plugin_id},
            ),
            timeout=timeout,
        )
        return cast("models.PluginInstallList", answer)

    def submit_version(
        self,
        plugin_id: str,
        body: models.WritePluginSubmission,
        *,
        timeout: float | None = None,
    ) -> models.PluginSubmission:
        """Send a plugin version for review.

        Review takes up to ten business days. Developer accounts only. Needs the `plugins:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/plugins/{id}/submissions",
                path_params={"id": plugin_id},
                body=body,
            ),
            timeout=timeout,
        )
        return cast("models.PluginSubmission", answer)


class ProfileResource:
    """Calls on profile."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def retrieve(
        self,
        *,
        timeout: float | None = None,
    ) -> models.Profile:
        """Get the profile.

        The pro's public profile. Needs the `social:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/profile",
            ),
            timeout=timeout,
        )
        return cast("models.Profile", answer)

    def update(
        self,
        body: models.WriteProfile,
        *,
        timeout: float | None = None,
    ) -> models.Profile:
        """Update the profile.

        Changes the fields sent. Needs the `social:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "PATCH",
                "/profile",
                body=body,
            ),
            timeout=timeout,
        )
        return cast("models.Profile", answer)


class ReceiptsResource:
    """Calls on receipts."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def list(
        self,
        *,
        limit: int | None = None,
        starting_after: str | None = None,
        timeout: float | None = None,
    ) -> models.ReceiptList:
        """List receipts.

        The pro's receipts, newest first. Needs the `estimates:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/receipts",
                query={"limit": limit, "starting_after": starting_after},
            ),
            timeout=timeout,
        )
        return cast("models.ReceiptList", answer)


class RecordsResource:
    """Calls on records."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def delete(
        self,
        collection: str,
        record_id: str,
        *,
        timeout: float | None = None,
    ) -> None:
        """Delete a record.

        The record is erased at once. Needs the Records add-on and the `records:write` scope.
        """
        self._transport.request(
            Operation(
                "DELETE",
                "/records/{collection}/{id}",
                path_params={"collection": collection, "id": record_id},
            ),
            timeout=timeout,
        )

    def retrieve(
        self,
        collection: str,
        record_id: str,
        *,
        timeout: float | None = None,
    ) -> models.Record:
        """Get a record.

        Needs the Records add-on and the `records:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/records/{collection}/{id}",
                path_params={"collection": collection, "id": record_id},
            ),
            timeout=timeout,
        )
        return cast("models.Record", answer)

    def list(
        self,
        collection: str,
        *,
        limit: int | None = None,
        starting_after: str | None = None,
        timeout: float | None = None,
    ) -> models.RecordList:
        """List records.

        The records of a collection in the key's environment, by id in ascending order. Needs the
        Records add-on and the `records:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/records/{collection}",
                path_params={"collection": collection},
                query={"limit": limit, "starting_after": starting_after},
            ),
            timeout=timeout,
        )
        return cast("models.RecordList", answer)

    def put(
        self,
        collection: str,
        record_id: str,
        body: models.PutRecord,
        *,
        timeout: float | None = None,
    ) -> models.Record:
        """Create or replace a record.

        Creates the record, or replaces its payload when updated_at_ms is equal to or later than the
        stored one. An older write changes nothing and answers with the stored record. The payload is a
        JSON object of at most 64 KB. Needs the Records add-on and the `records:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "PUT",
                "/records/{collection}/{id}",
                path_params={"collection": collection, "id": record_id},
                body=body,
            ),
            timeout=timeout,
        )
        return cast("models.Record", answer)


class ReferralsResource:
    """Calls on referrals."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def accept(
        self,
        referral_id: str,
        *,
        timeout: float | None = None,
    ) -> models.Referral:
        """Accept a referral.

        Takes the job and agrees to its commission. Needs the `social:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/referrals/{id}/accept",
                path_params={"id": referral_id},
            ),
            timeout=timeout,
        )
        return cast("models.Referral", answer)

    def create(
        self,
        body: models.WriteReferral,
        *,
        timeout: float | None = None,
    ) -> models.Referral:
        """Refer a job.

        Hands a job to a connection, with a commission of at most 20 %. Needs the `social:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/referrals",
                body=body,
            ),
            timeout=timeout,
        )
        return cast("models.Referral", answer)

    def list(
        self,
        *,
        limit: int | None = None,
        starting_after: str | None = None,
        timeout: float | None = None,
    ) -> models.ReferralList:
        """List referrals.

        Jobs the pro sent or got from a connection. Needs the `social:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/referrals",
                query={"limit": limit, "starting_after": starting_after},
            ),
            timeout=timeout,
        )
        return cast("models.ReferralList", answer)


class RegionsResource:
    """Calls on regions."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def list(
        self,
        *,
        timeout: float | None = None,
    ) -> models.RegionList:
        """Regions, their currency, language and time zone."""
        answer = self._transport.request(
            Operation(
                "GET",
                "/regions",
            ),
            timeout=timeout,
        )
        return cast("models.RegionList", answer)


class ReviewsResource:
    """Calls on reviews."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def list_google(
        self,
        *,
        timeout: float | None = None,
    ) -> models.GoogleReviewList:
        """List Google reviews.

        The connected profile's reviews as Google gives them, attributed; empty with no connection.
        Needs the `reviews:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/reviews/google",
            ),
            timeout=timeout,
        )
        return cast("models.GoogleReviewList", answer)


class TasksResource:
    """Calls on tasks."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def list(
        self,
        *,
        region: str | None = None,
        limit: int | None = None,
        starting_after: str | None = None,
        timeout: float | None = None,
    ) -> models.TaskList:
        """The jobs that can be priced in a region."""
        answer = self._transport.request(
            Operation(
                "GET",
                "/tasks",
                query={"region": region, "limit": limit, "starting_after": starting_after},
            ),
            timeout=timeout,
        )
        return cast("models.TaskList", answer)


class ThreadsResource:
    """Calls on threads."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def list_messages(
        self,
        thread_id: str,
        *,
        limit: int | None = None,
        starting_after: str | None = None,
        timeout: float | None = None,
    ) -> models.ThreadMessageList:
        """List messages.

        The messages the customer sees. Needs the `messages:read` scope.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/threads/{id}/messages",
                path_params={"id": thread_id},
                query={"limit": limit, "starting_after": starting_after},
            ),
            timeout=timeout,
        )
        return cast("models.ThreadMessageList", answer)

    def list(
        self,
        *,
        updated_since: str | None = None,
        timeout: float | None = None,
    ) -> None:
        """List conversations.

        The pro's conversations, without the assistant's actions. Needs the `messages:read` scope.
        """
        self._transport.request(
            Operation(
                "GET",
                "/threads",
                query={"updated_since": updated_since},
            ),
            timeout=timeout,
        )

    def send_message(
        self,
        thread_id: str,
        body: models.WriteThreadMessage,
        *,
        timeout: float | None = None,
    ) -> models.ThreadMessage:
        """Send a message.

        Written as the pro; on a text conversation it goes out by SMS. Needs the `messages:write` scope.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/threads/{id}/messages",
                path_params={"id": thread_id},
                body=body,
            ),
            timeout=timeout,
        )
        return cast("models.ThreadMessage", answer)


class UsageResource:
    """Calls on usage."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def retrieve(
        self,
        *,
        from_: str | None = None,
        to: str | None = None,
        group_by: Literal["day", "route"] | None = None,
        timeout: float | None = None,
    ) -> models.Usage:
        """Requests, errors, credits and p95 latency, by day or route."""
        answer = self._transport.request(
            Operation(
                "GET",
                "/usage",
                query={"from": from_, "to": to, "group_by": group_by},
            ),
            timeout=timeout,
        )
        return cast("models.Usage", answer)


class WebhookEndpointsResource:
    """Calls on webhook endpoints."""

    def __init__(self, transport: Transport) -> None:
        """Bind the resource to the client's transport."""
        self._transport = transport

    def create(
        self,
        body: models.CreateWebhookEndpoint,
        *,
        timeout: float | None = None,
    ) -> models.WebhookEndpoint:
        """Create a webhook endpoint.

        Hometown checks the URL before it is saved. It must use HTTPS on port 443 or 1024 to 65535,
        resolve to public addresses only and answer without a redirect. An environment has at most 16
        active endpoints. The answer carries the signing secret, which is not shown again. This
        operation takes no Idempotency-Key, so the secret is never stored for a replay.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/webhook_endpoints",
                body=body,
            ),
            timeout=timeout,
        )
        return cast("models.WebhookEndpoint", answer)

    def delete(
        self,
        webhook_endpoint_id: str,
        *,
        timeout: float | None = None,
    ) -> None:
        """Delete a webhook endpoint.

        Deliveries still waiting for it are dropped, and its delivery history goes with it.
        """
        self._transport.request(
            Operation(
                "DELETE",
                "/webhook_endpoints/{id}",
                path_params={"id": webhook_endpoint_id},
            ),
            timeout=timeout,
        )

    def retrieve(
        self,
        webhook_endpoint_id: str,
        *,
        timeout: float | None = None,
    ) -> models.WebhookEndpoint:
        """Get a webhook endpoint."""
        answer = self._transport.request(
            Operation(
                "GET",
                "/webhook_endpoints/{id}",
                path_params={"id": webhook_endpoint_id},
            ),
            timeout=timeout,
        )
        return cast("models.WebhookEndpoint", answer)

    def list(
        self,
        *,
        limit: int | None = None,
        starting_after: str | None = None,
        timeout: float | None = None,
    ) -> models.WebhookEndpointList:
        """List webhook endpoints.

        The endpoints of the key's environment, newest first.
        """
        answer = self._transport.request(
            Operation(
                "GET",
                "/webhook_endpoints",
                query={"limit": limit, "starting_after": starting_after},
            ),
            timeout=timeout,
        )
        return cast("models.WebhookEndpointList", answer)

    def rotate_secret(
        self,
        webhook_endpoint_id: str,
        *,
        timeout: float | None = None,
    ) -> models.WebhookEndpoint:
        """Rotate the signing secret.

        A new secret signs every delivery from now on. For 24 hours the previous secret signs too, as a
        second v1 in Hometown-Signature, so receivers can switch without missing an event.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/webhook_endpoints/{id}/rotate_secret",
                path_params={"id": webhook_endpoint_id},
            ),
            timeout=timeout,
        )
        return cast("models.WebhookEndpoint", answer)

    def test(
        self,
        webhook_endpoint_id: str,
        *,
        timeout: float | None = None,
    ) -> models.Event:
        """Send a test event.

        Sends webhook.test to this endpoint, signed like any event, whatever events it subscribes to and
        even while it is disabled. It is tried once and never retried; GET the event to read the answer.
        """
        answer = self._transport.request(
            Operation(
                "POST",
                "/webhook_endpoints/{id}/test",
                path_params={"id": webhook_endpoint_id},
            ),
            timeout=timeout,
        )
        return cast("models.Event", answer)

    def update(
        self,
        webhook_endpoint_id: str,
        body: models.UpdateWebhookEndpoint,
        *,
        timeout: float | None = None,
    ) -> models.WebhookEndpoint:
        """Update a webhook endpoint.

        Change the URL, the description or the events, or enable or disable the endpoint. A new URL is
        checked like on create.
        """
        answer = self._transport.request(
            Operation(
                "PATCH",
                "/webhook_endpoints/{id}",
                path_params={"id": webhook_endpoint_id},
                body=body,
            ),
            timeout=timeout,
        )
        return cast("models.WebhookEndpoint", answer)


class Resources:
    """One attribute per resource. The client extends it."""

    def __init__(self, transport: Transport) -> None:
        """Create every resource on the same transport."""
        self.account = AccountResource(transport)
        self.app = AppResource(transport)
        self.appointments = AppointmentsResource(transport)
        self.availability = AvailabilityResource(transport)
        self.balance = BalanceResource(transport)
        self.billing = BillingResource(transport)
        self.block_offs = BlockOffsResource(transport)
        self.connections = ConnectionsResource(transport)
        self.contractor_estimates = ContractorEstimatesResource(transport)
        self.customers = CustomersResource(transport)
        self.estimates = EstimatesResource(transport)
        self.events = EventsResource(transport)
        self.feed = FeedResource(transport)
        self.invoices = InvoicesResource(transport)
        self.jobs = JobsResource(transport)
        self.mileage = MileageResource(transport)
        self.plugins = PluginsResource(transport)
        self.profile = ProfileResource(transport)
        self.receipts = ReceiptsResource(transport)
        self.records = RecordsResource(transport)
        self.referrals = ReferralsResource(transport)
        self.regions = RegionsResource(transport)
        self.reviews = ReviewsResource(transport)
        self.tasks = TasksResource(transport)
        self.threads = ThreadsResource(transport)
        self.usage = UsageResource(transport)
        self.webhook_endpoints = WebhookEndpointsResource(transport)
