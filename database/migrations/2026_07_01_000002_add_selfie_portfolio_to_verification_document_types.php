<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            Schema::table('contractor_verification_documents', function (Blueprint $table): void {
                $table->enum('type', [
                    'id_front', 'id_back', 'business_license', 'insurance', 'w9', 'other',
                    'selfie', 'portfolio',
                ])->change();
            });

            return;
        }

        DB::statement("ALTER TABLE contractor_verification_documents MODIFY COLUMN type ENUM('id_front','id_back','business_license','insurance','w9','other','selfie','portfolio') NOT NULL");
    }

    public function down(): void
    {
        DB::table('contractor_verification_documents')
            ->whereIn('type', ['selfie', 'portfolio'])
            ->update(['type' => 'other']);

        if (DB::connection()->getDriverName() !== 'mysql') {
            Schema::table('contractor_verification_documents', function (Blueprint $table): void {
                $table->enum('type', [
                    'id_front', 'id_back', 'business_license', 'insurance', 'w9', 'other',
                ])->change();
            });

            return;
        }

        DB::statement("ALTER TABLE contractor_verification_documents MODIFY COLUMN type ENUM('id_front','id_back','business_license','insurance','w9','other') NOT NULL");
    }
};
