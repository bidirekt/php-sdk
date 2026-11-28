<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Reader\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\GraphqlExtra;
use Bidirekt\PhpSdk\Reader\AttributeArguments;
use Bidirekt\PhpSdk\Reader\TypeToSchemaNode;

/**
 * Reads the `scalar` and `arguments` of `#[BidirektGraphqlField]`.
 */
final class FieldArgumentsToExtra
{
    /**
     * @return GraphqlExtra|list<Diagnostic>|null null when the field declares neither
     */
    public static function argumentsToExtra(AttributeArguments $arguments, TypeToSchemaNode $types): GraphqlExtra|array|null
    {
        $scalar = $arguments->nameArgument('scalar');
        if ($scalar instanceof Diagnostic) {
            return [$scalar];
        }
        $schema = null;
        $value = $arguments->values['arguments'] ?? null;
        if ($value !== null) {
            $ref = $types->valueToRefNode($value);
            if (is_array($ref)) {
                return $ref;
            }
            if ($ref === null) {
                return [new Diagnostic(
                    sprintf('cannot read %s as "arguments": write a class with #[BidirektSchema], such as ReviewsArgs::class, or a schema name', $value->valueToText()),
                    $value->location,
                )];
            }
            $schema = $ref->schema;
        }
        if ($scalar === null && $schema === null) {
            return null;
        }

        return new GraphqlExtra($scalar, $schema);
    }
}
