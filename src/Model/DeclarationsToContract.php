<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model;

use Bidirekt\PhpSdk\Protocols\Protocol;

final class DeclarationsToContract
{
    /**
     * @param list<Protocol> $protocols
     */
    public static function declarationsToContract(Declarations $declarations, array $protocols): ContractResult
    {
        [$schemas, $schemaErrors] = self::declarationsToSchemas($declarations->schemas);
        $contract = new Contract([], [], $schemas);
        $mergeErrors = [];
        foreach ($protocols as $protocol) {
            foreach (self::blocksToSides($declarations->blocks[$protocol->name()] ?? []) as [$provider, $sideBlocks]) {
                $merged = $protocol->merge($sideBlocks);
                array_push($mergeErrors, ...$merged->errors);
                if ($provider === null) {
                    $contract->provides[$protocol->name()] = $merged->block;
                } else {
                    $contract->consumes[$provider][$protocol->name()] = $merged->block;
                }
            }
        }
        $declared = [];
        foreach ($declarations->schemas as $schema) {
            $declared[$schema->name] = true;
        }
        $duplicateFields = [];
        foreach ($declarations->schemas as $schema) {
            $duplicateFields = [...$duplicateFields, ...self::schemaToDuplicateFields($schema)];
        }

        return new ContractResult($contract, [
            ...$schemaErrors,
            ...$duplicateFields,
            ...$mergeErrors,
            ...self::contractToMissingReferences($contract, $protocols, $declared),
        ]);
    }

    /**
     * The blocks grouped by side, the provides side first, then each provider in the order it is first consumed.
     *
     * @param list<SideBlock> $blocks
     * @return list<array{string|null, non-empty-list<SideBlock>}>
     */
    private static function blocksToSides(array $blocks): array
    {
        $provided = [];
        $consumed = [];
        foreach ($blocks as $block) {
            if ($block->provider === null) {
                $provided[] = $block;
            } else {
                $consumed[$block->provider][] = $block;
            }
        }
        $sides = [];
        if ($provided !== []) {
            $sides[] = [null, $provided];
        }
        foreach ($consumed as $provider => $own) {
            $sides[] = [(string) $provider, $own];
        }

        return $sides;
    }

    /**
     * @param list<NamedSchema> $declarations
     * @return array{list<NamedSchema>, list<Diagnostic>}
     */
    private static function declarationsToSchemas(array $declarations): array
    {
        /** @var array<string, non-empty-list<NamedSchema>> $groups */
        $groups = [];
        foreach ($declarations as $declaration) {
            $groups[$declaration->name][] = $declaration;
        }
        $schemas = [];
        $errors = [];
        foreach ($groups as $group) {
            $first = $group[0];
            if (self::isEverySameSchema($group, $first)) {
                $schemas[] = $first;
                continue;
            }
            $message = self::collisionToMessage($first->name, $group);
            foreach ($group as $declaration) {
                $errors[] = new Diagnostic($message, $declaration->location);
            }
        }

        return [$schemas, $errors];
    }

    /**
     * @return list<Diagnostic>
     */
    private static function schemaToDuplicateFields(NamedSchema $schema): array
    {
        if (!$schema->node instanceof ObjectNode) {
            return [];
        }
        $counts = [];
        foreach ($schema->node->properties as $property) {
            $counts[$property->name] = ($counts[$property->name] ?? 0) + 1;
        }
        $errors = [];
        foreach ($schema->node->properties as $property) {
            if ($counts[$property->name] === 1) {
                continue;
            }
            $errors[] = new Diagnostic(
                sprintf(
                    'field "%s" is declared more than once in schema "%s": give each field a distinct name',
                    $property->name,
                    $schema->name,
                ),
                $property->location,
            );
        }

        return $errors;
    }

    /**
     * @param list<NamedSchema> $group
     */
    private static function isEverySameSchema(array $group, NamedSchema $first): bool
    {
        foreach ($group as $declaration) {
            if (!self::isSameList($declaration->node, $first->node) && !self::isSameDerived($declaration, $first)) {
                return false;
            }
        }

        return true;
    }

    private static function isSameList(SchemaNode $node, SchemaNode $first): bool
    {
        if ($node === $first) {
            return true;
        }

        return $node instanceof ArrayNode && var_export($node, true) === var_export($first, true);
    }

    /**
     * Two schemas a handler derives are one when they declare the same, their enum or union members in any order.
     */
    private static function isSameDerived(NamedSchema $schema, NamedSchema $first): bool
    {
        return $schema->derived && $first->derived
            && var_export(self::withSortedMembers($schema->node), true) === var_export(self::withSortedMembers($first->node), true);
    }

    private static function withSortedMembers(SchemaNode $node): SchemaNode
    {
        $sorted = clone $node;
        if ($sorted instanceof EnumNode) {
            sort($sorted->members, SORT_STRING);
        }
        if ($sorted instanceof UnionNode) {
            usort($sorted->members, static fn(UnionMember $a, UnionMember $b): int => strcmp($a->key, $b->key));
        }

        return $sorted;
    }

    /**
     * @param list<NamedSchema> $group
     */
    private static function collisionToMessage(string $name, array $group): string
    {
        $lists = array_filter($group, static fn(NamedSchema $schema): bool => $schema->node instanceof ArrayNode);
        if (count($lists) === 0) {
            return sprintf('schema name "%s" is declared more than once: give each schema a distinct name', $name);
        }
        if (count($lists) === count($group)) {
            return sprintf('lists named "%s" differ: give each list a distinct name', $name);
        }

        return sprintf('list name "%s" is also the name of another schema: give the list a distinct name', $name);
    }

    /**
     * @param list<Protocol> $protocols
     * @param array<string, true> $declared
     * @return list<Diagnostic>
     */
    private static function contractToMissingReferences(Contract $contract, array $protocols, array $declared): array
    {
        $references = [];
        foreach ([$contract->provides, ...array_values($contract->consumes)] as $blocks) {
            foreach ($protocols as $protocol) {
                if (isset($blocks[$protocol->name()])) {
                    array_push($references, ...$protocol->references($blocks[$protocol->name()]));
                }
            }
        }
        foreach ($contract->schemas as $schema) {
            array_push($references, ...self::nodeToReferences($schema->node, $schema->location, $schema->protocol));
        }
        $byName = [];
        foreach ($protocols as $protocol) {
            $byName[$protocol->name()] = $protocol;
        }
        $errors = [];
        foreach ($references as $reference) {
            if (isset($declared[$reference->schema])) {
                continue;
            }
            $protocol = $byName[$reference->protocol ?? ''] ?? null;
            $message = $protocol?->missingSchemaToMessage($reference->schema)
                ?? sprintf('schema "%s" is not declared: reference a schema by its name in the contract', $reference->schema);
            $errors[] = new Diagnostic($message, $reference->location);
        }

        return $errors;
    }

    /**
     * @param string|null $protocol the protocol whose names the node's references are checked with
     * @return list<Reference>
     */
    private static function nodeToReferences(SchemaNode $node, SourceLocation $location, ?string $protocol): array
    {
        $references = [];
        foreach ($node->extra?->references() ?? [] as $schema) {
            $references[] = new Reference($schema, $location, $protocol);
        }
        if ($node instanceof RefNode) {
            $references[] = new Reference($node->schema, $location, $protocol);
        } elseif ($node instanceof ObjectNode) {
            foreach ($node->properties as $property) {
                array_push($references, ...self::nodeToReferences($property->node, $property->location, $property->protocol));
            }
        } elseif ($node instanceof ArrayNode) {
            array_push($references, ...self::nodeToReferences($node->items, $location, $protocol));
        } elseif ($node instanceof MapNode) {
            array_push($references, ...self::nodeToReferences($node->values, $location, $protocol));
        } elseif ($node instanceof UnionNode) {
            foreach ($node->members as $member) {
                array_push($references, ...self::nodeToReferences($member->node, $location, $protocol));
            }
        }

        return $references;
    }
}
