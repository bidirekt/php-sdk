<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Tests\Model;

use Bidirekt\PhpSdk\Model\ArrayNode;
use Bidirekt\PhpSdk\Model\ContractResult;
use Bidirekt\PhpSdk\Model\Declarations;
use Bidirekt\PhpSdk\Model\DeclarationsToContract;
use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Model\EnumNode;
use Bidirekt\PhpSdk\Model\NamedSchema;
use Bidirekt\PhpSdk\Model\ObjectNode;
use Bidirekt\PhpSdk\Model\PrimitiveNode;
use Bidirekt\PhpSdk\Model\Property;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\GraphqlBlock;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\GraphqlExtra;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\Operation;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\SchemaUse;
use Bidirekt\PhpSdk\Model\Protocols\Rest\Body;
use Bidirekt\PhpSdk\Model\Protocols\Rest\Response;
use Bidirekt\PhpSdk\Model\Protocols\Rest\RestBlock;
use Bidirekt\PhpSdk\Model\Protocols\Rest\RestResource;
use Bidirekt\PhpSdk\Model\RefNode;
use Bidirekt\PhpSdk\Model\SideBlock;
use Bidirekt\PhpSdk\Model\SourceLocation;
use Bidirekt\PhpSdk\Protocols\Protocols;
use PHPUnit\Framework\TestCase;

final class DeclarationsToContractTest extends TestCase
{
    public function testKeepsEveryNamedSchemaReferencedOrNot(): void
    {
        $owner = new NamedSchema('Owner', new ObjectNode([]), new SourceLocation('src/Owner.php', 1));

        $result = self::merge([], [self::pet(1), $owner]);

        self::assertSame([], $result->errors);
        self::assertEquals([self::pet(1), $owner], $result->contract->schemas);
    }

    public function testWritesAnIdenticalDerivedListUsedInSeveralPlacesOnce(): void
    {
        $result = self::merge(
            [self::listing('src/A.php', 'PetList'), self::listing('src/B.php', 'PetList', '/pets/recent')],
            [
                self::pet(1),
                new NamedSchema('PetList', self::petList(), new SourceLocation('src/A.php', 3)),
                new NamedSchema('PetList', self::petList(), new SourceLocation('src/B.php', 3)),
            ],
        );

        self::assertSame([], $result->errors);
        self::assertSame(
            ['Pet', 'PetList'],
            array_map(static fn(NamedSchema $schema): string => $schema->name, $result->contract->schemas),
        );
    }

    public function testKeepsTheResourcesOfEachProviderApart(): void
    {
        $charges = new RestResource('POST', '/charges', null, [], new SourceLocation('src/Client.php', 1));
        $billing = new RestResource('POST', '/charges', null, [], new SourceLocation('src/Client.php', 10));

        $result = DeclarationsToContract::declarationsToContract(new Declarations(['rest' => [
            new SideBlock('payments_api', new RestBlock([$charges])),
            new SideBlock('billing_api', new RestBlock([$billing])),
        ]]), Protocols::all());

        self::assertSame([], $result->errors);
        self::assertEquals(
            ['payments_api' => ['rest' => new RestBlock([$charges])], 'billing_api' => ['rest' => new RestBlock([$billing])]],
            $result->contract->consumes,
        );
    }

    public function testWritesTheSameEnumDerivedWithItsMembersInAnotherOrderOnce(): void
    {
        $first = new NamedSchema('Status', new EnumNode(['AVAILABLE', 'SOLD']), new SourceLocation('src/A.php', 3), true);
        $other = new NamedSchema('Status', new EnumNode(['SOLD', 'AVAILABLE']), new SourceLocation('src/B.php', 3), true);

        $result = self::merge([], [$first, $other]);

        self::assertSame([], $result->errors);
        self::assertSame([$first], $result->contract->schemas);
    }

    public function testRejectsAGraphqlNameOfABuiltInScalarWithThePrimitiveToWrite(): void
    {
        $returns = new Operation('query', 'petCount', [null], [new SchemaUse('Int', new SourceLocation('src/A.php', 3))], new SourceLocation('src/A.php', 2));

        $result = DeclarationsToContract::declarationsToContract(
            new Declarations(['graphql' => [new SideBlock('petstore_api', new GraphqlBlock([$returns]))]]),
            Protocols::all(),
        );

        self::assertEquals([new Diagnostic('Int is GraphQL\'s name: write integer, or [\'scalar\' => \'Int\'] (scalar:Int in a tag) to declare that GraphQL type', new SourceLocation('src/A.php', 3))], $result->errors);
    }

    public function testRejectsTheArgumentsOfAFieldThatNameNoSchemaAtTheFieldLine(): void
    {
        $reviews = new ArrayNode(new RefNode('Review'));
        $reviews->extra = new GraphqlExtra(null, 'ReviewsArgs');
        $pet = new NamedSchema(
            'Pet',
            new ObjectNode([new Property('reviews', $reviews, new SourceLocation('src/Pet.php', 5), 'graphql')]),
            new SourceLocation('src/Pet.php', 1),
        );
        $review = new NamedSchema('Review', new ObjectNode([]), new SourceLocation('src/Review.php', 1));

        $result = self::merge([], [$pet, $review]);

        self::assertEquals(
            [new Diagnostic('schema "ReviewsArgs" is not declared: reference a schema by its name in the contract', new SourceLocation('src/Pet.php', 5))],
            $result->errors,
        );
    }

    public function testRejectsTwoSchemasWithTheSameNameAtBothPlaces(): void
    {
        $result = self::merge([], [self::pet(1), self::pet(8)]);

        $message = 'schema name "Pet" is declared more than once: give each schema a distinct name';
        self::assertEquals(
            [
                new Diagnostic($message, new SourceLocation('src/Pet.php', 1)),
                new Diagnostic($message, new SourceLocation('src/Pet.php', 8)),
            ],
            $result->errors,
        );
    }

    public function testRejectsTwoFieldsWithTheSameNameInOneSchemaAtBothPlaces(): void
    {
        $schema = new NamedSchema(
            'Pet',
            new ObjectNode([
                new Property('id', new PrimitiveNode('string'), new SourceLocation('src/Entity.php', 2)),
                new Property('id', new PrimitiveNode('integer'), new SourceLocation('src/Pet.php', 2)),
            ]),
            new SourceLocation('src/Pet.php', 1),
        );

        $result = self::merge([], [$schema]);

        $message = 'field "id" is declared more than once in schema "Pet": give each field a distinct name';
        self::assertEquals(
            [
                new Diagnostic($message, new SourceLocation('src/Entity.php', 2)),
                new Diagnostic($message, new SourceLocation('src/Pet.php', 2)),
            ],
            $result->errors,
        );
    }

    public function testRejectsTwoListsWithTheSameNameThatDifferAtBothPlaces(): void
    {
        $nullableList = self::petList();
        $nullableList->nullable = true;

        $result = self::merge([], [
            self::pet(1),
            new NamedSchema('PetList', self::petList(), new SourceLocation('src/A.php', 3)),
            new NamedSchema('PetList', $nullableList, new SourceLocation('src/B.php', 3)),
        ]);

        $message = 'lists named "PetList" differ: give each list a distinct name';
        self::assertEquals(
            [
                new Diagnostic($message, new SourceLocation('src/A.php', 3)),
                new Diagnostic($message, new SourceLocation('src/B.php', 3)),
            ],
            $result->errors,
        );
    }

    public function testRejectsADerivedListNameThatCollidesWithADeclaredSchema(): void
    {
        $result = self::merge([], [
            self::pet(1),
            new NamedSchema('PetList', new ObjectNode([]), new SourceLocation('src/PetList.php', 4)),
            new NamedSchema('PetList', self::petList(), new SourceLocation('src/A.php', 3)),
        ]);

        $message = 'list name "PetList" is also the name of another schema: give the list a distinct name';
        self::assertEquals(
            [
                new Diagnostic($message, new SourceLocation('src/PetList.php', 4)),
                new Diagnostic($message, new SourceLocation('src/A.php', 3)),
            ],
            $result->errors,
        );
    }

    public function testRejectsABodyThatReferencesANameNoSchemaHasAtItsLine(): void
    {
        $result = self::merge([self::listing('src/A.php', 'PetResponse')], [self::pet(1)]);

        self::assertEquals(
            [
                new Diagnostic(
                    'schema "PetResponse" is not declared: reference a schema by its name in the contract',
                    new SourceLocation('src/A.php', 3),
                ),
            ],
            $result->errors,
        );
    }

    public function testAcceptsABodyWithoutASchema(): void
    {
        $result = self::merge([self::listing('src/A.php', null)], []);

        self::assertSame([], $result->errors);
    }

    public function testRejectsAReferenceInsideASchemaToANameNoSchemaHas(): void
    {
        $result = self::merge([], [
            new NamedSchema('PetList', self::petList(), new SourceLocation('src/A.php', 3)),
        ]);

        self::assertEquals(
            [
                new Diagnostic(
                    'schema "Pet" is not declared: reference a schema by its name in the contract',
                    new SourceLocation('src/A.php', 3),
                ),
            ],
            $result->errors,
        );
    }

    public function testRejectsAFieldReferenceToANameNoSchemaHasAtTheFieldLine(): void
    {
        $schema = new NamedSchema(
            'Pet',
            new ObjectNode([new Property('owner', new RefNode('Owner'), new SourceLocation('src/Pet.php', 5))]),
            new SourceLocation('src/Pet.php', 1),
        );

        $result = self::merge([], [$schema]);

        self::assertEquals(
            [
                new Diagnostic(
                    'schema "Owner" is not declared: reference a schema by its name in the contract',
                    new SourceLocation('src/Pet.php', 5),
                ),
            ],
            $result->errors,
        );
    }

    private static function petList(): ArrayNode
    {
        return new ArrayNode(new RefNode('Pet'));
    }

    private static function pet(int $line): NamedSchema
    {
        return new NamedSchema(
            'Pet',
            new ObjectNode([new Property('name', new PrimitiveNode('string'), new SourceLocation('src/Pet.php', $line + 1))]),
            new SourceLocation('src/Pet.php', $line),
        );
    }

    /**
     * @param list<RestResource> $provides
     * @param list<NamedSchema> $schemas
     */
    private static function merge(array $provides, array $schemas): ContractResult
    {
        $blocks = array_map(static fn(RestResource $resource): SideBlock => new SideBlock(null, new RestBlock([$resource])), $provides);

        return DeclarationsToContract::declarationsToContract(new Declarations(['rest' => $blocks], $schemas), Protocols::all());
    }

    private static function listing(string $file, ?string $schema, string $path = '/pets'): RestResource
    {
        return new RestResource(
            'GET',
            $path,
            null,
            [new Response(200, new Body($schema, new SourceLocation($file, 3)))],
            new SourceLocation($file, 2),
        );
    }
}
