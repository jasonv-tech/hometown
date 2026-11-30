<?php

declare(strict_types=1);

use App\Support\Typed;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 10.2, AI bookings stop pointing at listings/packages. More in
 * docs/internal/audit/2026_05_05_150000_appointments_self_contained_service.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            if (! Schema::hasColumn('appointments', 'service_title')) {
                $table->string('service_title', 200)->nullable()->after('listing_package_id');
            }

            if (! Schema::hasColumn('appointments', 'service_description')) {
                $table->text('service_description')->nullable()->after('service_title');
            }

            if (! Schema::hasColumn('appointments', 'service_intent')) {
                $table->string('service_intent', 80)->nullable()->after('service_description');
                $table->index('service_intent', 'appointments_service_intent_idx');
            }
        });

        // listing_id is currently NOT NULL with FK constraint. Drop FK and re-add nullable so AI rows can leave it
        // null. More in docs/internal/audit/2026_05_05_150000_appointments_self_contained_service.md.
        if (DB::connection()->getDriverName() !== 'mysql') {
            Schema::table('appointments', function (Blueprint $table): void {
                $table->unsignedBigInteger('listing_id')->nullable()->change();
            });
        } else {
            $this->makeListingIdNullableOnMysql();
        }

        // Backfill AI rows: pull title/description from the linked package, then null FKs.
        $aiRows = DB::table('appointments')
            ->where('created_by_ai', true)
            ->whereNull('service_title')
            ->whereNotNull('listing_package_id')
            ->select('id', 'listing_id', 'listing_package_id', 'details')
            ->get();

        foreach ($aiRows as $row) {
            $this->backfill($row);
        }

        Log::info('[10.2] backfill complete', [
            'rows_backfilled' => $aiRows->count(),
        ]);
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            if (Schema::hasColumn('appointments', 'service_intent')) {
                $table->dropIndex('appointments_service_intent_idx');
                $table->dropColumn('service_intent');
            }

            if (Schema::hasColumn('appointments', 'service_description')) {
                $table->dropColumn('service_description');
            }

            if (Schema::hasColumn('appointments', 'service_title')) {
                $table->dropColumn('service_title');
            }
        });
    }

    private function makeListingIdNullableOnMysql(): void
    {
        $hasListingFk = collect(DB::select("
            SELECT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'appointments'
              AND COLUMN_NAME = 'listing_id'
              AND REFERENCED_TABLE_NAME = 'listings'
        "))->pluck('CONSTRAINT_NAME')->first();

        if (is_string($hasListingFk) && $hasListingFk !== '') {
            DB::statement("ALTER TABLE appointments DROP FOREIGN KEY {$hasListingFk}");
        }

        DB::statement('ALTER TABLE appointments MODIFY COLUMN listing_id BIGINT UNSIGNED NULL');
        // Re-add FK with SET NULL on delete so deleting a listing cleans up references
        // without nuking the appointment row.
        try {
            DB::statement('
                ALTER TABLE appointments
                ADD CONSTRAINT appointments_listing_id_foreign
                FOREIGN KEY (listing_id) REFERENCES listings (id) ON DELETE SET NULL
            ');
        } catch (Throwable $throwable) {
            // If FK already exists with a different name, log and continue, the column nullability change is what
            // matters most.
            Log::warning('[10.2] could not re-add listing_id FK with SET NULL', ['error' => $throwable->getMessage()]);
        }
    }

    /**
     * An AI booking takes its title and description from its package, or the listing's title when there is no
     * package; its intent is the listing's first tag. The foreign keys are kept to audit the rows later.
     */
    private function backfill(object $row): void
    {
        $pkg = DB::table('listing_packages')->where('id', data_get($row, 'listing_package_id'))->first(['title', 'description']);
        $listingId = data_get($row, 'listing_id');
        $listing = Typed::given($listingId) ? DB::table('listings')->where('id', $listingId)->first(['title', 'tags']) : null;
        $title = data_get($pkg, 'title', data_get($listing, 'title', 'Service'));

        DB::table('appointments')->where('id', data_get($row, 'id'))->update([
            'service_title' => mb_substr(Typed::string($title), 0, 200),
            'service_description' => data_get($pkg, 'description', data_get($row, 'details')),
            'service_intent' => $this->intentFrom(data_get($listing, 'tags')),
        ]);
    }

    private function intentFrom(mixed $tags): ?string
    {
        $tags = is_string($tags) ? json_decode($tags, true) : $tags;
        $first = is_array($tags) ? (array_values($tags)[0] ?? null) : null;

        return $first === null ? null : strtolower(str_replace(' ', '_', Typed::string($first)));
    }
};
