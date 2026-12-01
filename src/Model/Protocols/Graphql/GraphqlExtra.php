<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\NodeExtra;
use Bidirekt\PhpSdk\Model\PrimitiveNode;
use Bidirekt\PhpSdk\Model\SchemaNode;

/**
 * GraphQL's own options of a field: a custom scalar in place of its type, and the arguments the call passes to it;
 * and of a schema, the GraphQL type it is sent as.
 */
final class GraphqlExtra implements NodeExtra
{
    public const FIELD_OPTIONS = ['scalar', 'arguments'];

    /** GraphQL's name of each built-in scalar => the primitive a contract writes for it */
    public const PRIMITIVE_NAMES = ['Int' => 'integer', 'Float' => 'float', 'Boolean' => 'boolean', 'String' => 'string', 'ID' => 'string'];

    public function __construct(
        public ?string $scalar = null,
        public ?string $arguments = null,
        public ?string $graphqlType = null,
    ) {}

    public static function nodeToTyped(SchemaNode $node, ?string $graphqlType): SchemaNode
    {
        if ($graphqlType !== null) {
            $node->extra = new self(graphqlType: $graphqlType);
        }

        return $node;
    }

    public static function scalarToNode(string $scalar): SchemaNode
    {
        $node = new PrimitiveNode('string');
        $node->extra = new self($scalar);

        return $node;
    }

    public function fieldToLeaf(): ?SchemaNode
    {
        if ($this->scalar === null) {
            return null;
        }

        return self::scalarToNode($this->scalar);
    }

    public function fieldToNode(SchemaNode $node): SchemaNode
    {
        if ($this->arguments === null) {
            return $node;
        }
        $extra = $node->extra instanceof self ? clone $node->extra : new self();
        $extra->arguments = $this->arguments;
        $node->extra = $extra;

        return $node;
    }

    public function references(): array
    {
        if ($this->arguments === null) {
            return [];
        }

        return [$this->arguments];
    }
}
