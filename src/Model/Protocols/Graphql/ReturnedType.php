<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\PrimitiveNode;
use Bidirekt\PhpSdk\Model\SchemaNode;

/**
 * The type a `returns` reads, alone or inside a nullable or a list: a schema, a primitive or a custom scalar.
 */
final class ReturnedType
{
    /**
     * @param 'schema'|'primitive'|'scalar' $kind
     * @param string $name the schema's name, the primitive's type or the scalar's name
     * @param SchemaNode|null $declared the schema a `returns` declares in place, an enum or a union, null otherwise
     * @param 'string'|'integer'|'float'|'number'|'boolean'|null $primitive the primitive's type, null for the other kinds
     */
    private function __construct(
        public string $kind,
        public string $name,
        public ?SchemaNode $declared = null,
        public ?string $primitive = null,
    ) {}

    public static function schema(string $schema, ?SchemaNode $declared = null): self
    {
        return new self('schema', $schema, $declared);
    }

    /**
     * @param 'string'|'integer'|'float'|'number'|'boolean' $type
     */
    public static function primitive(string $type): self
    {
        return new self('primitive', $type, null, $type);
    }

    /**
     * The primitive a text names, as `integer`, or null for any other text.
     */
    public static function primitiveFromText(string $text): ?self
    {
        foreach (PrimitiveNode::TYPES as $type) {
            if ($type === $text) {
                return self::primitive($type);
            }
        }

        return null;
    }

    public static function scalar(string $scalar): self
    {
        return new self('scalar', $scalar);
    }
}
