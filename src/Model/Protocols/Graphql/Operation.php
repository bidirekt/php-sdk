<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\SourceLocation;

/**
 * A field of the query or the mutation root that the service calls.
 */
final class Operation
{
    /**
     * @param 'query'|'mutation' $kind
     */
    public function __construct(
        public string $kind,
        public string $name,
        public ?SchemaUse $arguments,
        public SchemaUse $returns,
        public SourceLocation $location,
    ) {}
}
