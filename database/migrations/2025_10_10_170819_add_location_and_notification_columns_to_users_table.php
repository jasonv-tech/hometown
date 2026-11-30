<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addCountryOnward();
        $this->addLanguageOnward();
        $this->addNotifySmsForUpdatesOnward();
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $cols = [
                'country',
                'state',
                'town',
                'zipcode',
                'email_notifications',
                'sms_notifications',
                'notify_email_for_updates',
                'notify_sms_for_updates',
            ];

            foreach ($cols as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    private function addCountryOnward(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // Campos de localización
            if (! Schema::hasColumn('users', 'country')) {
                $table->string('country', 100)->default('USA')->after('phone');
            }

            if (! Schema::hasColumn('users', 'state')) {
                $table->string('state', 100)->nullable()->after('country');
            }

            if (! Schema::hasColumn('users', 'town')) {
                $table->string('town', 100)->nullable()->after('state');
            }

            if (! Schema::hasColumn('users', 'zipcode')) {
                $table->string('zipcode', 10)->nullable()->after('town');
            }
        });
    }

    private function addLanguageOnward(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'language')) {
                $table->string('language', 10)->default('en')->after('zipcode');
            }

            // Preferencias de notificación
            if (! Schema::hasColumn('users', 'email_notifications')) {
                $table->boolean('email_notifications')->default(true)->after('language');
            }

            if (! Schema::hasColumn('users', 'sms_notifications')) {
                $table->boolean('sms_notifications')->default(false)->after('email_notifications');
            }

            if (! Schema::hasColumn('users', 'notify_email_for_updates')) {
                $table->boolean('notify_email_for_updates')->default(true)->after('sms_notifications');
            }
        });
    }

    private function addNotifySmsForUpdatesOnward(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'notify_sms_for_updates')) {
                $table->boolean('notify_sms_for_updates')->default(false)->after('notify_email_for_updates');
            }
        });
    }
};
