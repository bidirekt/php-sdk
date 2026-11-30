<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model;

/**
 * What a protocol adds to a schema node beyond the core types, as GraphQL's custom scalar and field arguments.
 */
interface NodeExtra
{
    /**
     * @return list<string> the schema names it uses
     */
    public function references(): array;

    /**
     * The type a field's option puts in place of the field's own, at the bottom of its lists: null when none does.
     */
    public function fieldToLeaf(): ?SchemaNode;

    /**
     * The field's node with the keys the options add beside its type.
     */
    public function fieldToNode(SchemaNode $node): SchemaNode;
}
