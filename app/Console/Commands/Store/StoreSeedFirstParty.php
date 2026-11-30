<?php

declare(strict_types=1);

namespace App\Console\Commands\Store;

use Database\Seeders\BusinessInABoxSeeder;
use Database\Seeders\PluginSeeder;
use Database\Seeders\PluginTranslationSeeder;
use Illuminate\Console\Command;

/** Writes the store's own plugins and their cards, safely again; prices the owner set and published rows stay. */
final class StoreSeedFirstParty extends Command
{
    protected $signature = 'store:seed-first-party';

    protected $description = "Write the store's first-party plugins and their cards";

    public function handle(): int
    {
        $this->call('db:seed', ['--class' => PluginSeeder::class, '--force' => true]);
        $this->call('db:seed', ['--class' => PluginTranslationSeeder::class, '--force' => true]);
        $this->call('db:seed', ['--class' => BusinessInABoxSeeder::class, '--force' => true]);
        $this->info('The store has its first-party plugins.');

        return self::SUCCESS;
    }
}
