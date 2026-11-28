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
        $merged = BlocksToMerged::sideBlocksToMerged([self::consumed(self::pet(1, 'Pet')), self::consumed(self::pet(10, 'Pet'))]);

        self::assertSame([], $merged->errors);
        self::assertEquals(new GraphqlBlock([self::pet(1, 'Pet')]), $merged->block);
    }

    public function testRejectsTheSameCallReturningAnotherSchemaAtBothPlaces(): void
    {
        $merged = BlocksToMerged::sideBlocksToMerged([self::consumed(self::pet(1, 'MaybePet')), self::consumed(self::pet(10, 'Pet'))]);

        $message = 'returns of query pet consumed from "petstore_api" is declared as MaybePet and Pet: declare the same returns in every handler';
        self::assertEquals(
            [new Diagnostic($message, new SourceLocation(self::CLIENT, 2)), new Diagnostic($message, new SourceLocation(self::CLIENT, 11))],
            $merged->errors,
        );
    }

    public function testRejectsArgumentsDeclaredInOneHandlerOnlyAtBothPlaces(): void
    {
        $withArguments = self::pet(10, 'Pet');
        $withArguments->arguments = new SchemaUse('PetArgs', new SourceLocation(self::CLIENT, 12));

        $merged = BlocksToMerged::sideBlocksToMerged([self::consumed(self::pet(1, 'Pet')), self::consumed($withArguments)]);

        $message = 'arguments of query pet consumed from "petstore_api" is declared in one handler and not in another: declare the same arguments in every handler';
        self::assertEquals(
            [new Diagnostic($message, new SourceLocation(self::CLIENT, 1)), new Diagnostic($message, new SourceLocation(self::CLIENT, 12))],
            $merged->errors,
        );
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

    private static function pet(int $line, string $returns): Operation
    {
        return new Operation('query', 'pet', null, new SchemaUse($returns, new SourceLocation(self::CLIENT, $line + 1)), new SourceLocation(self::CLIENT, $line));
    }
}
