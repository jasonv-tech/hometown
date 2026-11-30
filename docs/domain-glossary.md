# Domain-Driven Design Glossary

**Repository:** WF App Backend
**Last Updated:** March 4, 2026
**Audience:** Senior Developers, Architects

---

## Core Concepts

### Bounded Context
A boundary within which a domain model is applicable. WF App defines 4 bounded contexts:

1. **Scheduling Context** — Appointment creation, conflict detection, slot resolution
2. **Gamification Context** — XP tracking, rank progression, badge earning
3. **Availability Context** — Provider availability windows, utilization metrics
4. **Billing Context** — Invoicing, subscription management, pricing

Each context has its own entities, value objects, and exceptions. They communicate through **events**.

**Location:** `app/Domain/`

---

## Entities vs. Value Objects

### Entity
Has **identity** and can change over time. Lives in the database.

| Domain | Entity | Identity Key |
|--------|--------|--------------|
| Scheduling | `Appointment` | `id` |
| Gamification | `UserProgress` | `user_id` |
| Billing | `Invoice` | `id` |

**Characteristics:**
- Has a unique ID
- Mutable (state can change)
- Has lifecycle (created → updated → deleted)
- Persisted in database

**Example:**
```php
// Entity: has identity
$appointment = Appointment::find($id);
$appointment->status = AppointmentStatus::CONFIRMED;
$appointment->save();
```

### Value Object
Has **no identity**, immutable. Represents a concept, not a thing.

| Domain | Value Object | Represents |
|--------|--------------|-----------|
| All | `Money` | Currency amount |
| All | `DateRange` | Time period |
| Scheduling | `SlotCandidate` | Proposed appointment slot |
| Availability | `AvailabilityWindow` | Provider availability period |

**Characteristics:**
- No unique ID (equality based on attributes)
- Immutable (new instance for changes)
- No lifecycle (created when needed, discarded)
- Not persisted directly (embedded in entities)

**Example:**
```php
// Value Object: no identity, immutable
$amount = Money::fromFloat(49.99);
$discounted = calculator->applyDiscount($amount, 10.0);
// Original $amount unchanged
```

---

## Aggregate

A cluster of entities and value objects bound together by a root entity.

### Aggregate Root
The only entity that can be referenced from outside the aggregate.

**Examples:**

#### Appointment Aggregate
```
Appointment (Root)
├── AppointmentStatus (Enum)
├── DateRange (Value Object)
├── Money (Value Object)
└── AppointmentHistory (Entity)
```

Only reference `Appointment`, never `AppointmentHistory` directly from outside.

#### Invoice Aggregate
```
Invoice (Root)
├── InvoiceStatus (Enum)
├── InvoiceLineItem[] (Value Objects)
└── Money (Value Object for total)
```

**Location:** `app/Models/` (Eloquent Models are aggregates)

---

## Domain Events

Events that signal domain state changes. Decouples bounded contexts.

### When to Create a Domain Event

1. **State changed significantly** → `UserRegistered`, `AppointmentScheduled`
2. **Side effects needed** → Send email, sync calendar, award XP
3. **Other contexts must react** → Billing domain reacts to appointment completion

### Event Structure
```php
final class AppointmentScheduled {
    public function __construct(
        public readonly Appointment $appointment,
    ) {}
}
```

### Event Flow
```
Domain Action
    ↓
event(new AppointmentScheduled($appointment))
    ↓
EventServiceProvider routes to listeners
    ↓
Listeners execute:
  - SendAppointmentScheduledNotification
  - SyncAppointmentToGoogleCalendar
  - RecordAppointmentHistory
```

**13 Events Defined:**
- Appointments (3): Scheduled, StatusChanged, Cancelled
- Auth (2): Registered, LoggedIn
- Contractors (2): Approved, Rejected
- Chat (2): MessageSent, ThreadMigrated
- Gamification (4): QuestCompleted, BadgeAwarded, RankAchieved, XpAwarded

**Location:** `app/Events/`

---

## Service vs. Domain Logic

### Domain Logic (Pure, Testable)
Lives in Domain classes, no dependencies on Laravel.

```php
// Domain logic: pure, testable, fast
final class RankEvaluator {
    public function getRankForXp(int $totalXp): RankTier {
        // Pure calculation, no database
    }
}

// Usage in tests:
$evaluator = new RankEvaluator();
$rank = $evaluator->getRankForXp(1_500); // Journeyman
```

### Application Service Logic (Orchestrates)
Lives in Actions and Services, coordinates domain + infrastructure.

```php
// Application logic: orchestrates domain + side effects
final class AwardXpAction {
    public function execute(int $userId, int $amount) {
        $user = $this->userRepository->find($userId);
        $previousXp = $user->xp;

        // Domain logic
        $newXp = $previousXp + $amount;

        // Check for rank advancement
        $newRank = $this->rankEvaluator->getRankAdvancedTo($previousXp, $newXp);

        // Persist
        $user->xp = $newXp;
        $user->rank = $newRank?->value;
        $this->userRepository->save($user);

        // Side effects
        if ($newRank) {
            event(new RankAchieved($user, $newRank));
        }
    }
}
```

---

## Repository Pattern

### Contract (Interface)
Defines what data access is available, without implementation details.

```php
interface AppointmentRepositoryContract {
    public function forUser(string $userId): Collection;
    public function forCompany(string $companyId): Collection;
    public function pendingReminders(): Collection;
    public function updateStatus(Appointment $appointment): void;
}
```

### Implementation (Eloquent)
Specific to data layer (SQL, MongoDB, etc.).

```php
class AppointmentRepository implements AppointmentRepositoryContract {
    public function forUser(string $userId): Collection {
        return Appointment::where('user_id', $userId)
            ->with(['company', 'listing'])
            ->get();
    }
}
```

### Binding
Configured in `AppServiceProvider::boot()`:
```php
$this->app->bind(
    AppointmentRepositoryContract::class,
    AppointmentRepository::class
);
```

**Benefit:** Actions depend on contracts, not concrete implementations. Easy to swap or mock.

---

## Action Pattern

Represents a single **command** the system can execute.

### Structure
```php
final class CreateAppointmentAction {
    // Constructor: inject only what's needed
    public function __construct(
        private AppointmentRepositoryContract $appointments,
        private SchedulingEngine $engine,
    ) {}

    // Execute: returns domain result
    public function execute(CreateAppointmentRequest $request): Appointment {
        // 1. Validate with domain logic
        if (!$this->engine->canSchedule($slot, $existing)) {
            throw new SchedulingException::conflictingSlot();
        }

        // 2. Create domain object
        $appointment = new Appointment(...);

        // 3. Persist
        $this->appointments->save($appointment);

        // 4. Dispatch events
        event(new AppointmentScheduled($appointment));

        // 5. Return
        return $appointment;
    }
}
```

### Usage in Controller
```php
final class AppointmentController {
    public function __construct(
        private CreateAppointmentAction $createAction,
    ) {}

    public function store(CreateAppointmentRequest $request): JsonResponse {
        $appointment = $this->createAction->execute($request);
        return response()->json(new AppointmentResource($appointment));
    }
}
```

**18 Actions** across domains: Create, Update, Cancel, Rate, Reschedule, etc.

---

## Value Objects by Domain

### Money
```php
final readonly class Money {
    // Immutable, stores cents (not float)
    public Money(int $amountInCents, string $currency = 'USD')

    // Methods
    → equals(Money $other): bool
    → format(): string  // $49.99
    → plus(Money $other): Money
    → minus(Money $other): Money
}
```

### DateRange
```php
final readonly class DateRange {
    public function __construct(
        public readonly Carbon $start,
        public readonly Carbon $end,
    ) {}

    → overlaps(DateRange $other): bool
    → contains(Carbon $time): bool
    → durationMinutes(): int
    → durationDays(): int
}
```

### Coordinates
```php
final readonly class Coordinates {
    public function __construct(
        public readonly float $latitude,
        public readonly float $longitude,
    ) {}

    → distanceKmTo(Coordinates $other): float  // Haversine formula
    → isValid(): bool
}
```

### Address, PhoneNumber, EmailAddress
Similar immutable structures for type safety.

---

## Enums for Domain

### AppointmentStatus
```php
enum AppointmentStatus: string {
    case PENDING = 'pending';
    case CONFIRMED = 'confirmed';
    case IN_PROGRESS = 'in_progress';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    // Domain logic as methods
    public function isTerminal(): bool { ... }
    public function canTransitionTo(self $target): bool { ... }
}
```

### RankTier
```php
enum RankTier: int {
    case NOVICE = 1;
    case APPRENTICE = 2;
    case JOURNEYMAN = 3;
    case EXPERT = 4;
    case MASTER = 5;
    case LEGENDARY = 6;
}
```

**12 Enums total** — Type-safe, zero magic strings.

---

## Exception Strategy

### Throw Domain Exceptions
```php
// In domain logic
throw SchedulingException::conflictingSlot('2:00 PM already booked');
```

### Catch and Translate
```php
// In action
try {
    $this->engine->validate(...);
} catch (SchedulingException $e) {
    throw new ConflictException($e->getMessage());
}
```

### Http Exceptions Render JSON
```php
// ConflictException.php
public function render(): JsonResponse {
    return response()->json([
        'message' => $this->message,
        'error' => 'CONFLICT',
    ], 409);
}
```

**Hierarchy:**
```
Domain Exceptions (pure business rules)
    ↓
Application Layer (translates)
    ↓
Http Exceptions (JSON response)
```

---

## Consistency Boundaries

### Appointment Aggregate Consistency
- Only `AppointmentController` can create appointments
- Only `AppointmentRepository` can persist appointments
- Only `UpdateAppointmentStatusAction` can change status
- All writes go through single entry point

### Guarantee
All business rules enforced:
✅ No overlapping appointments
✅ Valid status transitions only
✅ All required fields populated
✅ Events dispatched on state change

---

## Ubiquitous Language

Terms used consistently across code and documentation:

| Term | Meaning | Location |
|------|---------|----------|
| **Appointment** | A scheduled service interaction | Scheduling domain |
| **Listing** | A service offering | Company domain |
| **Provider** | Person offering services (contractor) | Scheduling domain |
| **Client** | Person requesting services (user) | Scheduling domain |
| **Slot** | A proposed time period | Scheduling domain |
| **Window** | A provider's availability period | Availability domain |
| **Quest** | Achievement to complete | Gamification domain |
| **Rank** | User's progression level | Gamification domain |
| **Badge** | Achievement earned | Gamification domain |
| **XP** | Experience points | Gamification domain |
| **Invoice** | Billing document | Billing domain |

**Rule:** Use these terms consistently in code, comments, and documentation.

---

## Testing Domains

### Unit Test (Domain Logic)
```php
final class RankEvaluatorTest extends TestCase {
    public function test_returns_journeyman_at_1500_xp(): void {
        $evaluator = new RankEvaluator();
        $rank = $evaluator->getRankForXp(1_500);
        $this->assertEquals(RankTier::JOURNEYMAN, $rank);
    }
}
```

### Integration Test (Action + Repository)
```php
final class CreateAppointmentActionTest extends TestCase {
    public function test_creates_appointment_and_dispatches_event(): void {
        $action = $this->app->make(CreateAppointmentAction::class);

        Event::fake();
        $appointment = $action->execute($request);

        Event::assertDispatched(AppointmentScheduled::class);
        $this->assertDatabaseHas('appointments', ...);
    }
}
```

---

## References

- Domain-Driven Design by Eric Evans
- Implementing Domain-Driven Design by Vaughn Vernon
- Clean Architecture by Robert C. Martin

