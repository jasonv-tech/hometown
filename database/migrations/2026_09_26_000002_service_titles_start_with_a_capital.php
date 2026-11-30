<?php

declare(strict_types=1);

use App\Support\Typed;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Jobs booked through Homie kept the customer's words as the title, and one
 * in seven started in lowercase ("junk removal") beside "Drywall Repair". New
 * titles start with a capital when saved; this does the same for the rest.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('appointments')
            ->whereNotNull('service_title')
            ->where('service_title', '<>', '')
            ->select(['id', 'service_title'])
            ->chunkById(500, function (Collection $rows): void {
                foreach ($rows as $row) {
                    $title = Str::ucfirst(trim(Typed::string($row->service_title)));
                    if ($title !== $row->service_title) {
                        DB::table('appointments')->where('id', $row->id)->update(['service_title' => $title]);
                    }
                }
            });
    }

    /** The lowercase first letters are not recorded anywhere, and nothing reads them. */
    public function down(): void {}
};
