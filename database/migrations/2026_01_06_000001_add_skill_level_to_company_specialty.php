<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add skill_level to company_specialty_subtype pivot table
        Schema::table('company_specialty_subtype', function (Blueprint $table): void {
            $table->unsignedTinyInteger('skill_level')->default(5)->after('specialty_subtype_id');
        });

        // Create backup table before major changes
        if (! Schema::hasTable('company_specialty_subtype_backup')) {
            Schema::create('company_specialty_subtype_backup', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->unsignedBigInteger('specialty_subtype_id');
                $table->unsignedTinyInteger('skill_level')->default(5);
                $table->timestamps();
            });
        }

        // Copy existing data to backup
        DB::statement('INSERT INTO company_specialty_subtype_backup (company_id, specialty_subtype_id, skill_level, created_at, updated_at)
            SELECT company_id, specialty_subtype_id, skill_level, created_at, updated_at FROM company_specialty_subtype');
    }

    public function down(): void
    {
        Schema::table('company_specialty_subtype', function (Blueprint $table): void {
            $table->dropColumn('skill_level');
        });

        Schema::dropIfExists('company_specialty_subtype_backup');
    }
};
