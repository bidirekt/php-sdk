<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Tests;

use Attribute;
use Bidirekt\PhpSdk\BidirektGraphqlConsumer;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionFunction;

final class BidirektGraphqlConsumerTest extends TestCase
{
    public function testStoresTheArgumentsAndRepeatsOnAFunction(): void
    {
        $handler = #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'pet', arguments: 'PetArgs', returns: ['nullable' => 'Pet'])]
            #[BidirektGraphqlConsumer('petstore_api', mutation: 'adoptPet', returns: 'Pet')]
            function (): void {};

        $attributes = (new ReflectionFunction($handler))->getAttributes(BidirektGraphqlConsumer::class);
        $query = $attributes[0]->newInstance();
        $mutation = $attributes[1]->newInstance();

        self::assertSame(
            ['petstore_api', 'pet', null, 'PetArgs', ['nullable' => 'Pet']],
            [$query->provider, $query->query, $query->mutation, $query->arguments, $query->returns],
        );
        self::assertSame(['petstore_api', null, 'adoptPet', null, 'Pet'], [$mutation->provider, $mutation->query, $mutation->mutation, $mutation->arguments, $mutation->returns]);
    }

    public function testTargetsMethodsAndFunctionsRepeatably(): void
    {
        $target = (new ReflectionClass(BidirektGraphqlConsumer::class))->getAttributes(Attribute::class)[0]->newInstance();

        self::assertSame(Attribute::TARGET_METHOD | Attribute::TARGET_FUNCTION | Attribute::IS_REPEATABLE, $target->flags);
    }
}
