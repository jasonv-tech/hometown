<?php

declare(strict_types=1);

namespace Tests\Architecture;

use ReflectionClass;
use ReflectionMethod;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * The use cases that move credits or money each do one thing (standard 06, 4.1): the class is named for it with
 * the Action suffix, and execute is its only public method. Queries live on the models.
 */
final class MoneyActionsDoOneThingTest extends TestCase
{
    private const array CONTEXTS = ['Billing', 'Credits'];

    public function test_each_money_action_is_named_for_one_verb_and_only_executes(): void
    {
        $found = [];
        foreach (self::CONTEXTS as $context) {
            foreach ((new Finder)->files()->in(app_path('Actions/'.$context))->name('*.php') as $file) {
                $class = 'App\\Actions\\'.$context.'\\'.$file->getBasename('.php');
                $this->assertTrue(class_exists($class), "{$class} does not load");
                $found[$class] = $this->publicMethods(new ReflectionClass($class));
            }
        }

        $this->assertNotSame([], $found);
        foreach ($found as $class => $methods) {
            $this->assertStringEndsWith('Action', $class);
            $this->assertSame(['execute'], $methods, "{$class} does more than one thing");
        }
    }

    /**
     * @param  ReflectionClass<object>  $class
     * @return list<string>
     */
    private function publicMethods(ReflectionClass $class): array
    {
        $names = [];
        foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() === $class->getName() && $method->getName() !== '__construct') {
                $names[] = $method->getName();
            }
        }

        return $names;
    }
}
