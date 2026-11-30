<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The requests directory starts living: people vote for what they want, ask for what is missing, and developers say
 * they will build one. The curated list stays in resources/js/data/requestedPlugins.json; these hold what people add.
 */
return new class extends Migration
{
    public function up(): void
    {
        // A request someone sent from /requests. It shows once the team approves it from the link in its email.
        Schema::create('plugin_requests', static function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('name', 80);
            $table->string('text', 600);
            $table->string('kind', 10);
            $table->string('side', 10);
            $table->string('category', 60)->nullable();
            $table->string('requester_name', 80);
            $table->string('requester_email', 190);
            $table->string('status', 10)->default('pending')->index();
            $table->timestamps();
        });

        // One "I want this" per person and request. voter is the account, or a hash of where the vote came from.
        Schema::create('plugin_request_votes', static function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->index();
            $table->string('voter', 64);
            $table->timestamps();

            $table->unique(['slug', 'voter']);
        });

        // A developer who said they will build a request. The team follows up from the email it gets.
        Schema::create('plugin_request_builders', static function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->index();
            $table->string('name', 80);
            $table->string('email', 190);
            $table->string('link', 255)->nullable();
            $table->string('note', 1000)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_request_builders');
        Schema::dropIfExists('plugin_request_votes');
        Schema::dropIfExists('plugin_requests');
    }
};
