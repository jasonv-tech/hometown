<?php

declare(strict_types=1);

namespace App\Http\Resources\Api;

use App\Http\Resources\Resource;
use App\Models\AppJob;
use App\Models\JobPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Override;

/**
 * @mixin AppJob
 */
final class AppJobResource extends Resource
{
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'app_customer_id' => $this->app_customer_id,
            // The consumer appointment this job fulfills, as a string like every server id the app stores. Null for
            // CRM-only jobs; when set, the app shows the live-tracking "On the way" entry.
            'appointment_remote_id' => ($this->appointment_id ?? 0) !== 0
                ? (string) $this->appointment_id
                : null,
            // Stable UUID of the linked customer so the app can resolve the
            // local row (server row ids mean nothing on the device).
            'customer_client_id' => $this->customer?->client_id,
            'status' => $this->status,
            'service_title' => $this->service_title,
            'service_description' => $this->service_description,
            'service_intent' => $this->service_intent,
            'price_min' => $this->price_min,
            'price_max' => $this->price_max,
            'labor_total' => $this->labor_total,
            'materials_total' => $this->materials_total,
            'materials_markup_pct' => $this->materials_markup_pct,
            'duration_minutes' => $this->duration_minutes,
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'address' => $this->address,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'notes' => $this->notes,
            // The punch list rides the pull as a plain array (never null, so the app can map over it unconditionally).
            // A task's `photo` may still be a device-local path during the upload window; the app reconciles it to the
            // hosted URL by task id on the next pull.
            'tasks' => $this->tasks ?? [],
            'completed_at' => $this->completed_at?->toIso8601String(),
            // Cloud-hosted URLs, so a job's photos survive a new phone. They ride the pull rather than a call per job.
            // No default: an unloaded relation read as [] would tell the app the job has no photos, and it would clear
            // the local list. More in docs/internal/audit/AppJobResource.md.
            'photos' => $this->whenLoaded(
                'photos',
                fn () => $this->photos->map(fn (JobPhoto $p): array => [
                    'id' => $p->id,
                    'url' => Storage::disk($p->disk)->url($p->path),
                    'thumb_url' => Storage::disk($p->disk)->url($p->thumb_path ?? $p->path),
                    'kind' => $p->kind?->value,
                ])->all(),
            ),
            'updated_at_ms' => $this->updated_at_ms,
            'deleted' => $this->trashed(),
        ];
    }
}
