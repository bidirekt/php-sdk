<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\ArrayNode;
use Bidirekt\PhpSdk\Model\NamedSchema;
use Bidirekt\PhpSdk\Model\PrimitiveNode;
use Bidirekt\PhpSdk\Model\RefNode;
use Bidirekt\PhpSdk\Model\SchemaNode;
use Bidirekt\PhpSdk\Model\SourceLocation;
use Bidirekt\PhpSdk\Protocols\GraphqlProtocol;

/**
 * The schema a `returns` names: a schema returned as it is is referenced by its own name, every other shape
 * becomes a schema of its own, named after it (`PetList`, `PetOrNull`, `Integer`) unless it declares a name.
 */
final class ReturnsToSchema
{
    /**
     * @return array{string, list<NamedSchema>} the schema's name and the schemas the returns derives
     */
    public static function returnsToSchema(Returns $returns, SourceLocation $location): array
    {
        $type = $returns->type;
        $declared = [];
        if ($type->kind === 'schema' && $type->declared !== null) {
            $declared[] = self::derived($type->name, $type->declared, $location);
        }
        if ($returns->form === 'type' && $type->kind === 'schema') {
            return [$type->name, $declared];
        }
        $derived = self::derived($returns->name ?? self::returnsToDefaultName($returns), self::returnsToNode($returns), $location);

        return [$derived->name, [...$declared, $derived]];
    }

    private static function derived(string $name, SchemaNode $node, SourceLocation $location): NamedSchema
    {
        return new NamedSchema($name, $node, $location, true, GraphqlProtocol::NAME);
    }

    private static function returnsToDefaultName(Returns $returns): string
    {
        $name = self::typeToName($returns->type);
        if ($returns->form === 'nullable') {
            return self::orNull($name, true);
        }
        if ($returns->form === 'list') {
            return self::orNull(self::orNull($name, $returns->nullableItems) . 'List', $returns->nullable);
        }

        return $name;
    }

    private static function returnsToNode(Returns $returns): SchemaNode
    {
        $node = self::typeToNode($returns->type);
        if ($returns->form === 'nullable') {
            $node->nullable = true;

            return $node;
        }
        if ($returns->form !== 'list') {
            return $node;
        }
        $node->nullable = $returns->nullableItems;
        $list = new ArrayNode($node);
        $list->nullable = $returns->nullable;

        return $list;
    }

    private static function typeToName(ReturnedType $type): string
    {
        if ($type->kind === 'primitive') {
            return ucfirst($type->name);
        }

        return $type->name;
    }

    private static function typeToNode(ReturnedType $type): SchemaNode
    {
        if ($type->kind === 'schema') {
            return new RefNode($type->name);
        }
        if ($type->kind === 'scalar') {
            return GraphqlExtra::scalarToNode($type->name);
        }

        return new PrimitiveNode($type->primitive ?? 'string');
    }

    private static function orNull(string $name, bool $nullable): string
    {
        if (!$nullable) {
            return $name;
        }

        return $name . 'OrNull';
    }
}
