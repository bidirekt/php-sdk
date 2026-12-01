<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Tests\Model\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\BlocksToMerged;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\Graph;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\GraphqlBlock;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\Operation;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\SchemaUse;
use Bidirekt\PhpSdk\Model\SideBlock;
use Bidirekt\PhpSdk\Model\SourceLocation;
use PHPUnit\Framework\TestCase;

final class BlocksToMergedTest extends TestCase
{
    private const CLIENT = 'src/Client.php';

    public function testWritesTheSameCallOfSeveralHandlersOnce(): void
    {
        $merged = BlocksToMerged::sideBlocksToMerged([self::consumed(self::pet(1, null, 'Pet')), self::consumed(self::pet(10, null, 'Pet'))]);

        self::assertSame([], $merged->errors);
        self::assertEquals(new GraphqlBlock([self::pet(1, null, 'Pet')]), $merged->block);
    }

    public function testJoinsTheDistinctSchemasOfEveryHandlerInByteOrderWithoutArgumentsFirst(): void
    {
        $merged = BlocksToMerged::sideBlocksToMerged([
            self::consumed(self::pet(1, 'PetByNameArgs', 'Pet')),
            self::consumed(self::pet(4, null, 'MaybePet')),
            self::consumed(self::pet(7, 'PetArgs', 'Pet')),
            self::consumed(self::pet(10, 'PetArgs', 'MaybePet')),
        ]);

        self::assertSame([], $merged->errors);
        self::assertEquals(new GraphqlBlock([new Operation(
            'query',
            'pet',
            [null, self::use('PetArgs', 7), self::use('PetByNameArgs', 1)],
            [self::use('MaybePet', 5), self::use('Pet', 2)],
            new SourceLocation(self::CLIENT, 1),
        )]), $merged->block);
    }

    public function testKeepsTheGraphWrittenFirstAndRejectsAnotherName(): void
    {
        $first = new Graph('petstore_graph', new SourceLocation('src/A.php', 3));
        $other = new Graph('other_graph', new SourceLocation('src/B.php', 1));

        $merged = BlocksToMerged::sideBlocksToMerged([
            new SideBlock(null, new GraphqlBlock([], $other)),
            new SideBlock(null, new GraphqlBlock([], $first)),
        ]);

        $message = 'the graph is declared as "petstore_graph" and "other_graph": declare one graph name in every #[BidirektGraph] and "@bidirekt graph"';
        self::assertEquals(new GraphqlBlock([], $first), $merged->block);
        self::assertEquals([new Diagnostic($message, $first->location), new Diagnostic($message, $other->location)], $merged->errors);
    }

    private static function consumed(Operation $operation): SideBlock
    {
        return new SideBlock('petstore_api', new GraphqlBlock([$operation]));
    }

    private static function pet(int $line, ?string $arguments, string $returns): Operation
    {
        $argumentsUse = $arguments === null ? null : self::use($arguments, $line);

        return new Operation('query', 'pet', [$argumentsUse], [self::use($returns, $line + 1)], new SourceLocation(self::CLIENT, $line));
    }

    private static function use(string $schema, int $line): SchemaUse
    {
        return new SchemaUse($schema, new SourceLocation(self::CLIENT, $line));
    }
}
