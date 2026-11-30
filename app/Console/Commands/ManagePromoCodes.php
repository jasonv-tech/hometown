<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\PromoCode;
use App\Support\Typed;
use Illuminate\Console\Command;

/**
 * Create influencer promo codes and see how many signups each one drove. php artisan promo:code PRO30 --label="Partner
 * IG" --days=30 php artisan promo:code # list every code with its redemptions
 */
class ManagePromoCodes extends Command
{
    protected $signature = 'promo:code {code? : Code to create} {--label= : Human label (e.g. the influencer)} {--days=30 : Free Workforce days} {--expires= : Expiry date YYYY-MM-DD}';

    protected $description = 'Create a promo code, or list all codes with redemption counts';

    public function handle(): int
    {
        $code = $this->argument('code');

        if ($code === null) {
            return $this->list();
        }

        $normalized = strtoupper(trim($code));
        if (PromoCode::whereRaw('UPPER(code) = ?', [$normalized])->exists()) {
            $this->error("Code {$normalized} already exists.");

            return self::FAILURE;
        }

        $promo = PromoCode::create([
            'code' => $normalized,
            'label' => $this->option('label'),
            'free_days' => (int) $this->option('days'),
            'is_active' => true,
            'expires_at' => Typed::filled($this->option('expires')),
        ]);

        $this->info("Created {$promo->code} — {$promo->free_days} free days".
            (($promo->label ?? '') !== '' ? " ({$promo->label})" : ''));

        return self::SUCCESS;
    }

    private function list(): int
    {
        $codes = PromoCode::withCount('redemptions')->orderByDesc('created_at')->get();

        if ($codes->isEmpty()) {
            $this->info('No promo codes yet. Create one: php artisan promo:code JASON30 --label="Jason"');

            return self::SUCCESS;
        }

        $this->table(
            ['Code', 'Label', 'Days', 'Active', 'Redemptions', 'Expires'],
            $codes->map(fn (PromoCode $c): array => [
                $c->code,
                $c->label ?? '—',
                $c->free_days,
                $c->is_active ? 'yes' : 'no',
                $c->redemptions_count,
                $c->expires_at?->toDateString() ?? '—',
            ])->all(),
        );

        return self::SUCCESS;
    }
}
