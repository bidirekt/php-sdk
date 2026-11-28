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
            $block->operations = $merger->operationsToMerged($operations, $provider);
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
     * @param list<Operation> $operations
     * @return list<Operation>
     */
    private function operationsToMerged(array $operations, string $provider): array
    {
        $groups = [];
        foreach ($operations as $operation) {
            $groups[serialize([$operation->kind, $operation->name])][] = $operation;
        }
        $merged = [];
        foreach ($groups as $group) {
            $first = array_shift($group);
            $described = sprintf('%s %s consumed from "%s"', $first->kind, $first->name, $provider);
            foreach ($group as $other) {
                $this->usesToConflict('arguments', $first->arguments, $other->arguments, $first, $other, $described);
                $this->usesToConflict('returns', $first->returns, $other->returns, $first, $other, $described);
            }
            $merged[] = $first;
        }

        return $merged;
    }

    private function usesToConflict(string $use, ?SchemaUse $firstUse, ?SchemaUse $otherUse, Operation $first, Operation $other, string $described): void
    {
        if ($firstUse?->schema === $otherUse?->schema) {
            return;
        }
        if ($firstUse === null || $otherUse === null) {
            $this->addConflict(
                sprintf('%s of %s is declared in one handler and not in another: declare the same %s in every handler', $use, $described, $use),
                $firstUse->location ?? $first->location,
                $otherUse->location ?? $other->location,
            );

            return;
        }
        $this->addConflict(
            sprintf('%s of %s is declared as %s and %s: declare the same %s in every handler', $use, $described, $firstUse->schema, $otherUse->schema, $use),
            $firstUse->location,
            $otherUse->location,
        );
    }

    private function addConflict(string $message, SourceLocation $first, SourceLocation $other): void
    {
        foreach ([$first, $other] as $location) {
            $this->errors[sprintf('%s:%d %s', $location->file, $location->line ?? 0, $message)] = new Diagnostic($message, $location);
        }
    }
}
