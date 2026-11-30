<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Support\Typed;
use Illuminate\Database\Eloquent\Model;
use ReflectionClass;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * A model without `$fillable` takes whatever a request hands it (`AbstractModel` sets `$guarded = []`). New models
 * declare what can be written; the 23 that did not on are frozen here, and a model that starts declaring it has to
 * leave the list.
 */
final class ModelsDeclareFillableTest extends TestCase
{
    private const array FROZEN = [
        'CampaignRecipient',
        'EmailTemplate',
        'Forum\ForumCategory',
        'Forum\ForumPost',
        'Forum\ForumSubscription',
        'Forum\ForumTopic',
        'Moderation\ContentReport',
        'Moderation\ModerationEvent',
        'Moderation\UserStrike',
        'Moderation\UserSuspension',
        'SmsTemplate',
        'Social\FeedPost',
        'Social\Hashtag',
        'Social\PostComment',
        'Social\PostMedia',
        'Social\PostShare',
        'Social\PostView',
        'Social\ProfilePinnedProject',
        'Social\ProfileView',
        'Social\Reaction',
        'Social\UserCommonality',
        'Social\UserFollow',
    ];

    public function test_every_model_declares_fillable_or_is_frozen(): void
    {
        $models = $this->models();
        $this->assertNotEmpty($models);

        $missing = array_keys(array_filter($models, fn (bool $declares, string $model): bool => ! $declares && ! in_array($model, self::FROZEN, true), ARRAY_FILTER_USE_BOTH));
        $healed = array_keys(array_filter($models, fn (bool $declares, string $model): bool => $declares && in_array($model, self::FROZEN, true), ARRAY_FILTER_USE_BOTH));

        $this->assertSame([], $missing, 'models with no $fillable');
        $this->assertSame([], $healed, 'these declare $fillable now: take them off the frozen list');
        $this->assertSame([], array_values(array_diff(self::FROZEN, array_keys($models))), 'the frozen list names models that no longer exist');
    }

    /** @return array<string, bool> relative class name => declares $fillable */
    private function models(): array
    {
        $out = [];
        foreach ((new Finder)->files()->in(app_path('Models'))->name('*.php') as $file) {
            $relative = str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
            $class = 'App\\Models\\'.$relative;
            if (! class_exists($class)) {
                continue;
            }

            $reflection = new ReflectionClass($class);
            if ($reflection->isAbstract() || ! $reflection->isSubclassOf(Model::class)) {
                continue;
            }

            $out[$relative] = Typed::given($reflection->getDefaultProperties()['fillable'] ?? []);
        }

        return $out;
    }
}
