<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Tests\Model\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\ArrayNode;
use Bidirekt\PhpSdk\Model\EnumNode;
use Bidirekt\PhpSdk\Model\NamedSchema;
use Bidirekt\PhpSdk\Model\PrimitiveNode;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\GraphqlExtra;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\ReturnedType;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\Returns;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\ReturnsToSchema;
use Bidirekt\PhpSdk\Model\RefNode;
use Bidirekt\PhpSdk\Model\SchemaNode;
use Bidirekt\PhpSdk\Model\SourceLocation;
use PHPUnit\Framework\TestCase;

final class ReturnsToSchemaTest extends TestCase
{
    private const CLIENT = 'src/Client.php';

    public function testReferencesASchemaReturnedAsItIsByItsOwnName(): void
    {
        self::assertEquals(['Pet', []], ReturnsToSchema::returnsToSchema(new Returns('type', ReturnedType::schema('Pet')), self::location()));
    }

    public function testNamesEachShapeAfterItsTypeUnlessItDeclaresAName(): void
    {
        $pet = ReturnedType::schema('Pet');

        self::assertSame(
            ['PetOrNull', 'PetList', 'PetListOrNull', 'PetOrNullList', 'PetOrNullListOrNull', 'Integer', 'DateTime', 'MaybePet'],
            [
                self::name(new Returns('nullable', $pet)),
                self::name(new Returns('list', $pet)),
                self::name(new Returns('list', $pet, nullable: true)),
                self::name(new Returns('list', $pet, nullableItems: true)),
                self::name(new Returns('list', $pet, true, true)),
                self::name(new Returns('type', ReturnedType::primitive('integer'))),
                self::name(new Returns('type', ReturnedType::scalar('DateTime'))),
                self::name(new Returns('nullable', $pet, name: 'MaybePet')),
            ],
        );
    }

    public function testDerivesTheListWithItsItemsAndItsOwnNullability(): void
    {
        $items = new RefNode('Pet');
        $items->nullable = true;
        $list = new ArrayNode($items);
        $list->nullable = true;

        self::assertEquals(
            ['PetOrNullListOrNull', [self::derived('PetOrNullListOrNull', $list)]],
            ReturnsToSchema::returnsToSchema(new Returns('list', ReturnedType::schema('Pet'), true, true), self::location()),
        );
    }

    public function testDerivesAScalarAsAStringWithItsGraphqlName(): void
    {
        $scalar = new PrimitiveNode('string');
        $scalar->extra = new GraphqlExtra('DateTime');

        self::assertEquals(
            ['DateTime', [self::derived('DateTime', $scalar)]],
            ReturnsToSchema::returnsToSchema(new Returns('type', ReturnedType::scalar('DateTime')), self::location()),
        );
    }

    public function testDeclaresAnEnumUnderItsNameBesideTheNullableThatReferencesIt(): void
    {
        $nullable = new RefNode('Status');
        $nullable->nullable = true;
        $enum = new EnumNode(['AVAILABLE', 'SOLD']);

        self::assertEquals(
            ['StatusOrNull', [self::derived('Status', $enum), self::derived('StatusOrNull', $nullable)]],
            ReturnsToSchema::returnsToSchema(new Returns('nullable', ReturnedType::schema('Status', $enum)), self::location()),
        );
    }

    private static function name(Returns $returns): string
    {
        return ReturnsToSchema::returnsToSchema($returns, self::location())[0];
    }

    private static function derived(string $name, SchemaNode $node): NamedSchema
    {
        return new NamedSchema($name, $node, self::location(), true, 'graphql');
    }

    private static function location(): SourceLocation
    {
        return new SourceLocation(self::CLIENT, 3);
    }
}
