# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
# Generated from the Hometown API contract 2026-10-05. Do not edit.

"""The objects the API sends and receives, as TypedDicts: plain dicts, with the keys of the wire."""

from __future__ import annotations

from typing import Literal, NotRequired, TypedDict

__all__ = [
    "Account",
    "Address",
    "Appointment",
    "AppointmentList",
    "Availability",
    "AvailabilityBusyInner",
    "AvailabilityWeekly",
    "AvailabilityWeeklyWindowsInner",
    "Balance",
    "BalanceLot",
    "BlockOff",
    "BusinessCustomer",
    "BusinessCustomerList",
    "CheckoutSession",
    "Connection",
    "ConnectionList",
    "ContractorEstimate",
    "ContractorEstimateList",
    "CreateCheckoutSession",
    "CreateCustomer",
    "CreateEstimate",
    "CreateWebhookEndpoint",
    "Customer",
    "CustomerList",
    "Delivery",
    "Estimate",
    "EstimateCalendar",
    "EstimateError",
    "EstimateExtra",
    "EstimateExtraTask",
    "EstimateInput",
    "EstimateList",
    "EstimateScope",
    "EstimateStep",
    "EstimateTask",
    "EstimateUsage",
    "Event",
    "EventData",
    "EventList",
    "EventWithDeliveries",
    "FieldError",
    "FollowUp",
    "FollowUpInput",
    "GoogleReviewList",
    "GoogleReviewListDataInner",
    "Image",
    "Invoice",
    "InvoiceList",
    "Job",
    "JobList",
    "Labor",
    "Message",
    "Mileage",
    "MileageList",
    "PluginInstall",
    "PluginInstallList",
    "PluginSubmission",
    "Post",
    "PostList",
    "Price",
    "Profile",
    "PutRecord",
    "Reaction",
    "Receipt",
    "ReceiptList",
    "Record",
    "RecordList",
    "RedeliverEvent",
    "Redelivery",
    "Referral",
    "ReferralList",
    "Region",
    "RegionList",
    "Task",
    "TaskList",
    "Thread",
    "ThreadList",
    "ThreadMessage",
    "ThreadMessageList",
    "UpdateCustomer",
    "UpdateWebhookEndpoint",
    "Usage",
    "UsageBucket",
    "WebhookEndpoint",
    "WebhookEndpointList",
    "WriteAppointment",
    "WriteAvailability",
    "WriteBlockOff",
    "WriteBusinessCustomer",
    "WriteContractorEstimate",
    "WriteJob",
    "WritePluginSubmission",
    "WritePost",
    "WriteProfile",
    "WriteReaction",
    "WriteReferral",
    "WriteThreadMessage",
]


class Account(TypedDict):
    """The Account object."""

    object: NotRequired[Literal["account"]]
    tenant: NotRequired[dict[str, object]]
    key: NotRequired[dict[str, object]]
    api_version: NotRequired[str]
    limits: NotRequired[dict[str, object]]


class Address(TypedDict):
    """The Address object."""

    line1: NotRequired[str | None]
    line2: NotRequired[str | None]
    city: NotRequired[str | None]
    region: NotRequired[str | None]
    postal_code: NotRequired[str | None]
    country: NotRequired[str | None]


class Appointment(TypedDict):
    """The Appointment object."""

    id: NotRequired[str]
    object: NotRequired[Literal["appointment"]]
    status: NotRequired[str]
    scheduled_at: NotRequired[str]
    duration_minutes: NotRequired[int]
    details: NotRequired[str]
    contact_phone: NotRequired[str]
    price_min_cents: NotRequired[int]
    price_max_cents: NotRequired[int]
    created_at: NotRequired[str]


class AppointmentList(TypedDict):
    """The AppointmentList object."""

    object: Literal["list"]
    data: list[Appointment]
    has_more: bool


class Availability(TypedDict):
    """The Availability object."""

    object: NotRequired[Literal["availability"]]
    timezone: NotRequired[str]
    weekly: NotRequired[AvailabilityWeekly]
    busy: NotRequired[list[AvailabilityBusyInner]]


class AvailabilityBusyInner(TypedDict):
    """The AvailabilityBusyInner object."""

    start: NotRequired[str]
    end: NotRequired[str]
    kind: NotRequired[Literal["appointment", "block_off"]]
    id: NotRequired[str]


class AvailabilityWeekly(TypedDict):
    """The AvailabilityWeekly object."""

    days: NotRequired[list[int]]
    windows: NotRequired[list[AvailabilityWeeklyWindowsInner]]


class AvailabilityWeeklyWindowsInner(TypedDict):
    """The AvailabilityWeeklyWindowsInner object."""

    start: NotRequired[str]
    end: NotRequired[str]


class Balance(TypedDict):
    """The Balance object."""

    object: NotRequired[Literal["balance"]]
    available: NotRequired[int]
    lots: NotRequired[list[BalanceLot]]


class BalanceLot(TypedDict):
    """The BalanceLot object."""

    credits_total: NotRequired[int]
    credits_remaining: NotRequired[int]
    expires_at: NotRequired[str | None]
    source: NotRequired[str]


class BlockOff(TypedDict):
    """The BlockOff object."""

    id: NotRequired[str]
    object: NotRequired[Literal["block_off"]]
    reason: NotRequired[str]
    start: NotRequired[str]
    end: NotRequired[str]


class BusinessCustomer(TypedDict):
    """The BusinessCustomer object."""

    id: NotRequired[str]
    object: NotRequired[Literal["customer"]]
    first_name: NotRequired[str]
    last_name: NotRequired[str]
    phone: NotRequired[str]
    email: NotRequired[str]
    address: NotRequired[str]
    notes: NotRequired[str]
    created_at: NotRequired[str]
    updated_at: NotRequired[str]


class BusinessCustomerList(TypedDict):
    """The BusinessCustomerList object."""

    object: Literal["list"]
    data: list[BusinessCustomer]
    has_more: bool


class CheckoutSession(TypedDict):
    """The CheckoutSession object."""

    id: str
    """Stripe's Checkout Session id."""
    object: Literal["checkout_session"]
    pack: str
    """What the page sells, as requested."""
    amount_cents: int
    """What the page charges now, in the minor unit of currency, before tax."""
    currency: str
    """ISO 4217, uppercase."""
    url: str
    """The Checkout page. Send the customer here."""
    expires_at: str
    """After this moment the page no longer accepts a payment."""


class Connection(TypedDict):
    """The Connection object."""

    id: NotRequired[str]
    object: NotRequired[Literal["connection"]]
    name: NotRequired[str]
    company: NotRequired[str]
    since: NotRequired[str]


class ConnectionList(TypedDict):
    """The ConnectionList object."""

    object: Literal["list"]
    data: list[Connection]
    has_more: bool


class ContractorEstimate(TypedDict):
    """The ContractorEstimate object."""

    id: NotRequired[str]
    object: NotRequired[Literal["contractor_estimate"]]
    status: NotRequired[str]
    service_title: NotRequired[str]
    price_min_cents: NotRequired[int]
    price_max_cents: NotRequired[int]
    sent_at: NotRequired[str]
    created_at: NotRequired[str]


class ContractorEstimateList(TypedDict):
    """The ContractorEstimateList object."""

    object: Literal["list"]
    data: list[ContractorEstimate]
    has_more: bool


class CreateCheckoutSession(TypedDict):
    """The CreateCheckoutSession object."""

    pack: str
    """What to buy: `credits_2500`, `credits_10000` or `credits_50000` (a pack that lasts 12 months),
    `plan_api_business` (the Business plan) or `addon_records` (the Records add-on). Another value
    answers 422 `pack_unknown`."""
    success_url: str
    """Where Stripe sends the customer after paying. HTTPS only."""
    cancel_url: str
    """Where Stripe sends the customer who leaves without paying. HTTPS only."""


class CreateCustomer(TypedDict):
    """The CreateCustomer object."""

    external_id: str
    """Your id for the customer, unique in each environment."""
    name: NotRequired[str | None]
    phone: NotRequired[str | None]
    """E.164, like +16015550123."""
    email: NotRequired[str | None]
    address: NotRequired[Address | None]
    region_code: NotRequired[str | None]
    """A region from GET /v1/regions."""
    notes: NotRequired[str | None]
    metadata: NotRequired[dict[str, str]]
    """Returned as it was sent."""


class CreateEstimate(TypedDict):
    """The CreateEstimate object."""

    input: EstimateInput
    region: NotRequired[str]
    """Defaults to the account's region."""
    currency: NotRequired[str]
    """Must be the region's currency."""
    locale: NotRequired[str]
    hourly_rate: NotRequired[float]
    """Prices at this rate (rate_source override)."""
    crew_size: NotRequired[int]
    include_extras: NotRequired[bool]
    mode: NotRequired[Literal["sync", "async"]]
    """sync answers with the finished estimate. async answers 202 with status processing at once; GET
    the estimate, or listen for estimate.completed and estimate.failed."""
    end_user_id: NotRequired[str]
    metadata: NotRequired[dict[str, str]]
    """Returned as it was sent; never read by the model."""
    customer_id: NotRequired[str]
    """Links the estimate to a customer of the Records add-on, in the key's environment. Follow-ups
    keep the link."""


class CreateWebhookEndpoint(TypedDict):
    """The CreateWebhookEndpoint object."""

    url: str
    """HTTPS, on a host that resolves to a public address, answering without redirects."""
    description: NotRequired[str | None]
    events: list[
        Literal[
            "estimate.completed",
            "estimate.failed",
            "credits.low",
            "credits.exhausted",
            "api_key.rotated",
            "api_key.expiring",
            "api_key.suspicious_activity",
        ]
    ]


class Customer(TypedDict):
    """The Customer object."""

    id: str
    object: Literal["customer"]
    environment: Literal["live", "test"]
    external_id: str
    name: NotRequired[str | None]
    phone: NotRequired[str | None]
    email: NotRequired[str | None]
    address: NotRequired[Address | None]
    region: NotRequired[str | None]
    notes: NotRequired[str | None]
    metadata: NotRequired[dict[str, object]]
    estimates_count: int
    """Estimates linked to this customer."""
    created_at: str
    updated_at: NotRequired[str | None]


class CustomerList(TypedDict):
    """The CustomerList object."""

    object: NotRequired[Literal["list"]]
    data: NotRequired[list[Customer]]
    has_more: NotRequired[bool]


class Delivery(TypedDict):
    """The Delivery object."""

    endpoint: NotRequired[str]
    attempt: NotRequired[int]
    status_code: NotRequired[int | None]
    error: NotRequired[str | None]
    duration_ms: NotRequired[int | None]
    delivered_at: NotRequired[str | None]
    next_attempt_at: NotRequired[str | None]
    created_at: NotRequired[str]


class Estimate(TypedDict):
    """The Estimate object."""

    id: str
    object: Literal["estimate"]
    status: str
    """priced, needs_detail, unsupported and unclear are answers. processing and failed occur only with
    mode async. New values may be added; treat one you do not know as not finished."""
    environment: Literal["live", "test"]
    region: NotRequired[str]
    currency: NotRequired[str]
    locale: NotRequired[str]
    locale_fallback: NotRequired[str | None]
    """en when at least one line of steps came back in English. Null when every line is in the locale."""
    task: NotRequired[EstimateTask | None]
    scope: NotRequired[EstimateScope | None]
    labor: NotRequired[Labor | None]
    price: NotRequired[Price | None]
    calendar: NotRequired[EstimateCalendar | None]
    steps: NotRequired[list[EstimateStep]]
    extras: NotRequired[list[EstimateExtra]]
    """Other jobs the customer mentioned, priced alike."""
    unpriced: NotRequired[list[str]]
    question: NotRequired[str | None]
    """On needs_detail and unclear: what to ask the customer."""
    usage: NotRequired[EstimateUsage]
    customer_id: NotRequired[str]
    """Present when the estimate is linked to a customer."""
    metadata: NotRequired[dict[str, object]]
    created_at: str
    error: NotRequired[EstimateError]
    """Only when status is failed: why an async estimate did not finish. Nothing is charged."""


class EstimateCalendar(TypedDict):
    """The EstimateCalendar object."""

    days: NotRequired[int]
    minutes_per_day: NotRequired[int]
    total_minutes: NotRequired[int]


class EstimateError(TypedDict):
    """The EstimateError object.

    Only when status is failed: why an async estimate did not finish. Nothing is charged.
    """

    code: Literal["model_unavailable", "unsupported_in_region", "internal_error"]
    detail: str


class EstimateExtra(TypedDict):
    """The EstimateExtra object."""

    task: NotRequired[EstimateExtraTask]
    labor: NotRequired[Labor]
    price: NotRequired[Price]


class EstimateExtraTask(TypedDict):
    """The EstimateExtraTask object."""

    slug: NotRequired[str]


class EstimateInput(TypedDict):
    """The EstimateInput object."""

    text: NotRequired[str]
    messages: NotRequired[list[Message]]
    images: NotRequired[list[Image]]


class EstimateList(TypedDict):
    """The EstimateList object."""

    object: NotRequired[Literal["list"]]
    data: NotRequired[list[Estimate]]
    has_more: NotRequired[bool]


class EstimateScope(TypedDict):
    """The EstimateScope object."""

    quantity: NotRequired[float | None]
    crew_size: NotRequired[int | None]
    confidence: NotRequired[str]


class EstimateStep(TypedDict):
    """The EstimateStep object."""

    text: NotRequired[str]


class EstimateTask(TypedDict):
    """The EstimateTask object."""

    slug: NotRequired[str]
    trade: NotRequired[str]
    action: NotRequired[str]
    unit: NotRequired[str]
    exact_match: NotRequired[bool]


class EstimateUsage(TypedDict):
    """The EstimateUsage object."""

    model_calls: NotRequired[int]
    credits: NotRequired[int]


class Event(TypedDict):
    """The Event object."""

    id: str
    object: Literal["event"]
    type: str
    """New types may be added; ignore a type you do not handle."""
    api_version: str
    environment: Literal["live", "test"]
    created_at: str
    data: EventData
    """object is the resource the event is about, as the API returns it: an estimate, a balance, an API
    key or a webhook endpoint."""


class EventData(TypedDict):
    """The EventData object.

    object is the resource the event is about, as the API returns it: an estimate, a balance, an API
    key or a webhook endpoint.
    """

    object: dict[str, object]
    previous: NotRequired[dict[str, object]]
    """Only on api_key.rotated: the key it replaces and when that key stops working."""
    anomaly: NotRequired[dict[str, object]]
    """Only on api_key.suspicious_activity: the rule that fired, whether the key was paused, and the
    figures behind it."""


class EventList(TypedDict):
    """The EventList object."""

    object: NotRequired[Literal["list"]]
    data: NotRequired[list[Event]]
    has_more: NotRequired[bool]


class EventWithDeliveries(TypedDict):
    """The EventWithDeliveries object."""

    id: str
    object: Literal["event"]
    type: str
    """New types may be added; ignore a type you do not handle."""
    api_version: str
    environment: Literal["live", "test"]
    created_at: str
    data: EventData
    """object is the resource the event is about, as the API returns it: an estimate, a balance, an API
    key or a webhook endpoint."""
    deliveries: NotRequired[list[Delivery]]


class FieldError(TypedDict):
    """The FieldError object."""

    param: NotRequired[str]
    code: NotRequired[str]
    detail: NotRequired[str]


class FollowUp(TypedDict):
    """The FollowUp object."""

    input: FollowUpInput
    region: NotRequired[str]
    currency: NotRequired[str]
    locale: NotRequired[str]
    hourly_rate: NotRequired[float]
    crew_size: NotRequired[int]
    include_extras: NotRequired[bool]
    metadata: NotRequired[dict[str, object]]


class FollowUpInput(TypedDict):
    """The FollowUpInput object."""

    messages: list[Message]


class GoogleReviewList(TypedDict):
    """The GoogleReviewList object."""

    object: NotRequired[Literal["list"]]
    rating: NotRequired[float]
    total: NotRequired[int]
    attribution: NotRequired[str]
    data: NotRequired[list[GoogleReviewListDataInner]]
    has_more: NotRequired[bool]


class GoogleReviewListDataInner(TypedDict):
    """The GoogleReviewListDataInner object."""

    id: NotRequired[str]
    object: NotRequired[str]
    stars: NotRequired[int]
    comment: NotRequired[str]
    reviewer: NotRequired[str]
    reply: NotRequired[str]
    created_at: NotRequired[str]


class Image(TypedDict):
    """The Image object."""

    data: str
    """Base64 of a JPEG, PNG or WebP, at most 5 MB."""
    mime: NotRequired[str]


class Invoice(TypedDict):
    """The Invoice object."""

    id: NotRequired[str]
    object: NotRequired[Literal["invoice"]]
    status: NotRequired[str]
    total_cents: NotRequired[int]
    discount_cents: NotRequired[int]
    due_at: NotRequired[str]
    sent_at: NotRequired[str]
    paid_at: NotRequired[str]
    created_at: NotRequired[str]


class InvoiceList(TypedDict):
    """The InvoiceList object."""

    object: Literal["list"]
    data: list[Invoice]
    has_more: bool


class Job(TypedDict):
    """The Job object."""

    id: NotRequired[str]
    object: NotRequired[Literal["job"]]
    customer: NotRequired[str]
    status: NotRequired[Literal["scheduled", "in_progress", "completed", "cancelled", "pending"]]
    service_title: NotRequired[str]
    scheduled_at: NotRequired[str]
    duration_minutes: NotRequired[int]
    price_min_cents: NotRequired[int]
    price_max_cents: NotRequired[int]
    currency: NotRequired[str]
    photos_count: NotRequired[int]
    external_id: NotRequired[str]
    updated_at: NotRequired[str]
    created_at: NotRequired[str]


class JobList(TypedDict):
    """The JobList object."""

    object: Literal["list"]
    data: list[Job]
    has_more: bool


class Labor(TypedDict):
    """The Labor object."""

    hours: NotRequired[float]
    elapsed_hours: NotRequired[float]
    hourly_rate_cents: NotRequired[int]
    rate_source: NotRequired[Literal["override", "tenant", "typical", "band"]]
    by_the_hour: NotRequired[bool]


class Message(TypedDict):
    """The Message object."""

    role: Literal["customer", "assistant"]
    content: str


class Mileage(TypedDict):
    """The Mileage object."""

    id: NotRequired[str]
    object: NotRequired[Literal["mileage"]]
    miles: NotRequired[float]
    purpose: NotRequired[str]
    started_at: NotRequired[str]
    ended_at: NotRequired[str]


class MileageList(TypedDict):
    """The MileageList object."""

    object: Literal["list"]
    data: list[Mileage]
    has_more: bool


class PluginInstall(TypedDict):
    """The PluginInstall object."""

    id: NotRequired[str]
    object: NotRequired[Literal["plugin_install"]]
    scopes: NotRequired[list[str]]
    installed_at: NotRequired[str]
    revoked_at: NotRequired[str]


class PluginInstallList(TypedDict):
    """The PluginInstallList object."""

    object: Literal["list"]
    data: list[PluginInstall]
    has_more: bool


class PluginSubmission(TypedDict):
    """The PluginSubmission object."""

    id: NotRequired[str]
    object: NotRequired[Literal["plugin_submission"]]
    version: NotRequired[str]
    status: NotRequired[Literal["draft", "submitted", "in_review", "changes_requested", "approved", "rejected"]]
    sla_due_at: NotRequired[str]


class Post(TypedDict):
    """The Post object."""

    id: NotRequired[str]
    object: NotRequired[Literal["post"]]
    body: NotRequired[str]
    visibility: NotRequired[str]
    moderation_status: NotRequired[Literal["pending", "approved", "rejected", "flagged_for_review"]]
    mine: NotRequired[bool]
    reactions_count: NotRequired[int]
    published_at: NotRequired[str]
    created_at: NotRequired[str]


class PostList(TypedDict):
    """The PostList object."""

    object: Literal["list"]
    data: list[Post]
    has_more: bool


class Price(TypedDict):
    """The Price object."""

    min_cents: NotRequired[int]
    max_cents: NotRequired[int]


class Profile(TypedDict):
    """The Profile object."""

    object: NotRequired[Literal["profile"]]
    headline: NotRequired[str]
    bio: NotRequired[str]
    location: NotRequired[str]


class PutRecord(TypedDict):
    """The PutRecord object."""

    payload: dict[str, object]
    """Any JSON object, at most 64 KB."""
    updated_at_ms: int
    """When you changed the record, in milliseconds since the Unix epoch, by your clock. The latest
    write wins."""


class Reaction(TypedDict):
    """The Reaction object."""

    object: NotRequired[Literal["reaction"]]
    post: NotRequired[str]
    kind: NotRequired[str]


class Receipt(TypedDict):
    """The Receipt object."""

    id: NotRequired[str]
    object: NotRequired[Literal["receipt"]]
    vendor: NotRequired[str]
    total_cents: NotRequired[int]
    category: NotRequired[str]
    captured_at: NotRequired[str]


class ReceiptList(TypedDict):
    """The ReceiptList object."""

    object: Literal["list"]
    data: list[Receipt]
    has_more: bool


class Record(TypedDict):
    """The Record object."""

    id: str
    object: Literal["record"]
    environment: Literal["live", "test"]
    collection: str
    payload: dict[str, object]
    updated_at_ms: int
    created_at: str
    updated_at: NotRequired[str | None]


class RecordList(TypedDict):
    """The RecordList object."""

    object: NotRequired[Literal["list"]]
    data: NotRequired[list[Record]]
    has_more: NotRequired[bool]


class RedeliverEvent(TypedDict):
    """The RedeliverEvent object."""

    endpoint: NotRequired[str]
    """A whe_ id: send to this endpoint only."""


class Redelivery(TypedDict):
    """The Redelivery object."""

    id: str
    object: Literal["event"]
    type: str
    """New types may be added; ignore a type you do not handle."""
    api_version: str
    environment: Literal["live", "test"]
    created_at: str
    data: EventData
    """object is the resource the event is about, as the API returns it: an estimate, a balance, an API
    key or a webhook endpoint."""
    deliveries_queued: NotRequired[int]


class Referral(TypedDict):
    """The Referral object."""

    id: NotRequired[str]
    object: NotRequired[Literal["referral"]]
    status: NotRequired[str]
    direction: NotRequired[Literal["sent", "received"]]
    appointment: NotRequired[str]
    commission_bps: NotRequired[int]
    reason: NotRequired[str]
    expires_at: NotRequired[str]
    created_at: NotRequired[str]


class ReferralList(TypedDict):
    """The ReferralList object."""

    object: Literal["list"]
    data: list[Referral]
    has_more: bool


class Region(TypedDict):
    """The Region object."""

    code: NotRequired[str]
    country: NotRequired[str]
    name: NotRequired[str]
    currency: NotRequired[str]
    locale: NotRequired[str]
    timezone: NotRequired[str]
    tasks_priced: NotRequired[int]


class RegionList(TypedDict):
    """The RegionList object."""

    object: NotRequired[Literal["list"]]
    data: NotRequired[list[Region]]
    has_more: NotRequired[bool]


class Task(TypedDict):
    """The Task object."""

    slug: NotRequired[str]
    trade: NotRequired[str]
    action: NotRequired[str]
    unit: NotRequired[str]
    label: NotRequired[str]


class TaskList(TypedDict):
    """The TaskList object."""

    object: NotRequired[Literal["list"]]
    data: NotRequired[list[Task]]
    has_more: NotRequired[bool]


class Thread(TypedDict):
    """The Thread object."""

    id: NotRequired[str]
    object: NotRequired[Literal["thread"]]
    channel: NotRequired[Literal["sms", "chat"]]
    updated_at: NotRequired[str]
    created_at: NotRequired[str]


class ThreadList(TypedDict):
    """The ThreadList object."""

    object: Literal["list"]
    data: list[Thread]
    has_more: bool


class ThreadMessage(TypedDict):
    """The ThreadMessage object."""

    id: NotRequired[str]
    object: NotRequired[Literal["message"]]
    role: NotRequired[str]
    text: NotRequired[str]
    created_at: NotRequired[str]


class ThreadMessageList(TypedDict):
    """The ThreadMessageList object."""

    object: Literal["list"]
    data: list[ThreadMessage]
    has_more: bool


class UpdateCustomer(TypedDict):
    """The UpdateCustomer object."""

    external_id: NotRequired[str]
    """Your id for the customer, unique in each environment."""
    name: NotRequired[str | None]
    phone: NotRequired[str | None]
    """E.164, like +16015550123."""
    email: NotRequired[str | None]
    address: NotRequired[Address | None]
    region_code: NotRequired[str | None]
    """A region from GET /v1/regions."""
    notes: NotRequired[str | None]
    metadata: NotRequired[dict[str, str]]
    """Returned as it was sent."""


class UpdateWebhookEndpoint(TypedDict):
    """The UpdateWebhookEndpoint object."""

    url: NotRequired[str]
    description: NotRequired[str | None]
    events: NotRequired[
        list[
            Literal[
                "estimate.completed",
                "estimate.failed",
                "credits.low",
                "credits.exhausted",
                "api_key.rotated",
                "api_key.expiring",
                "api_key.suspicious_activity",
            ]
        ]
    ]
    status: NotRequired[Literal["active", "disabled"]]
    """active enables a disabled endpoint again, within the limit of 16 per environment."""


Usage = TypedDict(
    "Usage",
    {
        "object": NotRequired[Literal["usage"]],
        "from": NotRequired[str],
        "to": NotRequired[str],
        "data": NotRequired[list["UsageBucket"]],
    },
)
"""The Usage object."""


class UsageBucket(TypedDict):
    """The UsageBucket object."""

    day: NotRequired[str]
    route: NotRequired[str]
    requests: NotRequired[int]
    errors: NotRequired[int]
    credits: NotRequired[int]
    p95_latency_ms: NotRequired[int | None]


class WebhookEndpoint(TypedDict):
    """The WebhookEndpoint object."""

    id: str
    object: Literal["webhook_endpoint"]
    url: str
    description: NotRequired[str | None]
    events: list[str]
    status: Literal["active", "disabled"]
    disabled_reason: NotRequired[Literal["failed_deliveries", "disabled_by_owner"] | None]
    """failed_deliveries when every retry of a delivery failed; disabled_by_owner when you disabled it."""
    environment: Literal["live", "test"]
    api_version: str
    """The account's API version when the endpoint was created. Each event's body uses the account's
    version at the time of the event; read it in the event's api_version."""
    secret: NotRequired[str]
    """Only in the answer to create and rotate_secret. Store it: it is not shown again."""
    created_at: str


class WebhookEndpointList(TypedDict):
    """The WebhookEndpointList object."""

    object: NotRequired[Literal["list"]]
    data: NotRequired[list[WebhookEndpoint]]
    has_more: NotRequired[bool]


class WriteAppointment(TypedDict):
    """The WriteAppointment object."""

    scheduled_at: str
    duration_minutes: int
    details: NotRequired[str]
    contact_phone: NotRequired[str]
    price_min_cents: NotRequired[int]
    price_max_cents: NotRequired[int]


class WriteAvailability(TypedDict):
    """The WriteAvailability object."""

    days: list[int]
    windows: list[AvailabilityWeeklyWindowsInner]


class WriteBlockOff(TypedDict):
    """The WriteBlockOff object."""

    start: str
    end: str
    reason: NotRequired[str]


class WriteBusinessCustomer(TypedDict):
    """The WriteBusinessCustomer object."""

    first_name: NotRequired[str]
    last_name: NotRequired[str]
    phone: NotRequired[str]
    email: NotRequired[str]
    address: NotRequired[str]
    notes: NotRequired[str]


class WriteContractorEstimate(TypedDict):
    """The WriteContractorEstimate object."""

    service_title: str
    service_description: NotRequired[str]
    price_min_cents: int
    price_max_cents: int


class WriteJob(TypedDict):
    """The WriteJob object."""

    customer: NotRequired[str]
    service_title: NotRequired[str]
    status: NotRequired[str]
    scheduled_at: NotRequired[str]
    duration_minutes: NotRequired[int]
    price_min_cents: NotRequired[int]
    price_max_cents: NotRequired[int]
    notes: NotRequired[str]
    external_id: NotRequired[str]


class WritePluginSubmission(TypedDict):
    """The WritePluginSubmission object."""

    manifest: dict[str, object]
    """The plugin manifest, as described in Build a plugin."""


class WritePost(TypedDict):
    """The WritePost object."""

    body: str
    visibility: NotRequired[Literal["public", "connections"]]
    service_title: NotRequired[str]


class WriteProfile(TypedDict):
    """The WriteProfile object."""

    headline: NotRequired[str]
    bio: NotRequired[str]
    location: NotRequired[str]


class WriteReaction(TypedDict):
    """The WriteReaction object."""

    kind: str


class WriteReferral(TypedDict):
    """The WriteReferral object."""

    appointment: str
    to: str
    reason: NotRequired[str]
    commission_bps: int


class WriteThreadMessage(TypedDict):
    """The WriteThreadMessage object."""

    text: str
