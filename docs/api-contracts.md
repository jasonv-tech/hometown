# API Contracts & Form Requests

> **Out of date (September 23, 2026).** This describes the internal API as of March 2026 and has not been kept in step with the code: routes, requests and resources have changed since. Read the routes (`routes/api.php`) and the Form Requests for the current contract. The public platform API is specified separately by E2 (`public/openapi/v1.json`), and this document will point there once it exists.

**Repository:** WF App Backend
**Last Updated:** March 4, 2026
**Status:** Complete (35 Form Requests + 12 API Resources) at that date

---

## Overview

API contracts are defined by **Form Requests** (validation rules + authorization) and **API Resources** (output transformation).

- **35 Form Requests**: Input validation at HTTP boundary
- **12 API Resources**: Consistent output formatting
- **No Magic Strings**: All constants defined in enums
- **Strict Type Checking**: `declare(strict_types=1)` everywhere

---

## Form Request Organization

```
app/Http/Requests/
├── Admin/                    (5 requests)
├── Api/
│   ├── Appointments/         (4 requests)
│   ├── Auth/                 (3 requests)
│   ├── Chat/                 (3 requests)
│   ├── Gamification/         (2 requests)
│   ├── Listings/             (3 requests)
│   ├── Notifications/        (3 requests)
│   ├── Profile/              (3 requests)
│   └── Support/              (4 requests)
├── Web/
│   └── Contractor/           (3 requests)
└── SendChatMessageRequest.php (1 request)
```

---

## Admin Requests (5)

### CreateUserRequest
Creates a new user account.

```php
namespace App\Http\Requests\Admin;

final class CreateUserRequest extends FormRequest {
    public function rules(): array {
        return [
            'email' => ['required', 'email:rfc,dns', 'unique:users'],
            'password' => ['required', 'min:8', 'confirmed'],
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::enum(UserRole::class)],
        ];
    }
}
```

**Authorization:** Admin only (`isAdministrative()`)

### UpdateUserRequest
Updates existing user attributes.

```php
rules(): array {
    return [
        'email' => ['sometimes', 'email:rfc,dns', 'unique:users,email,' . $this->user()->id],
        'name' => ['sometimes', 'string', 'max:255'],
        'phone' => ['sometimes', 'phone:US,CA'],
    ];
}
```

### UpdateUserStatusRequest
Changes user status (active/inactive/suspended).

```php
rules(): array {
    return [
        'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
    ];
}
```

### UpdateContractorStatusRequest
Approves/rejects contractor applications.

```php
rules(): array {
    return [
        'status' => ['required', Rule::in(['approved', 'rejected'])],
        'rejection_reason' => ['required_if:status,rejected', 'string'],
    ];
}
```

### UpdateListingStatusRequest
Changes listing visibility/status.

```php
rules(): array {
    return [
        'status' => ['required', Rule::in(['active', 'inactive', 'archived'])],
    ];
}
```

---

## API: Appointments (4)

### CancelAppointmentRequest
Cancels an existing appointment.

```php
namespace App\Http\Requests\Api\Appointments;

final class CancelAppointmentRequest extends FormRequest {
    public function rules(): array {
        return [
            'reason' => ['nullable', 'string', 'max:500'],
            'notify_user' => ['boolean'],
        ];
    }
}
```

**Authorization:** Owner or admin only

### CreateAppointmentRequest
Books a new appointment.

```php
final class CreateAppointmentRequest extends FormRequest {
    public function rules(): array {
        return [
            'company_id' => ['required', 'uuid', 'exists:companies,id'],
            'listing_id' => ['required', 'uuid', 'exists:listings,id'],
            'scheduled_at' => ['required', 'date_format:Y-m-d H:i:s', 'after:now'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:480'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'timezone' => ['required', 'timezone'],
        ];
    }
}
```

**Validation:**
- Date must be in future
- Duration 15-480 minutes
- Timezone must be valid
- Company/Listing must exist

### RateAppointmentRequest
Submits rating after completion.

```php
final class RateAppointmentRequest extends FormRequest {
    public function rules(): array {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'review' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
```

### RescheduleAppointmentRequest
Moves appointment to different time.

```php
final class RescheduleAppointmentRequest extends FormRequest {
    public function rules(): array {
        return [
            'scheduled_at' => ['required', 'date_format:Y-m-d H:i:s', 'after:now'],
            'duration_minutes' => ['nullable', 'integer', 'min:15', 'max:480'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
```

### UpdateAppointmentRequest
Modifies appointment details.

```php
final class UpdateAppointmentRequest extends FormRequest {
    public function rules(): array {
        return [
            'scheduled_at' => ['nullable', 'date_format:Y-m-d H:i:s', 'after:now'],
            'duration_minutes' => ['nullable', 'integer', 'min:15', 'max:480'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'timezone' => ['nullable', 'timezone'],
        ];
    }
}
```

---

## API: Auth (3)

### LoginRequest
Authenticates user with email/password.

```php
namespace App\Http\Requests\Api\Auth;

final class LoginRequest extends FormRequest {
    public function rules(): array {
        return [
            'email' => ['required', 'email:rfc,dns'],
            'password' => ['required', 'string', 'min:8'],
            'device_name' => ['required', 'string', 'max:255'],
        ];
    }
}
```

**Response:**
```json
{
    "token": "1|abc123...",
    "user": { ... }
}
```

### RegisterRequest
Creates new user account.

```php
final class RegisterRequest extends FormRequest {
    public function rules(): array {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc,dns', 'unique:users'],
            'password' => ['required', 'min:8', 'confirmed'],
        ];
    }
}
```

### UpdatePasswordRequest
Changes user password.

```php
final class UpdatePasswordRequest extends FormRequest {
    public function rules(): array {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'min:8', 'confirmed'],
        ];
    }
}
```

---

## API: Chat (3)

### CreateChatThreadRequest
Starts new conversation.

```php
namespace App\Http\Requests\Api\Chat;

final class CreateChatThreadRequest extends FormRequest {
    public function rules(): array {
        return [
            'appointment_id' => ['nullable', 'uuid', 'exists:appointments,id'],
            'contractor_id' => ['nullable', 'uuid', 'exists:users,id'],
            'type' => ['required', 'in:user_to_contractor,ai_assistant,guest_session'],
            'initial_message' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
```

### UpdateChatThreadRequest
Modifies thread (archive, rename).

```php
final class UpdateChatThreadRequest extends FormRequest {
    public function rules(): array {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'is_archived' => ['nullable', 'boolean'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
```

### MigrateGuestThreadRequest
Converts guest session to registered user.

```php
final class MigrateGuestThreadRequest extends FormRequest {
    public function rules(): array {
        return [
            'guest_thread_id' => ['required', 'uuid', 'exists:chat_threads,id'],
            'user_id' => ['required', 'uuid', 'exists:users,id'],
        ];
    }
}
```

---

## API: Gamification (2)

### AwardXpRequest
Admin awards XP to user.

```php
namespace App\Http\Requests\Api\Gamification;

final class AwardXpRequest extends FormRequest {
    public function authorize(): bool {
        return $this->user()->isAdministrative();
    }

    public function rules(): array {
        return [
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'amount' => ['required', 'integer', 'min:1', 'max:10000'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }
}
```

### CheckQuestCompletionRequest
Checks if user completed quest.

```php
final class CheckQuestCompletionRequest extends FormRequest {
    public function rules(): array {
        return [
            'quest_id' => ['required', 'uuid', 'exists:quest_definitions,id'],
        ];
    }
}
```

---

## API: Listings (3)

### CreateListingRequest
Creates new service listing.

```php
namespace App\Http\Requests\Api\Listings;

final class CreateListingRequest extends FormRequest {
    public function rules(): array {
        return [
            'company_id' => ['required', 'uuid', 'exists:companies,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'string', 'max:100'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'size:3'],  // ISO 4217
            'service_duration_minutes' => ['required', 'integer', 'min:15', 'max:480'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:50'],
        ];
    }
}
```

### UpdateListingRequest
Modifies existing listing.

### BulkDeleteListingsRequest
Deletes multiple listings at once.

```php
final class BulkDeleteListingsRequest extends FormRequest {
    public function rules(): array {
        return [
            'listing_ids' => ['required', 'array', 'min:1'],
            'listing_ids.*' => ['uuid', 'exists:listings,id'],
        ];
    }
}
```

---

## API: Notifications (3)

### MarkNotificationAsReadRequest
Marks single notification as read.

```php
namespace App\Http\Requests\Api\Notifications;

final class MarkNotificationAsReadRequest extends FormRequest {
    public function rules(): array {
        return [
            'notification_id' => ['required', 'uuid', 'exists:notifications,id'],
        ];
    }
}
```

### MarkAllNotificationsAsReadRequest
Marks all notifications as read.

```php
final class MarkAllNotificationsAsReadRequest extends FormRequest {
    public function rules(): array {
        return [];  // No parameters needed
    }
}
```

### DeleteNotificationRequest
Deletes a notification.

---

## API: Support (4)

### CreateSupportTicketRequest
Opens new support ticket.

```php
namespace App\Http\Requests\Api\Support;

final class CreateSupportTicketRequest extends FormRequest {
    public function rules(): array {
        return [
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'priority' => ['required', Rule::enum(SupportTicketPriority::class)],
            'category' => ['required', 'string', 'max:100'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:10240'],  // 10MB
        ];
    }
}
```

### UpdateSupportTicketRequest
Modifies ticket details.

### ReplySupportTicketRequest
Adds message to ticket conversation.

```php
final class ReplySupportTicketRequest extends FormRequest {
    public function rules(): array {
        return [
            'support_ticket_id' => ['required', 'uuid', 'exists:support_tickets,id'],
            'message' => ['required', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:10240'],
        ];
    }
}
```

### ResolveSupportTicketRequest
Closes ticket as resolved.

```php
final class ResolveSupportTicketRequest extends FormRequest {
    public function authorize(): bool {
        return $this->user()->isAdministrative();
    }

    public function rules(): array {
        return [
            'support_ticket_id' => ['required', 'uuid', 'exists:support_tickets,id'],
            'resolution_notes' => ['required', 'string', 'max:5000'],
        ];
    }
}
```

---

## API: Profile (3)

### BecomeContractorRequest
User applies to become contractor.

```php
namespace App\Http\Requests\Api\Profile;

final class BecomeContractorRequest extends FormRequest {
    public function rules(): array {
        return [
            'bio' => ['required', 'string', 'max:1000'],
            'specialties' => ['required', 'array', 'min:1'],
            'availability_json' => ['required', 'json'],
        ];
    }
}
```

### SwitchProfileRequest
Switches between user and contractor modes.

```php
final class SwitchProfileRequest extends FormRequest {
    public function rules(): array {
        return [
            'profile_type' => ['required', 'in:user,contractor'],
        ];
    }
}
```

### UpdateProfileRequest
Updates user profile information.

```php
final class UpdateProfileRequest extends FormRequest {
    public function rules(): array {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'bio' => ['sometimes', 'string', 'max:1000'],
            'avatar_url' => ['sometimes', 'url'],
            'phone' => ['sometimes', 'phone:US,CA'],
        ];
    }
}
```

---

## Web: Contractor (3)

### CreateAppointmentRequest
Contractor books appointment for client.

```php
namespace App\Http\Requests\Web\Contractor;

final class CreateAppointmentRequest extends FormRequest {
    public function authorize(): bool {
        return $this->user()?->contractor !== null;
    }

    public function rules(): array {
        return [
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'listing_id' => ['required', 'uuid', 'exists:listings,id'],
            'scheduled_at' => ['required', 'date_format:Y-m-d H:i:s', 'after:now'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:480'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'timezone' => ['required', 'timezone'],
        ];
    }
}
```

### UpdateAvailabilityRequest
Updates single availability window.

```php
final class UpdateAvailabilityRequest extends FormRequest {
    public function rules(): array {
        return [
            'day_of_week' => ['required', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            'start_time' => ['required', 'date_format:H:i:s'],
            'end_time' => ['required', 'date_format:H:i:s', 'after:start_time'],
            'is_available' => ['required', 'boolean'],
            'timezone' => ['required', 'timezone'],
        ];
    }
}
```

### SetScheduleRequest
Bulk update weekly schedule.

```php
final class SetScheduleRequest extends FormRequest {
    public function rules(): array {
        return [
            'schedule' => ['required', 'array'],
            'schedule.*.day_of_week' => ['required', 'in:Monday,Tuesday,...'],
            'schedule.*.start_time' => ['required', 'date_format:H:i:s'],
            'schedule.*.end_time' => ['required', 'date_format:H:i:s', 'after:schedule.*.start_time'],
            'schedule.*.is_available' => ['required', 'boolean'],
            'timezone' => ['required', 'timezone'],
        ];
    }
}
```

---

## API Resources (12)

Output transformation for API responses.

### AppointmentResource
```json
{
    "id": "uuid",
    "status": "confirmed",
    "scheduled_at": "2026-03-15T14:00:00Z",
    "duration_minutes": 60,
    "company": { "id", "name" },
    "listing": { "id", "title", "base_price" },
    "user": { "id", "name" },
    "rating": null,
    "review": null,
    "notes": "Optional notes",
    "created_at": "2026-03-04T10:30:00Z"
}
```

### UserResource
```json
{
    "id": "uuid",
    "name": "John Doe",
    "email": "john@example.com",
    "role": "user",
    "profile_type": "user",
    "avatar_url": null,
    "xp": 1500,
    "rank": "journeyman",
    "contractor": { ... }  // if exists,
    "created_at": "2026-01-01T00:00:00Z"
}
```

### ListingResource
### ChatThreadResource
### ChatMessageResource
### CompanyResource
### NotificationResource
### SupportTicketResource
### SupportMessageResource
### UserProgressResource
### UserQuestResource
### QuestDefinitionResource

---

## Error Responses

### Validation Error (422)
```json
{
    "message": "Validation failed",
    "error": "VALIDATION_ERROR",
    "errors": {
        "email": ["The email must be a valid email address"],
        "password": ["The password must be at least 8 characters"]
    }
}
```

### Not Found (404)
```json
{
    "message": "Appointment not found",
    "error": "NOT_FOUND"
}
```

### Conflict (409)
```json
{
    "message": "Time slot is already booked",
    "error": "CONFLICT"
}
```

### Unauthorized (401)
```json
{
    "message": "Invalid credentials",
    "error": "AUTHENTICATION_ERROR"
}
```

### Forbidden (403)
```json
{
    "message": "You do not have permission to perform this action",
    "error": "AUTHORIZATION_ERROR"
}
```

---

## Best Practices

1. **Always use UUIDs** — Not sequential IDs
2. **Validate at boundary** — Form Requests catch errors first
3. **Consistent field names** — snake_case in JSON
4. **ISO 8601 dates** — Always format with timezone
5. **Explicit authorization** — `authorize()` method, not middleware
6. **Typed responses** — API Resources control output shape
7. **Error codes** — Machine-readable error codes for clients

