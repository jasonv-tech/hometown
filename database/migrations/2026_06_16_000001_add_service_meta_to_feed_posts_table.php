<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds service + location metadata to feed posts so the consumer "before & after" experience can browse by category and
 * by area, and so a post can be turned into a booking. Populated when a contractor shares a completed job (inherited
 * from the job/appointment); null for plain social posts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feed_posts', function (Blueprint $table): void {
            // Canonical service category slug (e.g. "painting", "plumbing") used
            // for the browse-by-category filter.
            $table->string('service_category', 64)->nullable()->after('type');
            // Human-readable service title shown on the card + carried into the
            // booking ("Bathroom remodel").
            $table->string('service_title')->nullable()->after('service_category');
            // Job-site location for the nearby or nationwide toggle.
            $table->string('city')->nullable()->after('service_title');
            $table->string('state', 64)->nullable()->after('city');
            // Optional link back to the app job this post came from.
            $table->unsignedBigInteger('app_job_id')->nullable()->after('state');

            $table->index('service_category');
            $table->index(['state', 'city']);
        });
    }

    public function down(): void
    {
        Schema::table('feed_posts', function (Blueprint $table): void {
            $table->dropIndex(['service_category']);
            $table->dropIndex(['state', 'city']);
            $table->dropColumn([
                'service_category',
                'service_title',
                'city',
                'state',
                'app_job_id',
            ]);
        });
    }
};
