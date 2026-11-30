<?php

declare(strict_types=1);

namespace Tests\PHPStan;

use App\Providers\CrmEventsServiceProvider;
use Illuminate\Contracts\Cache\Store;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Override;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionProperty;
use ShipMonk\PHPStan\DeadCode\Provider\ReflectionBasedMemberUsageProvider;
use ShipMonk\PHPStan\DeadCode\Provider\VirtualUsageData;

/**
 * What Laravel calls without code calling it: constructors the container builds, the queue worker's $tries and the like,
 * a cache store's add(), a model's #[Scope] methods, and the public methods of each subscriber CrmEventsServiceProvider registers.
 */
final class ContainerUsageProvider extends ReflectionBasedMemberUsageProvider
{
    private const array READ_BY_THE_WORKER = ['tries', 'timeout', 'backoff', 'maxExceptions', 'failOnTimeout', 'deleteWhenMissingModels', 'uniqueFor'];

    #[Override]
    protected function shouldMarkMethodAsUsed(ReflectionMethod $method): ?VirtualUsageData
    {
        if ($method->getName() === 'add' && $method->getDeclaringClass()->implementsInterface(Store::class)) {
            return VirtualUsageData::withNote('called by the cache repository when the store has it');
        }

        if ($method->getAttributes(Scope::class) !== []) {
            return VirtualUsageData::withNote('an Eloquent scope, called through the builder');
        }

        if ($method->isPublic() && ! $method->isConstructor() && in_array($method->getDeclaringClass()->getName(), CrmEventsServiceProvider::SUBSCRIBERS, true)) {
            return VirtualUsageData::withNote('called by the event dispatcher: subscribe() and the handlers it names');
        }

        return $this->builtByTheContainer($method);
    }

    #[Override]
    protected function shouldMarkPropertyAsRead(ReflectionProperty $property): ?VirtualUsageData
    {
        if ($property->getDeclaringClass()->implementsInterface(ShouldQueue::class) && in_array($property->getName(), self::READ_BY_THE_WORKER, true)) {
            return VirtualUsageData::withNote('read by the queue worker');
        }

        return null;
    }

    private function builtByTheContainer(ReflectionMethod $method): ?VirtualUsageData
    {
        if ($method->getName() !== '__construct' || ! $method->isPublic() || ! str_starts_with($method->getDeclaringClass()->getName(), 'App\\')) {
            return null;
        }

        foreach ($method->getParameters() as $parameter) {
            $type = $parameter->getType();
            $autowired = $type instanceof ReflectionNamedType && ! $type->isBuiltin();
            if (! $autowired && ! $parameter->isDefaultValueAvailable()) {
                return null;
            }
        }

        return VirtualUsageData::withNote('built by the container');
    }
}
