<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

// Packages used only through configuration, discovery or a validation rule; each reason is in docs/decisions.md
// (ADR-E3-01).
return (new Configuration)
    ->ignoreErrorsOnPackage('laravel/tinker', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('predis/predis', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('propaganistas/laravel-phone', [ErrorType::UNUSED_DEPENDENCY])
    ->addPathToScan(__DIR__.'/packages/hometown/intelligence/src', isDev: false);
