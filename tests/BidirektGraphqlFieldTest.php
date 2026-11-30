<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Tests;

use Attribute;
use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektGraphqlField;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionObject;
use ReflectionParameter;

final class BidirektGraphqlFieldTest extends TestCase
{
    public function testTakesTheArgumentsOfBidirektFieldInTheSameOrderThenItsOwn(): void
    {
        $field = static fn(ReflectionParameter $parameter): string => $parameter->getName();
        $core = array_map($field, (new ReflectionClass(BidirektField::class))->getConstructor()?->getParameters() ?? []);
        $graphql = array_map($field, (new ReflectionClass(BidirektGraphqlField::class))->getConstructor()?->getParameters() ?? []);

        self::assertSame([...$core, 'scalar', 'arguments'], $graphql);
    }

    public function testStoresTheScalarAndTheArgumentsOnAProperty(): void
    {
        $schema = new class {
            #[BidirektGraphqlField(scalar: 'DateTime', optional: true)]
            public string $bornAt = '';

            /** @var list<string> */
            #[BidirektGraphqlField(arguments: 'ReviewsArgs')]
            public array $reviews = [];
        };
        $reflection = new ReflectionObject($schema);

        $bornAt = $reflection->getProperty('bornAt')->getAttributes(BidirektGraphqlField::class)[0]->newInstance();
        $reviews = $reflection->getProperty('reviews')->getAttributes(BidirektGraphqlField::class)[0]->newInstance();

        self::assertSame(['DateTime', true, null], [$bornAt->scalar, $bornAt->optional, $bornAt->arguments]);
        self::assertSame([null, 'ReviewsArgs'], [$reviews->scalar, $reviews->arguments]);
    }

    public function testTargetsPropertiesAndParameters(): void
    {
        $target = (new ReflectionClass(BidirektGraphqlField::class))->getAttributes(Attribute::class)[0]->newInstance();

        self::assertSame(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER, $target->flags);
    }
}
