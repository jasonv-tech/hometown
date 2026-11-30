<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\PHPUnit\CodeQuality\Rector\ClassMethod\NoSetupWithParentCallOverrideRector;
use RectorLaravel\Rector\ArrayDimFetch\EnvVariableToEnvHelperRector;
use RectorLaravel\Rector\MethodCall\EloquentOrderByToLatestOrOldestRector;
use RectorLaravel\Set\LaravelSetList;

return RectorConfig::configure()
    ->withPaths([__DIR__.'/app', __DIR__.'/bootstrap/app.php', __DIR__.'/config', __DIR__.'/database', __DIR__.'/routes', __DIR__.'/tests', __DIR__.'/packages/hometown/intelligence/src', __DIR__.'/packages/hometown/intelligence/database', __DIR__.'/packages/hometown/intelligence/tests', __DIR__.'/packages/hometown/intelligence-stub/src'])
    ->withPhpSets()
    ->withComposerBased(laravel: true)
    ->withPreparedSets(deadCode: true, codeQuality: true, codingStyle: true, typeDeclarations: true, privatization: true, instanceOf: true, earlyReturn: true, phpunitCodeQuality: true)
    ->withSets([LaravelSetList::LARAVEL_CODE_QUALITY, LaravelSetList::LARAVEL_COLLECTION])
    ->withImportNames(removeUnusedImports: true)
    // PHPStan's checkMissingOverrideMethodAttribute requires the #[Override] this rule removes from setUp().
    ->withSkip([
        NoSetupWithParentCallOverrideRector::class,
        // Env::get() is a read; unsetting the variable a test set needs the superglobal itself.
        EnvVariableToEnvHelperRector::class => [__DIR__.'/tests/Feature/Mail/AReplyReachesSomeoneTest.php'],
        // An eager-load constraint receives the query contract, which has no latest().
        EloquentOrderByToLatestOrOldestRector::class => [__DIR__.'/app/Http/Controllers/Admin/V2/CustomerDetailController.php'],
    ]);
