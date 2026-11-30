<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Tests;

use Attribute;
use Bidirekt\PhpSdk\BidirektGraph;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionObject;

final class BidirektGraphTest extends TestCase
{
    public function testTakesTheGraphNameOnAClass(): void
    {
        $resolver = new #[BidirektGraph('petstore_graph')] class {};

        $attribute = (new ReflectionObject($resolver))->getAttributes(BidirektGraph::class)[0]->newInstance();

        self::assertSame('petstore_graph', $attribute->name);
    }

    public function testTargetsClassesOnly(): void
    {
        $target = (new ReflectionClass(BidirektGraph::class))->getAttributes(Attribute::class)[0]->newInstance();

        self::assertSame(Attribute::TARGET_CLASS, $target->flags);
    }
}
