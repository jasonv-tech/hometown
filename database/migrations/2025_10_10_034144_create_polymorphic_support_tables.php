<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createMetasAndAddresses();

        $this->createMediaAndTags();
    }

    public function down(): void
    {
        Schema::dropIfExists('taggables');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('media');
        Schema::dropIfExists('addresses');
        Schema::dropIfExists('metas');
    }

    private function createMetasAndAddresses(): void
    {
        // === METAS ===
        Schema::create('metas', function (Blueprint $table): void {
            $table->bigIncrements('id');
            // crea columnas e índice automático
            $table->morphs('metable');
            $table->string('key');
            $table->text('value')->nullable();
            $table->timestamps();
            $table->unique(['metable_type', 'metable_id', 'key']);
        });

        // === ADDRESSES ===
        Schema::create('addresses', function (Blueprint $table): void {
            $table->bigIncrements('id');
            // crea índice automático
            $table->morphs('addressable');
            $table->string('line1')->nullable();
            $table->string('line2')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->nullable();
            $table->string('zipcode', 16)->nullable()->index();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->timestamps();
        });
    }

    private function createMediaAndTags(): void
    {
        // === MEDIA ===
        Schema::create('media', function (Blueprint $table): void {
            $table->bigIncrements('id');
            // crea índice automático
            $table->morphs('mediable');
            $table->string('kind')->default('image');
            $table->string('url');
            $table->string('alt')->nullable();
            $table->unsignedInteger('order')->nullable();
            $table->timestamps();
            // OK: diferente índice
            $table->index(['mediable_type', 'mediable_id', 'kind']);
        });

        // === TAGS ===
        Schema::create('tags', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name')->unique();
            $table->timestamps();
        });

        // === TAGGABLES ===
        Schema::create('taggables', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
            // crea índice automático
            $table->morphs('taggable');
            $table->timestamps();
            $table->unique(['tag_id', 'taggable_type', 'taggable_id']);
        });
    }
};
