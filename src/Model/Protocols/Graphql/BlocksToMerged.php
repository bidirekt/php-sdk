<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Model\MergedBlock;
use Bidirekt\PhpSdk\Model\SideBlock;
use Bidirekt\PhpSdk\Model\SourceLocation;

final class BlocksToMerged
{
    /** @var array<string, Diagnostic> each error once, keyed by its place and message */
    private array $errors = [];

    private function __construct() {}

    /**
     * The graph of the provides side, or the operations consumed from one provider, each written once.
     *
     * @param non-empty-list<SideBlock> $sideBlocks the GraphQL blocks of one side
     */
    public static function sideBlocksToMerged(array $sideBlocks): MergedBlock
    {
        $merger = new self();
        $blocks = [];
        foreach ($sideBlocks as $sideBlock) {
            if ($sideBlock->block instanceof GraphqlBlock) {
                $blocks[] = $sideBlock->block;
            }
        }
        $provider = $sideBlocks[0]->provider;
        $block = new GraphqlBlock();
        if ($provider === null) {
            $graphs = [];
            foreach ($blocks as $own) {
                if ($own->graph !== null) {
                    $graphs[] = $own->graph;
                }
            }
            $block->graph = $merger->graphsToMerged($graphs);
        } else {
            $operations = [];
            foreach ($blocks as $own) {
                array_push($operations, ...$own->operations);
            }
            $block->operations = self::operationsToMerged($operations);
        }

        return new MergedBlock($block, array_values($merger->errors));
    }

    /**
     * @param list<Graph> $graphs
     */
    private function graphsToMerged(array $graphs): ?Graph
    {
        usort($graphs, static fn(Graph $a, Graph $b): int => [$a->location->file, $a->location->line] <=> [$b->location->file, $b->location->line]);
        $first = array_shift($graphs);
        if ($first === null) {
            return null;
        }
        foreach ($graphs as $other) {
            if ($other->name !== $first->name) {
                $this->addConflict(
                    sprintf('the graph is declared as "%s" and "%s": declare one graph name in every #[BidirektGraph] and "@bidirekt graph"', $first->name, $other->name),
                    $first->location,
                    $other->location,
                );
            }
        }

        return $first;
    }

    /**
     * Joins the operations of every handler that calls the same field: each distinct schema of its `arguments` and
     * its `returns` once, in byte order, with a handler that sends no arguments first.
     *
     * @param list<Operation> $operations
     * @return list<Operation>
     */
    private static function operationsToMerged(array $operations): array
    {
        $groups = [];
        foreach ($operations as $operation) {
            $groups[serialize([$operation->kind, $operation->name])][] = $operation;
        }
        $merged = [];
        foreach ($groups as $group) {
            $arguments = [];
            $returns = [];
            foreach ($group as $operation) {
                array_push($arguments, ...$operation->arguments);
                array_push($returns, ...$operation->returns);
            }
            $withoutArguments = in_array(null, $arguments, true) ? [null] : [];
            $first = $group[0];
            $merged[] = new Operation(
                $first->kind,
                $first->name,
                [...$withoutArguments, ...self::usesToDistinct(array_filter($arguments))],
                self::usesToDistinct($returns),
                $first->location,
            );
        }

        return $merged;
    }

    /**
     * @param array<SchemaUse> $uses
     * @return list<SchemaUse>
     */
    private static function usesToDistinct(array $uses): array
    {
        $bySchema = [];
        foreach ($uses as $use) {
            $bySchema[$use->schema] ??= $use;
        }
        ksort($bySchema, SORT_STRING);

        return array_values($bySchema);
    }

    private function addConflict(string $message, SourceLocation $first, SourceLocation $other): void
    {
        foreach ([$first, $other] as $location) {
            $this->errors[sprintf('%s:%d %s', $location->file, $location->line ?? 0, $message)] = new Diagnostic($message, $location);
        }
    }
}
