# WF App Backend — Architecture Guide

**Last Updated:** September 23, 2026
**Status:** Production-Ready (Senior Developers Only)
**Version:** 1.0.0

## Table of Contents

1. [Overview](#overview)
2. [Architectural Layers](#architectural-layers)
3. [Core Patterns](#core-patterns)
4. [Domain Layer](#domain-layer)
5. [Application Layer](#application-layer)
6. [Data Access Layer](#data-access-layer)
7. [API Layer](#api-layer)
8. [Error Handling](#error-handling)
9. [AI Client and Usage Metering](#ai-client-and-usage-metering)
10. [The private package boundary](#the-private-package-boundary)

---

## Overview

WF App Backend is built on **Domain-Driven Design (DDD)** principles with clean architecture separation. The codebase is organized into 8 distinct layers that progressively abstract business logic from infrastructure concerns.

**Key Principles:**
- Single Responsibility Principle (SRP)
- Dependency Inversion Pattern (DIP)
- Pure Domain Logic (no Laravel dependencies in Domain)
- Immutable Value Objects
- `declare(strict_types=1)` in new files. On September 23, 2026, 349 of the 950 files in `app/` declare it; older files do not.

---

## Architectural Layers

```
┌─────────────────────────────────────────────────────────┐
│ API LAYER (Controllers, Resources, Requests)            │
├─────────────────────────────────────────────────────────┤
│ APPLICATION LAYER (Actions, Services, Contracts)        │
├─────────────────────────────────────────────────────────┤
│ DOMAIN LAYER (Pure Business Logic, Exceptions)          │
├─────────────────────────────────────────────────────────┤
│ DATA ACCESS LAYER (Repositories, Eloquent Models)       │
├─────────────────────────────────────────────────────────┤
│ INFRASTRUCTURE (Database, Cache, External APIs)         │
└─────────────────────────────────────────────────────────┘
```

### Layer Responsibilities

#### 1. **API Layer** (`app/Http/`)
- HTTP request handling and validation
- Response formatting and transformation
- Authentication/Authorization middleware
- Input validation via Form Requests
- Output transformation via API Resources

#### 2. **Application Layer** (`app/Actions/`, `app/Services/`)
- Orchestrates business logic
- Coordinates domain objects and side effects
- Handles transactions and event dispatching
- No direct database queries (delegates to repositories)

#### 3. **Business rules** (`app/Actions/`, `app/Enums/`, `app/ValueObjects/`)
- No separate domain layer: see "Domain Layer" below
- Immutable value objects (`Address`, `Coordinates`, `DateRange`)
- Business-rule exceptions under `app/Exceptions/Domain`

#### 4. **Data Access Layer** (`app/Repositories/`, `app/Models/`)
- Abstraction over persistence
- Repository contracts define data access
- Eloquent implementations handle ORM
- No business logic in models

#### 5. **Infrastructure** (`config/`, `database/`)
- Service configuration
- Database connections
- External API integrations

---

## Core Patterns

### 1. **Action Pattern** (18 actions)
Single-responsibility command objects that handle a specific operation.

```php
final class CreateAppointmentAction {
    public function __construct(
        private AppointmentRepositoryContract $repository,
        private AppointmentNotificationServiceContract $notifications,
    ) {}

    public function execute(CreateAppointmentRequest $request): Appointment {
        // Pure logic
    }
}
```

### 2. **Repository Pattern** (6 repositories)
Abstracts data access with contracts and implementations.

```php
interface AppointmentRepositoryContract {
    public function forUser(string $userId): Collection;
    public function pendingReminders(): Collection;
}

class AppointmentRepository implements AppointmentRepositoryContract {
    // Eloquent implementation
}
```

### 3. **Value Objects** (6 types)
Immutable representations of domain concepts.

```php
final readonly class Money {
    public function __construct(
        private int $amountInCents,
        private string $currency = 'USD',
    ) {}
}
```

### 4. **Domain Events** (13 events)
Communicate state changes across bounded contexts.

```php
final class AppointmentScheduled {
    public function __construct(
        public readonly Appointment $appointment,
    ) {}
}
```

### 5. **Enum Types** (12 enums)
Type-safe representations of fixed sets.

```php
enum AppointmentStatus: string {
    case PENDING = 'pending';
    case CONFIRMED = 'confirmed';
    case COMPLETED = 'completed';
}
```

---

## Domain Layer

There is no separate domain layer today. Business rules live in the Actions
(`app/Actions`), the services under `app/Services` and the enums in
`app/Enums`: the appointment status and the moves it allows, the rank tiers
(`RankTier`, Initiate to Sovereign), the customer stages. There is no
`app/Domain` folder.

---

## Application Layer

### Service Contracts (18)
Define boundaries for external integrations:
- `LlmClientContract`: Abstracts OpenAI/PublicChat
- `AvailabilityServiceContract`: Checks provider availability
- etc.

### Actions (18)
Pure command handlers with dependency injection:

```php
final class SendMessageAction {
    public function __construct(
        private ChatThreadRepositoryContract $threads,
        private ConversationAssistantContract $aiResponse,
    ) {}

    public function execute(SendChatMessageRequest $request): ChatMessage {
        // Coordinates domain objects + repositories
    }
}
```

---

## Data Access Layer

### Repository Contracts (6)
```php
interface UserRepositoryContract {
    public function findWithRelations(string $id): ?User;
    public function contractors(): Collection;
    public function findByEmail(string $email): ?User;
}
```

### Eloquent Models (51)
Pure ORM models with:
- `AbstractModel` base class
- Model concerns (traits for meta, morphing, audit logs)
- Factory definitions for testing

---

## API Layer

### Form Requests (35)
Validation at HTTP boundary:
- 5 Admin requests (user/contractor management)
- 25 API requests (CRUD operations)
- 3 Web/Contractor requests (availability management)
- Validation rules, custom messages, authorization

### API Resources (12)
Output transformation:
- `AppointmentResource`: Appointment with relations
- `UserResource`: User with profile data
- `ListingResource`: Service listing with tags
- etc.

---

## Error Handling

### Exception Hierarchy

```
Exception
├── ApplicationException (base)
│   └── Domain/DomainException          a business rule said no (referrals, forum)
│       ├── Domain/ApprovalRefused      a pro not ready to approve, unless the team confirms
│       └── RescheduleRefusedException  a move the rules do not allow
├── GoogleCalendarTokenExpiredException
└── RuntimeException
    ├── Ai/AiBudgetExceededException    a daily AI quota ran out
    └── SlotUnavailableException        the time was taken while booking
```

### Error Responses
All HTTP exceptions render JSON:
```json
{
  "message": "Human-readable error",
  "error": "ERROR_CODE",
  "errors": { "field": ["message"] }  // optional
}
```

---

## Dependency Injection Flow

```
Controller
  ↓
Action (injected via constructor)
  ↓
Domain Objects + Service Contracts
  ↓
Repository Contracts
  ↓
Eloquent Models
```

**Example:**
```php
// In AppServiceProvider
$this->app->bind(AppointmentRepositoryContract::class, AppointmentRepository::class);
$this->app->bind(SchedulingServiceContract::class, SchedulingService::class);
```

---

## Best Practices

1. **Never access models directly in actions** → use repositories
2. **Rules live in Actions and enums** → a test reaches them without HTTP
3. **All public methods are immutable** → readonly classes where possible
4. **Validate at boundaries** → Form Requests + Domain validation
5. **Use value objects** → Money, Coordinates, DateRange, etc.
6. **Type everything** → strict types, return types, property types
7. **Throw specific exceptions** → `DomainException` when a business rule says no
8. **Test what a person sees** → a test must fail when the bug comes back

---

## Testing Strategy

### Unit Tests (rules in enums and value objects)
```php
public function test_a_finished_job_cannot_be_cancelled() {
    $this->assertFalse(AppointmentStatus::Completed->canTransitionTo(AppointmentStatus::Cancelled));
}
```

### Integration Tests (Application Layer)
```php
public function test_create_appointment_action() {
    $action = $this->app->make(CreateAppointmentAction::class);
    $appointment = $action->execute($request);
    $this->assertDatabaseHas('appointments', ...);
}
```

### Feature Tests (API Layer)
```php
public function test_create_appointment_endpoint() {
    $response = $this->post('/api/appointments', [...]);
    $response->assertStatus(201)->assertJsonStructure([...]);
}
```

---

## AI Client and Usage Metering

Every request to OpenAI or DeepSeek goes through one class, and every call leaves one row saying what it cost. Added in E1 B2 (September 2026). Before it, twelve files built their own HTTP requests and none recorded a token.

### The one door

`App\Services\Llm\OpenAiClient` implements `App\Contracts\Services\AiClientContract` (bound as a singleton in `AppServiceProvider`):

| Method | Endpoint | Used for |
| --- | --- | --- |
| `chat(AiCall)` | `{base}/v1/chat/completions` (OpenAI), `{base}/chat/completions` (DeepSeek) | most calls |
| `chatStream(AiCall)` | same, with `stream: true` and `stream_options.include_usage` | the chat turn (`OpenAIService`, `PublicChatService`) |
| `responses(AiCall)` | `{base}/v1/responses` | rate research with web search |
| `moderation(AiCall)` | `{base}/v1/moderations` | text moderation (reports no tokens) |

An `AiCall` carries the purpose, the payload exactly as the caller built it, the provider and the timeouts. The client adds the key, the TLS setting and, for OpenAI, `X-Client-Request-Id`. It returns an `AiResponse` with the body in the shape callers already read (`choices.0.message.content`; a stream is rebuilt into that shape), `status()`, `successful()`, `ok()` and `json()`. A non-2xx answer is returned, not thrown. A connection error is recorded and rethrown, so each caller keeps its own fallback.

`OnlyTheAiClientCallsTheProviderTest` fails if any other file in `app/` names a model endpoint or sends HTTP while reading the provider's key. Two files reach the provider for something that is not a model call and are listed there with the reason: `secrets:verify-revoked` and `ai:usage:reconcile`.

To add a caller: inject `AiClientContract` (the existing callers take it as an optional constructor argument and fall back to the container, so `new X` keeps working), build an `AiCall` with the right `AiPurpose`, and read the `AiResponse`. Never call `Http::` with the provider's key.

### Purposes

`App\Enums\AiPurpose` says why a call was made. E2 prices an API credit from the rows of one purpose, so a call under the wrong purpose skews the price of everything else.

- Each specific caller declares its own: `scope_extractor`, `extras` (a second job in the same request), `vision_describer` (photo estimator), `guide`, `receipt`, `parse`, `research`, `moderation` (text and the image judge), `seo`, `punch_list`, `scheduling_gate` (the booking-confirmation judge) and `assistant` (the contractor's in-app assistant).
- The chat turn is `chat_main`, or `sms` when the thread arrived by text (`OpenAIService::chatPurpose()`).
- `OpenAIService`'s subclasses override `aiPurpose()`: `SmsIntentClassifier` counts as `sms`, `CustomerMemoryService` as `summary`, `AiListingTagService` as `other`.
- Shared entry points declare a generic purpose (`chat_main`, `other`). A caller that knows better wraps its call in `app(AiContext::class)->withPurpose(AiPurpose::X, fn () => ...)`: the Call Panel services as `call_copilot`, `AiRankingService` as `ranking`, `AppointmentSummaryService` as `summary`. `withPurpose` only relabels generic purposes; a specific one belongs to the call.

### Who caused it: `AiContext` and the request id

`App\Support\Ai\AiContext` is bound as `scoped`, so the queue worker starts every job with an empty one. It holds the trace id, the user, the company, the chat thread and (from E2) the API tenant.

- `AssignRequestId` (global middleware, first) creates `req_` + ULID, returns it as `X-Request-Id` and stores it in Laravel's `Context`. Laravel adds `Context` to every log line and serialises it into every job the request queues, so a reply generated by a worker carries the id of the webhook that queued it.
- In HTTP the user is read from `Auth` when the call is made (after authentication). In a job it never is: the worker keeps its guard between jobs and `GenerateAiReply` sets a user on it. Jobs name their user and thread with the `SetsAiContext` trait.
- An id sent by the client is ignored.

### Tables

| Table | What | Kept |
| --- | --- | --- |
| `ai_usage_events` | one row per call: purpose, provider, model asked for, `model_version` served, prompt/cached/completion tokens, cost in micro-dollars, latency, success, error code, user, company, thread, trace id, a SHA-256 of the payload (never the text) | 90 days |
| `ai_usage_daily` | one day per purpose, tenant and user (`0` = none), written by `ai:usage:rollup` | indefinitely |
| `ai_model_prices` | price per million tokens in micro-dollars from `effective_from`; a change is a new row | indefinitely |

`RecordAiUsageAction` computes the cost when the row is written, with the price in effect that day: fresh input, cached input and output each at their own price. A dated model name (`gpt-4.1-mini-2025-04-14`) is priced by its family unless it has a row. A model with no price is recorded at 0 with `error_code = price_missing`. A failed call is recorded with `http_<status>`, `connection` or `exception`, at cost 0. Recording never throws into the caller.

Not in the cost: the web search tool fee of the Responses API ($10 per 1,000 searches on September 23, 2026), and DeepSeek, whose `deepseek-chat` name was retired and has no price to copy.

### Daily quotas

`App\Services\Ai\AiBudget` runs inside the client before a request leaves, so a refused call costs nothing and leaves no row. It throws `AiBudgetExceededException` (with `scope`); quotas are in `config/ai.php` (`AI_BUDGET_*`) and a day is a UTC day.

| Subject | Counts | Default |
| --- | --- | --- |
| Signed-in user | every call | 600 a day, or `users.ai_daily_budget_override` |
| Website visitor | turns: the first call of a request uses one; the rest of that turn is free | 30 per session, 60 per address, 5,000 for all guests |
| No user (jobs, commands, webhooks) | every call, per purpose | 2,000 a day per purpose |

A visitor is only budgeted as a guest when a door of the website chat marks it (`PublicChatGuard::admit()`); any other request with no user counts as system, so a shared address such as Telnyx's cannot starve. Past the quota the website chat answers `PublicChatService::OVER_QUOTA` with `require_auth` and `budget_exceeded`, and the page opens the sign-in with the daily-limit wording; a signed-in user gets the chat's usual "having trouble" answer. Every refusal is logged as `[ai_budget]` with its trace id.

`PublicChatGuard` is also where both doors of the website chat (`/public-chat/send` and `/api/chat/stream`) turn away bots, visitors who already have an account (403 `has_account`), a sixth image from one address (429 `image_limit_reached`) and anything that is not an image under 10 MB (422).

### Commands

| Command | When | Does |
| --- | --- | --- |
| `ai:usage:rollup [--day=]` | daily 00:30 | adds up yesterday into `ai_usage_daily`; safe to run again |
| `ai:usage:purge --days=90` | daily 01:00 | deletes old events after rolling up any day not yet added up; refuses fewer than 30 days |
| `ai:prices:check [--day=]` | daily 08:00 | names models called without a price; exits 1 |
| `ai:usage:reconcile [--day=]` | by hand | compares a day with the OpenAI Usage API (`OPENAI_ADMIN_KEY`, optional `OPENAI_USAGE_PROJECT_ID`); exits 1 above 2%; without the key it prints our totals |

The admin page `/dashboard/v2/ai-health` reads the same table: cost today and this month, calls, latency percentiles, the share of prompt tokens served from the provider's cache, the share answered by DeepSeek, one card per purpose, the last 20 failures with their request id, and the models without a price.

---

## The private package boundary

Since E3 B10 (October 2026) the code that writes prompts, holds the pricing calibration or ranks
pros lives in `packages/hometown/intelligence`, namespace `Hometown\Intelligence\`. It never ships
in an open tree. The application in `app/` reaches it only through contracts.

### How the app sees the package

- `composer.json` requires `hometown/intelligence` from a `path` repository with a relative
  symlink, so `vendor/hometown/intelligence` survives the `rsync` of `vendor/` in the deploy
  runbook.
- Laravel discovers `Hometown\Intelligence\IntelligenceServiceProvider` from the package's
  `extra.laravel.providers`. It binds every contract in `app/Contracts/Ai` and
  `app/Contracts/Pricing`, registers the engine's commands and merges
  `packages/hometown/intelligence/config/engine.php` (the research settings) under `engine.*`.
- `app/` never names a package class. `OpenEditionBoundaryTest` fails if a file in `app/` names
  one, writes a system prompt or calls the model endpoint. Two exceptions are listed in the test:
  the model door (`app/Services/Llm/` and `AiClientContract`) and the image judge in
  `ModerationService`, whose rubric keeps the open edition safe.
- deptrac has an `Intelligence` layer that may depend on the app's layers. No app layer may depend
  on it.

### The open edition

`packages/hometown/intelligence-stub` (`Hometown\IntelligenceStub\`) binds each contract to a null
implementation that answers as if no assistant were configured. The contractor assistant and the
help answers return 503 `assistant_not_configured`; the chat greeting and the project plan fall
back to fixed text (`tests/Feature/Community`). `scripts/community/materialize.sh`
builds the open tree, swaps the package for the stub, and drops the booking marketplace listed
in `scripts/community/marketplace-exclusions.txt`.

### Tests

| Suite | Where | Runs in |
| --- | --- | --- |
| `Unit`, `Feature`, `Architecture`, `Community` | `tests/` | both trees |
| `Intelligence` | `packages/hometown/intelligence/tests` | the full tree only |

`phpunit.community.xml` sets `FOSS_ONLY=1` and leaves out the `Intelligence` suite.
`scripts/quality/ci.sh` has three modes for this: `php-full`, `php-foss` and `leaks`.

## Performance Considerations

- **N+1 Query Prevention**: Repositories use eager loading
- **Caching**: Service layer can cache computed values
- **Queues**: Long-running operations are queued
- **Database Indexing**: All FK and commonly-queried fields indexed

---

## Version History

| Version | Date | Changes |
|---------|------|---------|
| 1.0.0 | Mar 4, 2026 | Initial DDD architecture with 4 domains, 15 exceptions, 35 form requests |
| 1.1.0 | Sep 23, 2026 | AI client and usage metering (E1 B2); strict-types claim corrected |

